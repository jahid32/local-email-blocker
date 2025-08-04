<?php
namespace Jahid\EmailBlocker;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class Admin {

    private static $instance;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('wp_ajax_lebdev_get_email_details', array($this, 'get_email_details'));
        add_action('wp_ajax_lebdev_delete_email', array($this, 'delete_email'));
        add_action('wp_ajax_lebdev_clear_all_emails', array($this, 'clear_all_emails'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
        add_filter('set-screen-option', array($this, 'set_screen_option'), 10, 3);
    }

    public function set_screen_option($status, $option, $value) {
        if ('emails_per_page' == $option) {
            return $value;
        }
        return $status;
    }

    public function add_admin_menu() {
        $hook = add_menu_page(
            __('Email Blocker', 'local-email-blocker'),
            __('Email Blocker', 'local-email-blocker'),
            'manage_options',
            'lebdev-email-blocker',
            array($this, 'email_log_page'),
            'dashicons-email-alt',
            80
        );

        add_submenu_page(
            'lebdev-email-blocker',
            __('Email Log', 'local-email-blocker'),
            __('Email Log', 'local-email-blocker'),
            'manage_options',
            'lebdev-email-blocker',
            array($this, 'email_log_page')
        );

        add_submenu_page(
            'lebdev-email-blocker',
            __('Settings', 'local-email-blocker'),
            __('Settings', 'local-email-blocker'),
            'manage_options',
            'lebdev-settings',
            array($this, 'settings_page')
        );

        add_action("load-{$hook}", array($this, 'add_screen_options'));
    }

    public function register_settings() {
        register_setting('lebdev_settings', 'lebdev_block_emails', array('sanitize_callback' => 'absint'));
        register_setting('lebdev_settings', 'lebdev_smtp_bypass', array('sanitize_callback' => 'absint'));
        register_setting('lebdev_settings', 'lebdev_block_on_smtp', array('sanitize_callback' => 'absint'));

        add_settings_section(
            'lebdev_main_section',
            __('Email Blocking Settings', 'local-email-blocker'),
            array($this, 'settings_section_callback'),
            'lebdev_settings'
        );

        add_settings_field(
            'block_emails',
            __('Block Email Sending', 'local-email-blocker'),
            array($this, 'block_emails_callback'),
            'lebdev_settings',
            'lebdev_main_section'
        );

        add_settings_field(
            'block_on_smtp',
            __('Block Even With SMTP', 'local-email-blocker'),
            array($this, 'block_on_smtp_callback'),
            'lebdev_settings',
            'lebdev_main_section'
        );

        add_settings_field(
            'smtp_bypass',
            __('SMTP Configuration', 'local-email-blocker'),
            array($this, 'smtp_bypass_callback'),
            'lebdev_settings',
            'lebdev_main_section'
        );
    }

    public function settings_section_callback() {
        echo '<p>' . esc_html__('Configure when emails should be blocked and logged instead of sent.', 'local-email-blocker') . '</p>';
    }

    public function block_on_smtp_callback() {
        $option = get_option('lebdev_block_on_smtp', false);
        echo '<label><input type="checkbox" name="lebdev_block_on_smtp" value="1" ' . checked(1, $option, false) . ' /> ' . esc_html__('Always block emails, even if SMTP is configured', 'local-email-blocker') . '</label>';
        echo '<p class="description">' . esc_html__('When checked, this option will force all emails to be logged, overriding any active SMTP plugin settings. This is useful for debugging or forcing all emails to be logged on a live site.', 'local-email-blocker') . '</p>';
    }

    public function block_emails_callback() {
        $option = get_option('lebdev_block_emails', false);
        $is_local = EmailBlocker::get_instance()->is_local_development();

        echo '<label><input type="checkbox" name="lebdev_block_emails" value="1" ' . checked(1, $option, false) . ' /> ' . esc_html__('Block all outgoing emails (useful for staging environments)', 'local-email-blocker') . '</label>';

        if ($is_local) {
            echo '<p class="description" style="color: #d63638;"><strong>' . esc_html__('Note:', 'local-email-blocker') . '</strong> ' . esc_html__('Local development environment detected. Emails will be blocked automatically even if this option is unchecked.', 'local-email-blocker') . '</p>';
        } else {
            echo '<p class="description">' . esc_html__('When enabled, all emails will be intercepted and stored in the database instead of being sent. Perfect for staging environments.', 'local-email-blocker') . '</p>';
        }
    }

    public function smtp_bypass_callback() {
        $option = get_option('lebdev_smtp_bypass', false);
        $smtp_configured = EmailBlocker::get_instance()->is_smtp_configured();

        echo '<div style="margin-bottom: 15px;"><p><strong>' . esc_html__('SMTP Status:', 'local-email-blocker') . '</strong> ';
        if ($smtp_configured) {
            echo '<span style="color: #00a32a;">✓ ' . esc_html__('SMTP is configured', 'local-email-blocker') . '</span>';
        } else {
            echo '<span style="color: #d63638;">✗ ' . esc_html__('No SMTP configuration detected', 'local-email-blocker') . '</span>';
        }
        echo '</p></div>';

        echo '<label><input type="checkbox" name="lebdev_smtp_bypass" value="1" ' . checked(1, $option, false) . ' /> ' . esc_html__('Allow emails even without SMTP configuration', 'local-email-blocker') . '</label>';

        if (!$smtp_configured && !$option) {
            echo '<div class="notice notice-warning inline" style="margin-top: 10px;"><p><strong>' . esc_html__('Warning:', 'local-email-blocker') . '</strong> ' . esc_html__('No SMTP configuration detected. Emails are being blocked to prevent delivery issues.', 'local-email-blocker') . '</p><p>' . esc_html__('Either configure SMTP or check the option above to allow default mail delivery.', 'local-email-blocker') . '</p></div>';
        }

        echo '<p class="description">' . esc_html__('When SMTP is not configured, emails may fail to deliver or end up in spam. This plugin blocks emails in such cases unless you explicitly allow it.', 'local-email-blocker') . '</p>';
        echo '<div style="margin-top: 15px; padding: 10px; background: #f9f9f9; border-left: 4px solid #00a32a;"><h4 style="margin-top: 0;">' . esc_html__('Supported SMTP Plugins:', 'local-email-blocker') . '</h4><ul style="margin-bottom: 0;"><li>WP Mail SMTP</li><li>Easy WP SMTP</li><li>Post SMTP (Postman SMTP)</li><li>FluentSMTP</li><li>WP SMTP</li><li>' . esc_html__('Custom wp-config.php SMTP settings', 'local-email-blocker') . '</li></ul></div>';
    }

    public function add_screen_options() {
        $option = 'per_page';
        $args = array(
            'label'   => 'Emails per page',
            'default' => 20,
            'option'  => 'emails_per_page'
        );
        add_screen_option($option, $args);
    }

    public function email_log_page() {
        $email_list_table = new EmailListTable();
        $email_list_table->prepare_items();

        if ('delete' === $email_list_table->current_action()) {
            if (!isset($_REQUEST['email_id']) || !is_array($_REQUEST['email_id'])) {
                return;
            }

            $email_ids = array_map('absint', $_REQUEST['email_id']);

            foreach ($email_ids as $email_id) {
                DB::get_instance()->delete_email($email_id);
            }

            wp_cache_delete('leb_emails_count', 'leb_emails');

            wp_redirect(remove_query_arg(array('action', 'email_id')));
            exit;
        }

        require_once LEBDEV_PATH . 'templates/admin/email-log-page.php';
    }

    public function settings_page() {
        require_once LEBDEV_PATH . 'templates/admin/settings-page.php';
    }

    public function get_email_details() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'lebdev_get_email_details')) {
            wp_die('Security check failed');
        }

        $email_id = isset($_POST['email_id']) ? absint($_POST['email_id']) : 0;
        $email = DB::get_instance()->get_email($email_id);

        if ($email) {
            ob_start();
            include LEBDEV_PATH . 'templates/admin/email-details.php';
            $html = ob_get_clean();
            wp_send_json_success($html);
        } else {
            wp_send_json_error('Email not found');
        }
    }

    public function delete_email() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'lebdev_delete_email')) {
            wp_die('Security check failed');
        }

        $email_id = isset($_POST['email_id']) ? absint($_POST['email_id']) : 0;
        DB::get_instance()->delete_email($email_id);
        wp_cache_delete('leb_email_' . $email_id, 'leb_emails');
        wp_cache_delete('leb_emails_count', 'leb_emails');
        wp_send_json_success();
    }

    public function clear_all_emails() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'lebdev_clear_all_emails')) {
            wp_die('Security check failed');
        }

        DB::get_instance()->clear_all_emails();
        wp_cache_flush_group('leb_emails');
        wp_send_json_success();
    }

    public function enqueue_assets($hook) {
        if ('toplevel_page_lebdev-email-blocker' !== $hook && 'lebdev-email-blocker_page_lebdev-settings' !== $hook) {
            return;
        }

        wp_enqueue_style('lebdev-admin', LEBDEV_URL . 'assets/css/admin.css', array(), LEBDEV_VERSION);
        wp_enqueue_script('lebdev-admin', LEBDEV_URL . 'assets/js/admin.js', array('jquery'), LEBDEV_VERSION, true);

        wp_localize_script('lebdev-admin', 'lebdev', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => array(
                'get_email_details' => wp_create_nonce('lebdev_get_email_details'),
                'delete_email'      => wp_create_nonce('lebdev_delete_email'),
                'clear_all_emails'  => wp_create_nonce('lebdev_clear_all_emails'),
            ),
        ));
    }
}