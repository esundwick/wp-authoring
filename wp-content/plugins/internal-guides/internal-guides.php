<?php
/**
 * Plugin Name: Internal Guides
 * Description: In-tool how-to guides. Administrators manage guides; Editors can read them.
 * Version: 0.1.0
 * Requires at least: 7.0
 * Requires PHP: 8.2
 */
namespace InternalGuides;

if (!defined('ABSPATH')) exit;

const TYPE = 'internal_guide';
const READ = 'read_internal_guides';

function register_type() {
    require_once __DIR__ . '/rest-controller.php';
    register_post_type(TYPE, [
        'labels' => [
            'name' => 'Internal Guides', 'singular_name' => 'Internal Guide',
            'add_new_item' => 'Add Internal Guide', 'edit_item' => 'Edit Internal Guide',
            'new_item' => 'New Internal Guide', 'view_item' => 'View Internal Guide',
            'search_items' => 'Search Internal Guides', 'not_found' => 'No guides found.',
            'all_items' => 'Manage Guides', 'item_published' => 'Guide saved.',
            'item_updated' => 'Guide saved.', 'item_reverted_to_draft' => 'Guide saved.',
        ],
        'public' => false, 'publicly_queryable' => false, 'exclude_from_search' => true,
        'show_ui' => true, 'show_in_menu' => false, 'show_in_admin_bar' => false,
        'show_in_rest' => true, 'rest_base' => 'internal-guides',
        'rest_controller_class' => RestController::class,
        'rewrite' => false, 'query_var' => false, 'has_archive' => false,
        'capability_type' => ['internal_guide', 'internal_guides'], 'map_meta_cap' => true,
        'capabilities' => ['read' => READ],
        'supports' => ['title', 'editor', 'revisions'],
        'delete_with_user' => false,
    ]);
}
add_action('init', __NAMESPACE__ . '\\register_type');

function configure_roles() {
    $admin = get_role('administrator');
    if (!$admin) return;
    $type = get_post_type_object(TYPE);
    // These are primitive capabilities. Singular edit/read/delete capabilities are mapped by WordPress.
    foreach (array_diff((array) $type->cap, ['edit_internal_guide', 'read_internal_guide', 'delete_internal_guide']) as $cap) {
        $admin->add_cap($cap);
    }
    $editor = get_role('editor');
    if (!$editor) {
        $editor = add_role('editor', 'Editor', array_fill_keys([
            'read', 'upload_files', 'edit_posts', 'edit_others_posts', 'edit_published_posts',
            'edit_private_posts', 'publish_posts', 'read_private_posts', 'delete_posts',
            'delete_others_posts', 'delete_published_posts', 'delete_private_posts',
        ], true));
    }
    if ($editor) {
        foreach ((array) $type->cap as $cap) {
            if ($cap !== READ) $editor->remove_cap($cap);
        }
        $editor->add_cap(READ);
    }
    update_option('internal_guides_roles_version', '1', false);
}
add_action('init', function () {
    if (get_option('internal_guides_roles_version') !== '1') configure_roles();
}, 20);

