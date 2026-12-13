<?php
namespace InternalGuides;
if (!defined('ABSPATH')) exit;

/** Published status alone must never make guides publicly readable through REST. */
class RestController extends \WP_REST_Posts_Controller {
    public function get_items_permissions_check($request) {
        if (!current_user_can(READ)) {
            return new \WP_Error('rest_cannot_read_guides', 'You cannot view Internal Guides.', ['status' => rest_authorization_required_code()]);
        }
        return parent::get_items_permissions_check($request);
    }

    public function check_read_permission($post) {
        return current_user_can(READ) && parent::check_read_permission($post);
    }
}
