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
        $tenDeTai = $_POST['tenDeTai'];
        $dotDangKyID = $_POST['dotDangKyID'];
        
        // Lấy hocPhanID từ DotDangKy
        $stmtHP = $conn->prepare("SELECT hocPhanID FROM DotDangKy WHERE id = ?");
        $stmtHP->execute([$dotDangKyID]);
        $hocPhanID = $stmtHP->fetchColumn();

        $moTa = $_POST['moTa'];
        $maxGroup = (int)$_POST['maxGroup'];
        
        $conn->beginTransaction();
        try {
            // 1. Insert DeTaiDetail
            $qDetail = "INSERT INTO DeTaiDetail (tenDeTai, hocPhanID, moTa, trangThai, maxGroup) VALUES (?, ?, ?, 'DA_DUYET', ?)";
            $stmtDetail = $conn->prepare($qDetail);
            $stmtDetail->execute([$tenDeTai, $hocPhanID, $moTa, $maxGroup]);
            $detailID = $conn->lastInsertId();

            // 2. Insert DeTai
            $qDeTai = "INSERT INTO DeTai (taiKhoanID, loaiDeTai, dotDangKyID, createdBy) VALUES (?, 'GIANG_VIEN', ?, ?)";
            $stmtDeTai = $conn->prepare($qDeTai);
            $stmtDeTai->execute([$gvID, $dotDangKyID, $gvID]);
            $deTaiID = $conn->lastInsertId();

            // 3. Insert DeTaiVersion
            $qVersion = "INSERT INTO DeTaiVersion (deTaiID, version, detailID) VALUES (?, 1, ?)";
            $stmtVersion = $conn->prepare($qVersion);
            $stmtVersion->execute([$deTaiID, $detailID]);
            $versionID = $conn->lastInsertId();

            // 4. Update currentVersionID
            $qUpdate = "UPDATE DeTai SET currentVersionID = ? WHERE id = ?";
            $stmtUpdate = $conn->prepare($qUpdate);
            $stmtUpdate->execute([$versionID, $deTaiID]);

            $conn->commit();
            header("Location: detai.php?success=created");
            exit();
        } catch(PDOException $e) {
            $conn->rollBack();
            die($e->getMessage());
        }
    } elseif ($action == 'approve') {
        // Duyệt đề xuất của sinh viên
        $id = $_POST['id']; // DeTaiDetail ID
        $qUpdate = "UPDATE DeTaiDetail SET trangThai = 'DA_DUYET' WHERE id = ?";
        $stmt = $conn->prepare($qUpdate);
        $stmt->execute([$id]);
        header("Location: detai.php?success=approved");
        exit();
    } elseif ($action == 'reject') {
        // Từ chối đề xuất
        $id = $_POST['id']; // DeTaiDetail ID
        $phanHoiGV = $_POST['phanHoiGV'];
        $qUpdate = "UPDATE DeTaiDetail SET trangThai = 'TU_CHOI', phanHoiGV = ? WHERE id = ?";
        $stmt = $conn->prepare($qUpdate);
        $stmt->execute([$phanHoiGV, $id]);
        header("Location: detai.php?success=rejected");
        exit();
    } elseif ($action == 'update_max_group') {
        $detailID = $_POST['detail_id'];
        $maxGroup = $_POST['maxGroup'];
        
        $conn->prepare("UPDATE DeTaiDetail SET maxGroup = ? WHERE id = ?")->execute([$maxGroup, $detailID]);
        
        header("Location: detai.php?success=updated_max_group");
        exit();
    } elseif ($action == 'delete') {
        $deTaiID = $_POST['deTaiID'];
        // Chỉ xóa được nếu chưa có nhóm nào
        $stmt = $conn->prepare("SELECT d.id, v.detailID FROM DeTai d JOIN DeTaiVersion v ON d.currentVersionID = v.id JOIN DeTaiDetail dt ON v.detailID = dt.id WHERE d.id = ? AND d.createdBy = ? AND dt.currentGroup = 0");
        $stmt->execute([$deTaiID, $gvID]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($row) {
            // Lấy tất cả detailID của các version thuộc đề tài này
            $stmtAllDetails = $conn->prepare("SELECT detailID FROM DeTaiVersion WHERE deTaiID = ?");
            $stmtAllDetails->execute([$deTaiID]);
            $allDetails = $stmtAllDetails->fetchAll(PDO::FETCH_COLUMN);

            $conn->beginTransaction();
            try {
                $conn->prepare("UPDATE DeTai SET currentVersionID = NULL WHERE id = ?")->execute([$deTaiID]);
                $conn->prepare("DELETE FROM DeTaiVersion WHERE deTaiID = ?")->execute([$deTaiID]);
                $conn->prepare("DELETE FROM DeTai WHERE id = ?")->execute([$deTaiID]);
                
                if (!empty($allDetails)) {
                    $placeholders = implode(',', array_fill(0, count($allDetails), '?'));
                    $conn->prepare("DELETE FROM DeTaiDetail WHERE id IN ($placeholders)")->execute($allDetails);
                }
                
                $conn->commit();
            } catch (Exception $e) {
                $conn->rollBack();
            }
        }
        header("Location: detai.php?success=deleted");
        exit();
    } elseif ($action == 'lock') {
        $detailID = $_POST['detail_id'];
        // Khóa = Đặt giới hạn bằng đúng số nhóm hiện tại
        $conn->prepare("UPDATE DeTaiDetail SET maxGroup = currentGroup WHERE id = ? AND id IN (SELECT detailID FROM DeTaiVersion v JOIN DeTai d ON v.deTaiID = d.id WHERE d.createdBy = ?)")->execute([$detailID, $gvID]);
        header("Location: detai.php?success=locked");
        exit();
    }
}

