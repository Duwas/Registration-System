<?php
require_once '../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 1) {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$svID = $_SESSION['user_id'];

$lopID = $_GET['lop_id'] ?? null;

if (!$lopID) {
    // Hiển thị danh sách lớp để chọn
    $qLop = "SELECT l.id, l.maLop, l.tenLop, h.tenHocPhan 
             FROM DanhSachLop d
             JOIN LopHocPhan l ON d.lopHocPhanID = l.id
             JOIN HocPhan h ON l.hocPhanID = h.id
             WHERE d.taiKhoanID = ?";
    $stmtLop = $conn->prepare($qLop);
    $stmtLop->execute([$svID]);
    $lopList = $stmtLop->fetchAll(PDO::FETCH_ASSOC);

    require_once '../includes/header.php';
    ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Quản lý Nhóm - Chọn Lớp</h2>
    </div>

    <div class="row">
        <?php if(count($lopList) > 0): ?>
            <?php foreach($lopList as $lop): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm border-0 hover-card">
                        <div class="card-body text-center p-4">
                            <div class="fs-1 text-primary mb-3"><i class="bi bi-people"></i></div>
                            <h5 class="fw-bold"><?= htmlspecialchars($lop['tenLop']) ?></h5>
                            <p class="text-muted small mb-3"><?= htmlspecialchars($lop['tenHocPhan']) ?> (<?= htmlspecialchars($lop['maLop']) ?>)</p>
                            <a href="nhom.php?lop_id=<?= $lop['id'] ?>" class="btn btn-outline-primary px-4 rounded-pill">Vào không gian lớp <i class="bi bi-arrow-right ms-1"></i></a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-warning">Bạn chưa tham gia lớp học phần nào.</div>
            </div>
        <?php endif; ?>
    </div>

    <style>
    .hover-card { transition: all 0.3s ease; }
    .hover-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
    </style>
    <?php
    require_once '../includes/footer.php';
    exit();
}

