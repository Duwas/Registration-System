<?php
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 2) {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$gvID = $_SESSION['user_id'];

// Count Lớp phụ trách
$stmt1 = $conn->prepare("SELECT COUNT(*) as total FROM LopHocPhan WHERE taiKhoanID = ?");
$stmt1->execute([$gvID]);
$countLop = $stmt1->fetch(PDO::FETCH_ASSOC)['total'];

// Count Đợt đăng ký
$stmt2 = $conn->prepare("SELECT COUNT(*) as total FROM DotDangKy WHERE taiKhoanID = ?");
$stmt2->execute([$gvID]);
$countDot = $stmt2->fetch(PDO::FETCH_ASSOC)['total'];

// Count Đề tài chờ duyệt
$stmt3 = $conn->prepare("
    SELECT COUNT(*) as total 
    FROM DeTai d
    JOIN DeTaiVersion v ON d.currentVersionID = v.id
    JOIN DeTaiDetail dt ON v.detailID = dt.id
    WHERE d.taiKhoanID = ? AND d.loaiDeTai = 'DE_XUAT' AND dt.trangThai = 'CHO_DUYET'
");
$stmt3->execute([$gvID]);
$countChoDuyet = $stmt3->fetch(PDO::FETCH_ASSOC)['total'];

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Dashboard Giảng viên</h2>
</div>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card bg-primary text-white h-100 shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase fw-semibold mb-1 opacity-75">Lớp đang phụ trách</h6>
                        <h3 class="fw-bold mb-0"><?= $countLop ?></h3>
                    </div>
                    <div class="fs-1 opacity-50"><i class="bi bi-diagram-3"></i></div>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0 pt-0">
                <a href="lophocphan.php" class="text-white text-decoration-none small fw-semibold">Xem chi tiết <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card bg-success text-white h-100 shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase fw-semibold mb-1 opacity-75">Đợt đăng ký đã tạo</h6>
                        <h3 class="fw-bold mb-0"><?= $countDot ?></h3>
                    </div>
                    <div class="fs-1 opacity-50"><i class="bi bi-calendar-event"></i></div>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0 pt-0">
                <a href="dotdangky.php" class="text-white text-decoration-none small fw-semibold">Xem chi tiết <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card bg-warning text-white h-100 shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase fw-semibold mb-1 opacity-75">Đề tài Sinh viên chờ duyệt</h6>
                        <h3 class="fw-bold mb-0"><?= $countChoDuyet ?></h3>
                    </div>
                    <div class="fs-1 opacity-50"><i class="bi bi-file-earmark-text"></i></div>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0 pt-0">
                <a href="detai.php?type=de_xuat" class="text-white text-decoration-none small fw-semibold">Duyệt ngay <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h5 class="card-title mb-4">Chào mừng đến với Hệ thống dành cho Giảng viên</h5>
        <p>Tại đây bạn có thể:</p>
        <ul>
            <li>Xem danh sách lớp học phần mình đang phụ trách, xem danh sách sinh viên.</li>
            <li>Tạo các đợt đăng ký đề tài cho từng lớp.</li>
            <li>Đăng đề tài của Giảng viên để sinh viên chọn, hoặc xét duyệt đề xuất đề tài từ sinh viên.</li>
        </ul>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
