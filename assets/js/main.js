/**
 * LuxStay Hotel Booking System — Main JavaScript
 * ES6+ vanilla JS, no jQuery dependency.
 */

'use strict';

/* ============================================================
   Constants
   ============================================================ */
const BASE_URL = document.querySelector('meta[name="base-url"]')?.content || '/luxstay';
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

/* ============================================================
   Utility helpers
   ============================================================ */

/**
 * Debounce a function call by `delay` ms.
 * @param {Function} fn
 * @param {number}   delay
 * @returns {Function}
 */
function debounce(fn, delay) {
    let timer;
    return function (...args) {
        clearTimeout(timer);
        timer = setTimeout(() => fn.apply(this, args), delay);
    };
}

function appendCsrfToken(payload) {
    if (!CSRF_TOKEN || payload.has('csrf_token')) {
        return payload;
    }
    payload.append('csrf_token', CSRF_TOKEN);
    return payload;
}

/**
 * Simple POST wrapper using the Fetch API.
 * Sends FormData and expects a JSON response.
 * @param {string}   url
 * @param {FormData|object} body
 * @returns {Promise<object>}
 */
async function postJSON(url, body) {
    let payload;
    if (body instanceof FormData) {
        payload = body;
    } else {
        payload = new FormData();
        Object.entries(body).forEach(([k, v]) => payload.append(k, v));
    }
    const response = await fetch(url, {
        method:      'POST',
        credentials: 'same-origin',
        body:        appendCsrfToken(payload),
    });
    if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
    }
    return response.json();
}

/**
 * Format a currency value (USD).
 * @param {number} amount
 * @returns {string}
 */
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style:    'currency',
        currency: 'USD',
    }).format(amount);
}

/**
 * Return today's date as YYYY-MM-DD string.
 * @returns {string}
 */
function todayISO() {
    return new Date().toISOString().split('T')[0];
}

/**
 * Count nights between two ISO date strings.
 * @param {string} checkIn
 * @param {string} checkOut
 * @returns {number}
 */
function countNights(checkIn, checkOut) {
    const msPerDay = 86400000;
    return Math.round((new Date(checkOut) - new Date(checkIn)) / msPerDay);
}

/* ============================================================
   1. Flash message auto-dismiss
   ============================================================ */
function initFlashMessages() {
    document.querySelectorAll('[data-auto-dismiss]').forEach(el => {
        setTimeout(() => {
            el.style.transition = 'opacity 0.5s';
            el.style.opacity    = '0';
            setTimeout(() => el.remove(), 500);
        }, 4000);
    });
}

/* ============================================================
   2. Booking form: availability check + price preview
   ============================================================ */
function initBookingForm() {
    const form = document.getElementById('booking-form');
    if (!form) return;

    const checkInInput   = document.getElementById('check_in');
    const checkOutInput  = document.getElementById('check_out');
    const roomIdInput    = document.getElementById('room_id');
    const submitBtn      = document.getElementById('submit-booking');
    const availArea      = document.getElementById('availability-area');
    if (!checkInInput || !checkOutInput) return;

    /**
     * Render an availability badge into `availArea`.
     * @param {boolean|null} available  null = loading
     */
    function renderAvailability(available) {
        if (!availArea) return;
        if (available === null) {
            availArea.innerHTML = `
                <span class="inline-spinner" aria-hidden="true"></span>
                <span class="text-muted" style="font-size:0.85rem;">Checking availability…</span>`;
            return;
        }
        if (available) {
            availArea.innerHTML = `
                <span class="availability-badge available">
                    <span class="dot"></span>Available
                </span>`;
        } else {
            availArea.innerHTML = `
                <span class="availability-badge unavailable">
                    <span class="dot"></span>Not Available
                </span>`;
        }
    }

    async function checkDates() {
        const checkIn  = checkInInput.value;
        const checkOut = checkOutInput.value;
        const roomId   = roomIdInput ? roomIdInput.value : '';

        if (!checkIn || !checkOut || !roomId) return;

        // Client-side validation first
        if (!validateDates(checkIn, checkOut, false)) return;

        // Show loading state
        renderAvailability(null);
        try {
            // Check availability
            const availData = await postJSON(
                `${BASE_URL}/ajax/check-availability.php`,
                { room_id: roomId, check_in: checkIn, check_out: checkOut }
            );
            const isAvailable = !!availData.available;
            renderAvailability(isAvailable);

            if (submitBtn) {
                submitBtn.disabled = !isAvailable;
            }
        } catch (err) {
            console.error('[LuxStay] Availability check failed:', err);
            if (availArea) {
                availArea.innerHTML = `
                    <span class="text-danger" style="font-size:0.85rem;">
                        &#9888; Could not check availability. Please try again.
                    </span>`;
            }
        }
    }

    const debouncedCheck = debounce(checkDates, 400);

    checkInInput.addEventListener('change', debouncedCheck);
    checkOutInput.addEventListener('change', debouncedCheck);

    // Fire immediately if dates are already pre-filled (e.g. from browse page)
    if (checkInInput.value && checkOutInput.value) {
        checkDates();
    }
}

