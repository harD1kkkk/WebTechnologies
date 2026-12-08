<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$pageTitle = 'Деталі завдання';
$taskId = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if (!$taskId || $taskId < 1) {
    flash('Не вказано правильний номер завдання.', 'error');
    redirect('zavd2.php');
}

$stmt = $conn->prepare('SELECT t.*, p.name AS project_name, u.name AS user_name FROM tasks t LEFT JOIN projects p ON p.id=t.project_id LEFT JOIN users u ON u.id=t.user_id WHERE t.id=?');
$stmt->bind_param('i', $taskId);
$stmt->execute();
$task = $stmt->get_result()->fetch_assoc();
if (!$task) {
    http_response_code(404);
    $pageTitle = 'Завдання не знайдено';
    require 'includes/header.php';
    echo '<div class="empty-state"><h2>Завдання не знайдено</h2><a class="button" href="zavd2.php">До списку завдань</a></div>';
    require 'includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    if (!csrf_is_valid()) {
        flash('Форма застаріла. Спробуйте ще раз.', 'error');
        redirect('zavd4.php?id=' . $taskId);
    }
    $comment = trim((string)($_POST['comment'] ?? ''));
    if ($comment === '' || mb_strlen($comment) > 2000) {
        flash('Коментар має містити від 1 до 2000 символів.', 'error');
    } else {
        $user = current_user();
        $stmt = $conn->prepare('INSERT INTO comments (task_id, user_id, comment) VALUES (?, ?, ?)');
        $stmt->bind_param('iis', $taskId, $user['id'], $comment);
        if ($stmt->execute()) {
            flash('Коментар додано.');
        } else {
            flash('Не вдалося додати коментар.', 'error');
        }
    }
    redirect('zavd4.php?id=' . $taskId . '#comments');
}

