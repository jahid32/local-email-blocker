jQuery(document).ready(function($) {
    // View email
    $(document).on('click', '.view-email', function(e) {
        e.preventDefault();
        var emailId = $(this).data('id');

        $.post(localEmailBlocker.ajax_url, {
            action: 'get_email_details',
            email_id: emailId,
            nonce: localEmailBlocker.nonce.get_email_details
        }, function(response) {
            if (response.success) {
                $('#email-details').html(response.data);
                $('#email-modal').show();
            }
        });
    });

    // Delete email
    $(document).on('click', '.delete-email', function(e) {
        e.preventDefault();
        if (confirm('Are you sure you want to delete this email?')) {
            var emailId = $(this).data('id');
            var row = $(this).closest('tr');

            $.post(localEmailBlocker.ajax_url, {
                action: 'delete_email',
                email_id: emailId,
                nonce: localEmailBlocker.nonce.delete_email
            }, function(response) {
                if (response.success) {
                    row.fadeOut();
                }
            });
        }
    });

    // Close modal
    $(document).on('click', '.email-modal-close, .email-modal-overlay', function(e) {
        if (e.target === this) {
            $('#email-modal').hide();
        }
    });
});
