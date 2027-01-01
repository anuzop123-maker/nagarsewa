
<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('ward_officer');

$wardId = (int) ($_SESSION['ward_id'] ?? 0);

if ($wardId <= 0) {
    http_response_code(403);
    exit('Your account is not assigned to a valid ward. Please contact the administrator.');
}

$pageTitle = 'Ward Dashboard';
$activePage = 'dashboard';

/* Ward complaint statistics */
$statsSql = "
    SELECT
        COUNT(*) AS total,
        SUM(status = 'submitted') AS submitted,
        SUM(status = 'under_review') AS under_review,
        SUM(status = 'assigned') AS assigned,
        SUM(status = 'in_progress') AS in_progress,
        SUM(status = 'resolved') AS resolved,
        SUM(status = 'closed') AS closed
    FROM complaints
    WHERE ward_id = ?
";

$statsStmt = $conn->prepare($statsSql);
$statsStmt->bind_param('i', $wardId);
$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();

/* Recent complaints belonging to this ward */
$recentSql = "
    SELECT
        c.id,
        c.complaint_number,
        c.title,
        c.status,
        c.priority,
        c.created_at,
        u.full_name AS citizen_name
    FROM complaints c
    INNER JOIN users u ON u.id = c.citizen_id
    WHERE c.ward_id = ?
    ORDER BY c.created_at DESC
    LIMIT 8
";

$recentStmt = $conn->prepare($recentSql);
$recentStmt->bind_param('i', $wardId);
$recentStmt->execute();
$recentComplaints = $recentStmt->get_result();

/* Pending resolution verification */
$verificationSql = "
    SELECT COUNT(*) AS total
    FROM complaints
    WHERE ward_id = ?
      AND status = 'resolved'
";

$verificationStmt = $conn->prepare($verificationSql);
$verificationStmt->bind_param('i', $wardId);
$verificationStmt->execute();
$verificationCount = (int) $verificationStmt->get_result()->fetch_assoc()['total'];
$verificationStmt->close();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h2>Ward Officer Dashboard</h2>
        <p>Manage and monitor public complaints assigned to your ward.</p>
    </div>

    <a href="<?= APP_URL ?>/ward/complaints.php" class="btn btn-primary">
        View Ward Complaints
    </a>
</div>

<!-- Ward information -->
<div class="content-card">
    <div class="section-heading">
        <div>
            <h3>Ward Overview</h3>
            <p>Godawari Municipality, Lalitpur</p>
        </div>

        <span class="badge badge-assigned">
            Ward <?= $wardId ?>
        </span>
    </div>

    <p>
        This dashboard displays complaint activity for your assigned ward.
        You can review submissions, forward complaints to departments,
        and verify completed resolutions.
    </p>
</div>

<!-- Complaint statistics -->
<div class="stats-grid">

    <div class="stat-card">
        <span class="stat-label">Total Complaints</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['total'] ?? 0)) ?>
        </strong>
        <span class="stat-description">All ward complaints</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">New Submissions</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['submitted'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Awaiting review</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Under Review</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['under_review'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Being reviewed</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">In Progress</span>
        <strong class="stat-value">
            <?= number_format(
                (int) ($stats['assigned'] ?? 0) +
                (int) ($stats['in_progress'] ?? 0)
            ) ?>
        </strong>
        <span class="stat-description">Assigned or being addressed</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Resolved</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['resolved'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Awaiting ward verification</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Closed</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['closed'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Completed complaints</span>
    </div>

</div>

<!-- Verification reminder -->
<?php if ($verificationCount > 0): ?>
    <div class="content-card">
        <div class="section-heading">
            <div>
                <h3>Resolution Verification</h3>
                <p>
                    <?= $verificationCount ?>
                    complaint(s) have been marked resolved by department staff
                    and are awaiting ward verification.
                </p>
            </div>

            <a
                href="<?= APP_URL ?>/ward/complaints.php?status=resolved"
                class="btn btn-primary"
            >
                Review Resolutions
            </a>
        </div>
    </div>
<?php endif; ?>

<!-- Quick actions -->
<div class="section-heading">
    <div>
        <h3>Quick Actions</h3>
        <p>Common ward management tasks.</p>
    </div>
</div>

<div class="stats-grid">

    <a href="<?= APP_URL ?>/ward/complaints.php" class="content-card">
        <h3>Ward Complaints</h3>
        <p>View, search and review complaints submitted in your ward.</p>
        <span class="text-link">Open complaints →</span>
    </a>

    <a href="<?= APP_URL ?>/ward/notifications.php" class="content-card">
        <h3>Notifications</h3>
        <p>Review updates and important complaint notifications.</p>
        <span class="text-link">View notifications →</span>
    </a>

</div>

<!-- Recent complaints -->
<div class="section-heading">
    <div>
        <h3>Recent Complaints</h3>
        <p>Latest complaints received in Ward <?= $wardId ?>.</p>
    </div>

    <a href="<?= APP_URL ?>/ward/complaints.php" class="btn btn-secondary">
        View All
    </a>
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Complaint Number</th>
                <th>Complaint</th>
                <th>Citizen</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Submitted</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($recentComplaints->num_rows > 0): ?>

            <?php while ($complaint = $recentComplaints->fetch_assoc()): ?>

                <tr>
                    <td>
                        <strong><?= e($complaint['complaint_number']) ?></strong>
                    </td>

                    <td><?= e($complaint['title']) ?></td>

                    <td><?= e($complaint['citizen_name']) ?></td>

                    <td>
                        <?= e(ucfirst($complaint['priority'] ?? 'Normal')) ?>
                    </td>

                    <td>
                        <span class="badge badge-<?= e($complaint['status']) ?>">
                            <?= e(ucwords(str_replace('_', ' ', $complaint['status']))) ?>
                        </span>
                    </td>

                    <td>
                        <?= date('d M Y', strtotime($complaint['created_at'])) ?>
                    </td>

                    <td>
                        <a
                            href="<?= APP_URL ?>/ward/complaint-details.php?id=<?= (int) $complaint['id'] ?>"
                            class="btn btn-secondary btn-sm"
                        >
                            View
                        </a>
                    </td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="7" class="table-empty">
                    No complaints have been submitted to your ward yet.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>
    </table>
</div>

<?php
$recentStmt->close();
require_once __DIR__ . '/../includes/footer.php';
?>
