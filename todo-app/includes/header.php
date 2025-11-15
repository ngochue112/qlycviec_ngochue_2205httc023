<?php 
require_once 'auth.php'; 
require_login(); 

global $pdo;
$stmt = $pdo->prepare("SELECT username, avatar FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
$avatar = $user['avatar'] ?? 'default.jpg';
$avatar_path = "assets/uploads/" . htmlspecialchars($avatar);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Quản lý công việc</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"/>
  <link rel="stylesheet" href="assets/style.css"/>
</head>
<body class="bg-light">

<div class="d-flex min-vh-100">
  <!-- SIDEBAR CỐ ĐỊNH CHIỀU CAO 100% -->
  <div class="bg-primary text-white d-flex flex-column" style="width: 250px; min-height: 100vh;">
    <!-- Header Sidebar -->
    <div class="p-3 text-center border-bottom">
      <img src="<?= $avatar_path ?>" class="rounded-circle mb-2" width="70" height="70" alt="Avatar">
      <h6 class="mb-0"><?= htmlspecialchars($user['username']) ?></h6>
    </div>

    <!-- Menu -->
    <div class="flex-grow-1 overflow-auto p-2">
      <div class="list-group list-group-flush">
        <a href="index.php" class="list-group-item bg-primary text-white border-0 py-3 rounded-0">
          <i class="bi bi-house"></i> Trang chủ
        </a>
        <a href="tasks.php" class="list-group-item bg-primary text-white border-0 py-3 rounded-0">
          <i class="bi bi-list-check"></i> Danh sách công việc
        </a>
        <a href="add_task.php" class="list-group-item bg-primary text-white border-0 py-3 rounded-0">
          <i class="bi bi-plus-circle"></i> Thêm công việc
        </a>
        <a href="profile.php" class="list-group-item bg-primary text-white border-0 py-3 rounded-0">
          <i class="bi bi-person-circle"></i> Hồ sơ
        </a>
      </div>
    </div>

    <!-- Logout ở dưới cùng -->
    <div class="p-3 border-top">
      <a href="logout.php" class="btn btn-outline-light w-100">
        <i class="bi bi-box-arrow-right"></i> Đăng xuất
      </a>
    </div>
  </div>

  <!-- MAIN CONTENT -->
  <div class="flex-grow-1 d-flex flex-column">
    <!-- Top Navbar -->
    <nav class="navbar navbar-light bg-white shadow-sm">
      <div class="container-fluid">
        <button class="btn btn-primary d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
          <i class="bi bi-list"></i> Menu
        </button>
        <div class="d-flex align-items-center">
          <img src="<?= $avatar_path ?>" class="rounded-circle me-2" width="35" height="35" alt="Avatar">
          <span>Xin chào, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
        </div>
      </div>
    </nav>

    <!-- Nội dung chính -->
    <div class="container flex-grow-1 py-4">