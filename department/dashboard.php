<?php
require_once __DIR__ . '/../includes/auth.php';

requireRole('department_staff');

$userId = (int) ($_SESSION['user_id'] ?? 0);
$departmentId = (int) ($_SESSION['department_id'] ?? 0);

if ($userId <= 0 || $departmentId <= 0) {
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
    exit('Your department is unavailable. Please contact the administrator.');
}

/*
|--------------------------------------------------------------------------
| Department complaint statistics
|--------------------------------------------------------------------------
|
| Only the latest assignment for each complaint is counted.
| Complaints assigned to another staff member are excluded.
|
*/

$statsStmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_complaints,

        COALESCE(SUM(c.status = 'assigned'), 0) AS pending,

        COALESCE(SUM(c.status = 'in_progress'), 0) AS in_progress,

        COALESCE(SUM(c.status = 'resolved'), 0) AS resolved,

        COALESCE(SUM(c.status = 'closed'), 0) AS closed,

        COALESCE(SUM(ca.assigned_to IS NULL), 0) AS available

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

/*
|--------------------------------------------------------------------------
| Recent complaints
|--------------------------------------------------------------------------
|
| Includes complaints assigned to this staff member and
| complaints that are available for department staff to claim.
|
*/

$recentStmt = $conn->prepare("
    SELECT
        c.id,
        c.complaint_number,
        c.title,
        c.priority,
        c.status,
        c.created_at,

        cc.category_name,

        w.ward_number,
        w.ward_name,

        ca.assigned_to,

        assigned.full_name AS assigned_staff

    FROM complaint_assignments ca

    INNER JOIN complaints c
        ON c.id = ca.complaint_id

    LEFT JOIN complaint_categories cc
        ON cc.id = c.category_id

    LEFT JOIN wards w
        ON w.id = c.ward_id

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

    ORDER BY
        CASE
            WHEN ca.assigned_to IS NULL THEN 0
            ELSE 1
        END ASC,

        FIELD(c.priority, 'urgent', 'high', 'medium', 'low'),

        c.created_at DESC

    LIMIT 8
");

$recentStmt->bind_param('ii', $departmentId, $userId);
$recentStmt->execute();

$recentComplaints = $recentStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$recentStmt->close();

/*
|--------------------------------------------------------------------------
| Page setup
|--------------------------------------------------------------------------
*/

$pageTitle = 'Department Dashboard';
$activePage = 'dashboard';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Welcome section -->

<section class="dashboard-welcome">

    <div>

        <span class="welcome-label">
            Department Staff Portal
        </span>

        <h2>
            Welcome, <?= e($_SESSION['full_name'] ?? 'Staff Member') ?>
        </h2>

        <p>
            <?= e($department['department_name']) ?>
            · Godawari Municipality
        </p>

    </div>

    <a
        href="<?= APP_URL ?>/department/complaints.php"
        class="btn btn-primary"
    >
        View Department Complaints
    </a>

</section>

<!-- Statistics -->

<section class="stats-grid">

    <div class="stat-card">

        <span class="stat-label">
            Total Complaints
        </span>

        <strong class="stat-number">
            <?= (int) ($stats['total_complaints'] ?? 0) ?>
        </strong>

        <span class="stat-description">
            Available to you or assigned to you
        </span>

    </div>

    <div class="stat-card">

        <span class="stat-label">
            Available to Claim
        </span>

        <strong class="stat-number">
            <?= (int) ($stats['available'] ?? 0) ?>
        </strong>

        <span class="stat-description">
            Awaiting individual assignment
        </span>

    </div>

    <div class="stat-card">

        <span class="stat-label">
            Pending
        </span>

        <strong class="stat-number">
            <?= (int) ($stats['pending'] ?? 0) ?>
        </strong>

        <span class="stat-description">
            Awaiting department action
        </span>

    </div>

    <div class="stat-card">

        <span class="stat-label">
            In Progress
        </span>

        <strong class="stat-number">
            <?= (int) ($stats['in_progress'] ?? 0) ?>
        </strong>

        <span class="stat-description">
            Currently being handled
        </span>

    </div>

    <div class="stat-card">

        <span class="stat-label">
            Resolved
        </span>

        <strong class="stat-number">
            <?= (int) ($stats['resolved'] ?? 0) ?>
        </strong>

        <span class="stat-description">
            Awaiting ward verification
        </span>

    </div>

    <div class="stat-card">

        <span class="stat-label">
            Closed
        </span>

        <strong class="stat-number">
            <?= (int) ($stats['closed'] ?? 0) ?>
        </strong>

        <span class="stat-description">
            Completed complaints
        </span>

    </div>

</section>

<!-- Recent complaints -->

<section class="card">

    <div class="section-heading">

        <div>

            <h2 class="card-title">
                Recent Department Complaints
            </h2>

            <p class="section-description">
                The latest complaints assigned to you or available for claiming.
            </p>

        </div>

        <a
            href="<?= APP_URL ?>/department/complaints.php"
            class="text-link"
        >
            View all complaints
        </a>

    </div>

    <div class="table-responsive">

        <table class="data-table">

            <thead>

                <tr>
                    <th>Complaint Number</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Ward</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Assignment</th>
                    <th>Action</th>
                </tr>

            </thead>

            <tbody>

                <?php if (!empty($recentComplaints)): ?>

                    <?php foreach ($recentComplaints as $complaint): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= e($complaint['complaint_number']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= e($complaint['title']) ?>
                            </td>

                            <td>
                                <?= e(
                                    $complaint['category_name'] ?? 'Uncategorized'
                                ) ?>
                            </td>

                            <td>

                                <?php if (!empty($complaint['ward_number'])): ?>

                                    Ward <?= (int) $complaint['ward_number'] ?>

                                    <?php if (!empty($complaint['ward_name'])): ?>
                                        - <?= e($complaint['ward_name']) ?>
                                    <?php endif; ?>

                                <?php else: ?>

                                    N/A

                                <?php endif; ?>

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

                                    <span class="muted">
                                        Assigned to you
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <a
                                    href="<?= APP_URL ?>/department/complaint-details.php?id=<?= (int) $complaint['id'] ?>"
                                    class="btn btn-sm btn-primary"
                                >
                                    View
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="8">

                            <div class="empty-state">

                                <h3>No complaints available</h3>

                                <p>
                                    Complaints forwarded to your department
                                    will appear here.
                                </p>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>