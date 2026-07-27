<?php
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 2) {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();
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

require_once '../includes/header.php';
?>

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

<?php require_once '../includes/footer.php'; ?>
