<?php
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 2) {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$gvID = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action == 'create') {
        $tenDot = $_POST['tenDot'];
        $hocPhanID = $_POST['hocPhanID'];
        $ngayBatDau = $_POST['ngayBatDau'];
        $ngayKetThuc = $_POST['ngayKetThuc'];
        $soThanhVienMin = $_POST['soThanhVienMin'];
        $soThanhVienMax = $_POST['soThanhVienMax'];
        $choPhepDeXuat = isset($_POST['choPhepDeXuat']) ? 1 : 0;
        $lopHocPhans = $_POST['lopHocPhans'] ?? []; // Array of lopHocPhanID

        // Xác định trạng thái cơ bản dựa trên thời gian
        $now = date('Y-m-d H:i:s');
        $trangThai = 'SAP_DIEN_RA';
        if ($now >= $ngayBatDau && $now <= $ngayKetThuc) $trangThai = 'DANG_MO';
        elseif ($now > $ngayKetThuc) $trangThai = 'DA_DONG';

        $conn->beginTransaction();
        try {
            $query = "INSERT INTO DotDangKy (taiKhoanID, tenDot, hocPhanID, ngayBatDau, ngayKetThuc, soThanhVienMin, soThanhVienMax, choPhepDeXuat, trangThai) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->execute([$gvID, $tenDot, $hocPhanID, $ngayBatDau, $ngayKetThuc, $soThanhVienMin, $soThanhVienMax, $choPhepDeXuat, $trangThai]);
            $dotDangKyID = $conn->lastInsertId();

            // Insert classes for this dot
            if (!empty($lopHocPhans)) {
                $qLop = "INSERT INTO DotDangKy_LopHocPhan (dotDangKyID, lopHocPhanID) VALUES (?, ?)";
                $stmtLop = $conn->prepare($qLop);
                foreach ($lopHocPhans as $lopID) {
                    $stmtLop->execute([$dotDangKyID, $lopID]);
                }
            }
            $conn->commit();
            header("Location: dotdangky.php?success=created");
            exit();
        } catch(PDOException $e) {
            $conn->rollBack();
            die($e->getMessage());
        }
    } elseif ($action == 'delete') {
        $id = $_POST['id'];
        
        $conn->beginTransaction();
        try {
            // Lấy danh sách DeTaiDetail của đợt này để xóa
            $stmtDetails = $conn->prepare("SELECT v.detailID FROM DeTaiVersion v JOIN DeTai d ON v.deTaiID = d.id WHERE d.dotDangKyID = ?");
            $stmtDetails->execute([$id]);
            $details = $stmtDetails->fetchAll(PDO::FETCH_COLUMN);
            
            // Hủy khóa ngoại tạm thời nếu cần, hoặc gỡ currentVersionID trước khi xóa
            $conn->prepare("UPDATE DeTai SET currentVersionID = NULL WHERE dotDangKyID = ?")->execute([$id]);
            $conn->prepare("DELETE FROM DeTai WHERE dotDangKyID = ?")->execute([$id]);
            
            if (!empty($details)) {
                $placeholders = implode(',', array_fill(0, count($details), '?'));
                $conn->prepare("DELETE FROM DeTaiDetail WHERE id IN ($placeholders)")->execute($details);
            }
            
            $query = "DELETE FROM DotDangKy WHERE id = ? AND taiKhoanID = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$id, $gvID]);
            
            $conn->commit();
            header("Location: dotdangky.php?success=deleted");
            exit();
        } catch(PDOException $e) {
            $conn->rollBack();
            die($e->getMessage());
        }
    } elseif ($action == 'update_dot_limits') {
        $id = $_POST['id'];
        $min = $_POST['soThanhVienMin'];
        $max = $_POST['soThanhVienMax'];
        $conn->prepare("UPDATE DotDangKy SET soThanhVienMin = ?, soThanhVienMax = ? WHERE id = ? AND taiKhoanID = ?")->execute([$min, $max, $id, $gvID]);
        header("Location: dotdangky.php?success=limits_updated");
        exit();
    } elseif ($action == 'edit_dot') {
        $id = $_POST['id'];
        $tenDot = $_POST['tenDot'];
        $ngayBatDau = $_POST['ngayBatDau'];
        $ngayKetThuc = $_POST['ngayKetThuc'];
        // Tính lại trạng thái
        $now = date('Y-m-d H:i:s');
        $trangThai = 'SAP_DIEN_RA';
        if ($now >= $ngayBatDau && $now <= $ngayKetThuc) $trangThai = 'DANG_MO';
        elseif ($now > $ngayKetThuc) $trangThai = 'DA_DONG';

        $conn->prepare("UPDATE DotDangKy SET tenDot = ?, ngayBatDau = ?, ngayKetThuc = ?, trangThai = ? WHERE id = ? AND taiKhoanID = ?")->execute([$tenDot, $ngayBatDau, $ngayKetThuc, $trangThai, $id, $gvID]);
        header("Location: dotdangky.php?success=updated");
        exit();
    }
}

