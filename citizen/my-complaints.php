<?php
require_once __DIR__ . '/../includes/auth.php';

requireRole('citizen');

$pageTitle = 'My Complaints';
$activePage = 'complaints';

$userId = (int) ($_SESSION['user_id'] ?? 0);

/*
|--------------------------------------------------------------------------
| Complaint statistics
|--------------------------------------------------------------------------
*/

$statsQuery = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status IN (
            'submitted',
            'under_review',
            'assigned',
            'in_progress'
        )), 0) AS pending,
        COALESCE(SUM(status = 'resolved'), 0) AS resolved,
        COALESCE(SUM(status = 'closed'), 0) AS closed
    FROM complaints
    WHERE citizen_id = ?
");

$statsQuery->bind_param('i', $userId);
$statsQuery->execute();

$stats = $statsQuery->get_result()->fetch_assoc();

$statsQuery->close();

/*
|--------------------------------------------------------------------------
| Fetch complaints and their latest department assignment
|--------------------------------------------------------------------------
*/

$complaintsQuery = $conn->prepare("
    SELECT
        c.id,
        c.complaint_number,
        c.title,
        c.location,
        c.status,
        c.priority,
        c.created_at,
        cc.category_name,
        d.department_name
    FROM complaints c
    LEFT JOIN complaint_categories cc
        ON c.category_id = cc.id
    LEFT JOIN complaint_assignments ca
        ON ca.id = (
            SELECT MAX(ca2.id)
            FROM complaint_assignments ca2
            WHERE ca2.complaint_id = c.id
        )
    LEFT JOIN departments d
        ON ca.department_id = d.id
    WHERE c.citizen_id = ?
    ORDER BY c.created_at DESC, c.id DESC
");

$complaintsQuery->bind_param('i', $userId);
$complaintsQuery->execute();

$complaints = $complaintsQuery->get_result();

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .my-complaints-page {
        width: 100%;
        max-width: 1450px;
        margin: 0 auto;
    }

    .complaints-intro {
        padding: 28px 30px;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        border-radius: 11px;
        background: linear-gradient(120deg, #123b63, #17628a);
        color: #ffffff;
    }

    .complaints-intro-label {
        display: block;
        margin-bottom: 9px;
        color: #c5e3f6;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 1.4px;
    }

    .complaints-intro h1 {
        margin: 0 0 8px;
        color: #ffffff;
        font-size: 25px;
    }

    .complaints-intro p {
        max-width: 650px;
        margin: 0;
        color: #e0edf6;
        font-size: 13px;
        line-height: 1.7;
    }

    .complaints-new-button {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 13px 19px;
        border-radius: 7px;
        background: #ffffff;
        color: #174a78;
        font-size: 13px;
        font-weight: 800;
        text-decoration: none;
        transition: background 0.2s, transform 0.2s;
    }

    .complaints-new-button:hover {
        background: #eaf3fa;
        transform: translateY(-1px);
    }

    .complaints-new-button:focus-visible,
    .complaints-detail-link:focus-visible,
    .complaints-empty-button:focus-visible {
        outline: 3px solid #60a5fa;
        outline-offset: 3px;
    }

    .complaints-stat-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 25px;
    }

    .complaints-stat-card {
        min-width: 0;
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 20px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 3px 12px rgba(15, 35, 60, 0.035);
    }

    .complaints-stat-icon {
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

    .complaints-stat-label {
        margin: 0 0 7px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.4;
    }

    .complaints-stat-number {
        margin: 0;
        color: #172b43;
        font-size: 25px;
        font-weight: 800;
        line-height: 1;
    }

    .complaints-history-card {
        padding: 25px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 3px 12px rgba(15, 35, 60, 0.035);
    }

    .complaints-history-heading {
        margin-bottom: 20px;
    }

    .complaints-history-heading h2 {
        margin: 0 0 6px;
        color: #172b43;
        font-size: 19px;
    }

    .complaints-history-heading p {
        margin: 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.6;
    }

    .complaints-success {
        padding: 14px 17px;
        margin-bottom: 20px;
        border: 1px solid #a7f3d0;
        border-radius: 8px;
        background: #ecfdf5;
        color: #047857;
        font-size: 13px;
        line-height: 1.6;
    }

    .complaints-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .complaints-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .complaints-table th {
        padding: 13px 12px;
        border-bottom: 1px solid #e2e8f0;
        background: #f5f8fb;
        color: #475569;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.35px;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .complaints-table td {
        padding: 15px 12px;
        border-bottom: 1px solid #edf0f4;
        color: #475569;
        font-size: 12px;
        vertical-align: middle;
    }

    .complaints-table tbody tr:last-child td {
        border-bottom: none;
    }

    .complaints-table tbody tr:hover {
        background: #fafcff;
    }

    .complaints-number {
        color: #174a78;
        font-weight: 800;
        white-space: nowrap;
    }

    .complaints-title {
        display: block;
        min-width: 125px;
        color: #1e293b;
        font-weight: 700;
    }

    .complaints-location {
        display: block;
        max-width: 180px;
        margin-top: 4px;
        color: #94a3b8;
        font-size: 11px;
        line-height: 1.5;
    }

    .complaints-status,
    .complaints-priority {
        display: inline-block;
        padding: 6px 9px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 800;
        white-space: nowrap;
    }

    .complaints-status-submitted {
        background: #eff6ff;
        color: #1d4ed8;
    }

    .complaints-status-under_review {
        background: #fff7ed;
        color: #c2410c;
    }

    .complaints-status-assigned {
        background: #f5f3ff;
        color: #6d28d9;
    }

    .complaints-status-in_progress {
        background: #fffbeb;
        color: #a16207;
    }

    .complaints-status-resolved {
        background: #ecfdf5;
        color: #047857;
    }

    .complaints-status-closed {
        background: #f1f5f9;
        color: #475569;
    }

    .complaints-priority-low {
        background: #f1f5f9;
        color: #475569;
    }

    .complaints-priority-medium {
        background: #eff6ff;
        color: #1d4ed8;
    }

    .complaints-priority-high {
        background: #fff7ed;
        color: #c2410c;
    }

    .complaints-priority-urgent {
        background: #fef2f2;
        color: #b91c1c;
    }

    .complaints-detail-link {
        color: #17628a;
        font-size: 12px;
        font-weight: 800;
        text-decoration: none;
        white-space: nowrap;
    }

    .complaints-detail-link:hover {
        text-decoration: underline;
    }

    .complaints-empty-state {
        padding: 48px 20px;
        text-align: center;
    }

    .complaints-empty-icon {
        width: 62px;
        height: 62px;
        margin: 0 auto 17px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: #edf4fa;
        color: #174a78;
        font-size: 27px;
    }

    .complaints-empty-state h3 {
        margin: 0 0 9px;
        color: #172b43;
        font-size: 18px;
    }

    .complaints-empty-state p {
        max-width: 420px;
        margin: 0 auto 21px;
        color: #64748b;
        font-size: 13px;
        line-height: 1.7;
    }

    .complaints-empty-button {
        display: inline-flex;
        padding: 12px 18px;
        border-radius: 7px;
        background: #174a78;
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }

    .complaints-empty-button:hover {
        background: #10395e;
    }

    @media (max-width: 1050px) {
        .complaints-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 650px) {
        .complaints-intro {
            padding: 23px 19px;
            flex-direction: column;
            align-items: flex-start;
        }

        .complaints-intro h1 {
            font-size: 21px;
        }

        .complaints-new-button {
            width: 100%;
        }

        .complaints-history-card {
            padding: 19px 13px;
        }

        .complaints-stat-card {
            padding: 15px 11px;
            gap: 9px;
        }

        .complaints-stat-icon {
            width: 36px;
            height: 36px;
            flex-basis: 36px;
            font-size: 16px;
        }

        .complaints-stat-number {
            font-size: 22px;
        }
    }

    @media (max-width: 400px) {
        .complaints-stat-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="my-complaints-page">

    <section class="complaints-intro">
        <div>
            <span class="complaints-intro-label">
                NAGARSEWA · CITIZEN SERVICES
            </span>

            <h1>My Complaints</h1>

            <p>
                View your complaint history and monitor the progress
                of issues reported to Godawari Municipality.
            </p>
        </div>

        <a
            href="<?php echo e(APP_URL); ?>/citizen/submit-complaint.php"
            class="complaints-new-button"
        >
            <span aria-hidden="true">+</span>
            New Complaint
        </a>
    </section>

    <section class="complaints-stat-grid">

        <div class="complaints-stat-card">
            <div class="complaints-stat-icon" aria-hidden="true">▤</div>
            <div>
                <p class="complaints-stat-label">Total Complaints</p>
                <h3 class="complaints-stat-number">
                    <?php echo number_format((int) ($stats['total'] ?? 0)); ?>
                </h3>
            </div>
        </div>

        <div class="complaints-stat-card">
            <div class="complaints-stat-icon" aria-hidden="true">◷</div>
            <div>
                <p class="complaints-stat-label">Pending / In Progress</p>
                <h3 class="complaints-stat-number">
                    <?php echo number_format((int) ($stats['pending'] ?? 0)); ?>
                </h3>
            </div>
        </div>

        <div class="complaints-stat-card">
            <div class="complaints-stat-icon" aria-hidden="true">✓</div>
            <div>
                <p class="complaints-stat-label">Resolved</p>
                <h3 class="complaints-stat-number">
                    <?php echo number_format((int) ($stats['resolved'] ?? 0)); ?>
                </h3>
            </div>
        </div>

        <div class="complaints-stat-card">
            <div class="complaints-stat-icon" aria-hidden="true">▣</div>
            <div>
                <p class="complaints-stat-label">Closed</p>
                <h3 class="complaints-stat-number">
                    <?php echo number_format((int) ($stats['closed'] ?? 0)); ?>
                </h3>
            </div>
        </div>

    </section>

    <section class="complaints-history-card">

        <div class="complaints-history-heading">
            <h2>Complaint History</h2>
            <p>
                All complaints submitted through your NagarSewa account.
            </p>
        </div>

        <?php if (isset($_GET['submitted']) && $_GET['submitted'] === '1'): ?>
            <div class="complaints-success" role="status">
                <strong>Complaint submitted successfully.</strong>
                Your complaint has been registered. You can track its
                progress using the complaint number below.
            </div>
        <?php endif; ?>

        <?php if ($complaints->num_rows > 0): ?>

            <div class="complaints-table-wrapper">
                <table class="complaints-table">
                    <thead>
                        <tr>
                            <th>Complaint Number</th>
                            <th>Complaint Details</th>
                            <th>Category</th>
                            <th>Department</th>
                            <th>Priority</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php while ($complaint = $complaints->fetch_assoc()): ?>

                            <?php
                            $status = (string) ($complaint['status'] ?? '');
                            $statusClass = preg_replace('/[^a-z_]/', '', $status);

                            $priority = strtolower(
                                (string) ($complaint['priority'] ?? '')
                            );

                            $priorityClass = preg_replace('/[^a-z]/', '', $priority);

                            $createdTimestamp = !empty($complaint['created_at'])
                                ? strtotime($complaint['created_at'])
                                : false;

                            $displayDate = $createdTimestamp !== false
                                ? date('d M Y', $createdTimestamp)
                                : 'Unavailable';

                            $statusLabel = $status !== ''
                                ? ucwords(str_replace('_', ' ', $status))
                                : 'Unknown';

                            $priorityLabel = $priority !== ''
                                ? ucfirst($priority)
                                : 'Not set';
                            ?>

                            <tr>
                                <td>
                                    <span class="complaints-number">
                                        <?php echo e($complaint['complaint_number'] ?? 'Unavailable'); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="complaints-title">
                                        <?php echo e($complaint['title'] ?? 'Untitled complaint'); ?>
                                    </span>

                                    <span class="complaints-location">
                                        <?php echo e($complaint['location'] ?? ''); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php
                                    echo e(
                                        $complaint['category_name'] ?? 'Uncategorized'
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo e(
                                        $complaint['department_name'] ?? 'Not assigned'
                                    );
                                    ?>
                                </td>

                                <td>
                                    <span class="complaints-priority complaints-priority-<?php echo e($priorityClass); ?>">
                                        <?php echo e($priorityLabel); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php echo e($displayDate); ?>
                                </td>

                                <td>
                                    <span class="complaints-status complaints-status-<?php echo e($statusClass); ?>">
                                        <?php echo e($statusLabel); ?>
                                    </span>
                                </td>

                                <td>
                                    <a
                                        class="complaints-detail-link"
                                        href="<?php echo e(APP_URL); ?>/citizen/complaint-details.php?id=<?php echo (int) $complaint['id']; ?>"
                                    >
                                        View Details
                                    </a>
                                </td>
                            </tr>

                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="complaints-empty-state">
                <div class="complaints-empty-icon" aria-hidden="true">▤</div>

                <h3>No Complaints Found</h3>

                <p>
                    You haven't submitted any complaints yet.
                    Report a municipal issue to begin tracking its progress
                    through NagarSewa.
                </p>

                <a
                    href="<?php echo e(APP_URL); ?>/citizen/submit-complaint.php"
                    class="complaints-empty-button"
                >
                    Submit a Complaint
                </a>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php
$complaintsQuery->close();

require_once __DIR__ . '/../includes/footer.php';
?>