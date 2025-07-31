<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

$should_block_emails = Jahid\EmailBlocker\EmailBlocker::get_instance()->should_block_emails();

?>
<div class="wrap">
    <h1><?php esc_html_e('Email Blocker Settings', 'local-email-blocker'); ?></h1>
    <form method="post" action="options.php">
        <?php
        settings_fields('lebdev_settings');
        do_settings_sections('lebdev_settings');
        submit_button();
        ?>
    </form>

    <div class="card">
        <h2><?php esc_html_e('Current Status', 'local-email-blocker'); ?></h2>
        <?php if ($should_block_emails): ?>
            <div class="notice notice-info inline">
                <p><strong><?php esc_html_e('✓ Email blocking is ACTIVE', 'local-email-blocker'); ?></strong></p>
                <?php if (get_option('lebdev_block_on_smtp', false)):
                    echo '<p>' . esc_html__('Reason: Always blocking emails (even with SMTP) is enabled', 'local-email-blocker') . '</p>';
                endif; ?>
                <?php if (Jahid\EmailBlocker\EmailBlocker::get_instance()->is_local_development()): ?>
                    <p><?php esc_html_e('Reason: Local development environment detected', 'local-email-blocker'); ?></p>
                <?php endif; ?>
                <?php if (get_option('lebdev_block_emails', false)):
                    echo '<p>' . esc_html__('Reason: Manual blocking is enabled', 'local-email-blocker') . '</p>';
                endif; ?>
                <?php if (!get_option('lebdev_smtp_bypass', false) && !Jahid\EmailBlocker\EmailBlocker::get_instance()->is_smtp_configured()): ?>
                    <p><?php esc_html_e('Reason: No SMTP configuration detected', 'local-email-blocker'); ?></p>
                <?php endif; ?>
                <p><?php esc_html_e('All emails are being intercepted and logged instead of sent.', 'local-email-blocker'); ?></p>
            </div>
        <?php else: ?>
            <div class="notice notice-success inline">
                <p><strong><?php esc_html_e('✓ Emails are being sent normally', 'local-email-blocker'); ?></strong></p>
                <?php if (Jahid\EmailBlocker\EmailBlocker::get_instance()->is_smtp_configured()): ?>
                    <p><?php esc_html_e('SMTP is properly configured for reliable delivery.', 'local-email-blocker'); ?></p>
                <?php else: ?>
                    <p><?php esc_html_e('Using default mail delivery (SMTP bypass is enabled).', 'local-email-blocker'); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2><?php esc_html_e('How It Works', 'local-email-blocker'); ?></h2>
        <p><?php esc_html_e('This plugin blocks emails in the following situations:', 'local-email-blocker'); ?></p>
        <ul>
            <li><strong><?php esc_html_e('Automatic Detection:', 'local-email-blocker'); ?></strong> <?php esc_html_e('Local development environments (localhost, .local, .test, .dev)', 'local-email-blocker'); ?></li>
            <li><strong><?php esc_html_e('Manual Control:', 'local-email-blocker'); ?></strong> <?php esc_html_e('When "Block all outgoing emails" is enabled (perfect for staging)', 'local-email-blocker'); ?></li>
            <li><strong><?php esc_html_e('SMTP Protection:', 'local-email-blocker'); ?></strong> <?php esc_html_e('When no SMTP configuration is detected (prevents delivery issues)', 'local-email-blocker'); ?></li>
            <li><strong><?php esc_html_e('Safe Override:', 'local-email-blocker'); ?></strong> <?php esc_html_e('You can allow emails without SMTP if needed', 'local-email-blocker'); ?></li>
        </ul>
        <p><strong><?php esc_html_e('View Logs:', 'local-email-blocker'); ?></strong> <?php
            // translators: %s: URL to the Email Log page.
            echo wp_kses_post(sprintf(__('Go to <a href="%s">Email Blocker → Email Log</a> to see intercepted emails', 'local-email-blocker'), esc_url(admin_url('admin.php?page=lebdev'))));
        ?></p>
    </div>
</div>