$filter = isset($_GET['type']) ? $_GET['type'] : 'all';
$whereClause = "d.taiKhoanID = ?";
if ($filter == 'giang_vien') $whereClause .= " AND d.loaiDeTai = 'GIANG_VIEN'";
elseif ($filter == 'de_xuat') $whereClause .= " AND d.loaiDeTai = 'DE_XUAT'";

$query = "SELECT d.id as detai_id, d.loaiDeTai, dt.id as detail_id, dt.tenDeTai, dt.moTa, dt.lyDoDeXuat, dt.trangThai, dt.maxGroup, dt.currentGroup, h.tenHocPhan, t.username as author,
          dk.tenDot as tenDotDangKy, dk.trangThai as trangThaiDot
          FROM DeTai d
          JOIN DeTaiVersion v ON d.currentVersionID = v.id
          JOIN DeTaiDetail dt ON v.detailID = dt.id
          JOIN HocPhan h ON dt.hocPhanID = h.id
          JOIN TaiKhoan t ON d.createdBy = t.id
          LEFT JOIN DotDangKy dk ON d.dotDangKyID = dk.id
          WHERE $whereClause 
          ORDER BY d.id DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$gvID]);
$deTais = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch version history for DE_XUAT topics
foreach ($deTais as &$dt) {
    $dt['versionHistory'] = [];
    if ($dt['loaiDeTai'] == 'DE_XUAT') {
        $qHist = "SELECT v.version, dt2.tenDeTai, dt2.moTa, dt2.lyDoDeXuat, dt2.trangThai, dt2.phanHoiGV, v.createdAt
                  FROM DeTaiVersion v
                  JOIN DeTaiDetail dt2 ON v.detailID = dt2.id
                  WHERE v.deTaiID = ?
                  ORDER BY v.version DESC";
        $stmtHist = $conn->prepare($qHist);
        $stmtHist->execute([$dt['detai_id']]);
        $dt['versionHistory'] = $stmtHist->fetchAll(PDO::FETCH_ASSOC);
    }
}
unset($dt);

// Lấy danh sách đợt đăng ký của GV
$qDot = "SELECT d.id, d.tenDot, d.trangThai, h.tenHocPhan 
         FROM DotDangKy d 
         JOIN HocPhan h ON d.hocPhanID = h.id 
         WHERE d.taiKhoanID = ? 
         ORDER BY d.id DESC";
$stmtDot = $conn->prepare($qDot);
$stmtDot->execute([$gvID]);
$dotDangKyList = $stmtDot->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Quản lý Đề tài</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i> Tạo Đề tài mới
    </button>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?= $filter == 'all' ? 'active fw-bold' : '' ?>" href="detai.php?type=all">Tất cả</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter == 'giang_vien' ? 'active fw-bold' : '' ?>" href="detai.php?type=giang_vien">Đề tài GV tạo</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $filter == 'de_xuat' ? 'active fw-bold' : '' ?>" href="detai.php?type=de_xuat">Đề xuất từ SV</a>
    </li>
