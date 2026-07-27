<?php
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 2) {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();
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

require_once '../includes/header.php';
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

<?php require_once '../includes/footer.php'; ?>