/* ============================================================
   3. Booking date validation (client-side, pre-submit)
   ============================================================ */
/**
 * Validate check-in / check-out dates.
 * @param {string}  checkIn
 * @param {string}  checkOut
 * @param {boolean} showErrors  Whether to render inline error messages.
 * @returns {boolean}
 */
function validateDates(checkIn, checkOut, showErrors = true) {
    const today      = todayISO();
    let   valid      = true;

    const checkInEl  = document.getElementById('check_in');
    const checkOutEl = document.getElementById('check_out');

    function setError(input, message) {
        if (!showErrors || !input) return;
        clearError(input);
        input.classList.add('is-invalid');
        const errorDiv       = document.createElement('div');
        errorDiv.className   = 'invalid-feedback';
        errorDiv.textContent = message;
        input.parentNode.appendChild(errorDiv);
    }

    function clearError(input) {
        if (!input) return;
        input.classList.remove('is-invalid');
        const prev = input.parentNode.querySelector('.invalid-feedback');
        if (prev) prev.remove();
    }

    if (showErrors) {
        clearError(checkInEl);
        clearError(checkOutEl);
    }

    if (checkIn < today) {
        setError(checkInEl, 'Check-in date must be today or later.');
        valid = false;
    }

    if (checkOut <= checkIn) {
        setError(checkOutEl, 'Check-out must be after check-in date.');
        valid = false;
    }

    return valid;
}

function initDateValidation() {
    const form = document.getElementById('booking-form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        const checkIn  = (document.getElementById('check_in')?.value)  || '';
        const checkOut = (document.getElementById('check_out')?.value) || '';
        if (!validateDates(checkIn, checkOut, true)) {
            e.preventDefault();
        }
    });
}

/* ============================================================
   4. Star rating widget (review form)
   ============================================================ */
function initStarRatingWidget() {
    document.querySelectorAll('.star-rating-input').forEach(container => {
        const hiddenInput = document.getElementById('rating');
        if (!hiddenInput) return;

        // Build 5 star icons
        container.innerHTML = '';
        const stars = [];

        for (let i = 1; i <= 5; i++) {
            const star       = document.createElement('span');
            star.className   = 'star-icon';
            star.dataset.value = String(i);
            star.setAttribute('role', 'button');
            star.setAttribute('aria-label', `${i} star${i > 1 ? 's' : ''}`);
            star.textContent = '★';
            container.appendChild(star);
            stars.push(star);
        }

        let currentRating = parseInt(hiddenInput.value, 10) || 0;

        function applyHighlight(upTo) {
            stars.forEach(s => {
                const v = parseInt(s.dataset.value, 10);
                if (v <= upTo) {
                    s.classList.add('hovered');
                } else {
                    s.classList.remove('hovered');
                }
            });
        }

        function applySelected(rating) {
            stars.forEach(s => {
                const v = parseInt(s.dataset.value, 10);
                if (v <= rating) {
                    s.classList.add('selected');
                } else {
                    s.classList.remove('selected');
                }
            });
        }

        // Hover in
        container.addEventListener('mouseover', e => {
            const target = e.target.closest('.star-icon');
            if (!target) return;
            applyHighlight(parseInt(target.dataset.value, 10));
        });

        // Hover out — revert to selected
        container.addEventListener('mouseleave', () => {
            stars.forEach(s => s.classList.remove('hovered'));
            applySelected(currentRating);
        });

        // Click to set rating
        container.addEventListener('click', e => {
            const target = e.target.closest('.star-icon');
            if (!target) return;
            currentRating      = parseInt(target.dataset.value, 10);
            hiddenInput.value  = currentRating;
            applySelected(currentRating);
        });

        // Keyboard accessibility
        container.addEventListener('keydown', e => {
            if (e.key === 'ArrowRight' || e.key === 'ArrowUp') {
                currentRating = Math.min(5, currentRating + 1);
                hiddenInput.value = currentRating;
                applySelected(currentRating);
            } else if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') {
                currentRating = Math.max(1, currentRating - 1);
                hiddenInput.value = currentRating;
                applySelected(currentRating);
            }
        });
        container.setAttribute('tabindex', '0');

        // Initial render
        applySelected(currentRating);
    });
}