</ul>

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
                        <th class="px-4 py-3" style="width: 25%">Tên đề tài</th>
                        <th class="px-4 py-3">Học phần</th>
                        <th class="px-4 py-3">Đợt đăng ký</th>
                        <th class="px-4 py-3">Phân loại</th>
                        <th class="px-4 py-3">Trạng thái</th>
                        <th class="px-4 py-3">Nhóm ĐK</th>
                        <th class="px-4 py-3 text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($deTais) > 0): ?>
                        <?php foreach($deTais as $dt): ?>
                            <tr>
                                <td class="px-4 py-3 fw-semibold">
                                    <?= htmlspecialchars($dt['tenDeTai']) ?>
                                    <?php if($dt['loaiDeTai'] == 'DE_XUAT'): ?>
                                        <div class="text-muted small fw-normal mt-1"><i class="bi bi-person"></i> Tạo bởi: <?= htmlspecialchars($dt['author']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3"><?= htmlspecialchars($dt['tenHocPhan']) ?></td>
                                <td class="px-4 py-3">
                                    <?php if(!empty($dt['tenDotDangKy'])): ?>
                                        <div class="fw-semibold text-primary" style="white-space: normal; max-width: 150px;"><?= htmlspecialchars($dt['tenDotDangKy']) ?></div>
                                        <?php if($dt['trangThaiDot'] == 'DANG_MO'): ?>
                                            <span class="badge bg-success mt-1">Đang mở</span>
                                        <?php elseif($dt['trangThaiDot'] == 'DA_DONG'): ?>
                                            <span class="badge bg-danger mt-1">Đã đóng</span>
                                        <?php elseif($dt['trangThaiDot'] == 'SAP_DIEN_RA'): ?>
                                            <span class="badge bg-warning text-dark mt-1">Sắp diễn ra</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">Không rõ đợt</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if($dt['loaiDeTai'] == 'GIANG_VIEN'): ?>
                                        <span class="badge badge-primary">GV Tạo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">SV Đề xuất</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php
                                    switch($dt['trangThai']) {
                                        case 'DA_DUYET': echo '<span class="badge badge-success">Đã duyệt</span>'; break;
                                        case 'CHO_DUYET': echo '<span class="badge badge-warning">Chờ duyệt</span>'; break;
                                        case 'TU_CHOI': echo '<span class="badge badge-danger">Từ chối</span>'; break;
                                        case 'YEU_CAU_SUA': echo '<span class="badge bg-info text-dark">Yêu cầu sửa</span>'; break;
                                    }
                                    ?>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="fw-bold <?= $dt['currentGroup'] >= $dt['maxGroup'] ? 'text-danger' : 'text-success' ?>">
                                        <?= $dt['currentGroup'] ?> / <?= $dt['maxGroup'] ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-end text-nowrap">
                                    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#viewModal<?= $dt['detail_id'] ?>" title="Chi tiết">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <?php if($dt['loaiDeTai'] == 'GIANG_VIEN'): ?>
                                        <?php if($dt['currentGroup'] == 0): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa đề tài này?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="deTaiID" value="<?= $dt['detai_id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Xóa đề tài"><i class="bi bi-trash3"></i></button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if($dt['maxGroup'] > $dt['currentGroup']): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Khóa đề tài sẽ chốt số lượng nhóm hiện tại và không cho phép đăng ký thêm. Tiếp tục?');">
                                                <input type="hidden" name="action" value="lock">
                                                <input type="hidden" name="detail_id" value="<?= $dt['detail_id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Khóa đăng ký"><i class="bi bi-lock-fill"></i></button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-outline-success" title="Mở khóa / Tăng giới hạn nhóm" onclick="unlockTopic(<?= $dt['detail_id'] ?>, <?= $dt['currentGroup'] ?>)">
                                                <i class="bi bi-unlock-fill"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <!-- Modal Chi tiết -->
                            <div class="modal fade" id="viewModal<?= $dt['detail_id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">Chi tiết Đề tài</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <h4 class="text-primary mb-3"><?= htmlspecialchars($dt['tenDeTai']) ?></h4>
                                            
                                            <div class="mb-3 d-flex align-items-center">
                                                <span class="fw-bold me-2">Số lượng nhóm tối đa được làm đề tài này:</span>
                                                <form method="POST" class="d-inline-block m-0 p-0">
                                                    <input type="hidden" name="action" value="update_max_group">
                                                    <input type="hidden" name="detail_id" value="<?= $dt['detail_id'] ?>">
                                                    <div class="input-group input-group-sm" style="width: 140px;">
                                                        <input type="number" class="form-control text-center" name="maxGroup" value="<?= $dt['maxGroup'] ?>" min="<?= max(1, $dt['currentGroup']) ?>" required>
                                                        <button class="btn btn-outline-primary" type="submit" title="Lưu số lượng"><i class="bi bi-check2"></i></button>
                                                    </div>
                                                </form>
                                            </div>

                                            <div class="mb-3">
                                                <span class="fw-bold">Mô tả:</span>
                                                <div class="p-3 bg-light rounded mt-2"><?= nl2br(htmlspecialchars($dt['moTa'])) ?></div>
                                            </div>

                                            <?php if($dt['loaiDeTai'] == 'DE_XUAT'): ?>
                                                <div class="mb-3">
                                                    <span class="fw-bold">Lý do đề xuất:</span>
                                                    <div class="p-3 bg-light border-start border-4 border-warning mt-2"><?= nl2br(htmlspecialchars($dt['lyDoDeXuat'])) ?></div>
                                                </div>
                                            <?php endif; ?>

                                            <?php if($dt['loaiDeTai'] == 'DE_XUAT' && $dt['trangThai'] == 'CHO_DUYET'): ?>
                                                <hr>
                                                <form method="POST">
                                                    <input type="hidden" name="id" value="<?= $dt['detail_id'] ?>">
                                                    <div class="mb-3">
                                                        <label class="fw-bold text-danger">Phản hồi / Lý do từ chối (Nếu có):</label>
                                                        <textarea class="form-control" name="phanHoiGV" rows="3"></textarea>
                                                    </div>
                                                    <div class="d-flex justify-content-end gap-2">
                                                        <button type="submit" name="action" value="reject" class="btn btn-danger">Từ chối</button>
                                                        <button type="submit" name="action" value="approve" class="btn btn-success">Duyệt đề tài</button>
                                                    </div>
                                                </form>
                                            <?php endif; ?>

                                            <?php if(isset($dt['versionHistory']) && count($dt['versionHistory']) > 1): ?>
                                                <hr class="my-4">
                                                <h5 class="fw-bold text-secondary mb-3"><i class="bi bi-clock-history me-2"></i> Lịch sử chỉnh sửa của Nhóm</h5>
                                                <div class="accordion shadow-sm" id="historyAccordionGV<?= $dt['detai_id'] ?>">
                                                    <?php foreach($dt['versionHistory'] as $index => $vh): ?>
                                                        <?php if($index == 0) continue; ?>
                                                        <div class="accordion-item">
                                                            <h2 class="accordion-header" id="headingGV<?= $dt['detai_id'] ?>_<?= $vh['version'] ?>">
                                                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseGV<?= $dt['detai_id'] ?>_<?= $vh['version'] ?>">
                                                                    <span class="badge bg-secondary me-2">Phiên bản <?= $vh['version'] ?></span> 
                                                                    <?= date('d/m/Y H:i', strtotime($vh['createdAt'])) ?>
                                                                    <?php if($vh['trangThai'] == 'TU_CHOI'): ?>
                                                                        <span class="badge bg-danger ms-auto">Bị từ chối</span>
                                                                    <?php endif; ?>
                                                                </button>
                                                            </h2>
                                                            <div id="collapseGV<?= $dt['detai_id'] ?>_<?= $vh['version'] ?>" class="accordion-collapse collapse" data-bs-parent="#historyAccordionGV<?= $dt['detai_id'] ?>">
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
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Chưa có dữ liệu</td></tr>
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
                    <h5 class="modal-title fw-bold">Tạo Đề tài cho Học phần</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên đề tài</label>
                        <input type="text" class="form-control" name="tenDeTai" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Gắn vào Đợt đăng ký</label>
                        <select class="form-select" name="dotDangKyID" required>
                            <option value="">-- Chọn đợt đăng ký --</option>
                            <?php foreach($dotDangKyList as $dot): ?>
                                <option value="<?= $dot['id'] ?>" <?= $dot['trangThai'] == 'DA_DONG' ? 'disabled' : '' ?>>
                                    <?= htmlspecialchars($dot['tenDot']) ?> (<?= htmlspecialchars($dot['tenHocPhan']) ?>) 
                                    <?= $dot['trangThai'] == 'DA_DONG' ? '- [ĐÃ ĐÓNG]' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Các Đợt đăng ký đã Đóng sẽ không thể thêm đề tài.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mô tả chi tiết</label>
                        <textarea class="form-control" name="moTa" rows="4" required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Số lượng nhóm tối đa được đăng ký</label>
                        <input type="number" class="form-control" name="maxGroup" value="1" min="1" required>
                        <div class="form-text">Ví dụ: Nếu nhập 1, chỉ 1 nhóm được làm đề tài này.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu Đề tài</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function unlockTopic(detailID, currentGroup) {
    let newMax = prompt("Nhập số lượng nhóm tối đa mới cho đề tài này (hiện tại đã có " + currentGroup + " nhóm):", currentGroup + 1);
    if (newMax !== null) {
        newMax = parseInt(newMax);
        if (!isNaN(newMax) && newMax > currentGroup) {
            let form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type="hidden" name="action" value="update_max_group">' +
                             '<input type="hidden" name="detail_id" value="' + detailID + '">' +
                             '<input type="hidden" name="maxGroup" value="' + newMax + '">';
            document.body.appendChild(form);
            form.submit();
        } else {
            alert("Số lượng mới phải hợp lệ và lớn hơn số nhóm hiện tại!");
        }
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
