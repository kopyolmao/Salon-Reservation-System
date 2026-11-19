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

    Array.prototype.forEach.call(document.querySelectorAll('[data-auto-submit]'), function (field) {
        field.addEventListener('change', function () {
            if (field.form) {
                field.form.submit();
            }
        });
    });

    var bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        var reserve = document.getElementById('reserveButton');
        var reserveLabel = reserve ? reserve.querySelector('[data-reserve-label]') : null;
        var timeDisplay = bookingForm.querySelector('[data-selected-time]');
        var summaryDate = bookingForm.querySelector('[data-summary-date]');
        var endsDisplay = bookingForm.querySelector('[data-ends-at]');
        var staffDisplay = bookingForm.querySelector('[data-selected-staff]');
        var timePanel = document.getElementById('timePanel');
        var dateRequest = 0;

        var syncStaffLabel = function () {
            if (!staffDisplay) {
                return;
            }

            var checked = bookingForm.querySelector('input[name="stylist_id"]:checked');
            staffDisplay.textContent = checked ? (checked.dataset.name || 'Any available stylist') : 'Any available stylist';
        };

        var syncStaff = function (chosen) {
            var allowed = chosen ? (chosen.dataset.stylists || '').split(',') : null;

            Array.prototype.forEach.call(document.querySelectorAll('.staff-chip'), function (chip) {
                var id = chip.dataset.stylistId;
                var free = !allowed || id === '0' || allowed.indexOf(id) !== -1;
                var input = chip.querySelector('input');

                chip.classList.toggle('is-disabled', !free);

                if (!input) {
                    return;
                }

                input.disabled = !free;

                if (!free && input.checked) {
                    input.checked = false;
                    var any = document.querySelector('.staff-chip[data-stylist-id="0"] input');

                    if (any) {
                        any.checked = true;
                    }
                }
            });

            syncStaffLabel();
        };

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

            syncStaff(chosen);
        };

        bookingForm.addEventListener('change', function (event) {
            if (event.target && event.target.name === 'time') {
                syncTime();
            } else if (event.target && event.target.name === 'stylist_id') {
                syncStaffLabel();
            }
        });
        syncTime();

        var monthTabs = document.querySelectorAll('.month-tab');
        var monthPanels = document.querySelectorAll('[data-month-panel]');

        var setActiveMonth = function (key) {
            Array.prototype.forEach.call(monthTabs, function (tab) {
                var active = tab.dataset.month === key;
                tab.classList.toggle('is-active', active);

                if (active) {
                    tab.setAttribute('aria-current', 'true');
                } else {
                    tab.removeAttribute('aria-current');
                }
            });

            Array.prototype.forEach.call(monthPanels, function (panel) {
                panel.hidden = panel.dataset.monthPanel !== key;
            });
        };

        var markDate = function (chip) {
            Array.prototype.forEach.call(bookingForm.querySelectorAll('.calendar-day'), function (day) {
                day.classList.remove('is-selected');
                day.removeAttribute('aria-current');
            });

            chip.classList.add('is-selected');
            chip.setAttribute('aria-current', 'date');
            setActiveMonth(chip.dataset.month);
        };

        var selectDate = function (chip) {
            var request = ++dateRequest;
            var keepStaff = bookingForm.querySelector('input[name="stylist_id"]:checked');
            var keepStaffId = keepStaff ? keepStaff.value : '';

            timePanel.setAttribute('aria-busy', 'true');

            fetch(chip.dataset.timesUrl, { cache: 'no-store' })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Times request failed');
                    }

                    return response.text();
                })
                .then(function (html) {
                    if (request !== dateRequest) {
                        return;
                    }

                    timePanel.innerHTML = html;
                    timePanel.removeAttribute('aria-busy');
                    markDate(chip);

                    if (summaryDate) {
                        summaryDate.textContent = chip.dataset.summary;
                    }

                    if (keepStaffId) {
                        var kept = timePanel.querySelector('.staff-chip[data-stylist-id="' + keepStaffId + '"] input');

                        if (kept && !kept.disabled) {
                            kept.checked = true;
                        }
                    }

                    syncTime();
                    history.replaceState(null, '', chip.href);
                })
                .catch(function () {
                    if (request === dateRequest) {
                        window.location.href = chip.href;
                    }
                });
        };

        Array.prototype.forEach.call(bookingForm.querySelectorAll('.calendar-day[data-times-url]'), function (chip) {
            chip.addEventListener('click', function (event) {
                if (!timePanel || !window.fetch) {
                    return;
                }

                event.preventDefault();
                selectDate(chip);
            });
        });

        Array.prototype.forEach.call(monthTabs, function (tab) {
            tab.addEventListener('click', function (event) {
                if (!timePanel || !window.fetch) {
                    return;
                }

                event.preventDefault();

                var panel = document.getElementById('month-' + tab.dataset.month);
                var first = panel ? panel.querySelector('a.calendar-day[data-times-url]') : null;

                setActiveMonth(tab.dataset.month);

                if (first) {
                    selectDate(first);
                } else {
                    dateRequest++;
                }
            });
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
