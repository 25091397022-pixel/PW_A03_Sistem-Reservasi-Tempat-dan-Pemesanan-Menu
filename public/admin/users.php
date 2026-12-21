<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['admin']);
$db = Database::getConnection();

$msg = $_GET['msg'] ?? '';
$err = $_GET['err'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    $stmtTarget = $db->prepare("SELECT id, role, name FROM users WHERE id = ?");
    $stmtTarget->execute([$userId]);
    $target = $stmtTarget->fetch();

    if (!$target) {
        header("Location: users.php?err=" . urlencode("Pengguna tidak ditemukan."));
        exit;
    }

    // 1. EDIT STAFF & ADMIN (Customer DILARANG diubah datanya)
    if ($action === 'edit_staff') {
        if ($target['role'] === 'customer') {
            header("Location: users.php?err=" . urlencode("Akses ditolak: Data pelanggan (customer) tidak boleh diubah sembarangan."));
            exit;
        }

        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role  = $_POST['role'] ?? $target['role'];
        $newPw = trim($_POST['new_password'] ?? '');

        $allowedRoles = ['admin', 'cashier', 'staff', 'kitchen'];
        if (!in_array($role, $allowedRoles, true)) {
            header("Location: users.php?err=" . urlencode("Role tidak valid untuk staff/admin."));
            exit;
        }

        try {
            if ($newPw !== '') {
                $hash = password_hash($newPw, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, role = ?, password = ? WHERE id = ?");
                $stmt->execute([$name, $email, $role, $hash, $userId]);
            } else {
                $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
                $stmt->execute([$name, $email, $role, $userId]);
            }
            header("Location: users.php?msg=" . urlencode("Data staff/admin berhasil diperbarui."));
            exit;
        } catch (PDOException $e) {
            header("Location: users.php?err=" . urlencode("Gagal memperbarui data (email mungkin sudah digunakan)."));
            exit;
        }
    }

    // 2. RESET PASSWORD CUSTOMER (Khusus request lupa sandi)
    if ($action === 'reset_customer_pw') {
        if ($target['role'] !== 'customer') {
            header("Location: users.php?err=" . urlencode("Gunakan tombol Edit untuk akun staff/admin."));
            exit;
        }

        $newPw = trim($_POST['new_password'] ?? '');
        if (strlen($newPw) < 6) {
            header("Location: users.php?err=" . urlencode("Password baru minimal 6 karakter."));
            exit;
        }

        $hash = password_hash($newPw, PASSWORD_DEFAULT);
        $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $userId]);

        header("Location: users.php?msg=" . urlencode("Password customer {$target['name']} berhasil direset sesuai permintaan."));
        exit;
    }
}

$users = $db->query("SELECT id, name, email, role, created_at FROM users ORDER BY role ASC, name ASC")->fetchAll();
$pageTitle = "Manajemen Pengguna - Admin";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<h1 class="page-title">Manajemen Pengguna</h1>

<?php if ($msg): ?>
    <div class="alert alert-success"><?= AuthHelper::e($msg) ?></div>
<?php endif; ?>
<?php if ($err): ?>
    <div class="alert alert-danger"><?= AuthHelper::e($err) ?></div>
<?php endif; ?>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>NAMA</th>
                    <th>EMAIL</th>
                    <th>ROLE</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><strong><?= AuthHelper::e($u['name']) ?></strong></td>
                    <td><?= AuthHelper::e($u['email']) ?></td>
                    <td>
                        <span class="badge <?= $u['role'] === 'customer' ? 'badge-outline' : 'badge-success' ?>">
                            <?= strtoupper(AuthHelper::e($u['role'])) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($u['role'] !== 'customer'): ?>
                            <button type="button" class="btn btn-primary btn-sm"
                                onclick='openEditModal(<?= json_encode([
                                    "id" => $u["id"],
                                    "name" => $u["name"],
                                    "email" => $u["email"],
                                    "role" => $u["role"]
                                ]) ?>)'>
                                Edit
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn btn-outline btn-sm"
                                onclick='openResetModal(<?= (int)$u["id"] ?>, <?= json_encode($u["name"]) ?>)'>
                                Reset Sandi
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit Staff / Admin -->
<div id="editModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:999; align-items:center; justify-content:center;">
    <div class="card" style="width:100%; max-width:420px; margin:16px;">
        <h3>Edit Staff / Admin</h3>
        <form method="POST">
            <input type="hidden" name="action" value="edit_staff">
            <input type="hidden" name="user_id" id="edit_id">
            <div class="form-group">
                <label>Nama</label>
                <input type="text" name="name" id="edit_name" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" id="edit_email" required>
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role" id="edit_role" required>
                    <option value="admin">Admin</option>
                    <option value="cashier">Cashier</option>
                    <option value="staff">Staff</option>
                    <option value="kitchen">Kitchen</option>
                </select>
            </div>
            <div class="form-group">
                <label>Password Baru (kosongkan jika tidak diubah)</label>
                <input type="password" name="new_password" placeholder="Opsional">
            </div>
            <div style="display:flex; gap:8px; justify-content:flex-end;">
                <button type="button" class="btn btn-outline btn-sm" onclick="closeModals()">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reset Sandi Customer -->
<div id="resetModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:999; align-items:center; justify-content:center;">
    <div class="card" style="width:100%; max-width:400px; margin:16px;">
        <h3>Reset Sandi Customer</h3>
        <p style="font-size:.9rem; color:var(--text-muted); margin-bottom:12px;">
            Hanya gunakan fitur ini jika ada permintaan lupa sandi dari <strong id="reset_name"></strong>.
        </p>
        <form method="POST">
            <input type="hidden" name="action" value="reset_customer_pw">
            <input type="hidden" name="user_id" id="reset_id">
            <div class="form-group">
                <label>Password Baru (min. 6 karakter)</label>
                <input type="password" name="new_password" minlength="6" required>
            </div>
            <div style="display:flex; gap:8px; justify-content:flex-end;">
                <button type="button" class="btn btn-outline btn-sm" onclick="closeModals()">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Reset Sandi</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(u) {
    document.getElementById('edit_id').value = u.id;
    document.getElementById('edit_name').value = u.name;
    document.getElementById('edit_email').value = u.email;
    document.getElementById('edit_role').value = u.role;
    document.getElementById('editModal').style.display = 'flex';
}
function openResetModal(id, name) {
    document.getElementById('reset_id').value = id;
    document.getElementById('reset_name').textContent = name;
    document.getElementById('resetModal').style.display = 'flex';
}
function closeModals() {
    document.getElementById('editModal').style.display = 'none';
    document.getElementById('resetModal').style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>