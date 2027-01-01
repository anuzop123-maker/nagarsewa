<?php
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$pageTitle = 'Reports & Analytics';
$activePage = 'reports';

date_default_timezone_set('Asia/Kathmandu');

$error = '';

/*
|--------------------------------------------------------------------------
| Ward directory
|--------------------------------------------------------------------------
| These IDs match the 14 seeded ward records.
*/

$wardNames = [
    1  => 'Godamchaur',
    2  => 'Bishankhunarayan',
    3  => 'Godawari',
    4  => 'Badikhel',
    5  => 'Lele',
    6  => 'Tikabhairav',
    7  => 'Devichaur',
    8  => 'Dukuchhap',
    9  => 'Champi',
    10 => 'Pyanggaun',
    11 => 'Kushlechaur',
    12 => 'Thecho',
    13 => 'Jharuwarasi',
    14 => 'Thaiba',
];

/*
|--------------------------------------------------------------------------
| Date range
|--------------------------------------------------------------------------
*/

$defaultFrom = date('Y-m-d', strtotime('-11 months', strtotime(date('Y-m-01'))));
$defaultTo = date('Y-m-d');

$fromDate = trim((string) ($_GET['from'] ?? $defaultFrom));
$toDate = trim((string) ($_GET['to'] ?? $defaultTo));

$fromObject = DateTime::createFromFormat('!Y-m-d', $fromDate);
$toObject = DateTime::createFromFormat('!Y-m-d', $toDate);

$validFrom = $fromObject && $fromObject->format('Y-m-d') === $fromDate;
$validTo = $toObject && $toObject->format('Y-m-d') === $toDate;

if (!$validFrom || !$validTo) {
    $error = 'Please select valid report dates.';
    $fromDate = $defaultFrom;
    $toDate = $defaultTo;
}

if ($fromDate > $toDate) {
    $error = 'The start date cannot be later than the end date.';
    $fromDate = $defaultFrom;
    $toDate = $defaultTo;
}

$endExclusive = date(
    'Y-m-d',
    strtotime($toDate . ' +1 day')
);

/*
|--------------------------------------------------------------------------
| Overall complaint statistics
|--------------------------------------------------------------------------
*/

$statsStmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_complaints,

        COALESCE(SUM(status IN ('submitted', 'assigned')), 0)
            AS pending_complaints,

        COALESCE(SUM(status = 'in_progress'), 0)
            AS in_progress_complaints,

        COALESCE(SUM(status = 'resolved'), 0)
            AS resolved_complaints,

        COALESCE(SUM(status = 'closed'), 0)
            AS closed_complaints

    FROM complaints

    WHERE created_at >= ?
      AND created_at < ?
");

$statsStmt->bind_param(
    'ss',
    $fromDate,
    $endExclusive
);

$statsStmt->execute();

$stats = $statsStmt->get_result()->fetch_assoc();

$statsStmt->close();

$totalComplaints = (int) $stats['total_complaints'];
$pendingComplaints = (int) $stats['pending_complaints'];
$inProgressComplaints = (int) $stats['in_progress_complaints'];
$resolvedComplaints = (int) $stats['resolved_complaints'];
$closedComplaints = (int) $stats['closed_complaints'];

$completedComplaints = $resolvedComplaints + $closedComplaints;

$completionRate = $totalComplaints > 0
    ? round(($completedComplaints / $totalComplaints) * 100, 1)
    : 0;

$openComplaints = $pendingComplaints + $inProgressComplaints;

/*
|--------------------------------------------------------------------------
| Ward-wise statistics
|--------------------------------------------------------------------------
*/

