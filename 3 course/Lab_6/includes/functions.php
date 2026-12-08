<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): void
{
    echo '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function csrf_is_valid(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && is_string($_POST['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

function flash(?string $message = null, string $type = 'success')
{
    if ($message !== null) {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
        return null;
    }

    if (!isset($_SESSION['flash_message'])) {
        return null;
    }

    $result = [
        'message' => $_SESSION['flash_message'],
        'type' => $_SESSION['flash_type'] ?? 'success'
    ];
    unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    return $result;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        flash('Для перегляду цієї сторінки потрібно увійти в систему.', 'error');
        redirect('login.php');
    }
}

function require_admin(): void
{
    $user = current_user();
    if (!$user || ($user['role'] ?? 'user') !== 'admin') {
        http_response_code(403);
        echo '<!doctype html><html lang="uk"><meta charset="utf-8"><title>Доступ заборонено</title>';
        echo '<body style="font-family:Arial,sans-serif;padding:40px"><h1>Доступ заборонено</h1>';
        echo '<p>Ця сторінка доступна лише адміністратору.</p><a href="../zavd1.php">На головну</a></body></html>';
        exit;
    }
}

function bind_params(mysqli_stmt $stmt, string $types, array &$params): void
{
    if ($types === '' || count($params) === 0) {
        return;
    }

    $arguments = [$types];
    foreach ($params as $key => &$value) {
        $arguments[] = &$value;
    }
    call_user_func_array([$stmt, 'bind_param'], $arguments);
}

function format_date(?string $date): string
{
    if (!$date || $date === '0000-00-00') {
        return 'Не вказано';
    }
    $time = strtotime($date);
    return $time ? date('d.m.Y', $time) : h($date);
}

function status_class(string $status): string
{
    return match ($status) {
        'Завершено' => 'status-done',
        'В процесі' => 'status-progress',
        default => 'status-new'
    };
}


function is_admin(): bool
{
    $user = current_user();
    return $user && ($user['role'] ?? 'user') === 'admin';
}

function ensure_project_members_table(mysqli $conn): void
{
    static $ready = false;
    if ($ready) return;
    $conn->query("CREATE TABLE IF NOT EXISTS project_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_id INT NOT NULL,
        user_id INT NOT NULL,
        joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_project_member (project_id, user_id),
        INDEX (user_id),
        CONSTRAINT fk_project_members_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
        CONSTRAINT fk_project_members_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $ready = true;
}

function is_project_member(mysqli $conn, int $projectId, int $userId): bool
{
    ensure_project_members_table($conn);
    $stmt = $conn->prepare('SELECT 1 FROM projects WHERE id=? AND owner_id=? UNION SELECT 1 FROM project_members WHERE project_id=? AND user_id=? UNION SELECT 1 FROM tasks WHERE project_id=? AND user_id=? LIMIT 1');
    $stmt->bind_param('iiiiii', $projectId, $userId, $projectId, $userId, $projectId, $userId);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

function can_edit_task(mysqli $conn, array $task): bool
{
    $user = current_user();
    if (!$user) return false;
    if (is_admin()) return true;
    return !empty($task['project_id']) && is_project_member($conn, (int)$task['project_id'], (int)$user['id']);
}

function can_manage_task(array $task): bool
{
    $user = current_user();
    if (!$user) return false;
    if (is_admin()) return true;
    return (int)($task['user_id'] ?? 0) === (int)$user['id'];
}

function can_manage_project(array $project): bool
{
    $user = current_user();
    if (!$user) return false;
    return is_admin() || (int)($project['owner_id'] ?? 0) === (int)$user['id'];
}


function can_delete_task(mysqli $conn, array $task): bool
{
    $user = current_user();
    if (!$user) return false;
    if (is_admin() || (int)($task['user_id'] ?? 0) === (int)$user['id']) return true;
    if (!empty($task['project_id'])) {
        $stmt = $conn->prepare('SELECT 1 FROM projects WHERE id=? AND owner_id=?');
        $stmt->bind_param('ii', $task['project_id'], $user['id']);
        $stmt->execute();
        return (bool)$stmt->get_result()->fetch_row();
    }
    return false;
}
