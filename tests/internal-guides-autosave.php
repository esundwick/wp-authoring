<?php
// A separate process is intentional: WordPress defines DOING_AUTOSAVE for the
// remainder of the request, unlike explicit Save requests.
require dirname(__DIR__) . '/wp-load.php';
function check_guide_autosave($ok, $label) {
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    echo "PASS: $label\n";
}
$guide_id = 0;
$admin = get_users(['role' => 'administrator', 'number' => 1])[0];
wp_set_current_user($admin->ID);
try {
    $guide_id = wp_insert_post(['post_type' => 'internal_guide', 'post_status' => 'auto-draft', 'post_author' => $admin->ID]);
    $request = new WP_REST_Request('POST', "/wp/v2/internal-guides/$guide_id/autosaves");
    $request->set_body_params(['title' => 'Unfinished autosave fixture', 'content' => 'Not ready for the library', 'status' => 'draft']);
    $response = rest_do_request($request);
    check_guide_autosave($response->get_status() < 300, 'administrator autosave succeeds');
    check_guide_autosave(in_array(get_post_status($guide_id), ['draft', 'auto-draft'], true), 'autosave does not publish unfinished guide');
    check_guide_autosave(get_post($guide_id)->post_content === 'Not ready for the library', 'autosave preserves recoverable work');
    $library = new WP_Query(['post_type' => 'internal_guide', 'post_status' => 'publish', 'post__in' => [$guide_id]]);
    check_guide_autosave(!$library->posts, 'unfinished autosave absent from guide library');
} finally {
    if ($guide_id) wp_delete_post($guide_id, true);
}
