<?php
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 3) {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'create') {
        $username = $_POST['username'];
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = (int)$_POST['role'];
        $soDienThoai = $_POST['soDienThoai'] ?? null;
        $lop = $_POST['lop'] ?? null;
        $boMon = $_POST['boMon'] ?? null;

        try {
            $query = "INSERT INTO TaiKhoan (username, email, password, role, soDienThoai, lop, boMon) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->execute([$username, $email, $password, $role, $soDienThoai, $lop, $boMon]);
            header("Location: taikhoan.php?role=$role&success=created");
            exit();
        } catch(PDOException $e) {
            $error = "Tài khoản hoặc email đã tồn tại!";
            header("Location: taikhoan.php?role=$role&error=" . urlencode($error));
            exit();
        }
    } elseif ($action == 'toggle_status') {
        $id = $_POST['id'];
        $status = $_POST['status'] == 1 ? 0 : 1;
        $role = $_POST['role_filter'];
        $query = "UPDATE TaiKhoan SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$status, $id]);
        header("Location: taikhoan.php?role=$role&success=updated");
        exit();
    } elseif ($action == 'delete_account') {
        $id = $_POST['id'];
        $role = $_POST['role_filter'];
        $query = "DELETE FROM TaiKhoan WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$id]);
        header("Location: taikhoan.php?role=$role&success=deleted");
        exit();
    } elseif ($action == 'edit_account') {
        $id = $_POST['id'];
        $role = $_POST['role_filter'];
        $email = $_POST['email'];
        $soDienThoai = $_POST['soDienThoai'] ?? null;
        $lop = $_POST['lop'] ?? null;
        $boMon = $_POST['boMon'] ?? null;
        $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null;
        
        try {
            if ($password) {
                $query = "UPDATE TaiKhoan SET email = ?, soDienThoai = ?, lop = ?, boMon = ?, password = ? WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$email, $soDienThoai, $lop, $boMon, $password, $id]);
            } else {
                $query = "UPDATE TaiKhoan SET email = ?, soDienThoai = ?, lop = ?, boMon = ? WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$email, $soDienThoai, $lop, $boMon, $id]);
            }
            header("Location: taikhoan.php?role=$role&success=edited");
            exit();
        } catch(PDOException $e) {
            header("Location: taikhoan.php?role=$role&error=" . urlencode("Email đã tồn tại!"));
            exit();
        }
    }
}

$filter_role = isset($_GET['role']) ? (int)$_GET['role'] : 1;

$query = "SELECT * FROM TaiKhoan WHERE role = ? ORDER BY id DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$filter_role]);
$taiKhoans = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Quản lý Tài khoản</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i> Thêm Tài khoản
    </button>
</div>

<!-- Tabs cho filter role -->
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?= $filter_role == 1 ? 'active fw-bold' : '' ?>" href="taikhoan.php?role=1">Sinh viên</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter_role == 2 ? 'active fw-bold' : '' ?>" href="taikhoan.php?role=2">Giảng viên</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter_role == 3 ? 'active fw-bold' : '' ?>" href="taikhoan.php?role=3">Admin</a>
    </li>
</ul>

<?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle-fill me-2"></i> Thao tác thành công!
    </div>
