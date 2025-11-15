<?php
require_once 'includes/auth.php';
require_login();
global $pdo;

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="cong_viec_' . date('d-m-Y') . '.xls"');

echo "<table border='1'>";
echo "<tr style='background:#0d6efd;color:white;font-weight:bold'>
        <th>STT</th><th>Tiêu đề</th><th>Mô tả</th><th>Bắt đầu</th><th>Hạn</th><th>Trạng thái</th><th>Tạo lúc</th>
      </tr>";

$stmt = $pdo->prepare("SELECT * FROM tasks WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$tasks = $stmt->fetchAll();

foreach ($tasks as $i => $t) {
    $status = match($t['status']) {
        'pending' => 'Đang chờ',
        'in_progress' => 'Đang làm',
        'completed' => 'Hoàn thành'
    };
    echo "<tr>
            <td>" . ($i+1) . "</td>
            <td>" . htmlspecialchars($t['title']) . "</td>
            <td>" . htmlspecialchars($t['description']) . "</td>
            <td>" . ($t['start_date'] ? date('d/m/Y', strtotime($t['start_date'])) : '') . "</td>
            <td>" . ($t['due_date'] ? date('d/m/Y', strtotime($t['due_date'])) : '') . "</td>
            <td>$status</td>
            <td>" . date('d/m/Y H:i', strtotime($t['created_at'])) . "</td>
          </tr>";
}
echo "</table>";
exit();