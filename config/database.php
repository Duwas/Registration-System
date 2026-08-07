<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class Database
{
    private $host = "localhost";
    private $db_name = "cnw_k3_725105100";
    private $username = "root";
    private $password = "123456"; // User specified 123456 for Laragon
    public $conn;

    public function getConnection()
    {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4", $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            // Fetch mode object
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
        } catch (PDOException $exception) {
            echo "Lỗi kết nối cơ sở dữ liệu: " . $exception->getMessage();
        }
        return $this->conn;
    }
}

// Kiểm tra xem tài khoản đang đăng nhập có bị xoá khỏi DB chưa
if (isset($_SESSION['user_id'])) {
    $tempDb = new Database();
    $tempConn = $tempDb->getConnection();
    if ($tempConn) {
        $checkStmt = $tempConn->prepare("SELECT id FROM TaiKhoan WHERE id = ?");
        $checkStmt->execute([$_SESSION['user_id']]);
        if ($checkStmt->rowCount() == 0) {
            session_unset();
            session_destroy();
            header("Location: ../index.php?error=deleted");
            exit();
        }

        // Auto-update DotDangKy statuses
        $tempConn->exec("UPDATE DotDangKy SET trangThai = 'DA_DONG' WHERE ngayKetThuc < NOW() AND trangThai != 'DA_DONG'");
        $tempConn->exec("UPDATE DotDangKy SET trangThai = 'DANG_MO' WHERE ngayBatDau <= NOW() AND ngayKetThuc >= NOW() AND trangThai != 'DANG_MO'");
        $tempConn->exec("UPDATE DotDangKy SET trangThai = 'SAP_DIEN_RA' WHERE ngayBatDau > NOW() AND trangThai != 'SAP_DIEN_RA'");
    }
}
