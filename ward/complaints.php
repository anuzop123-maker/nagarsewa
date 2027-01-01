
<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('ward_officer');

$wardId = (int) ($_SESSION['ward_id'] ?? 0);

if ($wardId <= 0) {
    http_response_code(403);
    exit('Your account is not assigned to a valid ward.');
}

$pageTitle = 'Ward Complaints';
$activePage = 'complaints';

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');

$allowedStatuses = [
    'submitted',
    'under_review',
    'assigned',
    'in_progress',
    'resolved',
    'closed'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

/* Ward complaint statistics */
$statsSql = "
    SELECT
        COUNT(*) AS total,
        SUM(status = 'submitted') AS submitted,
        SUM(status IN ('under_review', 'assigned', 'in_progress')) AS active,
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

/* Complaint list filters */
$sql = "
    SELECT
        c.id,
        c.complaint_number,
        c.title,
        c.category_id,
        c.location,
        c.priority,
        c.status,
        c.created_at,
        u.full_name AS citizen_name
    FROM complaints c
    INNER JOIN users u ON u.id = c.citizen_id
    WHERE c.ward_id = ?
";

$types = 'i';
$params = [$wardId];

if ($search !== '') {
    $sql .= "
        AND (
            c.complaint_number LIKE ?
            OR c.title LIKE ?
            OR c.location LIKE ?
            OR u.full_name LIKE ?
        )
    ";

    $term = '%' . $search . '%';

    $types .= 'ssss';
    for ($i = 0; $i < 4; $i++) {
        $params[] = $term;
    }
}

if ($status !== '') {
    $sql .= " AND c.status = ?";
    $types .= 's';
    $params[] = $status;
}

$sql .= " ORDER BY c.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();

$complaints = $stmt->get_result();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h2>Ward Complaints</h2>
        <p>Review and manage complaints submitted within Ward <?= $wardId ?>.</p>
    </div>
</div>

<!-- Summary cards -->
<div class="stats-grid">

    <div class="stat-card">
        <span class="stat-label">Total Complaints</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['total'] ?? 0)) ?>
        </strong>
        <span class="stat-description">All ward submissions</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">New Submissions</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['submitted'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Awaiting review</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Active Complaints</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['active'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Under review or in progress</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Resolved</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['resolved'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Awaiting verification</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Closed</span>
        <strong class="stat-value">
            <?= number_format((int) ($stats['closed'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Completed complaints</span>
    </div>

</div>

<!-- Filters -->
<div class="section-heading">
    <div>
        <h3>Complaint Records</h3>
        <p>Search by complaint number, title, location or citizen.</p>
    </div>
</div>

<form method="GET" action="" class="filter-bar">

    <div class="filter-group">
        <label for="search">Search Complaints</label>
        <input
            type="search"
            id="search"
            name="search"
            value="<?= e($search) ?>"
            placeholder="Complaint number, title or citizen"
        >
    </div>

    <div class="filter-group">
        <label for="status">Complaint Status</label>
        <select id="status" name="status">
            <option value="">All Statuses</option>

            <?php foreach ($allowedStatuses as $statusOption): ?>
                <option
                    value="<?= e($statusOption) ?>"
                    <?= $status === $statusOption ? 'selected' : '' ?>
                >
                    <?= e(ucwords(str_replace('_', ' ', $statusOption))) ?>
                </option>
            <?php endforeach; ?>

        </select>
    </div>

    <button type="submit" class="btn btn-primary">
        Apply Filters
    </button>

    <a href="<?= APP_URL ?>/ward/complaints.php" class="btn btn-secondary">
        Reset
    </a>

</form>

<!-- Complaint table -->
<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Complaint Number</th>
                <th>Complaint Details</th>
                <th>Citizen</th>
                <th>Location</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Submitted</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($complaints->num_rows > 0): ?>

            <?php while ($complaint = $complaints->fetch_assoc()): ?>

                <tr>
                    <td>
                        <strong>
                            <?= e($complaint['complaint_number']) ?>
                        </strong>
                    </td>

                    <td>
                        <strong><?= e($complaint['title']) ?></strong>
                        <br>
                        <span class="form-help">
                            Category ID: <?= (int) $complaint['category_id'] ?>
                        </span>
                    </td>

                    <td><?= e($complaint['citizen_name']) ?></td>

                    <td><?= e($complaint['location']) ?></td>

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
                            View Details
                        </a>
                    </td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="8" class="table-empty">
                    No complaints found for the selected filters.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>
    </table>
</div>

<?php
$stmt->close();
require_once __DIR__ . '/../includes/footer.php';
?>
