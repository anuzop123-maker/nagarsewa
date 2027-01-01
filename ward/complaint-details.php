
<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('ward_officer');

$wardId = (int) ($_SESSION['ward_id'] ?? 0);
$complaintId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($wardId <= 0) {
    http_response_code(403);
    exit('Your account is not assigned to a valid ward.');
}

if (!$complaintId || $complaintId <= 0) {
    http_response_code(400);
    exit('Invalid complaint ID.');
}

/*
|--------------------------------------------------------------------------
| Helper: validate complaint upload paths
|--------------------------------------------------------------------------
*/
$isSafeComplaintImage = static function ($path): bool {
    $path = (string) $path;

    return $path !== ''
        && strpos($path, 'uploads/complaints/') === 0
        && strpos($path, '..') === false
        && !preg_match('/[\x00-\x1F\x7F]/', $path);
};

/*
|--------------------------------------------------------------------------
| Fetch complaint belonging to this ward
|--------------------------------------------------------------------------
*/
$sql = "
    SELECT
        c.*,
        u.full_name AS citizen_name,
        u.email AS citizen_email,
        u.phone AS citizen_phone,
        cc.category_name
    FROM complaints c
    INNER JOIN users u ON u.id = c.citizen_id
    LEFT JOIN complaint_categories cc ON cc.id = c.category_id
    WHERE c.id = ?
      AND c.ward_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $complaintId, $wardId);
$stmt->execute();

$complaint = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$complaint) {
    http_response_code(404);
    exit('Complaint not found or you do not have permission to view it.');
}

/*
|--------------------------------------------------------------------------
| Fetch latest department assignment
|--------------------------------------------------------------------------
*/
$assignmentSql = "
    SELECT
        ca.id,
        ca.department_id,
        ca.assigned_to,
        ca.assignment_note,
        ca.assigned_at,
        d.department_name,
        staff.full_name AS staff_name
    FROM complaint_assignments ca
    LEFT JOIN departments d ON d.id = ca.department_id
    LEFT JOIN users staff ON staff.id = ca.assigned_to
    WHERE ca.complaint_id = ?
    ORDER BY ca.assigned_at DESC, ca.id DESC
    LIMIT 1
";

$assignmentStmt = $conn->prepare($assignmentSql);
$assignmentStmt->bind_param('i', $complaintId);
$assignmentStmt->execute();

$assignment = $assignmentStmt->get_result()->fetch_assoc();
$assignmentStmt->close();

/*
|--------------------------------------------------------------------------
| Fetch additional complaint images
|--------------------------------------------------------------------------
*/
$images = [];

$imageSql = "
    SELECT id, image_path, created_at
    FROM complaint_images
    WHERE complaint_id = ?
    ORDER BY id ASC
";

$imageStmt = $conn->prepare($imageSql);
$imageStmt->bind_param('i', $complaintId);
$imageStmt->execute();

$imageResult = $imageStmt->get_result();

while ($image = $imageResult->fetch_assoc()) {
    if ($isSafeComplaintImage($image['image_path'])) {
        $images[] = $image;
    }
}

$imageStmt->close();

/*
|--------------------------------------------------------------------------
| Include the original single-image field if it is not already listed
|--------------------------------------------------------------------------
*/
$originalImagePath = (string) ($complaint['image_path'] ?? '');

if ($isSafeComplaintImage($originalImagePath)) {
    $alreadyListed = false;

    foreach ($images as $image) {
        if ($image['image_path'] === $originalImagePath) {
            $alreadyListed = true;
            break;
        }
    }

    if (!$alreadyListed) {
        array_unshift($images, [
            'id' => 0,
            'image_path' => $originalImagePath,
            'created_at' => $complaint['created_at']
        ]);
    }
}

/*
|--------------------------------------------------------------------------
| Prepare Google Maps location
|--------------------------------------------------------------------------
*/
$latitude = $complaint['latitude'] ?? null;
$longitude = $complaint['longitude'] ?? null;

