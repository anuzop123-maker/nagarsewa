
<?php
/**
 * NagarSewa - Shared Application Header
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentRole = $_SESSION['role'] ?? '';
$currentUser = $_SESSION['full_name'] ?? 'User';

$pageTitle = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? 'dashboard';

$appName = defined('APP_NAME') ? APP_NAME : 'NagarSewa';
$appUrl = defined('APP_URL') ? APP_URL : '/NagarSewa';

$roleLabels = [
    'admin' => 'Administrator',
    'citizen' => 'Citizen',
    'ward_officer' => 'Ward Officer',
    'department_staff' => 'Department Staff'
];

$roleLabel = $roleLabels[$currentRole] ?? 'User';

$navigation = [
    'admin' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/admin/dashboard.php', 'icon' => '⌂'],
        ['key' => 'complaints', 'label' => 'Complaints', 'url' => '/admin/complaints.php', 'icon' => '▤'],
        ['key' => 'users', 'label' => 'User Management', 'url' => '/admin/users.php', 'icon' => '♙'],
        ['key' => 'reports', 'label' => 'Reports & Analytics', 'url' => '/admin/reports.php', 'icon' => '▥'],
        ['key' => 'audit-logs', 'label' => 'Audit Logs', 'url' => '/admin/audit-logs.php', 'icon' => '◷']
    ],
    'citizen' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/citizen/dashboard.php', 'icon' => '⌂'],
        ['key' => 'submit-complaint', 'label' => 'Submit Complaint', 'url' => '/citizen/submit-complaint.php', 'icon' => '+'],
        ['key' => 'my-complaints', 'label' => 'My Complaints', 'url' => '/citizen/my-complaints.php', 'icon' => '▤'],
        ['key' => 'notifications', 'label' => 'Notifications', 'url' => '/citizen/notifications.php', 'icon' => '♧']
    ],
    'ward_officer' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/ward/dashboard.php', 'icon' => '⌂'],
        ['key' => 'complaints', 'label' => 'Ward Complaints', 'url' => '/ward/complaints.php', 'icon' => '▤'],
        ['key' => 'notifications', 'label' => 'Notifications', 'url' => '/ward/notifications.php', 'icon' => '♧']
    ],
    'department_staff' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => '/department/dashboard.php', 'icon' => '⌂'],
        ['key' => 'complaints', 'label' => 'Assigned Complaints', 'url' => '/department/complaints.php', 'icon' => '▤'],
        ['key' => 'notifications', 'label' => 'Notifications', 'url' => '/department/notifications.php', 'icon' => '♧']
    ]
];

$menuItems = $navigation[$currentRole] ?? [];

$displayName = function_exists('e')
    ? e($currentUser)
    : htmlspecialchars($currentUser, ENT_QUOTES, 'UTF-8');

$displayTitle = function_exists('e')
    ? e($pageTitle)
    : htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8');

$displayAppName = function_exists('e')
    ? e($appName)
    : htmlspecialchars($appName, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#142b49">

    <title><?= $displayTitle ?> | <?= $displayAppName ?></title>

    <link rel="stylesheet" href="<?= $appUrl ?>/assets/css/app.css">
</head>

<body>

<div class="app-shell">

    <!-- Sidebar -->
    <aside class="app-sidebar" id="appSidebar">

        <div class="sidebar-brand">
            <a href="<?= $appUrl ?>/index.php" class="brand-link">
                <div class="brand-mark">NS</div>

                <div class="brand-text">
                    <strong>NagarSewa</strong>
                    <span>Godawari Municipality</span>
                </div>
            </a>
        </div>

        <div class="sidebar-section-label">
            MAIN MENU
        </div>

        <nav class="sidebar-navigation" aria-label="Main navigation">

            <?php foreach ($menuItems as $item): ?>
                <?php
                    $isActive = $activePage === $item['key'];
                    $linkClass = $isActive
                        ? 'sidebar-link active'
                        : 'sidebar-link';
                ?>

                <a
                    href="<?= $appUrl . $item['url'] ?>"
                    class="<?= $linkClass ?>"
                    <?= $isActive ? 'aria-current="page"' : '' ?>
                >
                    <span class="sidebar-icon" aria-hidden="true">
                        <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <span class="sidebar-link-label">
                        <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </a>

            <?php endforeach; ?>

        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-municipality">
                <span class="municipality-indicator"></span>
                <div>
                    <strong>Godawari Municipality</strong>
                    <small>Lalitpur, Nepal</small>
                </div>
            </div>
        </div>

    </aside>

    <!-- Main application area -->
    <div class="app-main-area">

        <!-- Topbar -->
        <header class="app-topbar">

            <div class="topbar-left">
                <button
                    type="button"
                    class="sidebar-toggle"
                    id="sidebarToggle"
                    aria-label="Toggle navigation"
                    aria-controls="appSidebar"
                    aria-expanded="true"
                >
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <div class="topbar-page-info">
                    <span class="topbar-breadcrumb">NagarSewa / Portal</span>
                    <h1><?= $displayTitle ?></h1>
                </div>
            </div>

            <div class="topbar-right">

                <div class="topbar-user">
                    <div class="user-avatar">
                        <?= strtoupper(substr(trim($currentUser), 0, 1)) ?>
                    </div>

                    <div class="user-information">
                        <strong><?= $displayName ?></strong>
                        <span><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>

                <form action="<?= $appUrl ?>/logout.php" method="POST" class="logout-form">
                    <?php if (function_exists('csrfToken')): ?>
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
                        >
                    <?php endif; ?>

                    <button type="submit" class="logout-button">
                        <span aria-hidden="true">↪</span>
                        <span>Logout</span>
                    </button>
                </form>

            </div>

        </header>

        <!-- Page content starts here -->
        <main class="main-content">

            <div class="page-content">
