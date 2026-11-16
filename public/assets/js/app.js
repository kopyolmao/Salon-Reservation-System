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

    var carouselButtons = document.querySelectorAll('[data-carousel]');
    Array.prototype.forEach.call(carouselButtons, function (button) {
        button.addEventListener('click', function () {
            var track = document.getElementById(button.dataset.carousel);
            if (!track) {
                return;
            }

            var step = Math.max(200, track.clientWidth * 0.8);
            track.scrollBy({ left: button.dataset.dir === 'prev' ? -step : step, behavior: 'smooth' });
        });
    });

    var centerChip = function (chip) {
        if (!chip) {
            return;
        }

        var track = chip.parentNode;
        var chipRect = chip.getBoundingClientRect();
        track.scrollLeft += chipRect.left - track.getBoundingClientRect().left - (track.clientWidth - chipRect.width) / 2;
    };

    centerChip(document.querySelector('.day-chip.is-selected'));
    var checkedTime = document.querySelector('.time-chip input:checked');
    centerChip(checkedTime ? checkedTime.parentNode : null);

    var bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        var reserve = document.getElementById('reserveButton');
        var reserveLabel = reserve ? reserve.querySelector('[data-reserve-label]') : null;
        var timeDisplay = bookingForm.querySelector('[data-selected-time]');
        var endsDisplay = bookingForm.querySelector('[data-ends-at]');
        var timeInputs = bookingForm.querySelectorAll('input[name="time"]');

        var syncTime = function () {
            var chosen = bookingForm.querySelector('input[name="time"]:checked');

            if (timeDisplay) {
                timeDisplay.textContent = chosen ? chosen.dataset.label : 'No time selected';
            }

            if (endsDisplay) {
                endsDisplay.hidden = !chosen;
                endsDisplay.textContent = chosen ? 'Ends at ' + chosen.dataset.end : '';
            }

            if (reserve && reserveLabel) {
                reserveLabel.textContent = chosen ? 'Reserve ' + chosen.dataset.label : 'Reserve appointment';
                reserve.disabled = !chosen;
            }
        };

        Array.prototype.forEach.call(timeInputs, function (input) {
            input.addEventListener('change', syncTime);
        });
        syncTime();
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
