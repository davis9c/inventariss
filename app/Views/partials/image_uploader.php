<?php

/**
 * Modal + JavaScript untuk unggah gambar barang.
 *
 * Dipakai oleh assets/show.php dan stock_items/show.php. Variabel yang
 * dibutuhkan:
 *
 *   $imageBase    'assets' atau 'stock-items'
 *   $imageOwner   'Barang' atau 'Barang stok'
 *   $imageConfig  Config\ItemImages
 *   $imageMaxOriginalBytes  batas berkas asli sebelum dikecilkan
 *
 * Berkas dikecilkan di browser (Inventaris.resizeImage) supaya tidak perlu
 * GD di server -- lihat komentar fungsi itu.
 */

$imageOwner  = $imageOwner ?? 'Barang';
$imageFormId = $imageFormId ?? 'uploadGambarForm';
$imageMaxOriginal = (int) ($imageMaxOriginalBytes ?? 15728640);
$imageMaxOut      = (int) ($imageConfig->maxSizeBytes ?? 2097152);
$imageMaxDim      = (int) ($imageConfig->maxDimension ?? 1280);
$imageQuality     = (float) ($imageConfig->jpegQuality ?? 0.82);
?>

<!-- ===================================================== -->
<!-- MODAL UNGGAH GAMBAR                                  -->
<!-- ===================================================== -->

