jQuery(document).ready(function($) {
    // View email
    $(document).on('click', '.view-email', function(e) {
        e.preventDefault();
        var emailId = $(this).data('id');

        $.post(lebdev.ajax_url, {
            action: 'lebdev_get_email_details',
            email_id: emailId,
            nonce: lebdev.nonce.get_email_details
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

            $.post(lebdev.ajax_url, {
                action: 'lebdev_delete_email',
                email_id: emailId,
                nonce: lebdev.nonce.delete_email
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