/* ============================================================
   5. Notification dropdown — mark as read
   ============================================================ */
function initNotificationDropdown() {
    const dropdown = document.getElementById('notif-dropdown-toggle');
    if (!dropdown) return;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    dropdown.addEventListener('show.bs.dropdown', () => {
        const unreadItems = document.querySelectorAll('[data-notif-id][data-unread="1"]');
        if (!unreadItems.length) return;

        const ids = [];
        unreadItems.forEach(item => {
            ids.push(item.dataset.notifId);
            item.dataset.unread = '0';
            item.classList.remove('unread');
            const dot = item.querySelector('.notif-unread-dot');
            if (dot) dot.remove();
        });

        // Update bell badge to 0
        const bellBadge = document.getElementById('notif-badge');
        if (bellBadge) {
            bellBadge.textContent = '0';
            bellBadge.style.display = 'none';
        }

        // Fire-and-forget requests for each notification ID
        ids.forEach(id => {
            postJSON(`${BASE_URL}/ajax/mark-notification-read.php`, {
                notification_id: id,
                csrf_token: csrfToken,
            })
                .catch(err => console.warn('[LuxStay] Mark-read failed for notif', id, err));
        });
    });
}

/* ============================================================
   6. Room image preview
   ============================================================ */
function initImagePreview() {
    const fileInput = document.getElementById('room-image');
    if (!fileInput) return;

    fileInput.addEventListener('change', () => {
        const file = fileInput.files[0];
        if (!file) return;

        const previewImg = document.querySelector('#image-preview img');
        if (!previewImg) return;

        const reader    = new FileReader();
        reader.onload   = e => {
            previewImg.src                           = e.target.result;
            previewImg.closest('#image-preview').style.display = 'block';
        };
        reader.readAsDataURL(file);
    });
}

/* ============================================================
   7. Admin dashboard Chart.js initialization
   ============================================================ */
function initRevenueChart() {
    const canvas = document.getElementById('revenue-chart');
    if (!canvas) return;

    // Chart.js must be loaded via <script> in the page
    if (typeof Chart === 'undefined') {
        console.warn('[LuxStay] Chart.js is not loaded — skipping revenue chart.');
        return;
    }

    let labels, values;

    try {
        labels = JSON.parse(canvas.dataset.labels || '[]');
        values = JSON.parse(canvas.dataset.values || '[]');
    } catch (e) {
        console.error('[LuxStay] Invalid chart data attributes:', e);
        return;
    }

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label:           'Revenue (USD)',
                data:            values,
                backgroundColor: 'rgba(201, 169, 110, 0.75)',
                borderColor:     'rgba(201, 169, 110, 1)',
                borderWidth:     2,
                borderRadius:    6,
                hoverBackgroundColor: 'rgba(232, 201, 138, 0.9)',
            }],
        },
        options: {
            responsive:          true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    labels: {
                        color:    '#1a1a2e',
                        font:     { weight: '600', size: 13 },
                    },
                },
                tooltip: {
                    callbacks: {
                        label: ctx => ` ${formatCurrency(ctx.parsed.y)}`,
                    },
                },
            },
            scales: {
                x: {
                    ticks: {
                        color: '#1a1a2e',
                        font:  { size: 12 },
                    },
                    grid: { display: false },
                },
                y: {
                    ticks: {
                        color:    '#6c757d',
                        font:     { size: 11 },
                        callback: val => formatCurrency(val),
                    },
                    grid: {
                        color: 'rgba(0,0,0,0.06)',
                    },
                    beginAtZero: true,
                },
            },
        },
    });
}

/* ============================================================
   8. Confirm dialogs for delete / destructive actions
   ============================================================ */
