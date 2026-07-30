<?php
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 1) {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$svID = $_SESSION['user_id'];

// Lấy danh sách các nhóm mà SV này làm TRƯỞNG NHÓM
$qGroups = "SELECT n.id, n.tenNhom, n.lopHocPhanID, l.tenLop, h.id as hocPhanID, h.tenHocPhan, 
                   (SELECT COUNT(*) FROM ThanhVienNhom WHERE nhomID = n.id) as currentMembers
            FROM Nhom n
            JOIN LopHocPhan l ON n.lopHocPhanID = l.id
            JOIN HocPhan h ON l.hocPhanID = h.id
            WHERE n.truongNhomID = ?";
$stmtG = $conn->prepare($qGroups);
$stmtG->execute([$svID]);
$myLeaderGroups = $stmtG->fetchAll(PDO::FETCH_ASSOC);

$selectedNhomID = $_GET['nhom_id'] ?? null;
$activeGroup = null;
$activeDot = null;
$deTaiList = [];
$myRegistration = null;
$versionHistory = [];

if ($selectedNhomID) {
    // Lấy thông tin nhóm đang chọn
    foreach ($myLeaderGroups as $g) {
        if ($g['id'] == $selectedNhomID) {
            $activeGroup = $g;
            break;
        }
    }

    if ($activeGroup) {
        // Kiểm tra xem nhóm này đã đăng ký đề tài nào chưa
        $qReg = "SELECT dk.id as dangky_id, dk.trangThai as dk_trangThai, dk.deTaiID, dt.tenDeTai, dt.moTa, dt.lyDoDeXuat, dt.trangThai as detail_trangThai, dt.phanHoiGV, d.loaiDeTai
                 FROM DangKyDeTai dk
                 JOIN DeTai d ON dk.deTaiID = d.id
                 JOIN DeTaiVersion v ON d.currentVersionID = v.id
                 JOIN DeTaiDetail dt ON v.detailID = dt.id
                 WHERE dk.nhomID = ?";
        $stmtReg = $conn->prepare($qReg);
        $stmtReg->execute([$selectedNhomID]);
        $myRegistration = $stmtReg->fetch(PDO::FETCH_ASSOC);

        if ($myRegistration) {
            $qHist = "SELECT v.version, dt.tenDeTai, dt.moTa, dt.lyDoDeXuat, dt.trangThai, dt.phanHoiGV, v.createdAt
                      FROM DeTaiVersion v
                      JOIN DeTaiDetail dt ON v.detailID = dt.id
                      WHERE v.deTaiID = ?
                      ORDER BY v.version DESC";
            $stmtHist = $conn->prepare($qHist);
            $stmtHist->execute([$myRegistration['deTaiID']]);
            $versionHistory = $stmtHist->fetchAll(PDO::FETCH_ASSOC);
        }

        // Tìm đợt đăng ký đang mở cho lớp này
        $qDot = "SELECT d.* 
                 FROM DotDangKy d
                 JOIN DotDangKy_LopHocPhan dl ON d.id = dl.dotDangKyID
                 WHERE dl.lopHocPhanID = ? AND d.trangThai = 'DANG_MO'
                 LIMIT 1";
        $stmtDot = $conn->prepare($qDot);
        $stmtDot->execute([$activeGroup['lopHocPhanID']]);
        $activeDot = $stmtDot->fetch(PDO::FETCH_ASSOC);

        if ($activeDot && !$myRegistration) {
            // Lấy danh sách đề tài GV
            $qDT = "SELECT d.id, dt.tenDeTai, dt.moTa, dt.maxGroup, dt.currentGroup 
                    FROM DeTai d
                    JOIN DeTaiVersion v ON d.currentVersionID = v.id
                    JOIN DeTaiDetail dt ON v.detailID = dt.id
                    WHERE d.dotDangKyID = ? AND d.loaiDeTai = 'GIANG_VIEN' AND dt.trangThai = 'DA_DUYET'";
            $stmtDT = $conn->prepare($qDT);
            $stmtDT->execute([$activeDot['id']]);
            $deTaiList = $stmtDT->fetchAll(PDO::FETCH_ASSOC);
        }

        // Xử lý POST (Đăng ký / Đề xuất / Sửa đề xuất)
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && $activeDot) {
            $action = $_POST['action'] ?? '';
            
            if (!$myRegistration) {
                // Kiểm tra số lượng thành viên nhóm
                if ($activeGroup['currentMembers'] < $activeDot['soThanhVienMin'] || $activeGroup['currentMembers'] > $activeDot['soThanhVienMax']) {
                    header("Location: detai.php?nhom_id=$selectedNhomID&error=invalid_members");
                    exit();
                }

                if ($action == 'register_gv') {
                    $deTaiID = $_POST['deTaiID'];
                    
                    $conn->beginTransaction();
                    try {
                        // Update currentGroup
                        $conn->prepare("UPDATE DeTaiDetail SET currentGroup = currentGroup + 1 WHERE id IN (SELECT detailID FROM DeTaiVersion WHERE deTaiID = ?)")->execute([$deTaiID]);
                        // Insert DangKyDeTai
                        $conn->prepare("INSERT INTO DangKyDeTai (nhomID, deTaiID, trangThai) VALUES (?, ?, 'DA_DUYET')")->execute([$selectedNhomID, $deTaiID]);
                        
                        $conn->commit();
                        header("Location: detai.php?nhom_id=$selectedNhomID&success=registered");
                        exit();
                    } catch(Exception $e) {
                        $conn->rollBack();
                    }
                } elseif ($action == 'propose') {
                    if (!$activeDot['choPhepDeXuat']) die("Unauthorized");
                    
                    $tenDeTai = $_POST['tenDeTai'];
                    $lyDoDeXuat = $_POST['lyDoDeXuat'];
                    $moTa = $_POST['moTa'];

                    $conn->beginTransaction();
                    try {
                        // Insert DeTaiDetail
                        $qDetail = "INSERT INTO DeTaiDetail (tenDeTai, hocPhanID, moTa, lyDoDeXuat, trangThai, maxGroup, currentGroup) VALUES (?, ?, ?, ?, 'CHO_DUYET', 1, 1)";
                        $stmtD = $conn->prepare($qDetail);
                        $stmtD->execute([$tenDeTai, $activeGroup['hocPhanID'], $moTa, $lyDoDeXuat]);
                        $detailID = $conn->lastInsertId();

                        // Insert DeTai
                        $qDeTai = "INSERT INTO DeTai (taiKhoanID, loaiDeTai, dotDangKyID, createdBy) VALUES (?, 'DE_XUAT', ?, ?)";
                        $stmtDT = $conn->prepare($qDeTai);
                        $stmtDT->execute([$activeDot['taiKhoanID'], $activeDot['id'], $svID]);
                        $deTaiID = $conn->lastInsertId();

                        // Insert Version
                        $qVer = "INSERT INTO DeTaiVersion (deTaiID, version, detailID) VALUES (?, 1, ?)";
                        $conn->prepare($qVer)->execute([$deTaiID, $detailID]);
                        $verID = $conn->lastInsertId();

                        // Update DeTai currentVersion
                        $conn->prepare("UPDATE DeTai SET currentVersionID = ? WHERE id = ?")->execute([$verID, $deTaiID]);

                        // Insert DangKyDeTai (CHO_DUYET)
                        $conn->prepare("INSERT INTO DangKyDeTai (nhomID, deTaiID, trangThai) VALUES (?, ?, 'CHO_DUYET')")->execute([$selectedNhomID, $deTaiID]);

                        $conn->commit();
                        header("Location: detai.php?nhom_id=$selectedNhomID&success=proposed");
                        exit();
                    } catch(Exception $e) {
                        $conn->rollBack();
                    }
                }
            } elseif ($myRegistration && $myRegistration['detail_trangThai'] == 'TU_CHOI' && $action == 'edit_proposal') {
                $deTaiID = $myRegistration['deTaiID'];
                $tenDeTai = $_POST['tenDeTai'];
                $lyDoDeXuat = $_POST['lyDoDeXuat'];
                $moTa = $_POST['moTa'];

                $conn->beginTransaction();
                try {
                    // Find max version
                    $stmtV = $conn->prepare("SELECT MAX(version) as maxV FROM DeTaiVersion WHERE deTaiID = ?");
                    $stmtV->execute([$deTaiID]);
                    $maxV = $stmtV->fetch(PDO::FETCH_ASSOC)['maxV'] + 1;

                    // Insert new DeTaiDetail
                    $qDetail = "INSERT INTO DeTaiDetail (tenDeTai, hocPhanID, moTa, lyDoDeXuat, trangThai, maxGroup, currentGroup) VALUES (?, ?, ?, ?, 'CHO_DUYET', 1, 1)";
                    $stmtD = $conn->prepare($qDetail);
                    $stmtD->execute([$tenDeTai, $activeGroup['hocPhanID'], $moTa, $lyDoDeXuat]);
                    $detailID = $conn->lastInsertId();

                    // Insert new DeTaiVersion
                    $qVer = "INSERT INTO DeTaiVersion (deTaiID, version, detailID) VALUES (?, ?, ?)";
                    $conn->prepare($qVer)->execute([$deTaiID, $maxV, $detailID]);
                    $verID = $conn->lastInsertId();

                    // Update DeTai currentVersion
                    $conn->prepare("UPDATE DeTai SET currentVersionID = ? WHERE id = ?")->execute([$verID, $deTaiID]);

                    // Update DangKyDeTai status back to CHO_DUYET
                    $conn->prepare("UPDATE DangKyDeTai SET trangThai = 'CHO_DUYET' WHERE nhomID = ? AND deTaiID = ?")->execute([$selectedNhomID, $deTaiID]);

                    $conn->commit();
                    header("Location: detai.php?nhom_id=$selectedNhomID&success=proposed_edited");
                    exit();
                } catch(Exception $e) {
                    $conn->rollBack();
                }
            } elseif ($myRegistration && $action == 'cancel_registration') {
                $deTaiID = $myRegistration['deTaiID'];
                $conn->beginTransaction();
                try {
                    if ($myRegistration['loaiDeTai'] == 'GIANG_VIEN') {
                        $conn->prepare("UPDATE DeTaiDetail SET currentGroup = currentGroup - 1 WHERE id IN (SELECT detailID FROM DeTaiVersion WHERE deTaiID = ?)")->execute([$deTaiID]);
                    } else {
                        // Xóa đề xuất (DeTai, DeTaiVersion, detail có mồ côi thì kệ hoặc có trigger, ở đây chỉ xóa DeTai)
                        $conn->prepare("UPDATE DeTai SET currentVersionID = NULL WHERE id = ?")->execute([$deTaiID]);
                        $conn->prepare("DELETE FROM DeTaiVersion WHERE deTaiID = ?")->execute([$deTaiID]);
                        $conn->prepare("DELETE FROM DeTai WHERE id = ?")->execute([$deTaiID]);
                    }
                    $conn->prepare("DELETE FROM DangKyDeTai WHERE nhomID = ?")->execute([$selectedNhomID]);
                    
                    $conn->commit();
                    header("Location: detai.php?nhom_id=$selectedNhomID&success=cancelled");
                    exit();
                } catch(Exception $e) {
                    $conn->rollBack();
                }
            }
        }
    }
}

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Đăng ký Đề tài</h2>
</div>