$canEdit = current_user() && can_edit_task($conn, $task);
$canDelete = current_user() && can_delete_task($conn, $task);
$stmt = $conn->prepare('SELECT c.*, u.name AS user_name FROM comments c LEFT JOIN users u ON u.id=c.user_id WHERE c.task_id=? ORDER BY c.created_at DESC, c.id DESC');
$stmt->bind_param('i', $taskId);
$stmt->execute();
$comments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
require 'includes/header.php';
?>
<div class="breadcrumb"><a href="zavd1.php">Головна</a><span>/</span><a href="zavd2.php">Завдання</a><span>/</span><span>Деталі</span></div>
<section class="detail-layout">
    <article class="detail-main">
        <div class="task-detail-top"><span class="eyebrow">ЗАВДАННЯ · #<?= (int)$task['id'] ?></span><?php if ($canDelete): ?><form method="post" action="task_delete.php" onsubmit="return confirm('Видалити це завдання?')"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int)$task['id'] ?>"><button class="button button-danger button-small" type="submit">Видалити</button></form><?php endif; ?></div>
        <?php if ($canEdit): ?>
            <div class="task-title-editor" data-editor>
                <h1 class="editable-title" data-display><?= h($task['title']) ?></h1>
                <button class="edit-icon-button" type="button" data-edit aria-label="Редагувати назву" title="Редагувати назву">✎</button>
                <form class="title-edit-form" data-form method="post" action="task_update_inline.php" hidden><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int)$task['id'] ?>"><input type="hidden" name="field" value="title"><input name="value" maxlength="200" value="<?= h($task['title']) ?>" aria-label="Назва завдання" required><button class="save-icon-button" type="submit" title="Зберегти">✓</button><button class="cancel-icon-button" type="button" data-cancel title="Скасувати">×</button></form>
            </div>
        <?php else: ?><h1><?= h($task['title']) ?></h1><?php endif; ?>
        <?php if (!empty($task['image_path']) && is_file(__DIR__ . '/' . $task['image_path'])): ?><a class="detail-image" href="<?= h($task['image_path']) ?>" target="_blank" rel="noopener"><img src="<?= h($task['thumbnail_path'] ?: $task['image_path']) ?>" alt="Фото завдання"></a><?php endif; ?>
        <?php if ($canEdit): ?>
        <div class="linear-properties">
            <div class="linear-property"><span class="property-icon">◷</span><span class="property-label">Статус</span><form method="post" action="task_update_inline.php" class="property-control"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int)$task['id'] ?>"><input type="hidden" name="field" value="status"><select name="value" onchange="this.form.submit()" class="property-select status-choice status-<?= h(status_class($task['status'])) ?>"><?php foreach (['Нове','В процесі','Завершено'] as $v): ?><option <?= $task['status']===$v?'selected':'' ?>><?= h($v) ?></option><?php endforeach; ?></select></form></div>
            <div class="linear-property"><span class="property-icon">⚑</span><span class="property-label">Пріоритет</span><form method="post" action="task_update_inline.php" class="property-control"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int)$task['id'] ?>"><input type="hidden" name="field" value="priority"><select name="value" onchange="this.form.submit()" class="property-select priority-choice"><?php foreach (['Низький','Середній','Високий'] as $v): ?><option <?= $task['priority']===$v?'selected':'' ?>><?= h($v) ?></option><?php endforeach; ?></select></form></div>
            <div class="linear-property"><span class="property-icon">▦</span><span class="property-label">Термін</span><form method="post" action="task_update_inline.php" class="property-control date-control"><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int)$task['id'] ?>"><input type="hidden" name="field" value="due_date"><input type="date" name="value" value="<?= h($task['due_date'] ?? '') ?>" aria-label="Термін виконання" onchange="this.form.submit()"><span class="date-hint"><?= $task['due_date'] ? h(format_date($task['due_date'])) : 'Без терміну' ?></span></form></div>
        </div>
        <section class="description-editor" data-editor>
            <div class="description-heading"><h2>Опис</h2><button type="button" class="subtle-edit-button" data-edit>Редагувати</button></div>
            <div class="description-display" data-display><?= $task['description'] ? nl2br(h($task['description'])) : '<span class="muted">Додайте опис, щоб інші учасники краще зрозуміли завдання.</span>' ?></div>
            <form method="post" action="task_update_inline.php" class="description-edit-form" data-form hidden><?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int)$task['id'] ?>"><input type="hidden" name="field" value="description"><textarea name="value" rows="5" maxlength="5000" placeholder="Додайте опис завдання..."><?= h($task['description'] ?? '') ?></textarea><div class="edit-form-actions"><button class="button button-small" type="submit">Зберегти</button><button class="button button-small button-light" type="button" data-cancel>Скасувати</button></div></form>
        </section>
        <?php else: ?><div class="card-meta"><span class="status-pill <?= h(status_class($task['status'])) ?>"><?= h($task['status']) ?></span><span class="priority priority-<?= $task['priority'] === 'Високий' ? 'high' : ($task['priority'] === 'Низький' ? 'low' : 'medium') ?>"><?= h($task['priority']) ?> пріоритет</span></div><div class="detail-description"><?= $task['description'] ? nl2br(h($task['description'])) : '<p class="muted">Опис завдання не додано.</p>' ?></div><?php endif; ?>
        <?php if (current_user() && !$canEdit): ?><p class="muted">Щоб редагувати завдання, приєднайтеся до проєкту або попросіть власника додати вас.</p><?php endif; ?>
        <section class="comments-section" id="comments"><div class="section-heading"><div><h2>Коментарі</h2><p><?= count($comments) ?> повідомлень</p></div></div>
            <?php if (current_user()): ?><form class="comment-form" method="post"><?php csrf_field(); ?><label for="comment">Залишити коментар</label><textarea id="comment" name="comment" rows="3" maxlength="2000" required placeholder="Напишіть коментар до завдання..."></textarea><button class="button" type="submit">Додати коментар</button></form><?php else: ?><div class="login-hint"><a href="login.php">Увійдіть</a>, щоб залишити коментар.</div><?php endif; ?>
            <?php if ($comments): ?><div class="comment-list"><?php foreach ($comments as $comment): ?><article class="comment"><div class="comment-avatar"><?= h(mb_strtoupper(mb_substr((string)($comment['user_name'] ?? '?'), 0, 1, 'UTF-8'), 'UTF-8')) ?></div><div class="comment-body"><div class="comment-heading"><strong><?= h($comment['user_name'] ?? 'Користувач') ?></strong><time><?= h(date('d.m.Y H:i', strtotime($comment['created_at']))) ?></time></div><p><?= nl2br(h($comment['comment'])) ?></p></div></article><?php endforeach; ?></div><?php else: ?><p class="muted">Поки що коментарів немає.</p><?php endif; ?>
        </section>
    </article>
    <aside class="detail-sidebar"><div class="sidebar-card"><h3>Інформація</h3><div class="info-row"><span>Проєкт</span><strong><?= h($task['project_name'] ?? 'Не вказано') ?></strong></div><div class="info-row"><span>Відповідальний</span><strong><?= h($task['user_name'] ?? 'Не вказано') ?></strong></div><div class="info-row"><span>Термін виконання</span><strong><?= h(format_date($task['due_date'])) ?></strong></div><div class="info-row"><span>Створено</span><strong><?= h(format_date($task['created_at'])) ?></strong></div><div class="info-row"><span>Права</span><strong><?= $canEdit ? 'Учасник проєкту' : 'Перегляд' ?></strong></div></div><a class="back-link" href="zavd2.php">← Повернутися до списку</a></aside>
</section>
<script>
document.querySelectorAll('[data-editor]').forEach((editor) => {
    const display = editor.querySelector('[data-display]');
    const form = editor.querySelector('[data-form]');
    const edit = editor.querySelector('[data-edit]');
    const cancel = editor.querySelector('[data-cancel]');
    if (edit && form && display) {
        edit.addEventListener('click', () => {
            display.hidden = true;
            edit.hidden = true;
            form.hidden = false;
            const field = form.querySelector('input[name="value"], textarea[name="value"]');
            if (field) { field.focus(); if (field.select) field.select(); }
        });
        if (cancel) cancel.addEventListener('click', () => {
            form.hidden = true;
            display.hidden = false;
            edit.hidden = false;
        });
    }
});
</script>
<?php require 'includes/footer.php'; ?>
