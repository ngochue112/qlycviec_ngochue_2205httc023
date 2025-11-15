<?php
require_once 'includes/auth.php';
require_login();
global $pdo;

if ($_POST) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email'] ?? '');
    $user_id = $_SESSION['user_id'];

    // Kiểm tra username trùng (trừ chính user đang sửa)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $stmt->execute([$username, $user_id]);
    if ($stmt->fetch()) {
        $error = "Tên đăng nhập đã tồn tại.";
    } else {
        $updates = ["username = ?"];
        $params = [$username];

        if ($email !== '') {
            $updates[] = "email = ?";
            $params[] = $email;
        }

        // Xử lý upload ảnh
        if (!empty($_FILES['avatar']['name'])) {
            $file = $_FILES['avatar'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            // Kiểm tra định dạng
            if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                $error = "Chỉ chấp nhận file JPG hoặc PNG.";
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $error = "Ảnh không được quá 2MB.";
            } else {
                // Tạo tên file mới: user_id + timestamp
                $new_name = $user_id . '_' . time() . '.' . $ext;
                $target = "assets/uploads/" . $new_name;

                if (move_uploaded_file($file['tmp_name'], $target)) {
                    // Lấy ảnh cũ để xóa
                    $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $old_avatar = $stmt->fetchColumn();

                    $updates[] = "avatar = ?";
                    $params[] = $new_name;

                    // Xóa ảnh cũ (nếu không phải default)
                    if ($old_avatar && $old_avatar !== 'default.jpg' && file_exists("assets/uploads/$old_avatar")) {
                        unlink("assets/uploads/$old_avatar");
                    }
                } else {
                    $error = "Lỗi upload ảnh.";
                }
            }
        }

        // Nếu không có lỗi → Cập nhật CSDL
        if (!isset($error)) {
            $params[] = $user_id; // WHERE id = ?
            $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            // Cập nhật session
            $_SESSION['username'] = $username;

            header("Location: profile.php?success=1");
            exit();
        }
    }
}

// Nếu có lỗi → quay lại profile
header("Location: profile.php?error=" . urlencode($error ?? 'Lỗi không xác định'));
exit();
?>