<div class="modal fade"
     id="uploadGambarModal"
     tabindex="-1"
     data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <form id="<?= esc($imageFormId) ?>"
                  method="post"
                  action="<?= base_url($imageBase . '/' . (int) $assetId . '/images') ?>"
                  enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Gambar <?= esc($imageOwner) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="dialog"></button>
                </div>
                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label" for="gambarJudul">Judul <span class="fg-danger">*</span></label>
                        <input type="text"
                               class="form-control"
                               id="gambarJudul"
                               name="title"
                               maxlength="150"
                               required
                               placeholder="mis. Tampak depan laptop">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="gambarDeskripsi">Deskripsi</label>
                        <textarea class="form-control"
                                  id="gambarDeskripsi"
                                  name="description"
                                  rows="2"
                                  maxlength="1000"
                                  placeholder="opsional: kondisi, kelainan, atau sudut pengambilan"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="gambarInput">Gambar <span class="fg-danger">*</span></label>
                        <input class="form-control"
                               type="file"
                               id="gambarInput"
                               name="image"
                               required
                               accept="image/jpeg,image/png">
                        <small class="fg-2">
                            JPG atau PNG. Gambar dikecilkan otomatis sebelum diunggah,
                            maksimal <?= esc(document_size_label($imageMaxOut)) ?>.
                        </small>
                    </div>

                    <div class="mb-3">
                        <button type="button"
                                class="btn-outline theme-secondary btn-sm"
                                id="gambarAmbilKameraBtn">
                            <i class="bi bi-camera"></i> Ambil dari Kamera
                        </button>
                        <small class="fg-2 ms-2">
                            Gunakan kamera perangkat untuk mengambil foto langsung.
                        </small>
                    </div>

                    <!-- Area pratinjau kamera (tersembunyi sampai kamera dibuka) -->
                    <div id="gambarKameraWrap" class="mb-3 d-none">
                        <video id="gambarKameraVideo"
                               autoplay
                               playsinline
                               muted
                               class="w-100 rounded border bg-dark"
                               style="max-height: 260px; object-fit: cover;"></video>
                        <div class="d-flex gap-2 mt-2">
                            <button type="button" class="btn-solid theme-primary btn-sm" id="gambarKameraCaptureBtn">
                                <i class="bi bi-camera-fill"></i> Ambil Foto
                            </button>
                            <button type="button" class="btn-solid theme-secondary btn-sm" id="gambarKameraTutupBtn">
                                Tutup
                            </button>
                        </div>
                        <canvas id="gambarKameraCanvas" class="d-none"></canvas>
                    </div>

                    <div id="gambarInfo" class="small fg-2 mb-2"></div>
                    <div id="gambarError" class="alert theme-danger d-none" role="alert"></div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-solid theme-secondary" data-bs-dismiss="dialog">Batal</button>
                    <button type="submit" class="btn-solid theme-primary">Unggah</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var form    = document.getElementById(<?= json_encode($imageFormId) ?>);
    if (!form) { return; }

    var input   = document.getElementById('gambarInput');
    var info    = document.getElementById('gambarInfo');
    var errBox  = document.getElementById('gambarError');
    var submit  = form.querySelector('[type="submit"]');

    var cameraBtn      = document.getElementById('gambarAmbilKameraBtn');
    var cameraWrap     = document.getElementById('gambarKameraWrap');
    var cameraVideo    = document.getElementById('gambarKameraVideo');
    var cameraCanvas   = document.getElementById('gambarKameraCanvas');
    var cameraCapture  = document.getElementById('gambarKameraCaptureBtn');
    var cameraClose    = document.getElementById('gambarKameraTutupBtn');

    var cameraStream = null;
    var pendingCameraFile = null;

    var OPTS = {
        maxDimension: <?= (int) $imageMaxDim ?>,
        quality: <?= $imageQuality ?>,
        maxBytes: <?= (int) $imageMaxOut ?>,
        maxOriginalBytes: <?= (int) $imageMaxOriginal ?>
    };

    function stopCamera() {
        if (cameraStream) {
            cameraStream.getTracks().forEach(function (t) { t.stop(); });
            cameraStream = null;
        }
        if (cameraVideo) {
            cameraVideo.srcObject = null;
        }
        if (cameraWrap) {
            cameraWrap.classList.add('d-none');
        }
    }

    function showStream(stream) {
        cameraStream = stream;
        if (cameraVideo) {
            cameraVideo.srcObject = stream;
        }
        if (cameraWrap) {
            cameraWrap.classList.remove('d-none');
        }
    }

    function cameraError(err) {
        var name = err && err.name ? err.name : '';
        var message;
        if (name === 'NotAllowedError' || name === 'SecurityError') {
            message = 'Izin kamera ditolak. Izinkan akses kamera di pengaturan browser, lalu coba lagi.';
        } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
            message = 'Tidak ada kamera terdeteksi di perangkat ini.';
        } else if (name === 'NotReadableError' || name === 'TrackStartError') {
            message = 'Kamera sedang dipakai aplikasi lain.';
        } else {
            message = 'Tidak dapat mengakses kamera'
                + (name ? ' (' + name + ')' : '')
                + ': ' + (err && err.message ? err.message : 'izin ditolak atau tidak ada kamera.');
        }
        fail(message);
    }

    function openCamera() {
        errBox.classList.add('d-none');
        info.textContent = '';

        // Kamera hanya tersedia di secure context (HTTPS, atau localhost).
        if (!window.isSecureContext) {
            fail('Kamera hanya bisa diakses lewat koneksi aman (HTTPS). Periksa alamat aplikasi, lalu coba lagi.');
            return;
        }

        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            // Tidak membuka file explorer diam-diam; pilih gambar manual tetap tersedia.
            fail('Browser ini tidak mendukung akses kamera langsung. Pilih gambar dari file.');
            return;
        }

        navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: 'environment' } },
            audio: false
        }).then(showStream).catch(function (err) {
            // Webcam desktop (mis. Edge Windows) bisa menolak facingMode; coba tanpa constraint.
            if (err && err.name === 'OverconstrainedError') {
                return navigator.mediaDevices.getUserMedia({ video: true, audio: false })
                    .then(showStream)
                    .catch(cameraError);
            }
            cameraError(err);
        });
    }

    function capturePhoto() {
        if (!cameraVideo || !cameraCanvas) { return; }

        var w = cameraVideo.videoWidth || 640;
        var h = cameraVideo.videoHeight || 480;

        cameraCanvas.width = w;
        cameraCanvas.height = h;

        var ctx = cameraCanvas.getContext('2d');
        ctx.drawImage(cameraVideo, 0, 0, w, h);

        if (typeof cameraCanvas.toBlob !== 'function') {
            fail('Browser tidak mendukung pengambilan foto.');
            return;
        }

        info.textContent = 'Memproses gambar...';

        cameraCanvas.toBlob(function (blob) {
            if (!blob) {
                fail('Gagal mengambil foto dari kamera.');
                info.textContent = '';
                return;
            }

            var file = new File([blob], 'kamera-' + Date.now() + '.jpg', {
                type: 'image/jpeg',
                lastModified: Date.now()
            });

            // Simpan hasil kamera; coba juga masukkan ke input file yang sama
            // supaya alur validasi/resize/upload existing tetap berjalan.
            pendingCameraFile = file;
            try {
                var dt = new DataTransfer();
                dt.items.add(file);
                input.files = dt.files;
            } catch (e) {
                // Browser tidak mendukung DataTransfer: pendingCameraFile tetap
                // dipakai saat submit.
            }

            stopCamera();
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }, 'image/jpeg', 0.9);
    }

    function fail(message) {
        errBox.textContent = message;
        errBox.classList.remove('d-none');
        info.textContent = '';
    }

    if (cameraBtn) {
        cameraBtn.addEventListener('click', openCamera);
    }

    if (cameraCapture) {
        cameraCapture.addEventListener('click', capturePhoto);
    }

    if (cameraClose) {
        cameraClose.addEventListener('click', stopCamera);
    }

    // Hentikan kamera saat modal ditutup.
    var modalEl = document.getElementById('uploadGambarModal');
    if (modalEl) {
        modalEl.addEventListener('hidden.bs.dialog', stopCamera);
    }

    input.addEventListener('change', function () {
        errBox.classList.add('d-none');
        info.textContent = '';

        if (this.files && this.files.length) {
            pendingCameraFile = null;
        }
        var file = (this.files && this.files[0]) || pendingCameraFile || null;
        if (!file) { return; }

        if (file.size > OPTS.maxOriginalBytes) {
            // Segera dihapus supaya berkas raksasa tidak ikut terkirim kalau
            // pengguna menekan tombol Unggah tanpa melihat pesan ini.
            this.value = '';
            pendingCameraFile = null;
            fail('Ukuran berkas asli ' + Math.round(file.size / 1048576)
                 + ' MB melebihi batas ' + Math.round(OPTS.maxOriginalBytes / 1048576) + ' MB.');
            return;
        }

        info.textContent = 'Memproses gambar...';
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        var file = (input.files && input.files[0]) || pendingCameraFile;

        if (!file) {
            fail('Pilih gambar terlebih dahulu.');
            return;
        }

        var title = form.elements.title.value.trim();
        if (!title) {
            fail('Judul gambar wajib diisi.');
            return;
        }

        submit.disabled = true;
        errBox.classList.add('d-none');
        info.textContent = 'Mengunggah...';

        Inventaris.resizeImage(file, OPTS)
            .then(function (result) {
                // Nama field tetap 'image'; berkas hasil resize yang
                // dikirim, bukan aslinya.
                var data = new FormData();
                data.append('csrf_test_name', form.elements.csrf_test_name.value);
                data.append('title', title);
                data.append('description', form.elements.description.value.trim());
                data.append('image', result.file, result.file.name);

                info.textContent = 'Mengunggah ' + result.width + '×' + result.height
                    + ', ' + Math.max(1, Math.round(result.file.size / 1024)) + ' KB...';

                return fetch(form.action, {
                    method: 'POST',
                    body: data,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                }).then(function (r) {
                    return r.json().catch(function () { return null; })
                        .then(function (json) {
                            if (!r.ok) { throw { json: json }; }
                            return json;
                        });
                });
            })
            .then(function (json) {
                submit.disabled = false;

                if (json && json.success) {
                    pendingCameraFile = null;
                    Inventaris.toast(json.message);
                    // Galeri dirender server, jadi halaman dimuat ulang agar
                    // gambar barunya langsung tampil.
                    window.location.reload();
                    return;
                }

                throw { json: json };
            })
            .catch(function (err) {
                submit.disabled = false;
                info.textContent = '';
                var msg = (err && err.json && err.json.message)
                    ? err.json.message
                    : (err && err.message ? err.message : 'Gagal mengunggah gambar.');
                fail(msg);
                Inventaris.toast(msg, 'danger');
            });
    });

    // Hapus gambar: satu klik, tanpa reload, dengan konfirmasi.
    var card = document.getElementById('gambarCard');

    if (card) {
        card.addEventListener('click', function (e) {
            var btn = e.target.closest('.btn-hapus-gambar');
            if (!btn) { return; }

            Inventaris.confirm({
                title: 'Hapus Gambar',
                message: 'Hapus gambar "' + btn.getAttribute('data-title') + '"?',
                okText: 'Hapus',
                onConfirm: function () {
                    Inventaris.fetchJson(
                        Inventaris.baseUrl + <?= json_encode($imageBase) ?>
                            + '/images/' + btn.getAttribute('data-id') + '/delete',
                        {},
                        'POST'
                    )
                        .then(function (json) {
                            if (json.success) {
                                Inventaris.toast(json.message);
                                window.location.reload();
                            } else {
                                Inventaris.toast(json.message || 'Gagal menghapus.', 'danger');
                            }
                        })
                        .catch(function () {
                            Inventaris.toast('Koneksi gagal.', 'danger');
                        });
                }
            });
        });
    }
})();
</script>
