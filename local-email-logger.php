<?php
/**
 * Plugin Name: Local Email Logger
 * Description: Disables email sending in local development and stores emails in database for review
 * Version: 1.0.0
 * Author: Md Mostafizur Rahman
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class LocalEmailLogger {

    private $table_name;
    private $smtp_detected = false;
    private $block_this_email = false;

    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'local_email_log';

        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'admin_init'));
        add_action('wp_ajax_delete_email', array($this, 'delete_email'));
        add_action('wp_ajax_clear_all_emails', array($this, 'clear_all_emails'));

        register_activation_hook(__FILE__, array($this, 'create_table'));
        register_deactivation_hook(__FILE__, array($this, 'cleanup'));
    }

    
    public function init() {
        // Check if we should block emails (either local development or manual setting)
        if ($this->should_block_emails()) {
            add_filter('wp_mail', array($this, 'intercept_email'), 999);
            add_action('phpmailer_init', array($this, 'prevent_sending'), 999);
        }
    }

    private function should_block_emails() {
        // Check if blocking is forced even with SMTP
        $force_block_on_smtp = get_option('local_email_logger_block_on_smtp', false);
        if ($force_block_on_smtp) {
            return true;
        }

        // Check manual setting first
        $manual_block = get_option('local_email_logger_block_emails', false);
        if ($manual_block) {
            return true;
        }

        // Check if we're in local development mode
        if ($this->is_local_development()) {
            return true;
        }

        // Check if SMTP is configured - if not, block emails to prevent loss
        $smtp_bypass = get_option('local_email_logger_smtp_bypass', false);
        if (!$smtp_bypass && !$this->is_smtp_configured()) {
            return true;
        }

        return false;
    }

    private function is_smtp_configured() {
        // Check for common SMTP plugins and configurations

        // WP Mail SMTP plugin
        if (function_exists('wp_mail_smtp')) {
            $wp_mail_smtp_options = get_option('wp_mail_smtp', array());
            if (!empty($wp_mail_smtp_options['mail']['mailer']) && $wp_mail_smtp_options['mail']['mailer'] !== 'mail') {
                return true;
            }
        }

        // Easy WP SMTP plugin
        if (function_exists('swpsmtp_init')) {
            $swpsmtp_options = get_option('swpsmtp_options', array());
            if (!empty($swpsmtp_options['smtp_settings']['host'])) {
                return true;
            }
        }

        // WP SMTP plugin
        if (class_exists('WPSMTPPlugin')) {
            $wpsmtp_options = get_option('wp_smtp_options', array());
            if (!empty($wpsmtp_options['host'])) {
                return true;
            }
        }

        // Post SMTP / Postman SMTP plugin
        if (class_exists('PostmanWpMail')) {
            $postman_options = get_option('postman_options', array());
            if (!empty($postman_options['hostname'])) {
                return true;
            }
        }

        // Check for custom SMTP configuration in wp-config.php
        if (defined('SMTP_HOST') && defined('SMTP_USER') && defined('SMTP_PASS')) {
            return true;
        }

        // FluentSMTP plugin
        if (function_exists('fluentMail')) {
            $fluent_settings = get_option('fluentmail-settings', array());
            if (!empty($fluent_settings['connections'])) {
                return true;
            }
        }

        // Check if PHPMailer is configured for SMTP
        add_action('phpmailer_init', array($this, 'check_phpmailer_smtp'));
        $this->smtp_detected = false;

        // Trigger a test to see if SMTP is configured
        $test_args = array(
            'to' => 'test@example.com',
            'subject' => 'SMTP Test',
            'message' => 'Test',
            'headers' => array()
        );

        // Temporarily remove our filter to test native mail setup
        remove_filter('wp_mail', array($this, 'intercept_email'), 999);

        // Use WordPress mail function to initialize PHPMailer
        $mail_sent = wp_mail($test_args['to'], $test_args['subject'], $test_args['message'], $test_args['headers']);

        // Re-add our filter
        add_filter('wp_mail', array($this, 'intercept_email'), 999);

        remove_action('phpmailer_init', array($this, 'check_phpmailer_smtp'));

        return $this->smtp_detected;
    }

    public function check_phpmailer_smtp($phpmailer) {
        if ($phpmailer->isSMTP()) {
            $this->smtp_detected = true;
        }
    }

    private function is_local_development() {
        // Multiple ways to detect local development
        $local_hosts = array('localhost', '127.0.0.1', '::1', '.local', '.test', '.dev');
        $server_name = $_SERVER['SERVER_NAME'] ?? '';

        // Check if it's a local host
        foreach ($local_hosts as $local_host) {
            if (strpos($server_name, $local_host) !== false) {
                return true;
            }
        }

        // Check for WP_DEBUG or custom constant
        if (defined('WP_DEBUG') && WP_DEBUG) {
            return true;
        }

        if (defined('LOCAL_EMAIL_LOGGER') && LOCAL_EMAIL_LOGGER) {
            return true;
        }

        return false;
    }

    public function intercept_email($args) {
        global $wpdb;

        // Store email in database instead of sending
        $email_data = array(
            'to_email' => is_array($args['to']) ? implode(', ', $args['to']) : $args['to'],
            'subject' => $args['subject'],
            'message' => $args['message'],
            'headers' => is_array($args['headers']) ? implode("\n", $args['headers']) : $args['headers'],
            'attachments' => is_array($args['attachments']) ? serialize($args['attachments']) : $args['attachments'],
            'created_at' => current_time('mysql')
        );

        $wpdb->insert($this->table_name, $email_data);

        // Set a flag to block this email in the phpmailer_init action
        $this->block_this_email = true;

        // Return true to trick wp_mail into thinking the email was sent.
        return true;
    }

    public function prevent_sending($phpmailer) {
        if ($this->block_this_email) {
            // Reset the flag
            $this->block_this_email = false;

            // By clearing all recipients, the send will fail internally
            // in a way that SMTP plugins should handle gracefully.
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

    public function add_admin_menu() {
        add_management_page(
            'Email Log',
            'Email Log',
            'manage_options',
            'local-email-log',
            array($this, 'admin_page')
        );

        add_options_page(
            'Email Logger Settings',
            'Email Logger',
            'manage_options',
            'email-logger-settings',
            array($this, 'settings_page')
        );
    }

    public function admin_init() {
        register_setting('email_logger_settings', 'local_email_logger_block_emails');
        register_setting('email_logger_settings', 'local_email_logger_smtp_bypass');
        register_setting('email_logger_settings', 'local_email_logger_block_on_smtp');

        add_settings_section(
            'email_logger_main_section',
            'Email Blocking Settings',
            array($this, 'settings_section_callback'),
            'email_logger_settings'
        );

        add_settings_field(
            'block_emails',
            'Block Email Sending',
            array($this, 'block_emails_callback'),
            'email_logger_settings',
            'email_logger_main_section'
        );

        add_settings_field(
            'block_on_smtp',
            'Block Even With SMTP',
            array($this, 'block_on_smtp_callback'),
            'email_logger_settings',
            'email_logger_main_section'
        );

        add_settings_field(
            'smtp_bypass',
            'SMTP Configuration',
            array($this, 'smtp_bypass_callback'),
            'email_logger_settings',
            'email_logger_main_section'
        );
    }

    public function settings_section_callback() {
        echo '<p>Configure when emails should be blocked and logged instead of sent.</p>';
    }

    public function block_on_smtp_callback() {
        $option = get_option('local_email_logger_block_on_smtp', false);

        echo '<label>';
        echo '<input type="checkbox" name="local_email_logger_block_on_smtp" value="1" ' . checked(1, $option, false) . ' />';
        echo ' Always block emails, even if SMTP is configured';
        echo '</label>';
        echo '<p class="description">When checked, this option will force all emails to be logged, overriding any active SMTP plugin settings. This is useful for debugging or forcing all emails to be logged on a live site.</p>';
    }

    public function block_emails_callback() {
        $option = get_option('local_email_logger_block_emails', false);
        $is_local = $this->is_local_development();

        echo '<label>';
        echo '<input type="checkbox" name="local_email_logger_block_emails" value="1" ' . checked(1, $option, false) . ' />';
        echo ' Block all outgoing emails (useful for staging environments)';
        echo '</label>';

        if ($is_local) {
            echo '<p class="description" style="color: #d63638;"><strong>Note:</strong> Local development environment detected. Emails will be blocked automatically even if this option is unchecked.</p>';
        } else {
            echo '<p class="description">When enabled, all emails will be intercepted and stored in the database instead of being sent. Perfect for staging environments.</p>';
        }
    }

    public function smtp_bypass_callback() {
        $option = get_option('local_email_logger_smtp_bypass', false);
        $smtp_configured = $this->is_smtp_configured();

        echo '<div style="margin-bottom: 15px;">';
        echo '<p><strong>SMTP Status:</strong> ';
        if ($smtp_configured) {
            echo '<span style="color: #00a32a;">✓ SMTP is configured</span>';
        } else {
            echo '<span style="color: #d63638;">✗ No SMTP configuration detected</span>';
        }
        echo '</p>';
        echo '</div>';

        echo '<label>';
        echo '<input type="checkbox" name="local_email_logger_smtp_bypass" value="1" ' . checked(1, $option, false) . ' />';
        echo ' Allow emails even without SMTP configuration';
        echo '</label>';

        if (!$smtp_configured && !$option) {
            echo '<div class="notice notice-warning inline" style="margin-top: 10px;">';
            echo '<p><strong>Warning:</strong> No SMTP configuration detected. Emails are being blocked to prevent delivery issues.</p>';
            echo '<p>Either configure SMTP or check the option above to allow default mail delivery.</p>';
            echo '</div>';
        }

        echo '<p class="description">When SMTP is not configured, emails may fail to deliver or end up in spam. This plugin blocks emails in such cases unless you explicitly allow it.</p>';

        echo '<div style="margin-top: 15px; padding: 10px; background: #f9f9f9; border-left: 4px solid #00a32a;">';
        echo '<h4 style="margin-top: 0;">Supported SMTP Plugins:</h4>';
        echo '<ul style="margin-bottom: 0;">';
        echo '<li>WP Mail SMTP</li>';
        echo '<li>Easy WP SMTP</li>';
        echo '<li>Post SMTP (Postman SMTP)</li>';
        echo '<li>FluentSMTP</li>';
        echo '<li>WP SMTP</li>';
        echo '<li>Custom wp-config.php SMTP settings</li>';
        echo '</ul>';
        echo '</div>';
    }

    public function settings_page() {
        ?>
        <div class="wrap">
            <h1>Email Logger Settings</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('email_logger_settings');
                do_settings_sections('email_logger_settings');
                submit_button();
                ?>
            </form>

            <div class="card">
                <h2>Current Status</h2>
                <?php if ($this->should_block_emails()): ?>
                    <div class="notice notice-info inline">
                        <p><strong>✓ Email blocking is ACTIVE</strong></p>
                        <?php if (get_option('local_email_logger_block_on_smtp', false)): ?>
                            <p>Reason: Always blocking emails (even with SMTP) is enabled</p>
                        <?php endif; ?>
                        <?php if ($this->is_local_development()): ?>
                            <p>Reason: Local development environment detected</p>
                        <?php endif; ?>
                        <?php if (get_option('local_email_logger_block_emails', false)): ?>
                            <p>Reason: Manual blocking is enabled</p>
                        <?php endif; ?>
                        <?php if (!get_option('local_email_logger_smtp_bypass', false) && !$this->is_smtp_configured()): ?>
                            <p>Reason: No SMTP configuration detected</p>
                        <?php endif; ?>
                        <p>All emails are being intercepted and logged instead of sent.</p>
                    </div>
                <?php else: ?>
                    <div class="notice notice-success inline">
                        <p><strong>✓ Emails are being sent normally</strong></p>
                        <?php if ($this->is_smtp_configured()): ?>
                            <p>SMTP is properly configured for reliable delivery.</p>
                        <?php else: ?>
                            <p>Using default mail delivery (SMTP bypass is enabled).</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>How It Works</h2>
                <p>This plugin blocks emails in the following situations:</p>
                <ul>
                    <li><strong>Automatic Detection:</strong> Local development environments (localhost, .local, .test, .dev)</li>
                    <li><strong>Manual Control:</strong> When "Block all outgoing emails" is enabled (perfect for staging)</li>
                    <li><strong>SMTP Protection:</strong> When no SMTP configuration is detected (prevents delivery issues)</li>
                    <li><strong>Safe Override:</strong> You can allow emails without SMTP if needed</li>
                </ul>
                <p><strong>View Logs:</strong> Go to <a href="<?php echo admin_url('tools.php?page=local-email-log'); ?>">Tools → Email Log</a> to see intercepted emails</p>
            </div>
        </div>

        <style>
        .card {
            background: #fff;
            border: 1px solid #c3c4c7;
            border-radius: 4px;
            padding: 20px;
            margin-top: 20px;
        }
        .notice.inline {
            margin: 0;
            padding: 10px;
        }
        </style>
        <?php
    }

    public function admin_page() {
        global $wpdb;

        // Handle bulk actions
        if (isset($_POST['action']) && $_POST['action'] === 'clear_all' && wp_verify_nonce($_POST['_wpnonce'], 'clear_all_emails')) {
            $wpdb->query("TRUNCATE TABLE {$this->table_name}");
            echo '<div class="notice notice-success"><p>All emails cleared!</p></div>';
        }

        $emails = $wpdb->get_results("SELECT * FROM {$this->table_name} ORDER BY created_at DESC LIMIT 50");
        $total_emails = $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name}");

        ?>
        <div class="wrap">
            <h1>Local Email Log</h1>

            <?php if ($this->should_block_emails()): ?>
                <div class="notice notice-info">
                    <p><strong>Email Blocking Active:</strong> Emails are being intercepted and logged instead of sent.</p>
                    <?php if ($this->is_local_development()): ?>
                        <p><em>Reason: Local development environment detected</em></p>
                    <?php endif; ?>
                    <?php if (get_option('local_email_logger_block_emails', false)): ?>
                        <p><em>Reason: Manual blocking is enabled in <a href="<?php echo admin_url('options-general.php?page=email-logger-settings'); ?>">settings</a></em></p>
                    <?php endif; ?>
                    <?php if (!get_option('local_email_logger_smtp_bypass', false) && !$this->is_smtp_configured()): ?>
                        <p><em>Reason: No SMTP configuration detected. <a href="<?php echo admin_url('options-general.php?page=email-logger-settings'); ?>">Configure in settings</a></em></p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="notice notice-warning">
                    <p><strong>Email Blocking Inactive:</strong> Emails are being sent normally. <a href="<?php echo admin_url('options-general.php?page=email-logger-settings'); ?>">Enable blocking</a> for staging environments.</p>
                </div>
            <?php endif; ?>

            <div class="tablenav top">
                <div class="alignleft actions">
                    <form method="post" style="display: inline;">
                        <?php wp_nonce_field('clear_all_emails'); ?>
                        <input type="hidden" name="action" value="clear_all">
                        <input type="submit" class="button" value="Clear All Emails"
                               onclick="return confirm('Are you sure you want to delete all logged emails?');">
                    </form>
                </div>
                <div class="alignright">
                    <span class="displaying-num"><?php echo $total_emails; ?> emails logged</span>
                </div>
            </div>

            <?php if (empty($emails)): ?>
                <p>No emails logged yet.</p>
            <?php else: ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>To</th>
                            <th>Subject</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($emails as $email): ?>
                            <tr>
                                <td><?php echo date('M j, Y g:i A', strtotime($email->created_at)); ?></td>
                                <td><?php echo esc_html($email->to_email); ?></td>
                                <td><?php echo esc_html($email->subject); ?></td>
                                <td>
                                    <a href="#" class="button button-small view-email"
                                       data-id="<?php echo $email->id; ?>">View</a>
                                    <a href="#" class="button button-small delete-email"
                                       data-id="<?php echo $email->id; ?>">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Email Modal -->
        <div id="email-modal" style="display: none;">
            <div class="email-modal-overlay">
                <div class="email-modal-content">
                    <div class="email-modal-header">
                        <h3>Email Details</h3>
                        <span class="email-modal-close">&times;</span>
                    </div>
                    <div class="email-modal-body">
                        <div id="email-details"></div>
                    </div>
                </div>
            </div>
        </div>

        <style>
        .email-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 100000;
        }
        .email-modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 20px;
            border-radius: 5px;
            max-width: 80%;
            max-height: 80%;
            overflow-y: auto;
        }
        .email-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .email-modal-close {
            cursor: pointer;
            font-size: 24px;
            font-weight: bold;
            color: #999;
        }
        .email-modal-close:hover {
            color: #000;
        }
        .email-field {
            margin-bottom: 15px;
        }
        .email-field strong {
            display: block;
            margin-bottom: 5px;
        }
        .email-message {
            background: #f9f9f9;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 3px;
            max-height: 300px;
            overflow-y: auto;
        }
        </style>

        <script>
        jQuery(document).ready(function($) {
            // View email
            $('.view-email').click(function(e) {
                e.preventDefault();
                var emailId = $(this).data('id');

                $.post(ajaxurl, {
                    action: 'get_email_details',
                    email_id: emailId,
                    nonce: '<?php echo wp_create_nonce('get_email_details'); ?>'
                }, function(response) {
                    if (response.success) {
                        $('#email-details').html(response.data);
                        $('#email-modal').show();
                    }
                });
            });

            // Delete email
            $('.delete-email').click(function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to delete this email?')) {
                    var emailId = $(this).data('id');
                    var row = $(this).closest('tr');

                    $.post(ajaxurl, {
                        action: 'delete_email',
                        email_id: emailId,
                        nonce: '<?php echo wp_create_nonce('delete_email'); ?>'
                    }, function(response) {
                        if (response.success) {
                            row.fadeOut();
                        }
                    });
                }
            });

            // Close modal
            $('.email-modal-close, .email-modal-overlay').click(function(e) {
                if (e.target === this) {
                    $('#email-modal').hide();
                }
            });
        });
        </script>
        <?php
    }

    public function delete_email() {
        if (!wp_verify_nonce($_POST['nonce'], 'delete_email')) {
            wp_die('Security check failed');
        }

        global $wpdb;
        $email_id = intval($_POST['email_id']);

        $result = $wpdb->delete($this->table_name, array('id' => $email_id));

        if ($result) {
            wp_send_json_success('Email deleted');
        } else {
            wp_send_json_error('Failed to delete email');
        }
    }

    public function clear_all_emails() {
        if (!wp_verify_nonce($_POST['nonce'], 'clear_all_emails')) {
            wp_die('Security check failed');
        }

        global $wpdb;
        $wpdb->query("TRUNCATE TABLE {$this->table_name}");

        wp_send_json_success('All emails cleared');
    }

    public function cleanup() {
        // Optionally remove table on deactivation
        // global $wpdb;
        // $wpdb->query("DROP TABLE IF EXISTS {$this->table_name}");
    }
}

// Add AJAX handler for getting email details
add_action('wp_ajax_get_email_details', function() {
    if (!wp_verify_nonce($_POST['nonce'], 'get_email_details')) {
        wp_die('Security check failed');
    }

    global $wpdb;
    $email_id = intval($_POST['email_id']);
    $table_name = $wpdb->prefix . 'local_email_log';

    $email = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_name} WHERE id = %d", $email_id));

    if ($email) {
        $html = '<div class="email-field"><strong>To:</strong> ' . esc_html($email->to_email) . '</div>';
        $html .= '<div class="email-field"><strong>Subject:</strong> ' . esc_html($email->subject) . '</div>';
        $html .= '<div class="email-field"><strong>Date:</strong> ' . date('M j, Y g:i A', strtotime($email->created_at)) . '</div>';

        if ($email->headers) {
            $html .= '<div class="email-field"><strong>Headers:</strong><br><pre>' . esc_html($email->headers) . '</pre></div>';
        }

        $html .= '<div class="email-field"><strong>Message:</strong><div class="email-message">' . nl2br(esc_html($email->message)) . '</div></div>';

        if ($email->attachments && $email->attachments !== 'N;') {
            $attachments = unserialize($email->attachments);
            if ($attachments) {
                $html .= '<div class="email-field"><strong>Attachments:</strong><br>';
                foreach ($attachments as $attachment) {
                    $html .= '• ' . esc_html(basename($attachment)) . '<br>';
                }
                $html .= '</div>';
            }
        }

        wp_send_json_success($html);
    } else {
        wp_send_json_error('Email not found');
    }
});

// Initialize the plugin
new LocalEmailLogger();
