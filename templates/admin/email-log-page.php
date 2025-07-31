<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

global $wpdb;
$table_name = $wpdb->prefix . 'lebdev_email_log';

if (isset($_POST['action']) && $_POST['action'] === 'clear_all' && isset($_POST['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'lebdev_clear_all_emails')) {
    $wpdb->query("TRUNCATE TABLE " . esc_sql($table_name));
    echo '<div class="notice notice-success"><p>' . esc_html__('All emails cleared!', 'local-email-blocker') . '</p></div>';
}

$emails = $wpdb->get_results($wpdb->prepare("SELECT * FROM " . esc_sql($table_name) . " ORDER BY created_at DESC LIMIT %d", 50)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

if ($wpdb->last_error) {
    echo '<div class="notice notice-error"><p><strong>Database Error:</strong> ' . esc_html($wpdb->last_error) . '</p></div>';
}

$total_emails = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM " . esc_sql($table_name)));
$should_block_emails = Jahid\EmailBlocker\EmailBlocker::get_instance()->should_block_emails();

?>
<div class="wrap">
    <h1><?php esc_html_e('Email Log', 'local-email-blocker'); ?></h1>

    <?php if ($should_block_emails): ?>
        <div class="notice notice-info">
            <p><strong><?php esc_html_e('Email Blocking Active:', 'local-email-blocker'); ?></strong> <?php esc_html_e('Emails are being intercepted and logged instead of sent.', 'local-email-blocker'); ?></p>
            <?php if (Jahid\EmailBlocker\EmailBlocker::get_instance()->is_local_development()): ?>
                <p><em><?php esc_html_e('Reason: Local development environment detected', 'local-email-blocker'); ?></em></p>
            <?php endif; ?>
            <?php if (get_option('lebdev_block_emails', false)):
                // translators: %s: URL to plugin settings page.
                echo wp_kses_post(sprintf(__('Reason: Manual blocking is enabled in <a href="%s">settings</a>', 'local-email-blocker'), esc_url(admin_url('admin.php?page=lebdev-settings')))); ?></em></p>
            <?php endif; ?>
            <?php if (!get_option('lebdev_smtp_bypass', false) && !Jahid\EmailBlocker\EmailBlocker::get_instance()->is_smtp_configured()): ?>
                <p><em><?php
                // translators: %s: URL to plugin settings page.
                echo wp_kses_post(sprintf(__('Reason: No SMTP configuration detected. <a href="%s">Configure in settings</a>', 'local-email-blocker'), esc_url(admin_url('admin.php?page=lebdev-settings')))); ?></em></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="notice notice-warning">
            <p><strong><?php esc_html_e('Email Blocking Inactive:', 'local-email-blocker'); ?></strong> <?php
            // translators: %s: URL to plugin settings page.
            echo wp_kses_post(sprintf(__('Emails are being sent normally. <a href="%s">Enable blocking</a> for staging environments.', 'local-email-blocker'), esc_url(admin_url('admin.php?page=lebdev-settings')))); ?></p>
        </div>
    <?php endif; ?>

    <div class="tablenav top">
        <div class="alignleft actions">
            <form method="post" style="display: inline;">
                <?php wp_nonce_field('lebdev_clear_all_emails'); ?>
                <input type="hidden" name="action" value="clear_all">
                <input type="submit" class="button" value="<?php esc_attr_e('Clear All Emails', 'local-email-blocker'); ?>"
                       onclick="return confirm('<?php esc_attr_e('Are you sure you want to delete all logged emails?', 'local-email-blocker'); ?>');">
            </form>
        </div>
        <div class="alignright">
            <span class="displaying-num"><?php
            // translators: %s: Number of emails logged.
            echo esc_html(sprintf(_n('%s email logged', '%s emails logged', $total_emails, 'local-email-blocker'), $total_emails)); ?></span>
        </div>
      </div>

      <table class="wp-list-table widefat fixed striped">
          <thead>
              <tr>
                  <th><?php esc_html_e('Date', 'local-email-blocker'); ?></th>
                  <th><?php esc_html_e('To', 'local-email-blocker'); ?></th>
                  <th><?php esc_html_e('Subject', 'local-email-blocker'); ?></th>
                  <th><?php esc_html_e('Actions', 'local-email-blocker'); ?></th>
              </tr>
          </thead>
          <tbody>
              <?php foreach ($emails as $email): ?>
                  <tr>
                      <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($email->created_at))); ?></td>
                      <td><?php echo esc_html($email->to_email); ?></td>
                      <td><?php echo esc_html($email->subject); ?></td>
                      <td>
                          <a href="#" class="button button-small view-email" data-id="<?php echo esc_attr($email->id); ?>"><?php esc_html_e('View', 'local-email-blocker'); ?></a>
                          <a href="#" class="button button-small delete-email" data-id="<?php echo esc_attr($email->id); ?>"><?php esc_html_e('Delete', 'local-email-blocker'); ?></a>
                      </td>
                  </tr>
              <?php endforeach; ?>
          </tbody>
      </table>


<div id="email-modal" style="display: none;">
    <div class="email-modal-overlay">
        <div class="email-modal-content">
            <div class="email-modal-header">
                <h3><?php esc_html_e('Email Details', 'local-email-blocker'); ?></h3>
                <span class="email-modal-close">&times;</span>
            </div>
            <div class="email-modal-body">
                <div id="email-details"></div>
            </div>
        </div>
    </div>
</div>
