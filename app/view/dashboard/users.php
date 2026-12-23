<?php
require BASEPATH . '/app/view/layouts/admin_header.php';

$roleBadge = static function (string $slug): string {
    return match ($slug) {
        'super_admin'     => 'bg-danger-subtle text-danger',
        'admin'           => 'bg-primary-subtle text-primary',
        'verifikator'     => 'bg-warning-subtle text-warning-emphasis',
        'operator_daerah' => 'bg-info-subtle text-info-emphasis',
        default           => 'bg-secondary-subtle text-secondary',
    };
};

$isSuperAdmin = ($user['role_slug'] ?? '') === 'super_admin';
?>

<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Manajemen Pengguna</h1>
        <p class="text-muted small mb-0">Kelola akun administrator, verifikator, dan operator daerah.</p>
    </div>
    <div>
        <button type="button" class="btn btn-emerald btn-sm d-inline-flex align-items-center gap-2 px-3 py-2" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <?= $icons['plus'] ?>
            <span>Tambah Pengguna</span>
        </button>
    </div>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show py-2 px-3 small" role="alert">
        <?= $escape($success) ?>
        <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small" role="alert">
        <?= $escape($error) ?>
        <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="panel-card p-3">
            <div class="text-muted small">Total Pengguna</div>
            <div class="fs-4 fw-bold mt-1"><?= (int) ($summary['total'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="panel-card p-3">
            <div class="text-muted small">Akun Aktif</div>
            <div class="fs-4 fw-bold text-success mt-1"><?= (int) ($summary['active_count'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="panel-card p-3">
            <div class="text-muted small">Nonaktif</div>
            <div class="fs-4 fw-bold text-secondary mt-1"><?= (int) ($summary['inactive_count'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="panel-card p-3">
            <div class="text-muted small">Admin / Super Admin</div>
            <div class="fs-4 fw-bold text-primary mt-1"><?= (int) ($summary['admin_count'] ?? 0) ?></div>
        </div>
    </div>
</div>

<!-- Filters & Users Table -->
<div class="panel-card overflow-hidden">
    <form method="GET" action="<?= BASEURL ?>dashboard/users" class="p-3 border-bottom d-flex flex-column flex-md-row gap-2 align-items-md-center">
        <div class="position-relative flex-grow-1" style="max-width: 340px;">
            <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted d-flex">
                <?= $icons['search'] ?>
            </span>
            <input type="text" name="q" class="form-control form-control-sm ps-5" placeholder="Cari nama, username, email..." value="<?= $escape($filters['q']) ?>">
        </div>

        <select name="role" class="form-select form-select-sm" style="max-width: 190px;">
            <option value="">Semua Role</option>
            <?php foreach ($roles as $r): ?>
                <option value="<?= $escape($r['slug']) ?>" <?= $filters['role'] === $r['slug'] ? 'selected' : '' ?>>
                    <?= $escape($r['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="status" class="form-select form-select-sm" style="max-width: 160px;">
            <option value="">Semua Status</option>
            <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
            <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
        </select>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-emerald px-3">Filter</button>
            <?php if ($filters['q'] !== '' || $filters['role'] !== '' || $filters['status'] !== ''): ?>
                <a href="<?= BASEURL ?>dashboard/users" class="btn btn-sm btn-outline-secondary px-3">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Daerah / Kafilah</th>
                    <th>Status</th>
                    <th>Login Terakhir</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted small py-4">
                            Tidak ada pengguna yang ditemukan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $row): ?>
                        <?php
                        $rowId = (int) $row['id'];
                        $isSelf = $rowId === (int) $user['id'];
                        $rowIsActive = (int) $row['is_active'] === 1;
                        $canManageRow = $isSuperAdmin || $row['role_slug'] !== 'super_admin';
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar-circle d-inline-flex align-items-center justify-content-center">
                                        <?= $escape(strtoupper(substr($row['full_name'], 0, 1))) ?>
                                    </span>
                                    <div class="lh-sm">
                                        <div class="fw-semibold text-dark">
                                            <?= $escape($row['full_name']) ?>
                                            <?php if ($isSelf): ?>
                                                <span class="badge bg-light text-muted border ms-1 fw-normal">Anda</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted small">@<?= $escape($row['username']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="small text-muted"><?= $escape($row['email'] ?: '—') ?></td>
                            <td>
                                <span class="badge rounded-pill <?= $roleBadge($row['role_slug']) ?>">
                                    <?= $escape($row['role_name']) ?>
                                </span>
                            </td>
                            <td class="small"><?= $escape($row['region_name'] ?: 'Provinsi / Umum') ?></td>
                            <td>
                                <?php if ($rowIsActive): ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted text-nowrap">
                                <?= $row['last_login_at'] ? $escape(date('d M Y, H:i', strtotime($row['last_login_at']))) : 'Belum pernah' ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary btn-icon"
                                        title="Edit pengguna & password"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editUserModal"
                                        data-id="<?= $rowId ?>"
                                        data-full-name="<?= $escape($row['full_name']) ?>"
                                        data-username="<?= $escape($row['username']) ?>"
                                        data-email="<?= $escape($row['email'] ?? '') ?>"
                                        data-role-id="<?= (int) $row['role_id'] ?>"
                                        data-region-id="<?= $escape($row['region_id'] ?? '') ?>"
                                        <?= !$canManageRow ? 'disabled' : '' ?>
                                    >
                                        <?= $icons['edit'] ?>
                                    </button>

                                    <form method="POST" action="<?= BASEURL ?>dashboard/users/<?= $rowId ?>/toggle" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                        <button
                                            type="submit"
                                            class="btn btn-sm <?= $rowIsActive ? 'btn-outline-warning' : 'btn-outline-success' ?> btn-icon"
                                            title="<?= $rowIsActive ? 'Nonaktifkan akun' : 'Aktifkan akun' ?>"
                                            <?= ($isSelf || !$canManageRow) ? 'disabled' : '' ?>
                                        >
                                            <?= $icons['power'] ?>
                                        </button>
                                    </form>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger btn-icon"
                                        title="Hapus akun"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteUserModal"
                                        data-id="<?= $rowId ?>"
                                        data-full-name="<?= $escape($row['full_name']) ?>"
                                        data-username="<?= $escape($row['username']) ?>"
                                        <?= ($isSelf || !$canManageRow) ? 'disabled' : '' ?>
                                    >
                                        <?= $icons['trash'] ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= BASEURL ?>dashboard/users/store" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Pengguna Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-medium">Nama Lengkap</label>
                    <input type="text" name="full_name" class="form-control" required maxlength="120">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Username</label>
                        <input type="text" name="username" class="form-control" required minlength="3" maxlength="60" pattern="[a-zA-Z0-9._-]+" placeholder="mis. op_palu">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Email (opsional)</label>
                        <input type="email" name="email" class="form-control" maxlength="160" placeholder="nama@domain.go.id">
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Role</label>
                        <select name="role_id" class="form-select" required>
                            <?php foreach ($roles as $r): ?>
                                <?php if ($r['slug'] === 'super_admin' && !$isSuperAdmin) continue; ?>
                                <option value="<?= (int) $r['id'] ?>"><?= $escape($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Daerah / Kafilah</label>
                        <select name="region_id" class="form-select">
                            <option value="">Provinsi / Umum</option>
                            <?php foreach ($regions as $reg): ?>
                                <option value="<?= (int) $reg['id'] ?>"><?= $escape($reg['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium">Password (min. 8 karakter)</label>
                    <input type="password" name="password" class="form-control" required minlength="8">
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="createActive" checked>
                    <label class="form-check-label small" for="createActive">Akun langsung aktif</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-emerald btn-sm px-3">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="editUserForm" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-medium">Nama Lengkap</label>
                    <input type="text" name="full_name" id="editFullName" class="form-control" required maxlength="120">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Username</label>
                        <input type="text" name="username" id="editUsername" class="form-control" required minlength="3" maxlength="60" pattern="[a-zA-Z0-9._-]+">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Email (opsional)</label>
                        <input type="email" name="email" id="editEmail" class="form-control" maxlength="160">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Role</label>
                        <select name="role_id" id="editRoleId" class="form-select" required>
                            <?php foreach ($roles as $r): ?>
                                <?php if ($r['slug'] === 'super_admin' && !$isSuperAdmin) continue; ?>
                                <option value="<?= (int) $r['id'] ?>"><?= $escape($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Daerah / Kafilah</label>
                        <select name="region_id" id="editRegionId" class="form-select">
                            <option value="">Provinsi / Umum</option>
                            <?php foreach ($regions as $reg): ?>
                                <option value="<?= (int) $reg['id'] ?>"><?= $escape($reg['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <hr class="my-4">

                <div class="mb-2">
                    <div class="small fw-semibold text-dark">Ubah Password (Opsional)</div>
                    <div class="text-muted" style="font-size: 0.78rem;">Kosongkan jika tidak ingin mengubah password.</div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Password Baru</label>
                        <input type="password" name="new_password" id="editNewPassword" class="form-control" minlength="8" autocomplete="new-password" placeholder="Min. 8 karakter">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium">Konfirmasi Password</label>
                        <input type="password" name="confirm_password" id="editConfirmPassword" class="form-control" minlength="8" autocomplete="new-password" placeholder="Ulangi password">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-emerald btn-sm px-3">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete User Modal -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" id="deleteUserForm" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-danger">Hapus Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="small mb-0">
                    Anda yakin ingin menghapus akun <strong id="deleteTargetName"></strong> (<code id="deleteTargetUsername"></code>)? Tindakan ini tidak dapat dibatalkan.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm px-3">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<?php
$baseUsersUrl = json_encode(BASEURL . 'dashboard/users/', JSON_UNESCAPED_SLASHES);
$pageScript = <<<HTML
<script>
    (() => {
        const baseUsersUrl = {$baseUsersUrl};

        const editModal = document.getElementById('editUserModal');
        if (editModal) {
            editModal.addEventListener('show.bs.modal', (event) => {
                const btn = event.relatedTarget;
                if (!btn) return;
                document.getElementById('editUserForm').action = baseUsersUrl + btn.dataset.id + '/update';
                document.getElementById('editFullName').value = btn.dataset.fullName || '';
                document.getElementById('editUsername').value = btn.dataset.username || '';
                document.getElementById('editEmail').value = btn.dataset.email || '';
                document.getElementById('editRoleId').value = btn.dataset.roleId || '';
                document.getElementById('editRegionId').value = btn.dataset.regionId || '';
                document.getElementById('editNewPassword').value = '';
                document.getElementById('editConfirmPassword').value = '';
            });
        }

        const deleteModal = document.getElementById('deleteUserModal');
        if (deleteModal) {
            deleteModal.addEventListener('show.bs.modal', (event) => {
                const btn = event.relatedTarget;
                if (!btn) return;
                document.getElementById('deleteUserForm').action = baseUsersUrl + btn.dataset.id + '/delete';
                document.getElementById('deleteTargetName').textContent = btn.dataset.fullName || '';
                document.getElementById('deleteTargetUsername').textContent = '@' + (btn.dataset.username || '');
            });
        }
    })();
</script>
HTML;
require BASEPATH . '/app/view/layouts/admin_footer.php';
?>

