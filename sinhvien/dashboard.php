<?php
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 1) {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$svID = $_SESSION['user_id'];

// Lấy thông tin lớp học phần của sinh viên
$qLop = "SELECT l.id as lophocphan_id, l.maLop, l.tenLop, h.tenHocPhan 
         FROM DanhSachLop d
         JOIN LopHocPhan l ON d.lopHocPhanID = l.id
         JOIN HocPhan h ON l.hocPhanID = h.id
         WHERE d.taiKhoanID = ?";
$stmtLop = $conn->prepare($qLop);
$stmtLop->execute([$svID]); 
$lopList = $stmtLop->fetchAll(PDO::FETCH_ASSOC);
    
// Lấy thông tin nhóm của sinh viên (hiện tại)
$qNhom = "SELECT n.id, n.tenNhom, n.lopHocPhanID, tv.vaiTro 
          FROM ThanhVienNhom tv
          JOIN Nhom n ON tv.nhomID = n.id
          WHERE tv.taiKhoanID = ?";
$stmtNhom = $conn->prepare($qNhom);
$stmtNhom->execute([$svID]);
$nhomList = $stmtNhom->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Dashboard Sinh viên</h2>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card bg-primary text-white h-100 shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase fw-semibold mb-1 opacity-75">Lớp đang học</h6>
                        <h3 class="fw-bold mb-0"><?= count($lopList) ?></h3>
                    </div>
                    <div class="fs-1 opacity-50"><i class="bi bi-diagram-3"></i></div>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0 pt-0">
                <span class="text-white small fw-semibold">Các lớp học phần bạn đã tham gia</span>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card bg-success text-white h-100 shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase fw-semibold mb-1 opacity-75">Nhóm đã tham gia</h6>
                        <h3 class="fw-bold mb-0"><?= count($nhomList) ?></h3>
                    </div>
                    <div class="fs-1 opacity-50"><i class="bi bi-people"></i></div>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0 pt-0">
                <a href="nhom.php" class="text-white text-decoration-none small fw-semibold">Xem chi tiết <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h5 class="card-title mb-4">Lớp học phần của bạn</h5>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>Mã Lớp</th>
                        <th>Tên Lớp</th>
                        <th>Thuộc Học phần</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($lopList) > 0): ?>
                        <?php foreach($lopList as $lop): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($lop['maLop']) ?></td>
                                <td><?= htmlspecialchars($lop['tenLop']) ?></td>
                                <td><?= htmlspecialchars($lop['tenHocPhan']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3" class="text-center text-muted">Bạn chưa tham gia lớp học phần nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
