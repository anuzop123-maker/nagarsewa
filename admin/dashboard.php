
<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$pageTitle = 'Administrator Dashboard';
$activePage = 'dashboard';

/* Dashboard statistics */
$statsQuery = "
    SELECT
        COUNT(*) AS total_complaints,
        SUM(status = 'submitted') AS submitted_complaints,
        SUM(status = 'under_review') AS under_review_complaints,
        SUM(status = 'assigned') AS assigned_complaints,
        SUM(status = 'in_progress') AS in_progress_complaints,
        SUM(status = 'resolved') AS resolved_complaints,
        SUM(status = 'closed') AS closed_complaints
    FROM complaints
";

$statsResult = $conn->query($statsQuery);
$stats = $statsResult->fetch_assoc();

/* User statistics */
$userQuery = "
    SELECT
        COUNT(*) AS total_users,
        SUM(role = 'citizen') AS citizens,
        SUM(role = 'ward_officer') AS ward_officers,
        SUM(role = 'department_staff') AS department_staff
    FROM users
";

$userResult = $conn->query($userQuery);
$userStats = $userResult->fetch_assoc();

/* Recent complaints */
$recentQuery = "
    SELECT
        c.id,
        c.complaint_number,
        c.title,
        c.status,
        c.priority,
        c.ward_id,
        c.created_at,
        u.full_name AS citizen_name
    FROM complaints c
    LEFT JOIN users u ON c.citizen_id = u.id
    ORDER BY c.created_at DESC
    LIMIT 8
";

$recentResult = $conn->query($recentQuery);

/* Monthly complaints */
$monthlyQuery = "
    SELECT COUNT(*) AS monthly_complaints
    FROM complaints
    WHERE YEAR(created_at) = YEAR(CURRENT_DATE())
      AND MONTH(created_at) = MONTH(CURRENT_DATE())
";

$monthlyResult = $conn->query($monthlyQuery);
$monthlyStats = $monthlyResult->fetch_assoc();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h2>Welcome to NagarSewa</h2>
        <p>Monitor municipal complaints and service activities across Godawari Municipality.</p>
    </div>

    <a href="<?= APP_URL ?>/admin/reports.php" class="btn btn-primary">
        View Reports
    </a>
</div>

<!-- Complaint statistics -->
<div class="section-heading">
    <div>
        <h3>Complaint Overview</h3>
        <p>Current complaint statistics across all 14 wards.</p>
    </div>
</div>