function initConfirmDialogs() {
    document.addEventListener('click', e => {
        const target = e.target.closest('[data-confirm]');
        if (!target) return;
        const message = target.dataset.confirm || 'Are you sure you want to proceed?';
        if (!window.confirm(message)) {
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    });
}

/* ============================================================
   9. Table row touch highlight (JS-assisted for touch devices)
   ============================================================ */
function initTableTouchHighlight() {
    const isTouchDevice = navigator.maxTouchPoints > 0;
    if (!isTouchDevice) return;

    document.querySelectorAll('.luxstay-table tbody tr').forEach(row => {
        row.addEventListener('touchstart', () => {
            row.classList.add('row-touch-active');
        }, { passive: true });
        row.addEventListener('touchend', () => {
            setTimeout(() => row.classList.remove('row-touch-active'), 300);
        }, { passive: true });
    });
}

/* ============================================================
   10. Receptionist status update form (standard POST, no AJAX)
   ============================================================ */
function initStatusUpdateForm() {
    const statusForm = document.getElementById('update-status-form');
    if (!statusForm) return;

    // Standard form submit — no AJAX needed; just add a loading indicator.
    statusForm.addEventListener('submit', () => {
        const submitBtn  = statusForm.querySelector('[type="submit"]');
        if (!submitBtn) return;
        submitBtn.disabled     = true;
        submitBtn.innerHTML    = '<span class="inline-spinner" aria-hidden="true"></span> Updating…';
    });
}

/* ============================================================
   11. Mobile admin sidebar toggle
   ============================================================ */
function initMobileSidebar() {
    const toggleBtn = document.getElementById('sidebar-toggle');
    const sidebar   = document.querySelector('.admin-sidebar');
    if (!toggleBtn || !sidebar) return;

    // Create overlay element if it doesn't exist
    let overlay = document.querySelector('.sidebar-overlay');
    if (!overlay) {
        overlay           = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);
    }

    function openSidebar() {
        sidebar.classList.add('sidebar-open');
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
        toggleBtn.setAttribute('aria-expanded', 'true');
    }

    function closeSidebar() {
        sidebar.classList.remove('sidebar-open');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
        toggleBtn.setAttribute('aria-expanded', 'false');
    }

    function isSidebarOpen() {
        return sidebar.classList.contains('sidebar-open');
    }

    toggleBtn.addEventListener('click', () => {
        isSidebarOpen() ? closeSidebar() : openSidebar();
    });

    overlay.addEventListener('click', closeSidebar);

    // Close sidebar on Escape key
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && isSidebarOpen()) closeSidebar();
    });

    // Close sidebar on window resize if it becomes desktop-sized
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992 && isSidebarOpen()) {
            closeSidebar();
        }
    });
}

/* ============================================================
   12. Tooltip initialization (Bootstrap tooltips)
   ============================================================ */
function initTooltips() {
    if (typeof bootstrap === 'undefined' || !bootstrap.Tooltip) return;
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
        new bootstrap.Tooltip(el, { trigger: 'hover focus' });
    });
}

/* ============================================================
   13. Smooth scroll for anchor links
   ============================================================ */
