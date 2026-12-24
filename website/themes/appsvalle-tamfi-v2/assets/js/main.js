/* SPDX-License-Identifier: GPL-2.0-or-later */
/**
 * AppsValle TAMFI v2 — main theme JS
 * - Scroll-reveal (IntersectionObserver)
 * - Chip filter toggle
 * - Ticker pause on hover
 */
(function () {
    'use strict';

    // Scroll reveal
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) {
                    e.target.classList.add('in');
                    io.unobserve(e.target);
                }
            });
        }, { threshold: 0.12 });
        document.querySelectorAll('.tamfi-v2 .reveal').forEach(function (el) { io.observe(el); });
    } else {
        document.querySelectorAll('.tamfi-v2 .reveal').forEach(function (el) { el.classList.add('in'); });
    }

    // Chip filter
    document.querySelectorAll('.tamfi-v2 .chip').forEach(function (c) {
        c.addEventListener('click', function (e) {
            if (c.tagName.toLowerCase() === 'a') return;
            e.preventDefault();
            document.querySelectorAll('.tamfi-v2 .chip').forEach(function (x) { x.classList.remove('active'); });
            c.classList.add('active');
        });
    });

    // Ticker pause on hover
    var rail = document.querySelector('.tamfi-v2 .ticker-rail');
    if (rail && rail.parentElement) {
        rail.parentElement.addEventListener('mouseenter', function () { rail.style.animationPlayState = 'paused'; });
        rail.parentElement.addEventListener('mouseleave', function () { rail.style.animationPlayState = 'running'; });
    }

    // Masthead mobile toggle
    var toggle = document.querySelector('.tamfi-v2 .masthead-toggle');
    var masthead = document.querySelector('.tamfi-v2 .masthead-inner');
    if (toggle && masthead) {
        toggle.addEventListener('click', function () {
            var open = masthead.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // -----------------------------------------------------------------
    // Notifications — announcement bar / slide-in card / modal fallback
    // Session-dismissible, ESC-closable, non-blocking by default.
    // -----------------------------------------------------------------
    var notifs = document.querySelectorAll('[data-notif]');
    if (notifs.length) {
        notifs.forEach(function (notif) {
            var key = notif.getAttribute('data-notif');
            var delay = parseInt(notif.getAttribute('data-delay'), 10) || 15000;
            var dismissedKey = 'mos-notif-dismissed-' + key;

            var dismissed = false;
            try { dismissed = sessionStorage.getItem(dismissedKey) === '1'; } catch (e) {}
            if (dismissed) return;

            var openTimer = setTimeout(function () {
                notif.hidden = false;
                requestAnimationFrame(function () { notif.classList.add('is-visible'); });
            }, delay);

            var close = function () {
                notif.classList.remove('is-visible');
                setTimeout(function () { notif.hidden = true; }, 400);
                try { sessionStorage.setItem(dismissedKey, '1'); } catch (e) {}
                clearTimeout(openTimer);
            };

            notif.querySelectorAll('[data-close]').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    close();
                });
            });

            // ESC key closes any open notif
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !notif.hidden) close();
            });
        });

        // Countdown ticker — one function handles multiple countdowns on page
        var cds = document.querySelectorAll('.mos-countdown');
        cds.forEach(function (cd) {
            var targetStr = cd.getAttribute('data-target');
            var target = targetStr ? new Date(targetStr).getTime() : 0;
            if (!target) return;
            var slots = {
                days:    cd.querySelector('[data-cd="days"]'),
                hours:   cd.querySelector('[data-cd="hours"]'),
                minutes: cd.querySelector('[data-cd="minutes"]'),
                seconds: cd.querySelector('[data-cd="seconds"]')
            };
            var pad = function (n) { return (n < 10 ? '0' : '') + n; };
            var tick = function () {
                var diff = target - Date.now();
                if (diff <= 0) {
                    cd.classList.add('is-live');
                    Object.keys(slots).forEach(function (k) { if (slots[k]) slots[k].textContent = '00'; });
                    return;
                }
                var s  = Math.floor(diff / 1000);
                var d  = Math.floor(s / 86400);
                var h  = Math.floor((s % 86400) / 3600);
                var mn = Math.floor((s % 3600) / 60);
                var sc = s % 60;
                if (slots.days)    slots.days.textContent    = pad(d);
                if (slots.hours)   slots.hours.textContent   = pad(h);
                if (slots.minutes) slots.minutes.textContent = pad(mn);
                if (slots.seconds) slots.seconds.textContent = pad(sc);
            };
            tick();
            setInterval(tick, 1000);
        });
    }
})();
