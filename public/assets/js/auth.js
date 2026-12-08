/* Hustle Friends - shared behaviour for the auth pages */
(function () {
    'use strict';

    // ---- Theme toggle (remembered per browser) ----
    window.toggleDarkMode = function () {
        var dark = !document.documentElement.classList.contains('dark');
        document.documentElement.classList.toggle('dark', dark);
        try { localStorage.setItem('color-theme', dark ? 'dark' : 'light'); } catch (e) { /* storage blocked */ }
    };

    // ---- Show / hide password: any button with data-toggle-password="inputId" ----
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle-password'));
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            var icon = btn.querySelector('i');
            if (icon) {
                icon.classList.toggle('bx-hide', !show);
                icon.classList.toggle('bx-show', show);
            }
        });
    });

    // ---- OTP boxes: digits only, auto-advance, backspace, paste a full code ----
    var otpBox = document.getElementById('otp-container');
    if (otpBox) {
        var boxes = Array.prototype.slice.call(otpBox.querySelectorAll('input'));

        boxes.forEach(function (box, i) {
            box.addEventListener('focus', function () { box.select(); });

            box.addEventListener('input', function () {
                box.value = box.value.replace(/\D/g, '').slice(-1);
                box.classList.toggle('is-filled', box.value !== '');
                if (box.value && i < boxes.length - 1) boxes[i + 1].focus();
            });

            box.addEventListener('keydown', function (e) {
                if (e.key === 'Backspace' && !box.value && i > 0) {
                    boxes[i - 1].focus();
                    boxes[i - 1].value = '';
                    boxes[i - 1].classList.remove('is-filled');
                }
            });

            box.addEventListener('paste', function (e) {
                e.preventDefault();
                var clip = (e.clipboardData || window.clipboardData).getData('text') || '';
                var digits = clip.replace(/\D/g, '').slice(0, boxes.length);
                digits.split('').forEach(function (d, k) {
                    boxes[k].value = d;
                    boxes[k].classList.add('is-filled');
                });
                boxes[Math.min(digits.length, boxes.length - 1)].focus();
            });
        });
    }

    // ---- Resend countdown ----
    var timerBox = document.getElementById('timer-container');
    var timerEl = document.getElementById('timer');
    var resendLink = document.getElementById('resend-btn');
    if (timerBox && timerEl) {
        var left = parseInt(timerEl.textContent, 10) || 60;
        var countdown = setInterval(function () {
            left--;
            timerEl.textContent = left;
            if (left <= 0) {
                clearInterval(countdown);
                timerBox.classList.add('hidden');
                if (resendLink) resendLink.classList.remove('hidden');
            }
        }, 1000);
    }
})();
