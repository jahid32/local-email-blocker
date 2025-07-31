<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}
?>
<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Email Log', 'local-email-blocker' ); ?></h1>

    <form id="emails-filter" method="get">
        <?php wp_nonce_field( 'bulk-emails' ); ?>

        <?php
        $page = isset( $_REQUEST['page'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) : '';
        ?>
        <input type="hidden" name="page" value="<?php echo esc_attr( $page ); ?>" />

        <?php $email_list_table->display(); ?>
    </form>
</div>

<div id="email-modal" style="display: none;">
    <div class="email-modal-overlay">
        <div class="email-modal-content">
            <div class="email-modal-header">
                <h3><?php esc_html_e( 'Email Details', 'local-email-blocker' ); ?></h3>
                <span class="email-modal-close">&times;</span>
            </div>
            <div class="email-modal-body">
                <div id="email-details"></div>
            </div>
        </div>
    </div>
</div>
