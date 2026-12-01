/*
 * exp_app_store: the App Store's behaviour, plain JavaScript without a library. Each feature does nothing on a
 * page without its markup.
 *
 *   [data-appstore-scroll]    the previous and next buttons of a shelf scroll its row by one screen
 *   [data-appstore-confirm]   a form that asks before it is sent (install, update, rollback)
 *   [data-ezx-busy]           a button that says it is working once its form is sent
 *   [data-appstore-progress]  a run's page follows the run: progress, the nodes, the log, until it ends
 *   .sidebar-control.left     the admin's left column tab opens and closes the store's navigation
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    function ready(fn) {
        if (document.readyState !== 'loading') {
            fn();
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    }

    ready(function () {
        document.querySelectorAll('[data-appstore-scroll]').forEach(function (button) {
            var row = document.getElementById(button.getAttribute('aria-controls'));
            if (!row) {
                return;
            }
            var step = parseInt(button.getAttribute('data-appstore-scroll'), 10) || 1;
            var update = function () {
                var max = row.scrollWidth - row.clientWidth - 2;
                button.disabled = step < 0 ? row.scrollLeft <= 2 : row.scrollLeft >= max;
            };
            button.addEventListener('click', function () {
                row.scrollBy({ left: step * Math.max(200, row.clientWidth * 0.9), behavior: 'smooth' });
            });
            row.addEventListener('scroll', update, { passive: true });
            window.addEventListener('resize', update);
            update();
        });

        document.querySelectorAll('form[data-appstore-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm(form.getAttribute('data-appstore-confirm'))) {
                    event.preventDefault();
                    return;
                }
                var busy = form.querySelector('[data-ezx-busy]');
                if (busy) {
                    busy.textContent = busy.getAttribute('data-ezx-busy');
                    window.setTimeout(function () { busy.disabled = true; }, 0);
                }
            });
        });

        followLeftColumnTab();

        var progress = document.querySelector('[data-appstore-progress].is-running');
        if (progress) {
            follow(progress);
        }
    });

    /*
     * The store's own navigation (#appstore-nav) is the page's left column: the admin's left column tab
     * (.sidebar-control.left, admin4's ezadmin_menubar.js) opens and closes it, and the frame remembers the choice
     * (the preference admin_left_sidebar). The frame marks the tab with "rotate" while its column shows; the store
     * follows that mark, and names its navigation as what the tab controls.
     */
    function followLeftColumnTab() {
        var store = document.querySelector('.a4-appstore');
        var nav = document.getElementById('appstore-nav');
        var tab = document.querySelector('.sidebar-control.left');
        if (!store || !nav || !tab) {
            return;
        }
        var sync = function (open) {
            store.classList.toggle('is-nav-open', open);
            store.classList.toggle('is-nav-collapsed', !open);
            tab.setAttribute('aria-controls', 'appstore-nav');
            tab.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        // the saved choice first (the frame writes it on <html>), then the tab's mark as it changes
        sync(document.documentElement.getAttribute('data-a4-pref-admin-left-sidebar') !== '0');
        if (window.MutationObserver) {
            new MutationObserver(function () {
                sync(tab.classList.contains('rotate'));
            }).observe(tab, { attributes: true, attributeFilter: ['class'] });
        }
    }

    function follow(box) {
        var url = box.getAttribute('data-appstore-progress');
        var next = parseInt(box.getAttribute('data-appstore-next'), 10) || 0;
        var log = document.getElementById('appstore-log');
        var text = box.querySelector('.a4-appstore-progress-text');
        var meter = box.querySelector('progress');
        var tick = function () {
            fetch(url + '/(from)/' + next, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.json();
                })
                .then(function (run) {
                    if (run.log && log) {
                        var atEnd = log.scrollTop + log.clientHeight >= log.scrollHeight - 8;
                        log.appendChild(document.createTextNode(run.log));
                        if (atEnd) {
                            log.scrollTop = log.scrollHeight;
                        }
                    }
                    next = run.next;
                    if (run.progress) {
                        text.textContent = run.progress.message + ' (' + run.progress.done + '/' + run.progress.total + ')';
                        meter.max = Math.max(1, run.progress.total);
                        meter.value = run.progress.done;
                    }
                    if (run.status === 'queued' || run.status === 'running') {
                        window.setTimeout(tick, 2000);
                    } else {
                        // the run ended: the page again, with the nodes' results and the rollback button
                        window.location.reload();
                    }
                })
                .catch(function () {
                    window.setTimeout(tick, 5000);
                });
        };
        window.setTimeout(tick, 1500);
    }
})();
