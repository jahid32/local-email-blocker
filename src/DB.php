<?php
namespace Jahid\EmailBlocker;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class DB {

    private static $instance;
    private $table_name;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'lebdev_email_log';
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

    public function insert_email($args) {
        global $wpdb;
        $result = $wpdb->insert($this->table_name, $args);
        if ($result) {
            wp_cache_delete('leb_emails_count', 'leb_emails');
        }
        return $result;
    }

    public function get_emails($args = array()) {
        global $wpdb;
        $defaults = array(
            'number'  => 20,
            'offset'  => 0,
            'orderby' => 'id',
            'order'   => 'DESC',
        );
        $args = wp_parse_args($args, $defaults);

        $cache_key = 'leb_emails_' . md5(serialize($args));
        $emails = wp_cache_get($cache_key, 'leb_emails');

        if (false === $emails) {
            $emails = $wpdb->get_results($wpdb->prepare("SELECT * FROM " . esc_sql($this->table_name) . " ORDER BY %s %s LIMIT %d, %d", $args['orderby'], $args['order'], $args['offset'], $args['number']));
            wp_cache_set($cache_key, $emails, 'leb_emails', 3600);
        }

        return $emails;
    }

    public function get_email($id) {
        global $wpdb;
        $cache_key = 'leb_email_' . $id;
        $email = wp_cache_get($cache_key, 'leb_emails');

        if (false === $email) {
            $email = $wpdb->get_row($wpdb->prepare("SELECT * FROM " . esc_sql($this->table_name) . " WHERE id = %d", $id));
            wp_cache_set($cache_key, $email, 'leb_emails', 3600);
        }

        return $email;
    }

    public function delete_email($id) {
        global $wpdb;
        $result = $wpdb->delete($this->table_name, array('id' => $id), array('%d'));
        if ($result) {
            wp_cache_delete('leb_email_' . $id, 'leb_emails');
            wp_cache_delete('leb_emails_count', 'leb_emails');
        }
        return $result;
    }

    public function clear_all_emails() {
        global $wpdb;
        $result = $wpdb->query("TRUNCATE TABLE " . esc_sql($this->table_name));
        if ($result) {
            wp_cache_flush_group('leb_emails');
        }
        return $result;
    }

    public function count_emails() {
        global $wpdb;
        $cache_key = 'leb_emails_count';
        $count = wp_cache_get($cache_key, 'leb_emails');

        if (false === $count) {
            $count = (int) $wpdb->get_var("SELECT COUNT(id) FROM " . esc_sql($this->table_name));
            wp_cache_set($cache_key, $count, 'leb_emails', 3600);
        }

        return $count;
    }
}