// Core auto-drafts and autosave revisions are recovery details, never a publishing step.
add_filter('wp_insert_post_data', function ($data) {
    if ($data['post_type'] !== TYPE || in_array($data['post_status'], ['auto-draft', 'trash'], true)
        || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return $data;
    $data['post_status'] = 'publish';
    $data['post_password'] = '';
    if ($data['post_date_gmt'] > current_time('mysql', true)) {
        $data['post_date'] = current_time('mysql');
        $data['post_date_gmt'] = current_time('mysql', true);
    }
    return $data;
});

function guide_url($id = 0) {
    return add_query_arg(array_filter(['page' => 'internal-guides', 'guide' => $id]), admin_url('admin.php'));
}
add_filter('post_type_link', function ($url, $post) {
    return $post->post_type === TYPE ? guide_url($post->ID) : $url;
}, 10, 2);

add_action('admin_menu', function () {
    add_menu_page('Internal Guides', 'Internal Guides', READ, 'internal-guides', __NAMESPACE__ . '\\render_library', 'dashicons-book-alt', 25);
    add_submenu_page('internal-guides', 'All Guides', 'All Guides', READ, 'internal-guides', __NAMESPACE__ . '\\render_library');
    add_submenu_page('internal-guides', 'Manage Guides', 'Manage Guides', 'edit_internal_guides', 'edit.php?post_type=' . TYPE);
    add_submenu_page('internal-guides', 'Add Guide', 'Add Guide', 'edit_internal_guides', 'post-new.php?post_type=' . TYPE);
});
add_filter('parent_file', function ($parent) {
    return get_current_screen()->post_type === TYPE ? 'internal-guides' : $parent;
});
add_filter('post_row_actions', function ($actions, $post) {
    if ($post->post_type === TYPE) {
        unset($actions['inline hide-if-no-js']);
        if ($post->post_status === 'publish') $actions['view'] = '<a href="' . esc_url(guide_url($post->ID)) . '">View</a>';
    }
    return $actions;
}, 10, 2);
add_filter('bulk_actions-edit-' . TYPE, function ($actions) { unset($actions['edit']); return $actions; });
add_filter('views_edit-' . TYPE, function ($views) {
    foreach (['draft', 'pending', 'future', 'private'] as $status) unset($views[$status]);
    if (isset($views['publish'])) $views['publish'] = str_replace('Published', 'Saved', $views['publish']);
    return $views;
});
add_filter('post_updated_messages', function ($messages) {
    $messages[TYPE] = array_fill(0, 11, 'Guide saved.');
    return $messages;
});

function render_library() {
    if (!current_user_can(READ)) wp_die('You cannot view Internal Guides.', '', ['response' => 403]);
    nocache_headers();
    $id = isset($_GET['guide']) ? absint($_GET['guide']) : 0;
    echo '<div class="wrap internal-guides-library">';
    if ($id) {
        $guide = get_post($id);
        if (!$guide || $guide->post_type !== TYPE || $guide->post_status !== 'publish' || !current_user_can('read_post', $id)) {
            wp_die('Guide not found.', '', ['response' => 404]);
        }
        echo '<p><a href="' . esc_url(guide_url()) . '">&larr; All Internal Guides</a></p>';
        echo '<h1>' . esc_html(get_the_title($guide)) . '</h1>';
        if (current_user_can('edit_post', $id)) echo '<p><a class="button" href="' . esc_url(get_edit_post_link($id)) . '">Edit Guide</a></p>';
        // The standard content pipeline renders saved WordPress blocks and embeds.
        global $post;
        $previous_post = $post;
        $post = $guide;
        setup_postdata($post);
        echo '<article class="internal-guide-content entry-content">' . apply_filters('the_content', $guide->post_content) . '</article>';
        $post = $previous_post;
        wp_reset_postdata();
    } else {
        echo '<h1>Internal Guides</h1><p>How-to content for using this tool.</p>';
        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        $page = max(1, absint($_GET['paged'] ?? 1));
        echo '<form method="get"><input type="hidden" name="page" value="internal-guides"><p class="search-box"><label class="screen-reader-text" for="guide-search">Search guides</label><input id="guide-search" type="search" name="s" value="' . esc_attr($search) . '"><button class="button">Search Guides</button></p></form>';
        if (current_user_can('edit_internal_guides')) echo '<p><a class="button button-primary" href="' . esc_url(admin_url('post-new.php?post_type=' . TYPE)) . '">Add Guide</a></p>';
        $query = new \WP_Query(['post_type' => TYPE, 'post_status' => 'publish', 'posts_per_page' => 20, 'paged' => $page, 's' => $search, 'orderby' => 'title', 'order' => 'ASC']);
        echo '<ul class="internal-guide-list">';
        foreach ($query->posts as $guide) echo '<li><a href="' . esc_url(guide_url($guide->ID)) . '">' . esc_html(get_the_title($guide) ?: '(Untitled guide)') . '</a></li>';
        echo '</ul>';
        if (!$query->posts) echo '<p>' . ($search ? 'No guides match your search.' : 'No guides yet.') . '</p>';
        echo wp_kses_post(paginate_links(['base' => add_query_arg(['s' => $search, 'paged' => '%#%'], guide_url()), 'format' => '', 'current' => $page, 'total' => $query->max_num_pages]));
    }
    echo '</div>';
}
add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'toplevel_page_internal-guides') return;
    wp_enqueue_style('wp-block-library');
    wp_enqueue_style('internal-guides-reader', plugins_url('assets/reader.css', __FILE__), [], '0.1.0');
});
add_action('enqueue_block_editor_assets', function () {
    if (get_current_screen()->post_type !== TYPE) return;
    wp_enqueue_script('internal-guides-editor', plugins_url('assets/editor.js', __FILE__), ['wp-data', 'wp-dom-ready', 'wp-editor'], '0.1.0', true);
    wp_enqueue_style('internal-guides-editor', plugins_url('assets/editor.css', __FILE__), [], '0.1.0');
});
