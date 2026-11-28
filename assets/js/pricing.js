/*==========================================================
    PRICING SECTION — behaviour
    Load with: <script src=".../pricing.js" defer></script>
==========================================================*/
(function () {
    'use strict';

    var section = document.getElementById('pricing');
    if (!section) return;

    /*---------------------------
        Monthly / Yearly toggle
    ---------------------------*/
    var billingButtons = section.querySelectorAll('[data-billing-btn]');
    var planLinks      = section.querySelectorAll('[data-plan-cta]');

    function setBilling(mode) {
        section.setAttribute('data-billing', mode);
        billingButtons.forEach(function (btn) {
            var active = btn.getAttribute('data-billing-btn') === mode;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        planLinks.forEach(function (link) {
            var href = link.getAttribute('data-href-' + mode);
            if (href) link.setAttribute('href', href);
        });
    }
    billingButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            setBilling(btn.getAttribute('data-billing-btn'));
        });
    });

    /*---------------------------
        Fleet enquiry dialog
    ---------------------------*/
    var dialog = document.getElementById('fleetDialog');
    var form   = document.getElementById('fleetForm');
    var status = document.getElementById('fleetStatus');

    // for the duplicate handling a separate submission lock so even repeated form submissions (including pressing Enter) cannot create duplicate enquiries
    if (!dialog || !form || !status) return;

    function openDialog() {
        status.textContent = '';
        status.className = 'fleet-status';
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
    }

    function closeDialog() {
        if (typeof dialog.close === 'function') {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    }

    section.querySelectorAll('[data-fleet-open]').forEach(function (btn) {
        btn.addEventListener('click', openDialog);
    });

    section.querySelectorAll('[data-fleet-close]').forEach(function (btn) {
        btn.addEventListener('click', closeDialog);
    });

    // Click on the dark backdrop closes the dialog
    dialog.addEventListener('click', function (e) {
        if (e.target === dialog) closeDialog();
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault(); 
        // for the duplicate handling 
        if (isSubmitting) return;

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        // var submitBtn = form.querySelector('.fleet-submit');
        // submitBtn.disabled = true;

        status.className = 'fleet-status';
        status.textContent = 'Sending...';

        fetch(form.getAttribute('action'), {
            method: 'POST',
            body: new FormData(form),
            headers: { 'Accept': 'application/json' }
        })
            .then(function (response) {
                return response.json().then(function (body) {
                    return { ok: response.ok, body: body };
                });
            })
            .then(function (result) {
                if (result.ok && result.body && result.body.success) {
                    status.className = 'fleet-status is-ok';
                    status.textContent = 'Thank you! Our team will contact you soon.';
                    form.reset();
                } else {
                    throw new Error((result.body && result.body.message) || 'Something went wrong.');
                }
            })
            .catch(function (err) {
                status.className = 'fleet-status is-error';
                status.textContent = err.message || 'Could not send. Please try again.';
            })

            .then(function () {
    isSubmitting = false;

    if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Send enquiry';
    }
});
            
    });
})();