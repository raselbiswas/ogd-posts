<?php

if (!defined('ABSPATH')) {
    exit;
}

class OGD_Posts_Form
{
    public static function init()
    {
        add_shortcode('ogd-posts', array(__CLASS__, 'render_form'));
        add_shortcode('ogd_posts_my_posts', array(__CLASS__, 'render_my_posts'));
        add_shortcode('postlite', array(__CLASS__, 'render_form'));
        add_shortcode('postlite_my_posts', array(__CLASS__, 'render_my_posts'));
        add_action('admin_post_ogd_posts_submit', array(__CLASS__, 'handle_submit'));
        add_action('admin_post_nopriv_ogd_posts_submit', array(__CLASS__, 'handle_guest'));
        add_action('wp_ajax_ogd_posts_create_category', array(__CLASS__, 'ajax_create_category'));
    }

    private static function enqueue()
    {
        wp_enqueue_style('ogd-posts-frontend', OGD_POSTS_URL . 'assets/css/frontend.css', array(), OGD_POSTS_VERSION);
        wp_enqueue_script('ogd-posts-frontend', OGD_POSTS_URL . 'assets/js/frontend.js', array(), OGD_POSTS_VERSION, true);
        wp_localize_script('ogd-posts-frontend', 'ogdPosts', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ogd_posts_new_category'),
        ));
    }

    private static function return_url()
    {
        $url = get_permalink();
        if (!$url) {
            $url = home_url('/');
        }
        return $url;
    }

    public static function render_form($atts)
    {
        self::enqueue();
        $s = ogd_posts_settings();

        if (!is_user_logged_in()) {
            $login = wp_login_url(self::return_url());
            return '<div class="ogd-posts-wrap"><div class="ogd-posts-notice ogd-posts-info">'
                . esc_html__('Please log in to write a post.', 'ogd-posts')
                . ' <a class="ogd-posts-btn ogd-posts-btn-small" href="' . esc_url($login) . '">' . esc_html__('Log In', 'ogd-posts') . '</a></div></div>';
        }

        if (!current_user_can('edit_posts') || !current_user_can($s['min_capability'])) {
            return '<div class="ogd-posts-wrap"><div class="ogd-posts-notice ogd-posts-error">' . esc_html($s['msg_denied']) . '</div></div>';
        }

        $out = '<div class="ogd-posts-wrap">';
        $out .= self::status_notice($s);

        $can_publish = current_user_can('publish_posts') && empty($s['force_pending']);
        $default_cat = (int) $s['default_category'] > 0 ? (int) $s['default_category'] : (int) get_option('default_category');
        $categories = get_categories(array('hide_empty' => false));

        ob_start();
        ?>
        <form class="ogd-posts-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="ogd_posts_submit">
            <input type="hidden" name="return_url" value="<?php echo esc_url(self::return_url()); ?>">
            <?php wp_nonce_field('ogd_posts_submit'); ?>
            <div class="ogd-posts-field">
                <label for="ogd-posts-title"><?php esc_html_e('Post Title', 'ogd-posts'); ?> <span class="ogd-posts-req">*</span></label>
                <input type="text" id="ogd-posts-title" name="ogd_posts_title" required placeholder="<?php echo esc_attr__('Write a clear, interesting title', 'ogd-posts'); ?>">
            </div>
            <div class="ogd-posts-field">
                <label><?php esc_html_e('Content', 'ogd-posts'); ?> <span class="ogd-posts-req">*</span></label>
                <?php
                wp_editor('', 'ogd_posts_content', array(
                    'teeny' => true,
                    'media_buttons' => current_user_can('upload_files'),
                    'textarea_rows' => 12,
                    'quicktags' => true,
                ));
                ?>
            </div>
            <?php if (!empty($s['show_image']) && current_user_can('upload_files')) : ?>
            <div class="ogd-posts-field">
                <label for="ogd-posts-image"><?php esc_html_e('Featured Image', 'ogd-posts'); ?></label>
                <div class="ogd-posts-upload">
                    <input type="file" id="ogd-posts-image" name="ogd_posts_image" accept="image/*">
                    <div class="ogd-posts-preview" id="ogd-posts-preview"></div>
                </div>
            </div>
            <?php endif; ?>
            <?php if (!empty($s['show_category'])) : ?>
            <div class="ogd-posts-field">
                <label for="ogd-posts-category"><?php esc_html_e('Category', 'ogd-posts'); ?></label>
                <select id="ogd-posts-category" name="ogd_posts_category">
                    <?php foreach ($categories as $cat) : ?>
                        <option value="<?php echo esc_attr($cat->term_id); ?>" <?php selected($default_cat, $cat->term_id); ?>><?php echo esc_html($cat->name); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="ogd-posts-btn ogd-posts-btn-small ogd-posts-newcat-toggle" id="ogd-posts-newcat-toggle"><?php esc_html_e('+ New category', 'ogd-posts'); ?></button>
                <div class="ogd-posts-newcat" id="ogd-posts-newcat" hidden>
                    <input type="text" id="ogd-posts-newcat-name" name="ogd_posts_new_category" placeholder="<?php echo esc_attr__('New category name', 'ogd-posts'); ?>">
                    <button type="button" class="ogd-posts-btn ogd-posts-btn-small" id="ogd-posts-newcat-add"><?php esc_html_e('Add', 'ogd-posts'); ?></button>
                    <span class="ogd-posts-newcat-msg" id="ogd-posts-newcat-msg"></span>
                </div>
            </div>
            <?php endif; ?>
            <?php if (!empty($s['show_tags'])) : ?>
            <div class="ogd-posts-field">
                <label for="ogd-posts-tags"><?php esc_html_e('Tags', 'ogd-posts'); ?></label>
                <input type="text" id="ogd-posts-tags" name="ogd_posts_tags" placeholder="<?php echo esc_attr__('Separate tags with commas', 'ogd-posts'); ?>">
            </div>
            <?php endif; ?>
            <?php if (!empty($s['show_excerpt'])) : ?>
            <div class="ogd-posts-field">
                <label for="ogd-posts-excerpt"><?php esc_html_e('Excerpt', 'ogd-posts'); ?></label>
                <textarea id="ogd-posts-excerpt" name="ogd_posts_excerpt" rows="3" placeholder="<?php echo esc_attr__('A short summary of your post (optional)', 'ogd-posts'); ?>"></textarea>
            </div>
            <?php endif; ?>
            <div class="ogd-posts-actions">
                <?php if ($can_publish) : ?>
                    <button type="submit" name="ogd_posts_action" value="publish" class="ogd-posts-btn ogd-posts-btn-primary"><?php esc_html_e('Publish Post', 'ogd-posts'); ?></button>
                <?php else : ?>
                    <button type="submit" name="ogd_posts_action" value="pending" class="ogd-posts-btn ogd-posts-btn-primary"><?php esc_html_e('Submit for Review', 'ogd-posts'); ?></button>
                <?php endif; ?>
                <button type="submit" name="ogd_posts_action" value="draft" class="ogd-posts-btn ogd-posts-btn-light" formnovalidate><?php esc_html_e('Save Draft', 'ogd-posts'); ?></button>
            </div>
        </form>
        <?php
        $out .= ob_get_clean();
        $out .= '</div>';
        return $out;
    }

    private static function status_notice($s)
    {
        if (!isset($_GET['ogd_posts_status'])) {
            return '';
        }
        $status = sanitize_key(wp_unslash($_GET['ogd_posts_status']));
        $post_id = isset($_GET['ogd_posts_post']) ? (int) $_GET['ogd_posts_post'] : 0;
        $warnings = '';
        if (isset($_GET['ogd_posts_image_failed'])) {
            $warnings .= '<div class="ogd-posts-notice ogd-posts-error">' . esc_html__('Your post was saved, but the featured image could not be uploaded.', 'ogd-posts') . '</div>';
        }
        if (isset($_GET['ogd_posts_cat_failed'])) {
            $warnings .= '<div class="ogd-posts-notice ogd-posts-error">' . esc_html__('Your post was saved, but the new category could not be created, so another category was used.', 'ogd-posts') . '</div>';
        }
        if ($status === 'publish') {
            $html = '<div class="ogd-posts-notice ogd-posts-success">' . esc_html($s['msg_published']);
            if ($post_id > 0) {
                $link = get_permalink($post_id);
                if ($link) {
                    $html .= ' <a href="' . esc_url($link) . '">' . esc_html__('View Post', 'ogd-posts') . '</a>';
                }
            }
            return $html . '</div>' . $warnings;
        }
        if ($status === 'pending') {
            return '<div class="ogd-posts-notice ogd-posts-pending">' . esc_html($s['msg_pending']) . '</div>' . $warnings;
        }
        if ($status === 'draft') {
            return '<div class="ogd-posts-notice ogd-posts-success">' . esc_html($s['msg_draft']) . '</div>' . $warnings;
        }
        if ($status === 'error') {
            $reason = isset($_GET['ogd_posts_error']) ? sanitize_key(wp_unslash($_GET['ogd_posts_error'])) : 'save';
            if ($reason === 'security') {
                $message = __('Security check failed. Please reload the page and try again.', 'ogd-posts');
            } elseif ($reason === 'permission') {
                $message = $s['msg_denied'];
            } elseif ($reason === 'title') {
                $message = __('Please add a title to your post before saving.', 'ogd-posts');
            } else {
                $message = $s['msg_error'];
            }
            return '<div class="ogd-posts-notice ogd-posts-error">' . esc_html($message) . '</div>';
        }
        return '';
    }

    public static function render_my_posts($atts)
    {
        self::enqueue();
        if (!is_user_logged_in()) {
            return '';
        }
        $posts = get_posts(array(
            'author' => get_current_user_id(),
            'post_type' => 'post',
            'post_status' => array('publish', 'pending', 'draft', 'future'),
            'numberposts' => 20,
            'orderby' => 'date',
            'order' => 'DESC',
        ));
        $out = '<div class="ogd-posts-wrap ogd-posts-my-posts">';
        $out .= '<h3 class="ogd-posts-my-title">' . esc_html__('My Posts', 'ogd-posts') . '</h3>';
        if (empty($posts)) {
            $out .= '<p class="ogd-posts-empty">' . esc_html__('You have not written any posts yet.', 'ogd-posts') . '</p>';
        } else {
            $labels = array(
                'publish' => array(__('Published', 'ogd-posts'), 'ogd-posts-badge-green'),
                'pending' => array(__('Pending Review', 'ogd-posts'), 'ogd-posts-badge-amber'),
                'draft' => array(__('Draft', 'ogd-posts'), 'ogd-posts-badge-gray'),
                'future' => array(__('Scheduled', 'ogd-posts'), 'ogd-posts-badge-blue'),
            );
            $out .= '<div class="ogd-posts-list">';
            foreach ($posts as $post) {
                $badge = isset($labels[$post->post_status]) ? $labels[$post->post_status] : array($post->post_status, 'ogd-posts-badge-gray');
                $title = get_the_title($post);
                if ($title === '') {
                    $title = __('(No title)', 'ogd-posts');
                }
                $out .= '<div class="ogd-posts-row">';
                $out .= '<div class="ogd-posts-row-main">';
                if ($post->post_status === 'publish') {
                    $out .= '<a class="ogd-posts-row-title" href="' . esc_url(get_permalink($post)) . '">' . esc_html($title) . '</a>';
                } else {
                    $out .= '<span class="ogd-posts-row-title">' . esc_html($title) . '</span>';
                }
                $out .= '<span class="ogd-posts-row-date">' . esc_html(get_the_date('', $post)) . '</span>';
                $out .= '</div>';
                $out .= '<span class="ogd-posts-badge ' . esc_attr($badge[1]) . '">' . esc_html($badge[0]) . '</span>';
                $out .= '</div>';
            }
            $out .= '</div>';
        }
        $out .= '</div>';
        return $out;
    }

    public static function handle_guest()
    {
        wp_safe_redirect(wp_login_url(home_url('/')));
        exit;
    }

    public static function handle_submit()
    {
        $return = isset($_POST['return_url']) ? wp_validate_redirect(wp_unslash($_POST['return_url']), home_url('/')) : home_url('/');
        if (!is_user_logged_in()) {
            wp_safe_redirect(wp_login_url($return));
            exit;
        }
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'ogd_posts_submit')) {
            wp_safe_redirect(add_query_arg(array('ogd_posts_status' => 'error', 'ogd_posts_error' => 'security'), $return));
            exit;
        }
        $s = ogd_posts_settings();
        if (!current_user_can('edit_posts') || !current_user_can($s['min_capability'])) {
            wp_safe_redirect(add_query_arg(array('ogd_posts_status' => 'error', 'ogd_posts_error' => 'permission'), $return));
            exit;
        }

        $title = isset($_POST['ogd_posts_title']) ? sanitize_text_field(wp_unslash($_POST['ogd_posts_title'])) : '';
        if ($title === '') {
            wp_safe_redirect(add_query_arg(array('ogd_posts_status' => 'error', 'ogd_posts_error' => 'title'), $return));
            exit;
        }
        $content = isset($_POST['ogd_posts_content']) ? wp_kses_post(wp_unslash($_POST['ogd_posts_content'])) : '';
        $excerpt = isset($_POST['ogd_posts_excerpt']) ? sanitize_textarea_field(wp_unslash($_POST['ogd_posts_excerpt'])) : '';
        $action = isset($_POST['ogd_posts_action']) ? sanitize_key(wp_unslash($_POST['ogd_posts_action'])) : 'pending';

        if ($action === 'draft') {
            $status = 'draft';
        } elseif ($action === 'publish' && current_user_can('publish_posts') && empty($s['force_pending'])) {
            $status = 'publish';
        } else {
            $status = 'pending';
        }

        $post_args = array(
            'post_title' => $title,
            'post_content' => $content,
            'post_excerpt' => $excerpt,
            'post_status' => $status,
            'post_author' => get_current_user_id(),
            'post_type' => 'post',
        );

        if (!empty($s['show_category'])) {
            $cat_id = 0;
            $cat_failed = false;
            $new_cat = isset($_POST['ogd_posts_new_category']) ? sanitize_text_field(wp_unslash($_POST['ogd_posts_new_category'])) : '';
            if ($new_cat !== '') {
                $found = term_exists($new_cat, 'category');
                if ($found) {
                    $cat_id = (int) $found['term_id'];
                } else {
                    $created = wp_insert_term($new_cat, 'category');
                    if (!is_wp_error($created) && isset($created['term_id'])) {
                        $cat_id = (int) $created['term_id'];
                    } else {
                        $cat_failed = true;
                    }
                }
            }
            if ($cat_id === 0 && isset($_POST['ogd_posts_category'])) {
                $cat = (int) $_POST['ogd_posts_category'];
                if ($cat > 0 && term_exists($cat, 'category')) {
                    $cat_id = $cat;
                }
            }
            if ($cat_id > 0) {
                $post_args['post_category'] = array($cat_id);
            }
        } elseif ((int) $s['default_category'] > 0) {
            $post_args['post_category'] = array((int) $s['default_category']);
        }

        if (!empty($s['show_tags']) && isset($_POST['ogd_posts_tags'])) {
            $tags = sanitize_text_field(wp_unslash($_POST['ogd_posts_tags']));
            if ($tags !== '') {
                $post_args['tags_input'] = array_map('trim', explode(',', $tags));
            }
        }

        $post_id = wp_insert_post($post_args, true);
        if (is_wp_error($post_id) || !$post_id) {
            wp_safe_redirect(add_query_arg(array('ogd_posts_status' => 'error', 'ogd_posts_error' => 'save'), $return));
            exit;
        }

        $image_failed = false;
        if (!empty($s['show_image']) && current_user_can('upload_files') && !empty($_FILES['ogd_posts_image']['name'])) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            $attach_id = media_handle_upload('ogd_posts_image', $post_id);
            if (is_int($attach_id) && $attach_id > 0) {
                set_post_thumbnail($post_id, $attach_id);
            } else {
                $image_failed = true;
            }
        }

        $redirect_args = array('ogd_posts_status' => $status, 'ogd_posts_post' => $post_id);
        if ($image_failed) {
            $redirect_args['ogd_posts_image_failed'] = 1;
        }
        if (!empty($cat_failed)) {
            $redirect_args['ogd_posts_cat_failed'] = 1;
        }
        wp_safe_redirect(add_query_arg($redirect_args, $return));
        exit;
    }

    public static function ajax_create_category()
    {
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Please log in.', 'ogd-posts')), 401);
        }
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'ogd_posts_new_category')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'ogd-posts')), 403);
        }
        $s = ogd_posts_settings();
        if (!current_user_can('edit_posts') || !current_user_can($s['min_capability'])) {
            wp_send_json_error(array('message' => __('You do not have permission to add categories.', 'ogd-posts')), 403);
        }
        $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        if ($name === '') {
            wp_send_json_error(array('message' => __('Enter a category name.', 'ogd-posts')));
        }
        $existing = term_exists($name, 'category');
        if ($existing) {
            wp_send_json_success(array('term_id' => (int) $existing['term_id'], 'name' => $name, 'exists' => true));
        }
        $created = wp_insert_term($name, 'category');
        if (is_wp_error($created)) {
            wp_send_json_error(array('message' => $created->get_error_message()));
        }
        wp_send_json_success(array('term_id' => (int) $created['term_id'], 'name' => $name, 'exists' => false));
    }
}
