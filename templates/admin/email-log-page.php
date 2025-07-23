<?php

global $wpdb;
$table_name = $wpdb->prefix . 'local_email_log';

if (isset($_POST['action']) && $_POST['action'] === 'clear_all' && wp_verify_nonce($_POST['_wpnonce'], 'clear_all_emails')) {
    $wpdb->query("TRUNCATE TABLE {$table_name}");
    echo '<div class="notice notice-success"><p>' . __('All emails cleared!', 'local-email-blocker') . '</p></div>';
}

$emails = $wpdb->get_results("SELECT * FROM {$table_name} ORDER BY created_at DESC LIMIT 50");

if ($wpdb->last_error) {
    echo '<div class="notice notice-error"><p><strong>Database Error:</strong> ' . esc_html($wpdb->last_error) . '</p></div>';
}

$total_emails = $wpdb->get_var("SELECT COUNT(*) FROM {$table_name}");
$should_block_emails = Local_Email_Blocker::get_instance()->should_block_emails();

?>
<div class="wrap">
    <h1><?php _e('Email Log', 'local-email-blocker'); ?></h1>

    <?php if ($should_block_emails): ?>
        <div class="notice notice-info">
            <p><strong><?php _e('Email Blocking Active:', 'local-email-blocker'); ?></strong> <?php _e('Emails are being intercepted and logged instead of sent.', 'local-email-blocker'); ?></p>
            <?php if (Local_Email_Blocker::get_instance()->is_local_development()): ?>
                <p><em><?php _e('Reason: Local development environment detected', 'local-email-blocker'); ?></em></p>
            <?php endif; ?>
            <?php if (get_option('local_email_blocker_block_emails', false)): ?>
                <p><em><?php printf(__('Reason: Manual blocking is enabled in <a href="%s">settings</a>', 'local-email-blocker'), admin_url('admin.php?page=local-email-blocker-settings')); ?></em></p>
            <?php endif; ?>
            <?php if (!get_option('local_email_blocker_smtp_bypass', false) && !Local_Email_Blocker::get_instance()->is_smtp_configured()): ?>
                <p><em><?php printf(__('Reason: No SMTP configuration detected. <a href="%s">Configure in settings</a>', 'local-email-blocker'), admin_url('admin.php?page=local-email-blocker-settings')); ?></em></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="notice notice-warning">
            <p><strong><?php _e('Email Blocking Inactive:', 'local-email-blocker'); ?></strong> <?php printf(__('Emails are being sent normally. <a href="%s">Enable blocking</a> for staging environments.', 'local-email-blocker'), admin_url('admin.php?page=local-email-blocker-settings')); ?></p>
        </div>
    <?php endif; ?>

    <div class="tablenav top">
        <div class="alignleft actions">
            <form method="post" style="display: inline;">
                <?php wp_nonce_field('clear_all_emails'); ?>
                <input type="hidden" name="action" value="clear_all">
                <input type="submit" class="button" value="<?php _e('Clear All Emails', 'local-email-blocker'); ?>"
                       onclick="return confirm('<?php _e('Are you sure you want to delete all logged emails?', 'local-email-blocker'); ?>');">
            </form>
        </div>
        <div class="alignright">
            <span class="displaying-num"><?php echo sprintf(_n('%s email logged', '%s emails logged', $total_emails, 'local-email-blocker'), $total_emails); ?></span>
        </div>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php _e('Date', 'local-email-blocker'); ?></th>
                    <th><?php _e('To', 'local-email-blocker'); ?></th>
                    <th><?php _e('Subject', 'local-email-blocker'); ?></th>
                    <th><?php _e('Actions', 'local-email-blocker'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($emails as $email): ?>
                    <tr>
                        <td><?php echo date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($email->created_at)); ?></td>
                        <td><?php echo esc_html($email->to_email); ?></td>
                        <td><?php echo esc_html($email->subject); ?></td>
                        <td>
                            <a href="#" class="button button-small view-email" data-id="<?php echo $email->id; ?>"><?php _e('View', 'local-email-blocker'); ?></a>
                            <a href="#" class="button button-small delete-email" data-id="<?php echo $email->id; ?>"><?php _e('Delete', 'local-email-blocker'); ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
</div>

<div id="email-modal" style="display: none;">
    <div class="email-modal-overlay">
        <div class="email-modal-content">
            <div class="email-modal-header">
                <h3><?php _e('Email Details', 'local-email-blocker'); ?></h3>
                <span class="email-modal-close">&times;</span>
            </div>
            <div class="email-modal-body">
                <div id="email-details"></div>
            </div>
        </div>
    </div>
</div>
