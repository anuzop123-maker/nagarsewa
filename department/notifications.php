<?php
require_once __DIR__ . '/../includes/auth.php';

requireRole('department_staff');

$userId = (int) ($_SESSION['user_id'] ?? 0);

if ($userId <= 0) {
    http_response_code(403);
    exit('Invalid user session.');
}

$pageTitle = 'Notifications';
$activePage = 'notifications';

$error = '';
$success = '';

/*
|--------------------------------------------------------------------------
| Pagination
|--------------------------------------------------------------------------
*/

$perPage = 15;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if ($page === false || $page === null || $page < 1) {
    $page = 1;
}

/*
|--------------------------------------------------------------------------
| Handle notification actions
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please refresh the page and try again.';

    } else {

        $action = trim((string) ($_POST['action'] ?? ''));

        try {

            if ($action === 'mark_all_read') {

                $stmt = $conn->prepare("
                    UPDATE notifications
                    SET is_read = 1
                    WHERE user_id = ?
                      AND is_read = 0
                ");

                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $stmt->close();

                header('Location: notifications.php?updated=all');
                exit;

            } elseif ($action === 'mark_read') {

                $notificationId = filter_input(
                    INPUT_POST,
                    'notification_id',
                    FILTER_VALIDATE_INT
                );

                if (
                    $notificationId === false ||
                    $notificationId === null ||
                    $notificationId <= 0
                ) {
                    throw new RuntimeException('Invalid notification.');
                }

                $stmt = $conn->prepare("
                    UPDATE notifications
                    SET is_read = 1
                    WHERE id = ?
                      AND user_id = ?
                      AND is_read = 0
                ");

                $stmt->bind_param(
                    'ii',
                    $notificationId,
                    $userId
                );

                $stmt->execute();
                $stmt->close();

                header('Location: notifications.php?updated=one');
                exit;

            } else {

                $error = 'Invalid notification action.';
            }

        } catch (Throwable $exception) {

            error_log(
                'NagarSewa department notification error: ' .
                $exception->getMessage()
            );

            $error = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Unable to update notifications. Please try again.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Success messages
|--------------------------------------------------------------------------
*/

if (isset($_GET['updated'])) {

    if ($_GET['updated'] === 'all') {
        $success = 'All notifications marked as read.';
    } elseif ($_GET['updated'] === 'one') {
        $success = 'Notification marked as read.';
    }
}

/*
|--------------------------------------------------------------------------
| Count notifications
|--------------------------------------------------------------------------
*/

$countStmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_count,
        COALESCE(SUM(is_read = 0), 0) AS unread_count
    FROM notifications
    WHERE user_id = ?
");

$countStmt->bind_param('i', $userId);
$countStmt->execute();

$countResult = $countStmt->get_result()->fetch_assoc();
$countStmt->close();

$totalNotifications = (int) ($countResult['total_count'] ?? 0);
$unreadCount = (int) ($countResult['unread_count'] ?? 0);

$totalPages = max(1, (int) ceil($totalNotifications / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

/*
|--------------------------------------------------------------------------
| Fetch notifications
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        id,
        title,
        message,
        is_read,
        created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC, id DESC
    LIMIT ? OFFSET ?
");

$stmt->bind_param(
    'iii',
    $userId,
    $perPage,
    $offset
);

$stmt->execute();

$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">

    <div>
        <span class="eyebrow">Department Staff Portal</span>

        <h1>Notifications</h1>

        <p class="muted">
            Complaint assignments and important department updates.
        </p>
    </div>

</div>

<?php if ($error !== ''): ?>

    <div class="alert alert-error">
        <?= e($error) ?>
    </div>

<?php endif; ?>

<?php if ($success !== ''): ?>

    <div class="alert alert-success">
        <?= e($success) ?>
    </div>

<?php endif; ?>

<!-- Notification statistics -->

<div class="stats-grid">

    <div class="stat-card">

        <span class="stat-label">
            Total Notifications
        </span>

        <strong class="stat-number">
            <?= $totalNotifications ?>
        </strong>

        <span class="stat-description">
            All received notifications
        </span>

    </div>

    <div class="stat-card">

        <span class="stat-label">
            Unread Notifications
        </span>

        <strong class="stat-number">
            <?= $unreadCount ?>
        </strong>

        <span class="stat-description">
            Notifications requiring attention
        </span>

    </div>

</div>

<!-- Notification list -->

<div class="card">

    <div class="section-heading">

        <div>
            <h2>Notification History</h2>

            <p class="muted">
                Your latest department notifications.
            </p>
        </div>

        <?php if ($unreadCount > 0): ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrfToken()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="mark_all_read"
                >

                <button
                    type="submit"
                    class="btn btn-secondary"
                >
                    Mark All as Read
                </button>

            </form>

        <?php endif; ?>

    </div>

    <?php if (empty($notifications)): ?>

        <div class="empty-state">

            <h3>No notifications yet</h3>

            <p>
                Notifications will appear here when complaint activities
                or department updates require your attention.
            </p>

        </div>

    <?php else: ?>

        <div class="notification-list">

            <?php foreach ($notifications as $notification): ?>

                <article class="card notification-card">

                    <div class="notification-content">

                        <div class="section-heading">

                            <h3>
                                <?= e($notification['title']) ?>
                            </h3>

                            <?php if ((int) $notification['is_read'] === 0): ?>

                                <span class="badge">
                                    New
                                </span>

                            <?php else: ?>

                                <span class="muted">
                                    Read
                                </span>

                            <?php endif; ?>

                        </div>

                        <p>
                            <?= nl2br(e($notification['message'])) ?>
                        </p>

                        <small class="muted">

                            <?= e(
                                date(
                                    'd M Y, h:i A',
                                    strtotime($notification['created_at'])
                                )
                            ) ?>

                        </small>

                    </div>

                    <?php if ((int) $notification['is_read'] === 0): ?>

                        <form method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(csrfToken()) ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="mark_read"
                            >

                            <input
                                type="hidden"
                                name="notification_id"
                                value="<?= (int) $notification['id'] ?>"
                            >

                            <button
                                type="submit"
                                class="btn btn-secondary"
                            >
                                Mark as Read
                            </button>

                        </form>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </div>

        <!-- Pagination -->

        <?php if ($totalPages > 1): ?>

            <div class="pagination">

                <?php if ($page > 1): ?>

                    <a
                        href="?page=<?= $page - 1 ?>"
                        class="btn btn-secondary"
                    >
                        Previous
                    </a>

                <?php endif; ?>

                <span class="muted">
                    Page <?= $page ?> of <?= $totalPages ?>
                </span>

                <?php if ($page < $totalPages): ?>

                    <a
                        href="?page=<?= $page + 1 ?>"
                        class="btn btn-secondary"
                    >
                        Next
                    </a>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>