// Kiểm tra SV có thuộc lớp này không
$checkLop = $conn->prepare("SELECT * FROM DanhSachLop WHERE lopHocPhanID = ? AND taiKhoanID = ?");
$checkLop->execute([$lopID, $svID]);
if ($checkLop->rowCount() == 0) die("Unauthorized");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'create_group') {
        $tenNhom = $_POST['tenNhom'];
        $gioiHan = (int)$_POST['gioiHan'];
        
        // Kiểm tra trùng tên nhóm
        $checkName = $conn->prepare("SELECT id FROM Nhom WHERE tenNhom = ? AND lopHocPhanID = ?");
        $checkName->execute([$tenNhom, $lopID]);
        if ($checkName->rowCount() > 0) {
            header("Location: nhom.php?lop_id=$lopID&error=" . urlencode("Tên nhóm đã tồn tại trong lớp này!"));
            exit();
        }

        $conn->beginTransaction();
        try {
            $qGroup = "INSERT INTO Nhom (tenNhom, lopHocPhanID, truongNhomID, gioiHanThanhVien) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($qGroup);
            $stmt->execute([$tenNhom, $lopID, $svID, $gioiHan]);
            $nhomID = $conn->lastInsertId();

            $qMember = "INSERT INTO ThanhVienNhom (nhomID, taiKhoanID, vaiTro) VALUES (?, ?, 'Trưởng nhóm')";
            $stmtM = $conn->prepare($qMember);
            $stmtM->execute([$nhomID, $svID]);

            $conn->commit();
            header("Location: nhom.php?lop_id=$lopID&success=created");
            exit();
        } catch(PDOException $e) {
            $conn->rollBack();
            die($e->getMessage());
        }
    } elseif ($action == 'leave_group') {
        $nhomID = $_POST['nhomID'];
        // Check if group is locked (has topic)
        $checkTopic = $conn->prepare("SELECT COUNT(*) FROM DangKyDeTai WHERE nhomID = ?");
        $checkTopic->execute([$nhomID]);
        if ($checkTopic->fetchColumn() > 0) {
            header("Location: nhom.php?lop_id=$lopID&error=" . urlencode("Nhóm đã đăng ký đề tài, không thể rời nhóm!"));
            exit();
        }

        $checkRole = $conn->prepare("SELECT truongNhomID FROM Nhom WHERE id = ?");
        $checkRole->execute([$nhomID]);
        $nhomInfo = $checkRole->fetch(PDO::FETCH_ASSOC);

        if ($nhomInfo['truongNhomID'] == $svID) {
            $conn->prepare("DELETE FROM Nhom WHERE id = ?")->execute([$nhomID]);
        } else {
            $conn->prepare("DELETE FROM ThanhVienNhom WHERE nhomID = ? AND taiKhoanID = ?")->execute([$nhomID, $svID]);
        }
        header("Location: nhom.php?lop_id=$lopID&success=left");
        exit();
    } elseif ($action == 'request_join') {
        $nhomID = $_POST['nhomID'];
        $loiNhan = $_POST['loiNhan'] ?? '';
        $qReq = "INSERT INTO DonXinVaoNhom (nhomID, taiKhoanID, loiNhan) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($qReq);
        $stmt->execute([$nhomID, $svID, $loiNhan]);
        header("Location: nhom.php?lop_id=$lopID&success=requested");
        exit();
    } elseif ($action == 'approve_request') {
        $reqID = $_POST['reqID'];
        $nhomID = $_POST['nhomID'];
        $svVaoID = $_POST['svID'];
        
        $checkTopic = $conn->prepare("SELECT COUNT(*) FROM DangKyDeTai WHERE nhomID = ?");
        $checkTopic->execute([$nhomID]);
        if ($checkTopic->fetchColumn() > 0) {
            header("Location: nhom.php?lop_id=$lopID&error=" . urlencode("Nhóm đã đăng ký đề tài, không thể thêm thành viên!"));
            exit();
        }

        // Check if group is full
        $stmtLimit = $conn->prepare("SELECT gioiHanThanhVien, (SELECT COUNT(*) FROM ThanhVienNhom WHERE nhomID = n.id) as currentMembers FROM Nhom n WHERE id = ?");
        $stmtLimit->execute([$nhomID]);
        $limitInfo = $stmtLimit->fetch(PDO::FETCH_ASSOC);
        if ($limitInfo['currentMembers'] >= $limitInfo['gioiHanThanhVien']) {
            header("Location: nhom.php?lop_id=$lopID&error=" . urlencode("Nhóm đã đầy!"));
            exit();
        }
        
        $conn->beginTransaction();
        try {
            $conn->prepare("UPDATE DonXinVaoNhom SET trangThai = 1 WHERE id = ?")->execute([$reqID]);
            $conn->prepare("INSERT INTO ThanhVienNhom (nhomID, taiKhoanID) VALUES (?, ?)")->execute([$nhomID, $svVaoID]);
            // Từ chối các đơn xin vào nhóm khác của SV này trong cùng lớp
            $conn->prepare("UPDATE DonXinVaoNhom SET trangThai = 2 WHERE taiKhoanID = ? AND id != ? AND nhomID IN (SELECT id FROM Nhom WHERE lopHocPhanID = ?)")->execute([$svVaoID, $reqID, $lopID]);
            
            $conn->commit();
            header("Location: nhom.php?lop_id=$lopID&success=approved");
            exit();
        } catch(Exception $e) {
            $conn->rollBack();
        }
    } elseif ($action == 'cancel_request') {
        $nhomID = $_POST['nhomID'];
        $conn->prepare("DELETE FROM DonXinVaoNhom WHERE nhomID = ? AND taiKhoanID = ? AND trangThai = 0")->execute([$nhomID, $svID]);
        header("Location: nhom.php?lop_id=$lopID&success=request_cancelled");
        exit();
    } elseif ($action == 'update_group_limit') {
        $nhomID = $_POST['nhomID'];
        $gioiHan = $_POST['gioiHanThanhVien'];
        
        $checkTopic = $conn->prepare("SELECT COUNT(*) FROM DangKyDeTai WHERE nhomID = ?");
        $checkTopic->execute([$nhomID]);
        if ($checkTopic->fetchColumn() > 0) {
            header("Location: nhom.php?lop_id=$lopID&error=" . urlencode("Nhóm đã đăng ký đề tài, không thể đổi giới hạn!"));
            exit();
        }

        $stmt = $conn->prepare("SELECT truongNhomID FROM Nhom WHERE id = ?");
        $stmt->execute([$nhomID]);
        $nhom = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($nhom && $nhom['truongNhomID'] == $svID) {
            $conn->prepare("UPDATE Nhom SET gioiHanThanhVien = ? WHERE id = ?")->execute([$gioiHan, $nhomID]);
            header("Location: nhom.php?lop_id=$lopID&success=limit_updated");
            exit();
        }
    } elseif ($action == 'remove_member') {
        $nhomID = $_POST['nhomID'];
        $thanhVienID = $_POST['thanhVienID'];
        
        $checkTopic = $conn->prepare("SELECT COUNT(*) FROM DangKyDeTai WHERE nhomID = ?");
        $checkTopic->execute([$nhomID]);
        if ($checkTopic->fetchColumn() > 0) {
            header("Location: nhom.php?lop_id=$lopID&error=" . urlencode("Nhóm đã đăng ký đề tài, không thể xóa thành viên!"));
            exit();
        }

        // Check if current user is leader
        $stmt = $conn->prepare("SELECT truongNhomID FROM Nhom WHERE id = ?");
        $stmt->execute([$nhomID]);
        $nhom = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($nhom && $nhom['truongNhomID'] == $svID && $thanhVienID != $svID) {
            $conn->prepare("DELETE FROM ThanhVienNhom WHERE nhomID = ? AND taiKhoanID = ?")->execute([$nhomID, $thanhVienID]);
            header("Location: nhom.php?lop_id=$lopID&success=member_removed");
            exit();
        }
    } elseif ($action == 'reject_request') {
        $reqID = $_POST['reqID'];
        $conn->prepare("UPDATE DonXinVaoNhom SET trangThai = 2 WHERE id = ?")->execute([$reqID]);
        header("Location: nhom.php?lop_id=$lopID&success=rejected");
        exit();
    } elseif ($action == 'invite_member') {
        $svToInvite = $_POST['svID'];
        $nhomID = $_POST['nhomID'];
        
        $checkTopic = $conn->prepare("SELECT COUNT(*) FROM DangKyDeTai WHERE nhomID = ?");
        $checkTopic->execute([$nhomID]);
        if ($checkTopic->fetchColumn() > 0) {
            header("Location: nhom.php?lop_id=$lopID&error=" . urlencode("Nhóm đã đăng ký đề tài, không thể mời thành viên!"));
            exit();
        }

        $conn->prepare("INSERT INTO LoiMoiNhom (nhomID, taiKhoanID, trangThai) VALUES (?, ?, 'CHO')")->execute([$nhomID, $svToInvite]);
        header("Location: nhom.php?lop_id=$lopID&success=invited");
        exit();
    } elseif ($action == 'accept_invite') {
        $inviteID = $_POST['inviteID'];
        $nhomID = $_POST['nhomID'];
        
        $checkTopic = $conn->prepare("SELECT COUNT(*) FROM DangKyDeTai WHERE nhomID = ?");
        $checkTopic->execute([$nhomID]);
        if ($checkTopic->fetchColumn() > 0) {
            header("Location: nhom.php?lop_id=$lopID&error=" . urlencode("Nhóm đã đăng ký đề tài, không thể tham gia!"));
            exit();
        }

        $stmtLimit = $conn->prepare("SELECT gioiHanThanhVien, (SELECT COUNT(*) FROM ThanhVienNhom WHERE nhomID = n.id) as currentMembers FROM Nhom n WHERE id = ?");
        $stmtLimit->execute([$nhomID]);
        $limitInfo = $stmtLimit->fetch(PDO::FETCH_ASSOC);
        if ($limitInfo['currentMembers'] >= $limitInfo['gioiHanThanhVien']) {
            header("Location: nhom.php?lop_id=$lopID&error=" . urlencode("Nhóm đã đầy!"));
            exit();
        }

        $conn->beginTransaction();
        try {
            $conn->prepare("UPDATE LoiMoiNhom SET trangThai = 'CHAP_NHAN' WHERE id = ?")->execute([$inviteID]);
            $conn->prepare("INSERT INTO ThanhVienNhom (nhomID, taiKhoanID) VALUES (?, ?)")->execute([$nhomID, $svID]);
            $conn->prepare("UPDATE LoiMoiNhom SET trangThai = 'TU_CHOI' WHERE taiKhoanID = ? AND id != ? AND nhomID IN (SELECT id FROM Nhom WHERE lopHocPhanID = ?)")->execute([$svID, $inviteID, $lopID]);
            // Tự động huỷ bỏ tất cả các đơn xin vào nhóm
            $conn->prepare("UPDATE DonXinVaoNhom SET trangThai = 2 WHERE taiKhoanID = ? AND nhomID IN (SELECT id FROM Nhom WHERE lopHocPhanID = ?)")->execute([$svID, $lopID]);
            $conn->commit();
            header("Location: nhom.php?lop_id=$lopID&success=joined");
            exit();
        } catch(Exception $e) {
            $conn->rollBack();
        }
    } elseif ($action == 'reject_invite') {
        $inviteID = $_POST['inviteID'];
        $conn->prepare("UPDATE LoiMoiNhom SET trangThai = 'TU_CHOI' WHERE id = ?")->execute([$inviteID]);
        header("Location: nhom.php?lop_id=$lopID&success=invite_rejected");
        exit();
    }
}

