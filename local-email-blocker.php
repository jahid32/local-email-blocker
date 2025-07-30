<?php
/**
 * Plugin Name: Local Email Blocker
 * Description: Disables email sending in local development and stores emails in database for review
 * Version: 1.1.0
 * Author: Md Mostafizur Rahman
 * Author URI: https://github.com/jahid32
 * Plugin URI:https://wordpress.org/plugins/local-email-blocker
 * Text Domain: local-email-blocker
 * Domain Path: /languages
 * License: GPL-2.0+
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('LOCAL_EMAIL_BLOCKER_FILE')) {
    define('LOCAL_EMAIL_BLOCKER_FILE', __FILE__);
}

if (!defined('LOCAL_EMAIL_BLOCKER_PATH')) {
    define('LOCAL_EMAIL_BLOCKER_PATH', plugin_dir_path(LOCAL_EMAIL_BLOCKER_FILE));
}

if (!defined('LOCAL_EMAIL_BLOCKER_URL')) {
    define('LOCAL_EMAIL_BLOCKER_URL', plugin_dir_url(LOCAL_EMAIL_BLOCKER_FILE));
}

if (!defined('LOCAL_EMAIL_BLOCKER_VERSION')) {
    define('LOCAL_EMAIL_BLOCKER_VERSION', '1.1.0');
}

require_once LOCAL_EMAIL_BLOCKER_PATH . 'includes/class-local-email-blocker.php';

function local_email_blocker_activate() {
    Local_Email_Blocker::get_instance()->create_table();
}
register_activation_hook(LOCAL_EMAIL_BLOCKER_FILE, 'local_email_blocker_activate');

function local_email_blocker() {
    return Local_Email_Blocker::get_instance();
}

add_action('plugins_loaded', 'local_email_blocker_init');

function local_email_blocker_init() {
    local_email_blocker()->init();

    if (is_admin()) {
        require_once LOCAL_EMAIL_BLOCKER_PATH . 'includes/admin/class-local-email-blocker-admin.php';
        Local_Email_Blocker_Admin::get_instance();
    }
}


