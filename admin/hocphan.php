<?php
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 3) {
    header("Location: ../index.php");
    exit();
}

// Khởi tạo DB
$db = new Database();
$conn = $db->getConnection();

// Xử lý Form Submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'create') {
        $maHocPhan = $_POST['maHocPhan'];
        $tenHocPhan = $_POST['tenHocPhan'];
        $hocKy = $_POST['hocKy'];
        $namHoc = $_POST['namHoc'];

        $query = "INSERT INTO HocPhan (maHocPhan, tenHocPhan, hocKy, namHoc) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->execute([$maHocPhan, $tenHocPhan, $hocKy, $namHoc]);
        header("Location: hocphan.php?success=created");
        exit();
    } elseif ($action == 'delete') {
        $id = $_POST['id'];
        $query = "DELETE FROM HocPhan WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$id]);
        header("Location: hocphan.php?success=deleted");
        exit();
    }
}

// Lấy danh sách học phần
$query = "SELECT * FROM HocPhan ORDER BY id DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$hocPhans = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Quản lý Học phần</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i> Thêm Học phần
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
                        <th class="px-4 py-3">Mã HP</th>
                        <th class="px-4 py-3">Tên Học phần</th>
                        <th class="px-4 py-3">Học kỳ</th>
                        <th class="px-4 py-3">Năm học</th>
                        <th class="px-4 py-3 text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($hocPhans) > 0): ?>
                        <?php foreach($hocPhans as $hp): ?>
                            <tr>
                                <td class="px-4 py-3">#<?= $hp['id'] ?></td>
                                <td class="px-4 py-3 fw-semibold"><?= htmlspecialchars($hp['maHocPhan']) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($hp['tenHocPhan']) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($hp['hocKy']) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($hp['namHoc']) ?></td>
                                <td class="px-4 py-3 text-end">
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xoá học phần này?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $hp['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash3"></i></button>
                                    </form>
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

<!-- Modal Thêm Học Phần -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Thêm Học phần mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mã Học phần</label>
                        <input type="text" class="form-control" name="maHocPhan" required placeholder="VD: COMP307">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên Học phần</label>
                        <input type="text" class="form-control" name="tenHocPhan" required placeholder="VD: Công nghệ Web">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Học kỳ</label>
                        <select class="form-select" name="hocKy">
                            <option value="1">Học kỳ 1</option>
                            <option value="2">Học kỳ 2</option>
                            <option value="3">Học kỳ Hè</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Năm học</label>
                        <input type="text" class="form-control" name="namHoc" required placeholder="VD: 2026-2027">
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

<?php require_once '../includes/footer.php'; ?>
