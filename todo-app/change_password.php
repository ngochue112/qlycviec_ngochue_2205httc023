<?php
require_once 'includes/header.php';
global $pdo;

if ($_POST) {
    $current = $_POST['current'];
    $new = $_POST['new'];
    $confirm = $_POST['confirm'];

    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (password_verify($current, $user['password'])) {
        if ($new === $confirm && strlen($new) >= 6) {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $_SESSION['user_id']]);
            $success = "Đổi mật khẩu thành công!";
        } else {
            $error = "Mật khẩu mới không khớp hoặc quá ngắn.";
        }
    } else {
        $error = "Mật khẩu hiện tại sai.";
    }
}
?>

<h2 class="mb-4">Đổi mật khẩu</h2>

<?php if (isset($success)): ?>
  <div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>
<?php if (isset($error)): ?>
  <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<form method="post" class="card p-4 shadow-sm">
  <div class="mb-3">
    <label class="form-label">Mật khẩu hiện tại</label>
    <input type="password" name="current" class="form-control" required>
  </div>
  <div class="mb-3">
    <label class="form-label">Mật khẩu mới</label>
    <input type="password" name="new" class="form-control" minlength="6" required>
  </div>
  <div class="mb-3">
    <label class="form-label">Xác nhận mật khẩu mới</label>
    <input type="password" name="confirm" class="form-control" minlength="6" required>
  </div>
  <div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">Đổi mật khẩu</button>
    <a href="profile.php" class="btn btn-secondary">Quay lại</a>
  </div>
</form>

<?php require_once 'includes/footer.php'; ?>