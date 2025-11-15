<?php
require_once 'includes/header.php';
global $pdo;

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$task = $stmt->fetch();

if (!$task) {
    header("Location: tasks.php");
    exit();
}

if ($_POST) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description'] ?? '');
    $start_date = $_POST['start_date'] ?: null;  // BẮT ĐẦU
    $due_date = $_POST['due_date'] ?: null;      // HẠN
    $status = $_POST['status'];

    if ($title) {
        $stmt = $pdo->prepare("
            UPDATE tasks 
            SET title = ?, description = ?, start_date = ?, due_date = ?, status = ? 
            WHERE id = ?
        ");
        $stmt->execute([$title, $description, $start_date, $due_date, $status, $id]);
        header("Location: tasks.php?updated=1");
        exit();
    } else {
        $error = "Vui lòng nhập tiêu đề.";
    }
}
?>

<h2 class="mb-4">Chỉnh sửa công việc</h2>

<?php if (isset($error)): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" class="card p-4 shadow-sm">
  <div class="mb-3">
    <label class="form-label">Tiêu đề <span class="text-danger">*</span></label>
    <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($task['title']) ?>" required>
  </div>

  <div class="mb-3">
    <label class="form-label">Mô tả</label>
    <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($task['description']) ?></textarea>
  </div>

  <!-- BẮT ĐẦU TRƯỚC -->
  <div class="mb-3">
    <label class="form-label">Bắt đầu từ</label>
    <input type="date" name="start_date" class="form-control" 
           value="<?= $task['start_date'] ?>">
  </div>

  <!-- SAU ĐÓ MỚI LÀ HẠN -->
  <div class="mb-3">
    <label class="form-label">Hạn hoàn thành</label>
    <input type="date" name="due_date" class="form-control" 
           value="<?= $task['due_date'] ?>">
  </div>

  <div class="mb-3">
    <label class="form-label">Trạng thái</label>
    <select name="status" class="form-select">
      <option value="pending" <?= $task['status']=='pending'?'selected':'' ?>>Đang chờ</option>
      <option value="in_progress" <?= $task['status']=='in_progress'?'selected':'' ?>>Đang làm</option>
      <option value="completed" <?= $task['status']=='completed'?'selected':'' ?>>Hoàn thành</option>
    </select>
  </div>

  <div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">Cập nhật</button>
    <a href="tasks.php" class="btn btn-secondary">Quay lại</a>
  </div>
</form>

<?php require_once 'includes/footer.php'; ?>