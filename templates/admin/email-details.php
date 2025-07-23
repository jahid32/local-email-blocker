<?php

if (!defined('ABSPATH')) {
    exit;
}

?>
<div class="email-field"><strong><?php _e('To:', 'local-email-blocker'); ?></strong> <?php echo esc_html($email->to_email); ?></div>
<div class="email-field"><strong><?php _e('Subject:', 'local-email-blocker'); ?></strong> <?php echo esc_html($email->subject); ?></div>
<div class="email-field"><strong><?php _e('Date:', 'local-email-blocker'); ?></strong> <?php echo date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($email->created_at)); ?></div>

<?php if ($email->headers): ?>
    <div class="email-field"><strong><?php _e('Headers:', 'local-email-blocker'); ?></strong><br><pre><?php echo esc_html($email->headers); ?></pre></div>
<?php endif; ?>

<div class="email-field"><strong><?php _e('Message:', 'local-email-blocker'); ?></strong><div class="email-message"><?php echo nl2br(esc_html($email->message)); ?></div></div>

<?php
if ($email->attachments && $email->attachments !== 'N;') {
    $attachments = unserialize($email->attachments);
    if ($attachments) {
        echo '<div class="email-field"><strong>' . __('Attachments:', 'local-email-blocker') . '</strong><br>';
        foreach ($attachments as $attachment) {
            echo '• ' . esc_html(basename($attachment)) . '<br>';
        }
        echo '</div>';
    }
}
?>
