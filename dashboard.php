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

if ($role == 3) {
    // Admin logic
    $stmt1 = $conn->query("SELECT COUNT(*) as total FROM LopHocPhan");
    $countLop = $stmt1->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt2 = $conn->query("SELECT COUNT(*) as total FROM HocPhan");
    $countHP = $stmt2->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt3 = $conn->query("SELECT COUNT(*) as total FROM TaiKhoan WHERE role = 2");
    $countGV = $stmt3->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt4 = $conn->query("SELECT COUNT(*) as total FROM TaiKhoan WHERE role = 1");
    $countSV = $stmt4->fetch(PDO::FETCH_ASSOC)['total'];
} elseif ($role == 2) {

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
} elseif ($role == 1) {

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
}

$is_root = true;
require_once 'includes/header.php';
?>

<?php if ($role == 3): ?>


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



<?php elseif ($role == 2): ?>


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



<?php elseif ($role == 1): ?>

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
                        <?php if (count($lopList) > 0): ?>
                            <?php foreach ($lopList as $lop): ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($lop['maLop']) ?></td>
                                    <td><?= htmlspecialchars($lop['tenLop']) ?></td>
                                    <td><?= htmlspecialchars($lop['tenHocPhan']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted">Bạn chưa tham gia lớp học phần nào.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>



<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>