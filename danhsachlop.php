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


$lopHocPhanID = $_GET['id'] ?? null;
if (!$lopHocPhanID) die("Missing ID");

// Lấy thông tin lớp
$stmt = $conn->prepare("SELECT * FROM LopHocPhan WHERE id = ?");
$stmt->execute([$lopHocPhanID]);
$lopInfo = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action == 'add_sv') {
        $svIDs = $_POST['sv_ids'] ?? [];
        
        $stmtHP = $conn->prepare("SELECT hocPhanID FROM LopHocPhan WHERE id = ?");
        $stmtHP->execute([$lopHocPhanID]);
        $currHocPhanID = $stmtHP->fetchColumn();

        foreach ($svIDs as $svID) {
            try {
                // Kiểm tra xem sinh viên đã học lớp khác của cùng Học phần này chưa
                $checkStmt = $conn->prepare("SELECT COUNT(*) FROM DanhSachLop d JOIN LopHocPhan l ON d.lopHocPhanID = l.id WHERE d.taiKhoanID = ? AND l.hocPhanID = ?");
                $checkStmt->execute([$svID, $currHocPhanID]);
                if ($checkStmt->fetchColumn() == 0) {
                    $query = "INSERT INTO DanhSachLop (lopHocPhanID, taiKhoanID) VALUES (?, ?)";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$lopHocPhanID, $svID]);
                }
            } catch (PDOException $e) {
                // Bỏ qua lỗi trùng lặp (đã xử lý ở UI)
            }
        }
        header("Location: danhsachlop.php?id=$lopHocPhanID&success=added");
        exit();
    } elseif ($action == 'remove_sv') {
        $id = $_POST['id'];
        
        // Find student ID and class ID
        $stmtInfo = $conn->prepare("SELECT taiKhoanID, lopHocPhanID FROM DanhSachLop WHERE id = ?");
        $stmtInfo->execute([$id]);
        $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);
        
        if ($info) {
            $svID = $info['taiKhoanID'];
            $lopID = $info['lopHocPhanID'];
            
            // Nếu là trưởng nhóm, xoá luôn nhóm (cascade sẽ lo phần còn lại)
            $conn->prepare("DELETE FROM Nhom WHERE truongNhomID = ? AND lopHocPhanID = ?")->execute([$svID, $lopID]);
            
            // Xoá khỏi các nhóm khác trong lớp này với tư cách thành viên
            $conn->prepare("DELETE FROM ThanhVienNhom WHERE taiKhoanID = ? AND nhomID IN (SELECT id FROM Nhom WHERE lopHocPhanID = ?)")->execute([$svID, $lopID]);
            
            // Xóa lời mời, đơn xin vào nhóm liên quan đến sinh viên này trong lớp này
            $conn->prepare("DELETE FROM LoiMoiNhom WHERE taiKhoanID = ? AND nhomID IN (SELECT id FROM Nhom WHERE lopHocPhanID = ?)")->execute([$svID, $lopID]);
            $conn->prepare("DELETE FROM DonXinVaoNhom WHERE taiKhoanID = ? AND nhomID IN (SELECT id FROM Nhom WHERE lopHocPhanID = ?)")->execute([$svID, $lopID]);

            // Cuối cùng xoá khỏi DanhSachLop
            $query = "DELETE FROM DanhSachLop WHERE id = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$id]);
        }
        
        header("Location: danhsachlop.php?id=$lopHocPhanID&success=removed");
        exit();
    }
}

// Danh sách SV trong lớp
$query = "SELECT d.id as danhsach_id, t.id as sv_id, t.username, t.lop 
          FROM DanhSachLop d 
          JOIN TaiKhoan t ON d.taiKhoanID = t.id 
          WHERE d.lopHocPhanID = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$lopHocPhanID]);
$danhSachSV = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách tất cả SV chưa có trong Lớp nào thuộc Học phần này
$queryAll = "SELECT id, username, lop FROM TaiKhoan 
             WHERE role = 1 AND status = 1 AND id NOT IN (
                 SELECT d.taiKhoanID FROM DanhSachLop d
                 JOIN LopHocPhan l ON d.lopHocPhanID = l.id
                 WHERE l.hocPhanID = (SELECT hocPhanID FROM LopHocPhan WHERE id = ?)
             )";
