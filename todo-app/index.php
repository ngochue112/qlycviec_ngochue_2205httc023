<?php require_once 'includes/header.php'; 
global $pdo;

$events = [];

// LẤY CÔNG VIỆC CÓ NGÀY
$stmt = $pdo->prepare("
    SELECT id, title, description, start_date, due_date, status 
    FROM tasks 
    WHERE user_id = ? AND start_date IS NOT NULL AND due_date IS NOT NULL
");
$stmt->execute([$_SESSION['user_id']]);
$tasks = $stmt->fetchAll();

foreach ($tasks as $task) {
    $title = htmlspecialchars($task['title']);
    $desc = $task['description'] ? nl2br(htmlspecialchars($task['description'])) : '<em class="text-muted">Không có ghi chú</em>';
    $status = $task['status'];
    $taskId = $task['id'];

    $color = $status == 'completed' ? '#198754' : 
             ($status == 'in_progress' ? '#0d6efd' : '#ffc107');

    $start = new DateTime($task['start_date']);
    $end = new DateTime($task['due_date']);
    $end->modify('+1 day'); // Bao gồm ngày kết thúc

    $period = new DatePeriod($start, new DateInterval('P1D'), $end);

    foreach ($period as $date) {
        $dateStr = $date->format('Y-m-d');
        $dayTitle = $title . " (" . $date->format('d/m') . ")";

        $events[] = [
            'title' => $dayTitle,
            'start' => $dateStr,
            'allDay' => true,
            'backgroundColor' => $color,
            'borderColor' => $color,
            'textColor' => '#fff',
            'classNames' => ['event-day', 'fw-bold'],
            'description' => "<strong>$title</strong><hr class='my-1'>$desc",
            'taskId' => $taskId,
            'status' => $status
        ];
    }
}
?>

<h2 class="mb-4">Lịch công việc – Ghi chú chi tiết</h2>

<div class="card shadow-sm">
  <div class="card-body p-3">
    <div id="calendar"></div>
  </div>
</div>

<div class="mt-3 d-flex gap-2">
  <a href="tasks.php" class="btn btn-primary">Xem danh sách</a>
  <a href="add_task.php" class="btn btn-success">Thêm công việc</a>
</div>

<!-- MODAL CHI TIẾT -->
<div class="modal fade" id="taskModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Chi tiết công việc</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="modalBody"></div>
      <div class="modal-footer">
        <a href="#" id="editLink" class="btn btn-outline-primary">Chỉnh sửa</a>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
      </div>
    </div>
  </div>
</div>

<!-- FullCalendar + Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet"/>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    const modal = new bootstrap.Modal('#taskModal');
    const modalBody = document.getElementById('modalBody');
    const editLink = document.getElementById('editLink');

    const calendar = new FullCalendar.Calendar(calendarEl, {
      initialView: 'dayGridMonth',
      headerToolbar: {
        left: 'prev,next today',
        center: 'title',
        right: 'dayGridMonth,timeGridWeek'
      },
      events: <?= json_encode($events) ?>,
      eventDidMount: function(info) {
        // In đậm + tooltip
        const el = info.el;
        el.style.fontWeight = 'bold';
        el.style.fontSize = '0.8rem';
        el.style.padding = '2px 4px';
        el.title = info.event.extendedProps.description.replace(/<[^>]*>/g, '');
      },
      eventClick: function(info) {
        const e = info.event;
        modalBody.innerHTML = e.extendedProps.description;
        editLink.href = `edit_task.php?id=${e.extendedProps.taskId}`;
        modal.show();
      },
      locale: 'vi',
      height: 'auto',
      dayMaxEventRows: true,
      moreLinkClick: 'popover'
    });
    calendar.render();
  });
</script>

<?php require_once 'includes/footer.php'; ?>