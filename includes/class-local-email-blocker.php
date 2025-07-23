<?php

class Local_Email_Blocker {

    private static $instance;
    private $table_name;
    private $smtp_detected = false;
    private $block_this_email = false;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'local_email_log';
    }

    public function init() {
        add_action('init', array($this, 'check_blocking_status'));
        register_activation_hook(LOCAL_EMAIL_BLOCKER_FILE, array($this, 'create_table'));
        register_deactivation_hook(LOCAL_EMAIL_BLOCKER_FILE, array($this, 'cleanup'));
    }

    public function check_blocking_status() {
        if ($this->should_block_emails()) {
            add_filter('wp_mail', array($this, 'intercept_email'), 999);
            add_action('phpmailer_init', array($this, 'prevent_sending'), 999);
        }
    }

    public function should_block_emails() {
        if (get_option('local_email_blocker_block_on_smtp', false)) {
            return true;
        }

        if (get_option('local_email_blocker_block_emails', false)) {
            return true;
        }

        if ($this->is_local_development()) {
            return true;
        }

        if (!get_option('local_email_blocker_smtp_bypass', false) && !$this->is_smtp_configured()) {
            return true;
        }

        return false;
    }

    public function is_smtp_configured() {
        if (function_exists('wp_mail_smtp')) {
            $wp_mail_smtp_options = get_option('wp_mail_smtp', array());
            if (!empty($wp_mail_smtp_options['mail']['mailer']) && $wp_mail_smtp_options['mail']['mailer'] !== 'mail') {
                return true;
            }
        }

        if (function_exists('swpsmtp_init')) {
            $swpsmtp_options = get_option('swpsmtp_options', array());
            if (!empty($swpsmtp_options['smtp_settings']['host'])) {
                return true;
            }
        }

        if (class_exists('WPSMTPPlugin')) {
            $wpsmtp_options = get_option('wp_smtp_options', array());
            if (!empty($wpsmtp_options['host'])) {
                return true;
            }
        }

        if (class_exists('PostmanWpMail')) {
            $postman_options = get_option('postman_options', array());
            if (!empty($postman_options['hostname'])) {
                return true;
            }
        }

        if (defined('SMTP_HOST') && defined('SMTP_USER') && defined('SMTP_PASS')) {
            return true;
        }

        if (function_exists('fluentMail')) {
            $fluent_settings = get_option('fluentmail-settings', array());
            if (!empty($fluent_settings['connections'])) {
                return true;
            }
        }

        add_action('phpmailer_init', array($this, 'check_phpmailer_smtp'));
        $this->smtp_detected = false;

        remove_filter('wp_mail', array($this, 'intercept_email'), 999);
        wp_mail('test@example.com', 'SMTP Test', 'Test');
        add_filter('wp_mail', array($this, 'intercept_email'), 999);

        remove_action('phpmailer_init', array($this, 'check_phpmailer_smtp'));

        return $this->smtp_detected;
    }

    public function check_phpmailer_smtp($phpmailer) {
        if ($phpmailer->isSMTP()) {
            $this->smtp_detected = true;
        }
    }

    public function is_local_development() {
        $local_hosts = array('localhost', '127.0.0.1', '::1', '.local', '.test', '.dev');
        $server_name = isset($_SERVER['SERVER_NAME']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_NAME'])) : '';

        foreach ($local_hosts as $local_host) {
            if (strpos($server_name, $local_host) !== false) {
                return true;
            }
        }

        if ((defined('WP_DEBUG') && WP_DEBUG) || (defined('LOCAL_EMAIL_BLOCKER') && LOCAL_EMAIL_BLOCKER)) {
            return true;
        }

        return false;
    }

    public function intercept_email($args) {
        global $wpdb;

        $email_data = array(
            'to_email'    => is_array($args['to']) ? implode(', ', $args['to']) : $args['to'],
            'subject'     => $args['subject'],
            'message'     => $args['message'],
            'headers'     => is_array($args['headers']) ? implode("\n", $args['headers']) : $args['headers'],
            'attachments' => is_array($args['attachments']) ? serialize($args['attachments']) : $args['attachments'],
            'created_at'  => current_time('mysql'),
        );

        $wpdb->insert($this->table_name, $email_data);
        $this->block_this_email = true;
        return true;
    }

    public function prevent_sending($phpmailer) {
        if ($this->block_this_email) {
            $this->block_this_email = false;
            $phpmailer->clearAllRecipients();
        }
    }

    public function create_table() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$this->table_name} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            to_email varchar(255) NOT NULL,
            subject varchar(255) NOT NULL,
            message longtext NOT NULL,
            headers text,
            attachments text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function cleanup() {
        // Optional: Add a setting to control this
        // global $wpdb;
        // $wpdb->query("DROP TABLE IF EXISTS {$this->table_name}");
    }
}