<?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle-fill me-2"></i> Thao tác thành công!
    </div>
<?php endif; ?>
<?php if(isset($_GET['error']) && $_GET['error'] == 'invalid_members'): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> Nhóm của bạn chưa đạt yêu cầu về số lượng thành viên để tham gia đợt đăng ký này.
    </div>
<?php endif; ?>

<?php if(!$selectedNhomID): ?>
    <!-- Chưa chọn nhóm -->
    <div class="row">
        <?php if(count($myLeaderGroups) > 0): ?>
            <div class="col-12 mb-3">
                <p class="text-muted">Bạn là Trưởng nhóm của các nhóm dưới đây. Chọn một nhóm để tiếp tục Đăng ký đề tài:</p>
            </div>
            <?php foreach($myLeaderGroups as $g): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm border-0 hover-card">
                        <div class="card-body text-center p-4">
                            <div class="fs-1 text-warning mb-3"><i class="bi bi-star-fill"></i></div>
                            <h5 class="fw-bold text-primary"><?= htmlspecialchars($g['tenNhom']) ?></h5>
                            <p class="text-muted small mb-3">Lớp: <?= htmlspecialchars($g['tenLop']) ?></p>
                            <a href="detai.php?nhom_id=<?= $g['id'] ?>" class="btn btn-outline-primary px-4 rounded-pill">Tiếp tục <i class="bi bi-arrow-right ms-1"></i></a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info">
                    <i class="bi bi-info-circle-fill me-2"></i> Bạn phải là <strong>Trưởng nhóm</strong> mới có quyền đăng ký hoặc đề xuất đề tài.
                </div>
            </div>
        <?php endif; ?>
    </div>
    <style>.hover-card { transition: all 0.3s ease; } .hover-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }</style>