// Lấy nhóm của SV trong lớp này
$qMyGroup = "SELECT n.*, t.vaiTro 
             FROM ThanhVienNhom t
             JOIN Nhom n ON t.nhomID = n.id
             WHERE t.taiKhoanID = ? AND n.lopHocPhanID = ?";
$stmtMyG = $conn->prepare($qMyGroup);
$stmtMyG->execute([$svID, $lopID]);
$myGroup = $stmtMyG->fetch(PDO::FETCH_ASSOC);

$members = [];
$requests = [];
$availableStudents = [];
$myInvites = [];
$otherGroups = [];

if ($myGroup) {
    // Lấy danh sách thành viên nhóm
    $qMembers = "SELECT tv.id as tvID, tv.nhomID, tv.vaiTro, t.id as taiKhoanID, t.username, t.email 
                 FROM ThanhVienNhom tv 
                 JOIN TaiKhoan t ON tv.taiKhoanID = t.id 
                 WHERE tv.nhomID = ?";
    $stmtMems = $conn->prepare($qMembers);
    $stmtMems->execute([$myGroup['id']]);
    $members = $stmtMems->fetchAll(PDO::FETCH_ASSOC);

    if ($myGroup['truongNhomID'] == $svID) {
        $qReqs = "SELECT d.*, t.username, t.email 
                  FROM DonXinVaoNhom d
                  JOIN TaiKhoan t ON d.taiKhoanID = t.id
                  WHERE d.nhomID = ? AND d.trangThai = 0";
        $stmtReqs = $conn->prepare($qReqs);
        $stmtReqs->execute([$myGroup['id']]);
        $requests = $stmtReqs->fetchAll(PDO::FETCH_ASSOC);

        // Lấy danh sách SV chưa có nhóm trong lớp này để mời
        $qAvail = "SELECT t.id, t.username, t.email,
                          (SELECT trangThai FROM LoiMoiNhom WHERE nhomID = ? AND taiKhoanID = t.id ORDER BY id DESC LIMIT 1) as inviteStatus
                   FROM DanhSachLop d
                   JOIN TaiKhoan t ON d.taiKhoanID = t.id
                   WHERE d.lopHocPhanID = ? AND t.id NOT IN (
                       SELECT taiKhoanID FROM ThanhVienNhom WHERE nhomID IN (SELECT id FROM Nhom WHERE lopHocPhanID = ?)
                   )";
        $stmtAvail = $conn->prepare($qAvail);
        $stmtAvail->execute([$myGroup['id'], $lopID, $lopID]);
        $availableStudents = $stmtAvail->fetchAll(PDO::FETCH_ASSOC);

        // Lấy danh sách lời mời đã gửi
        $qSent = "SELECT l.id, t.username, t.email, l.trangThai
                  FROM LoiMoiNhom l
                  JOIN TaiKhoan t ON l.taiKhoanID = t.id
                  WHERE l.nhomID = ?";
        $stmtSent = $conn->prepare($qSent);
        $stmtSent->execute([$myGroup['id']]);
        $sentInvites = $stmtSent->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    // Lấy danh sách lời mời nhận được
    $qInvites = "SELECT l.id as inviteID, l.nhomID, n.tenNhom, t.username as truongNhom,
                        (SELECT COUNT(*) FROM ThanhVienNhom WHERE nhomID = n.id) as currentMembers, n.gioiHanThanhVien
                 FROM LoiMoiNhom l
                 JOIN Nhom n ON l.nhomID = n.id
                 JOIN TaiKhoan t ON n.truongNhomID = t.id
                 WHERE l.taiKhoanID = ? AND n.lopHocPhanID = ? AND l.trangThai = 'CHO'";
    $stmtInv = $conn->prepare($qInvites);
    $stmtInv->execute([$svID, $lopID]);
    $myInvites = $stmtInv->fetchAll(PDO::FETCH_ASSOC);

    // Lấy danh sách các nhóm khác trong lớp để xin vào
    $qOtherGroups = "SELECT n.*, t.username as truongNhom, 
                     (SELECT COUNT(*) FROM ThanhVienNhom WHERE nhomID = n.id) as currentMembers,
                     (SELECT trangThai FROM DonXinVaoNhom WHERE nhomID = n.id AND taiKhoanID = ? ORDER BY id DESC LIMIT 1) as requestStatus,
                     (SELECT trangThai FROM DangKyDeTai WHERE nhomID = n.id LIMIT 1) as topicStatus
                     FROM Nhom n 
                     JOIN TaiKhoan t ON n.truongNhomID = t.id
                     WHERE n.lopHocPhanID = ?";
    $stmtOther = $conn->prepare($qOtherGroups);
    $stmtOther->execute([$svID, $lopID]);
    $otherGroups = $stmtOther->fetchAll(PDO::FETCH_ASSOC);
}

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Không gian nhóm</h2>
    <div>
        <a href="nhom.php" class="btn btn-light btn-sm mb-2"><i class="bi bi-arrow-left"></i> Chọn lớp khác</a>
    </div>
</div>

<?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle-fill me-2"></i> Thao tác thành công!</div>
<?php endif; ?>
<?php if(isset($_GET['error'])): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<?php if($myGroup): ?>
    <div class="row">
        <!-- Thông tin nhóm của tôi -->
        <div class="col-md-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Nhóm: <?= htmlspecialchars($myGroup['tenNhom']) ?></h5>
                    <?php if($myGroup['truongNhomID'] == $svID): ?>
                        <button class="btn btn-sm btn-light text-primary fw-bold" data-bs-toggle="modal" data-bs-target="#editLimitModal">
                            <i class="bi bi-gear-fill"></i> Cài đặt nhóm
                        </button>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-4">Giới hạn thành viên: <?= count($members) ?> / <?= $myGroup['gioiHanThanhVien'] ?></p>
                    <ul class="list-group list-group-flush mb-4">
                        <?php foreach($members as $mb): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-3 text-primary fw-bold" style="width: 40px; height: 40px;">
                                        <?= strtoupper(substr($mb['username'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <span class="fw-bold d-block"><?= htmlspecialchars($mb['username']) ?></span>
                                        <span class="small text-muted"><?= htmlspecialchars($mb['email']) ?></span>
                                    </div>
                                </div>
                                <?php if($mb['taiKhoanID'] == $myGroup['truongNhomID']): ?>
                                    <span class="badge bg-primary rounded-pill"><i class="bi bi-star-fill me-1"></i> Trưởng nhóm</span>
                                <?php elseif($myGroup['truongNhomID'] == $svID): ?>
                                    <form method="POST" onsubmit="return confirm('Xác nhận đuổi thành viên này khỏi nhóm?');">
                                        <input type="hidden" name="action" value="remove_member">
                                        <input type="hidden" name="nhomID" value="<?= $myGroup['id'] ?>">
                                        <input type="hidden" name="thanhVienID" value="<?= $mb['taiKhoanID'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle"></i> Đuổi</button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <form method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn rời nhóm?');">
                        <input type="hidden" name="action" value="leave_group">
                        <input type="hidden" name="nhomID" value="<?= $myGroup['id'] ?>">
                        <button type="submit" class="btn btn-outline-danger"><i class="bi bi-box-arrow-right"></i> Rời nhóm</button>
                    </form>
                </div>
            </div>
        </div>

        <?php if($myGroup['truongNhomID'] == $svID): ?>
        <div class="col-md-4">
            <!-- Đơn xin gia nhập nhóm -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Đơn xin gia nhập nhóm</h6>
                </div>
                <div class="card-body p-0">
                    <?php if(count($requests) > 0): ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach($requests as $req): ?>
                                <li class="list-group-item p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold"><?= htmlspecialchars($req['username']) ?></span>
                                        <span class="small text-muted"><?= date('d/m/Y', strtotime($req['createdAt'])) ?></span>
                                    </div>
                                    <?php if($req['loiNhan']): ?>
                                        <div class="p-2 bg-light rounded small mb-2 fst-italic">"<?= htmlspecialchars($req['loiNhan']) ?>"</div>
                                    <?php endif; ?>
                                    
                                    <?php if(count($members) < $myGroup['gioiHanThanhVien']): ?>
                                    <div class="d-flex gap-2">
                                        <form method="POST" class="flex-fill">
                                            <input type="hidden" name="action" value="approve_request">
                                            <input type="hidden" name="reqID" value="<?= $req['id'] ?>">
                                            <input type="hidden" name="nhomID" value="<?= $myGroup['id'] ?>">
                                            <input type="hidden" name="svID" value="<?= $req['taiKhoanID'] ?>">
                                            <button type="submit" class="btn btn-sm btn-success w-100">Đồng ý</button>
                                        </form>
                                        <form method="POST" class="flex-fill">
                                            <input type="hidden" name="action" value="reject_request">
                                            <input type="hidden" name="reqID" value="<?= $req['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger w-100">Từ chối</button>
                                        </form>
                                    </div>
                                    <?php else: ?>
                                        <div class="text-danger small">Nhóm đã đầy, không thể nhận thêm.</div>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="p-4 text-center text-muted small">Không có đơn xin gia nhập nào.</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Mời thành viên -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Mời sinh viên vào nhóm</h6>
                </div>
                <div class="card-body p-0">
                    <?php if(isset($availableStudents) && count($availableStudents) > 0): ?>
                        <ul class="list-group list-group-flush" style="max-height: 400px; overflow-y: auto;">
                            <?php foreach($availableStudents as $sv): ?>
                                <li class="list-group-item p-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="fw-bold d-block"><?= htmlspecialchars($sv['username']) ?></span>
                                        <span class="small text-muted"><?= htmlspecialchars($sv['email']) ?></span>
                                    </div>
                                    <?php if($sv['inviteStatus'] === 'CHO'): ?>
                                        <button class="btn btn-sm btn-secondary disabled">Đã mời</button>
                                    <?php elseif($sv['inviteStatus'] === 'TU_CHOI'): ?>
                                        <button class="btn btn-sm btn-danger disabled" title="Đã từ chối">Từ chối</button>
                                    <?php elseif(count($members) < $myGroup['gioiHanThanhVien']): ?>
                                        <form method="POST">
                                            <input type="hidden" name="action" value="invite_member">
                                            <input type="hidden" name="svID" value="<?= $sv['id'] ?>">
                                            <input type="hidden" name="nhomID" value="<?= $myGroup['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-primary">Mời</button>
                                        </form>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="p-4 text-center text-muted small">Tất cả sinh viên trong lớp đều đã có nhóm.</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Lời mời đã gửi -->
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">Lời mời đã gửi</h6>
                </div>
                <div class="card-body p-0">
                    <?php if(isset($sentInvites) && count($sentInvites) > 0): ?>
                        <ul class="list-group list-group-flush" style="max-height: 200px; overflow-y: auto;">
                            <?php foreach($sentInvites as $si): ?>
                                <li class="list-group-item p-3 d-flex justify-content-between align-items-center">
                                    <span class="fw-bold"><?= htmlspecialchars($si['username']) ?></span>
                                    <?php if($si['trangThai'] == 'CHO'): ?>
                                        <span class="badge bg-warning text-dark">Chờ phản hồi</span>
                                    <?php elseif($si['trangThai'] == 'CHAP_NHAN'): ?>
                                        <span class="badge bg-success">Đã đồng ý</span>
                                    <?php elseif($si['trangThai'] == 'TU_CHOI'): ?>
                                        <span class="badge bg-danger">Đã từ chối</span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="p-4 text-center text-muted small">Chưa gửi lời mời nào.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php if($myGroup['truongNhomID'] == $svID): ?>
    <div class="modal fade" id="editLimitModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Thay đổi giới hạn thành viên</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_group_limit">
                        <input type="hidden" name="nhomID" value="<?= $myGroup['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label">Giới hạn thành viên mới (Tối thiểu phải bằng sĩ số hiện tại: <?= count($members) ?>)</label>
                            <input type="number" class="form-control" name="gioiHanThanhVien" value="<?= $myGroup['gioiHanThanhVien'] ?>" min="<?= count($members) ?>" max="10" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary">Cập nhật</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

<?php else: ?>
    <!-- CHƯA CÓ NHÓM -->
    <div class="alert alert-info d-flex align-items-center mb-4">
        <i class="bi bi-info-circle-fill fs-4 me-3"></i>
        <div>Bạn chưa tham gia nhóm nào trong lớp học phần này. Hãy <strong>tạo nhóm mới</strong> hoặc <strong>xin vào một nhóm có sẵn</strong> bên dưới.</div>
    </div>

    <?php if(isset($myInvites) && count($myInvites) > 0): ?>
        <h5 class="fw-bold mb-3 text-success">Lời mời vào nhóm dành cho bạn</h5>
        <div class="row mb-4">
            <?php foreach($myInvites as $inv): ?>
                <div class="col-md-6 mb-3">
                    <div class="card border-success shadow-sm">
                        <div class="card-body">
                            <h6 class="fw-bold text-success mb-2">Nhóm: <?= htmlspecialchars($inv['tenNhom']) ?></h6>
                            <p class="small text-muted mb-3">Trưởng nhóm: <?= htmlspecialchars($inv['truongNhom']) ?> | Thành viên: <?= $inv['currentMembers'] ?>/<?= $inv['gioiHanThanhVien'] ?></p>
                            <?php if($inv['currentMembers'] < $inv['gioiHanThanhVien']): ?>
                                <div class="d-flex gap-2">
                                    <form method="POST" class="flex-fill">
                                        <input type="hidden" name="action" value="accept_invite">
                                        <input type="hidden" name="inviteID" value="<?= $inv['inviteID'] ?>">
                                        <input type="hidden" name="nhomID" value="<?= $inv['nhomID'] ?>">
                                        <button class="btn btn-success btn-sm w-100"><i class="bi bi-check-circle"></i> Đồng ý tham gia</button>
                                    </form>
                                    <form method="POST" class="flex-fill">
                                        <input type="hidden" name="action" value="reject_invite">
                                        <input type="hidden" name="inviteID" value="<?= $inv['inviteID'] ?>">
                                        <button class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-x-circle"></i> Từ chối</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div class="text-danger small">Rất tiếc, nhóm này đã nhận đủ thành viên.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-5">
        <div class="card-body">
            <h5 class="fw-bold mb-3">Tạo Nhóm Mới</h5>
            <form method="POST" class="row g-3 align-items-end">
                <input type="hidden" name="action" value="create_group">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Tên nhóm</label>
                    <input type="text" class="form-control" name="tenNhom" required placeholder="VD: Nhóm 1 - Web Dev">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Giới hạn thành viên</label>
                    <input type="number" class="form-control" name="gioiHan" value="3" min="1" max="10" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus-circle me-2"></i> Tạo nhóm</button>
                </div>
            </form>
        </div>
    </div>

    <h5 class="fw-bold mb-3">Các nhóm khác trong lớp</h5>
    <div class="row">
        <?php foreach($otherGroups as $og): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="fw-bold text-primary mb-2"><?= htmlspecialchars($og['tenNhom']) ?></h6>
                        <p class="small text-muted mb-3">
                            Trưởng nhóm: <?= htmlspecialchars($og['truongNhom']) ?><br>
                            Sĩ số: <?= $og['currentMembers'] ?>/<?= $og['gioiHanThanhVien'] ?>
                        </p>
                        
                        <?php if($og['requestStatus'] === 0): ?>
                            <div class="d-flex gap-2">
                                <button class="btn btn-secondary btn-sm flex-fill disabled">Đang chờ duyệt</button>
                                <form method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn hủy yêu cầu xin gia nhập nhóm này?');">
                                    <input type="hidden" name="action" value="cancel_request">
                                    <input type="hidden" name="nhomID" value="<?= $og['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm px-3" title="Hủy yêu cầu"><i class="bi bi-x-circle"></i></button>
                                </form>
                            </div>
                        <?php elseif(!empty($og['topicStatus']) && in_array($og['topicStatus'], ['CHO_DUYET', 'DA_DUYET'])): ?>
                            <button class="btn btn-secondary btn-sm w-100 disabled" title="Nhóm này đã chốt đề tài"><i class="bi bi-lock-fill"></i> Đã chốt đề tài</button>
                        <?php elseif($og['requestStatus'] === 1): ?>
                            <button class="btn btn-secondary btn-sm w-100 disabled" title="Bạn đã từng tham gia nhóm này">Đã từng tham gia</button>
                        <?php elseif($og['currentMembers'] < $og['gioiHanThanhVien']): ?>
                            <?php if($og['requestStatus'] === 2): ?>
                                <button class="btn btn-outline-danger btn-sm w-100" data-bs-toggle="modal" data-bs-target="#joinModal<?= $og['id'] ?>">Xin gia nhập lại</button>
                            <?php else: ?>
                                <button class="btn btn-outline-primary btn-sm w-100" data-bs-toggle="modal" data-bs-target="#joinModal<?= $og['id'] ?>">Xin gia nhập</button>
                            <?php endif; ?>
                        <?php else: ?>
                            <button class="btn btn-light btn-sm w-100 disabled text-danger">Đã đầy</button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Modal xin vào nhóm -->
                <div class="modal fade" id="joinModal<?= $og['id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="POST">
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Xin gia nhập <?= htmlspecialchars($og['tenNhom']) ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="action" value="request_join">
                                    <input type="hidden" name="nhomID" value="<?= $og['id'] ?>">
                                    <div class="mb-3">
                                        <label class="form-label">Lời nhắn cho Trưởng nhóm</label>
                                        <textarea name="loiNhan" class="form-control" rows="3" placeholder="Xin chào, cho mình vào nhóm với nha..."></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                                    <button type="submit" class="btn btn-primary">Gửi yêu cầu</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if(count($otherGroups) == 0): ?>
            <div class="col-12 text-center text-muted">Chưa có nhóm nào được tạo trong lớp này.</div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
