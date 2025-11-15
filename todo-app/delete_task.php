<?php
require_once 'includes/auth.php';
require_login();
global $pdo;

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
header('Location: index.php?deleted=1');
exit();
?>