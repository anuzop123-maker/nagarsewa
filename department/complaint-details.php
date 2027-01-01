
<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('department_staff');

$userId = (int) ($_SESSION['user_id'] ?? 0);
$departmentId = (int) ($_SESSION['department_id'] ?? 0);
$complaintId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (
    $userId <= 0 ||
    $departmentId <= 0 ||
    $complaintId === false ||
    $complaintId === null ||
    $complaintId <= 0
) {
    http_response_code(400);
    exit('Invalid complaint request.');
}

/*
|--------------------------------------------------------------------------
| Validate uploaded complaint image paths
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
| Fetch complaint and latest department assignment
|--------------------------------------------------------------------------
*/

function getDepartmentComplaint(
    mysqli $conn,
    int $complaintId,
    int $departmentId
): ?array {
    $stmt = $conn->prepare("
        SELECT
            c.*,
            citizen.full_name AS citizen_name,
            citizen.email AS citizen_email,
            citizen.phone AS citizen_phone,
            w.ward_number,
            w.ward_name,
            cc.category_name,
            ca.id AS assignment_id,
            ca.assigned_to,
            ca.assigned_at,
            ca.assignment_note,
            d.department_name
        FROM complaints c
        INNER JOIN users citizen
            ON citizen.id = c.citizen_id
        LEFT JOIN wards w
            ON w.id = c.ward_id
        LEFT JOIN complaint_categories cc
            ON cc.id = c.category_id
        INNER JOIN complaint_assignments ca
            ON ca.id = (
                SELECT MAX(ca2.id)
                FROM complaint_assignments ca2
                WHERE ca2.complaint_id = c.id
            )
        INNER JOIN departments d
            ON d.id = ca.department_id
        WHERE c.id = ?
          AND ca.department_id = ?
        LIMIT 1
    ");

    $stmt->bind_param('ii', $complaintId, $departmentId);
    $stmt->execute();

    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $result ?: null;
}

$complaint = getDepartmentComplaint(
    $conn,
    $complaintId,
    $departmentId
);

if (!$complaint) {
    http_response_code(404);
    exit('Complaint not found in your department.');
}

/*
|--------------------------------------------------------------------------
| Check staff assignment
|--------------------------------------------------------------------------
*/

$isAssignedToAnother = (
    $complaint['assigned_to'] !== null &&
    (int) $complaint['assigned_to'] !== $userId
);

if ($isAssignedToAnother) {
    http_response_code(403);
    exit('This complaint is assigned to another staff member.');
}

$error = '';

/*
|--------------------------------------------------------------------------
| Handle form submissions
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please refresh the page and try again.';
    }

    /*
    |--------------------------------------------------------------------------
    | Claim complaint
    |--------------------------------------------------------------------------
    */

    elseif (isset($_POST['claim_complaint'])) {

        if ($complaint['assigned_to'] !== null) {
            $error = 'This complaint has already been assigned.';
        } elseif ($complaint['status'] !== 'assigned') {
            $error = 'This complaint cannot be claimed in its current status.';
        } else {

            $transactionStarted = false;

            try {
                $conn->begin_transaction();
                $transactionStarted = true;

                $lockComplaint = $conn->prepare("
                    SELECT id, status
                    FROM complaints
                    WHERE id = ?
                    FOR UPDATE
                ");

                $lockComplaint->bind_param('i', $complaintId);
                $lockComplaint->execute();

                $lockedComplaint = $lockComplaint->get_result()->fetch_assoc();
                $lockComplaint->close();

                if (
                    !$lockedComplaint ||
                    $lockedComplaint['status'] !== 'assigned'
                ) {
                    throw new RuntimeException(
                        'This complaint is no longer available to claim.'
                    );
                }

                $claimStmt = $conn->prepare("
                    UPDATE complaint_assignments
                    SET assigned_to = ?
                    WHERE id = ?
                      AND complaint_id = ?
                      AND department_id = ?
                      AND assigned_to IS NULL
                ");

                $assignmentId = (int) $complaint['assignment_id'];

                $claimStmt->bind_param(
                    'iiii',
                    $userId,
                    $assignmentId,
                    $complaintId,
                    $departmentId
                );

                $claimStmt->execute();

                if ($claimStmt->affected_rows !== 1) {
                    $claimStmt->close();

                    throw new RuntimeException(
                        'This complaint was claimed by another staff member.'
                    );
                }

                $claimStmt->close();

                logAudit(
                    'complaint_claimed',
                    'complaint',
                    $complaintId,
                    'Department staff claimed complaint ' .
                    $complaint['complaint_number']
                );

                $conn->commit();
                $transactionStarted = false;

                header(
                    'Location: complaint-details.php?id=' .
                    $complaintId . '&claimed=1'
                );
                exit;

            } catch (Throwable $exception) {

                if ($transactionStarted) {
                    $conn->rollback();
                }

                error_log(
                    'NagarSewa claim error: ' .
                    $exception->getMessage()
                );

                $error = $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Unable to claim this complaint. Please try again.';
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Update complaint status
    |--------------------------------------------------------------------------
    */

    elseif (isset($_POST['update_status'])) {

        $newStatus = trim($_POST['new_status'] ?? '');
        $message = trim($_POST['update_message'] ?? '');

        $allowedTransitions = [
            'assigned' => ['in_progress'],
            'in_progress' => ['resolved']
        ];

        $currentStatus = $complaint['status'];

        if (
            !isset($allowedTransitions[$currentStatus]) ||
            !in_array(
                $newStatus,
                $allowedTransitions[$currentStatus],
                true
            )
        ) {
            $error = 'Invalid status transition.';
        } elseif ($message === '' || mb_strlen($message) < 5) {
            $error = 'Please provide a progress message of at least 5 characters.';
        } elseif (mb_strlen($message) > 2000) {
            $error = 'The progress message cannot exceed 2,000 characters.';
        } elseif ((int) ($complaint['assigned_to'] ?? 0) !== $userId) {
            $error = 'You must claim this complaint before updating it.';
        } else {

            $transactionStarted = false;

            try {
                $conn->begin_transaction();
                $transactionStarted = true;

                $lockComplaint = $conn->prepare("
                    SELECT id, citizen_id, status
                    FROM complaints
                    WHERE id = ?
                    FOR UPDATE
                ");

                $lockComplaint->bind_param('i', $complaintId);
                $lockComplaint->execute();

                $lockedComplaint = $lockComplaint->get_result()->fetch_assoc();
                $lockComplaint->close();

                if (
                    !$lockedComplaint ||
                    $lockedComplaint['status'] !== $currentStatus
                ) {
                    throw new RuntimeException(
                        'The complaint status has changed. Refresh the page and try again.'
                    );
                }

                $assignmentId = (int) $complaint['assignment_id'];

                $lockAssignment = $conn->prepare("
                    SELECT id, assigned_to
                    FROM complaint_assignments
                    WHERE id = ?
                      AND complaint_id = ?
                      AND department_id = ?
                    FOR UPDATE
                ");

                $lockAssignment->bind_param(
                    'iii',
                    $assignmentId,
                    $complaintId,
                    $departmentId
                );

                $lockAssignment->execute();

                $lockedAssignment = $lockAssignment->get_result()->fetch_assoc();
                $lockAssignment->close();

                if (
                    !$lockedAssignment ||
                    (int) $lockedAssignment['assigned_to'] !== $userId
                ) {
                    throw new RuntimeException(
                        'This complaint is no longer assigned to you.'
                    );
                }

                $updateStmt = $conn->prepare("
                    UPDATE complaints
                    SET status = ?, updated_at = NOW()
                    WHERE id = ?
                      AND status = ?
                ");

                $updateStmt->bind_param(
                    'sis',
                    $newStatus,
                    $complaintId,
                    $currentStatus
                );

                $updateStmt->execute();

                if ($updateStmt->affected_rows !== 1) {
                    $updateStmt->close();

                    throw new RuntimeException(
                        'The complaint could not be updated. Please refresh and try again.'
                    );
                }

                $updateStmt->close();

                $historyStmt = $conn->prepare("
                    INSERT INTO complaint_updates
                        (
                            complaint_id,
                            updated_by,
                            old_status,
                            new_status,
                            update_message,
                            created_at
                        )
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");

                $historyStmt->bind_param(
                    'iisss',
                    $complaintId,
                    $userId,
                    $currentStatus,
                    $newStatus,
                    $message
                );

                $historyStmt->execute();
                $historyStmt->close();

                $notificationMessage =
                    'Your complaint ' .
                    $complaint['complaint_number'] .
                    ' has been updated to ' .
                    ucwords(str_replace('_', ' ', $newStatus)) .
                    '.';

                createNotification(
                    (int) $lockedComplaint['citizen_id'],
                    'Complaint Progress Updated',
                    $notificationMessage
                );

                logAudit(
                    'complaint_status_updated',
                    'complaint',
                    $complaintId,
                    'Status changed from ' .
                    $currentStatus .
                    ' to ' .
                    $newStatus
                );

                $conn->commit();
                $transactionStarted = false;

                header(
                    'Location: complaint-details.php?id=' .
                    $complaintId . '&updated=1'
                );
                exit;

            } catch (Throwable $exception) {

                if ($transactionStarted) {
                    $conn->rollback();
                }

                error_log(
                    'NagarSewa status update error: ' .
                    $exception->getMessage()
                );

                $error = $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Unable to update complaint status. Please try again.';
            }
        }
    } else {
        $error = 'Invalid form submission.';
    }

    // Reload complaint after a failed submission.
    $complaint = getDepartmentComplaint(
        $conn,
        $complaintId,
        $departmentId
    );

    if (!$complaint) {
        http_response_code(404);
        exit('Complaint not found in your department.');
    }
}

/*
|--------------------------------------------------------------------------
| Fetch complaint images
|--------------------------------------------------------------------------
*/

$images = [];

$imageStmt = $conn->prepare("
    SELECT id, image_path, created_at
    FROM complaint_images
    WHERE complaint_id = ?
    ORDER BY id ASC
");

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
| Include legacy image if it is not already listed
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
        . rawurlencode(
            (string) $complaint['location'] .
            ', Godawari, Lalitpur, Nepal'
        );
}

/*
|--------------------------------------------------------------------------
| Fetch complaint progress history
|--------------------------------------------------------------------------
*/

$updatesStmt = $conn->prepare("
    SELECT
        cu.*,
        u.full_name AS updater_name
    FROM complaint_updates cu
    INNER JOIN users u
        ON u.id = cu.updated_by
    WHERE cu.complaint_id = ?
    ORDER BY cu.created_at DESC, cu.id DESC
");

$updatesStmt->bind_param('i', $complaintId);
$updatesStmt->execute();

$updates = $updatesStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$updatesStmt->close();

/*
|--------------------------------------------------------------------------
| Fetch assignment history
|--------------------------------------------------------------------------
*/

$assignmentsStmt = $conn->prepare("
    SELECT
        ca.*,
        d.department_name,
        assigned.full_name AS assigned_staff,
        assigner.full_name AS assigning_user
    FROM complaint_assignments ca
    INNER JOIN departments d
        ON d.id = ca.department_id
    LEFT JOIN users assigned
        ON assigned.id = ca.assigned_to
    LEFT JOIN users assigner
        ON assigner.id = ca.assigned_by
    WHERE ca.complaint_id = ?
    ORDER BY ca.assigned_at DESC, ca.id DESC
");

$assignmentsStmt->bind_param('i', $complaintId);
$assignmentsStmt->execute();

$assignments = $assignmentsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$assignmentsStmt->close();

/*
|--------------------------------------------------------------------------
| Permissions and page setup
|--------------------------------------------------------------------------
*/

$canUpdate = (
    (int) ($complaint['assigned_to'] ?? 0) === $userId
);

$canClaim = (
    $complaint['assigned_to'] === null &&
    $complaint['status'] === 'assigned'
);

$pageTitle = 'Complaint Details';
$activePage = 'complaints';

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .department-complaint-gallery {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
        gap: 16px;
        margin-top: 15px;
    }

    .department-complaint-gallery a {
        display: block;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #f8fafc;
    }

    .department-complaint-gallery img {
        display: block;
        width: 100%;
        height: 180px;
        object-fit: cover;
        transition: transform .2s ease;
    }

    .department-complaint-gallery a:hover img {
        transform: scale(1.035);
    }

    .department-location-card {
        padding: 19px;
        margin-top: 20px;
        border: 1px solid #dbe7f1;
        border-radius: 10px;
        background: #f7fbff;
    }

    .department-location-card h3 {
        margin: 0 0 9px;
        color: #174a78;
    }

    .department-location-card p {
        margin: 0 0 14px;
        color: #64748b;
        font-size: 13px;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .department-map-link {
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

    .department-map-link:hover {
        background: #123b63;
        color: #fff;
    }

    .department-coordinate-text {
        display: block;
        margin-top: 10px;
        color: #64748b;
        font-size: 11px;
    }

    @media (max-width: 600px) {
        .department-complaint-gallery {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .department-complaint-gallery img {
            height: 135px;
        }
    }
</style>

<div class="page-header">
    <div>
        <span class="eyebrow">Department Management</span>
        <h1>Complaint Details</h1>
        <p>
            Complaint number:
            <strong><?= e($complaint['complaint_number']) ?></strong>
        </p>
    </div>

    <a href="complaints.php" class="btn btn-secondary">
        Back to Complaints
    </a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<?php if (isset($_GET['claimed'])): ?>
    <div class="alert alert-success">
        Complaint successfully claimed.
    </div>
<?php endif; ?>

<?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success">
        Complaint progress updated successfully.
    </div>
<?php endif; ?>

<!-- Complaint information -->

<div class="card">

    <div class="section-heading">
        <h2><?= e($complaint['title']) ?></h2>

        <span class="status status-<?= e(preg_replace('/[^a-z_]/', '', $complaint['status'])) ?>">
            <?= e(ucwords(str_replace('_', ' ', $complaint['status']))) ?>
        </span>
    </div>

    <div class="detail-grid">

        <div>
            <span class="muted">Complaint Number</span>
            <strong><?= e($complaint['complaint_number']) ?></strong>
        </div>

        <div>
            <span class="muted">Category</span>
            <strong><?= e($complaint['category_name'] ?? 'Uncategorized') ?></strong>
        </div>

        <div>
            <span class="muted">Priority</span>
            <strong><?= e(ucfirst($complaint['priority'] ?? 'Normal')) ?></strong>
        </div>

        <div>
            <span class="muted">Ward</span>
            <strong>
                <?= e($complaint['ward_number'] ?? 'N/A') ?>
                <?= e($complaint['ward_name'] ?? '') ?>
            </strong>
        </div>

        <div>
            <span class="muted">Location</span>
            <strong><?= e($complaint['location'] ?? 'Not provided') ?></strong>
        </div>

        <div>
            <span class="muted">Submitted</span>
            <strong>
                <?= e(date('Y-m-d H:i', strtotime($complaint['created_at']))) ?>
            </strong>
        </div>

    </div>

    <div class="divider"></div>

    <h3>Complaint Description</h3>

    <p><?= nl2br(e($complaint['description'])) ?></p>

    <!-- Google Maps location -->

    <div class="department-location-card">

        <h3>Complaint Location on Map</h3>

        <?php if ($googleMapsUrl !== ''): ?>

            <p>
                <?php if ($hasCoordinates): ?>
                    The citizen provided map coordinates for this complaint.
                <?php else: ?>
                    Exact coordinates were not provided. The map opens a
                    search based on the written complaint location.
                <?php endif; ?>
            </p>

            <a
                href="<?= e($googleMapsUrl) ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="department-map-link"
            >
                Open Location in Google Maps &rarr;
            </a>

            <?php if ($hasCoordinates): ?>
                <span class="department-coordinate-text">
                    Latitude: <?= e((string) $latitude) ?>
                    &nbsp; | &nbsp;
                    Longitude: <?= e((string) $longitude) ?>
                </span>
            <?php endif; ?>

        <?php else: ?>

            <p>No map location has been provided for this complaint.</p>

        <?php endif; ?>

    </div>

    <!-- Complaint photographs -->

    <div class="form-group">
        <label>Supporting Photographs (<?= count($images) ?>)</label>

        <?php if (!empty($images)): ?>

            <div class="department-complaint-gallery">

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

        <?php else: ?>

            <p class="muted">
                No photographs were attached to this complaint.
            </p>

        <?php endif; ?>

    </div>

</div>

<!-- Citizen information -->

<div class="card">

    <h2>Citizen Information</h2>

    <div class="detail-grid">

        <div>
            <span class="muted">Citizen Name</span>
            <strong><?= e($complaint['citizen_name']) ?></strong>
        </div>

        <div>
            <span class="muted">Email</span>
            <strong><?= e($complaint['citizen_email']) ?></strong>
        </div>

        <div>
            <span class="muted">Phone</span>
            <strong><?= e($complaint['citizen_phone'] ?? 'Not provided') ?></strong>
        </div>

    </div>

</div>

<!-- Assignment information -->

<div class="card">

    <h2>Department Assignment</h2>

    <?php if (empty($assignments)): ?>

        <div class="empty-state">
            <p>No assignment records found.</p>
        </div>

    <?php else: ?>

        <?php foreach ($assignments as $assignment): ?>

            <div class="detail-grid">

                <div>
                    <span class="muted">Department</span>
                    <strong><?= e($assignment['department_name']) ?></strong>
                </div>

                <div>
                    <span class="muted">Assigned Staff</span>
                    <strong>
                        <?= e($assignment['assigned_staff'] ?? 'Not assigned') ?>
                    </strong>
                </div>

                <div>
                    <span class="muted">Assigned By</span>
                    <strong>
                        <?= e($assignment['assigning_user'] ?? 'N/A') ?>
                    </strong>
                </div>

                <div>
                    <span class="muted">Assignment Date</span>
                    <strong>
                        <?= e(date('Y-m-d H:i', strtotime($assignment['assigned_at']))) ?>
                    </strong>
                </div>

            </div>

            <?php if (!empty($assignment['assignment_note'])): ?>
                <p>
                    <strong>Assignment Note:</strong>
                    <?= nl2br(e($assignment['assignment_note'])) ?>
                </p>
            <?php endif; ?>

            <div class="divider"></div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

<!-- Claim complaint -->

<?php if ($canClaim): ?>

    <div class="card">

        <h2>Claim This Complaint</h2>

        <p>
            This complaint has not yet been assigned to an individual staff member.
            You can claim it to begin handling the work.
        </p>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrfToken()) ?>"
            >

            <button
                type="submit"
                name="claim_complaint"
                value="1"
                class="btn btn-primary"
            >
                Claim Complaint
            </button>

        </form>

    </div>

<?php endif; ?>

<!-- Update complaint progress -->

<?php if (
    $canUpdate &&
    in_array($complaint['status'], ['assigned', 'in_progress'], true)
): ?>

    <div class="card">

        <h2>Update Complaint Progress</h2>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrfToken()) ?>"
            >

            <div class="form-group">

                <label for="new_status">New Status</label>

                <select
                    name="new_status"
                    id="new_status"
                    class="form-control"
                    required
                >

                    <?php if ($complaint['status'] === 'assigned'): ?>

                        <option value="in_progress">
                            In Progress
                        </option>

                    <?php elseif ($complaint['status'] === 'in_progress'): ?>

                        <option value="resolved">
                            Resolved
                        </option>

                    <?php endif; ?>

                </select>

            </div>

            <div class="form-group">

                <label for="update_message">Progress Message</label>

                <textarea
                    name="update_message"
                    id="update_message"
                    class="form-control"
                    rows="4"
                    maxlength="2000"
                    required
                    placeholder="Describe the work completed or resolution details..."
                ></textarea>

            </div>

            <button
                type="submit"
                name="update_status"
                value="1"
                class="btn btn-primary"
            >
                Save Progress Update
            </button>

        </form>

    </div>

<?php endif; ?>

<!-- Complaint progress history -->

<div class="card">

    <h2>Complaint Progress History</h2>

    <?php if (empty($updates)): ?>

        <div class="empty-state">
            <p>No progress updates have been recorded yet.</p>
        </div>

    <?php else: ?>

        <div class="timeline">

            <?php foreach ($updates as $update): ?>

                <div class="timeline-item">

                    <strong>
                        <?= e(
                            ucwords(
                                str_replace(
                                    '_',
                                    ' ',
                                    $update['new_status'] ?? 'Update'
                                )
                            )
                        ) ?>
                    </strong>

                    <p>
                        <?= nl2br(e($update['update_message'])) ?>
                    </p>

                    <span class="muted">
                        By <?= e($update['updater_name']) ?>
                        ·
                        <?= e(date('Y-m-d H:i', strtotime($update['created_at']))) ?>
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

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
