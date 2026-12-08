<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/image_upload.php';
require_login();

$pageTitle = 'Нове завдання';
$rootPrefix = '';
$user = current_user();
$statuses = ['Нове', 'В процесі', 'Завершено'];
$priorities = ['Низький', 'Середній', 'Високий'];
$projects = $conn->query('SELECT id, name FROM projects ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$task = [
    'title' => '',
    'description' => '',
    'status' => 'Нове',
    'priority' => 'Середній',
    'project_id' => '',
    'due_date' => ''
];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        $error = 'Форма застаріла. Оновіть сторінку та спробуйте ще раз.';
    } else {
        $task['title'] = trim((string)($_POST['title'] ?? ''));
        $task['description'] = trim((string)($_POST['description'] ?? ''));
        $task['status'] = (string)($_POST['status'] ?? 'Нове');
        $task['priority'] = (string)($_POST['priority'] ?? 'Середній');
        $task['project_id'] = (int)($_POST['project_id'] ?? 0);
        $task['due_date'] = trim((string)($_POST['due_date'] ?? ''));

        $projectIds = array_map(fn($row) => (int)$row['id'], $projects);
        $validDate = true;
        if ($task['due_date'] !== '') {
            $validDate = (bool)preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $task['due_date'], $m)
                && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
        }

        if ($task['title'] === '' || mb_strlen($task['title']) > 200) {
            $error = 'Назва завдання обов’язкова та має містити не більше 200 символів.';
        } elseif (mb_strlen($task['description']) > 5000) {
            $error = 'Опис має містити не більше 5000 символів.';
        } elseif (!in_array($task['status'], $statuses, true) || !in_array($task['priority'], $priorities, true)) {
            $error = 'Виберіть коректні статус і пріоритет.';
        } elseif (!in_array($task['project_id'], $projectIds, true)) {
            $error = 'Виберіть наявний проєкт.';
        } elseif (!$validDate) {
            $error = 'Вкажіть коректну дату виконання.';
        } else {
            $newImage = null;
            try {
                if (isset($_FILES['image'])) {
                    $newImage = create_task_image($_FILES['image']);
                }
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }

            if (!$error) {
                $imagePath = $newImage['image_path'] ?? null;
                $thumbPath = $newImage['thumbnail_path'] ?? null;
                $dueDate = $task['due_date'] === '' ? null : $task['due_date'];
                $ownerId = (int)$user['id']; // звичайний користувач створює завдання лише для себе

                $stmt = $conn->prepare('INSERT INTO tasks (title, description, status, priority, user_id, project_id, due_date, image_path, thumbnail_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->bind_param(
                    'ssssiisss',
                    $task['title'],
                    $task['description'],
                    $task['status'],
                    $task['priority'],
                    $ownerId,
                    $task['project_id'],
                    $dueDate,
                    $imagePath,
                    $thumbPath
                );

                if ($stmt->execute()) {
                    ensure_project_members_table($conn);
                    $memberStmt = $conn->prepare('INSERT IGNORE INTO project_members (project_id, user_id) VALUES (?, ?)');
                    $memberStmt->bind_param('ii', $task['project_id'], $ownerId);
                    $memberStmt->execute();
                    flash('Завдання створено.');
                    redirect('zavd4.php?id=' . $stmt->insert_id);
                }

                if ($newImage) {
                    delete_task_images($newImage['image_path'], $newImage['thumbnail_path']);
                }
                $error = 'Не вдалося зберегти завдання. Перевірте дані та повторіть спробу.';
            }
        }
    }
}
require 'includes/header.php';
?>
<div class="breadcrumb"><a href="zavd1.php">Головна</a><span>/</span><a href="zavd2.php">Завдання</a><span>/</span><span>Нове завдання</span></div>
<section class="form-page"><div class="page-heading"><div class="eyebrow">НОВИЙ ЗАПИС</div><h1>Створити завдання</h1><p>Завдання буде закріплено за вами як відповідальним користувачем.</p></div>
    <div class="admin-form-card">
        <?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
        <?php if (!$projects): ?><div class="notice error">Поки немає жодного проєкту, до якого можна додати завдання. Зверніться до адміністратора.</div><?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="form-grid"><?php csrf_field(); ?>
            <label class="full-field">Назва завдання<input type="text" name="title" maxlength="200" required value="<?= h($task['title']) ?>"></label>
            <label class="full-field">Опис<textarea name="description" rows="5" maxlength="5000" placeholder="Опишіть завдання..."><?= h($task['description']) ?></textarea></label>
            <label>Статус<select name="status"><?php foreach ($statuses as $option): ?><option value="<?= h($option) ?>" <?= $task['status'] === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?></select></label>
            <label>Пріоритет<select name="priority"><?php foreach ($priorities as $option): ?><option value="<?= h($option) ?>" <?= $task['priority'] === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?></select></label>
            <label>Проєкт<select name="project_id" required><?php foreach ($projects as $item): ?><option value="<?= (int)$item['id'] ?>" <?= (int)$task['project_id'] === (int)$item['id'] ? 'selected' : '' ?>><?= h($item['name']) ?></option><?php endforeach; ?></select></label>
            <label>Термін виконання<input type="date" name="due_date" value="<?= h($task['due_date']) ?>"></label>
            <label class="full-field">Фотографія (JPG, PNG, WebP)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>Необов’язково. Максимум 5 МБ. Для фото автоматично створюється мініатюра.</small></label>
            <div class="form-actions full-field"><button class="button" type="submit" <?= !$projects ? 'disabled' : '' ?>>Створити завдання</button><a class="button button-light" href="zavd2.php">Скасувати</a></div>
        </form>
    </div>
</section>
<?php require 'includes/footer.php'; ?>
