<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('ward_officer');

$wardId = (int) ($_SESSION['ward_id'] ?? 0);
$userId = (int) ($_SESSION['user_id'] ?? 0);

$complaintId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($wardId <= 0 || $userId <= 0 || !$complaintId || $complaintId <= 0) {
    http_response_code(400);
    exit('Invalid complaint or user information.');
}

$errors = [];
$action = '';
$verificationNote = '';

/*
|--------------------------------------------------------------------------
| Fetch complaint and latest assignment
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare(
    "SELECT
        c.id,
        c.complaint_number,
        c.title,
        c.description,
        c.location,
        c.status,
        c.priority,
        c.citizen_id,
        cc.category_name,
        d.department_name,
        u.full_name AS staff_name
     FROM complaints c
     LEFT JOIN complaint_categories cc
        ON cc.id = c.category_id
     LEFT JOIN (
        SELECT ca1.*
        FROM complaint_assignments ca1
        INNER JOIN (
            SELECT complaint_id, MAX(id) AS latest_id
            FROM complaint_assignments
            GROUP BY complaint_id
        ) ca2 ON ca1.id = ca2.latest_id
     ) ca ON ca.complaint_id = c.id
     LEFT JOIN departments d
        ON d.id = ca.department_id
     LEFT JOIN users u
        ON u.id = ca.assigned_to
     WHERE c.id = ? AND c.ward_id = ?
     LIMIT 1"
);

$stmt->bind_param('ii', $complaintId, $wardId);
$stmt->execute();

$complaint = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$complaint) {
    http_response_code(404);
    exit('Complaint not found in your ward.');
}

if ($complaint['status'] !== 'resolved') {
    exit('Only resolved complaints can be verified.');
}

/*
|--------------------------------------------------------------------------
| Handle verification
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Session validation failed. Please refresh the page.';
    }

    $action = trim($_POST['action'] ?? '');
    $verificationNote = trim($_POST['verification_note'] ?? '');

    if (!in_array($action, ['close', 'return'], true)) {
        $errors[] = 'Please select a valid verification action.';
    }

    if ($verificationNote === '') {
        $errors[] = 'Please provide a verification note.';
    }

    if (strlen($verificationNote) > 1000) {
        $errors[] = 'Verification note cannot exceed 1000 characters.';
    }

    if (empty($errors)) {

        $transactionStarted = false;

        try {
            $conn->begin_transaction();
            $transactionStarted = true;

            // Lock complaint and confirm current status.
            $lockStmt = $conn->prepare(
                "SELECT id, citizen_id, status
                 FROM complaints
                 WHERE id = ? AND ward_id = ?
                 FOR UPDATE"
            );

            $lockStmt->bind_param('ii', $complaintId, $wardId);
            $lockStmt->execute();

            $lockedComplaint = $lockStmt->get_result()->fetch_assoc();
            $lockStmt->close();

            if (!$lockedComplaint || $lockedComplaint['status'] !== 'resolved') {
                throw new Exception('Complaint is no longer awaiting verification.');
            }

            $oldStatus = 'resolved';

            if ($action === 'close') {
                $newStatus = 'closed';
                $notificationTitle = 'Complaint Closed';
                $notificationMessage =
                    'Your complaint ' . $complaint['complaint_number'] .
                    ' has been verified and closed by the ward office.';
                $historyMessage = 'Resolution verified and complaint closed. ';
            } else {
                $newStatus = 'in_progress';
                $notificationTitle = 'Complaint Returned for Further Work';
                $notificationMessage =
                    'Your complaint ' . $complaint['complaint_number'] .
                    ' has been returned to the department for further work.';
                $historyMessage = 'Resolution was not accepted. Complaint returned for further work. ';
            }

            $historyMessage .= $verificationNote;

            // Update complaint status.
            $updateStmt = $conn->prepare(
                "UPDATE complaints
                 SET status = ?, updated_at = NOW()
                 WHERE id = ? AND ward_id = ?"
            );

            $updateStmt->bind_param(
                'sii',
                $newStatus,
                $complaintId,
                $wardId
            );

            $updateStmt->execute();
            $updateStmt->close();

            // Record complaint history.
            $historyStmt = $conn->prepare(
                "INSERT INTO complaint_updates
                    (
                        complaint_id,
                        updated_by,
                        old_status,
                        new_status,
                        update_message,
                        created_at
                    )
                 VALUES (?, ?, ?, ?, ?, NOW())"
            );

            $historyStmt->bind_param(
                'iisss',
                $complaintId,
                $userId,
                $oldStatus,
                $newStatus,
                $historyMessage
            );

            $historyStmt->execute();
            $historyStmt->close();

            // Notify citizen.
            createNotification(
                (int) $lockedComplaint['citizen_id'],
                $notificationTitle,
                $notificationMessage
            );

            // Record audit activity.
            logAudit(
                'verify_resolution',
                'complaint',
                $complaintId,
                'Verification action: ' . $action . '. ' . $verificationNote
            );

            $conn->commit();
            $transactionStarted = false;

            header(
                'Location: complaint-details.php?id=' .
                $complaintId . '&verified=1'
            );
            exit;

        } catch (Throwable $exception) {

            if ($transactionStarted) {
                $conn->rollback();
            }

            error_log(
                'NagarSewa verification error: ' .
                $exception->getMessage()
            );

            $errors[] = 'Unable to process verification. Please try again.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <span class="eyebrow">Ward Management</span>
        <h1>Verify Resolution</h1>
        <p>Review the department's completed work and decide whether to close or return the complaint.</p>
    </div>

    <a
        href="complaint-details.php?id=<?= (int) $complaintId ?>"
        class="btn btn-secondary"
    >
        Back to Complaint
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <strong>Please correct the following:</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="content-grid">

    <section class="card">
        <div class="card-header">
            <div>
                <h2>Complaint Information</h2>
                <p>Review the complaint before making a decision.</p>
            </div>

            <span class="status-badge status-resolved">
                Resolved
            </span>
        </div>

        <div class="detail-list">

            <div class="detail-item">
                <span>Complaint Number</span>
                <strong><?= e($complaint['complaint_number']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Title</span>
                <strong><?= e($complaint['title']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Category</span>
                <strong><?= e($complaint['category_name'] ?? 'Not specified') ?></strong>
            </div>

            <div class="detail-item">
                <span>Location</span>
                <strong><?= e($complaint['location']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Department</span>
                <strong><?= e($complaint['department_name'] ?? 'Not specified') ?></strong>
            </div>

            <div class="detail-item">
                <span>Assigned Staff</span>
                <strong><?= e($complaint['staff_name'] ?? 'Not individually assigned') ?></strong>
            </div>

        </div>

        <div class="description-block">
            <h3>Citizen's Complaint</h3>
            <p><?= nl2br(e($complaint['description'])) ?></p>
        </div>
    </section>

    <section class="card">

        <div class="card-header">
            <div>
                <h2>Resolution Verification</h2>
                <p>Record the ward office's decision.</p>
            </div>
        </div>

        <form
            method="POST"
            action="verify-resolution.php?id=<?= (int) $complaintId ?>"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrfToken()) ?>"
            >

            <div class="form-group">
                <label for="verification_note">
                    Verification Note <span class="required">*</span>
                </label>

                <textarea
                    name="verification_note"
                    id="verification_note"
                    class="form-control"
                    rows="5"
                    maxlength="1000"
                    required
                    placeholder="Describe your verification findings or explain why further work is required..."
                ><?= e($verificationNote) ?></textarea>
            </div>

            <div class="form-group">
                <label for="action">
                    Verification Decision <span class="required">*</span>
                </label>

                <select
                    name="action"
                    id="action"
                    class="form-control"
                    required
                >
                    <option value="">Select an action</option>

                    <option
                        value="close"
                        <?= $action === 'close' ? 'selected' : '' ?>
                    >
                        Accept Resolution and Close Complaint
                    </option>

                    <option
                        value="return"
                        <?= $action === 'return' ? 'selected' : '' ?>
                    >
                        Return to Department for Further Work
                    </option>
                </select>
            </div>

            <div class="form-actions">

                <a
                    href="complaint-details.php?id=<?= (int) $complaintId ?>"
                    class="btn btn-secondary"
                >
                    Cancel
                </a>

                <button
                    type="submit"
                    class="btn btn-primary"
                    data-confirm="Are you sure you want to submit this verification decision?"
                >
                    Submit Verification
                </button>

            </div>

        </form>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>