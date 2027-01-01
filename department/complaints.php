<?php
require_once __DIR__ . '/../includes/auth.php';

requireRole('department_staff');

$userId = (int) ($_SESSION['user_id'] ?? 0);
$departmentId = (int) ($_SESSION['department_id'] ?? 0);

if ($departmentId <= 0 || $userId <= 0) {
    http_response_code(403);
    exit('Your account is not assigned to a department. Please contact the administrator.');
}

/*
|--------------------------------------------------------------------------
| Department information
|--------------------------------------------------------------------------
*/

$departmentStmt = $conn->prepare("
    SELECT department_name
    FROM departments
    WHERE id = ?
      AND is_active = 1
    LIMIT 1
");

$departmentStmt->bind_param('i', $departmentId);
$departmentStmt->execute();

$department = $departmentStmt->get_result()->fetch_assoc();
$departmentStmt->close();

if (!$department) {
    http_response_code(403);
    exit('Your assigned department is unavailable. Please contact the administrator.');
}

/*
|--------------------------------------------------------------------------
| Search and filters
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$assignmentFilter = trim($_GET['assignment'] ?? '');

$allowedStatuses = [
    'assigned',
    'in_progress',
    'resolved',
    'closed'
];

$allowedAssignments = [
    'available',
    'mine'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

if (!in_array($assignmentFilter, $allowedAssignments, true)) {
    $assignmentFilter = '';
}

if (mb_strlen($search) > 100) {
    $search = mb_substr($search, 0, 100);
}

/*
|--------------------------------------------------------------------------
| Build complaint query
|--------------------------------------------------------------------------
|
| Only the latest assignment for each complaint is displayed.
| Complaints assigned to another department are excluded.
|
*/

$sql = "
    SELECT
        c.id,
        c.complaint_number,
        c.title,
        c.location,
        c.priority,
        c.status,
        c.created_at,
        u.full_name AS citizen_name,
        cc.category_name,
        ca.assigned_to,
        ca.assigned_at,
        assigned.full_name AS assigned_staff
    FROM complaint_assignments ca
    INNER JOIN complaints c
        ON c.id = ca.complaint_id
    INNER JOIN users u
        ON u.id = c.citizen_id
    LEFT JOIN complaint_categories cc
        ON cc.id = c.category_id
    LEFT JOIN users assigned
        ON assigned.id = ca.assigned_to
    WHERE ca.department_id = ?
      AND ca.id = (
          SELECT MAX(ca2.id)
          FROM complaint_assignments ca2
          WHERE ca2.complaint_id = c.id
      )
      AND (
          ca.assigned_to = ?
          OR ca.assigned_to IS NULL
      )
";

$params = [
    $departmentId,
    $userId
];

$types = 'ii';

/*
|--------------------------------------------------------------------------
| Status filter
|--------------------------------------------------------------------------
*/

if ($status !== '') {
    $sql .= " AND c.status = ? ";

    $params[] = $status;
    $types .= 's';
}

/*
|--------------------------------------------------------------------------
| Assignment filter
|--------------------------------------------------------------------------
*/

if ($assignmentFilter === 'available') {
    $sql .= " AND ca.assigned_to IS NULL ";
} elseif ($assignmentFilter === 'mine') {
    $sql .= " AND ca.assigned_to = ? ";

    $params[] = $userId;
    $types .= 'i';
}

/*
|--------------------------------------------------------------------------
| Search filter
|--------------------------------------------------------------------------
*/

if ($search !== '') {
    $sql .= "
        AND (
            c.complaint_number LIKE ?
            OR c.title LIKE ?
            OR c.location LIKE ?
            OR u.full_name LIKE ?
        )
    ";

    $searchTerm = '%' . $search . '%';

    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;

    $types .= 'ssss';
}

/*
|--------------------------------------------------------------------------
| Ordering
|--------------------------------------------------------------------------
*/

$sql .= "
    ORDER BY
        CASE
            WHEN ca.assigned_to IS NULL THEN 0
            ELSE 1
        END ASC,
        FIELD(c.priority, 'urgent', 'high', 'medium', 'low'),
        c.created_at DESC
";

/*
|--------------------------------------------------------------------------
| Execute query
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();

$complaints = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/*
|--------------------------------------------------------------------------
| Department statistics
|--------------------------------------------------------------------------
*/

$statsStmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_complaints,
        SUM(c.status = 'assigned') AS assigned_count,
        SUM(c.status = 'in_progress') AS progress_count,
        SUM(c.status = 'resolved') AS resolved_count,
        SUM(c.status = 'closed') AS closed_count,
        SUM(ca.assigned_to IS NULL) AS available_count
    FROM complaint_assignments ca
    INNER JOIN complaints c
        ON c.id = ca.complaint_id
    WHERE ca.department_id = ?
      AND ca.id = (
          SELECT MAX(ca2.id)
          FROM complaint_assignments ca2
          WHERE ca2.complaint_id = c.id
      )
      AND (
          ca.assigned_to = ?
          OR ca.assigned_to IS NULL
      )
");

$statsStmt->bind_param('ii', $departmentId, $userId);
$statsStmt->execute();

$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();

$pageTitle = 'Department Complaints';
$activePage = 'complaints';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <span class="eyebrow">Department Management</span>
        <h1>Department Complaints</h1>
        <p class="muted">
            Manage complaints handled by
            <?= e($department['department_name']) ?>.
        </p>
    </div>
</div>

<!-- Department statistics -->

<div class="stats-grid">

    <div class="stat-card">
        <span class="stat-label">Total Complaints</span>
        <strong class="stat-value">
            <?= (int) ($stats['total_complaints'] ?? 0) ?>
        </strong>
    </div>

    <div class="stat-card">
        <span class="stat-label">Available to Claim</span>
        <strong class="stat-value">
            <?= (int) ($stats['available_count'] ?? 0) ?>
        </strong>
    </div>

    <div class="stat-card">
        <span class="stat-label">In Progress</span>
        <strong class="stat-value">
            <?= (int) ($stats['progress_count'] ?? 0) ?>
        </strong>
    </div>

    <div class="stat-card">
        <span class="stat-label">Resolved</span>
        <strong class="stat-value">
            <?= (int) ($stats['resolved_count'] ?? 0) ?>
        </strong>
    </div>

</div>

<!-- Search and filters -->

<div class="card">

    <div class="section-heading">
        <h2>Search and Filter</h2>
    </div>

    <form method="GET" class="filter-form">

        <div class="form-group">

            <label for="search">Search Complaints</label>

            <input
                type="text"
                id="search"
                name="search"
                placeholder="Complaint number, title, location or citizen"
                value="<?= e($search) ?>"
                maxlength="100"
            >

        </div>

        <div class="form-group">

            <label for="status">Complaint Status</label>

            <select name="status" id="status">

                <option value="">All Statuses</option>

                <?php foreach ($allowedStatuses as $item): ?>

                    <option
                        value="<?= e($item) ?>"
                        <?= $status === $item ? 'selected' : '' ?>
                    >
                        <?= e(ucwords(str_replace('_', ' ', $item))) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="form-group">

            <label for="assignment">Assignment</label>

            <select name="assignment" id="assignment">

                <option value="">All Assignments</option>

                <option
                    value="available"
                    <?= $assignmentFilter === 'available' ? 'selected' : '' ?>
                >
                    Available to Claim
                </option>

                <option
                    value="mine"
                    <?= $assignmentFilter === 'mine' ? 'selected' : '' ?>
                >
                    Assigned to Me
                </option>

            </select>

        </div>

        <div class="form-actions">

            <button type="submit" class="btn btn-primary">
                Apply Filters
            </button>

            <a href="complaints.php" class="btn btn-secondary">
                Clear Filters
            </a>

        </div>

    </form>

</div>

<!-- Complaint records -->

<div class="card">

    <div class="section-heading">

        <div>
            <h2>Complaint Records</h2>
            <p class="muted">
                Complaints currently available to your department.
            </p>
        </div>

        <span class="muted">
            <?= count($complaints) ?> complaint(s)
        </span>

    </div>

    <?php if (empty($complaints)): ?>

        <div class="empty-state">
            <h3>No complaints found</h3>

            <p>
                There are no complaints matching your current search or filters.
            </p>
        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table>

                <thead>
                    <tr>
                        <th>Complaint No.</th>
                        <th>Complaint Details</th>
                        <th>Citizen</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Assignment</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($complaints as $complaint): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= e($complaint['complaint_number']) ?>
                                </strong>
                            </td>

                            <td>
                                <strong>
                                    <?= e($complaint['title']) ?>
                                </strong>

                                <div class="muted">
                                    <?= e($complaint['location']) ?>
                                </div>
                            </td>

                            <td>
                                <?= e($complaint['citizen_name']) ?>
                            </td>

                            <td>
                                <?= e(
                                    $complaint['category_name'] ?? 'Uncategorized'
                                ) ?>
                            </td>

                            <td>
                                <span class="priority-<?= e($complaint['priority']) ?>">
                                    <?= e(ucfirst($complaint['priority'])) ?>
                                </span>
                            </td>

                            <td>
                                <span class="status status-<?= e($complaint['status']) ?>">
                                    <?= e(
                                        ucwords(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $complaint['status']
                                            )
                                        )
                                    ) ?>
                                </span>
                            </td>

                            <td>

                                <?php if ($complaint['assigned_to'] === null): ?>

                                    <span class="muted">
                                        Available to claim
                                    </span>

                                <?php else: ?>

                                    <span>
                                        <?= e($complaint['assigned_staff'] ?? 'Assigned to you') ?>
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= e(
                                    date(
                                        'Y-m-d',
                                        strtotime($complaint['created_at'])
                                    )
                                ) ?>
                            </td>

                            <td>
                                <a
                                    href="complaint-details.php?id=<?= (int) $complaint['id'] ?>"
                                    class="btn btn-sm btn-primary"
                                >
                                    View
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>