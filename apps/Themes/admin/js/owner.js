/* Owner dashboard — progressive enhancement (non-module).
 * Toggles sidebar, more-sheet, nav groups; confirm dialog + toast.
 * Core navigation is server-side links; this only enhances chrome. */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var doc = document;

        // Nav group collapse
        Array.prototype.forEach.call(doc.querySelectorAll('[data-toggle]'), function (btn) {
            btn.addEventListener('click', function () {
                var sec = btn.closest('.owner-nav__sec');
                if (!sec) {return;}
                var collapsed = sec.classList.toggle('is-collapsed');
                btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            });
        });

        // More sheet
        var moreToggle = doc.getElementById('ownerMoreToggle');
        var moreClose  = doc.getElementById('ownerMoreClose');
        var moreSheet  = doc.getElementById('ownerMoreSheet');

        function closeSheet () {
            if (!moreSheet) {return;}
            moreSheet.hidden = true;
            moreSheet.style.display = 'none';
        }
        function openSheet () {
            if (!moreSheet) {return;}
            moreSheet.hidden = false;
            moreSheet.style.display = 'block';
        }
        if (moreToggle) {
            moreToggle.addEventListener('click', function (e) {
                e.preventDefault();
                moreSheet.hidden ? openSheet() : closeSheet();
            });
        }
        if (moreClose) {moreClose.addEventListener('click', closeSheet);}
        if (moreSheet) {
            moreSheet.addEventListener('click', function (e) {
                if (e.target === moreSheet) {closeSheet();}
            });
        }

        // Confirm dialog
        window.ownerConfirm = function (message, onConfirm) {
            var dialog   = doc.getElementById('ownerConfirmDialog');
            var msgEl    = doc.getElementById('ownerConfirmMessage');
            var actionEl = doc.getElementById('ownerConfirmAction');
            if (!dialog) {onConfirm(); return;}
            msgEl.textContent = message;
            actionEl.onclick  = function () {onConfirm();};
            dialog.showModal();
        };

        // Toast
        window.ownerToast = function (message, type) {
            var toast = doc.getElementById('ownerToast');
            if (!toast) {return;}
            toast.textContent = message;
            toast.hidden = false;
            toast.className = 'owner-toast' + (type ? ' owner-toast--' + type : '');
            clearTimeout(toast._t);
            toast._t = setTimeout (function () {toast.hidden = true;}, 3000);
        };

        // Logout
        var logout = doc.querySelector('[data-owner-logout]');
        if (logout) {
            logout.addEventListener('click', function () {
                window.location.href = '/auth/logout';
            });
        }
    });
})();