$wardStmt = $conn->prepare("
    SELECT
        ward_id,
        COUNT(*) AS total_complaints,

        COALESCE(SUM(status IN ('submitted', 'assigned')), 0)
            AS pending_complaints,

        COALESCE(SUM(status = 'in_progress'), 0)
            AS in_progress_complaints,

        COALESCE(SUM(status = 'resolved'), 0)
            AS resolved_complaints,

        COALESCE(SUM(status = 'closed'), 0)
            AS closed_complaints

    FROM complaints

    WHERE created_at >= ?
      AND created_at < ?

    GROUP BY ward_id
");

$wardStmt->bind_param(
    'ss',
    $fromDate,
    $endExclusive
);

$wardStmt->execute();

$wardResult = $wardStmt->get_result();

$wardStatistics = [];

while ($row = $wardResult->fetch_assoc()) {
    $wardStatistics[(int) $row['ward_id']] = $row;
}

$wardStmt->close();

/*
|--------------------------------------------------------------------------
| Department-wise statistics
|--------------------------------------------------------------------------
| Only the latest assignment for each complaint is counted.
*/

$departmentStmt = $conn->prepare("
    SELECT
        d.id AS department_id,
        d.department_name,

        COUNT(c.id) AS total_complaints,

        COALESCE(SUM(c.status IN ('submitted', 'assigned')), 0)
            AS pending_complaints,

        COALESCE(SUM(c.status = 'in_progress'), 0)
            AS in_progress_complaints,

        COALESCE(SUM(c.status = 'resolved'), 0)
            AS resolved_complaints,

        COALESCE(SUM(c.status = 'closed'), 0)
            AS closed_complaints

    FROM departments d

    LEFT JOIN (
        SELECT
            ca1.*
        FROM complaint_assignments ca1

        INNER JOIN (
            SELECT
                complaint_id,
                MAX(id) AS latest_id
            FROM complaint_assignments
            GROUP BY complaint_id
        ) latest
            ON latest.latest_id = ca1.id
    ) ca
        ON ca.department_id = d.id

    LEFT JOIN complaints c
        ON c.id = ca.complaint_id
       AND c.created_at >= ?
       AND c.created_at < ?

    GROUP BY
        d.id,
        d.department_name

    ORDER BY total_complaints DESC, d.department_name ASC
");

$departmentStmt->bind_param(
    'ss',
    $fromDate,
    $endExclusive
);

$departmentStmt->execute();

$departmentResult = $departmentStmt->get_result();

$departmentStatistics = [];

while ($row = $departmentResult->fetch_assoc()) {
    $departmentStatistics[] = $row;
}

$departmentStmt->close();

/*
|--------------------------------------------------------------------------
| Monthly complaint trend
|--------------------------------------------------------------------------
*/

$monthlyStmt = $conn->prepare("
    SELECT
        DATE_FORMAT(created_at, '%Y-%m') AS month_key,
        COUNT(*) AS total_complaints,

        COALESCE(SUM(status = 'resolved'), 0)
            AS resolved_complaints,

        COALESCE(SUM(status = 'closed'), 0)
            AS closed_complaints

    FROM complaints

    WHERE created_at >= ?
      AND created_at < ?

    GROUP BY DATE_FORMAT(created_at, '%Y-%m')

    ORDER BY month_key ASC
");

$monthlyStmt->bind_param(
    'ss',
    $fromDate,
    $endExclusive
);

$monthlyStmt->execute();

$monthlyResult = $monthlyStmt->get_result();

$monthlyStatistics = [];

while ($row = $monthlyResult->fetch_assoc()) {
    $monthlyStatistics[$row['month_key']] = $row;
}

$monthlyStmt->close();

$maximumMonthlyComplaints = 0;

foreach ($monthlyStatistics as $month) {
    $maximumMonthlyComplaints = max(
        $maximumMonthlyComplaints,
        (int) $month['total_complaints']
    );
}

/*
|--------------------------------------------------------------------------
| Ward chart maximum
|--------------------------------------------------------------------------
*/

$maximumWardComplaints = 0;

foreach ($wardNames as $wardId => $wardName) {
    $wardTotal = (int) (
        $wardStatistics[$wardId]['total_complaints'] ?? 0
    );

    $maximumWardComplaints = max(
        $maximumWardComplaints,
        $wardTotal
    );
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .analytics-page {
        width: 100%;
        max-width: 1400px;
        margin: 0 auto;
        color: #243449;
    }

    .analytics-hero {
        padding: 28px 30px;
        margin-bottom: 23px;
        border-radius: 11px;
        background: linear-gradient(120deg, #123b63, #17628a);
        color: #ffffff;
    }

    .analytics-eyebrow {
        display: block;
        margin-bottom: 9px;
        color: #c5e3f6;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 1.5px;
    }

    .analytics-hero h1 {
        margin: 0 0 9px;
        color: #ffffff;
        font-size: 26px;
    }

    .analytics-hero p {
        max-width: 700px;
        margin: 0;
        color: #e0edf6;
        font-size: 13px;
        line-height: 1.7;
    }

    .analytics-filter {
        display: flex;
        flex-wrap: wrap;
        align-items: end;
        gap: 15px;
        padding: 20px;
        margin-bottom: 23px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }

    .analytics-filter-group {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .analytics-filter-group label {
        color: #475569;
        font-size: 12px;
        font-weight: 700;
    }

    .analytics-filter-group input {
        min-width: 175px;
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        color: #243449;
        background: #ffffff;
        font: inherit;
        font-size: 13px;
    }

    .analytics-filter button {
        padding: 11px 19px;
        border: 0;
        border-radius: 6px;
        background: #174a78;
        color: #ffffff;
        font-size: 12px;
        font-weight: 800;
        cursor: pointer;
    }

    .analytics-filter button:hover {
        background: #123b63;
    }

    .analytics-reset {
        padding: 11px 15px;
        border: 1px solid #d5e0eb;
        border-radius: 6px;
        color: #475569;
        background: #ffffff;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
    }

    .analytics-error {
        padding: 13px 16px;
        margin-bottom: 18px;
        border: 1px solid #fecaca;
        border-radius: 7px;
        background: #fef2f2;
        color: #b91c1c;
        font-size: 13px;
    }

    .analytics-section {
        margin-bottom: 25px;
    }

    .analytics-section-heading {
        display: flex;
        align-items: end;
        justify-content: space-between;
        gap: 15px;
        margin-bottom: 15px;
    }

    .analytics-section-heading h2 {
        margin: 0 0 5px;
        color: #172b43;
        font-size: 19px;
    }

    .analytics-section-heading p {
        margin: 0;
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
    }

    .analytics-period {
        color: #64748b;
        font-size: 11px;
        white-space: nowrap;
    }

    .analytics-stat-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 15px;
    }

    .analytics-stat-card {
        min-height: 118px;
        padding: 20px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        box-shadow: 0 3px 12px rgba(15, 35, 60, 0.035);
    }

    .analytics-stat-label {
        margin: 0 0 12px;
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
    }

    .analytics-stat-number {
        margin: 0;
        color: #172b43;
        font-size: 29px;
        font-weight: 800;
        line-height: 1.1;
    }

    .analytics-stat-description {
        margin: 9px 0 0;
        color: #94a3b8;
        font-size: 11px;
    }

    .analytics-stat-card.total {
        border-top: 3px solid #2563eb;
    }

    .analytics-stat-card.pending {
        border-top: 3px solid #d97706;
    }

    .analytics-stat-card.progress {
        border-top: 3px solid #0891b2;
    }

    .analytics-stat-card.resolved {
        border-top: 3px solid #059669;
    }

    .analytics-stat-card.closed {
        border-top: 3px solid #64748b;
    }

    .analytics-stat-card.rate {
        border-top: 3px solid #7c3aed;
    }

    .analytics-panel {
        padding: 23px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 3px 12px rgba(15, 35, 60, 0.035);
    }

    .analytics-progress-track {
        height: 11px;
        overflow: hidden;
        border-radius: 20px;
        background: #e9eef4;
    }

    .analytics-progress-fill {
        height: 100%;
        border-radius: inherit;
        background: #17628a;
    }

    .analytics-completion-summary {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        margin-top: 12px;
        color: #64748b;
        font-size: 12px;
    }

    .analytics-completion-summary strong {
        color: #172b43;
    }

    .analytics-two-column {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .analytics-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .analytics-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
        text-align: left;
    }

    .analytics-table th {
        padding: 12px 11px;
        background: #f5f8fb;
        color: #475569;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.45px;
        white-space: nowrap;
    }

    .analytics-table td {
        padding: 13px 11px;
        border-bottom: 1px solid #edf1f5;
        color: #475569;
        white-space: nowrap;
    }

    .analytics-table tbody tr:hover {
        background: #f8fafc;
    }

    .analytics-table td:first-child {
        color: #172b43;
        font-weight: 700;
    }

    .analytics-number {
        font-weight: 800;
        color: #172b43;
        font-variant-numeric: tabular-nums;
    }

    .analytics-ward-name {
        display: flex;
        align-items: center;
        gap: 9px;
    }

    .analytics-ward-number {
        width: 26px;
        height: 26px;
        flex: 0 0 26px;
        display: grid;
        place-items: center;
        border-radius: 6px;
        background: #edf4fa;
        color: #174a78;
        font-size: 11px;
        font-weight: 800;
    }

    .analytics-mini-track {
        width: 100px;
        height: 7px;
        overflow: hidden;
        border-radius: 20px;
        background: #e9eef4;
    }

    .analytics-mini-fill {
        height: 100%;
        border-radius: inherit;
        background: #17628a;
    }

    .analytics-bar-list {
        display: flex;
        flex-direction: column;
        gap: 17px;
    }

    .analytics-bar-item {
        display: grid;
        grid-template-columns: minmax(95px, 150px) 1fr 38px;
        align-items: center;
        gap: 12px;
    }

    .analytics-bar-label {
        color: #475569;
        font-size: 12px;
        font-weight: 700;
    }

    .analytics-bar-track {
        height: 12px;
        overflow: hidden;
        border-radius: 20px;
        background: #edf1f5;
    }

    .analytics-bar-fill {
        height: 100%;
        min-width: 0;
        border-radius: inherit;
        background: #17628a;
    }

    .analytics-bar-value {
        color: #172b43;
        font-size: 12px;
        font-weight: 800;
        text-align: right;
    }

    .analytics-empty {
        padding: 30px 15px;
        color: #94a3b8;
        font-size: 13px;
        text-align: center;
    }

    .analytics-status {
        display: inline-block;
        padding: 5px 8px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 800;
    }

    .analytics-status.pending {
        background: #fff7ed;
        color: #c2410c;
    }

    .analytics-status.progress {
        background: #ecfeff;
        color: #0e7490;
    }

    .analytics-status.complete {
        background: #ecfdf5;
        color: #047857;
    }

    .analytics-month-label {
        color: #475569;
        font-size: 11px;
        font-weight: 700;
    }

    .analytics-month-value {
        color: #172b43;
        font-size: 12px;
        font-weight: 800;
    }

    .analytics-footer-note {
        padding: 14px 17px;
        margin-top: 20px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
        color: #64748b;
        font-size: 11px;
        line-height: 1.7;
    }

    @media (max-width: 900px) {
        .analytics-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .analytics-two-column {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 550px) {
        .analytics-hero {
            padding: 23px 19px;
        }

        .analytics-hero h1 {
            font-size: 22px;
        }

        .analytics-stat-grid {
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .analytics-stat-card {
            min-height: 105px;
            padding: 14px;
        }

        .analytics-stat-number {
            font-size: 24px;
        }

        .analytics-panel {
            padding: 17px 12px;
        }

        .analytics-filter {
            align-items: stretch;
        }

        .analytics-filter-group,
        .analytics-filter-group input,
        .analytics-filter button,
        .analytics-reset {
            width: 100%;
        }

        .analytics-bar-item {
            grid-template-columns: 90px 1fr 30px;
            gap: 8px;
        }

        .analytics-section-heading {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    @media print {
        .analytics-filter,
        .sidebar,
        .topbar,
        .analytics-reset {
            display: none !important;
        }

        .analytics-page {
            max-width: none;
        }

        .analytics-panel,
        .analytics-stat-card {
            box-shadow: none;
            break-inside: avoid;
        }

        body {
            background: #ffffff !important;
        }
    }
</style>

<div class="analytics-page">

    <section class="analytics-hero">
        <span class="analytics-eyebrow">
            NAGARSEWA · MUNICIPAL ADMINISTRATION
        </span>

        <h1>Reports & Analytics</h1>

        <p>
            Monitor municipal complaint performance, compare ward-level
            activity, review department workloads, and understand complaint
            resolution trends across Godawari Municipality.
        </p>
    </section>

    <?php if ($error !== ''): ?>
        <div class="analytics-error" role="alert">
            <?php echo e($error); ?>
        </div>
    <?php endif; ?>

    <form method="GET" class="analytics-filter">

        <div class="analytics-filter-group">
            <label for="from">Start Date</label>
            <input
                type="date"
                id="from"
                name="from"
                value="<?php echo e($fromDate); ?>"
                required
            >
        </div>

        <div class="analytics-filter-group">
            <label for="to">End Date</label>
            <input
                type="date"
                id="to"
                name="to"
                value="<?php echo e($toDate); ?>"
                required
            >
        </div>

        <button type="submit">
            Apply Date Filter
        </button>

        <a href="reports.php" class="analytics-reset">
            Reset
        </a>

        <button
            type="button"
            onclick="window.print()"
        >
            Print Report
        </button>

    </form>

    <section class="analytics-section">

        <div class="analytics-section-heading">
            <div>
                <h2>Municipal Overview</h2>
                <p>Summary of complaints submitted during the selected period.</p>
            </div>

            <span class="analytics-period">
                <?php echo e(date('d M Y', strtotime($fromDate))); ?>
                –
                <?php echo e(date('d M Y', strtotime($toDate))); ?>
            </span>
        </div>

        <div class="analytics-stat-grid">

            <article class="analytics-stat-card total">
                <p class="analytics-stat-label">Total Complaints</p>
                <h3 class="analytics-stat-number">
                    <?php echo number_format($totalComplaints); ?>
                </h3>
                <p class="analytics-stat-description">
                    All complaints received
                </p>
            </article>

            <article class="analytics-stat-card pending">
                <p class="analytics-stat-label">Pending Complaints</p>
                <h3 class="analytics-stat-number">
                    <?php echo number_format($pendingComplaints); ?>
                </h3>
                <p class="analytics-stat-description">
                    Submitted or awaiting assignment
                </p>
            </article>

            <article class="analytics-stat-card progress">
                <p class="analytics-stat-label">In Progress</p>
                <h3 class="analytics-stat-number">
                    <?php echo number_format($inProgressComplaints); ?>
                </h3>
                <p class="analytics-stat-description">
                    Currently being addressed
                </p>
            </article>

            <article class="analytics-stat-card resolved">
                <p class="analytics-stat-label">Resolved</p>
                <h3 class="analytics-stat-number">
                    <?php echo number_format($resolvedComplaints); ?>
                </h3>
                <p class="analytics-stat-description">
                    Awaiting ward verification or closure
                </p>
            </article>

            <article class="analytics-stat-card closed">
                <p class="analytics-stat-label">Closed</p>
                <h3 class="analytics-stat-number">
                    <?php echo number_format($closedComplaints); ?>
                </h3>
                <p class="analytics-stat-description">
                    Verified and closed complaints
                </p>
            </article>

            <article class="analytics-stat-card rate">
                <p class="analytics-stat-label">Completion Rate</p>
                <h3 class="analytics-stat-number">
                    <?php echo number_format($completionRate, 1); ?>%
                </h3>
                <p class="analytics-stat-description">
                    Resolved and closed combined
                </p>
            </article>

        </div>

    </section>

    <section class="analytics-section">

        <div class="analytics-section-heading">
            <div>
                <h2>Complaint Completion</h2>
                <p>Overall progress for complaints received in this period.</p>
            </div>
        </div>

        <div class="analytics-panel">

            <div class="analytics-progress-track">
                <div
                    class="analytics-progress-fill"
                    style="width: <?php echo $completionRate; ?>%;"
                ></div>
            </div>

            <div class="analytics-completion-summary">
                <span>
                    Completed:
                    <strong><?php echo number_format($completedComplaints); ?></strong>
                </span>

                <span>
                    Remaining:
                    <strong><?php echo number_format($openComplaints); ?></strong>
                </span>

                <strong>
                    <?php echo number_format($completionRate, 1); ?>%
                </strong>
            </div>

        </div>

    </section>

    <section class="analytics-section">

        <div class="analytics-section-heading">
            <div>
                <h2>Ward-wise Complaint Report</h2>
                <p>
                    Complaint distribution and resolution status across all
                    14 wards of Godawari Municipality.
                </p>
            </div>
        </div>

        <div class="analytics-panel">

            <div class="analytics-table-wrap">

                <table class="analytics-table">

                    <thead>
                        <tr>
                            <th>Ward</th>
                            <th>Total</th>
                            <th>Pending</th>
                            <th>In Progress</th>
                            <th>Resolved</th>
                            <th>Closed</th>
                            <th>Activity</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($wardNames as $wardId => $wardName): ?>

                            <?php
                            $ward = $wardStatistics[$wardId] ?? [];

                            $wardTotal = (int) ($ward['total_complaints'] ?? 0);
                            $wardPending = (int) ($ward['pending_complaints'] ?? 0);
                            $wardProgress = (int) ($ward['in_progress_complaints'] ?? 0);
                            $wardResolved = (int) ($ward['resolved_complaints'] ?? 0);
                            $wardClosed = (int) ($ward['closed_complaints'] ?? 0);

                            $wardBarWidth = $maximumWardComplaints > 0
                                ? ($wardTotal / $maximumWardComplaints) * 100
                                : 0;
                            ?>

                            <tr>

                                <td>
                                    <div class="analytics-ward-name">
                                        <span class="analytics-ward-number">
                                            <?php echo $wardId; ?>
                                        </span>

                                        <?php echo e($wardName); ?>
                                    </div>
                                </td>

                                <td class="analytics-number">
                                    <?php echo number_format($wardTotal); ?>
                                </td>

                                <td><?php echo number_format($wardPending); ?></td>

                                <td><?php echo number_format($wardProgress); ?></td>

                                <td><?php echo number_format($wardResolved); ?></td>

                                <td><?php echo number_format($wardClosed); ?></td>

                                <td>
                                    <div class="analytics-mini-track">
                                        <div
                                            class="analytics-mini-fill"
                                            style="width: <?php echo $wardBarWidth; ?>%;"
                                        ></div>
                                    </div>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <div class="analytics-footer-note">
                All 14 wards are displayed, including wards with no complaints
                during the selected reporting period.
            </div>

        </div>

    </section>

    <section class="analytics-section">

        <div class="analytics-section-heading">
            <div>
                <h2>Department Performance</h2>
                <p>
                    Complaints grouped by their latest department assignment.
                </p>
            </div>
        </div>

        <div class="analytics-panel">

            <?php if (count($departmentStatistics) > 0): ?>

                <div class="analytics-table-wrap">

                    <table class="analytics-table">

                        <thead>
                            <tr>
                                <th>Department</th>
                                <th>Total Assigned</th>
                                <th>Pending</th>
                                <th>In Progress</th>
                                <th>Resolved</th>
                                <th>Closed</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($departmentStatistics as $department): ?>

                                <tr>

                                    <td>
                                        <?php echo e($department['department_name']); ?>
                                    </td>

                                    <td class="analytics-number">
                                        <?php echo number_format((int) $department['total_complaints']); ?>
                                    </td>

                                    <td>
                                        <?php echo number_format((int) $department['pending_complaints']); ?>
                                    </td>

                                    <td>
                                        <?php echo number_format((int) $department['in_progress_complaints']); ?>
                                    </td>

                                    <td>
                                        <?php echo number_format((int) $department['resolved_complaints']); ?>
                                    </td>

                                    <td>
                                        <?php echo number_format((int) $department['closed_complaints']); ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="analytics-empty">
                    No department records are available.
                </div>

            <?php endif; ?>

            <div class="analytics-footer-note">
                Each complaint is counted under its latest department assignment
                to avoid counting the same complaint multiple times after
                reassignment.
            </div>

        </div>

    </section>

    <section class="analytics-section">

        <div class="analytics-section-heading">
            <div>
                <h2>Monthly Complaint Trend</h2>
                <p>
                    Monthly complaint submissions during the selected period.
                </p>
            </div>
        </div>

        <div class="analytics-panel">

            <?php if (count($monthlyStatistics) > 0): ?>

                <div class="analytics-bar-list">

                    <?php foreach ($monthlyStatistics as $monthKey => $month): ?>

                        <?php
                        $monthTotal = (int) $month['total_complaints'];

                        $monthBarWidth = $maximumMonthlyComplaints > 0
                            ? ($monthTotal / $maximumMonthlyComplaints) * 100
                            : 0;

                        $monthLabel = date(
                            'M Y',
                            strtotime($monthKey . '-01')
                        );
                        ?>

                        <div class="analytics-bar-item">

                            <span class="analytics-month-label">
                                <?php echo e($monthLabel); ?>
                            </span>

                            <div class="analytics-bar-track">
                                <div
                                    class="analytics-bar-fill"
                                    style="width: <?php echo $monthBarWidth; ?>%;"
                                ></div>
                            </div>

                            <span class="analytics-month-value">
                                <?php echo number_format($monthTotal); ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="analytics-empty">
                    No complaints were submitted during this period.
                </div>

            <?php endif; ?>

        </div>

    </section>

    <div class="analytics-footer-note">
        <strong>Report information:</strong>
        Statistics are based on complaint submission dates. The completion
        rate counts both resolved and closed complaints. Department statistics
        use the latest assignment recorded for each complaint.
    </div>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>