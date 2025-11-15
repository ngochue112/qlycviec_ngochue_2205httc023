<?php
require_once 'includes/header.php';
global $pdo;

if ($_POST) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description'] ?? '');
    $due_date = $_POST['due_date'] ?: null;
    $start_date = $_POST['start_date'] ?: null;
    $status = $_POST['status'] ?? 'pending';  // LẤY TRẠNG THÁI TỪ FORM

    if ($title) {
        $stmt = $pdo->prepare("
            INSERT INTO tasks (user_id, title, description, due_date, start_date, status) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$_SESSION['user_id'], $title, $description, $due_date, $start_date, $status]);
        header("Location: tasks.php?success=1");
        exit();
    } else {
        $error = "Vui lòng nhập tiêu đề.";
    }
}
?>

<h2 class="mb-4">Thêm công việc mới</h2>

<?php if (isset($error)): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" class="card p-4 shadow-sm">
  <div class="mb-3">
    <label class="form-label">Tiêu đề <span class="text-danger">*</span></label>
    <input type="text" name="title" class="form-control" required>
  </div>

  <div class="mb-3">
    <label class="form-label">Mô tả</label>
    <textarea name="description" class="form-control" rows="3"></textarea>
  </div>

  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label">Bắt đầu từ</label>
      <input type="date" name="start_date" class="form-control">
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label">Hạn hoàn thành</label>
      <input type="date" name="due_date" class="form-control">
    </div>
  </div>

  <!-- MỚI: CHỌN TRẠNG THÁI KHI TẠO -->
  <div class="mb-3">
    <label class="form-label">Trạng thái</label>
    <select name="status" class="form-select" required>
      <option value="pending">Đang chờ</option>
      <option value="in_progress">Đang làm</option>
      <option value="completed">Hoàn thành</option>
    </select>
  </div>

  <div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">
      <i class="bi bi-plus-circle"></i> Thêm công việc
    </button>
    <a href="tasks.php" class="btn btn-secondary">
      <i class="bi bi-arrow-left"></i> Quay lại
    </a>
  </div>
</form>

<?php require_once 'includes/footer.php'; ?>