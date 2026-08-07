<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ thống quản lý đăng ký đề tài</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= isset($is_root) ? '' : '../' ?>assets/css/style.css">
</head>
<body>
<?php if(isset($_SESSION['user_id'])): ?>
<div class="app-container">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <i class="bi bi-book-half"></i> Quản lý Đề tài
        </div>
        <ul class="sidebar-menu">
            <?php if($_SESSION['role'] == 3): // Admin ?>
                <li><a href="<?= isset($is_root) ? '' : '../' ?>dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                <li><a href="<?= isset($is_root) ? '' : '../' ?>admin/hocphan.php"><i class="bi bi-journal-bookmark me-2"></i> QL Học phần</a></li>
                <li><a href="<?= isset($is_root) ? '' : '../' ?>lophocphan.php"><i class="bi bi-diagram-3 me-2"></i> QL Lớp học phần</a></li>
                <li><a href="<?= isset($is_root) ? '' : '../' ?>admin/taikhoan.php"><i class="bi bi-people me-2"></i> QL Tài khoản</a></li>
            <?php elseif($_SESSION['role'] == 2): // Giảng viên ?>
                <li><a href="<?= isset($is_root) ? '' : '../' ?>dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                <li><a href="<?= isset($is_root) ? '' : '../' ?>lophocphan.php"><i class="bi bi-diagram-3 me-2"></i> Lớp phụ trách</a></li>
                <li><a href="<?= isset($is_root) ? '' : '../' ?>giangvien/dotdangky.php"><i class="bi bi-calendar-event me-2"></i> Đợt đăng ký</a></li>
                <li><a href="<?= isset($is_root) ? '' : '../' ?>giangvien/detai.php"><i class="bi bi-list-task me-2"></i> Quản lý Đề tài</a></li>
            <?php elseif($_SESSION['role'] == 1): // Sinh viên ?>
                <li><a href="<?= isset($is_root) ? '' : '../' ?>dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                <li><a href="<?= isset($is_root) ? '' : '../' ?>sinhvien/nhom.php"><i class="bi bi-people me-2"></i> Nhóm của tôi</a></li>
                <li><a href="<?= isset($is_root) ? '' : '../' ?>sinhvien/detai.php"><i class="bi bi-journal-text me-2"></i> Đăng ký đề tài</a></li>
            <?php endif; ?>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <header class="header shadow-sm">
            <div>
                <button class="btn btn-light d-md-none"><i class="bi bi-list"></i></button>
            </div>
            <div class="header-user dropdown">
                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 35px; height: 35px;">
                        <?= strtoupper(substr($_SESSION['username'], 0, 1)) ?>
                    </div>
                    <span class="fw-semibold"><?= htmlspecialchars($_SESSION['username']) ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                    <li><a class="dropdown-item" href="#"><i class="bi bi-person me-2"></i> Hồ sơ</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="<?= isset($is_root) ? '' : '../' ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i> Đăng xuất</a></li>
                </ul>
            </div>
        </header>

        <!-- Content Body -->
        <div class="content-body">
<?php endif; ?>
