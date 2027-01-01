
<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$pageTitle = 'User Management';
$activePage = 'users';

$search = trim($_GET['search'] ?? '');
$role = trim($_GET['role'] ?? '');

$allowedRoles = [
    'citizen',
    'ward_officer',
    'department_staff',
    'admin'
];

if (!in_array($role, $allowedRoles, true)) {
    $role = '';
}

/* User statistics */
$statsQuery = "
    SELECT
        COUNT(*) AS total_users,
        SUM(role = 'citizen') AS citizens,
        SUM(role = 'ward_officer') AS ward_officers,
        SUM(role = 'department_staff') AS department_staff,
        SUM(role = 'admin') AS administrators
    FROM users
";

$statsResult = $conn->query($statsQuery);
$userStats = $statsResult->fetch_assoc();

/* User list with optional filters */
$sql = "
    SELECT
        id,
        full_name,
        email,
        phone,
        role,
        ward_id,
        department_id,
        status,
        created_at
    FROM users
    WHERE 1 = 1
";

$types = '';
$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            full_name LIKE ?
            OR email LIKE ?
            OR phone LIKE ?
        )
    ";

    $searchTerm = '%' . $search . '%';

    $types .= 'sss';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($role !== '') {
    $sql .= " AND role = ?";
    $types .= 's';
    $params[] = $role;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);

if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$usersResult = $stmt->get_result();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div>
        <h2>User Management</h2>
        <p>View and manage NagarSewa accounts across Godawari Municipality.</p>
    </div>

    <a href="<?= APP_URL ?>/admin/create-user.php" class="btn btn-primary">
        + Create New User
    </a>
</div>

<!-- User statistics -->
<div class="stats-grid">

    <div class="stat-card">
        <span class="stat-label">Total Users</span>
        <strong class="stat-value">
            <?= number_format((int) ($userStats['total_users'] ?? 0)) ?>
        </strong>
        <span class="stat-description">All registered accounts</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Citizens</span>
        <strong class="stat-value">
            <?= number_format((int) ($userStats['citizens'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Citizen accounts</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Ward Officers</span>
        <strong class="stat-value">
            <?= number_format((int) ($userStats['ward_officers'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Ward administration accounts</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Department Staff</span>
        <strong class="stat-value">
            <?= number_format((int) ($userStats['department_staff'] ?? 0)) ?>
        </strong>
        <span class="stat-description">Department accounts</span>
    </div>

</div>

<!-- Search and filters -->
<div class="section-heading">
    <div>
        <h3>Registered Accounts</h3>
        <p>Search users or filter the list by account role.</p>
    </div>
</div>

<form method="GET" action="" class="filter-bar">

    <div class="filter-group">
        <label for="search">Search Users</label>
        <input
            type="search"
            id="search"
            name="search"
            value="<?= e($search) ?>"
            placeholder="Name, email or phone number"
        >
    </div>

    <div class="filter-group">
        <label for="role">Account Role</label>
        <select id="role" name="role">
            <option value="">All Roles</option>

            <?php foreach ($allowedRoles as $roleOption): ?>
                <option
                    value="<?= e($roleOption) ?>"
                    <?= $role === $roleOption ? 'selected' : '' ?>
                >
                    <?= e(ucwords(str_replace('_', ' ', $roleOption))) ?>
                </option>
            <?php endforeach; ?>

        </select>
    </div>

    <button type="submit" class="btn btn-primary">
        Apply Filters
    </button>

    <a href="<?= APP_URL ?>/admin/users.php" class="btn btn-secondary">
        Reset
    </a>

</form>

<!-- User table -->
<div class="table-container">

    <table>
        <thead>
            <tr>
                <th>User</th>
                <th>Contact Information</th>
                <th>Role</th>
                <th>Ward</th>
                <th>Department ID</th>
                <th>Account Status</th>
                <th>Registered</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($usersResult->num_rows > 0): ?>

            <?php while ($user = $usersResult->fetch_assoc()): ?>

                <?php
                    $roleLabel = ucwords(
                        str_replace('_', ' ', $user['role'])
                    );

                    $statusLabel = ucfirst($user['status'] ?? 'Unknown');

                    $statusClass = strtolower(
                        str_replace(' ', '-', $statusLabel)
                    );

                    $statusBadgeClass = 'badge';

                    if (strtolower($statusLabel) === 'active') {
                        $statusBadgeClass .= ' badge-resolved';
                    } elseif (strtolower($statusLabel) === 'inactive') {
                        $statusBadgeClass .= ' badge-rejected';
                    }
                ?>

                <tr>
                    <td>
                        <strong><?= e($user['full_name']) ?></strong>
                        <br>
                        <span class="form-help">
                            User ID: <?= (int) $user['id'] ?>
                        </span>
                    </td>

                    <td>
                        <?= e($user['email']) ?>

                        <?php if (!empty($user['phone'])): ?>
                            <br>
                            <span class="form-help">
                                <?= e($user['phone']) ?>
                            </span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <span class="badge badge-assigned">
                            <?= e($roleLabel) ?>
                        </span>
                    </td>

                    <td>
                        <?= $user['ward_id'] !== null
                            ? 'Ward ' . (int) $user['ward_id']
                            : '—' ?>
                    </td>

                    <td>
                        <?= $user['department_id'] !== null
                            ? (int) $user['department_id']
                            : '—' ?>
                    </td>

                    <td>
                        <span class="<?= e($statusBadgeClass) ?>">
                            <?= e($statusLabel) ?>
                        </span>
                    </td>

                    <td>
                        <?= !empty($user['created_at'])
                            ? date('d M Y', strtotime($user['created_at']))
                            : '—' ?>
                    </td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="7" class="table-empty">
                    No user accounts found matching your search.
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
