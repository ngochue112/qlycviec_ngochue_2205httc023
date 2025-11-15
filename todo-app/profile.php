<?php
require_once 'includes/header.php';
global $pdo;

// LẤY THÔNG TIN NGƯỜI DÙNG
$stmt = $pdo->prepare("SELECT username, email, avatar, created_at FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// XỬ LÝ CẬP NHẬT HỒ SƠ
if ($_POST) {
    $email = trim($_POST['email']);
    $upload_ok = true;
    $avatar_path = $user['avatar'] ?? 'default.jpg';

    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $file = $_FILES['avatar'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($ext, $allowed) && $file['size'] <= 2 * 1024 * 1024) {
            $new_name = uniqid('avatar_') . '.' . $ext;
            $upload_path = "assets/uploads/" . $new_name;
            
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                if ($user['avatar'] && $user['avatar'] !== 'default.jpg' && file_exists("assets/uploads/" . $user['avatar'])) {
                    unlink("assets/uploads/" . $user['avatar']);
                }
                $avatar_path = $new_name;
            } else {
                $upload_ok = false;
                $error = "Lỗi khi tải ảnh lên.";
            }
        } else {
            $upload_ok = false;
            $error = "Chỉ chấp nhận file JPG, PNG, GIF và kích thước ≤ 2MB.";
        }
    }

    if ($upload_ok && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare("UPDATE users SET email = ?, avatar = ? WHERE id = ?");
        $stmt->execute([$email, $avatar_path, $_SESSION['user_id']]);
        $success = "Cập nhật hồ sơ thành công!";
        $user['email'] = $email;
        $user['avatar'] = $avatar_path;
    } else if ($upload_ok) {
        $error = "Email không hợp lệ.";
    }
}

$avatar_url = "assets/uploads/" . ($user['avatar'] ?? 'default.jpg');
?>

<h2 class="mb-4">Hồ sơ cá nhân</h2>

<?php if (isset($success)): ?>
  <div class="alert alert-success alert-dismissible fade show">
    <?= htmlspecialchars($success) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<?php if (isset($error)): ?>
  <div class="alert alert-danger alert-dismissible fade show">
    <?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<div class="row g-4">
  <!-- CỘT TRÁI: AVATAR CĂN GIỮA -->
  <div class="col-lg-4">
    <div class="card shadow-sm h-100">
      <div class="card-body text-center d-flex flex-column justify-content-center align-items-center p-4">
        <!-- AVATAR CĂN GIỮA -->
        <div class="position-relative mb-3">
          <img src="<?= $avatar_url ?>" 
               class="rounded-circle img-fluid" 
               width="160" height="160" 
               alt="Avatar" 
               style="object-fit: cover; border: 5px solid #0d6efd; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
        </div>

        <h5 class="mb-1"><strong><?= htmlspecialchars($user['username']) ?></strong></h5>
        <p class="text-muted mb-1">
          <i class="bi bi-envelope-fill"></i> <?= htmlspecialchars($user['email'] ?? 'Chưa có email') ?>
        </p>
        <p class="text-muted small mb-3">
          <i class="bi bi-calendar-check"></i> Tham gia: <?= date('d/m/Y', strtotime($user['created_at'])) ?>
        </p>

        <a href="change_password.php" class="btn btn-outline-primary w-75">
          <i class="bi bi-key"></i> Đổi mật khẩu
        </a>
      </div>
    </div>
  </div>

  <!-- CỘT PHẢI: FORM CẬP NHẬT -->
  <div class="col-lg-8">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-primary text-white">
        <h6 class="mb-0"><i class="bi bi-pencil-square"></i> Cập nhật thông tin</h6>
      </div>
      <div class="card-body">
        <form method="post" enctype="multipart/form-data">
          <div class="mb-3">
            <label class="form-label">Tên người dùng</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled>
            <small class="text-muted">Không thể thay đổi tên đăng nhập.</small>
          </div>

          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" 
                   value="<?= htmlspecialchars($user['email'] ?? '') ?>" placeholder="you@example.com">
          </div>

          <div class="mb-3">
            <label class="form-label">Ảnh đại diện</label>
            <input type="file" name="avatar" class="form-control" accept="image/*">
            <small class="text-muted">JPG, PNG, GIF. Tối đa 2MB.</small>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-check-circle"></i> Cập nhật hồ sơ
            </button>
            <a href="index.php" class="btn btn-secondary">
              <i class="bi bi-arrow-left"></i> Quay lại
            </a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- THỐNG KÊ -->
<div class="row mt-4 g-3">
  <?php
  $stats = [
    ['Tổng công việc', 'bi-list-task', $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ?")->execute([$_SESSION['user_id']]) ? $pdo->query("SELECT COUNT(*) FROM tasks WHERE user_id = {$_SESSION['user_id']}")->fetchColumn() : 0, 'primary'],
    ['Đã hoàn thành', 'bi-check-circle', $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'completed'")->execute([$_SESSION['user_id']]) ? $pdo->query("SELECT COUNT(*) FROM tasks WHERE user_id = {$_SESSION['user_id']} AND status = 'completed'")->fetchColumn() : 0, 'success'],
    ['Đang làm', 'bi-hourglass-split', $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'in_progress'")->execute([$_SESSION['user_id']]) ? $pdo->query("SELECT COUNT(*) FROM tasks WHERE user_id = {$_SESSION['user_id']} AND status = 'in_progress'")->fetchColumn() : 0, 'warning'],
    ['Quá hạn', 'bi-exclamation-triangle', $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND due_date < CURDATE() AND status != 'completed'")->execute([$_SESSION['user_id']]) ? $pdo->query("SELECT COUNT(*) FROM tasks WHERE user_id = {$_SESSION['user_id']} AND due_date < CURDATE() AND status != 'completed'")->fetchColumn() : 0, 'danger']
  ];
  foreach ($stats as $stat):
  ?>
  <div class="col-md-3">
    <div class="card text-center shadow-sm h-100">
      <div class="card-body">
        <h3 class="text-<?= $stat[3] ?>"><?= $stat[2] ?></h3>
        <p class="mb-0 text-muted"><i class="<?= $stat[1] ?>"></i> <?= $stat[0] ?></p>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php require_once 'includes/footer.php'; ?>