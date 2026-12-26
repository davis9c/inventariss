<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Inventaris</title>
    <?= view('layout/theme_init') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"
        integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-MKn5NWVBEuQXJE7TSKSgPUmMiSCmVTfCsR+VSSeQpHnoyJQZZFn/kBn+Ht5jZDPQ"
        crossorigin="anonymous">
</head>
<body class="bg-2">
    <div class="container">
        <div class="row justify-content-center">
            <div class="xl:col-5 lg:col-6 md:col-7">
                <div class="card border-0 shadow my-5">
                    <div class="card-body p-0">
                        <div class="p-5">
                            <div class="text-center">
                                <i class="bi bi-box-seam text-5xl fg-primary mb-3"></i>
                                <h1 class="h4 mb-2">Selamat Datang</h1>
                                <p class="mb-4 fg-2">Sistem Inventaris</p>
                            </div>

                            <?php if (session()->getFlashdata('error')): ?>
                                <div class="alert theme-danger fade show" role="alert">
                                    <?= esc(session()->getFlashdata('error')) ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                                </div>
                            <?php endif; ?>

                            <form method="post" action="<?= base_url('login') ?>">
                                <?= csrf_field() ?>
                                <div class="mb-3">
                                    <input type="text" name="username" class="form-control form-control-lg"
                                        placeholder="Username" required autofocus>
                                </div>
                                <div class="mb-3">
                                    <input type="password" name="password" class="form-control form-control-lg"
                                        placeholder="Password" required>
                                </div>
                                <button type="submit" class="btn-solid theme-primary btn-lg w-100">
                                    Login
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="<?= base_url('js/inventaris.js') ?>?v=<?= filemtime(FCPATH . 'js/inventaris.js') ?>"></script>
</body>
</html>
