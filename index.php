<?php
require_once 'config/database.php';

// Khởi tạo DB
$db = new Database();
$conn = $db->getConnection();

$error = isset($_GET['error']) ? $_GET['error'] : '';

// Xác thực lại tài khoản trong CSDL nếu đang có session
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT status FROM TaiKhoan WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userCheck = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$userCheck || $userCheck['status'] != 1) {
        session_unset();
        session_destroy();
        $error = "Tài khoản của bạn đã bị khóa hoặc không tồn tại.";
    }
}

// Chuyển hướng người dùng đã đăng nhập vào các thư mục tương ứng
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    if ($role == 3) header("Location: admin/dashboard.php");
    elseif ($role == 2) header("Location: giangvien/dashboard.php");
    else header("Location: sinhvien/dashboard.php");
    exit();
}

// Xử lý Login Form Submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.";
    } else {
        $query = "SELECT id, username, password, role, status FROM TaiKhoan WHERE username = :username LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row['status'] == 0) {
                $error = "Tài khoản của bạn đã bị khóa.";
            } else {
                if (password_verify($password, $row['password'])) {
                    // Đăng nhập thành công
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['role'] = $row['role'];

                    // Chuyển hướng
                    if ($row['role'] == 3) header("Location: admin/dashboard.php");
                    elseif ($row['role'] == 2) header("Location: giangvien/dashboard.php");
                    else header("Location: sinhvien/dashboard.php");
                    exit();
                } else {
                    $error = "Mật khẩu không chính xác.";
                }
            }
        } else {
            $error = "Tài khoản không tồn tại.";
        }
    }
}

// Gọi header chung (nó sẽ tự xử lý không in sidebar vì chưa đăng nhập)
$is_root = true;
require_once 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1 class="auth-title">Đăng nhập</h1>
            <p class="text-secondary">Hệ thống quản lý đăng ký đề tài</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group mb-4">
                <label for="username" class="form-label">Tên đăng nhập</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                    <input type="text" class="form-control" id="username" name="username" placeholder="Nhập tên đăng nhập" required>
                </div>
            </div>

            <div class="form-group mb-4">
                <label for="password" class="form-label">Mật khẩu</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Nhập mật khẩu" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fs-5 shadow-sm">
                Đăng nhập <i class="bi bi-box-arrow-in-right ms-2"></i>
            </button>
        </form>
        
        <div class="text-center mt-4">
            <small class="text-muted">Tài khoản mặc định: admin / admin123</small>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
