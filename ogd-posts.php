<?php
/*
Plugin Name: OGD Posts
Plugin URI: https://ogrodutit.com/wp-plugins/ogd-posts
Description: Lightweight frontend post writing for WordPress. Members whose role allows adding posts can write and publish from any page — no wp-admin, no dashboard, ever.
Version: 1.1.2
Author: Ogrodut IT
Author URI: https://ogrodutit.com
Copyright (c) 2026 Ogrodut IT
License: GPL-2.0-or-later
Text Domain: ogd-posts
*/

if (!defined('ABSPATH')) {
    exit;
}

define('OGD_POSTS_VERSION', '1.1.2');
define('OGD_POSTS_DIR', plugin_dir_path(__FILE__));
define('OGD_POSTS_URL', plugin_dir_url(__FILE__));

require_once OGD_POSTS_DIR . 'includes/class-ogd-posts-admin.php';
require_once OGD_POSTS_DIR . 'includes/class-ogd-posts-form.php';

function ogd_posts_settings()
{
    $defaults = array(
        'min_capability' => 'edit_posts',
        'force_pending' => 0,
        'show_image' => 1,
        'show_category' => 1,
        'show_tags' => 1,
        'show_excerpt' => 0,
        'default_category' => 0,
        'msg_published' => __('Your post is now live. Thank you for writing with us!', 'ogd-posts'),
        'msg_pending' => __('Your post has been received and is waiting for review.', 'ogd-posts'),
        'msg_draft' => __('Your draft has been saved.', 'ogd-posts'),
        'msg_denied' => __('Your account does not have permission to add posts.', 'ogd-posts'),
        'msg_error' => __('Something went wrong while saving your post. Please try again.', 'ogd-posts'),
    );
    $saved = get_option('ogd_posts_settings', array());
    if (!is_array($saved)) {
        $saved = array();
    }
    return array_merge($defaults, $saved);
}

function ogd_posts_activate()
{
    if (get_option('ogd_posts_settings') === false && get_option('postlite_settings') !== false) {
        add_option('ogd_posts_settings', get_option('postlite_settings'));
    }
    if (get_option('ogd_posts_settings') === false) {
        add_option('ogd_posts_settings', array(
            'min_capability' => 'edit_posts',
            'force_pending' => 0,
            'show_image' => 1,
            'show_category' => 1,
            'show_tags' => 1,
            'show_excerpt' => 0,
            'default_category' => 0,
        ));
    }
}
register_activation_hook(__FILE__, 'ogd_posts_activate');

add_action('init', array('OGD_Posts_Form', 'init'));
add_action('admin_menu', array('OGD_Posts_Admin', 'menu'));
add_action('admin_init', array('OGD_Posts_Admin', 'register'));
