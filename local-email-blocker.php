<?php
/**
 * Plugin Name: Local Email Blocker
 * Description: Disables email sending in local development and stores emails in database for review
 * Version: 1.2.0
 * Author: Md Mostafizur Rahman
 * Author URI: https://github.com/jahid32
 * Plugin URI:https://wordpress.org/plugins/local-email-blocker
 * Text Domain: local-email-blocker
 * License: GPL-2.0+
 * Requires at least: 5.0
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if ( ! defined( 'LEBDEV_FILE' ) ) {
    define( 'LEBDEV_FILE', __FILE__ );
}

if ( ! defined( 'LEBDEV_PATH' ) ) {
    define( 'LEBDEV_PATH', plugin_dir_path( LEBDEV_FILE ) );
}

if ( ! defined( 'LEBDEV_URL' ) ) {
    define( 'LEBDEV_URL', plugin_dir_url( LEBDEV_FILE ) );
}

if ( ! defined( 'LEBDEV_VERSION' ) ) {
    define( 'LEBDEV_VERSION', '1.2.0' );
}

require_once LEBDEV_PATH . 'vendor/autoload.php';

function lebdev_activate() {
    Jahid\EmailBlocker\EmailBlocker::get_instance()->create_table();
}
register_activation_hook( LEBDEV_FILE, 'lebdev_activate' );

function lebdev() {
    return Jahid\EmailBlocker\EmailBlocker::get_instance();
}

add_action( 'plugins_loaded', 'lebdev_init' );

function lebdev_init() {
    lebdev()->init();

    if ( is_admin() ) {
        Jahid\EmailBlocker\Admin::get_instance();
    }
}