function initSmoothScrollLinks() {
    document.querySelectorAll('a[href^="#"]').forEach(link => {
        link.addEventListener('click', e => {
            const targetId = link.getAttribute('href');
            if (targetId === '#') return;
            const target = document.querySelector(targetId);
            if (!target) return;
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });
}

/* ============================================================
   14. Room filter / search on listings page
   ============================================================ */
function initRoomFilter() {
    const filterForm    = document.getElementById('room-filter-form');
    const roomContainer = document.getElementById('room-list-container');
    if (!filterForm || !roomContainer) return;

    const typeSelect   = filterForm.querySelector('#filter-type');
    const priceRange   = filterForm.querySelector('#filter-max-price');
    const priceDisplay = filterForm.querySelector('#price-display');

    if (priceRange && priceDisplay) {
        priceRange.addEventListener('input', () => {
            priceDisplay.textContent = formatCurrency(priceRange.value);
        });
    }

    function filterRooms() {
        const selectedType = typeSelect ? typeSelect.value : '';
        const maxPrice     = priceRange  ? parseFloat(priceRange.value) : Infinity;

        document.querySelectorAll('.room-card-wrapper').forEach(wrapper => {
            const cardType  = wrapper.dataset.type  || '';
            const cardPrice = parseFloat(wrapper.dataset.price) || 0;

            const typeMatch  = !selectedType || cardType === selectedType;
            const priceMatch = cardPrice <= maxPrice;

            wrapper.style.display = (typeMatch && priceMatch) ? '' : 'none';
        });

        // Show/hide empty state
        const visible   = [...document.querySelectorAll('.room-card-wrapper')]
                              .filter(w => w.style.display !== 'none');
        const emptyEl   = document.getElementById('no-rooms-message');
        if (emptyEl) emptyEl.style.display = visible.length === 0 ? '' : 'none';
    }

    filterForm.addEventListener('change', filterRooms);
    filterForm.addEventListener('input',  debounce(filterRooms, 200));
}

/* ============================================================
   15. Back-to-top button
   ============================================================ */
function initBackToTop() {
    const btn = document.getElementById('back-to-top');
    if (!btn) return;

    window.addEventListener('scroll', () => {
        if (window.scrollY > 400) {
            btn.style.opacity  = '1';
            btn.style.pointerEvents = 'auto';
        } else {
            btn.style.opacity  = '0';
            btn.style.pointerEvents = 'none';
        }
    }, { passive: true });

    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

/* ============================================================
   16. Form password visibility toggle
   ============================================================ */
function initPasswordToggle() {
    document.querySelectorAll('[data-password-toggle]').forEach(btn => {
        const targetId = btn.dataset.passwordToggle;
        const input    = document.getElementById(targetId);
        if (!input) return;

        btn.addEventListener('click', () => {
            const isPassword      = input.type === 'password';
            input.type            = isPassword ? 'text' : 'password';
            btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
            // Toggle icon text if using text icons
            const icon = btn.querySelector('.toggle-icon');
            if (icon) icon.textContent = isPassword ? '🙈' : '👁';
        });
    });
}

/* ============================================================
   17. Toast notification helper (no jQuery)
   ============================================================ */
/**
 * Show a Bootstrap-style toast notification.
 * @param {string} message
 * @param {'success'|'danger'|'warning'|'info'} type
 * @param {number} duration  Auto-dismiss in ms (0 = no auto-dismiss)
 */
function showToast(message, type = 'info', duration = 4000) {
    let container = document.getElementById('toast-container');
    if (!container) {
        container           = document.createElement('div');
        container.id        = 'toast-container';
        container.className = 'flash-container';
        document.body.appendChild(container);
    }

    const alertEl           = document.createElement('div');
    alertEl.className       = `alert alert-${type} alert-dismissible shadow-sm`;
    alertEl.setAttribute('role', 'alert');
    alertEl.innerHTML       = `
        ${escapeHtml(message)}
        <button type="button" class="btn-close" aria-label="Close"></button>`;

    alertEl.querySelector('.btn-close').addEventListener('click', () => alertEl.remove());
    container.appendChild(alertEl);

    if (duration > 0) {
        setTimeout(() => {
            alertEl.style.transition = 'opacity 0.5s';
            alertEl.style.opacity    = '0';
            setTimeout(() => alertEl.remove(), 500);
        }, duration);
    }
}

/**
 * Escape HTML to prevent XSS in dynamically inserted text.
 * @param {string} str
 * @returns {string}
 */
function escapeHtml(str) {
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(str).replace(/[&<>"']/g, ch => map[ch]);
}

/* ============================================================
   18. Set minimum date on date inputs
   ============================================================ */
function initDateInputLimits() {
    const today = todayISO();

    const checkInEl  = document.getElementById('check_in');
    const checkOutEl = document.getElementById('check_out');

    if (checkInEl && !checkInEl.min) {
        checkInEl.min = today;
    }

    if (checkInEl && checkOutEl) {
        checkInEl.addEventListener('change', () => {
            if (checkInEl.value) {
                // check-out must be at least the day after check-in
                const nextDay     = new Date(checkInEl.value);
                nextDay.setDate(nextDay.getDate() + 1);
                checkOutEl.min    = nextDay.toISOString().split('T')[0];
                if (checkOutEl.value && checkOutEl.value <= checkInEl.value) {
                    checkOutEl.value = '';
                }
            }
        });
    }
}

/* ============================================================
   DOMContentLoaded — bootstrap everything
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {

    // Core UI
    initFlashMessages();
    initTooltips();
    initSmoothScrollLinks();
    initBackToTop();
    initPasswordToggle();

    // Booking / room pages
    initBookingForm();
    initDateValidation();
    initDateInputLimits();
    initStarRatingWidget();
    initRoomFilter();
    initImagePreview();

    // Notifications
    initNotificationDropdown();

    // Admin pages
    initMobileSidebar();
    initConfirmDialogs();
    initStatusUpdateForm();
    initTableTouchHighlight();

    // Charts (Chart.js must be included in the page before this script)
    initRevenueChart();

    // Expose showToast globally for inline PHP-generated calls if needed
    window.luxStay = {
        showToast,
        formatCurrency,
        postJSON,
    };
});