// Lấy danh sách đợt đăng ký của GV
$query = "SELECT d.*, h.tenHocPhan 
          FROM DotDangKy d
          JOIN HocPhan h ON d.hocPhanID = h.id
          WHERE d.taiKhoanID = ? ORDER BY d.id DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$gvID]);
$dotDangKys = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách học phần mà GV này có dạy để hiển thị trong form tạo
$qHP = "SELECT DISTINCT h.id, h.tenHocPhan FROM HocPhan h 
        JOIN LopHocPhan l ON h.id = l.hocPhanID 
        WHERE l.taiKhoanID = ?";
$stmtHP = $conn->prepare($qHP);
$stmtHP->execute([$gvID]);
$hocPhanGVList = $stmtHP->fetchAll(PDO::FETCH_ASSOC);

// Lấy tất cả lớp học phần của GV này
$qLop = "SELECT id, tenLop, hocPhanID FROM LopHocPhan WHERE taiKhoanID = ?";
$stmtLop = $conn->prepare($qLop);
$stmtLop->execute([$gvID]);
$lopGVList = $stmtLop->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Quản lý Đợt đăng ký</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i> Tạo Đợt đăng ký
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
                        <th class="px-4 py-3">Tên đợt</th>
                        <th class="px-4 py-3">Thuộc Học phần</th>
                        <th class="px-4 py-3">Thời gian</th>
                        <th class="px-4 py-3">Quy định nhóm</th>
                        <th class="px-4 py-3">Trạng thái</th>
                        <th class="px-4 py-3 text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($dotDangKys) > 0): ?>
                        <?php foreach($dotDangKys as $dot): ?>
                            <tr>
                                <td class="px-4 py-3 fw-semibold"><?= htmlspecialchars($dot['tenDot']) ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars($dot['tenHocPhan']) ?></td>
                                <td class="px-4 py-3 small">
                                    <div class="text-success"><i class="bi bi-play-circle me-1"></i><?= date('d/m/Y H:i', strtotime($dot['ngayBatDau'])) ?></div>
                                    <div class="text-danger"><i class="bi bi-stop-circle me-1"></i><?= date('d/m/Y H:i', strtotime($dot['ngayKetThuc'])) ?></div>
                                </td>
                                <td class="px-4 py-3 small">
                                    <form method="POST" class="d-flex align-items-center gap-1 mb-1">
                                        <input type="hidden" name="action" value="update_dot_limits">
                                        <input type="hidden" name="id" value="<?= $dot['id'] ?>">
                                        TV: 
                                        <input type="number" name="soThanhVienMin" value="<?= $dot['soThanhVienMin'] ?>" min="1" class="form-control form-control-sm px-1 py-0 text-center" style="width: 45px;" required>
                                        - 
                                        <input type="number" name="soThanhVienMax" value="<?= $dot['soThanhVienMax'] ?>" min="1" class="form-control form-control-sm px-1 py-0 text-center" style="width: 45px;" required>
                                        <button type="submit" class="btn btn-sm btn-light p-0 px-1 border" title="Lưu giới hạn"><i class="bi bi-check2 text-success"></i></button>
                                    </form>
                                    Đề xuất: <?= $dot['choPhepDeXuat'] ? '<span class="text-success"><i class="bi bi-check"></i> Có</span>' : '<span class="text-danger"><i class="bi bi-x"></i> Không</span>' ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php
                                    $now = date('Y-m-d H:i:s');
                                    if ($now < $dot['ngayBatDau']) {
                                        echo '<span class="badge badge-warning">Sắp diễn ra</span>';
                                    } elseif ($now > $dot['ngayKetThuc']) {
                                        echo '<span class="badge badge-danger">Đã đóng</span>';
                                    } else {
                                        echo '<span class="badge badge-success">Đang mở</span>';
                                    }
                                    ?>
                                </td>
                                <td class="px-4 py-3 text-end text-nowrap">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $dot['id'] ?>"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xoá đợt này?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $dot['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </td>
                            </tr>
                            
                            <!-- Modal Sửa -->
                            <div class="modal fade" id="editModal<?= $dot['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Sửa Đợt đăng ký</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="action" value="edit_dot">
                                                <input type="hidden" name="id" value="<?= $dot['id'] ?>">
                                                
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Tên đợt đăng ký</label>
                                                    <input type="text" class="form-control" name="tenDot" value="<?= htmlspecialchars($dot['tenDot']) ?>" required>
                                                </div>
                                                
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label fw-semibold">Thời gian bắt đầu</label>
                                                        <input type="datetime-local" class="form-control" name="ngayBatDau" value="<?= date('Y-m-d\TH:i', strtotime($dot['ngayBatDau'])) ?>" required>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label fw-semibold">Thời gian kết thúc</label>
                                                        <input type="datetime-local" class="form-control" name="ngayKetThuc" value="<?= date('Y-m-d\TH:i', strtotime($dot['ngayKetThuc'])) ?>" required>
                                                    </div>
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

                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">Chưa có đợt đăng ký nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Thêm -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tạo Đợt đăng ký đề tài</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên đợt đăng ký</label>
                        <input type="text" class="form-control" name="tenDot" required placeholder="VD: Đợt đăng ký Đồ án Web HK1 2026-2027">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Chọn Học phần</label>
                        <select class="form-select" name="hocPhanID" id="hocPhanSelect" required onchange="filterClasses()">
                            <option value="">-- Chọn học phần --</option>
                            <?php foreach($hocPhanGVList as $hp): ?>
                                <option value="<?= $hp['id'] ?>"><?= htmlspecialchars($hp['tenHocPhan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Áp dụng cho các Lớp học phần</label>
                        <div class="border rounded p-3 bg-light" id="lopContainer">
                            <p class="text-muted small mb-0">Vui lòng chọn Học phần trước.</p>
                            <?php foreach($lopGVList as $lop): ?>
                                <div class="form-check lop-item" data-hp="<?= $lop['hocPhanID'] ?>" style="display:none;">
                                    <input class="form-check-input" type="checkbox" name="lopHocPhans[]" value="<?= $lop['id'] ?>" id="lop_<?= $lop['id'] ?>">
                                    <label class="form-check-label" for="lop_<?= $lop['id'] ?>">
                                        <?= htmlspecialchars($lop['tenLop']) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Thời gian bắt đầu</label>
                            <input type="datetime-local" class="form-control" name="ngayBatDau" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Thời gian kết thúc</label>
                            <input type="datetime-local" class="form-control" name="ngayKetThuc" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Số TV tối thiểu / nhóm</label>
                            <input type="number" class="form-control" name="soThanhVienMin" value="1" min="1" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Số TV tối đa / nhóm</label>
                            <input type="number" class="form-control" name="soThanhVienMax" value="5" min="1" required>
                        </div>
                    </div>

                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="choPhepDeXuat" name="choPhepDeXuat" checked>
                        <label class="form-check-label fw-semibold" for="choPhepDeXuat">Cho phép sinh viên tự đề xuất đề tài</label>
                        <div class="form-text">Nếu bỏ chọn, sinh viên chỉ được phép đăng ký các đề tài do Giảng viên tạo sẵn.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Tạo Đợt</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function filterClasses() {
    const hpID = document.getElementById('hocPhanSelect').value;
    const items = document.querySelectorAll('.lop-item');
    let count = 0;
    
    items.forEach(item => {
        if (item.getAttribute('data-hp') == hpID) {
            item.style.display = 'block';
            count++;
        } else {
            item.style.display = 'none';
            // Uncheck if hidden
            item.querySelector('input').checked = false;
        }
    });

    const msg = document.querySelector('#lopContainer p');
    if (hpID === '') {
        msg.style.display = 'block';
    } else if (count === 0) {
        msg.style.display = 'block';
        msg.innerHTML = 'Không có lớp học phần nào thuộc học phần này.';
    } else {
        msg.style.display = 'none';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
