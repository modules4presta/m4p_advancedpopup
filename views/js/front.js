/**
 * m4p_advancedpopup
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

(function () {
    'use strict';

    var SEEN_PREFIX = 'm4p_popup_seen_';
    // Set once the visitor has the campaign's file: the campaign never comes back for them.
    var DONE_PREFIX = 'm4p_popup_done_';
    // Set for the browser session once any campaign has been shown, so other popups can step aside.
    var SESSION_KEY = 'm4p_popup_session';
    var DAY = 86400;
    var BUSY_RETRY = 1500;
    var FOCUSABLE = ['a[href]', 'button:not([disabled])', 'input:not([disabled]):not([type="hidden"])', 'select', 'textarea', '[tabindex]']
        .map(function (selector) {
            return selector + ':not([tabindex="-1"])';
        }).join(', ');

    function read(storage, key) {
        try {
            return window[storage].getItem(key);
        } catch (e) {
            return null;
        }
    }

    function write(storage, key, value) {
        try {
            window[storage].setItem(key, value);
        } catch (e) {}
    }

    function now() {
        return Math.floor(Date.now() / 1000);
    }

    function attr(template, name) {
        return parseInt(template.getAttribute(name), 10) || 0;
    }

    // Start and end are checked here too: a full-page cache can serve the HTML long after it was rendered.
    function isDue(template) {
        var id = template.getAttribute('data-popup-id');
        var start = attr(template, 'data-start');
        var end = attr(template, 'data-end');
        var days = attr(template, 'data-repeat');

        if ((start && now() < start) || (end && now() > end) || read('localStorage', DONE_PREFIX + id) === '1') {
            return false;
        }
        if (!days) {
            return read('sessionStorage', SEEN_PREFIX + id) !== '1';
        }

        return now() - (parseInt(read('localStorage', SEEN_PREFIX + id), 10) || 0) >= days * DAY;
    }

    // showModal() makes the page inert and takes focus, so it waits while another dialog is open or the visitor is typing.
    function isBusy() {
        var active = document.activeElement;

        return !!document.querySelector('dialog[open]')
            || (!!active && /^(?:INPUT|TEXTAREA|SELECT)$/.test(active.tagName));
    }

    function lockScroll(lock) {
        var root = document.documentElement;
        if (lock) {
            // The scrollbar disappears with overflow: hidden; the padding keeps the page from shifting.
            root.style.setProperty('--m4p-popup-scrollbar', (window.innerWidth - root.clientWidth) + 'px');
        }
        root.classList.toggle('m4p-popup-open', lock);
    }

    function trapFocus(dialog, e) {
        if (e.key !== 'Tab') {
            return;
        }
        var items = Array.prototype.filter.call(dialog.querySelectorAll(FOCUSABLE), function (el) {
            return el.offsetParent !== null || el === document.activeElement;
        });
        if (!items.length) {
            return;
        }
        var first = items[0];
        var last = items[items.length - 1];
        if (e.shiftKey && (document.activeElement === first || document.activeElement === dialog)) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        }
    }

    // state: 'sending' (plain text), 'success' or 'danger' (a message block with its icon).
    function setStatus(form, message, state) {
        var status = form.querySelector('[data-m4p-popup-status]');
        var isMessage = state === 'success' || state === 'danger';
        status.querySelector('[data-m4p-popup-status-text]').textContent = message || '';
        status.hidden = !message;
        status.setAttribute('role', state === 'danger' ? 'alert' : 'status');
        status.classList.toggle('m4p-msg', isMessage);
        status.classList.toggle('m4p-msg--success', state === 'success');
        status.classList.toggle('m4p-msg--danger', state === 'danger');
        status.classList.toggle('is-error', state === 'danger');
    }

    function submit(form, id, e) {
        e.preventDefault();
        if (form.classList.contains('is-sending')) {
            return;
        }
        var button = form.querySelector('[type="submit"]');
        var body = new FormData(form);
        body.append(button.name, button.value);

        form.querySelectorAll('[aria-invalid]').forEach(function (field) {
            field.removeAttribute('aria-invalid');
        });
        form.classList.add('is-sending');
        button.disabled = true;
        setStatus(form, form.getAttribute('data-sending'), 'sending');

        fetch(form.action, {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        }).then(function (response) {
            return response.json();
        }).then(function (result) {
            setStatus(form, result.message, result.ok ? 'success' : 'danger');
            if (result.ok) {
                write('localStorage', DONE_PREFIX + id, '1');
                form.classList.add('is-done');

                return;
            }
            var field = result.field ? form.querySelector('[name="' + result.field + '"]') : null;
            if (field) {
                field.setAttribute('aria-invalid', 'true');
                field.focus();
            }
        }).catch(function () {
            setStatus(form, form.getAttribute('data-failed'), 'danger');
        }).then(function () {
            form.classList.remove('is-sending');
            button.disabled = form.classList.contains('is-done');
        });
    }

    function open(template) {
        if (isBusy()) {
            window.setTimeout(function () {
                open(template);
            }, BUSY_RETRY);

            return;
        }

        var id = template.getAttribute('data-popup-id');
        var dialog = template.content.firstElementChild.cloneNode(true);
        var returnFocus = document.activeElement;

        write('sessionStorage', SEEN_PREFIX + id, '1');
        write('localStorage', SEEN_PREFIX + id, String(now()));
        write('sessionStorage', SESSION_KEY, '1');

        dialog.addEventListener('click', function (e) {
            if (e.target === dialog || e.target.closest('[data-m4p-popup-close]')) {
                dialog.close();
            }
        });
        dialog.addEventListener('keydown', function (e) {
            trapFocus(dialog, e);
        });
        dialog.addEventListener('close', function () {
            lockScroll(false);
            dialog.remove();
            if (returnFocus && typeof returnFocus.focus === 'function' && document.contains(returnFocus)) {
                returnFocus.focus({ preventScroll: true });
            }
        });
        var form = dialog.querySelector('[data-m4p-popup-form]');
        if (form) {
            form.addEventListener('submit', function (e) {
                submit(form, id, e);
            });
        }

        document.body.appendChild(dialog);
        lockScroll(true);
        dialog.showModal();
        // Otherwise the close button takes focus and shows its ring before anyone uses a keyboard.
        dialog.focus();
    }

    function onFirstInteraction(callback) {
        var events = ['mousemove', 'touchstart', 'keydown', 'wheel', 'scroll'];
        var done = false;
        var run = function () {
            if (done) {
                return;
            }
            done = true;
            events.forEach(function (name) {
                window.removeEventListener(name, run);
            });
            callback();
        };

        if (window.m4pInteracted) {
            run();
        } else {
            events.forEach(function (name) {
                window.addEventListener(name, run, { passive: true });
            });
        }
    }

    // The countdown starts on the first interaction, so the popup never opens during a Lighthouse run.
    function armDelay(template) {
        onFirstInteraction(function () {
            window.setTimeout(function () {
                open(template);
            }, attr(template, 'data-delay') * 1000);
        });
    }

    // Leaving the page: the pointer goes out through the top of the window (towards the tabs and the
    // address bar) or, on touch screens, the visitor scrolls back up a screen after reading half the page.
    function armExit(template) {
        var ready = false;
        var opened = false;
        var deepest = 0;
        var trigger = function () {
            if (!ready || opened) {
                return;
            }
            opened = true;
            document.removeEventListener('mouseout', onLeave);
            window.removeEventListener('scroll', onScroll);
            open(template);
        };
        var onLeave = function (e) {
            if (!e.relatedTarget && e.clientY <= 0) {
                trigger();
            }
        };
        var frame = 0;
        var measure = function () {
            frame = 0;
            var y = window.scrollY;
            var half = (document.documentElement.scrollHeight - window.innerHeight) / 2;
            deepest = Math.max(deepest, y);
            if (deepest > half && y < deepest - window.innerHeight) {
                trigger();
            }
        };
        var onScroll = function () {
            if (!frame) {
                frame = window.requestAnimationFrame(measure);
            }
        };

        onFirstInteraction(function () {
            window.setTimeout(function () {
                ready = true;
            }, attr(template, 'data-delay') * 1000);
        });
        if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
            document.addEventListener('mouseout', onLeave);
        } else {
            window.addEventListener('scroll', onScroll, { passive: true });
        }
    }

    function init() {
        var templates = document.querySelectorAll('template[data-m4p-popup]');
        var target = null;
        var supported = 'function' === typeof document.createElement('dialog').showModal;

        for (var i = 0; i < templates.length && !target && supported; i++) {
            if (isDue(templates[i])) {
                target = templates[i];
            }
        }

        // Read by other popups (e.g. a newsletter popup of the theme) before they open.
        window.m4pAdvancedPopup = {
            pending: !!target,
            shownThisSession: function () {
                return read('sessionStorage', SESSION_KEY) === '1';
            }
        };

        if (!target) {
            return;
        }
        if (target.getAttribute('data-opens') === 'exit') {
            armExit(target);
        } else {
            armDelay(target);
        }
    }

    // The script may be injected after DOMContentLoaded (deferred bundles).
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