$hasCoordinates = (
    $latitude !== null &&
    $longitude !== null &&
    is_numeric($latitude) &&
    is_numeric($longitude) &&
    (float) $latitude >= -90 &&
    (float) $latitude <= 90 &&
    (float) $longitude >= -180 &&
    (float) $longitude <= 180
);

$googleMapsUrl = '';

if ($hasCoordinates) {
    $googleMapsUrl = 'https://www.google.com/maps/search/?api=1&query='
        . rawurlencode((string) $latitude . ',' . (string) $longitude);
} elseif (!empty($complaint['location'])) {
    $googleMapsUrl = 'https://www.google.com/maps/search/?api=1&query='
        . rawurlencode((string) $complaint['location'] . ', Godawari, Lalitpur, Nepal');
}

/*
|--------------------------------------------------------------------------
| Fetch complaint history
|--------------------------------------------------------------------------
*/
$historySql = "
    SELECT
        cu.old_status,
        cu.new_status,
        cu.update_message,
        cu.image_path,
        cu.created_at,
        u.full_name AS updated_by_name,
        u.role AS updated_by_role
    FROM complaint_updates cu
    LEFT JOIN users u ON u.id = cu.updated_by
    WHERE cu.complaint_id = ?
    ORDER BY cu.created_at DESC, cu.id DESC
";

$historyStmt = $conn->prepare($historySql);
$historyStmt->bind_param('i', $complaintId);
$historyStmt->execute();

$history = $historyStmt->get_result();

$status = (string) $complaint['status'];

