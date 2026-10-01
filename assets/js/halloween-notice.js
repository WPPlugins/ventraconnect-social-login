document.addEventListener('DOMContentLoaded', function() {
    var notices = document.querySelectorAll('.ventraconnect-sl-halloween-notice');
    if (!notices.length || typeof vcsl_halloween === 'undefined') {
        return;
    }

    notices.forEach(function(notice) {
        notice.addEventListener('click', function(e) {
            if (e.target.classList.contains('notice-dismiss')) {
                var formData = new FormData();
                formData.append('action', 'ventraconnect_sl_dismiss_halloween');
                formData.append('nonce', vcsl_halloween.nonce);

                fetch(vcsl_halloween.ajax_url, {
                    method: 'POST',
                    body: formData
                });
            }
        });
    });
});
