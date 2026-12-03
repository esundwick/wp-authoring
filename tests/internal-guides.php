<?php
/** Local integration test. Creates and removes its own temporary users and posts. */
require dirname(__DIR__) . '/wp-load.php';
function guide_check($ok, $label) {
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    echo "PASS: $label\n";
}
function guide_request($method, $path, $params = []) {
    $request = new WP_REST_Request($method, '/wp/v2/' . $path);
    $request->set_body_params($params);
    return rest_do_request($request);
}
$users = $posts = [];
try {
    guide_check(post_type_exists('internal_guide'), 'Internal Guides registered');
    $type = get_post_type_object('internal_guide');
    guide_check(!$type->public && !$type->publicly_queryable && $type->exclude_from_search && !$type->has_archive, 'guides excluded from public discovery');
    guide_check(post_type_supports('internal_guide', 'editor') && $type->show_in_rest && !post_type_supports('internal_guide', 'thumbnail'), 'block editor without featured image');
    foreach (['administrator', 'editor', 'author', 'subscriber'] as $role) {
        $users[$role] = wp_insert_user(['user_login' => 'guide-test-' . $role . '-' . uniqid(), 'user_pass' => wp_generate_password(), 'role' => $role]);
        guide_check(!is_wp_error($users[$role]), "$role fixture created");
    }
    wp_set_current_user($users['administrator']);
    $response = guide_request('POST', 'internal-guides', ['title' => 'Guide test secret ' . uniqid(), 'content' => '<!-- wp:paragraph --><p>Guide test body</p><!-- /wp:paragraph -->', 'status' => 'draft']);
    guide_check($response->get_status() === 201, 'administrator can create guide');
    $guide_id = $posts[] = $response->get_data()['id'];
    guide_check(get_post_status($guide_id) === 'publish', 'explicit Save immediately makes guide available');
    guide_check(guide_request('POST', "internal-guides/$guide_id", ['status' => 'future', 'date' => '2035-01-01T12:00:00'])->get_status() === 200 && get_post_status($guide_id) === 'publish', 'scheduling is normalized to immediate availability');
    $placeholder = $posts[] = wp_insert_post(['post_type' => 'internal_guide', 'post_status' => 'auto-draft']);
    guide_check(get_post_status($placeholder) === 'auto-draft', 'opening new editor does not publish empty guide');
    $ordinary = $posts[] = wp_insert_post(['post_type' => 'post', 'post_status' => 'draft', 'post_title' => 'Ordinary post fixture']);
    guide_check(get_post_status($ordinary) === 'draft', 'ordinary Post draft behavior preserved');
    foreach ([0, $users['author'], $users['subscriber']] as $uid) {
        wp_set_current_user($uid);
        guide_check(!current_user_can('read_post', $guide_id), 'unentitled user cannot read guide capability');
        foreach (['internal-guides', "internal-guides/$guide_id", "internal-guides/$guide_id?context=embed"] as $path) {
            // Request query parameters separately; rest_do_request takes a route, not a URL.
            $req = new WP_REST_Request('GET', '/wp/v2/' . strtok($path, '?'));
            if (str_contains($path, '?')) $req->set_param('context', 'embed');
            guide_check(rest_do_request($req)->get_status() >= 400, 'unentitled REST read denied');
        }
    }
    wp_set_current_user($users['editor']);
    guide_check(current_user_can('edit_posts') && current_user_can('publish_posts') && current_user_can('edit_others_posts'), 'Editor can write standard Posts');
    $post_response = guide_request('POST', 'posts', ['title' => 'Editor post fixture', 'content' => 'Editor can write Posts', 'status' => 'draft']);
    guide_check($post_response->get_status() === 201, 'Editor can create a standard Post through REST');
    $posts[] = $post_response->get_data()['id'];
    guide_check(guide_request('POST', "posts/$ordinary", ['content' => 'Editor changed another author post'])->get_status() === 200, 'Editor can edit another author Post');
    guide_check(current_user_can('read_internal_guides') && current_user_can('read_post', $guide_id), 'Editor can read guides');
    guide_check(!current_user_can('edit_post', $guide_id) && !current_user_can('delete_post', $guide_id) && !current_user_can('edit_internal_guides'), 'Editor has no guide mutation capabilities');
    guide_check(guide_request('GET', 'internal-guides')->get_status() === 200 && guide_request('GET', "internal-guides/$guide_id")->get_status() === 200, 'Editor can read guide collection and individual guide');
    $req = new WP_REST_Request('GET', '/wp/v2/internal-guides'); $req->set_param('context', 'edit');
    guide_check(rest_do_request($req)->get_status() === 403, 'Editor cannot request editing context');
    foreach ([['POST', 'internal-guides', ['title'=>'Forbidden']], ['POST', "internal-guides/$guide_id", ['content'=>'Forbidden']], ['DELETE', "internal-guides/$guide_id", []], ['POST', "internal-guides/$guide_id/autosaves", ['content'=>'Forbidden']]] as [$method, $path, $params]) {
        guide_check(guide_request($method, $path, $params)->get_status() === 403, 'Editor REST mutation denied');
    }
    guide_check(str_contains(get_post($guide_id)->post_content, 'Guide test body'), 'denied writes leave guide intact');
    wp_set_current_user(0);
    $req = new WP_REST_Request('GET', '/wp/v2/search'); $req->set_param('search', get_post($guide_id)->post_title);
    guide_check(rest_do_request($req)->get_data() === [], 'guides absent from public REST search');
    $req = new WP_REST_Request('GET', '/wp/v2/posts/' . $guide_id);
    guide_check(rest_do_request($req)->get_status() === 404, 'guide inaccessible through standard Posts API');
    wp_set_current_user($users['administrator']);
    guide_check(wp_trash_post($guide_id) && get_post_status($guide_id) === 'trash', 'administrator can trash guide');
    guide_check(wp_untrash_post($guide_id) && get_post_status($guide_id) === 'publish', 'restoring guide makes it available');
    echo "All Internal Guides integration tests passed.\n";
} finally {
    wp_set_current_user(0);
    foreach ($posts as $guide_id) wp_delete_post($guide_id, true);
    require_once ABSPATH . 'wp-admin/includes/user.php';
    foreach ($users as $uid) if (!is_wp_error($uid)) wp_delete_user($uid);
}