<?php else: ?>
    <!-- Đã chọn nhóm -->
    <div class="mb-4">
        <a href="detai.php" class="btn btn-light btn-sm mb-3"><i class="bi bi-arrow-left"></i> Chọn nhóm khác</a>
        <div class="card border-0 shadow-sm bg-light">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="fw-bold mb-1 text-primary"><?= htmlspecialchars($activeGroup['tenNhom']) ?></h5>
                    <div class="small text-muted">Lớp: <?= htmlspecialchars($activeGroup['tenLop']) ?> | Học phần: <?= htmlspecialchars($activeGroup['tenHocPhan']) ?></div>
                </div>
                <div><span class="badge bg-secondary">Số lượng thành viên: <?= $activeGroup['currentMembers'] ?></span></div>
            </div>
        </div>
    </div>

    <?php if($myRegistration): ?>
        <!-- Nhóm đã Đăng ký / Đề xuất -->
        <div class="card border-0 shadow-sm border-start border-4 border-success">
            <div class="card-body">
                <h5 class="fw-bold text-success mb-3"><i class="bi bi-check-circle-fill me-2"></i> Nhóm của bạn đã đăng ký đề tài</h5>
                
                <h4 class="fw-bold text-primary"><?= htmlspecialchars($myRegistration['tenDeTai']) ?></h4>
                <div class="mb-2">
                    <span class="fw-semibold me-2">Phân loại:</span>
                    <?php if($myRegistration['loaiDeTai'] == 'GIANG_VIEN'): ?>
                        <span class="badge bg-info text-dark">Đề tài Giảng viên</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Đề xuất của nhóm</span>
                    <?php endif; ?>
                </div>

                <div class="mb-2">
                    <span class="fw-semibold me-2">Trạng thái duyệt:</span>
                    <?php
                    switch($myRegistration['detail_trangThai']) {
                        case 'DA_DUYET': echo '<span class="badge badge-success fs-6">Đã được GV duyệt</span>'; break;
                        case 'CHO_DUYET': echo '<span class="badge badge-warning fs-6">Đang chờ GV duyệt</span>'; break;
                        case 'TU_CHOI': echo '<span class="badge badge-danger fs-6">Đã bị GV từ chối</span>'; break;
                        case 'YEU_CAU_SUA': echo '<span class="badge bg-info text-dark fs-6">GV Yêu cầu chỉnh sửa</span>'; break;
                    }
                    ?>
                </div>

                <?php if($myRegistration['phanHoiGV']): ?>
                    <div class="mt-4 p-3 bg-light rounded border-start border-4 border-warning">
                        <div class="fw-bold text-danger mb-1"><i class="bi bi-chat-left-dots-fill me-1"></i> Phản hồi từ Giảng viên:</div>
                        <?= nl2br(htmlspecialchars($myRegistration['phanHoiGV'])) ?>
                    </div>
                <?php endif; ?>

                <?php if($activeDot): ?>
                    <form method="POST" class="mt-3" onsubmit="return confirm('Bạn có chắc chắn muốn hủy đăng ký đề tài này? \nLưu ý: Bạn chỉ có thể hủy khi Đợt đăng ký còn đang mở.');">
                        <input type="hidden" name="action" value="cancel_registration">
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i> Hủy đăng ký / Rút lại đề tài</button>
                    </form>
                <?php endif; ?>

                <?php if($myRegistration['detail_trangThai'] == 'TU_CHOI' && $myRegistration['loaiDeTai'] == 'DE_XUAT' && $activeDot): ?>
                    <hr class="my-4">
                    <h5 class="fw-bold text-primary mb-3"><i class="bi bi-pencil-square me-2"></i> Chỉnh sửa Đề xuất gửi lại Giảng viên</h5>
                    <form method="POST">
                        <input type="hidden" name="action" value="edit_proposal">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tên đề tài đề xuất mới</label>
                            <input type="text" class="form-control" name="tenDeTai" value="<?= htmlspecialchars($myRegistration['tenDeTai']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Mô tả chi tiết</label>
                            <textarea class="form-control" name="moTa" rows="3" required><?= htmlspecialchars($myRegistration['moTa']) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Lý do chọn đề tài</label>
                            <textarea class="form-control" name="lyDoDeXuat" rows="2" required><?= htmlspecialchars($myRegistration['lyDoDeXuat']) ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-warning text-dark fw-bold shadow-sm"><i class="bi bi-send-fill me-1"></i> Cập nhật & Gửi lại cho GV</button>
                    </form>
                <?php endif; ?>

                <?php if(isset($versionHistory) && count($versionHistory) > 1): ?>
                    <hr class="my-4">
                    <h5 class="fw-bold text-secondary mb-3"><i class="bi bi-clock-history me-2"></i> Lịch sử chỉnh sửa</h5>
                    <div class="accordion shadow-sm" id="historyAccordion">
                        <?php foreach($versionHistory as $index => $vh): ?>
                            <?php if($index == 0) continue; // Bỏ qua bản hiện tại vì đã hiển thị ở trên ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="heading<?= $vh['version'] ?>">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $vh['version'] ?>">
                                        <span class="badge bg-secondary me-2">Phiên bản <?= $vh['version'] ?></span> 
                                        <?= date('d/m/Y H:i', strtotime($vh['createdAt'])) ?>
                                        <?php if($vh['trangThai'] == 'TU_CHOI'): ?>
                                            <span class="badge bg-danger ms-auto">Bị từ chối</span>
                                        <?php endif; ?>
                                    </button>
                                </h2>
                                <div id="collapse<?= $vh['version'] ?>" class="accordion-collapse collapse" data-bs-parent="#historyAccordion">
                                    <div class="accordion-body bg-light text-start">
                                        <div class="mb-2"><strong>Tên đề tài:</strong> <?= htmlspecialchars($vh['tenDeTai']) ?></div>
                                        <div class="mb-2"><strong>Mô tả:</strong> <?= nl2br(htmlspecialchars($vh['moTa'])) ?></div>
                                        <div class="mb-2"><strong>Lý do:</strong> <?= nl2br(htmlspecialchars($vh['lyDoDeXuat'])) ?></div>
                                        <?php if($vh['phanHoiGV']): ?>
                                            <div class="mt-3 p-3 bg-white rounded border-start border-3 border-danger text-danger">
                                                <strong>Phản hồi GV:</strong><br>
                                                <?= nl2br(htmlspecialchars($vh['phanHoiGV'])) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php else: ?>
        <!-- Chưa đăng ký -->
        <?php if($activeDot): ?>
            <!-- Đang có đợt mở -->
            <div class="alert alert-success shadow-sm mb-4">
                <h5 class="fw-bold mb-2"><i class="bi bi-clock-history me-2"></i> Đợt đăng ký đang mở: <?= htmlspecialchars($activeDot['tenDot']) ?></h5>
                <div class="small">
                    - Thời gian: <?= date('d/m/Y H:i', strtotime($activeDot['ngayBatDau'])) ?> đến <?= date('d/m/Y H:i', strtotime($activeDot['ngayKetThuc'])) ?><br>
                    - Yêu cầu thành viên: <?= $activeDot['soThanhVienMin'] ?> - <?= $activeDot['soThanhVienMax'] ?> người. 
                    (Nhóm bạn đang có <?= $activeGroup['currentMembers'] ?> người)
                    <?php if($activeGroup['currentMembers'] < $activeDot['soThanhVienMin'] || $activeGroup['currentMembers'] > $activeDot['soThanhVienMax']): ?>
                        <strong class="text-danger"><br><i class="bi bi-exclamation-triangle-fill"></i> SỐ LƯỢNG THÀNH VIÊN CỦA NHÓM KHÔNG HỢP LỆ ĐỂ ĐĂNG KÝ.</strong>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row">
                <!-- Cột Danh sách đề tài GV -->
                <div class="col-md-7">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 fw-bold">Kho Đề tài từ Giảng viên</h5>
                        </div>
                        <div class="card-body p-0">
                            <?php if(count($deTaiList) > 0): ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach($deTaiList as $dt): ?>
                                        <li class="list-group-item p-4">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h5 class="fw-bold text-primary mb-0"><?= htmlspecialchars($dt['tenDeTai']) ?></h5>
                                                <span class="badge <?= $dt['currentGroup'] >= $dt['maxGroup'] ? 'bg-danger' : 'bg-success' ?>">
                                                    Đã ĐK: <?= $dt['currentGroup'] ?> / <?= $dt['maxGroup'] ?> nhóm
                                                </span>
                                            </div>
                                            <p class="text-muted small mb-3"><?= nl2br(htmlspecialchars($dt['moTa'])) ?></p>
                                            
                                            <?php if($dt['currentGroup'] >= $dt['maxGroup']): ?>
                                                <button class="btn btn-sm btn-light disabled">Đã đủ số lượng</button>
                                            <?php else: ?>
                                                <form method="POST" onsubmit="return handleRegisterSubmit(this);">
                                                    <input type="hidden" name="action" value="register_gv">
                                                    <input type="hidden" name="deTaiID" value="<?= $dt['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-primary">Đăng ký đề tài này</button>
                                                </form>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <div class="p-4 text-center text-muted">Giảng viên chưa tạo đề tài nào.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Cột Đề xuất -->
                <div class="col-md-5">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0 fw-bold">Tự Đề xuất Đề tài</h5>
                        </div>
                        <div class="card-body">
                            <?php if($activeDot['choPhepDeXuat']): ?>
                                <p class="text-muted small">Nhóm của bạn có thể tự đề xuất một đề tài khác ngoài danh sách của Giảng viên. Đề tài sẽ cần được Giảng viên phê duyệt.</p>
                                <form method="POST" onsubmit="return handleProposeSubmit(this);">
                                    <input type="hidden" name="action" value="propose">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Tên đề tài đề xuất</label>
                                        <input type="text" class="form-control" name="tenDeTai" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Mô tả chi tiết</label>
                                        <textarea class="form-control" name="moTa" rows="3" required></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Lý do chọn đề tài</label>
                                        <textarea class="form-control" name="lyDoDeXuat" rows="2" required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-warning w-100 fw-bold shadow-sm text-dark"><i class="bi bi-send-fill me-1"></i> Gửi Đề xuất cho GV</button>
                                </form>
                            <?php else: ?>
                                <div class="alert alert-secondary text-center">
                                    <i class="bi bi-shield-lock-fill fs-3 d-block mb-2"></i>
                                    Đợt đăng ký này KHÔNG cho phép sinh viên tự đề xuất đề tài. Vui lòng chọn trong danh sách của Giảng viên.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- Đã đóng / Chưa mở -->
            <div class="alert alert-warning text-center p-5 shadow-sm">
                <i class="bi bi-calendar-x fs-1 d-block mb-3 text-warning"></i>
                <h5 class="fw-bold">Không có đợt đăng ký nào đang mở cho lớp của bạn!</h5>
                <p class="mb-0 text-muted">Vui lòng quay lại sau khi Giảng viên mở đợt đăng ký.</p>
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>

<script>
function handleRegisterSubmit(form) {
    if (confirm('Xác nhận đăng ký đề tài này?')) {
        let btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Đang xử lý...';
        return true;
    }
    return false;
}
function handleProposeSubmit(form) {
    let btn = form.querySelector('button[type="submit"]');
    // Change button state to prevent double click
    setTimeout(() => {
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i> Đang gửi...';
    }, 10);
    return true;
}
</script>

<?php require_once '../includes/footer.php'; ?>