$stmtAll = $conn->prepare($queryAll);
$stmtAll->execute([$lopHocPhanID]);
$danhSachSVPotential = $stmtAll->fetchAll(PDO::FETCH_ASSOC);


} elseif ($role == 2) {

$gvID = $_SESSION['user_id'];

$lopHocPhanID = $_GET['id'] ?? null;
if (!$lopHocPhanID) die("Missing ID");

// Kiểm tra quyền
$stmt = $conn->prepare("SELECT * FROM LopHocPhan WHERE id = ? AND taiKhoanID = ?");
$stmt->execute([$lopHocPhanID, $gvID]);
$lopInfo = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$lopInfo) die("Unauthorized");

// Danh sách SV trong lớp
$query = "SELECT t.id as sv_id, t.username, t.lop, t.email
          FROM DanhSachLop d 
          JOIN TaiKhoan t ON d.taiKhoanID = t.id 
          WHERE d.lopHocPhanID = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$lopHocPhanID]);
$danhSachSV = $stmt->fetchAll(PDO::FETCH_ASSOC);


}

$is_root = true;
require_once 'includes/header.php';
?>

<?php if ($role == 3): ?>

?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="lophocphan.php" class="btn btn-light btn-sm mb-2"><i class="bi bi-arrow-left"></i> Quay lại</a>
        <h2 class="fw-bold mb-0">Danh sách Sinh viên: <?= htmlspecialchars($lopInfo['maLop']) ?></h2>
        <p class="text-muted"><?= htmlspecialchars($lopInfo['tenLop']) ?></p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-person-plus me-1"></i> Thêm Sinh viên vào lớp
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
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Lớp danh nghĩa</th>
                        <th class="px-4 py-3 text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($danhSachSV) > 0): ?>
                        <?php foreach($danhSachSV as $sv): ?>
                            <tr>
                                <td class="px-4 py-3 fw-semibold">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-2 text-primary fw-bold" style="width: 35px; height: 35px;">
                                            <?= strtoupper(substr($sv['username'], 0, 1)) ?>
                                        </div>
                                        <?= htmlspecialchars($sv['username']) ?>
                                    </div>
                                </td>
                                <td class="px-4 py-3"><?= htmlspecialchars($sv['lop']) ?></td>
                                <td class="px-4 py-3 text-end">
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xoá sinh viên này khỏi lớp?');">
                                        <input type="hidden" name="action" value="remove_sv">
                                        <input type="hidden" name="id" value="<?= $sv['danhsach_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3" class="text-center py-4 text-muted">Lớp này chưa có sinh viên nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Thêm Sinh viên -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Chọn sinh viên thêm vào lớp</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="max-height: 400px; overflow-y: auto;">
                    <input type="hidden" name="action" value="add_sv">
                    
                    <table class="table table-sm table-hover">
                        <thead class="sticky-top bg-white">
                            <tr>
                                <th style="width: 50px;"><input type="checkbox" id="selectAll" class="form-check-input"></th>
                                <th>Username</th>
                                <th>Lớp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($danhSachSVPotential as $psv): ?>
                            <tr>
                                <td><input type="checkbox" name="sv_ids[]" value="<?= $psv['id'] ?>" class="form-check-input sv-check"></td>
                                <td><?= htmlspecialchars($psv['username']) ?></td>
                                <td><?= htmlspecialchars($psv['lop']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Thêm các sinh viên đã chọn</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('selectAll').addEventListener('change', function(e) {
    var checkboxes = document.querySelectorAll('.sv-check');
    for (var i = 0; i < checkboxes.length; i++) {
        checkboxes[i].checked = e.target.checked;
    }
});
</script>



<?php elseif ($role == 2): ?>

?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="lophocphan.php" class="btn btn-light btn-sm mb-2"><i class="bi bi-arrow-left"></i> Quay lại</a>
        <h2 class="fw-bold mb-0">Danh sách Sinh viên: <?= htmlspecialchars($lopInfo['maLop']) ?></h2>
        <p class="text-muted"><?= htmlspecialchars($lopInfo['tenLop']) ?></p>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Lớp danh nghĩa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($danhSachSV) > 0): ?>
                        <?php foreach($danhSachSV as $sv): ?>
                            <tr>
                                <td class="px-4 py-3 fw-semibold">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-2 text-primary fw-bold" style="width: 35px; height: 35px;">
                                            <?= strtoupper(substr($sv['username'], 0, 1)) ?>
                                        </div>
                                        <?= htmlspecialchars($sv['username']) ?>
                                    </div>
                                </td>
                                <td class="px-4 py-3"><?= htmlspecialchars($sv['email']) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($sv['lop']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3" class="text-center py-4 text-muted">Lớp này chưa có sinh viên nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>



<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
