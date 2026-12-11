/* FutsalHub — front-end behaviour
   Handles navigation, booking availability, checkout, payments and dashboard actions. */
(() => {
    'use strict';

    const APP = window.APP || {};
    const CSRF = APP.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '';

    const qs = (selector, root = document) => root.querySelector(selector);
    const qsa = (selector, root = document) => Array.from(root.querySelectorAll(selector));

    const money = (value) => {
        const amount = Number(value || 0);
        const formatted = amount.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        return `Rs ${formatted}`;
    };

    const formatTime = (value) => {
        if (!value) return '—';
        const [hourRaw, minute] = String(value).slice(0, 5).split(':');
        let hour = parseInt(hourRaw, 10);
        const suffix = hour >= 12 ? 'PM' : 'AM';
        hour = hour % 12 || 12;
        return `${hour}:${minute} ${suffix}`;
    };

    const wait = (ms) => new Promise((resolve) => window.setTimeout(resolve, ms));

    async function api(path, options = {}) {
        const { method = 'GET', body, headers = {} } = options;
        const response = await fetch(path, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-Token': CSRF,
                ...headers,
            },
            body: body === undefined ? undefined : JSON.stringify(body),
        });

        let payload = null;
        try {
            payload = await response.json();
        } catch (error) {
            payload = null;
        }

        if (!response.ok || !payload || payload.success !== true) {
            const message = payload?.error?.message || `Request failed (HTTP ${response.status}).`;
            const failure = new Error(message);
            failure.status = response.status;
            failure.payload = payload;
            throw failure;
        }

        return payload;
    }

    function toast(message, type = 'success') {
        if (!message) return;
        let stack = qs('#toast-stack');
        if (!stack) {
            stack = document.createElement('div');
            stack.id = 'toast-stack';
            stack.className = 'toast-stack';
            stack.setAttribute('aria-live', 'polite');
            document.body.appendChild(stack);
        }

        const item = document.createElement('div');
        item.className = `toast toast--${type}`;
        item.dataset.toast = '';
        item.innerHTML = `<span class="toast__icon">${type === 'error' ? '!' : '✓'}</span><p></p><button type="button" data-toast-close aria-label="Dismiss">×</button>`;
        item.querySelector('p').textContent = message;
        stack.appendChild(item);

        const dismiss = () => {
            if (item.classList.contains('is-leaving')) return;
            item.classList.add('is-leaving');
            window.setTimeout(() => item.remove(), 260);
        };

        item.querySelector('[data-toast-close]')?.addEventListener('click', dismiss);
        window.setTimeout(dismiss, 6000);
    }

    function showAlert(container, error, success = false) {
        if (!container) return;
        const details = error?.payload?.error?.details;
        let message = typeof error === 'string' ? error : error?.message || 'Something went wrong.';
        let detailHtml = '';

        if (details && typeof details === 'object') {
            const items = Object.values(details)
                .flat()
                .filter(Boolean)
                .slice(0, 4);
            if (items.length > 0) {
                detailHtml = `<ul>${items.map((item) => `<li>${escapeHtml(String(item))}</li>`).join('')}</ul>`;
            }
        }

        container.innerHTML = `<strong>${escapeHtml(message)}</strong>${detailHtml}`;
        container.hidden = false;
        container.classList.toggle('is-success', success);
    }

    function hideAlert(container) {
        if (!container) return;
        container.hidden = true;
        container.innerHTML = '';
        container.classList.remove('is-success');
    }

    function escapeHtml(value) {
        return value.replace(/[&<>"']/g, (character) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        }[character]));
    }

    function setLoading(button, loading, label = 'Working…') {
        if (!button) return;
        if (loading) {
            button.dataset.originalLabel = button.innerHTML;
            button.disabled = true;
            button.classList.add('is-loading');
            button.innerHTML = label;
        } else {
            button.disabled = false;
            button.classList.remove('is-loading');
            if (button.dataset.originalLabel) {
                button.innerHTML = button.dataset.originalLabel;
                delete button.dataset.originalLabel;
            }
        }
    }

    function serialize(form) {
        const data = {};
        new FormData(form).forEach((value, key) => {
            if (key === '_csrf') return;
            const clean = typeof value === 'string' ? value.trim() : value;
            const parts = key.replace(/\]/g, '').split('[');

            if (parts.length === 1) {
                data[key] = clean;
                return;
            }

            let cursor = data;
            for (let index = 0; index < parts.length - 1; index += 1) {
                const part = parts[index];
                if (typeof cursor[part] !== 'object' || cursor[part] === null) {
                    cursor[part] = {};
                }
                cursor = cursor[part];
            }
            cursor[parts[parts.length - 1]] = clean;
        });
        return data;
    }

    /* ---------------------------------------------------------------------
       Header & navigation
       --------------------------------------------------------------------- */

    function initHeader() {
        const header = qs('[data-site-header]');
        if (header) {
            const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        }

        const toggle = qs('[data-nav-toggle]');
        const nav = qs('[data-site-nav]');

        if (toggle && nav) {
            toggle.addEventListener('click', () => {
                const open = nav.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
            });

            qsa('a', nav).forEach((link) => link.addEventListener('click', () => {
                nav.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            }));
        }

        qsa('[data-toast]', document).forEach((item) => {
            const dismiss = () => {
                item.classList.add('is-leaving');
                window.setTimeout(() => item.remove(), 260);
            };
            qs('[data-toast-close]', item)?.addEventListener('click', dismiss);
            window.setTimeout(dismiss, 7000);
        });
    }

    /* ---------------------------------------------------------------------
       Authentication forms
       --------------------------------------------------------------------- */

    function initAuthForms() {
        qsa('[data-auth-form]').forEach((form) => {
            const alertBox = qs('[data-form-alert]', form);
            const submitButton = qs('[data-submit-button]', form);

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                hideAlert(alertBox);

                const data = serialize(form);

                if (data.password && data.password_confirmation !== undefined && data.password !== data.password_confirmation) {
                    showAlert(alertBox, 'The passwords do not match.');
                    return;
                }

                if (form.hasAttribute('data-register-form') && !data.academic_ack) {
                    showAlert(alertBox, 'Please confirm the academic-use notice before creating an account.');
                    return;
                }

                delete data.academic_ack;
                setLoading(submitButton, true, 'Please wait…');

                try {
                    const result = await api(form.dataset.api, { method: 'POST', body: data });
                    const redirect = form.dataset.next || result.data?.home || APP.home || '/dashboard';
                    window.location.assign(redirect.startsWith('/') ? redirect : '/dashboard');
                } catch (error) {
                    showAlert(alertBox, error);
                    setLoading(submitButton, false);
                }
            });
        });

        qsa('[data-demo-email]').forEach((button) => {
            button.addEventListener('click', () => {
                const form = qs('[data-auth-form]');
                if (!form) return;
                const email = qs('[name="email"]', form);
                const password = qs('[name="password"]', form);
                if (email) email.value = button.dataset.demoEmail || '';
                if (password) password.value = button.dataset.demoPassword || '';
                form.requestSubmit();
            });
        });
    }

    /* ---------------------------------------------------------------------
       Venue booking widget
       --------------------------------------------------------------------- */

    function initBookingWidgets() {
        qsa('[data-booking-widget]').forEach((root) => {
            const courtSelect = qs('[data-booking-court]', root);
            const dateInput = qs('[data-booking-date]', root);
            const slotsBox = qs('[data-booking-slots]', root);
            const options = qs('[data-booking-options]', root);
            const durationSelect = qs('[data-booking-duration]', root);
            const summaryCourt = qs('[data-booking-summary-court]', root);
            const summaryTime = qs('[data-booking-summary-time]', root);
            const summaryTotal = qs('[data-booking-total]', root);
            const submitButton = qs('[data-booking-submit]', root);
            const alertBox = qs('[data-booking-alert]', root);

            if (!courtSelect || !dateInput || !slotsBox || !submitButton) return;

            const bookingMeta = {
                slotMinutes: 30,
                slots: [],
                selected: [],
                loading: false,
                requestId: 0,
            };

            const authenticated = root.dataset.authenticated === '1';
            const loginUrl = root.dataset.loginUrl || '/login';

            const courtName = () => {
                const option = courtSelect.options[courtSelect.selectedIndex];
                return option ? option.textContent.split('·')[0].trim() : 'Court';
            };

            const availableSlots = () => bookingMeta.slots;

            const resetSelection = () => {
                bookingMeta.selected = [];
                options.hidden = true;
                submitButton.disabled = true;
                if (alertBox) hideAlert(alertBox);
            };

            const renderSlots = () => {
                slotsBox.innerHTML = '';

                if (bookingMeta.slots.length === 0) {
                    const state = document.createElement('div');
                    state.className = 'slot-picker__empty';
                    state.textContent = 'No bookable slots for this date. Try another day or court.';
                    slotsBox.appendChild(state);
                    return;
                }

                const grid = document.createElement('div');
                grid.className = 'slot-picker__grid';

                availableSlots().forEach((slot) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'slot';
                    button.textContent = formatTime(slot.start_time).replace(':00', '');
                    button.dataset.start = slot.start_time;
                    button.dataset.end = slot.end_time;
                    button.dataset.price = slot.price ?? '';

                    if (!slot.available) {
                        button.disabled = true;
                        if (slot.reason === 'booked') button.textContent = 'Taken';
                    } else {
                        button.title = `${formatTime(slot.start_time)} – ${formatTime(slot.end_time)} · ${money(slot.price)}`;
                        const index = bookingMeta.selected.findIndex((selected) => selected.start_time === slot.start_time);
                        if (index !== -1) {
                            button.classList.add('is-selected');
                        }
                        button.addEventListener('click', () => handleSlotClick(slot));
                    }

                    grid.appendChild(button);
                });

                slotsBox.appendChild(grid);
            };

            const handleSlotClick = (slot) => {
                const selected = bookingMeta.selected;
                const index = selected.findIndex((item) => item.start_time === slot.start_time);
                const maxSlots = 6;

                if (index !== -1) {
                    bookingMeta.selected = selected.slice(0, index);
                } else if (selected.length === 0) {
                    bookingMeta.selected = [slot];
                } else if (selected.length >= maxSlots) {
                    showAlert(alertBox, 'You can book a maximum of three hours at a time.');
                    return;
                } else {
                    const first = selected[0];
                    const last = selected[selected.length - 1];

                    if (slot.start_time === last.end_time) {
                        bookingMeta.selected = [...selected, slot];
                    } else if (slot.end_time === first.start_time) {
                        bookingMeta.selected = [slot, ...selected];
                    } else {
                        bookingMeta.selected = [slot];
                    }
                }

                hideAlert(alertBox);
                renderSlots();
                renderSummary();
            };

            const renderSummary = () => {
                const selected = bookingMeta.selected;

                if (selected.length === 0) {
                    options.hidden = true;
                    submitButton.disabled = true;
                    return;
                }

                const totalMinutes = selected.length * bookingMeta.slotMinutes;
                const total = selected.reduce((sum, slot) => sum + Number(slot.price || 0), 0);

                options.hidden = false;
                submitButton.disabled = false;

                if (summaryCourt) summaryCourt.textContent = `${courtName()} · ${dateInput.value}`;
                if (summaryTime) {
                    summaryTime.textContent = `${formatTime(selected[0].start_time)} – ${formatTime(selected[selected.length - 1].end_time)}`;
                }
                if (summaryTotal) summaryTotal.textContent = money(total);

                if (durationSelect) {
                    const optionsList = [];
                    for (let minutes = bookingMeta.slotMinutes; minutes <= totalMinutes; minutes += bookingMeta.slotMinutes) {
                        optionsList.push(`<option value="${minutes}" ${minutes === totalMinutes ? 'selected' : ''}>${minutes >= 60 ? `${minutes / 60} hr${minutes > 60 ? 's' : ''}` : `${minutes} min`}</option>`);
                    }
                    durationSelect.innerHTML = optionsList.join('');
                }
            };

            if (durationSelect) {
                durationSelect.addEventListener('change', () => {
                    const count = Math.max(1, parseInt(durationSelect.value, 10) / bookingMeta.slotMinutes);
                    bookingMeta.selected = bookingMeta.selected.slice(0, count);
                    renderSlots();
                    renderSummary();
                });
            }

            const fetchAvailability = async () => {
                const courtId = courtSelect.value;
                const date = dateInput.value;

                if (!courtId || !date) return;

                const requestId = ++bookingMeta.requestId;
                bookingMeta.loading = true;
                resetSelection();
                slotsBox.innerHTML = '<div class="slot-picker__loading"><span></span> Checking live availability…</div>';

                try {
                    const result = await api(`/api/courts/${encodeURIComponent(courtId)}/availability?date=${encodeURIComponent(date)}`);
                    if (requestId !== bookingMeta.requestId) return;

                    bookingMeta.slots = result.data?.slots || [];
                    bookingMeta.slotMinutes = Number(result.data?.slot_minutes || 30);
                    bookingMeta.loading = false;

                    if (result.data?.is_closed) {
                        slotsBox.innerHTML = '<div class="slot-picker__empty">The venue is closed on this date. Choose another day.</div>';
                        return;
                    }

                    renderSlots();
                } catch (error) {
                    if (requestId !== bookingMeta.requestId) return;
                    bookingMeta.loading = false;
                    bookingMeta.slots = [];
                    slotsBox.innerHTML = '<div class="slot-picker__empty">Availability could not be loaded. Please try again.</div>';
                    showAlert(alertBox, error);
                }
            };

            courtSelect.addEventListener('change', fetchAvailability);
            dateInput.addEventListener('change', fetchAvailability);

            submitButton.addEventListener('click', async () => {
                if (!authenticated) {
                    window.location.assign(loginUrl);
                    return;
                }

                const selected = bookingMeta.selected;
                if (selected.length === 0) return;

                hideAlert(alertBox);
                setLoading(submitButton, true, 'Creating booking…');

                try {
                    const result = await api('/api/bookings', {
                        method: 'POST',
                        body: {
                            court_id: Number(courtSelect.value),
                            booking_date: dateInput.value,
                            start_time: selected[0].start_time,
                            duration_minutes: selected.length * bookingMeta.slotMinutes,
                            notes: '',
                        },
                    });

                    const reference = result.data?.booking?.reference;
                    if (reference) {
                        window.location.assign(`/checkout/${encodeURIComponent(reference)}`);
                    } else {
                        window.location.reload();
                    }
                } catch (error) {
                    showAlert(alertBox, error);
                    setLoading(submitButton, false);
                    fetchAvailability();
                }
            });

            fetchAvailability();
        });
    }

    /* ---------------------------------------------------------------------
       Checkout & countdowns
       --------------------------------------------------------------------- */

    function initCountdowns() {
        const countdowns = qsa('[data-countdown]');

        countdowns.forEach((element) => {
            let seconds = parseInt(element.dataset.expiresIn || '0', 10);

            if (!Number.isFinite(seconds)) seconds = 0;

            const render = () => {
                const safe = Math.max(0, seconds);
                const minutes = Math.floor(safe / 60);
                const rest = safe % 60;
                element.textContent = `${String(minutes).padStart(2, '0')}:${String(rest).padStart(2, '0')}`;
                element.classList.toggle('is-urgent', safe <= 120 && safe > 0);
                if (safe === 0) element.textContent = '00:00';
            };

            render();

            if (seconds <= 0) {
                const page = qs('[data-checkout]');
                if (page) {
                    const payButton = qs('[data-pay-now]', page);
                    if (payButton) payButton.disabled = true;
                    showAlert(qs('[data-checkout-alert]', page), 'The payment window has ended. Please book the slot again.');
                }
                return;
            }

            const interval = window.setInterval(() => {
                seconds -= 1;
                render();

                if (seconds <= 0) {
                    window.clearInterval(interval);
                    const page = qs('[data-checkout]');
                    if (page) {
                        const payButton = qs('[data-pay-now]', page);
                        if (payButton) payButton.disabled = true;
                        showAlert(qs('[data-checkout-alert]', page), 'The payment window has ended. Please book the slot again.');
                    }
                }
            }, 1000);
        });
    }

    function initCheckout() {
        qsa('[data-checkout]').forEach((panel) => {
            const button = qs('[data-pay-now]', panel);
            const alertBox = qs('[data-checkout-alert]', panel);

            if (!button) return;

            button.addEventListener('click', async () => {
                const reference = panel.dataset.bookingReference;
                if (!reference) return;

                hideAlert(alertBox);
                setLoading(button, true, 'Starting payment…');

                try {
                    const result = await api('/api/payments/initiate', {
                        method: 'POST',
                        body: { booking_reference: reference, gateway: 'mock' },
                    });

                    const redirect = result.data?.redirect_url;
                    if (redirect) {
                        window.location.assign(redirect);
                    } else {
                        throw new Error('The payment gateway did not return a redirect URL.');
                    }
                } catch (error) {
                    showAlert(alertBox, error);
                    setLoading(button, false);
                }
            });
        });
    }

    function initMockPayment() {
        qsa('[data-mock-payment]').forEach((panel) => {
            const paymentId = panel.dataset.mockPayment;
            const alertBox = qs('[data-mock-alert]', panel);

            qsa('[data-mock-outcome]', panel).forEach((button) => {
                button.addEventListener('click', async () => {
                    const outcome = button.dataset.mockOutcome;
                    if (!outcome) return;

                    if (outcome !== 'success' && !window.confirm('Are you sure you want to simulate a failed or cancelled payment?')) {
                        return;
                    }

                    hideAlert(alertBox);
                    setLoading(button, true, 'Processing…');

                    try {
                        const result = await api(`/api/payments/mock/${encodeURIComponent(paymentId)}/complete`, {
                            method: 'POST',
                            body: { outcome },
                        });

                        const redirect = result.data?.redirect_url || '/dashboard';
                        if (outcome === 'success') {
                            window.location.assign(`${redirect}?paid=1`);
                        } else {
                            window.location.assign(redirect);
                        }
                    } catch (error) {
                        showAlert(alertBox, error);
                        setLoading(button, false);
                    }
                });
            });
        });
    }

    /* ---------------------------------------------------------------------
       Booking cancellation & owner actions
       --------------------------------------------------------------------- */

    function initBookingActions() {
        qsa('[data-cancel-booking]').forEach((button) => {
            button.addEventListener('click', async () => {
                const reference = button.dataset.cancelBooking;
                if (!reference) return;
                if (!window.confirm('Cancel this booking and release the slot?')) return;

                setLoading(button, true, 'Cancelling…');

                try {
                    const result = await api(`/api/bookings/${encodeURIComponent(reference)}/cancel`, { method: 'POST' });
                    toast(result.message || 'Booking cancelled.');
                    await wait(500);
                    window.location.reload();
                } catch (error) {
                    toast(error.message, 'error');
                    setLoading(button, false);
                }
            });
        });

        qsa('[data-owner-booking-status]').forEach((button) => {
            button.addEventListener('click', async () => {
                const id = button.dataset.ownerBookingStatus;
                const status = button.dataset.status;
                if (!id || !status) return;

                const verb = status === 'completed' ? 'mark this booking as completed' : 'cancel this booking';
                if (!window.confirm(`Do you really want to ${verb}?`)) return;

                setLoading(button, true, 'Updating…');

                try {
                    const result = await api(`/api/owner/bookings/${encodeURIComponent(id)}`, {
                        method: 'PATCH',
                        body: { status },
                    });
                    toast(result.message || 'Booking updated.');
                    await wait(500);
                    window.location.reload();
                } catch (error) {
                    toast(error.message, 'error');
                    setLoading(button, false);
                }
            });
        });
    }

    /* ---------------------------------------------------------------------
       Admin actions
       --------------------------------------------------------------------- */

    function initAdminActions() {
        qsa('[data-admin-approval]').forEach((button) => {
            button.addEventListener('click', async () => {
                const id = button.dataset.adminApproval;
                const status = button.dataset.status;
                if (!id || !status) return;

                const card = button.closest('.approval-card');
                const reason = card ? qs('[data-rejection-reason]', card)?.value.trim() : '';

                if (status === 'rejected' && !reason) {
                    toast('Add a rejection reason before rejecting the venue.', 'error');
                    return;
                }

                setLoading(button, true, 'Saving…');

                try {
                    const result = await api(`/api/admin/venues/${encodeURIComponent(id)}/approval`, {
                        method: 'PATCH',
                        body: { status, rejection_reason: reason || null },
                    });
                    toast(result.message || 'Venue updated.');
                    await wait(400);
                    window.location.reload();
                } catch (error) {
                    toast(error.message, 'error');
                    setLoading(button, false);
                }
            });
        });

        qsa('[data-admin-user-status]').forEach((button) => {
            button.addEventListener('click', async () => {
                const id = button.dataset.adminUserStatus;
                const status = button.dataset.status;
                if (!id || !status) return;

                const verb = status === 'suspended' ? 'suspend' : 'reactivate';
                if (!window.confirm(`Do you really want to ${verb} this account?`)) return;

                setLoading(button, true, 'Saving…');

                try {
                    const result = await api(`/api/admin/users/${encodeURIComponent(id)}/status`, {
                        method: 'PATCH',
                        body: { status },
                    });
                    toast(result.message || 'User updated.');
                    await wait(400);
                    window.location.reload();
                } catch (error) {
                    toast(error.message, 'error');
                    setLoading(button, false);
                }
            });
        });
    }

    /* ---------------------------------------------------------------------
       Generic API forms (owner & admin inline forms)
       --------------------------------------------------------------------- */

    function initApiForms() {
        qsa('form[data-api]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();

                const button = qs('button[type="submit"]', form);
                const method = (form.dataset.method || 'POST').toUpperCase();
                const alertBox = qs('[data-form-alert]', form);
                const data = serialize(form);

                if (alertBox) hideAlert(alertBox);
                setLoading(button, true, 'Saving…');

                try {
                    const result = await api(form.dataset.api, { method, body: data });
                    toast(result.message || 'Saved.');
                    form.reset();

                    if (form.dataset.reload === '1') {
                        await wait(500);
                        window.location.reload();
                    } else {
                        setLoading(button, false);
                    }
                } catch (error) {
                    if (alertBox) {
                        showAlert(alertBox, error);
                    } else {
                        toast(error.message, 'error');
                    }
                    setLoading(button, false);
                }
            });
        });
    }

    /* ---------------------------------------------------------------------
       Small conveniences
       --------------------------------------------------------------------- */

    function initAutoSubmit() {
        qsa('[data-auto-submit]').forEach((field) => {
            field.addEventListener('change', () => field.form?.requestSubmit());
        });
    }

    function initDetailsMenus() {
        qsa('details.user-menu').forEach((menu) => {
            document.addEventListener('click', (event) => {
                if (!menu.contains(event.target)) menu.removeAttribute('open');
            });
        });
    }

    function boot() {
        initHeader();
        initAuthForms();
        initBookingWidgets();
        initCountdowns();
        initCheckout();
        initMockPayment();
        initBookingActions();
        initAdminActions();
        initApiForms();
        initAutoSubmit();
        initDetailsMenus();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
