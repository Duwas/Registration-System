<?php
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 3) {
    header("Location: ../index.php");
    exit();
}
require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Dashboard Admin</h2>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white h-100 shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase fw-semibold mb-1 opacity-75">Học phần</h6>
                        <h3 class="fw-bold mb-0">12</h3>
                    </div>
                    <div class="fs-1 opacity-50"><i class="bi bi-journal-bookmark"></i></div>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0 pt-0">
                <a href="hocphan.php" class="text-white text-decoration-none small fw-semibold">Quản lý <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-success text-white h-100 shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase fw-semibold mb-1 opacity-75">Lớp học phần</h6>
                        <h3 class="fw-bold mb-0">24</h3>
                    </div>
                    <div class="fs-1 opacity-50"><i class="bi bi-diagram-3"></i></div>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0 pt-0">
                <a href="lophocphan.php" class="text-white text-decoration-none small fw-semibold">Quản lý <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-warning text-white h-100 shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase fw-semibold mb-1 opacity-75">Giảng viên</h6>
                        <h3 class="fw-bold mb-0">15</h3>
                    </div>
                    <div class="fs-1 opacity-50"><i class="bi bi-person-workspace"></i></div>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0 pt-0">
                <a href="taikhoan.php?role=2" class="text-white text-decoration-none small fw-semibold">Quản lý <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-info text-white h-100 shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase fw-semibold mb-1 opacity-75">Sinh viên</h6>
                        <h3 class="fw-bold mb-0">150</h3>
                    </div>
                    <div class="fs-1 opacity-50"><i class="bi bi-people"></i></div>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0 pt-0">
                <a href="taikhoan.php?role=1" class="text-white text-decoration-none small fw-semibold">Quản lý <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h5 class="card-title mb-4">Chào mừng đến với Trang quản trị</h5>
        <p>Hệ thống Quản lý Đăng ký đề tài dành cho Ban quản trị. Tại đây bạn có thể:</p>
        <ul>
            <li>Quản lý danh sách Học phần và Lớp học phần.</li>
            <li>Tạo và quản lý tài khoản cho Giảng viên, Sinh viên.</li>
            <li>Phân công Giảng viên phụ trách Lớp học phần, thêm Sinh viên vào Lớp học phần.</li>
        </ul>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
