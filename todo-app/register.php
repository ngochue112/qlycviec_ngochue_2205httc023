<?php
require_once 'config/database.php';
global $pdo;

if ($_POST) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $email = trim($_POST['email'] ?? '');

    if ($username && $password) {
        // KIỂM TRA USERNAME TRÙNG
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = "Tên đăng nhập đã tồn tại.";
        } else {
            // BĂM MẬT KHẨU
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, email) VALUES (?, ?, ?)");
            $stmt->execute([$username, $hashed, $email ?: null]);
            header("Location: login.php?registered=1");
            exit();
        }
    } else {
        $error = "Vui lòng nhập đầy đủ.";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Đăng ký</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
</head>
<body class="bg-light">
<div class="container mt-5">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="card shadow">
        <div class="card-header bg-primary text-white text-center">
          <h4>Đăng ký tài khoản</h4>
        </div>
        <div class="card-body p-4">
          <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>
          <form method="post">
            <div class="mb-3">
              <label class="form-label">Tên đăng nhập</label>
              <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Mật khẩu</label>
              <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Email (tùy chọn)</label>
              <input type="email" name="email" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary w-100">Đăng ký</button>
          </form>
          <p class="text-center mt-3">
            Đã có tài khoản? <a href="login.php">Đăng nhập</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>