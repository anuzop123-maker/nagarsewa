<?php
require_once __DIR__ . '/../includes/auth.php';

requireRole('citizen');

$userId = (int) ($_SESSION['user_id'] ?? 0);

$pageTitle = 'Citizen Dashboard';
$activePage = 'dashboard';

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
| Recent complaints
|--------------------------------------------------------------------------
*/

$complaintsQuery = $conn->prepare("
    SELECT
        c.id,
        c.complaint_number,
        c.title,
        c.status,
        c.created_at,
        cc.category_name
    FROM complaints c
    LEFT JOIN complaint_categories cc
        ON c.category_id = cc.id
    WHERE c.citizen_id = ?
    ORDER BY c.created_at DESC, c.id DESC
    LIMIT 5
");

$complaintsQuery->bind_param('i', $userId);
$complaintsQuery->execute();

$recentComplaints = $complaintsQuery->get_result();

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .citizen-dashboard {
        width: 100%;
        max-width: 1450px;
        margin: 0 auto;
    }

    .citizen-welcome {
        padding: 32px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 25px;
        background: linear-gradient(120deg, #123b63, #17628a);
        border-radius: 12px;
        color: #ffffff;
        margin-bottom: 28px;
    }

    .citizen-welcome-content {
        max-width: 680px;
    }

    .citizen-eyebrow {
        display: block;
        margin-bottom: 11px;
        color: #c5e3f6;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 1.5px;
    }

    .citizen-welcome h1 {
        margin: 0 0 10px;
        color: #ffffff;
        font-size: 28px;
        line-height: 1.35;
    }

    .citizen-welcome p {
        margin: 0;
        color: #e0edf6;
        font-size: 14px;
        line-height: 1.7;
    }

    .citizen-primary-action {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        padding: 13px 19px;
        border-radius: 7px;
        background: #ffffff;
        color: #174a78;
        text-decoration: none;
        font-size: 13px;
        font-weight: 800;
        transition: background 0.2s, transform 0.2s;
    }

    .citizen-primary-action:hover {
        background: #eaf3fa;
        transform: translateY(-1px);
    }

    .citizen-primary-action:focus-visible,
    .citizen-view-all:focus-visible,
    .citizen-detail-link:focus-visible,
    .citizen-empty-action:focus-visible {
        outline: 3px solid #60a5fa;
        outline-offset: 3px;
    }

    .citizen-section-heading {
        margin: 30px 0 17px;
    }

    .citizen-section-heading h2 {
        margin: 0 0 5px;
        color: #172b43;
        font-size: 20px;
    }

    .citizen-section-heading p {
        margin: 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.6;
    }

    .citizen-stat-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 17px;
    }

    .citizen-stat-card {
        min-width: 0;
        padding: 21px;
        display: flex;
        align-items: center;
        gap: 15px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 3px 12px rgba(15, 35, 60, 0.035);
    }

    .citizen-stat-icon {
        width: 46px;
        height: 46px;
        flex: 0 0 46px;
        display: grid;
        place-items: center;
        border-radius: 10px;
        background: #edf4fa;
        color: #174a78;
        font-size: 20px;
    }

    .citizen-stat-label {
        margin: 0 0 7px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.4;
    }

    .citizen-stat-value {
        margin: 0;
        color: #172b43;
        font-size: 26px;
        font-weight: 800;
        line-height: 1;
    }

    .citizen-complaints-card {
        margin-top: 29px;
        padding: 25px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 3px 12px rgba(15, 35, 60, 0.035);
    }

    .citizen-complaints-heading {
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
    }

    .citizen-complaints-heading h2 {
        margin: 0 0 6px;
        color: #172b43;
        font-size: 19px;
    }

    .citizen-complaints-heading p {
        margin: 0;
        color: #64748b;
        font-size: 13px;
    }

    .citizen-view-all {
        color: #17628a;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .citizen-view-all:hover {
        text-decoration: underline;
    }

    .citizen-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .citizen-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .citizen-table th {
        padding: 13px 14px;
        background: #f5f8fb;
        border-bottom: 1px solid #e2e8f0;
        color: #475569;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .citizen-table td {
        padding: 15px 14px;
        border-bottom: 1px solid #edf0f4;
        color: #475569;
        font-size: 13px;
        vertical-align: middle;
    }

    .citizen-table tbody tr:last-child td {
        border-bottom: none;
    }

    .citizen-table tbody tr:hover {
        background: #fafcff;
    }

    .citizen-complaint-number {
        color: #174a78;
        font-weight: 800;
        white-space: nowrap;
    }

    .citizen-complaint-title {
        color: #1e293b;
        font-weight: 600;
    }

    .citizen-status {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
        background: #f1f5f9;
        color: #475569;
    }

    .citizen-status-submitted {
        background: #eff6ff;
        color: #1d4ed8;
    }

    .citizen-status-under_review {
        background: #fff7ed;
        color: #c2410c;
    }

    .citizen-status-assigned {
        background: #f5f3ff;
        color: #6d28d9;
    }

    .citizen-status-in_progress {
        background: #fffbeb;
        color: #a16207;
    }

    .citizen-status-resolved {
        background: #ecfdf5;
        color: #047857;
    }

    .citizen-status-closed {
        background: #f1f5f9;
        color: #475569;
    }

    .citizen-detail-link {
        color: #17628a;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .citizen-detail-link:hover {
        text-decoration: underline;
    }

    .citizen-empty-state {
        padding: 45px 20px;
        text-align: center;
    }

    .citizen-empty-icon {
        width: 60px;
        height: 60px;
        margin: 0 auto 16px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: #edf4fa;
        color: #174a78;
        font-size: 26px;
    }

    .citizen-empty-state h3 {
        margin: 0 0 9px;
        color: #172b43;
        font-size: 18px;
    }

    .citizen-empty-state p {
        max-width: 400px;
        margin: 0 auto 21px;
        color: #64748b;
        font-size: 13px;
        line-height: 1.7;
    }

    .citizen-empty-action {
        display: inline-flex;
        padding: 12px 18px;
        border-radius: 7px;
        background: #174a78;
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }

    .citizen-empty-action:hover {
        background: #10395e;
    }

    @media (max-width: 1000px) {
        .citizen-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 650px) {
        .citizen-welcome {
            padding: 24px 21px;
            flex-direction: column;
            align-items: flex-start;
        }

        .citizen-welcome h1 {
            font-size: 23px;
        }

        .citizen-primary-action {
            width: 100%;
        }

        .citizen-complaints-card {
            padding: 18px 14px;
        }

        .citizen-complaints-heading {
            align-items: flex-start;
        }

        .citizen-stat-card {
            padding: 16px 12px;
            gap: 10px;
        }

        .citizen-stat-icon {
            width: 38px;
            height: 38px;
            flex-basis: 38px;
            font-size: 17px;
        }

        .citizen-stat-value {
            font-size: 23px;
        }
    }

    @media (max-width: 400px) {
        .citizen-stat-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="citizen-dashboard">

    <section class="citizen-welcome">
        <div class="citizen-welcome-content">
            <span class="citizen-eyebrow">CITIZEN SERVICE PORTAL</span>

            <h1>
                Welcome, <?php echo e($_SESSION['full_name'] ?? 'Citizen'); ?>!
            </h1>

            <p>
                Manage your municipal complaints, follow their progress,
                and help improve your community through NagarSewa.
            </p>
        </div>

        <a
            href="<?php echo e(APP_URL); ?>/citizen/submit-complaint.php"
            class="citizen-primary-action"
        >
            <span aria-hidden="true">+</span>
            Submit a Complaint
        </a>
    </section>

    <div class="citizen-section-heading">
        <h2>Complaint Overview</h2>
        <p>A summary of your complaints and their current progress.</p>
    </div>

    <section class="citizen-stat-grid">

        <div class="citizen-stat-card">
            <div class="citizen-stat-icon" aria-hidden="true">▤</div>
            <div>
                <p class="citizen-stat-label">Total Complaints</p>
                <h3 class="citizen-stat-value">
                    <?php echo number_format((int) ($stats['total'] ?? 0)); ?>
                </h3>
            </div>
        </div>

        <div class="citizen-stat-card">
            <div class="citizen-stat-icon" aria-hidden="true">◷</div>
            <div>
                <p class="citizen-stat-label">Pending / In Progress</p>
                <h3 class="citizen-stat-value">
                    <?php echo number_format((int) ($stats['pending'] ?? 0)); ?>
                </h3>
            </div>
        </div>

        <div class="citizen-stat-card">
            <div class="citizen-stat-icon" aria-hidden="true">✓</div>
            <div>
                <p class="citizen-stat-label">Resolved Complaints</p>
                <h3 class="citizen-stat-value">
                    <?php echo number_format((int) ($stats['resolved'] ?? 0)); ?>
                </h3>
            </div>
        </div>

        <div class="citizen-stat-card">
            <div class="citizen-stat-icon" aria-hidden="true">▣</div>
            <div>
                <p class="citizen-stat-label">Closed Complaints</p>
                <h3 class="citizen-stat-value">
                    <?php echo number_format((int) ($stats['closed'] ?? 0)); ?>
                </h3>
            </div>
        </div>

    </section>

    <section class="citizen-complaints-card">

        <div class="citizen-complaints-heading">
            <div>
                <h2>Recent Complaints</h2>
                <p>Your five most recently submitted complaints.</p>
            </div>

            <a
                href="<?php echo e(APP_URL); ?>/citizen/my-complaints.php"
                class="citizen-view-all"
            >
                View All →
            </a>
        </div>

        <?php if ($recentComplaints->num_rows > 0): ?>

            <div class="citizen-table-wrapper">
                <table class="citizen-table">
                    <thead>
                        <tr>
                            <th>Complaint Number</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php while ($complaint = $recentComplaints->fetch_assoc()): ?>

                            <?php
                            $status = (string) ($complaint['status'] ?? '');
                            $statusClass = preg_replace('/[^a-z_]/', '', $status);

                            $createdTimestamp = !empty($complaint['created_at'])
                                ? strtotime($complaint['created_at'])
                                : false;

                            $displayDate = $createdTimestamp !== false
                                ? date('d M Y', $createdTimestamp)
                                : 'Unavailable';

                            $statusLabel = $status !== ''
                                ? ucwords(str_replace('_', ' ', $status))
                                : 'Unknown';
                            ?>

                            <tr>
                                <td>
                                    <span class="citizen-complaint-number">
                                        <?php echo e($complaint['complaint_number'] ?? 'Unavailable'); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="citizen-complaint-title">
                                        <?php echo e($complaint['title'] ?? 'Untitled complaint'); ?>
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
                                    <?php echo e($displayDate); ?>
                                </td>

                                <td>
                                    <span class="citizen-status citizen-status-<?php echo e($statusClass); ?>">
                                        <?php echo e($statusLabel); ?>
                                    </span>
                                </td>

                                <td>
                                    <a
                                        class="citizen-detail-link"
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

            <div class="citizen-empty-state">
                <div class="citizen-empty-icon" aria-hidden="true">▤</div>

                <h3>No Complaints Yet</h3>

                <p>
                    You haven't submitted any municipal complaints.
                    When you notice an issue in your ward, you can report
                    it through NagarSewa.
                </p>

                <a
                    href="<?php echo e(APP_URL); ?>/citizen/submit-complaint.php"
                    class="citizen-empty-action"
                >
                    Submit Your First Complaint
                </a>
            </div>

        <?php endif; ?>

    </section>

</div>

<?php
$complaintsQuery->close();

require_once __DIR__ . '/../includes/footer.php';
?>