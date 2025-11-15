<?php
require_once 'includes/header.php';
global $pdo;

// === 1. XỬ LÝ LỌC, TÌM KIẾM, SẮP XẾP ===
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$sort = $_GET['sort'] ?? 'created_at DESC';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

// === 2. XÂY DỰNG CÂU LỆNH SQL ===
$where = "WHERE t.user_id = ?";
$params = [$_SESSION['user_id']];

if ($search !== '') {
    $where .= " AND (t.title LIKE ? OR t.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status !== '') {
    $where .= " AND t.status = ?";
    $params[] = $status;
}

// Đếm tổng số bản ghi
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks t $where");
$count_stmt->execute($params);
$total_records = $count_stmt->fetchColumn();
$total_pages = max(1, ceil($total_records / $limit));

// Lấy dữ liệu
$valid_sorts = [
    'created_at DESC' => 't.created_at DESC',
    'due_date ASC' => 't.due_date ASC NULLS LAST',
    'title ASC' => 't.title ASC',
    'title DESC' => 't.title DESC'
];
$order = $valid_sorts[$sort] ?? 't.created_at DESC';

$sql = "SELECT t.* FROM tasks t $where ORDER BY $order LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);
$params[] = $limit;
$params[] = $offset;
$stmt->execute($params);
$tasks = $stmt->fetchAll();

// === 3. HÀM HỖ TRỢ ===
function getStatusText($status) {
    return match($status) {
        'pending' => 'Đang chờ',
        'in_progress' => 'Đang làm',
        'completed' => 'Hoàn thành',
        default => 'Không xác định'
    };
}

function getStatusBadge($status) {
    $text = getStatusText($status);
    $class = match($status) {
        'pending' => 'bg-secondary',
        'in_progress' => 'bg-warning text-dark',
        'completed' => 'bg-success',
        default => 'bg-dark'
    };
    return "<span class='badge $class'>$text</span>";
}

function formatDate($date) {
    return $date ? date('d/m/Y', strtotime($date)) : '<em class="text-muted">Chưa có</em>';
}
?>

<h2 class="mb-4">Danh sách công việc chi tiết</h2>

<!-- === FORM TÌM KIẾM + LỌC + SẮP XẾP === -->
<form method="get" class="row g-3 mb-4 align-items-end">
    <div class="col-md-4">
        <input type="text" name="search" class="form-control" placeholder="Tìm tiêu đề, mô tả..." 
               value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">Tất cả trạng thái</option>
            <option value="pending" <?= $status==='pending'?'selected':'' ?>>Đang chờ</option>
            <option value="in_progress" <?= $status==='in_progress'?'selected':'' ?>>Đang làm</option>
            <option value="completed" <?= $status==='completed'?'selected':'' ?>>Hoàn thành</option>
        </select>
    </div>
    <div class="col-md-3">
        <select name="sort" class="form-select">
            <option value="created_at DESC" <?= $sort==='created_at DESC'?'selected':'' ?>>Mới nhất</option>
            <option value="due_date ASC" <?= $sort==='due_date ASC'?'selected':'' ?>>Hạn gần nhất</option>
            <option value="title ASC" <?= $sort==='title ASC'?'selected':'' ?>>Tên A-Z</option>
            <option value="title DESC" <?= $sort==='title DESC'?'selected':'' ?>>Tên Z-A</option>
        </select>
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-funnel"></i> Lọc
        </button>
    </div>
</form>

<!-- === NÚT THÊM + XUẤT EXCEL === -->
<div class="d-flex gap-2 mb-3">
    <a href="add_task.php" class="btn btn-success">
        <i class="bi bi-plus-circle"></i> Thêm công việc
    </a>
    <a href="export_excel.php" class="btn btn-outline-success">
        <i class="bi bi-file-earmark-excel"></i> Xuất Excel
    </a>
</div>

<!-- === BẢNG DỮ LIỆU === -->
<div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
        <thead class="table-primary">
            <tr>
                <th>STT</th>
                <th>Tiêu đề</th>
                <th>Mô tả</th>
                <th>Bắt đầu</th>
                <th>Hạn</th>
                <th>Trạng thái</th>
                <th>Tạo lúc</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($tasks)): ?>
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">
                        <i class="bi bi-inbox"></i> Chưa có công việc nào.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($tasks as $index => $task): 
                    $is_overdue = $task['due_date'] && $task['due_date'] < date('Y-m-d') && $task['status'] !== 'completed';
                ?>
                    <tr class="<?= $is_overdue ? 'table-danger' : '' ?>">
                        <td><?= $offset + $index + 1 ?></td>
                        <td>
                            <strong><?= htmlspecialchars($task['title']) ?></strong>
                            <?php if ($is_overdue): ?>
                                <span class="badge bg-danger ms-2">Quá hạn</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $task['description'] 
                                ? nl2br(htmlspecialchars(substr($task['description'], 0, 100))) . (strlen($task['description']) > 100 ? '...' : '')
                                : '<em class="text-muted">Không có</em>' 
                            ?>
                        </td>
                        <td><?= formatDate($task['start_date']) ?></td>
                        <td><?= formatDate($task['due_date']) ?></td>
                        <td><?= getStatusBadge($task['status']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($task['created_at'])) ?></td>
                        <td>
                            <a href="edit_task.php?id=<?= $task['id'] ?>" class="btn btn-sm btn-outline-primary" title="Sửa">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="delete_task.php?id=<?= $task['id'] ?>" 
                               class="btn btn-sm btn-outline-danger" 
                               onclick="return confirm('Xóa công việc này?')" title="Xóa">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- === PHÂN TRANG === -->
<?php if ($total_pages > 1): ?>
<nav aria-label="Page navigation">
    <ul class="pagination justify-content-center">
        <!-- Trang trước -->
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&status=<?= $status ?>&sort=<?= $sort ?>" 
               <?= $page <= 1 ? 'tabindex="-1"' : '' ?>>Trước</a>
        </li>

        <!-- Các trang -->
        <?php 
        $start = max(1, $page - 2);
        $end = min($total_pages, $page + 2);
        for ($i = $start; $i <= $end; $i++): 
        ?>
            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= $status ?>&sort=<?= $sort ?>">
                    <?= $i ?>
                </a>
            </li>
        <?php endfor; ?>

        <!-- Trang sau -->
        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
            <a class="page-link" href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&status=<?= $status ?>&sort=<?= $sort ?>" 
               <?= $page >= $total_pages ? 'tabindex="-1"' : '' ?>>Sau</a>
        </li>
    </ul>
</nav>
<?php endif; ?>

<!-- === THỐNG KÊ NHỎ === -->
<?php if ($total_records > 0): ?>
<div class="text-center text-muted small mt-3">
    Hiển thị <?= count($tasks) ?> / <?= $total_records ?> công việc
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>