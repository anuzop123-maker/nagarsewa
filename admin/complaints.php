
<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$pageTitle = 'Complaint Management';
$activePage = 'complaints';

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$wardId = filter_input(INPUT_GET, 'ward_id', FILTER_VALIDATE_INT);

$allowedStatuses = [
    'submitted',
    'under_review',
    'assigned',
    'in_progress',
    'resolved',
    'closed',
    'rejected'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$sql = "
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
    WHERE 1 = 1
";

$types = '';
$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            c.complaint_number LIKE ?
            OR c.title LIKE ?
            OR u.full_name LIKE ?
        )
    ";

    $searchTerm = '%' . $search . '%';

    $types .= 'sss';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($status !== '') {
    $sql .= " AND c.status = ?";
    $types .= 's';
    $params[] = $status;
}

if ($wardId !== false && $wardId !== null && $wardId >= 1 && $wardId <= 14) {
    $sql .= " AND c.ward_id = ?";
    $types .= 'i';
    $params[] = $wardId;
}

$sql .= " ORDER BY c.created_at DESC";

$stmt = $conn->prepare($sql);

if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$complaintsResult = $stmt->get_result();

$totalResult = $conn->query("SELECT COUNT(*) AS total FROM complaints");
$totalComplaints = (int) $totalResult->fetch_assoc()['total'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h2>Complaint Management</h2>
        <p>Review and monitor complaints submitted across all 14 municipal wards.</p>
    </div>

    <div>
        <span class="badge badge-assigned">
            <?= number_format($totalComplaints) ?> Total Complaints
        </span>
    </div>
</div>

<div class="stats-grid">

    <div class="stat-card">
        <span class="stat-label">All Complaints</span>
        <strong class="stat-value"><?= number_format($totalComplaints) ?></strong>
        <span class="stat-description">Registered in NagarSewa</span>
    </div>

    <?php
    $statusCounts = [
        'submitted' => 'Submitted',
        'under_review' => 'Under Review',
        'in_progress' => 'In Progress'
    ];

    foreach ($statusCounts as $statusKey => $statusLabel):
        $countStmt = $conn->prepare(
            "SELECT COUNT(*) AS total FROM complaints WHERE status = ?"
        );
        $countStmt->bind_param('s', $statusKey);
        $countStmt->execute();
        $count = (int) $countStmt->get_result()->fetch_assoc()['total'];
        $countStmt->close();
    ?>

        <div class="stat-card">
            <span class="stat-label"><?= e($statusLabel) ?></span>
            <strong class="stat-value"><?= number_format($count) ?></strong>
            <span class="stat-description">Current status</span>
        </div>

    <?php endforeach; ?>

</div>

<div class="section-heading">
    <div>
        <h3>All Complaints</h3>
        <p>Search and filter complaints to find specific records.</p>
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

    <div class="filter-group">
        <label for="ward_id">Municipal Ward</label>
        <select id="ward_id" name="ward_id">
            <option value="">All Wards</option>

            <?php for ($i = 1; $i <= 14; $i++): ?>
                <option
                    value="<?= $i ?>"
                    <?= (int) $wardId === $i ? 'selected' : '' ?>
                >
                    Ward <?= $i ?>
                </option>
            <?php endfor; ?>

        </select>
    </div>

    <button type="submit" class="btn btn-primary">
        Apply Filters
    </button>

    <a href="<?= APP_URL ?>/admin/complaints.php" class="btn btn-secondary">
        Reset
    </a>

</form>

<div class="table-container">

    <table>
        <thead>
            <tr>
                <th>Complaint Number</th>
                <th>Complaint Details</th>
                <th>Citizen</th>
                <th>Ward</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Date Submitted</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($complaintsResult->num_rows > 0): ?>

            <?php while ($complaint = $complaintsResult->fetch_assoc()): ?>

                <?php
                    $statusClass = 'status-' . strtolower(
                        str_replace(' ', '_', $complaint['status'])
                    );
                ?>

                <tr>
                    <td>
                        <strong><?= e($complaint['complaint_number']) ?></strong>
                    </td>

                    <td>
                        <strong><?= e($complaint['title']) ?></strong>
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
                            View Details
                        </a>
                    </td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="8" class="table-empty">
                    No complaints found matching your filters.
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
