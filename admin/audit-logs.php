
<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$pageTitle = 'Audit Logs';
$activePage = 'audit-logs';

$search = trim($_GET['search'] ?? '');
$actionFilter = trim($_GET['action'] ?? '');

$allowedActions = [
    'login',
    'logout',
    'create_user',
    'submit_complaint',
    'assign_complaint',
    'update_complaint',
    'verify_resolution',
    'submit_feedback'
];

if (!in_array($actionFilter, $allowedActions, true)) {
    $actionFilter = '';
}

/* Audit statistics */
$stats = $conn->query("
    SELECT
        COUNT(*) AS total_logs,
        COUNT(DISTINCT actor_user_id) AS active_users,
        COUNT(DISTINCT action) AS action_types
    FROM audit_logs
")->fetch_assoc();

/* Pagination */
$perPage = 20;
$page = max(1, (int) ($_GET['page'] ?? 1));

/* Build filters */
$where = " WHERE 1 = 1";
$types = '';
$params = [];

if ($search !== '') {
    $where .= "
        AND (
            a.action LIKE ?
            OR a.entity_type LIKE ?
            OR a.details LIKE ?
            OR u.full_name LIKE ?
            OR u.email LIKE ?
        )
    ";

    $term = '%' . $search . '%';

    $types .= 'sssss';
    for ($i = 0; $i < 5; $i++) {
        $params[] = $term;
    }
}

if ($actionFilter !== '') {
    $where .= " AND a.action = ?";
    $types .= 's';
    $params[] = $actionFilter;
}

/* Total matching records */
$countSql = "
    SELECT COUNT(*) AS total
    FROM audit_logs a
    LEFT JOIN users u ON u.id = a.actor_user_id
    $where
";

$countStmt = $conn->prepare($countSql);

if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}

$countStmt->execute();
$totalRecords = (int) $countStmt->get_result()->fetch_assoc()['total'];
$countStmt->close();

$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

/* Retrieve audit records */
$sql = "
    SELECT
        a.id,
        a.actor_user_id,
        a.action,
        a.entity_type,
        a.entity_id,
        a.details,
        a.ip_address,
        a.created_at,
        u.full_name,
        u.email
    FROM audit_logs a
    LEFT JOIN users u ON u.id = a.actor_user_id
    $where
    ORDER BY a.created_at DESC, a.id DESC
    LIMIT ? OFFSET ?
";

$listStmt = $conn->prepare($sql);

$listTypes = $types . 'ii';
$listParams = $params;
$listParams[] = $perPage;
$listParams[] = $offset;

$listStmt->bind_param($listTypes, ...$listParams);
$listStmt->execute();

$logsResult = $listStmt->get_result();

function auditActionLabel(string $action): string
{
    return ucwords(str_replace('_', ' ', $action));
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h2>Audit Logs</h2>
        <p>Review important account and complaint activities recorded by NagarSewa.</p>
    </div>
</div>

<!-- Audit statistics -->
<div class="stats-grid">

    <div class="stat-card">
        <span class="stat-label">Total Activities</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['total_logs'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Recorded audit entries</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Users Involved</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['active_users'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Distinct recorded user accounts</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Activity Types</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['action_types'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Different recorded actions</span>
    </div>

</div>

<!-- Search and filters -->
<div class="section-heading">
    <div>
        <h3>Activity History</h3>
        <p>Search recorded activities and filter by action type.</p>
    </div>
</div>

<form method="GET" action="" class="filter-bar">

    <div class="filter-group">
        <label for="search">Search Activities</label>
        <input
            type="search"
            id="search"
            name="search"
            value="<?= e($search) ?>"
            placeholder="User, action, entity or details"
        >
    </div>

    <div class="filter-group">
        <label for="action">Action Type</label>
        <select id="action" name="action">
            <option value="">All Actions</option>

            <?php foreach ($allowedActions as $action): ?>
                <option
                    value="<?= e($action) ?>"
                    <?= $actionFilter === $action ? 'selected' : '' ?>
                >
                    <?= e(auditActionLabel($action)) ?>
                </option>
            <?php endforeach; ?>

        </select>
    </div>

    <button type="submit" class="btn btn-primary">
        Apply Filters
    </button>

    <a href="<?= APP_URL ?>/admin/audit-logs.php" class="btn btn-secondary">
        Reset
    </a>

</form>

<!-- Audit log table -->
<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Activity</th>
                <th>User</th>
                <th>Related Record</th>
                <th>Details</th>
                <th>IP Address</th>
                <th>Date & Time</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($logsResult->num_rows > 0): ?>

            <?php while ($log = $logsResult->fetch_assoc()): ?>

                <tr>
                    <td>
                        <strong>
                            <?= e(auditActionLabel($log['action'])) ?>
                        </strong>
                        <br>
                        <span class="form-help">
                            Log #<?= (int) $log['id'] ?>
                        </span>
                    </td>

                    <td>
                        <?php if (!empty($log['full_name'])): ?>
                            <strong><?= e($log['full_name']) ?></strong>
                            <br>
                            <span class="form-help">
                                <?= e($log['email'] ?? '') ?>
                            </span>
                        <?php else: ?>
                            <span class="text-muted">
                                System / Unknown User
                            </span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?= e(ucwords(str_replace('_', ' ', $log['entity_type'] ?? '—'))) ?>

                        <?php if ($log['entity_id'] !== null): ?>
                            <br>
                            <span class="form-help">
                                ID: <?= (int) $log['entity_id'] ?>
                            </span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?= e($log['details'] ?? 'No additional details') ?>
                    </td>

                    <td>
                        <?= e($log['ip_address'] ?? '—') ?>
                    </td>

                    <td>
                        <?= !empty($log['created_at'])
                            ? date('d M Y', strtotime($log['created_at']))
                                . '<br>'
                                . date('h:i A', strtotime($log['created_at']))
                            : '—' ?>
                    </td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="6" class="table-empty">
                    No audit records found matching your filters.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
    <div class="pagination">

        <?php
            $queryParams = [
                'search' => $search,
                'action' => $actionFilter
            ];
        ?>

        <?php if ($page > 1): ?>
            <?php $queryParams['page'] = $page - 1; ?>
            <a
                class="btn btn-secondary"
                href="?<?= e(http_build_query($queryParams)) ?>"
            >
                Previous
            </a>
        <?php endif; ?>

        <span class="pagination-info">
            Page <?= $page ?> of <?= $totalPages ?>
            · <?= number_format($totalRecords) ?> records
        </span>

        <?php if ($page < $totalPages): ?>
            <?php $queryParams['page'] = $page + 1; ?>
            <a
                class="btn btn-secondary"
                href="?<?= e(http_build_query($queryParams)) ?>"
            >
                Next
            </a>
        <?php endif; ?>

    </div>
<?php endif; ?>

<?php
$listStmt->close();
require_once __DIR__ . '/../includes/footer.php';
?>
