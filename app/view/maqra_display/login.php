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
        body {
            background: radial-gradient(circle at top right, #0f5132 0%, #0b1926 55%, #071019 100%);
            min-height: 100vh;
            color: #f8fafc;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        .login-card {
            max-width: 440px;
            width: 100%;
            background: rgba(255, 255, 255, 0.97);
            color: #1f2937;
            border-radius: 16px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.4);
        }
        .btn-emerald {
            background-color: #0f5132;
            border-color: #0f5132;
            color: #ffffff;
        }
        .btn-emerald:hover {
            background-color: #0a3622;
            border-color: #0a3622;
            color: #ffffff;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">
    <div class="login-card p-4 p-sm-5">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-3 fw-bold mb-3" style="width: 52px; height: 52px; background: #0f5132; color: #fff; font-size: 1.1rem;">
                MQ
            </div>
            <h1 class="h4 fw-bold mb-1">Layar Show Maqra</h1>
            <p class="text-muted small mb-0">Masuk menggunakan User ID & password khusus golongan lomba.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 px-3 small" role="alert">
                <?= $escape($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= BASEURL ?>maqra-display/login">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

            <div class="mb-3">
                <label for="displayUserId" class="form-label small fw-medium text-secondary">User ID Golongan</label>
                <input
                    type="text"
                    id="displayUserId"
                    name="display_userid"
                    class="form-control"
                    placeholder="Contoh: tilawah_dewasa"
                    value="<?= $escape($oldUserId) ?>"
                    autocomplete="username"
                    required
                    autofocus
                >
            </div>

            <div class="mb-4">
                <label for="displayPassword" class="form-label small fw-medium text-secondary">Password</label>
                <input
                    type="password"
                    id="displayPassword"
                    name="display_password"
                    class="form-control"
                    placeholder="Masukkan password golongan"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-emerald w-100 py-2 fw-semibold">
                Buka Layar Maqra
            </button>
        </form>

        <div class="text-center mt-4 pt-3 border-top">
            <a href="<?= BASEURL ?>auth" class="small text-muted text-decoration-none">Login Admin Dashboard &rarr;</a>
        </div>
    </div>
</body>
</html>

