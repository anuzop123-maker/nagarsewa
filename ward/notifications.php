<?php
require_once __DIR__ . '/../includes/auth.php';

requireRole('ward_officer');

$pageTitle = 'Notifications';
$activePage = 'notifications';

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

                $success = 'All notifications marked as read.';

            } elseif ($action === 'mark_read') {

                $notificationId = filter_var(
                    $_POST['notification_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if ($notificationId === false || $notificationId === null || $notificationId <= 0) {
                    throw new RuntimeException('Invalid notification.');
                }

                $stmt = $conn->prepare("
                    UPDATE notifications
                    SET is_read = 1
                    WHERE id = ?
                      AND user_id = ?
                ");

                $stmt->bind_param(
                    'ii',
                    $notificationId,
                    $userId
                );

                $stmt->execute();

                if ($stmt->affected_rows > 0) {
                    $success = 'Notification marked as read.';
                } else {
                    $success = 'The notification is already marked as read or is unavailable.';
                }

                $stmt->close();

            } else {

                $error = 'Invalid notification action.';
            }

        } catch (Throwable $exception) {

            error_log(
                'NagarSewa ward notification error: ' .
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
| Pagination
|--------------------------------------------------------------------------
*/

$perPage = 15;

$page = filter_input(
    INPUT_GET,
    'page',
    FILTER_VALIDATE_INT
);

$page = ($page !== false && $page !== null && $page > 0)
    ? $page
    : 1;

/*
|--------------------------------------------------------------------------
| Notification statistics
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

$notificationStats = $countStmt->get_result()->fetch_assoc();

$countStmt->close();

$totalNotifications = (int) ($notificationStats['total_count'] ?? 0);
$unreadCount = (int) ($notificationStats['unread_count'] ?? 0);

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

$notifications = $stmt->get_result();

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .ward-notifications-page {
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
    }

    .ward-notifications-intro {
        padding: 28px 30px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        border-radius: 11px;
        background: linear-gradient(120deg, #123b63, #17628a);
        color: #ffffff;
    }

    .ward-notifications-eyebrow {
        display: block;
        margin-bottom: 9px;
        color: #c5e3f6;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 1.4px;
    }

    .ward-notifications-intro h1 {
        margin: 0 0 8px;
        color: #ffffff;
        font-size: 25px;
    }

    .ward-notifications-intro p {
        max-width: 650px;
        margin: 0;
        color: #e0edf6;
        font-size: 13px;
        line-height: 1.7;
    }

    .ward-notification-stats {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .ward-notification-stat {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 20px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 3px 12px rgba(15, 35, 60, 0.035);
    }

    .ward-notification-stat-icon {
        width: 44px;
        height: 44px;
        flex: 0 0 44px;
        display: grid;
        place-items: center;
        border-radius: 9px;
        background: #edf4fa;
        color: #174a78;
        font-size: 19px;
    }

    .ward-notification-stat-label {
        margin: 0 0 7px;
        color: #64748b;
        font-size: 12px;
    }

    .ward-notification-stat-value {
        margin: 0;
        color: #172b43;
        font-size: 25px;
        font-weight: 800;
        line-height: 1;
    }

    .ward-notifications-card {
        padding: 25px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 3px 12px rgba(15, 35, 60, 0.035);
    }

    .ward-notifications-heading {
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
    }

    .ward-notifications-heading h2 {
        margin: 0 0 6px;
        color: #172b43;
        font-size: 19px;
    }

    .ward-notifications-heading p {
        margin: 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.6;
    }

    .ward-notification-count {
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

    .ward-notification-alert {
        padding: 13px 16px;
        margin-bottom: 18px;
        border-radius: 8px;
        font-size: 13px;
        line-height: 1.6;
    }

    .ward-notification-alert.error {
        border: 1px solid #fecaca;
        background: #fef2f2;
        color: #b91c1c;
    }

    .ward-notification-alert.success {
        border: 1px solid #a7f3d0;
        background: #ecfdf5;
        color: #047857;
    }

    .ward-notification-actions {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 18px;
    }

    .ward-notification-mark-all {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 15px;
        border: 1px solid #d5e0eb;
        border-radius: 7px;
        background: #ffffff;
        color: #174a78;
        font-size: 12px;
        font-weight: 800;
        cursor: pointer;
        transition: background 0.2s;
    }

    .ward-notification-mark-all:hover {
        background: #f1f6fb;
    }

    .ward-notification-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .ward-notification-item {
        padding: 19px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 18px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #ffffff;
        transition: background 0.2s, border-color 0.2s;
    }

    .ward-notification-item.unread {
        border-left: 4px solid #17628a;
        background: #f7fbff;
    }

    .ward-notification-item:hover {
        border-color: #cbd5e1;
    }

    .ward-notification-content {
        min-width: 0;
        flex: 1;
    }

    .ward-notification-title-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 9px;
        margin-bottom: 8px;
    }

    .ward-notification-title {
        margin: 0;
        color: #172b43;
        font-size: 14px;
        font-weight: 800;
        line-height: 1.5;
    }

    .ward-notification-new {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 20px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 10px;
        font-weight: 800;
    }

    .ward-notification-message {
        margin: 0 0 11px;
        color: #475569;
        font-size: 13px;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .ward-notification-date {
        color: #94a3b8;
        font-size: 11px;
    }

    .ward-notification-form {
        flex-shrink: 0;
    }

    .ward-notification-mark-button {
        padding: 9px 12px;
        border: 1px solid #d5e0eb;
        border-radius: 6px;
        background: #ffffff;
        color: #174a78;
        font-size: 11px;
        font-weight: 800;
        cursor: pointer;
        white-space: nowrap;
    }

    .ward-notification-mark-button:hover {
        background: #edf4fa;
    }

    .ward-notification-empty {
        padding: 48px 20px;
        text-align: center;
    }

    .ward-notification-empty-icon {
        width: 62px;
        height: 62px;
        margin: 0 auto 17px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: #edf4fa;
        color: #174a78;
        font-size: 26px;
    }

    .ward-notification-empty h3 {
        margin: 0 0 9px;
        color: #172b43;
        font-size: 18px;
    }

    .ward-notification-empty p {
        max-width: 420px;
        margin: 0 auto;
        color: #64748b;
        font-size: 13px;
        line-height: 1.7;
    }

    .ward-notification-pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
        margin-top: 23px;
    }

    .ward-notification-pagination a,
    .ward-notification-pagination span {
        min-width: 36px;
        padding: 9px 11px;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        text-align: center;
        text-decoration: none;
    }

    .ward-notification-pagination a:hover {
        background: #f1f6fb;
        color: #174a78;
    }

    .ward-notification-pagination .current {
        border-color: #174a78;
        background: #174a78;
        color: #ffffff;
    }

    .ward-notification-pagination .disabled {
        color: #cbd5e1;
        background: #f8fafc;
    }

    @media (max-width: 650px) {
        .ward-notifications-intro {
            padding: 23px 19px;
        }

        .ward-notifications-intro h1 {
            font-size: 21px;
        }

        .ward-notifications-card {
            padding: 19px 14px;
        }

        .ward-notification-item {
            flex-direction: column;
            padding: 16px;
        }

        .ward-notification-form {
            width: 100%;
        }

        .ward-notification-mark-button {
            width: 100%;
        }

        .ward-notifications-heading {
            align-items: flex-start;
        }
    }

    @media (max-width: 400px) {
        .ward-notification-stats {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="ward-notifications-page">

    <section class="ward-notifications-intro">
        <div>
            <span class="ward-notifications-eyebrow">
                NAGARSEWA · WARD SERVICES
            </span>

            <h1>Notifications</h1>

            <p>
                Stay informed about complaint assignments, citizen updates,
                resolution requests, and other municipal activities.
            </p>
        </div>
    </section>

    <section class="ward-notification-stats">

        <div class="ward-notification-stat">
            <div class="ward-notification-stat-icon" aria-hidden="true">▤</div>
            <div>
                <p class="ward-notification-stat-label">Total Notifications</p>
                <h2 class="ward-notification-stat-value">
                    <?php echo number_format($totalNotifications); ?>
                </h2>
            </div>
        </div>

        <div class="ward-notification-stat">
            <div class="ward-notification-stat-icon" aria-hidden="true">●</div>
            <div>
                <p class="ward-notification-stat-label">Unread Notifications</p>
                <h2 class="ward-notification-stat-value">
                    <?php echo number_format($unreadCount); ?>
                </h2>
            </div>
        </div>

    </section>

    <section class="ward-notifications-card">

        <div class="ward-notifications-heading">
            <div>
                <h2>Your Notifications</h2>
                <p>Latest updates and alerts for your ward account.</p>
            </div>

            <span class="ward-notification-count">
                <?php echo number_format($unreadCount); ?> unread
            </span>
        </div>

        <?php if ($error !== ''): ?>
            <div class="ward-notification-alert error" role="alert">
                <?php echo e($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="ward-notification-alert success" role="status">
                <?php echo e($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($unreadCount > 0): ?>

            <div class="ward-notification-actions">
                <form method="POST">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo e(csrfToken()); ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="mark_all_read"
                    >

                    <button
                        type="submit"
                        class="ward-notification-mark-all"
                    >
                        Mark All as Read
                    </button>
                </form>
            </div>

        <?php endif; ?>

        <?php if ($notifications->num_rows > 0): ?>

            <div class="ward-notification-list">

                <?php while ($notification = $notifications->fetch_assoc()): ?>

                    <?php
                    $isUnread = (int) ($notification['is_read'] ?? 0) === 0;

                    $createdTimestamp = !empty($notification['created_at'])
                        ? strtotime($notification['created_at'])
                        : false;

                    $displayDate = $createdTimestamp !== false
                        ? date('d M Y, h:i A', $createdTimestamp)
                        : 'Date unavailable';
                    ?>

                    <article class="ward-notification-item<?php echo $isUnread ? ' unread' : ''; ?>">

                        <div class="ward-notification-content">

                            <div class="ward-notification-title-row">

                                <h3 class="ward-notification-title">
                                    <?php echo e($notification['title'] ?? 'Notification'); ?>
                                </h3>

                                <?php if ($isUnread): ?>
                                    <span class="ward-notification-new">
                                        NEW
                                    </span>
                                <?php endif; ?>

                            </div>

                            <p class="ward-notification-message">
                                <?php echo nl2br(e($notification['message'] ?? '')); ?>
                            </p>

                            <span class="ward-notification-date">
                                <?php echo e($displayDate); ?>
                            </span>

                        </div>

                        <?php if ($isUnread): ?>

                            <form
                                method="POST"
                                class="ward-notification-form"
                            >
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?php echo e(csrfToken()); ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="mark_read"
                                >

                                <input
                                    type="hidden"
                                    name="notification_id"
                                    value="<?php echo (int) $notification['id']; ?>"
                                >

                                <button
                                    type="submit"
                                    class="ward-notification-mark-button"
                                >
                                    Mark as Read
                                </button>
                            </form>

                        <?php endif; ?>

                    </article>

                <?php endwhile; ?>

            </div>

            <?php if ($totalPages > 1): ?>

                <nav
                    class="ward-notification-pagination"
                    aria-label="Notification pages"
                >

                    <?php if ($page > 1): ?>

                        <a href="?page=<?php echo $page - 1; ?>">
                            Previous
                        </a>

                    <?php else: ?>

                        <span class="disabled">Previous</span>

                    <?php endif; ?>

                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $page + 2);
                    ?>

                    <?php for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++): ?>

                        <?php if ($pageNumber === $page): ?>

                            <span class="current" aria-current="page">
                                <?php echo $pageNumber; ?>
                            </span>

                        <?php else: ?>

                            <a href="?page=<?php echo $pageNumber; ?>">
                                <?php echo $pageNumber; ?>
                            </a>

                        <?php endif; ?>

                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>

                        <a href="?page=<?php echo $page + 1; ?>">
                            Next
                        </a>

                    <?php else: ?>

                        <span class="disabled">Next</span>

                    <?php endif; ?>

                </nav>

            <?php endif; ?>

        <?php else: ?>

            <div class="ward-notification-empty">

                <div class="ward-notification-empty-icon" aria-hidden="true">
                    ♧
                </div>

                <h3>No Notifications Yet</h3>

                <p>
                    Notifications will appear here when complaint activities
                    or municipal updates require your attention.
                </p>

            </div>

        <?php endif; ?>

    </section>

</div>

<?php
$stmt->close();

require_once __DIR__ . '/../includes/footer.php';
?>