<?php

$should_block_emails = Local_Email_Blocker::get_instance()->should_block_emails();

?>
<div class="wrap">
    <h1><?php _e('Email Blocker Settings', 'local-email-blocker'); ?></h1>
    <form method="post" action="options.php">
        <?php
        settings_fields('email_blocker_settings');
        do_settings_sections('email_blocker_settings');
        submit_button();
        ?>
    </form>

    <div class="card">
        <h2><?php _e('Current Status', 'local-email-blocker'); ?></h2>
        <?php if ($should_block_emails): ?>
            <div class="notice notice-info inline">
                <p><strong><?php _e('✓ Email blocking is ACTIVE', 'local-email-blocker'); ?></strong></p>
                <?php if (get_option('local_email_blocker_block_on_smtp', false)): ?>
                    <p><?php _e('Reason: Always blocking emails (even with SMTP) is enabled', 'local-email-blocker'); ?></p>
                <?php endif; ?>
                <?php if (Local_Email_Blocker::get_instance()->is_local_development()): ?>
                    <p><?php _e('Reason: Local development environment detected', 'local-email-blocker'); ?></p>
                <?php endif; ?>
                <?php if (get_option('local_email_blocker_block_emails', false)): ?>
                    <p><?php _e('Reason: Manual blocking is enabled', 'local-email-blocker'); ?></p>
                <?php endif; ?>
                <?php if (!get_option('local_email_blocker_smtp_bypass', false) && !Local_Email_Blocker::get_instance()->is_smtp_configured()): ?>
                    <p><?php _e('Reason: No SMTP configuration detected', 'local-email-blocker'); ?></p>
                <?php endif; ?>
                <p><?php _e('All emails are being intercepted and logged instead of sent.', 'local-email-blocker'); ?></p>
            </div>
        <?php else: ?>
            <div class="notice notice-success inline">
                <p><strong><?php _e('✓ Emails are being sent normally', 'local-email-blocker'); ?></strong></p>
                <?php if (Local_Email_Blocker::get_instance()->is_smtp_configured()): ?>
                    <p><?php _e('SMTP is properly configured for reliable delivery.', 'local-email-blocker'); ?></p>
                <?php else: ?>
                    <p><?php _e('Using default mail delivery (SMTP bypass is enabled).', 'local-email-blocker'); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2><?php _e('How It Works', 'local-email-blocker'); ?></h2>
        <p><?php _e('This plugin blocks emails in the following situations:', 'local-email-blocker'); ?></p>
        <ul>
            <li><strong><?php _e('Automatic Detection:', 'local-email-blocker'); ?></strong> <?php _e('Local development environments (localhost, .local, .test, .dev)', 'local-email-blocker'); ?></li>
            <li><strong><?php _e('Manual Control:', 'local-email-blocker'); ?></strong> <?php _e('When "Block all outgoing emails" is enabled (perfect for staging)', 'local-email-blocker'); ?></li>
            <li><strong><?php _e('SMTP Protection:', 'local-email-blocker'); ?></strong> <?php _e('When no SMTP configuration is detected (prevents delivery issues)', 'local-email-blocker'); ?></li>
            <li><strong><?php _e('Safe Override:', 'local-email-blocker'); ?></strong> <?php _e('You can allow emails without SMTP if needed', 'local-email-blocker'); ?></li>
        </ul>
        <p><strong><?php _e('View Logs:', 'local-email-blocker'); ?></strong> <?php printf(__('Go to <a href="%s">Email Blocker → Email Log</a> to see intercepted emails', 'local-email-blocker'), admin_url('admin.php?page=local-email-blocker')); ?></p>
    </div>
</div>
