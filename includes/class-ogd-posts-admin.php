<?php

if (!defined('ABSPATH')) {
    exit;
}

class OGD_Posts_Admin
{
    public static function menu()
    {
        add_menu_page(
            __('OGD Posts', 'ogd-posts'),
            __('OGD Posts', 'ogd-posts'),
            'manage_options',
            'ogd-posts',
            array(__CLASS__, 'page'),
            'dashicons-edit-page',
            30
        );
    }

    public static function register()
    {
        register_setting('ogd_posts_settings_group', 'ogd_posts_settings', array(__CLASS__, 'sanitize'));
    }

    public static function sanitize($input)
    {
        if (!is_array($input)) {
            $input = array();
        }
        $caps = array('edit_posts', 'publish_posts', 'edit_others_posts', 'manage_options');
        $out = array();
        $out['min_capability'] = isset($input['min_capability']) && in_array($input['min_capability'], $caps, true) ? $input['min_capability'] : 'edit_posts';
        $out['force_pending'] = !empty($input['force_pending']) ? 1 : 0;
        $out['show_image'] = !empty($input['show_image']) ? 1 : 0;
        $out['show_category'] = !empty($input['show_category']) ? 1 : 0;
        $out['show_tags'] = !empty($input['show_tags']) ? 1 : 0;
        $out['show_excerpt'] = !empty($input['show_excerpt']) ? 1 : 0;
        $out['default_category'] = isset($input['default_category']) ? (int) $input['default_category'] : 0;
        $text_keys = array('msg_published', 'msg_pending', 'msg_draft', 'msg_denied', 'msg_error');
        foreach ($text_keys as $key) {
            $out[$key] = isset($input[$key]) ? sanitize_text_field($input[$key]) : '';
        }
        return $out;
    }

    public static function page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $s = ogd_posts_settings();
        $categories = get_categories(array('hide_empty' => false));
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('OGD Posts Settings', 'ogd-posts'); ?></h1>
            <?php settings_errors(); ?>
            <p><?php esc_html_e('Put the shortcode', 'ogd-posts'); ?> <code>[ogd-posts]</code> <?php esc_html_e('on any page to show the writing form, and', 'ogd-posts'); ?> <code>[ogd_posts_my_posts]</code> <?php esc_html_e('to show each writer their own posts. Writers never need to enter wp-admin.', 'ogd-posts'); ?></p>
            <form method="post" action="options.php">
                <?php settings_fields('ogd_posts_settings_group'); ?>
                <table class="form-table">
                    <tr>
                        <th><label for="pl-min-cap"><?php esc_html_e('Who can add posts', 'ogd-posts'); ?></label></th>
                        <td>
                            <select id="pl-min-cap" name="ogd_posts_settings[min_capability]">
                                <option value="edit_posts" <?php selected($s['min_capability'], 'edit_posts'); ?>><?php esc_html_e('Contributors and above', 'ogd-posts'); ?></option>
                                <option value="publish_posts" <?php selected($s['min_capability'], 'publish_posts'); ?>><?php esc_html_e('Authors and above', 'ogd-posts'); ?></option>
                                <option value="edit_others_posts" <?php selected($s['min_capability'], 'edit_others_posts'); ?>><?php esc_html_e('Editors and above', 'ogd-posts'); ?></option>
                                <option value="manage_options" <?php selected($s['min_capability'], 'manage_options'); ?>><?php esc_html_e('Administrators only', 'ogd-posts'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e('Review first', 'ogd-posts'); ?></th>
                        <td><label><input type="checkbox" name="ogd_posts_settings[force_pending]" value="1" <?php checked($s['force_pending'], 1); ?>> <?php esc_html_e('Every post waits for review, even from users who can normally publish', 'ogd-posts'); ?></label></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e('Form fields', 'ogd-posts'); ?></th>
                        <td>
                            <label><input type="checkbox" name="ogd_posts_settings[show_image]" value="1" <?php checked($s['show_image'], 1); ?>> <?php esc_html_e('Featured image upload', 'ogd-posts'); ?></label><br>
                            <label><input type="checkbox" name="ogd_posts_settings[show_category]" value="1" <?php checked($s['show_category'], 1); ?>> <?php esc_html_e('Category picker', 'ogd-posts'); ?></label><br>
                            <label><input type="checkbox" name="ogd_posts_settings[show_tags]" value="1" <?php checked($s['show_tags'], 1); ?>> <?php esc_html_e('Tags field', 'ogd-posts'); ?></label><br>
                            <label><input type="checkbox" name="ogd_posts_settings[show_excerpt]" value="1" <?php checked($s['show_excerpt'], 1); ?>> <?php esc_html_e('Excerpt field', 'ogd-posts'); ?></label>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="pl-def-cat"><?php esc_html_e('Default category', 'ogd-posts'); ?></label></th>
                        <td>
                            <select id="pl-def-cat" name="ogd_posts_settings[default_category]">
                                <option value="0"><?php esc_html_e('Site default', 'ogd-posts'); ?></option>
                                <?php foreach ($categories as $cat) : ?>
                                    <option value="<?php echo esc_attr($cat->term_id); ?>" <?php selected($s['default_category'], $cat->term_id); ?>><?php echo esc_html($cat->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="pl-msg-pub"><?php esc_html_e('Message: published', 'ogd-posts'); ?></label></th>
                        <td><input type="text" id="pl-msg-pub" name="ogd_posts_settings[msg_published]" class="large-text" value="<?php echo esc_attr($s['msg_published']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label for="pl-msg-pen"><?php esc_html_e('Message: waiting for review', 'ogd-posts'); ?></label></th>
                        <td><input type="text" id="pl-msg-pen" name="ogd_posts_settings[msg_pending]" class="large-text" value="<?php echo esc_attr($s['msg_pending']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label for="pl-msg-draft"><?php esc_html_e('Message: draft saved', 'ogd-posts'); ?></label></th>
                        <td><input type="text" id="pl-msg-draft" name="ogd_posts_settings[msg_draft]" class="large-text" value="<?php echo esc_attr($s['msg_draft']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label for="pl-msg-denied"><?php esc_html_e('Message: no permission', 'ogd-posts'); ?></label></th>
                        <td><input type="text" id="pl-msg-denied" name="ogd_posts_settings[msg_denied]" class="large-text" value="<?php echo esc_attr($s['msg_denied']); ?>"></td>
                    </tr>
                    <tr>
                        <th><label for="pl-msg-error"><?php esc_html_e('Message: save failed', 'ogd-posts'); ?></label></th>
                        <td><input type="text" id="pl-msg-error" name="ogd_posts_settings[msg_error]" class="large-text" value="<?php echo esc_attr($s['msg_error']); ?>"></td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
