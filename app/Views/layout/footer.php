    </main>
    <!-- End Page Content -->

    <!-- Footer -->
    <footer class="border-top bg-2 py-3">
        <div class="container-fluid text-center fg-2 small">
            Copyright &copy; Inventaris <?= date('Y') ?>
        </div>
    </footer>

</div>
<!-- End Page shell -->

<!-- Logout Dialog -->
<dialog class="dialog" id="logoutModal" aria-labelledby="logoutModalLabel">
    <div class="dialog-header">
        <h5 class="dialog-title" id="logoutModalLabel">Yakin ingin logout?</h5>
        <button type="button" class="btn-close" data-bs-dismiss="dialog" aria-label="Tutup"></button>
    </div>
    <div class="dialog-body">Pilih "Logout" jika ingin mengakhiri sesi.</div>
    <div class="dialog-footer">
        <button class="btn-solid theme-secondary" type="button" data-bs-dismiss="dialog">Batal</button>
        <a class="btn-solid theme-primary" href="<?= base_url('logout') ?>">Logout</a>
    </div>
</dialog>

<!-- Confirm Dialog -->
<dialog class="dialog" id="confirmModal" aria-labelledby="confirmModalTitle" data-bs-backdrop="static">
    <div class="dialog-header">
        <h5 class="dialog-title" id="confirmModalTitle">Konfirmasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="dialog" aria-label="Tutup"></button>
    </div>
    <div class="dialog-body" id="confirmModalMessage"></div>
    <div class="dialog-footer">
        <button type="button" class="btn-solid theme-secondary" data-bs-dismiss="dialog">Batal</button>
        <button type="button" class="btn-solid theme-danger" id="confirmModalOk">Ya, Lanjutkan</button>
    </div>
</dialog>

<!-- Toast Container -->
<div class="toast-container position-fixed top-0 end-0 p-3" id="toast-container"></div>

</body>
</html>