$pageTitle = 'Complaint Details';
$activePage = 'complaints';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .ward-complaint-gallery {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
        gap: 16px;
        margin-top: 15px;
    }

    .ward-complaint-gallery a {
        display: block;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #f8fafc;
    }

    .ward-complaint-gallery img {
        display: block;
        width: 100%;
        height: 180px;
        object-fit: cover;
        transition: transform .2s ease;
    }

    .ward-complaint-gallery a:hover img {
        transform: scale(1.035);
    }

    .ward-location-card {
        padding: 19px;
        margin-top: 20px;
        border: 1px solid #dbe7f1;
        border-radius: 10px;
        background: #f7fbff;
    }

    .ward-location-card h4 {
        margin: 0 0 9px;
        color: #174a78;
    }

    .ward-location-card p {
        margin: 0 0 14px;
        color: #64748b;
        font-size: 13px;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .ward-map-link {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 10px 15px;
        border-radius: 7px;
        background: #17628a;
        color: #fff;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }

    .ward-map-link:hover {
        background: #123b63;
        color: #fff;
    }

    .ward-coordinate-text {
        display: block;
        margin-top: 10px;
        color: #64748b;
        font-size: 11px;
    }

    .ward-no-location {
        color: #64748b;
        font-size: 13px;
    }

    @media (max-width: 600px) {
        .ward-complaint-gallery {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .ward-complaint-gallery img {
            height: 135px;
        }
    }
</style>

<div class="page-heading">
    <div>
        <h2>Complaint Details</h2>
        <p>
            Complaint reference:
            <strong><?= e($complaint['complaint_number']) ?></strong>
        </p>
    </div>

    <a href="<?= e(APP_URL) ?>/ward/complaints.php" class="btn btn-secondary">
        &larr; Back to Complaints
    </a>
</div>

<!-- Complaint overview -->
<div class="content-card">
    <div class="section-heading">
        <div>
            <h3><?= e($complaint['title']) ?></h3>
            <p>
                Submitted on
                <?= e(date('d M Y, h:i A', strtotime($complaint['created_at']))) ?>
            </p>
        </div>

        <span class="badge badge-<?= e(preg_replace('/[^a-z_]/', '', $status)) ?>">
            <?= e(ucwords(str_replace('_', ' ', $status))) ?>
        </span>
    </div>

    <div class="detail-grid">
        <div class="detail-item">
            <span class="detail-label">Complaint Number</span>
            <strong><?= e($complaint['complaint_number']) ?></strong>
        </div>

        <div class="detail-item">
            <span class="detail-label">Ward</span>
            <strong>Ward <?= $wardId ?></strong>
        </div>

        <div class="detail-item">
            <span class="detail-label">Category</span>
            <strong>
                <?= e($complaint['category_name'] ?? 'Not specified') ?>
            </strong>
        </div>

        <div class="detail-item">
            <span class="detail-label">Priority</span>
            <strong>
                <?= e(ucfirst($complaint['priority'] ?? 'Normal')) ?>
            </strong>
        </div>

        <div class="detail-item">
            <span class="detail-label">Location</span>
            <strong><?= e($complaint['location'] ?? 'Not provided') ?></strong>
        </div>

        <div class="detail-item">
            <span class="detail-label">Citizen</span>
            <strong><?= e($complaint['citizen_name']) ?></strong>
        </div>
    </div>

    <div class="detail-section">
        <h4>Complaint Description</h4>
        <p class="description-text">
            <?= nl2br(e($complaint['description'])) ?>
        </p>
    </div>

    <!-- Google Maps location -->
    <div class="ward-location-card">
        <h4>Complaint Location on Map</h4>

        <?php if ($googleMapsUrl !== ''): ?>

            <p>
                <?php if ($hasCoordinates): ?>
                    The citizen provided map coordinates for this complaint.
                <?php else: ?>
                    Exact coordinates were not provided. This map opens a
                    search based on the written complaint location.
                <?php endif; ?>
            </p>

            <a
                href="<?= e($googleMapsUrl) ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="ward-map-link"
            >
                Open Location in Google Maps &rarr;
            </a>

            <?php if ($hasCoordinates): ?>
                <span class="ward-coordinate-text">
                    Latitude: <?= e((string) $latitude) ?>
                    &nbsp; | &nbsp;
                    Longitude: <?= e((string) $longitude) ?>
                </span>
            <?php endif; ?>

        <?php else: ?>

            <p class="ward-no-location">
                No map location has been provided for this complaint.
            </p>

        <?php endif; ?>
    </div>

    <!-- Complaint photographs -->
    <?php if (!empty($images)): ?>
        <div class="detail-section">
            <h4>Supporting Photographs (<?= count($images) ?>)</h4>

            <div class="ward-complaint-gallery">
                <?php foreach ($images as $image): ?>
                    <?php $imageUrl = APP_URL . '/' . $image['image_path']; ?>

                    <a
                        href="<?= e($imageUrl) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        title="Open complaint photograph"
                    >
                        <img
                            src="<?= e($imageUrl) ?>"
                            alt="Complaint supporting photograph"
                            loading="lazy"
                        >
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="detail-section">
            <h4>Supporting Photographs</h4>
            <p class="form-help">No photographs were attached to this complaint.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Citizen information -->
<div class="content-card">
    <div class="section-heading">
        <div>
            <h3>Citizen Information</h3>
            <p>Contact information provided by the complainant.</p>
        </div>
    </div>

    <div class="detail-grid">
        <div class="detail-item">
            <span class="detail-label">Full Name</span>
            <strong><?= e($complaint['citizen_name']) ?></strong>
        </div>

        <div class="detail-item">
            <span class="detail-label">Email Address</span>
            <strong><?= e($complaint['citizen_email']) ?></strong>
        </div>

        <div class="detail-item">
            <span class="detail-label">Phone Number</span>
            <strong><?= e($complaint['citizen_phone'] ?? 'Not provided') ?></strong>
        </div>
    </div>
</div>

<!-- Department assignment -->
<div class="content-card">
    <div class="section-heading">
        <div>
            <h3>Department Assignment</h3>
            <p>Current department handling this complaint.</p>
        </div>

        <?php if (in_array($status, ['submitted', 'under_review'], true)): ?>
            <a
                href="<?= e(APP_URL) ?>/ward/assign-complaint.php?id=<?= (int) $complaintId ?>"
                class="btn btn-primary"
            >
                Forward to Department
            </a>
        <?php endif; ?>
    </div>

    <?php if ($assignment): ?>

        <div class="detail-grid">
            <div class="detail-item">
                <span class="detail-label">Department</span>
                <strong>
                    <?= e($assignment['department_name'] ?? 'Department #' . $assignment['department_id']) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Assigned Staff</span>
                <strong>
                    <?= e($assignment['staff_name'] ?? 'Not yet assigned to staff') ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Assignment Date</span>
                <strong>
                    <?= e(date('d M Y, h:i A', strtotime($assignment['assigned_at']))) ?>
                </strong>
            </div>
        </div>

        <?php if (!empty($assignment['assignment_note'])): ?>
            <div class="detail-section">
                <h4>Assignment Note</h4>
                <p><?= nl2br(e($assignment['assignment_note'])) ?></p>
            </div>
        <?php endif; ?>

    <?php else: ?>

        <p class="empty-state">
            This complaint has not yet been assigned to a department.
        </p>

    <?php endif; ?>
</div>

<!-- Resolution verification -->
<?php if ($status === 'resolved'): ?>
    <div class="content-card">
        <div class="section-heading">
            <div>
                <h3>Resolution Verification Required</h3>
                <p>
                    Department staff have marked this complaint as resolved.
                    Review the submitted work before closing the complaint.
                </p>
            </div>

            <a
                href="<?= e(APP_URL) ?>/ward/verify-resolution.php?id=<?= (int) $complaintId ?>"
                class="btn btn-primary"
            >
                Verify Resolution
            </a>
        </div>
    </div>
<?php elseif ($status === 'closed'): ?>
    <div class="content-card">
        <h3>Complaint Closed</h3>
        <p>This complaint has been verified and closed.</p>
    </div>
<?php endif; ?>

<!-- Complaint history -->
<div class="section-heading">
    <div>
        <h3>Complaint Activity History</h3>
        <p>Recorded updates and status changes.</p>
    </div>
</div>

<div class="content-card">
    <?php if ($history->num_rows > 0): ?>

        <div class="timeline">

            <?php while ($update = $history->fetch_assoc()): ?>

                <div class="timeline-item">
                    <div class="timeline-content">

                        <div class="section-heading">
                            <strong>
                                <?php if ($update['new_status']): ?>
                                    <?= e(ucwords(str_replace('_', ' ', $update['new_status']))) ?>
                                <?php else: ?>
                                    Complaint Submitted
                                <?php endif; ?>
                            </strong>

                            <span class="form-help">
                                <?= e(date('d M Y, h:i A', strtotime($update['created_at']))) ?>
                            </span>
                        </div>

                        <?php if (!empty($update['old_status'])): ?>
                            <p class="form-help">
                                Previous status:
                                <?= e(ucwords(str_replace('_', ' ', $update['old_status']))) ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($update['update_message'])): ?>
                            <p><?= nl2br(e($update['update_message'])) ?></p>
                        <?php endif; ?>

                        <span class="form-help">
                            Updated by:
                            <?= e($update['updated_by_name'] ?? 'System') ?>

                            <?php if (!empty($update['updated_by_role'])): ?>
                                (<?= e(ucwords(str_replace('_', ' ', $update['updated_by_role']))) ?>)
                            <?php endif; ?>
                        </span>

                        <?php if ($isSafeComplaintImage($update['image_path'] ?? '')): ?>
                            <p>
                                <a
                                    href="<?= e(APP_URL . '/' . $update['image_path']) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    View update attachment
                                </a>
                            </p>
                        <?php endif; ?>

                    </div>
                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <p class="empty-state">
            No activity history is available for this complaint.
        </p>

    <?php endif; ?>
</div>

<?php
$historyStmt->close();
require_once __DIR__ . '/../includes/footer.php';
?>
