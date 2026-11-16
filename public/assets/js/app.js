(function () {
    var toast = document.getElementById('toast');
    if (toast) {
        setTimeout(function () { toast.classList.remove('show'); }, 4000);
    }

    var toggle = document.getElementById('menuToggle');
    var sidebar = document.getElementById('sidebar');
    var scrim = document.getElementById('sidebarScrim');
    if (toggle && sidebar) {
        var setDrawer = function (open) {
            sidebar.classList.toggle('open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
            if (scrim) {
                scrim.classList.toggle('show', open);
            }
        };

        toggle.addEventListener('click', function () {
            setDrawer(!sidebar.classList.contains('open'));
        });

        if (scrim) {
            scrim.addEventListener('click', function () { setDrawer(false); });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setDrawer(false);
            }
        });
    }

    var filter = document.getElementById('statusFilter');
    if (filter) {
        filter.addEventListener('change', function () { filter.form.submit(); });
    }

    var availabilityForm = document.getElementById('availabilityForm');
    if (availabilityForm) {
        var pickers = availabilityForm.querySelectorAll('input[type="date"], input[type="time"]');
        Array.prototype.forEach.call(pickers, function (input) {
            input.addEventListener('change', function () { availabilityForm.requestSubmit(); });
        });
    }

    var passwordToggles = document.querySelectorAll('.auth-password-toggle');
    Array.prototype.forEach.call(passwordToggles, function (button) {
        var field = button.parentNode.querySelector('input');
        if (!field) {
            return;
        }

        button.addEventListener('click', function () {
            var reveal = field.type === 'password';
            field.type = reveal ? 'text' : 'password';

            button.setAttribute('aria-pressed', reveal ? 'true' : 'false');
            button.setAttribute('aria-label', (reveal ? 'Hide ' : 'Show ') + (field.id === 'password_confirm' ? 'password confirmation' : 'password'));

            field.focus({ preventScroll: true });
        });
    });

    var authForms = document.querySelectorAll('form[data-auth-form]');
    Array.prototype.forEach.call(authForms, function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.submitting === '1') {
                event.preventDefault();
                return;
            }

            if (!form.checkValidity()) {
                return;
            }

            form.dataset.submitting = '1';
            form.classList.add('is-submitting');

            var button = form.querySelector('.auth-submit');
            if (button) {
                button.setAttribute('aria-busy', 'true');

                var label = button.querySelector('.auth-submit-label');
                if (label && button.dataset.loadingLabel) {
                    label.textContent = button.dataset.loadingLabel;
                }
            }
        });
    });
    var clock = document.getElementById('topbarClock');
    if (clock) {
        var salonTime = new Intl.DateTimeFormat('en-US', {
            timeZone: 'Asia/Manila',
            weekday: 'long',
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
        });
        var tick = function () { clock.textContent = salonTime.format(new Date()); };
        tick();
        setInterval(tick, 30000);
    }
})();
