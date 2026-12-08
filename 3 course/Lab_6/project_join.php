<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_is_valid()) redirect('zavd3.php');
$projectId = filter_var($_POST['project_id'] ?? '', FILTER_VALIDATE_INT);
if (!$projectId || $projectId < 1) redirect('zavd3.php');
ensure_project_members_table($conn);
$user = current_user();
$stmt = $conn->prepare('INSERT IGNORE INTO project_members (project_id, user_id) SELECT id, ? FROM projects WHERE id=?');
$stmt->bind_param('ii', $user['id'], $projectId);
$stmt->execute();
flash('Ви приєдналися до проєкту. Тепер можете спільно працювати з його завданнями.');
redirect('zavd3.php?id='.$projectId);
