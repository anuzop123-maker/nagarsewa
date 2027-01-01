<?php
require_once __DIR__ . '/../includes/auth.php';

requireRole('citizen');

$userId = (int) ($_SESSION['user_id'] ?? 0);

$error = '';
$success = '';

/*
|--------------------------------------------------------------------------
| Handle notification actions
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Your request could not be verified. Please refresh the page and try again.';
    } else {
        try {
            if (isset($_POST['mark_all'])) {
                $stmt = $conn->prepare("
                    UPDATE notifications
                    SET is_read = 1
                    WHERE user_id = ?
                      AND is_read = 0
                ");

                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $stmt->close();

                header(
                    'Location: ' . APP_URL .
                    '/citizen/notifications.php?marked=all'
                );
                exit;
            }

            $notificationId = filter_input(
                INPUT_POST,
                'notification_id',
                FILTER_VALIDATE_INT
            );

            if (!$notificationId || $notificationId < 1) {
                $error = 'Invalid notification selected.';
            } else {
                $stmt = $conn->prepare("
                    UPDATE notifications
                    SET is_read = 1
                    WHERE id = ?
                      AND user_id = ?
                      AND is_read = 0
                ");

                $stmt->bind_param('ii', $notificationId, $userId);
                $stmt->execute();
                $stmt->close();

                header(
                    'Location: ' . APP_URL .
                    '/citizen/notifications.php?marked=1'
                );
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            error_log(
                'Citizen notification action error: ' . $e->getMessage()
            );

            $error = 'Unable to update the notification. Please try again.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Success messages
|--------------------------------------------------------------------------
*/

if (isset($_GET['marked'])) {
    $success = $_GET['marked'] === 'all'
        ? 'All notifications have been marked as read.'
        : 'Notification marked as read.';
}

/*
|--------------------------------------------------------------------------
| Notification statistics
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_notifications,
        COALESCE(SUM(is_read = 0), 0) AS unread_notifications
    FROM notifications
    WHERE user_id = ?
");

$stmt->bind_param('i', $userId);
$stmt->execute();

$notificationStats = $stmt->get_result()->fetch_assoc();

$stmt->close();

$totalNotifications = (int) ($notificationStats['total_notifications'] ?? 0);
$unreadCount = (int) ($notificationStats['unread_notifications'] ?? 0);

/*
|--------------------------------------------------------------------------
| Pagination
|--------------------------------------------------------------------------
*/

$perPage = 10;

$totalPages = max(
    1,
    (int) ceil($totalNotifications / $perPage)
);

$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

$currentPage = $currentPage && $currentPage > 0
    ? min($currentPage, $totalPages)
    : 1;

$offset = ($currentPage - 1) * $perPage;

