<?php
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$rootPrefix = str_contains($scriptName, '/admin/') ? '../' : '';
$loggedUser = current_user();
$flashMessage = flash();
$pageTitle = $pageTitle ?? 'Task Manager';
$currentPage = basename($scriptName);
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?> | Task Manager</title>
    <link rel="stylesheet" href="<?= h($rootPrefix) ?>assets/style.css">
</head>
<body>
<aside class="app-sidebar">
    <a class="brand" href="<?= h($rootPrefix) ?>zavd1.php"><span class="brand-icon">◈</span><span>Task Manager</span></a>
    <?php if ($loggedUser): ?>
        <div class="workspace-switch"><span class="workspace-mark">T</span><span><b>Мій простір</b><small>Особистий workspace</small></span><span class="workspace-chevron">⌄</span></div>
    <?php endif; ?>
    <div class="nav-caption">РОБОЧИЙ ПРОСТІР</div>
    <nav class="side-nav">
        <a class="<?= $currentPage === 'zavd1.php' ? 'active' : '' ?>" href="<?= h($rootPrefix) ?>zavd1.php"><span class="nav-icon">⌂</span> Огляд</a>
        <a class="<?= $currentPage === 'zavd2.php' || $currentPage === 'zavd4.php' ? 'active' : '' ?>" href="<?= h($rootPrefix) ?>zavd2.php"><span class="nav-icon">☷</span> Усі завдання</a>
        <?php if ($loggedUser): ?>
            <a class="<?= $currentPage === 'zavd5.php' ? 'active' : '' ?>" href="<?= h($rootPrefix) ?>zavd5.php"><span class="nav-icon">◷</span> Мої завдання</a>
            <a class="<?= $currentPage === 'zavd3.php' ? 'active' : '' ?>" href="<?= h($rootPrefix) ?>zavd3.php"><span class="nav-icon">▦</span> Проєкти</a>
        <?php endif; ?>
    </nav>
    <?php if ($loggedUser): ?>
        <div class="nav-caption nav-caption-spaced">СТВОРЕННЯ</div>
        <a class="side-create" href="<?= h($rootPrefix) ?>task_create.php"><span>＋</span> Нове завдання</a>
    <?php endif; ?>
    <div class="sidebar-bottom">
        <?php if ($loggedUser): ?>
            <?php if (($loggedUser['role'] ?? 'user') === 'admin'): ?><a class="side-admin" href="<?= h($rootPrefix) ?>admin/index.php">⚙ Адміністрування</a><?php endif; ?>
            <div class="profile-row"><span class="profile-avatar"><?= h(mb_strtoupper(mb_substr((string)$loggedUser['name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><span class="profile-name"><b><?= h($loggedUser['name']) ?></b><small><?= ($loggedUser['role'] ?? 'user') === 'admin' ? 'Адміністратор' : 'Учасник' ?></small></span><a class="logout-link" href="<?= h($rootPrefix) ?>logout.php" title="Вийти">↗</a></div>
        <?php else: ?>
            <a class="side-login" href="<?= h($rootPrefix) ?>login.php">Увійти</a>
            <a class="side-register" href="<?= h($rootPrefix) ?>register.php">Створити акаунт</a>
        <?php endif; ?>
    </div>
</aside>
<div class="app-shell">
    <header class="topbar"><div class="topbar-crumb"><span>Workspace</span><span>/</span><b><?= h($pageTitle) ?></b></div><div class="topbar-right"><span class="topbar-shortcut">⌘ K</span><span class="topbar-status"><i></i> Усі зміни синхронізовано</span></div></header>
    <main class="page-wrap">
        <?php if ($flashMessage): ?><div class="notice <?= h($flashMessage['type']) ?>"><?= h($flashMessage['message']) ?></div><?php endif; ?>
