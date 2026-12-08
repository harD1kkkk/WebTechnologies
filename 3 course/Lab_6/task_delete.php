<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/image_upload.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_is_valid()) {
    flash('Некоректний запит на видалення.', 'error');
    redirect('zavd2.php');
}
$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    flash('Некоректний номер завдання.', 'error');
    redirect('zavd2.php');
}
$stmt = $conn->prepare('SELECT user_id, project_id, image_path, thumbnail_path FROM tasks WHERE id=?');
$stmt->bind_param('i', $id);
$stmt->execute();
$task = $stmt->get_result()->fetch_assoc();
if (!$task) {
    flash('Завдання не знайдено.', 'error');
    redirect('zavd2.php');
}
if (!can_delete_task($conn, $task)) {
    flash('Видаляти завдання може його відповідальний, власник проєкту або адміністратор.', 'error');
    redirect('zavd4.php?id=' . $id);
}
$stmt = $conn->prepare('DELETE FROM tasks WHERE id=?');
$stmt->bind_param('i', $id);
if ($stmt->execute() && $stmt->affected_rows > 0) {
    delete_task_images($task['image_path'], $task['thumbnail_path']);
    flash('Завдання видалено.');
} else {
    flash('Не вдалося видалити завдання.', 'error');
}
redirect('zavd2.php');
