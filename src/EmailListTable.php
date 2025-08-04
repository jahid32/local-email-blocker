<?php
namespace Jahid\EmailBlocker;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class EmailListTable extends \WP_List_Table {

    public function __construct() {
        parent::__construct(array(
            'singular' => __('Email', 'local-email-blocker'),
            'plural'   => __('Emails', 'local-email-blocker'),
            'ajax'     => false,
        ));
    }

    public function get_columns() {
        return array(
            'cb'         => '<input type="checkbox" />',
            'to_email'   => __('To', 'local-email-blocker'),
            'subject'    => __('Subject', 'local-email-blocker'),
            'created_at' => __('Date', 'local-email-blocker'),
        );
    }

    public function column_default($item, $column_name) {
        return isset($item->$column_name) ? $item->$column_name : '-';
    }

    public function column_cb($item) {
        return sprintf('<input type="checkbox" name="email_id[]" value="%d" />', $item->id);
    }

    public function column_subject($item) {
        $actions = array(
            'view'   => sprintf('<a href="#" class="view-email" data-id="%d">%s</a>', $item->id, __('View', 'local-email-blocker')),
            'delete' => sprintf('<a href="#" class="delete-email" data-id="%d">%s</a>', $item->id, __('Delete', 'local-email-blocker')),
        );
        return sprintf('<strong>%s</strong> %s', $item->subject, $this->row_actions($actions));
    }

    public function get_bulk_actions() {
        return array(
            'delete' => __('Delete', 'local-email-blocker'),
        );
    }

    public function prepare_items() {
        $this->_column_headers = array($this->get_columns(), array(), $this->get_sortable_columns());

        $per_page     = $this->get_items_per_page('emails_per_page', 20);
        $current_page = $this->get_pagenum();
        $total_items  = DB::get_instance()->count_emails();

        $this->set_pagination_args(array(
            'total_items' => $total_items,
            'per_page'    => $per_page,
        ));

        $this->items = DB::get_instance()->get_emails(array(
            'number' => $per_page,
            'offset' => ($current_page - 1) * $per_page,
        ));
    }
}