/*
|--------------------------------------------------------------------------
| Load notifications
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

$stmt->bind_param('iii', $userId, $perPage, $offset);
$stmt->execute();

$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();

$startRecord = $totalNotifications > 0 ? $offset + 1 : 0;
$endRecord = min($offset + $perPage, $totalNotifications);

$pageTitle = 'Notifications';
$activePage = 'notifications';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .citizen-notifications-page {
        max-width: 1200px;
        margin: 0 auto;
    }

    .notification-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        margin-bottom: 25px;
    }

    .notification-eyebrow {
        display: block;
        margin-bottom: 7px;
        color: #2875a5;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 1.3px;
        text-transform: uppercase;
    }

    .notification-page-header h1 {
        margin: 0 0 8px;
        color: #172b43;
        font-size: 25px;
    }

    .notification-page-header p {
        margin: 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.7;
    }

    .notification-mark-all-form {
        flex-shrink: 0;
    }

    .notification-mark-all-form button {
        white-space: nowrap;
    }

    .notification-stats {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 17px;
        margin-bottom: 23px;
    }

    .notification-stat-card {
        padding: 21px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #fff;
        box-shadow: 0 3px 12px rgba(15, 35, 60, .035);
    }

    .notification-stat-label {
        margin-bottom: 11px;
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
    }

    .notification-stat-number {
        color: #173e63;
        font-size: 29px;
        font-weight: 800;
        line-height: 1.2;
    }

    .notification-stat-description {
        margin-top: 8px;
        color: #94a3b8;
        font-size: 11px;
    }

    .notification-history-card {
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        background: #fff;
        box-shadow: 0 3px 12px rgba(15, 35, 60, .035);
    }

    .notification-history-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        padding: 22px 24px;
        border-bottom: 1px solid #e9eef4;
    }

    .notification-history-header h2 {
        margin: 0 0 6px;
        color: #172b43;
        font-size: 18px;
    }

    .notification-history-header p {
        margin: 0;
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
    }

    .notification-total-badge {
        display: inline-flex;
        align-items: center;
        padding: 7px 11px;
        border-radius: 20px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 11px;
        font-weight: 800;
        white-space: nowrap;
    }

    .notification-list {
        padding: 7px 22px;
    }

    .notification-item {
        display: flex;
        align-items: flex-start;
        gap: 16px;
        padding: 21px 13px;
        border-bottom: 1px solid #edf1f5;
        transition: background .2s ease;
    }

    .notification-item:last-child {
        border-bottom: none;
    }

    .notification-item.unread {
        margin: 5px 0;
        border: 1px solid #dceaf5;
        border-radius: 9px;
        background: #f6fbff;
    }

    .notification-item.read {
        background: #fff;
    }

    .notification-symbol {
        display: flex;
        flex-shrink: 0;
        align-items: center;
        justify-content: center;
        width: 39px;
        height: 39px;
        border-radius: 10px;
        background: #eaf3fb;
        color: #17628a;
        font-size: 17px;
        font-weight: 800;
    }

    .notification-item.read .notification-symbol {
        background: #f1f5f9;
        color: #64748b;
    }

    .notification-main {
        flex: 1;
        min-width: 0;
    }

    .notification-title-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 9px;
        margin-bottom: 8px;
    }

    .notification-title-row h3 {
        margin: 0;
        color: #1e293b;
        font-size: 14px;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .notification-state {
        display: inline-block;
        padding: 4px 9px;
        border-radius: 20px;
        background: #dbeafe;
        color: #1d4ed8;
        font-size: 10px;
        font-weight: 800;
    }

    .notification-state.read-state {
        background: #f1f5f9;
        color: #64748b;
    }

    .notification-message {
        margin: 0 0 11px;
        color: #526174;
        font-size: 13px;
        line-height: 1.8;
        overflow-wrap: anywhere;
    }

    .notification-date {
        color: #94a3b8;
        font-size: 11px;
    }

    .notification-action {
        flex-shrink: 0;
        align-self: center;
    }

    .notification-action button {
        white-space: nowrap;
    }

    .notification-empty {
        padding: 65px 25px;
        text-align: center;
    }

    .notification-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 65px;
        height: 65px;
        margin: 0 auto 18px;
        border-radius: 18px;
        background: #eff6fb;
        color: #17628a;
        font-size: 27px;
    }

    .notification-empty h3 {
        margin: 0 0 9px;
        color: #26384d;
        font-size: 17px;
    }

    .notification-empty p {
        max-width: 430px;
        margin: 0 auto;
        color: #64748b;
        font-size: 13px;
        line-height: 1.8;
    }

    .notification-pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        padding: 19px 23px;
        border-top: 1px solid #e9eef4;
    }

    .notification-pagination-info {
        color: #64748b;
        font-size: 12px;
    }

    .notification-pagination-links {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    .notification-pagination-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        min-height: 34px;
        padding: 7px 10px;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        background: #fff;
    }

    .notification-pagination-link:hover {
        background: #f8fafc;
    }

    .notification-pagination-link.active {
        border-color: #17628a;
        background: #17628a;
        color: #fff;
    }

    .notification-alert {
        padding: 14px 17px;
        margin-bottom: 20px;
        border-radius: 8px;
        font-size: 13px;
        line-height: 1.7;
    }

    .notification-alert.error {
        border: 1px solid #fecaca;
        background: #fef2f2;
        color: #991b1b;
    }

    .notification-alert.success {
        border: 1px solid #a7f3d0;
        background: #ecfdf5;
        color: #047857;
    }

    @media (max-width: 700px) {
        .notification-page-header {
            flex-direction: column;
        }

        .notification-mark-all-form {
            width: 100%;
        }

        .notification-mark-all-form button {
            width: 100%;
        }

        .notification-stats {
            grid-template-columns: 1fr;
        }

        .notification-history-header {
            padding: 19px 16px;
        }

        .notification-list {
            padding: 6px 12px;
        }

        .notification-item {
            flex-wrap: wrap;
            gap: 12px;
            padding: 17px 9px;
        }

        .notification-main {
            width: calc(100% - 55px);
        }

        .notification-action {
            width: 100%;
            padding-left: 51px;
        }

        .notification-pagination {
            padding: 17px 14px;
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>

<div class="citizen-notifications-page">

    <!-- Page heading -->
    <div class="notification-page-header">

        <div>
            <span class="notification-eyebrow">Citizen Portal</span>

            <h1>My Notifications</h1>

            <p>
                Stay informed about complaint assignments, progress updates,
                and resolutions.
            </p>
        </div>

        <?php if ($unreadCount > 0): ?>

            <form
                method="POST"
                action=""
                class="notification-mark-all-form"
                data-confirm="Mark all your notifications as read?"
            >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrfToken()) ?>"
                >

                <input type="hidden" name="mark_all" value="1">

                <button type="submit" class="btn btn-secondary">
                    <span aria-hidden="true">✓</span>
                    Mark All as Read
                </button>
            </form>

        <?php endif; ?>

    </div>

    <!-- Alerts -->
    <?php if ($error !== ''): ?>
        <div class="notification-alert error" role="alert">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="notification-alert success" role="status">
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="notification-stats">

        <div class="notification-stat-card">
            <div class="notification-stat-label">
                Total Notifications
            </div>

            <div class="notification-stat-number">
                <?= number_format($totalNotifications) ?>
            </div>

            <div class="notification-stat-description">
                All notifications received
            </div>
        </div>

        <div class="notification-stat-card">
            <div class="notification-stat-label">
                Unread Notifications
            </div>

            <div class="notification-stat-number">
                <?= number_format($unreadCount) ?>
            </div>

            <div class="notification-stat-description">
                Notifications waiting for your attention
            </div>
        </div>

    </div>

    <!-- Notification history -->
    <section class="notification-history-card">

        <div class="notification-history-header">

            <div>
                <h2>Notification History</h2>

                <p>
                    Your latest municipal complaint updates.
                </p>
            </div>

            <?php if ($totalNotifications > 0): ?>
                <span class="notification-total-badge">
                    <?= number_format($totalNotifications) ?> Total
                </span>
            <?php endif; ?>

        </div>

        <?php if (empty($notifications)): ?>

            <div class="notification-empty">

                <div class="notification-empty-icon" aria-hidden="true">
                    ♧
                </div>

                <h3>No Notifications Yet</h3>

                <p>
                    You will receive notifications here when there are updates
                    about your municipal complaints.
                </p>

            </div>

        <?php else: ?>

            <div class="notification-list">

                <?php foreach ($notifications as $notification): ?>

                    <?php
                    $isUnread = (int) $notification['is_read'] === 0;

                    $formattedDate = !empty($notification['created_at'])
                        ? date(
                            'd M Y, h:i A',
                            strtotime($notification['created_at'])
                        )
                        : 'Date unavailable';
                    ?>

                    <article class="notification-item <?= $isUnread ? 'unread' : 'read' ?>">

                        <div class="notification-symbol" aria-hidden="true">
                            <?= $isUnread ? '●' : '✓' ?>
                        </div>

                        <div class="notification-main">

                            <div class="notification-title-row">

                                <h3><?= e($notification['title']) ?></h3>

                                <?php if ($isUnread): ?>
                                    <span class="notification-state">
                                        New
                                    </span>
                                <?php else: ?>
                                    <span class="notification-state read-state">
                                        Read
                                    </span>
                                <?php endif; ?>

                            </div>

                            <p class="notification-message">
                                <?= nl2br(e($notification['message'])) ?>
                            </p>

                            <div class="notification-date">
                                <span aria-hidden="true">◷</span>
                                <?= e($formattedDate) ?>
                            </div>

                        </div>

                        <?php if ($isUnread): ?>

                            <div class="notification-action">

                                <form method="POST" action="">
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e(csrfToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="notification_id"
                                        value="<?= (int) $notification['id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-secondary btn-sm"
                                    >
                                        Mark Read
                                    </button>
                                </form>

                            </div>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>

                <div class="notification-pagination">

                    <div class="notification-pagination-info">
                        Showing
                        <?= number_format($startRecord) ?> -
                        <?= number_format($endRecord) ?>
                        of
                        <?= number_format($totalNotifications) ?>
                        notifications
                    </div>

                    <nav
                        class="notification-pagination-links"
                        aria-label="Notification pages"
                    >

                        <?php if ($currentPage > 1): ?>
                            <a
                                class="notification-pagination-link"
                                href="?page=<?= $currentPage - 1 ?>"
                                aria-label="Previous page"
                            >
                                Previous
                            </a>
                        <?php endif; ?>

                        <?php
                        $firstPage = max(1, $currentPage - 2);
                        $lastPage = min($totalPages, $currentPage + 2);
                        ?>

                        <?php for ($page = $firstPage; $page <= $lastPage; $page++): ?>

                            <?php if ($page === $currentPage): ?>
                                <span
                                    class="notification-pagination-link active"
                                    aria-current="page"
                                >
                                    <?= $page ?>
                                </span>
                            <?php else: ?>
                                <a
                                    class="notification-pagination-link"
                                    href="?page=<?= $page ?>"
                                >
                                    <?= $page ?>
                                </a>
                            <?php endif; ?>

                        <?php endfor; ?>

                        <?php if ($currentPage < $totalPages): ?>
                            <a
                                class="notification-pagination-link"
                                href="?page=<?= $currentPage + 1 ?>"
                                aria-label="Next page"
                            >
                                Next
                            </a>
                        <?php endif; ?>

                    </nav>

                </div>

            <?php endif; ?>

        <?php endif; ?>

    </section>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>