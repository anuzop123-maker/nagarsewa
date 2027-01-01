<?php
require_once __DIR__ . '/../includes/auth.php';

requireRole('citizen');

$userId = (int) ($_SESSION['user_id'] ?? 0);
$complaintId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$complaintId || $complaintId < 1) {
    header('Location: ' . APP_URL . '/citizen/my-complaints.php');
    exit;
}

// Fetch complaint and verify ownership.
$complaintQuery = $conn->prepare("
    SELECT
        c.*,
        cc.category_name,
        w.ward_number,
        w.ward_name
    FROM complaints c
    LEFT JOIN complaint_categories cc ON c.category_id = cc.id
    LEFT JOIN wards w ON c.ward_id = w.id
    WHERE c.id = ? AND c.citizen_id = ?
    LIMIT 1
");

$complaintQuery->bind_param('ii', $complaintId, $userId);
$complaintQuery->execute();

$complaint = $complaintQuery->get_result()->fetch_assoc();
$complaintQuery->close();

if (!$complaint) {
    http_response_code(404);
    exit('Complaint not found or you do not have permission to view it.');
}

$pageTitle = 'Complaint Details';
$activePage = 'complaints';

$errors = [];
$rating = '';
$comment = '';

$status = (string) $complaint['status'];
$canSubmitFeedback = in_array($status, ['resolved', 'closed'], true);

/*
|--------------------------------------------------------------------------
| Load complaint photographs
|--------------------------------------------------------------------------
*/

$complaintImages = [];

$imageQuery = $conn->prepare("
    SELECT id, image_path, created_at
    FROM complaint_images
    WHERE complaint_id = ?
    ORDER BY id ASC
");

$imageQuery->bind_param('i', $complaintId);
$imageQuery->execute();

$imageResult = $imageQuery->get_result();

while ($image = $imageResult->fetch_assoc()) {
    $path = (string) ($image['image_path'] ?? '');

    if (
        $path !== '' &&
        strpos($path, 'uploads/complaints/') === 0 &&
        strpos($path, '..') === false
    ) {
        $complaintImages[] = $path;
    }
}

$imageQuery->close();

/*
 * Backward compatibility:
 * Older complaints may have an image_path but no complaint_images record.
 */
$legacyImagePath = (string) ($complaint['image_path'] ?? '');

if (
    empty($complaintImages) &&
    $legacyImagePath !== '' &&
    strpos($legacyImagePath, 'uploads/complaints/') === 0 &&
    strpos($legacyImagePath, '..') === false
) {
    $complaintImages[] = $legacyImagePath;
}

/*
|--------------------------------------------------------------------------
| Prepare Google Maps location
|--------------------------------------------------------------------------
*/

$latitude = $complaint['latitude'] ?? null;
$longitude = $complaint['longitude'] ?? null;

$hasMapLocation = (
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

if ($hasMapLocation) {
    $googleMapsUrl = 'https://www.google.com/maps/search/?api=1&query=' .
        rawurlencode((string) $latitude . ',' . (string) $longitude);
}

/*
|--------------------------------------------------------------------------
| Check existing feedback
|--------------------------------------------------------------------------
*/

$feedbackQuery = $conn->prepare("
    SELECT rating, comment, created_at
    FROM feedback
    WHERE complaint_id = ? AND citizen_id = ?
    LIMIT 1
");

$feedbackQuery->bind_param('ii', $complaintId, $userId);
$feedbackQuery->execute();

$existingFeedback = $feedbackQuery->get_result()->fetch_assoc();
$feedbackQuery->close();

/*
|--------------------------------------------------------------------------
| Handle citizen feedback
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ratingInput = $_POST['rating'] ?? '';
    $comment = trim((string) ($_POST['comment'] ?? ''));

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session has expired. Please refresh the page and try again.';
    }

    if (
        is_string($ratingInput) &&
        $ratingInput !== '' &&
        ctype_digit($ratingInput)
    ) {
        $rating = (int) $ratingInput;
    } else {
        $rating = '';
    }

    if (!$canSubmitFeedback) {
        $errors[] = 'Feedback is available after your complaint has been resolved.';
    }

    if ($existingFeedback) {
        $errors[] = 'You have already submitted feedback for this complaint.';
    }

    if (!is_int($rating) || $rating < 1 || $rating > 5) {
        $errors[] = 'Please select a rating between 1 and 5.';
    }

    if (mb_strlen($comment) > 1000) {
        $errors[] = 'Feedback must not exceed 1000 characters.';
    }

    if (empty($errors)) {
        $transactionStarted = false;

        try {
            $conn->begin_transaction();
            $transactionStarted = true;

            $lockQuery = $conn->prepare("
                SELECT status
                FROM complaints
                WHERE id = ? AND citizen_id = ?
                FOR UPDATE
            ");

            $lockQuery->bind_param('ii', $complaintId, $userId);
            $lockQuery->execute();

            $lockedComplaint = $lockQuery->get_result()->fetch_assoc();
            $lockQuery->close();

            if (
                !$lockedComplaint ||
                !in_array($lockedComplaint['status'], ['resolved', 'closed'], true)
            ) {
                throw new RuntimeException(
                    'Feedback is not available for this complaint.'
                );
            }

            $feedbackCheck = $conn->prepare("
                SELECT id
                FROM feedback
                WHERE complaint_id = ? AND citizen_id = ?
                LIMIT 1
            ");

            $feedbackCheck->bind_param('ii', $complaintId, $userId);
            $feedbackCheck->execute();

            $alreadySubmitted = $feedbackCheck->get_result()->fetch_assoc();
            $feedbackCheck->close();

            if ($alreadySubmitted) {
                throw new RuntimeException(
                    'You have already submitted feedback for this complaint.'
                );
            }

            $feedbackInsert = $conn->prepare("
                INSERT INTO feedback (
                    complaint_id,
                    citizen_id,
                    rating,
                    comment
                )
                VALUES (?, ?, ?, ?)
            ");

            $feedbackInsert->bind_param(
                'iiis',
                $complaintId,
                $userId,
                $rating,
                $comment
            );

            $feedbackInsert->execute();
            $feedbackInsert->close();

            logAudit(
                'feedback_submitted',
                'complaint',
                $complaintId,
                'Citizen submitted complaint feedback.'
            );

            $conn->commit();
            $transactionStarted = false;

            header(
                'Location: ' . APP_URL .
                '/citizen/complaint-details.php?id=' .
                $complaintId . '&feedback=success'
            );
            exit;

        } catch (Throwable $e) {
            if ($transactionStarted) {
                try {
                    $conn->rollback();
                } catch (Throwable $rollbackError) {
                    error_log(
                        'NagarSewa feedback rollback error: ' .
                        $rollbackError->getMessage()
                    );
                }
            }

            error_log(
                'NagarSewa feedback error: ' . $e->getMessage()
            );

            if (
                $e instanceof RuntimeException &&
                in_array($e->getMessage(), [
                    'Feedback is not available for this complaint.',
                    'You have already submitted feedback for this complaint.'
                ], true)
            ) {
                $errors[] = $e->getMessage();
            } else {
                $errors[] = 'Feedback could not be submitted. Please try again.';
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| Fetch latest department assignment
|--------------------------------------------------------------------------
*/

$assignmentQuery = $conn->prepare("
    SELECT
        d.department_name,
        u.full_name AS assigned_staff,
        ca.assignment_note,
        ca.assigned_at
    FROM complaint_assignments ca
    LEFT JOIN departments d ON ca.department_id = d.id
    LEFT JOIN users u ON ca.assigned_to = u.id
    WHERE ca.complaint_id = ?
    ORDER BY ca.assigned_at DESC, ca.id DESC
    LIMIT 1
");

$assignmentQuery->bind_param('i', $complaintId);
$assignmentQuery->execute();

$assignment = $assignmentQuery->get_result()->fetch_assoc();
$assignmentQuery->close();

/*
|--------------------------------------------------------------------------
| Fetch complaint progress history
|--------------------------------------------------------------------------
*/

$historyQuery = $conn->prepare("
    SELECT
        cu.old_status,
        cu.new_status,
        cu.update_message,
        cu.created_at,
        u.full_name AS updated_by
    FROM complaint_updates cu
    LEFT JOIN users u ON cu.updated_by = u.id
    WHERE cu.complaint_id = ?
    ORDER BY cu.created_at DESC, cu.id DESC
");

$historyQuery->bind_param('i', $complaintId);
$historyQuery->execute();

$history = $historyQuery->get_result();

/*
|--------------------------------------------------------------------------
| Refresh feedback data
|--------------------------------------------------------------------------
*/

$feedbackQuery = $conn->prepare("
    SELECT rating, comment, created_at
    FROM feedback
    WHERE complaint_id = ? AND citizen_id = ?
    LIMIT 1
");

$feedbackQuery->bind_param('ii', $complaintId, $userId);
$feedbackQuery->execute();

$existingFeedback = $feedbackQuery->get_result()->fetch_assoc();
$feedbackQuery->close();

$priority = strtolower((string) ($complaint['priority'] ?? 'medium'));
$priorityClass = preg_replace('/[^a-z]/', '', $priority);

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .citizen-detail-page {
        max-width: 1200px;
        margin: 0 auto;
    }

    .detail-hero {
        padding: 27px 30px;
        margin-bottom: 22px;
        border-radius: 12px;
        background: linear-gradient(120deg, #123b63, #17628a);
        color: #fff;
    }

    .detail-hero-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 18px;
    }

    .detail-hero-label {
        display: block;
        margin-bottom: 9px;
        color: #c5e3f6;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 1.4px;
    }

    .detail-hero h2 {
        margin: 0 0 9px;
        color: #fff;
        font-size: 25px;
        overflow-wrap: anywhere;
    }

    .detail-hero p {
        margin: 0;
        color: #e0edf6;
        font-size: 13px;
    }

    .citizen-status {
        flex-shrink: 0;
        display: inline-block;
        padding: 9px 14px;
        border-radius: 20px;
        background: #fff;
        color: #174a78;
        font-size: 11px;
        font-weight: 800;
        white-space: nowrap;
    }

    .detail-content-card {
        padding: 26px;
        margin-bottom: 21px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        box-shadow: 0 3px 12px rgba(15, 35, 60, 0.035);
    }

    .detail-card-heading {
        padding-bottom: 17px;
        margin-bottom: 21px;
        border-bottom: 1px solid #e9eef4;
    }

    .detail-card-heading h2 {
        margin: 0 0 6px;
        color: #172b43;
        font-size: 19px;
    }

    .detail-card-heading p {
        margin: 0;
        color: #64748b;
        font-size: 12px;
        line-height: 1.7;
    }

    .detail-information-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 15px;
    }

    .detail-information-item {
        min-width: 0;
        padding: 15px;
        border: 1px solid #e9eef4;
        border-radius: 9px;
        background: #fafcff;
    }

    .detail-information-item span {
        display: block;
        margin-bottom: 7px;
        color: #64748b;
        font-size: 11px;
        font-weight: 700;
    }

    .detail-information-item strong {
        display: block;
        color: #1e293b;
        font-size: 13px;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .detail-priority {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 800;
    }

    .detail-priority-low {
        background: #f1f5f9;
        color: #475569;
    }

    .detail-priority-medium {
        background: #eff6ff;
        color: #1d4ed8;
    }

    .detail-priority-high {
        background: #fff7ed;
        color: #c2410c;
    }

    .detail-priority-urgent {
        background: #fef2f2;
        color: #b91c1c;
    }

    .detail-description {
        padding: 19px;
        margin-top: 20px;
        border-radius: 9px;
        background: #f8fafc;
    }

    .detail-description h3 {
        margin: 0 0 11px;
        color: #26384d;
        font-size: 14px;
    }

    .detail-description p {
        margin: 0;
        color: #475569;
        font-size: 13px;
        line-height: 1.9;
        overflow-wrap: anywhere;
    }

    .detail-photo {
        margin-top: 23px;
    }

    .detail-photo h3 {
        margin: 0 0 13px;
        color: #26384d;
        font-size: 14px;
    }

    .detail-photo-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .detail-photo-item {
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #fff;
    }

    .detail-photo-item a {
        display: block;
    }

    .detail-photo-item img {
        display: block;
        width: 100%;
        height: 190px;
        object-fit: cover;
        transition: transform .2s ease;
    }

    .detail-photo-item a:hover img {
        transform: scale(1.025);
    }

    .detail-photo-caption {
        padding: 10px;
        color: #64748b;
        font-size: 11px;
    }

    .detail-map-panel {
        margin-top: 22px;
        padding: 19px;
        border: 1px solid #dbe6f0;
        border-radius: 9px;
        background: #f8fafc;
    }

    .detail-map-panel h3 {
        margin: 0 0 8px;
        color: #26384d;
        font-size: 14px;
    }

    .detail-map-panel p {
        margin: 0 0 13px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.8;
    }

    .detail-map-coordinates {
        margin-bottom: 14px;
        color: #475569;
        font-size: 12px;
        overflow-wrap: anywhere;
    }

    .detail-map-button {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 11px 16px;
        border-radius: 7px;
        background: #17628a;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        transition: background .2s ease;
    }

    .detail-map-button:hover {
        background: #123b63;
        color: #fff;
    }

    .detail-assignment-empty {
        padding: 19px;
        border: 1px dashed #cbd5e1;
        border-radius: 9px;
        background: #f8fafc;
        color: #64748b;
        font-size: 13px;
        line-height: 1.8;
    }

    .detail-timeline {
        position: relative;
        padding-left: 25px;
    }

    .detail-timeline::before {
        content: "";
        position: absolute;
        top: 8px;
        bottom: 8px;
        left: 7px;
        width: 2px;
        background: #dbe6f0;
    }

    .detail-timeline-item {
        position: relative;
        padding: 0 0 25px 13px;
    }

    .detail-timeline-item:last-child {
        padding-bottom: 0;
    }

    .detail-timeline-marker {
        position: absolute;
        top: 5px;
        left: -22px;
        width: 13px;
        height: 13px;
        border: 3px solid #fff;
        border-radius: 50%;
        background: #17628a;
        box-shadow: 0 0 0 2px #b9d4e8;
    }

    .detail-timeline-content {
        padding: 17px;
        border: 1px solid #e7edf3;
        border-radius: 9px;
        background: #fafcff;
    }

    .detail-timeline-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 10px;
    }

    .detail-timeline-heading strong {
        color: #174a78;
        font-size: 13px;
    }

    .detail-timeline-heading time {
        color: #64748b;
        font-size: 11px;
        white-space: nowrap;
    }

    .detail-timeline-content p {
        margin: 0 0 10px;
        color: #475569;
        font-size: 13px;
        line-height: 1.8;
        overflow-wrap: anywhere;
    }

    .detail-timeline-author {
        color: #64748b;
        font-size: 11px;
    }

    .detail-feedback-success {
        padding: 15px 17px;
        margin-bottom: 19px;
        border: 1px solid #a7f3d0;
        border-radius: 9px;
        background: #ecfdf5;
        color: #047857;
        font-size: 13px;
        line-height: 1.7;
    }

    .detail-feedback-error {
        padding: 15px 18px;
        margin-bottom: 20px;
        border: 1px solid #fecaca;
        border-radius: 9px;
        background: #fef2f2;
        color: #991b1b;
        font-size: 13px;
    }

    .detail-feedback-error ul {
        padding-left: 19px;
        margin: 8px 0 0;
        line-height: 1.9;
    }

    .detail-feedback-existing {
        padding: 19px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #f8fafc;
    }

    .detail-rating {
        margin: 12px 0;
        color: #174a78;
        font-size: 20px;
        font-weight: 800;
        letter-spacing: 2px;
    }

    .detail-feedback-form {
        max-width: 650px;
    }

    .detail-feedback-form .form-group {
        margin-bottom: 19px;
    }

    .detail-feedback-form label {
        display: block;
        margin-bottom: 8px;
        color: #26384d;
        font-size: 13px;
        font-weight: 700;
    }

    .detail-feedback-form select,
    .detail-feedback-form textarea {
        width: 100%;
        padding: 12px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        color: #1e293b;
        font-family: inherit;
        font-size: 13px;
    }

    .detail-feedback-form textarea {
        min-height: 120px;
        resize: vertical;
        line-height: 1.7;
    }

    .detail-feedback-form select:focus,
    .detail-feedback-form textarea:focus {
        outline: none;
        border-color: #2875a5;
        box-shadow: 0 0 0 3px rgba(40, 117, 165, 0.12);
    }

    .detail-feedback-note {
        margin: 0 0 18px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.8;
    }

    .detail-back-link {
        display: inline-flex;
        align-items: center;
        padding: 11px 17px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        color: #475569;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        transition: background .2s ease;
    }

    .detail-back-link:hover {
        background: #f8fafc;
    }

    .detail-feedback-submit:disabled {
        opacity: .7;
        cursor: wait;
    }

    @media (max-width: 750px) {
        .detail-photo-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 650px) {
        .detail-hero {
            padding: 22px 19px;
        }

        .detail-hero h2 {
            font-size: 20px;
        }

        .detail-hero-top {
            flex-direction: column;
        }

        .detail-content-card {
            padding: 20px 16px;
        }

        .detail-information-grid {
            grid-template-columns: 1fr;
            gap: 11px;
        }

        .detail-timeline-heading {
            flex-direction: column;
            gap: 7px;
        }

        .detail-photo-grid {
            grid-template-columns: 1fr;
        }

        .detail-photo-item img {
            height: 220px;
        }
    }
</style>

<div class="citizen-detail-page">

    <section class="detail-hero">
        <div class="detail-hero-top">
            <div>
                <span class="detail-hero-label">
                    NAGARSEWA · COMPLAINT TRACKING
                </span>

                <h2><?= e($complaint['complaint_number']) ?></h2>

                <p>
                    Submitted on
                    <?= e(date('d M Y, h:i A', strtotime($complaint['created_at']))) ?>
                </p>
            </div>

            <span class="citizen-status">
                <?= e(ucwords(str_replace('_', ' ', $status))) ?>
            </span>
        </div>
    </section>

    <?php if (!empty($errors)): ?>
        <div class="detail-feedback-error" role="alert">
            <strong>Please check the following:</strong>

            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['feedback']) && $_GET['feedback'] === 'success'): ?>
        <div class="detail-feedback-success" role="status">
            <strong>Thank you!</strong>
            Your feedback has been submitted successfully.
        </div>
    <?php endif; ?>

    <!-- Complaint information -->
    <section class="detail-content-card">

        <div class="detail-card-heading">
            <h2>Complaint Information</h2>
            <p>Details of the municipal issue you reported.</p>
        </div>

        <div class="detail-information-grid">

            <div class="detail-information-item">
                <span>Complaint Title</span>
                <strong><?= e($complaint['title']) ?></strong>
            </div>

            <div class="detail-information-item">
                <span>Category</span>
                <strong>
                    <?= e($complaint['category_name'] ?? 'Not available') ?>
                </strong>
            </div>

            <div class="detail-information-item">
                <span>Ward</span>
                <strong>
                    <?php if ($complaint['ward_number'] !== null): ?>
                        Ward <?= (int) $complaint['ward_number'] ?>
                        - <?= e($complaint['ward_name'] ?? '') ?>
                    <?php else: ?>
                        Not available
                    <?php endif; ?>
                </strong>
            </div>

            <div class="detail-information-item">
                <span>Priority</span>
                <strong>
                    <span class="detail-priority detail-priority-<?= e($priorityClass) ?>">
                        <?= e(ucfirst($priority)) ?>
                    </span>
                </strong>
            </div>

            <div class="detail-information-item">
                <span>Location Description</span>
                <strong><?= e($complaint['location']) ?></strong>
            </div>

            <div class="detail-information-item">
                <span>Date Submitted</span>
                <strong>
                    <?= e(date('d M Y, h:i A', strtotime($complaint['created_at']))) ?>
                </strong>
            </div>

        </div>

        <div class="detail-description">
            <h3>Complaint Description</h3>
            <p><?= nl2br(e($complaint['description'])) ?></p>
        </div>

        <!-- Complaint photographs -->
        <div class="detail-photo">
            <h3>Supporting Photographs</h3>

            <?php if (!empty($complaintImages)): ?>

                <div class="detail-photo-grid">

                    <?php foreach ($complaintImages as $index => $imagePath): ?>

                        <div class="detail-photo-item">
                            <a
                                href="<?= e(APP_URL . '/' . $imagePath) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <img
                                    src="<?= e(APP_URL . '/' . $imagePath) ?>"
                                    alt="Complaint photograph <?= $index + 1 ?>"
                                    loading="lazy"
                                >
                            </a>

                            <div class="detail-photo-caption">
                                Photograph <?= $index + 1 ?>
                            </div>
                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="detail-assignment-empty">
                    No supporting photographs were attached to this complaint.
                </div>

            <?php endif; ?>
        </div>

        <!-- Google Maps location -->
        <div class="detail-map-panel">
            <h3>Complaint Location on Map</h3>

            <?php if ($hasMapLocation): ?>

                <p>
                    The map coordinates selected when submitting this complaint are:
                </p>

                <div class="detail-map-coordinates">
                    Latitude: <?= e((string) $latitude) ?><br>
                    Longitude: <?= e((string) $longitude) ?>
                </div>

                <a
                    href="<?= e($googleMapsUrl) ?>"
                    class="detail-map-button"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <span aria-hidden="true">↗</span>
                    Open Location in Google Maps
                </a>

            <?php else: ?>

                <p>
                    No map coordinates were saved for this complaint.
                    The written location description is available above.
                </p>

            <?php endif; ?>
        </div>

    </section>

    <!-- Department assignment -->
    <section class="detail-content-card">

        <div class="detail-card-heading">
            <h2>Department Assignment</h2>
            <p>
                Information about the municipal department handling your complaint.
            </p>
        </div>

        <?php if ($assignment): ?>

            <div class="detail-information-grid">

                <div class="detail-information-item">
                    <span>Assigned Department</span>
                    <strong>
                        <?= e($assignment['department_name'] ?? 'Not available') ?>
                    </strong>
                </div>

                <div class="detail-information-item">
                    <span>Assigned Staff</span>
                    <strong>
                        <?= e($assignment['assigned_staff'] ?? 'Not yet assigned') ?>
                    </strong>
                </div>

                <div class="detail-information-item">
                    <span>Assignment Date</span>
                    <strong>
                        <?php if (!empty($assignment['assigned_at'])): ?>
                            <?= e(date('d M Y, h:i A', strtotime($assignment['assigned_at']))) ?>
                        <?php else: ?>
                            Not available
                        <?php endif; ?>
                    </strong>
                </div>

            </div>

            <?php if (!empty($assignment['assignment_note'])): ?>
                <div class="detail-description">
                    <h3>Assignment Note</h3>
                    <p><?= nl2br(e($assignment['assignment_note'])) ?></p>
                </div>
            <?php endif; ?>

        <?php else: ?>

            <div class="detail-assignment-empty">
                Your complaint has not yet been assigned to a department.
                Please check the progress history for future updates.
            </div>

        <?php endif; ?>

    </section>

    <!-- Complaint history -->
    <section class="detail-content-card">

        <div class="detail-card-heading">
            <h2>Complaint Progress History</h2>
            <p>
                Updates recorded during the complaint review and resolution process.
            </p>
        </div>

        <?php if ($history->num_rows > 0): ?>

            <div class="detail-timeline">

                <?php while ($update = $history->fetch_assoc()): ?>

                    <div class="detail-timeline-item">

                        <div class="detail-timeline-marker"></div>

                        <div class="detail-timeline-content">

                            <div class="detail-timeline-heading">
                                <strong>
                                    <?= e(ucwords(str_replace(
                                        '_',
                                        ' ',
                                        $update['new_status'] ?? 'Update'
                                    ))) ?>
                                </strong>

                                <time>
                                    <?= e(date(
                                        'd M Y, h:i A',
                                        strtotime($update['created_at'])
                                    )) ?>
                                </time>
                            </div>

                            <?php if (!empty($update['update_message'])): ?>
                                <p><?= nl2br(e($update['update_message'])) ?></p>
                            <?php endif; ?>

                            <span class="detail-timeline-author">
                                Updated by:
                                <?= e($update['updated_by'] ?? 'Municipal staff') ?>
                            </span>

                        </div>

                    </div>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="detail-assignment-empty">
                No progress updates are available yet.
            </div>

        <?php endif; ?>

    </section>

    <!-- Citizen feedback -->
    <section class="detail-content-card">

        <div class="detail-card-heading">
            <h2>Citizen Feedback</h2>
            <p>
                Share your experience with the municipal complaint service.
            </p>
        </div>

        <?php if ($existingFeedback): ?>

            <div class="detail-feedback-existing">

                <p class="detail-feedback-note">
                    You have already submitted feedback for this complaint.
                </p>

                <div class="detail-information-item">
                    <span>Your Rating</span>
                    <strong>
                        <?= (int) $existingFeedback['rating'] ?> out of 5
                    </strong>
                </div>

                <p class="detail-rating">
                    <?= str_repeat('★', max(0, min(5, (int) $existingFeedback['rating']))) ?>
                    <?= str_repeat('☆', 5 - max(0, min(5, (int) $existingFeedback['rating']))) ?>
                </p>

                <?php if (!empty($existingFeedback['comment'])): ?>
                    <div class="detail-description">
                        <h3>Your Comment</h3>
                        <p><?= nl2br(e($existingFeedback['comment'])) ?></p>
                    </div>
                <?php endif; ?>

                <p class="detail-feedback-note" style="margin: 13px 0 0;">
                    Submitted:
                    <?= e(date(
                        'd M Y, h:i A',
                        strtotime($existingFeedback['created_at'])
                    )) ?>
                </p>

            </div>

        <?php elseif ($canSubmitFeedback): ?>

            <p class="detail-feedback-note">
                Your complaint has been resolved. Please share your experience
                to help improve municipal services.
            </p>

            <form
                method="POST"
                action=""
                class="detail-feedback-form"
                id="feedbackForm"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrfToken()) ?>"
                >

                <div class="form-group">
                    <label for="rating">Your Rating *</label>

                    <select name="rating" id="rating" required>
                        <option value="">Select your rating</option>

                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <option
                                value="<?= $i ?>"
                                <?= $rating === $i ? 'selected' : '' ?>
                            >
                                <?= $i ?> -
                                <?= e([
                                    5 => 'Excellent',
                                    4 => 'Very Good',
                                    3 => 'Good',
                                    2 => 'Fair',
                                    1 => 'Poor'
                                ][$i]) ?>
                            </option>
                        <?php endfor; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="comment">Your Feedback</label>

                    <textarea
                        name="comment"
                        id="comment"
                        maxlength="1000"
                        placeholder="Share your experience (optional)"
                    ><?= e($comment) ?></textarea>
                </div>

                <button
                    type="submit"
                    class="btn btn-success detail-feedback-submit"
                    id="feedbackSubmitButton"
                >
                    Submit Feedback
                </button>

            </form>

        <?php else: ?>

            <p class="detail-feedback-note">
                You can submit feedback after your complaint has been resolved
                or closed.
            </p>

        <?php endif; ?>

    </section>

    <div class="page-actions">
        <a
            href="<?= e(APP_URL) ?>/citizen/my-complaints.php"
            class="detail-back-link"
        >
            &larr; Back to My Complaints
        </a>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const feedbackForm = document.getElementById('feedbackForm');
    const feedbackButton = document.getElementById('feedbackSubmitButton');

    if (!feedbackForm || !feedbackButton) {
        return;
    }

    feedbackForm.addEventListener('submit', function (event) {
        if (!feedbackForm.checkValidity()) {
            return;
        }

        if (feedbackButton.disabled) {
            event.preventDefault();
            return;
        }

        feedbackButton.disabled = true;
        feedbackButton.textContent = 'Submitting...';
    });
});
</script>

<?php
$historyQuery->close();
require_once __DIR__ . '/../includes/footer.php';
?>