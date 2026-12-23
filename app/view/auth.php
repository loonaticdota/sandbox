<?php
$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= BASEURL ?>vendor/twbs/bootstrap/dist/css/bootstrap.min.css">
    <style>
        :root {
            --brand-emerald: #0f5132;
            --brand-emerald-dark: #0a3622;
        }

        body {
            background-color: #f4f6f8;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        .auth-card {
            max-width: 920px;
            width: 100%;
            background-color: #ffffff;
            border: 1px solid #e6eaee;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
        }

        .auth-banner {
            background: linear-gradient(155deg, var(--brand-emerald) 0%, var(--brand-emerald-dark) 100%);
            color: #ffffff;
        }

        .brand-emblem {
            width: 64px;
            height: 64px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.25);
            font-size: 1.35rem;
            letter-spacing: 0.05em;
        }

        .btn-emerald {
            background-color: var(--brand-emerald);
            border-color: var(--brand-emerald);
            color: #ffffff;
        }

        .btn-emerald:hover,
        .btn-emerald:focus {
            background-color: var(--brand-emerald-dark);
            border-color: var(--brand-emerald-dark);
            color: #ffffff;
        }

        .form-control:focus {
            border-color: #198754;
            box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.18);
        }
    </style>
</head>
<body>

    <div class="min-vh-100 p-3 p-md-4 d-flex align-items-center justify-content-center">
        <div class="auth-card rounded-4 overflow-hidden d-flex flex-column flex-md-row">

            <!-- Left Column: Login Form -->
            <div class="col-12 col-md-6 p-4 p-lg-5 d-flex flex-column justify-content-center">
                <div class="mb-4 text-center text-md-start">
                    <div class="d-inline-flex d-md-none align-items-center justify-content-center rounded-3 fw-bold mb-3" style="width: 48px; height: 48px; background: #0f5132; color: #fff;">
                        EM
                    </div>
                    <h1 class="h4 fw-bold text-dark mb-1">Masuk Admin</h1>
                    <p class="text-muted small mb-0">Silakan login untuk mengakses dashboard E-Musabaqah.</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger py-2 px-3 small" role="alert">
                        <?= $escape($error) ?>
                    </div>
                <?php endif; ?>

                <form action="<?= BASEURL ?>auth/login" method="POST" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">

                    <div class="mb-3">
                        <label for="username" class="form-label small fw-medium text-secondary">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="form-control"
                            placeholder="Masukkan username"
                            value="<?= $escape($oldUsername ?? '') ?>"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label small fw-medium text-secondary">Password</label>
                        <div class="input-group">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                            >
                            <button class="btn btn-outline-secondary small" type="button" id="togglePassword">
                                Lihat
                            </button>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                            <label class="form-check-label small text-muted" for="remember">Ingat saya (7 hari)</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-emerald w-100 py-2 fw-semibold">
                        Login
                    </button>
                </form>

                <?php if (!empty($isDev)): ?>
                    <div class="mt-4 p-2 px-3 rounded-3 bg-light border small text-muted">
                        <strong>Akun demo (dev):</strong> <code>admin</code> / <code>admin123</code>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Column: Branding Panel -->
            <div class="auth-banner d-none d-md-flex col-md-6 p-5 flex-column justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="brand-emblem rounded-3 d-flex align-items-center justify-content-center fw-bold">
                        EM
                    </div>
                    <div class="lh-sm">
                        <div class="fw-semibold fs-6">E-Musabaqah</div>
                        <div class="small text-white-50">Portal Administrasi</div>
                    </div>
                </div>

                <div>
                    <h2 class="h4 fw-bold mb-2"><?= $escape($appName) ?></h2>
                    <p class="small text-white-50 mb-0">
                        Kelola pendaftaran peserta, verifikasi kafilah daerah, cabang lomba, dan administrasi dewan hakim dalam satu panel terpadu.
                    </p>
                </div>

                <div class="small text-white-50">
                    &copy; <?= date('Y') ?> E-Musabaqah &mdash; Sulawesi Tengah
                </div>
            </div>

        </div>
    </div>

    <script>
        (() => {
            const toggleBtn = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            if (!toggleBtn || !passwordInput) return;

            toggleBtn.addEventListener('click', () => {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                toggleBtn.textContent = isHidden ? 'Sembunyi' : 'Lihat';
            });
        })();
    </script>
</body>
</html>

</html>