<div class="stats-grid">

    <div class="stat-card">
        <span class="stat-label">Total Complaints</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['total_complaints'] ?? 0)) ?>
        </strong>
        <span class="stat-description">All registered complaints</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Awaiting Review</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['submitted_complaints'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Newly submitted complaints</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">In Progress</span>
        <strong class="stat-value">
            <?= number_format(
                (int) ($stats['assigned_complaints'] ?? 0) +
                (int) ($stats['in_progress_complaints'] ?? 0)
            ) ?>
        </strong>
        <span class="stat-description">Assigned or being addressed</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Resolved</span>
        <strong class="stat-value">
            <?= number_format(
                (int) ($stats['resolved_complaints'] ?? 0) +
                (int) ($stats['closed_complaints'] ?? 0)
            ) ?>
        </strong>
        <span class="stat-description">Resolved and closed complaints</span>
    </div>

</div>

<!-- Additional overview -->
<div class="dashboard-grid">

    <section class="card">
        <div class="card-header">
            <div>
                <h3>Complaint Status</h3>
                <span class="form-help">Breakdown by current workflow stage</span>
            </div>
        </div>

        <div class="detail-grid">

            <div class="detail-item">
                <span class="detail-label">Submitted</span>
                <strong class="detail-value">
                    <?= (int) ($stats['submitted_complaints'] ?? 0) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Under Review</span>
                <strong class="detail-value">
                    <?= (int) ($stats['under_review_complaints'] ?? 0) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Assigned</span>
                <strong class="detail-value">
                    <?= (int) ($stats['assigned_complaints'] ?? 0) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">In Progress</span>
                <strong class="detail-value">
                    <?= (int) ($stats['in_progress_complaints'] ?? 0) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Resolved</span>
                <strong class="detail-value">
                    <?= (int) ($stats['resolved_complaints'] ?? 0) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Closed</span>
                <strong class="detail-value">
                    <?= (int) ($stats['closed_complaints'] ?? 0) ?>
                </strong>
            </div>

        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <div>
                <h3>Municipality Overview</h3>
                <span class="form-help">Registered users and monthly activity</span>
            </div>
        </div>

        <div class="detail-grid">

            <div class="detail-item">
                <span class="detail-label">Total Users</span>
                <strong class="detail-value">
                    <?= number_format((int) ($userStats['total_users'] ?? 0)) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Registered Citizens</span>
                <strong class="detail-value">
                    <?= number_format((int) ($userStats['citizens'] ?? 0)) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Ward Officers</span>
                <strong class="detail-value">
                    <?= number_format((int) ($userStats['ward_officers'] ?? 0)) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Department Staff</span>
                <strong class="detail-value">
                    <?= number_format((int) ($userStats['department_staff'] ?? 0)) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">This Month</span>
                <strong class="detail-value">
                    <?= number_format((int) ($monthlyStats['monthly_complaints'] ?? 0)) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Municipal Wards</span>
                <strong class="detail-value">14</strong>
            </div>

        </div>
    </section>

</div>

<!-- Quick actions -->
<div class="section-heading">
    <div>
        <h3>Quick Actions</h3>
        <p>Frequently used administration functions.</p>
    </div>
</div>

<div class="grid-3">

    <a href="<?= APP_URL ?>/admin/users.php" class="card">
        <h3>Manage Users</h3>
        <p class="form-help">View and manage municipal system accounts.</p>
        <span class="btn btn-secondary btn-sm">Open User Management</span>
    </a>

    <a href="<?= APP_URL ?>/admin/complaints.php" class="card">
        <h3>Manage Complaints</h3>
        <p class="form-help">Review complaints submitted across all wards.</p>
        <span class="btn btn-secondary btn-sm">View Complaints</span>
    </a>

    <a href="<?= APP_URL ?>/admin/audit-logs.php" class="card">
        <h3>Audit Logs</h3>
        <p class="form-help">Review administrative actions and system activity.</p>
        <span class="btn btn-secondary btn-sm">View Audit Logs</span>
    </a>

</div>

<!-- Recent complaints -->
<div class="section-heading">
    <div>
        <h3>Recent Complaints</h3>
        <p>The latest complaints registered in NagarSewa.</p>
    </div>

    <a href="<?= APP_URL ?>/admin/complaints.php" class="btn btn-secondary btn-sm">
        View All Complaints
    </a>
</div>

<div class="table-container">

    <table>
        <thead>
            <tr>
                <th>Complaint Number</th>
                <th>Title</th>
                <th>Citizen</th>
                <th>Ward</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Date</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($recentResult->num_rows > 0): ?>

            <?php while ($complaint = $recentResult->fetch_assoc()): ?>

                <?php
                    $statusClass = 'status-' . strtolower(
                        str_replace(' ', '_', $complaint['status'])
                    );
                ?>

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
                        <?= e($complaint['citizen_name'] ?? 'Unknown') ?>
                    </td>

                    <td>
                        Ward <?= (int) $complaint['ward_id'] ?>
                    </td>

                    <td>
                        <?= e(ucfirst($complaint['priority'])) ?>
                    </td>

                    <td>
                        <span class="status-badge <?= e($statusClass) ?>">
                            <?= e(ucwords(str_replace('_', ' ', $complaint['status']))) ?>
                        </span>
                    </td>

                    <td>
                        <?= date('d M Y', strtotime($complaint['created_at'])) ?>
                    </td>

                    <td>
                        <a
                            href="<?= APP_URL ?>/admin/complaint-details.php?id=<?= (int) $complaint['id'] ?>"
                            class="btn btn-secondary btn-sm"
                        >
                            View
                        </a>
                    </td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="8" class="table-empty">
                    No complaints have been submitted yet.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>
    </table>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
