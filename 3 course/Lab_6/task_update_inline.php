<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_is_valid()) {
    flash('Некоректний запит. Оновіть сторінку.', 'error');
    redirect('zavd2.php');
}
$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
$field = (string)($_POST['field'] ?? '');
$value = trim((string)($_POST['value'] ?? ''));
if (!$id || $id < 1) { flash('Завдання не знайдено.', 'error'); redirect('zavd2.php'); }
$stmt = $conn->prepare('SELECT * FROM tasks WHERE id=?');
$stmt->bind_param('i', $id);
$stmt->execute();
$task = $stmt->get_result()->fetch_assoc();
if (!$task) { flash('Завдання не знайдено.', 'error'); redirect('zavd2.php'); }
if (!can_edit_task($conn, $task)) { http_response_code(403); exit('Немає прав для редагування цього завдання.'); }
$allowed = [
    'title' => ['Назва', 200],
    'description' => ['Опис', 5000],
    'status' => ['Статус', 30],
    'priority' => ['Пріоритет', 30],
    'due_date' => ['Термін виконання', 10]
];
if (!isset($allowed[$field])) { flash('Це поле не можна редагувати тут.', 'error'); redirect('zavd4.php?id='.$id); }
if ($field === 'title' && $value === '') { flash('Назва не може бути порожньою.', 'error'); redirect('zavd4.php?id='.$id); }
if (mb_strlen($value) > $allowed[$field][1]) { flash('Значення задовге.', 'error'); redirect('zavd4.php?id='.$id); }
if ($field === 'status' && !in_array($value, ['Нове','В процесі','Завершено'], true)) { flash('Невідомий статус.', 'error'); redirect('zavd4.php?id='.$id); }
if ($field === 'priority' && !in_array($value, ['Низький','Середній','Високий'], true)) { flash('Невідомий пріоритет.', 'error'); redirect('zavd4.php?id='.$id); }
if ($field === 'due_date' && $value !== '' && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || !checkdate((int)$m[2],(int)$m[3],(int)$m[1]))) { flash('Некоректна дата.', 'error'); redirect('zavd4.php?id='.$id); }
if ($field === 'due_date' && $value === '') $value = null;
$sql = "UPDATE tasks SET `$field`=? WHERE id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('si', $value, $id);
if ($stmt->execute()) flash('Зміни збережено.'); else flash('Не вдалося зберегти зміни.', 'error');
redirect('zavd4.php?id='.$id);