<?php endif; ?>
<?php if(isset($_GET['error'])): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($_GET['error']) ?>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">SĐT</th>
                        <?php if($filter_role == 1): ?>
                            <th class="px-4 py-3">Lớp</th>
                        <?php elseif($filter_role == 2): ?>
                            <th class="px-4 py-3">Bộ môn</th>
                        <?php endif; ?>
                        <th class="px-4 py-3">Trạng thái</th>
                        <th class="px-4 py-3">Ngày tạo</th>
                        <th class="px-4 py-3 text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($taiKhoans) > 0): ?>
                        <?php foreach($taiKhoans as $tk): ?>
                            <tr>
                                <td class="px-4 py-3 fw-semibold">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-2 text-primary fw-bold" style="width: 35px; height: 35px;">
                                            <?= strtoupper(substr($tk['username'], 0, 1)) ?>
                                        </div>
                                        <?= htmlspecialchars($tk['username'] ?? '') ?>
                                    </div>
                                </td>
                                <td class="px-4 py-3"><?= htmlspecialchars($tk['email'] ?? '') ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($tk['soDienThoai'] ?? '') ?></td>
                                <?php if($filter_role == 1): ?>
                                    <td class="px-4 py-3"><?= htmlspecialchars($tk['lop'] ?? '') ?></td>
                                <?php elseif($filter_role == 2): ?>
                                    <td class="px-4 py-3"><?= htmlspecialchars($tk['boMon'] ?? '') ?></td>
                                <?php endif; ?>
                                <td class="px-4 py-3">
                                    <?php if($tk['status'] == 1): ?>
                                        <span class="badge badge-success">Hoạt động</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Đã khóa</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-muted small"><?= date('d/m/Y', strtotime($tk['createdAt'])) ?></td>
                                <td class="px-4 py-3 text-end text-nowrap">
                                    <?php if($tk['username'] != 'admin'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $tk['id'] ?>" title="Chỉnh sửa"><i class="bi bi-pencil-square"></i></button>
                                    <form method="POST" class="d-inline ms-1" onsubmit="return confirm('Thay đổi trạng thái tài khoản này?');">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="id" value="<?= $tk['id'] ?>">
                                        <input type="hidden" name="status" value="<?= $tk['status'] ?>">
                                        <input type="hidden" name="role_filter" value="<?= $filter_role ?>">
                                        <?php if($tk['status'] == 1): ?>
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Khóa"><i class="bi bi-lock-fill"></i></button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Mở khóa"><i class="bi bi-unlock-fill"></i></button>
                                        <?php endif; ?>
                                    </form>
                                    <form method="POST" class="d-inline ms-1" onsubmit="return confirm('Bạn có CHẮC CHẮN muốn xóa vĩnh viễn tài khoản này không? Mọi dữ liệu liên quan sẽ bị xóa theo!');">
                                        <input type="hidden" name="action" value="delete_account">
                                        <input type="hidden" name="id" value="<?= $tk['id'] ?>">
                                        <input type="hidden" name="role_filter" value="<?= $filter_role ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Xóa tài khoản"><i class="bi bi-trash-fill"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <!-- Modal Sửa -->
                            <?php if($tk['username'] != 'admin'): ?>
                            <div class="modal fade text-start" id="editModal<?= $tk['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Sửa Tài khoản: <?= htmlspecialchars($tk['username']) ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="action" value="edit_account">
                                                <input type="hidden" name="id" value="<?= $tk['id'] ?>">
                                                <input type="hidden" name="role_filter" value="<?= $filter_role ?>">
                                                
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Email</label>
                                                    <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($tk['email'] ?? '') ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Mật khẩu mới (Để trống nếu không đổi)</label>
                                                    <input type="password" class="form-control" name="password" placeholder="***">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Số điện thoại</label>
                                                    <input type="text" class="form-control" name="soDienThoai" value="<?= htmlspecialchars($tk['soDienThoai'] ?? '') ?>">
                                                </div>
                                                
                                                <?php if($filter_role == 1): ?>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Lớp</label>
                                                        <input type="text" class="form-control" name="lop" value="<?= htmlspecialchars($tk['lop'] ?? '') ?>">
                                                    </div>
                                                <?php elseif($filter_role == 2): ?>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Bộ môn</label>
                                                        <input type="text" class="form-control" name="boMon" value="<?= htmlspecialchars($tk['boMon'] ?? '') ?>">
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                                                <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Chưa có dữ liệu</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Thêm -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Thêm Tài khoản mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Vai trò</label>
                        <select class="form-select" name="role" id="roleSelect" required onchange="toggleFields()">
                            <option value="1" <?= $filter_role == 1 ? 'selected' : '' ?>>Sinh viên</option>
                            <option value="2" <?= $filter_role == 2 ? 'selected' : '' ?>>Giảng viên</option>
                            <option value="3" <?= $filter_role == 3 ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Username</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mật khẩu</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Số điện thoại</label>
                        <input type="text" class="form-control" name="soDienThoai">
                    </div>
                    
                    <div class="mb-3" id="lopField">
                        <label class="form-label fw-semibold">Lớp (Dành cho SV)</label>
                        <input type="text" class="form-control" name="lop" placeholder="VD: CNTT1">
                    </div>
                    
                    <div class="mb-3" id="boMonField" style="display:none;">
                        <label class="form-label fw-semibold">Bộ môn (Dành cho GV)</label>
                        <input type="text" class="form-control" name="boMon" placeholder="VD: Công nghệ phần mềm">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Tạo tài khoản</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleFields() {
    const role = document.getElementById('roleSelect').value;
    const lopField = document.getElementById('lopField');
    const boMonField = document.getElementById('boMonField');
    
    if (role == 1) {
        lopField.style.display = 'block';
        boMonField.style.display = 'none';
    } else if (role == 2) {
        lopField.style.display = 'none';
        boMonField.style.display = 'block';
    } else {
        lopField.style.display = 'none';
        boMonField.style.display = 'none';
    }
}
// Init fields on load
document.addEventListener('DOMContentLoaded', toggleFields);
</script>

<?php require_once '../includes/footer.php'; ?>
