/**
 * Radi WhatsApp – floating chat box
 * Settings come from `rdwhatsapppro` (Media::addJsDef). No jQuery needed.
 *
 * @author    Raditoweb.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License (AFL 3.0)
 */
(function () {
    'use strict';

    var COOKIE = 'rdwp_seen';
    var GREET_KEY = 'rdwp_greeted';

    function seen() {
        return document.cookie.split('; ').indexOf(COOKIE + '=1') !== -1;
    }

    function markSeen(days) {
        document.cookie = COOKIE + '=1; max-age=' + (days * 86400) + '; path=/; SameSite=Lax';
    }

    function chatLink(phone, text, mobile) {
        var msg = text ? encodeURIComponent(text) : '';
        if (mobile) {
            return 'https://wa.me/' + phone + (msg ? '?text=' + msg : '');
        }
        return 'https://web.whatsapp.com/send?phone=' + phone + (msg ? '&text=' + msg : '');
    }

    function init() {
        var root = document.getElementById('rdwp');
        if (!root) {
            return;
        }
        // Out of the theme footer: a transformed or .row ancestor breaks position:fixed.
        if (root.parentNode !== document.body) {
            document.body.appendChild(root);
        }
        var cfg = window.rdwhatsapppro || {};
        var panel = document.getElementById('rdwp-panel');
        var fab = root.querySelector('.rdwp-fab');
        var input = document.getElementById('rdwp-msg');
        var agents = root.querySelectorAll('.rdwp-agent');
        var timer = null;
        var greet = document.getElementById('rdwp-greet');
        var greetTimer = null;

        // Greeting bubble: once per browser session, never after the box was opened.
        function greetDone() {
            try {
                return window.sessionStorage.getItem(GREET_KEY) === '1';
            } catch (e) {
                return false;
            }
        }

        function hideGreet() {
            if (greetTimer) {
                clearTimeout(greetTimer);
                greetTimer = null;
            }
            if (greet) {
                greet.hidden = true;
            }
            try {
                window.sessionStorage.setItem(GREET_KEY, '1');
            } catch (e) {
                // private mode: the bubble may show again on the next page
            }
        }

        function setOpen(open) {
            panel.hidden = !open;
            root.classList.toggle('is-open', open);
            fab.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                hideGreet();
            }
            if (open && cfg.onceOnly) {
                markSeen(cfg.cookieDays || 1);
            }
        }

        if (greet) {
            greet.querySelector('.rdwp-greet-close').addEventListener('click', hideGreet);
            if (parseInt(cfg.greet, 10) === 1 && !greetDone()) {
                greetTimer = setTimeout(function () {
                    greetTimer = null;
                    if (panel.hidden) {
                        greet.hidden = false;
                    }
                }, parseInt(cfg.greetDelay, 10) || 0);
            }
        }

        Array.prototype.forEach.call(root.querySelectorAll('[data-rdwp-toggle]'), function (btn) {
            btn.addEventListener('click', function () {
                if (timer) {
                    clearTimeout(timer);
                    timer = null;
                }
                setOpen(panel.hidden);
            });
        });

        Array.prototype.forEach.call(agents, function (agent) {
            agent.addEventListener('click', function () {
                Array.prototype.forEach.call(agents, function (a) {
                    a.classList.remove('is-active');
                    a.setAttribute('aria-pressed', 'false');
                });
                agent.classList.add('is-active');
                agent.setAttribute('aria-pressed', 'true');
                input.focus();
            });
        });

        document.getElementById('rdwp-form').addEventListener('submit', function (e) {
            e.preventDefault();
            var active = root.querySelector('.rdwp-agent.is-active') || agents[0];
            if (!active) {
                return;
            }
            window.open(chatLink(active.getAttribute('data-phone'), input.value.trim(), !!cfg.mobile), '_blank', 'noopener');
        });

        document.addEventListener('keydown', function (e) {
            if ((e.key === 'Escape' || e.key === 'Esc') && !panel.hidden) {
                setOpen(false);
                fab.focus();
            }
        });

        if (parseInt(cfg.autoOpen, 10) === 1 && !(cfg.onceOnly && seen())) {
            timer = setTimeout(function () {
                timer = null;
                setOpen(true);
            }, parseInt(cfg.delay, 10) || 0);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
