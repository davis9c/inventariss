(function () {
    'use strict';

    // BS6 migration shim: convert leftover BS5 modal markup to <dialog class="dialog">.
    // shortcut: DOM-rewrite shim, remove when all views are migrated to BS6 dialog markup.
    function migrateModals(root) {
        (root || document).querySelectorAll('.modal').forEach(function (modal) {
            if (modal.tagName === 'DIALOG') return;
            var dialog = document.createElement('dialog');
            Array.from(modal.attributes).forEach(function (a) { dialog.setAttribute(a.name, a.value); });
            var cls = (dialog.getAttribute('class') || '').replace(/\bmodal\b/g, 'dialog').replace(/\bfade\b/g, '').replace(/\s+/g, ' ').trim();
            var inner = modal.querySelector('.modal-dialog');
            if (inner) {
                if (inner.classList.contains('modal-sm')) cls += ' dialog-sm';
                if (inner.classList.contains('modal-lg')) cls += ' dialog-lg';
                if (inner.classList.contains('modal-xl')) cls += ' dialog-xl';
                if (inner.classList.contains('modal-fullscreen')) cls += ' dialog-fullscreen';
                if (inner.classList.contains('modal-dialog-scrollable')) cls += ' dialog-scrollable';
            }
            dialog.setAttribute('class', cls);
            dialog.removeAttribute('tabindex');
            dialog.removeAttribute('role');
            var content = modal.querySelector('.modal-content');
            var source = content || inner || modal;
            while (source.firstChild) dialog.appendChild(source.firstChild);
            dialog.querySelectorAll('.modal-header').forEach(function (el) { el.classList.replace('modal-header', 'dialog-header'); });
            dialog.querySelectorAll('.modal-body').forEach(function (el) { el.classList.replace('modal-body', 'dialog-body'); });
            dialog.querySelectorAll('.modal-footer').forEach(function (el) { el.classList.replace('modal-footer', 'dialog-footer'); });
            dialog.querySelectorAll('.modal-title').forEach(function (el) { el.classList.replace('modal-title', 'dialog-title'); });
            var title = dialog.querySelector('.dialog-title');
            if (title && !title.id && dialog.id) { title.id = dialog.id + 'Label'; }
            if (title && title.id && !dialog.getAttribute('aria-labelledby')) dialog.setAttribute('aria-labelledby', title.id);
            modal.parentNode.replaceChild(dialog, modal);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { migrateModals(document); });
    } else {
        migrateModals(document);
    }

    var baseUrl = window.inventarisBaseUrl || '';

    function escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function toast(message, type) {
        type = type || 'success';
        var container = document.getElementById('toast-container');
        if (!container) {
            console.error('Inventaris.toast: #toast-container was not found.');
            return;
        }
        var colors = {
            success: 'theme-success bg-success fg-white',
            danger: 'theme-danger bg-danger fg-white',
            warning: 'theme-warning bg-warning fg-white',
            info: 'theme-info bg-info fg-white'
        };
        var el = document.createElement('div');
        el.className = 'toast show align-items-center border-0 ' + (colors[type] || colors.success);
        el.setAttribute('role', type === 'danger' ? 'alert' : 'status');
        el.setAttribute('aria-live', type === 'danger' ? 'assertive' : 'polite');
        el.setAttribute('aria-atomic', 'true');
        el.innerHTML = '<div class="d-flex"><div class="toast-body"></div>' +
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button></div>';
        el.querySelector('.toast-body').textContent = message;
        container.appendChild(el);
        window.setTimeout(function () {
            if (!el.isConnected) return;
            el.classList.remove('show');
            window.setTimeout(function () { el.remove(); }, 200);
        }, 3500);
    }

    var dialogAdapters = new WeakMap();

    function getDialog(id) {
        var el = document.getElementById(id);
        if (!el || typeof el.showModal !== 'function' || typeof el.close !== 'function') {
            console.error('Inventaris.dialog: expected a native dialog element with id "' + id + '".');
            return null;
        }

        var adapter = dialogAdapters.get(el);
        if (adapter) return adapter;

        adapter = {
            show: function () {
                if (el.open) return;
                el.showModal();
                el.dispatchEvent(new Event('shown.bs.dialog', { bubbles: true }));
            },
            hide: function () {
                if (el.open) el.close();
            }
        };

        el.addEventListener('close', function () {
            el.dispatchEvent(new Event('hidden.bs.dialog', { bubbles: true }));
        });
        el.addEventListener('cancel', function (event) {
            if (el.getAttribute('data-bs-backdrop') === 'static' || el.getAttribute('data-bs-keyboard') === 'false') {
                event.preventDefault();
            }
        });
        el.addEventListener('click', function (event) {
            if (event.target === el && el.getAttribute('data-bs-backdrop') !== 'static') {
                adapter.hide();
            }
        });

        dialogAdapters.set(el, adapter);
        return adapter;
    }

    function openModal(id) {
        var m = getDialog(id);
        if (m) m.show();
        return m;
    }

    function hideModal(id) {
        var m = getDialog(id);
        if (m) m.hide();
    }

    function confirm(opts) {
        var modalEl = document.getElementById('confirmModal');
        if (!modalEl) { opts.onConfirm && opts.onConfirm(); return; }
        document.getElementById('confirmModalTitle').textContent = opts.title || 'Konfirmasi';
        document.getElementById('confirmModalMessage').textContent = opts.message || 'Yakin ingin melanjutkan?';
        var okBtn = document.getElementById('confirmModalOk');
        okBtn.textContent = opts.okText || 'Ya, Lanjutkan';
        var m = getDialog('confirmModal');
        var confirmed = false;
        okBtn.onclick = function () {
            confirmed = true;
            if (m) m.hide();
        };
        modalEl.addEventListener('close', function handler() {
            modalEl.removeEventListener('close', handler);
            okBtn.onclick = null;
            if (confirmed && opts.onConfirm) opts.onConfirm();
        }, { once: true });
        if (m) m.show();
    }

    function clearErrors(form) {
        form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
        form.querySelectorAll('.invalid-feedback').forEach(function (el) { el.remove(); });
    }

    function showErrors(form, errors) {
        Object.keys(errors).forEach(function (name) {
            var msg = Array.isArray(errors[name]) ? errors[name][0] : errors[name];
            var el = form.querySelector('[name="' + name + '"]');
            if (!el) return;
            var input = el.matches('.form-control, .form-control, .form-check-input')
                ? el : el.querySelector('.form-control, .form-control');
            if (!input) return;
            input.classList.add('is-invalid');
            var parent = input.parentElement;
            if (!parent) return;
            var fb = parent.querySelector(':scope > .invalid-feedback');
            if (!fb) {
                fb = document.createElement('div');
                fb.className = 'invalid-feedback';
                parent.appendChild(fb);
            }
            fb.textContent = msg;
        });
    }

    function submitAjax(form, opts) {
        opts = opts || {};
        var doSubmit = function () {
            var submitBtn = form.querySelector('[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            clearErrors(form);
            var fd = new FormData(form);
            fetch(opts.url || form.action, {
                method: opts.method || (form.method || 'POST').toUpperCase(),
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
                .then(function (res) {
                    return res.json().catch(function () { return null; }).then(function (json) {
                        if (!res.ok) throw { status: res.status, json: json };
                        return json;
                    });
                })
                .then(function (json) {
                    if (submitBtn) submitBtn.disabled = false;
                    if (json && json.success) {
                        if (json.message) toast(json.message, 'success');
                        if (opts.onSuccess) opts.onSuccess(json);
                    } else {
                        toast((json && json.message) || 'Terjadi kesalahan.', 'danger');
                    }
                })
                .catch(function (err) {
                    if (submitBtn) submitBtn.disabled = false;
                    if (err && err.json) {
                        if (err.json.errors) showErrors(form, err.json.errors);
                        toast(err.json.message || 'Data tidak valid.', 'danger');
                    } else {
                        toast('Koneksi gagal. Silakan coba lagi.', 'danger');
                    }
                });
        };
        if (opts.confirm) {
            confirm({
                title: opts.confirm.title || 'Konfirmasi',
                message: opts.confirm.message,
                okText: opts.confirm.okText,
                onConfirm: doSubmit
            });
        } else {
            doSubmit();
        }
    }

    function fetchJson(url, params, method) {
        method = method || 'GET';
        if (method === 'GET' && params) {
            url += (url.indexOf('?') === -1 ? '?' : '&') + new URLSearchParams(params);
        }
        var init = { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' };
        if (method === 'POST') {
            init.method = 'POST';
            init.body = params instanceof FormData ? params : new URLSearchParams(params || {});
        }
        return fetch(url, init).then(function (res) { return res.json(); });
    }

    var language = {
        processing: 'Memuat...',
        search: 'Cari:',
        lengthMenu: 'Tampil _MENU_ baris',
        info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
        infoEmpty: 'Menampilkan 0 sampai 0 dari 0 data',
        infoFiltered: '(difilter dari _MAX_ total data)',
        infoPostFix: '',
        zeroRecords: 'Tidak ditemukan data yang cocok',
        emptyTable: 'Tidak ada data',
        paginate: { first: 'Awal', last: 'Akhir', next: 'Berikut', previous: 'Sebelum' }
    };

    function datatable(el, opts) {
        opts = opts || {};
        var ajaxOpts = opts.ajax || null;
        if (!ajaxOpts && opts.url) {
            ajaxOpts = {
                url: opts.url,
                data: opts.data || null
            };
            opts.ajax = ajaxOpts;
            delete opts.url;
            delete opts.data;
        } else {
            delete opts.url;
        }

        // Wrap column render callbacks so a single bad cell can never throw
        // mid-draw and leave DataTables' internal "processing" state stuck
        // (this previously caused the "loading terus" / infinite spinner bug).
        if (Array.isArray(opts.columns)) {
            opts.columns = opts.columns.map(function (col) {
                if (typeof col.render === 'function') {
                    var originalRender = col.render;
                    col.render = function (data, type, row, meta) {
                        try {
                            return originalRender(data, type, row, meta);
                        } catch (err) {
                            console.error('Inventaris.datatable: render error, showing raw value instead.', err);
                            return data === null || data === undefined ? '' : escapeHtml(data);
                        }
                    };
                }
                return col;
            });
        }

        var cfg = {
            processing: true,
            serverSide: true,
            pageLength: 25,
            language: language,
            ajax: ajaxOpts ? {
                url: ajaxOpts.url,
                data: ajaxOpts.data || undefined,
                error: function (xhr, status, tableSettings) {
                    var msg = 'Gagal memuat data.';
                    if (xhr && xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                    toast(msg, 'danger');
                    // Force-clear a stuck processing state on ajax failure.
                    if (tableSettings) {
                        tableSettings.bDrawing = false;
                        tableSettings.oInstance.trigger('processing.dt', [tableSettings, false]);
                    }
                }
            } : undefined,
            drawCallback: function (settings) {
                // Safety net: whatever happens during draw, never leave the
                // processing overlay stuck once a draw cycle has finished.
                try {
                    settings.bDrawing = false;
                    var wrapper = settings.nTableWrapper;
                    if (wrapper) {
                        var processingEl = wrapper.querySelector('.dt-processing');
                        if (processingEl) processingEl.style.display = 'none';
                    }
                } catch (err) {
                    console.error('Inventaris.datatable: drawCallback safety net error.', err);
                }
            }
        };
        Object.keys(opts).forEach(function (k) { if (k !== 'ajax') cfg[k] = opts[k]; });
        var table = new DataTable(el, cfg);

        // Ultimate safety net: independently watch the processing indicator
        // and force it to hide if it's been stuck visible too long, no matter
        // what internal DataTables state caused it to get stuck.
        var wrapperEl = table.table().container();
        var stuckSince = null;
        setInterval(function () {
            var processingEl = wrapperEl ? wrapperEl.querySelector('.dt-processing') : null;
            if (!processingEl) { stuckSince = null; return; }
            var visible = getComputedStyle(processingEl).display !== 'none';
            if (!visible) { stuckSince = null; return; }
            if (stuckSince === null) {
                stuckSince = Date.now();
                return;
            }
            if (Date.now() - stuckSince > 4000) {
                processingEl.style.display = 'none';
                var s = table.settings()[0];
                if (s) s.bDrawing = false;
                stuckSince = null;
            }
        }, 1000);

        return table;
    }

    function bindFilter(containerId, table) {
        var container = document.getElementById(containerId);
        if (!container) return;
        container.addEventListener('submit', function (e) {
            e.preventDefault();
            table.ajax.reload();
        });
        container.addEventListener('reset', function () {
            setTimeout(function () { table.ajax.reload(); }, 0);
        });
    }

    function filterParams(containerId) {
        var container = document.getElementById(containerId);
        var params = {};
        if (!container) return params;
        container.querySelectorAll('[data-filter]').forEach(function (el) {
            if (el.type === 'checkbox') { params[el.name] = el.checked; }
            else if (el.tagName === 'SELECT' && el.multiple) {
                params[el.name] = Array.from(el.selectedOptions).map(function (o) { return o.value; });
            }
            else if (el.value !== '') { params[el.name] = el.value; }
        });
        return params;
    }

    /**
     * Perkecil satu gambar di browser sebelum diunggah.
     *
     * Dilakukan di klien supaya tidak perlu GD di server: GALAT di dev
     * (php -S tidak punya GD) tapi ADA di Docker, sehingga thumbnail server
     * akan berperilaku berbeda antar environment. Di sini hasilnya sama
     * di mana pun.
     *
     * Hasilnya selalu JPEG. PNG yang punya channel transparan akan kehilangan
     * transparansinya, jadi kanvasnya lebih dulu diisi putih -- kalau tidak,
     * area transparan jadi hitam setelah dikonversi.
     *
     * @param {File}   file      berkas asli dari <input type="file">
     * @param {object} opts      { maxDimension, quality, maxBytes }
     * @returns {Promise<{file: File, width: number, height: number, skipped: boolean}>}
     */
    function resizeImage(file, opts) {
        opts = opts || {};

        var maxDim = opts.maxDimension || 1280;
        var quality = typeof opts.quality === 'number' ? opts.quality : 0.82;
        var maxBytes = opts.maxBytes || 2097152;

        return new Promise(function (resolve, reject) {
            // Berkas yang sudah kecil dan tidak perlu dikecilkan diteruskan
            // apa adanya: re-encode JPEG di sini lossy sekali lagi tanpa
            // alasan yang baik.
            if (file.size <= maxBytes && file.type === 'image/jpeg') {
                var probe = new Image();

                probe.onload = function () {
                    if (probe.width <= maxDim && probe.height <= maxDim) {
                        resolve({ file: file, width: probe.width, height: probe.height, skipped: true });
                    } else {
                        draw(probe, probe.width, probe.height, resolve, reject);
                    }
                };
                probe.onerror = function () { reject(new Error('Gambar tidak bisa dibaca.')); };
                probe.src = URL.createObjectURL(file);
                return;
            }

            var img = new Image();

            img.onload = function () {
                draw(img, img.width, img.height, resolve, reject);
            };
            img.onerror = function () { reject(new Error('Gambar tidak bisa dibaca.')); };
            img.src = URL.createObjectURL(file);
        });

        function draw(img, w, h, resolve, reject) {
            var scale = Math.min(1, maxDim / Math.max(w || 1, h || 1));
            var width = Math.max(1, Math.round(w * scale));
            var height = Math.max(1, Math.round(h * scale));

            var canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;

            var ctx = canvas.getContext('2d');

            // Latar putih dulu, supaya transparan tidak jadi hitam.
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, width, height);
            ctx.drawImage(img, 0, 0, width, height);

            if (typeof canvas.toBlob !== 'function') {
                reject(new Error('Browser tidak mendukung canvas.'));
                return;
            }

            canvas.toBlob(function (blob) {
                if (!blob) {
                    reject(new Error('Gagal memproses gambar.'));
                    return;
                }

                if (blob.size > maxBytes) {
                    reject(new Error(
                        'Ukuran gambar masih ' + Math.round(blob.size / 1024)
                        + ' KB setelah dikecilkan. Silakan pilih gambar yang lebih kecil.'
                    ));
                    return;
                }

                // Namanya tetap .jpg karena hasilnya memang JPEG; nama asli
                // sudah tidak relevan karena server selalu memberi nama acak.
                var base = file.name.replace(/\.[^.]+$/, '') || 'gambar';
                var out = new File([blob], base + '.jpg', {
                    type: 'image/jpeg',
                    lastModified: file.lastModified || Date.now()
                });

                resolve({ file: out, width: width, height: height, skipped: false });
            }, 'image/jpeg', quality);
        }
    }

    /**
     * Batasi jumlah berkas pada <input type="file">.
     *
     * Dipanggil saat ada yang munculkan maksimum 5 gambar atau dokumen --
     * validasi di server tetap ada, ini cuma supaya pilihannya tidak sia-sia.
     */
    function limitFileCount(input, max) {
        if (!input || !max) return;

        input.addEventListener('change', function () {
            if (this.multiple && this.files && this.files.length > max) {
                this.value = '';
            }
        });
    }

    // ── Tema tampilan (terang / gelap / ikuti sistem) ─────────────
    // Script di <head> (layout/theme_init.php) sudah memasang tema sebelum
    // halaman digambar supaya tidak berkedip. Modul ini menangani pergantian
    // tema, sinkronisasi UI navbar, dan perubahan tema sistem.
    var THEME_KEY = 'inventaris-theme';
    var THEME_ICONS = { light: 'bi-sun', dark: 'bi-moon-stars', auto: 'bi-circle-half' };
    var THEME_LABELS = { light: 'Terang', dark: 'Gelap', auto: 'Sistem' };
    var themeMedia = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    var currentTheme = readTheme();

    function readTheme() {
        try {
            var saved = window.localStorage.getItem(THEME_KEY);
            if (saved === 'light' || saved === 'dark' || saved === 'auto') return saved;
        } catch (e) {
            // localStorage bisa diblokir; gunakan mode sistem.
        }
        return 'auto';
    }

    function saveTheme(mode) {
        try {
            window.localStorage.setItem(THEME_KEY, mode);
        } catch (e) {
            // Pilihan tetap berlaku di halaman ini walau gagal disimpan.
        }
    }

    function resolveTheme(mode) {
        if (mode === 'light' || mode === 'dark') return mode;
        return themeMedia && themeMedia.matches ? 'dark' : 'light';
    }

    function syncThemeControls(mode) {
        var icon = document.getElementById('themeIcon');
        if (icon) icon.className = 'bi ' + (THEME_ICONS[mode] || THEME_ICONS.auto);

        var label = document.getElementById('themeLabel');
        if (label) label.textContent = THEME_LABELS[mode] || THEME_LABELS.auto;

        document.querySelectorAll('[data-theme-option]').forEach(function (item) {
            var active = item.getAttribute('data-theme-option') === mode;
            item.classList.toggle('active', active);
            if (active) {
                item.setAttribute('aria-current', 'true');
            } else {
                item.removeAttribute('aria-current');
            }

            var check = item.querySelector('.theme-check');
            if (check) check.classList.toggle('invisible', !active);
        });
    }

    function applyTheme(mode) {
        currentTheme = mode;
        document.documentElement.setAttribute('data-bs-theme', resolveTheme(mode));
        document.documentElement.setAttribute('data-theme-mode', mode);
        syncThemeControls(mode);
    }

    function setTheme(mode) {
        if (mode !== 'light' && mode !== 'dark' && mode !== 'auto') mode = 'auto';
        saveTheme(mode);
        applyTheme(mode);
    }

    function closeThemeDropdown(option) {
        var item = option.closest ? option.closest('.nav-item') : null;
        var toggle = item ? item.querySelector('[data-bs-toggle="menu"]') : null;
        if (!toggle) return;

        if (window.bootstrap) {
            var Ctor = window.bootstrap.Menu || window.bootstrap.Dropdown;
            if (Ctor) {
                Ctor.getOrCreateInstance(toggle).hide();
                return;
            }
        }

        toggle.setAttribute('aria-expanded', 'false');
        var menu = item.querySelector(':scope > .menu');
        if (menu) menu.classList.remove('show');
    }

    function onSystemThemeChange() {
        if (currentTheme === 'auto') applyTheme('auto');
    }

    if (themeMedia) {
        if (typeof themeMedia.addEventListener === 'function') {
            themeMedia.addEventListener('change', onSystemThemeChange);
        } else if (typeof themeMedia.addListener === 'function') {
            themeMedia.addListener(onSystemThemeChange);
        }
    }

    function initializeNavbarDrawer() {
        document.querySelectorAll('[data-app-drawer-toggle]').forEach(function (toggle) {
            var drawer = document.getElementById(toggle.getAttribute('aria-controls'));
            if (!drawer || typeof drawer.showModal !== 'function') {
                console.error('Inventaris.navbar: drawer target must be a dialog.', toggle);
                return;
            }

            drawer.addEventListener('close', function () {
                toggle.setAttribute('aria-expanded', 'false');
            });
            drawer.addEventListener('click', function (event) {
                if (event.target === drawer) drawer.close();
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeNavbarDrawer, { once: true });
    } else {
        initializeNavbarDrawer();
    }

    document.addEventListener('click', function (event) {
        var alertDismiss = event.target.closest('[data-bs-dismiss="alert"]');
        if (alertDismiss) {
            var alert = alertDismiss.closest('.alert');
            if (alert) alert.remove();
            return;
        }

        var toastDismiss = event.target.closest('[data-bs-dismiss="toast"]');
        if (toastDismiss) {
            var toastElement = toastDismiss.closest('.toast');
            if (toastElement) toastElement.remove();
            return;
        }

        var dialogToggle = event.target.closest('[data-bs-toggle="dialog"]');
        if (dialogToggle && !(window.bootstrap && window.bootstrap.Dialog)) {
            event.preventDefault();
            var target = dialogToggle.getAttribute('data-bs-target');
            if (!target || target.charAt(0) !== '#') {
                console.error('Inventaris.dialog: data-bs-target must reference a dialog id.', dialogToggle);
                return;
            }
            var dialog = getDialog(target.slice(1));
            if (dialog) dialog.show();
            return;
        }

        var dialogDismiss = event.target.closest('[data-bs-dismiss="dialog"]');
        if (dialogDismiss && !(window.bootstrap && window.bootstrap.Dialog)) {
            var dialogElement = dialogDismiss.closest('dialog');
            if (!dialogElement) {
                console.error('Inventaris.dialog: dismiss button is not inside a dialog.', dialogDismiss);
                return;
            }
            var dialogInstance = getDialog(dialogElement.id);
            if (dialogInstance) dialogInstance.hide();
            return;
        }

        var toggle = event.target.closest('[data-app-drawer-toggle]');
        if (toggle) {
            var drawer = document.getElementById(toggle.getAttribute('aria-controls'));
            if (!drawer || typeof drawer.showModal !== 'function') {
                console.error('Inventaris.navbar: drawer target must be a dialog.', toggle);
                return;
            }

            if (drawer.open) {
                drawer.close();
            } else {
                drawer.showModal();
            }
            toggle.setAttribute('aria-expanded', String(drawer.open));
            return;
        }

        var dismiss = event.target.closest('[data-app-drawer-dismiss]');
        var drawer = dismiss && dismiss.closest('dialog');
        if (drawer && drawer.open) drawer.close();
    });

    // Fallback toggle untuk BS6 menu di navbar (desktop drawer dipaksa tampil via CSS).
    // shortcut: fallback manual; hapus jika BS6 Menu data-api sudah stabil di layout ini.
    function closeMenus(except) {
        document.querySelectorAll('[data-bs-toggle="menu"][aria-expanded="true"]').forEach(function (btn) {
            if (btn === except) return;
            btn.setAttribute('aria-expanded', 'false');
            var item = btn.closest('.nav-item') || btn.parentElement;
            var menu = item ? item.querySelector(':scope > .menu') : null;
            if (menu) menu.classList.remove('show');
        });
    }

    document.addEventListener('click', function (e) {
        var toggle = e.target.closest('[data-bs-toggle="menu"]');
        if (toggle) {
            // Biarkan BS6 Menu yang menangani jika instance-nya ada.
            if (window.bootstrap && bootstrap.Menu && bootstrap.Menu.getInstance(toggle)) return;
            var item = toggle.closest('.nav-item') || toggle.parentElement;
            var menu = item ? item.querySelector(':scope > .menu') : null;
            if (!menu) return;
            e.preventDefault();
            e.stopPropagation();
            var isOpen = toggle.getAttribute('aria-expanded') === 'true';
            closeMenus(toggle);
            toggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            menu.classList.toggle('show', !isOpen);
            return;
        }
        if (!e.target.closest('.menu')) closeMenus();
    });

    document.addEventListener('click', function (e) {
        var option = e.target && e.target.closest ? e.target.closest('[data-theme-option]') : null;
        if (!option) return;
        setTheme(option.getAttribute('data-theme-option'));
        closeThemeDropdown(option);
    });

    // Sinkronkan pilihan bila tema diubah dari tab lain (atau storage dibersihkan).
    window.addEventListener('storage', function (e) {
        if (e.key !== THEME_KEY && e.key !== null) return;
        applyTheme(readTheme());
    });

    function initTheme() {
        applyTheme(readTheme());
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTheme);
    } else {
        initTheme();
    }

    /**
     * Bangun URL export tabel dari state DataTables + filter form.
     * extraParams dipakai untuk tabel client-side (mis. Laporan Inventaris).
     */
    function exportTableUrl(table, url, format, extraParams) {
        var params = {};
        var reserved = ['draw', 'columns', 'start', 'length', 'search', 'order', '_'];

        if (table && table.ajax && typeof table.ajax.params === 'function') {
            var p = table.ajax.params();
            params['search[value]'] = p.search && p.search.value ? p.search.value : '';
            if (p.order && p.order[0]) {
                params['order[0][column]'] = p.order[0].column;
                params['order[0][dir]'] = p.order[0].dir;
            }
            Object.keys(p).forEach(function (k) {
                if (reserved.indexOf(k) === -1) params[k] = p[k];
            });
        } else if (table) {
            params['search[value]'] = table.search();
            var ord = table.order()[0] || [];
            if (ord.length >= 2) {
                params['order[0][column]'] = ord[0];
                params['order[0][dir]'] = ord[1];
            }
        }

        if (extraParams) {
            Object.keys(extraParams).forEach(function (k) { params[k] = extraParams[k]; });
        }

        var qs = new URLSearchParams();
        Object.keys(params).forEach(function (key) {
            var value = params[key];
            if (value === null || value === undefined || value === '') return;
            if (Array.isArray(value)) {
                value.forEach(function (v) { qs.append(key + '[]', v); });
            } else {
                qs.append(key, value);
            }
        });
        qs.set('format', format);

        return url + (url.indexOf('?') === -1 ? '?' : '&') + qs.toString();
    }

    function bindExport(table, url, extraParams) {
        document.querySelectorAll('[data-export-format]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var format = btn.getAttribute('data-export-format');
                var extra = typeof extraParams === 'function' ? extraParams() : extraParams;
                window.location.href = exportTableUrl(table, url, format, extra);
            });
        });
    }

    window.Inventaris = {
        baseUrl: baseUrl,
        theme: {
            get: readTheme,
            set: setTheme
        },
        esc: escapeHtml,
        toast: toast,
        openModal: openModal,
        hideModal: hideModal,
        confirm: confirm,
        submitAjax: submitAjax,
        fetchJson: fetchJson,
        datatable: datatable,
        bindFilter: bindFilter,
        filterParams: filterParams,
        exportTableUrl: exportTableUrl,
        bindExport: bindExport,
        clearErrors: clearErrors,
        showErrors: showErrors,
        resizeImage: resizeImage,
        limitFileCount: limitFileCount
    };
})();
