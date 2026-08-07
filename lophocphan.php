<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$role = $_SESSION['role'];

if ($role != 3 && $role != 2) {
    header("Location: index.php");
    exit();
}

if ($role == 3) {


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'create') {
        $maLop = $_POST['maLop'];
        $tenLop = $_POST['tenLop'];
        $hocPhanID = $_POST['hocPhanID'];
        $taiKhoanID = $_POST['taiKhoanID']; // Giảng viên

        $query = "INSERT INTO LopHocPhan (maLop, tenLop, hocPhanID, taiKhoanID) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->execute([$maLop, $tenLop, $hocPhanID, $taiKhoanID]);
        header("Location: lophocphan.php?success=created");
        exit();
    } elseif ($action == 'delete') {
        $id = $_POST['id'];
        $query = "DELETE FROM LopHocPhan WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$id]);
        header("Location: lophocphan.php?success=deleted");
        exit();
    }
}

// List Lớp Học Phần
$query = "SELECT l.*, h.tenHocPhan, t.username as gv_name 
          FROM LopHocPhan l 
          JOIN HocPhan h ON l.hocPhanID = h.id 
          JOIN TaiKhoan t ON l.taiKhoanID = t.id 
          ORDER BY l.id DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$lopHocPhans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get dropdown data
$hocPhanStmt = $conn->query("SELECT id, tenHocPhan FROM HocPhan");
$hocPhanList = $hocPhanStmt->fetchAll(PDO::FETCH_ASSOC);

$gvStmt = $conn->query("SELECT id, username FROM TaiKhoan WHERE role = 2 AND status = 1");
$gvList = $gvStmt->fetchAll(PDO::FETCH_ASSOC);


} elseif ($role == 2) {

$gvID = $_SESSION['user_id'];

// Lấy danh sách lớp do GV này phụ trách
$query = "SELECT l.*, h.tenHocPhan, h.maHocPhan
          FROM LopHocPhan l 
          JOIN HocPhan h ON l.hocPhanID = h.id 
          WHERE l.taiKhoanID = ? 
          ORDER BY l.id DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$gvID]);
$lopHocPhans = $stmt->fetchAll(PDO::FETCH_ASSOC);


}

$is_root = true;
require_once 'includes/header.php';
?>

<?php if ($role == 3): ?>


<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Quản lý Lớp học phần</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i> Thêm Lớp học phần
    </button>
</div>

<?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle-fill me-2"></i> Thao tác thành công!
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Mã Lớp</th>
                        <th class="px-4 py-3">Tên Lớp</th>
                        <th class="px-4 py-3">Thuộc Học phần</th>
                        <th class="px-4 py-3">Giảng viên</th>
                        <th class="px-4 py-3 text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($lopHocPhans) > 0): ?>
                        <?php foreach($lopHocPhans as $lhp): ?>
                            <tr>
                                <td class="px-4 py-3">#<?= $lhp['id'] ?></td>
                                <td class="px-4 py-3 fw-semibold"><?= htmlspecialchars($lhp['maLop']) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($lhp['tenLop']) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($lhp['tenHocPhan']) ?></td>
                                <td class="px-4 py-3"><span class="badge badge-primary"><?= htmlspecialchars($lhp['gv_name']) ?></span></td>
                                <td class="px-4 py-3 text-end">
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xoá lớp này?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $lhp['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash3"></i></button>
                                    </form>
                                    <a href="danhsachlop.php?id=<?= $lhp['id'] ?>" class="btn btn-sm btn-info text-white"><i class="bi bi-people"></i> D/s SV</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">Chưa có dữ liệu</td></tr>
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
                    <h5 class="modal-title fw-bold">Thêm Lớp Học phần mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mã Lớp</label>
                        <input type="text" class="form-control" name="maLop" required placeholder="VD: COMP307_1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên Lớp</label>
                        <input type="text" class="form-control" name="tenLop" required placeholder="VD: Công nghệ Web - Lớp 1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Chọn Học phần</label>
                        <select class="form-select" name="hocPhanID" required>
                            <option value="">-- Chọn học phần --</option>
                            <?php foreach($hocPhanList as $hp): ?>
                                <option value="<?= $hp['id'] ?>"><?= htmlspecialchars($hp['tenHocPhan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phân công Giảng viên</label>
                        <select class="form-select" name="taiKhoanID" required>
                            <option value="">-- Chọn giảng viên --</option>
                            <?php foreach($gvList as $gv): ?>
                                <option value="<?= $gv['id'] ?>"><?= htmlspecialchars($gv['username']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>
</div>



<?php elseif ($role == 2): ?>


<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Lớp học phần phụ trách</h2>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="px-4 py-3">Mã Lớp</th>
                        <th class="px-4 py-3">Tên Lớp</th>
                        <th class="px-4 py-3">Học phần</th>
                        <th class="px-4 py-3 text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($lopHocPhans) > 0): ?>
                        <?php foreach($lopHocPhans as $lhp): ?>
                            <tr>
                                <td class="px-4 py-3 fw-semibold"><?= htmlspecialchars($lhp['maLop']) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($lhp['tenLop']) ?></td>
                                <td class="px-4 py-3">
                                    <span class="badge badge-info text-dark bg-light border"><?= htmlspecialchars($lhp['maHocPhan']) ?></span>
                                    <?= htmlspecialchars($lhp['tenHocPhan']) ?>
                                </td>
                                <td class="px-4 py-3 text-end">
                                    <a href="danhsachlop.php?id=<?= $lhp['id'] ?>" class="btn btn-sm btn-primary">
                                        <i class="bi bi-people"></i> Danh sách SV
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">Bạn chưa được phân công lớp học phần nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>



<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
