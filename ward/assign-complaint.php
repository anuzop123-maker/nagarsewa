<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('ward_officer');

/*
|--------------------------------------------------------------------------
| Initialize session information
|--------------------------------------------------------------------------
*/

$wardId = (int) ($_SESSION['ward_id'] ?? 0);
$assignedBy = (int) ($_SESSION['user_id'] ?? 0);

$complaintId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (
    $wardId <= 0 ||
    $assignedBy <= 0 ||
    $complaintId === false ||
    $complaintId === null ||
    $complaintId <= 0
) {
    http_response_code(400);
    exit('Invalid complaint or user information.');
}

$errors = [];
$selectedDepartment = 0;
$selectedStaff = 0;
$assignmentNote = '';

/*
|--------------------------------------------------------------------------
| Fetch complaint
|--------------------------------------------------------------------------
*/

$complaintStmt = $conn->prepare(
    "SELECT
        c.id,
        c.complaint_number,
        c.title,
        c.description,
        c.location,
        c.status,
        c.priority,
        c.ward_id,
        c.citizen_id,
        cc.category_name
     FROM complaints c
     LEFT JOIN complaint_categories cc
        ON cc.id = c.category_id
     WHERE c.id = ? AND c.ward_id = ?
     LIMIT 1"
);

$complaintStmt->bind_param('ii', $complaintId, $wardId);
$complaintStmt->execute();

$complaint = $complaintStmt->get_result()->fetch_assoc();
$complaintStmt->close();

if (!$complaint) {
    http_response_code(404);
    exit('Complaint not found in your ward.');
}

$allowedStatuses = ['submitted', 'under_review', 'assigned'];

if (!in_array($complaint['status'], $allowedStatuses, true)) {
    exit('This complaint cannot be assigned in its current status.');
}

/*
|--------------------------------------------------------------------------
| Fetch departments
|--------------------------------------------------------------------------
*/

$departments = [];

$departmentResult = $conn->query(
    "SELECT id, department_name
     FROM departments
     ORDER BY department_name ASC"
);

while ($departmentRow = $departmentResult->fetch_assoc()) {
    $departments[] = $departmentRow;
}

/*
|--------------------------------------------------------------------------
| Function to fetch department staff
|--------------------------------------------------------------------------
*/

function loadDepartmentStaff(mysqli $conn, int $departmentId): array
{
    $members = [];

    if ($departmentId <= 0) {
        return $members;
    }

    $stmt = $conn->prepare(
        "SELECT id, full_name
         FROM users
         WHERE role = 'department_staff'
           AND department_id = ?
           AND status = 'active'
         ORDER BY full_name ASC"
    );

    $stmt->bind_param('i', $departmentId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($member = $result->fetch_assoc()) {
        $members[] = $member;
    }

    $stmt->close();

    return $members;
}

$staffMembers = [];

/*
|--------------------------------------------------------------------------
| Handle complaint assignment
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Session validation failed. Please refresh and try again.';
    }

    $departmentInput = filter_var(
        $_POST['department_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $staffInput = trim($_POST['assigned_to'] ?? '');
    $assignmentNote = trim($_POST['assignment_note'] ?? '');

    $selectedStaff = 0;

    /*
    |--------------------------------------------------------------------------
    | Validate department
    |--------------------------------------------------------------------------
    */

    if (
        $departmentInput === false ||
        $departmentInput === null ||
        $departmentInput <= 0
    ) {
        $errors[] = 'Please select a valid department.';
    } else {
        $selectedDepartment = (int) $departmentInput;

        $departmentCheck = $conn->prepare(
            "SELECT id
             FROM departments
             WHERE id = ?
             LIMIT 1"
        );

        $departmentCheck->bind_param('i', $selectedDepartment);
        $departmentCheck->execute();

        $departmentExists = $departmentCheck->get_result()->num_rows > 0;
        $departmentCheck->close();

        if (!$departmentExists) {
            $errors[] = 'The selected department does not exist.';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate staff member
    |--------------------------------------------------------------------------
    */

    if ($staffInput !== '') {

        $staffId = filter_var($staffInput, FILTER_VALIDATE_INT);

        if (
            $staffId === false ||
            $staffId === null ||
            $staffId <= 0
        ) {
            $errors[] = 'Please select a valid staff member.';
        } else {
            $selectedStaff = (int) $staffId;

            $staffCheck = $conn->prepare(
                "SELECT id
                 FROM users
                 WHERE id = ?
                   AND role = 'department_staff'
                   AND department_id = ?
                   AND status = 'active'
                 LIMIT 1"
            );

            $staffCheck->bind_param(
                'ii',
                $selectedStaff,
                $selectedDepartment
            );

            $staffCheck->execute();

            $staffExists = $staffCheck->get_result()->num_rows > 0;
            $staffCheck->close();

            if (!$staffExists) {
                $errors[] = 'The selected staff member is not active in this department.';
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate assignment note
    |--------------------------------------------------------------------------
    */

    if (strlen($assignmentNote) > 1000) {
        $errors[] = 'Assignment note cannot exceed 1000 characters.';
    }

    /*
    |--------------------------------------------------------------------------
    | Save assignment
    |--------------------------------------------------------------------------
    */

    if (empty($errors)) {

        $transactionStarted = false;

        try {

            $conn->begin_transaction();
            $transactionStarted = true;

            // Lock complaint before assignment.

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

            if (
                !$lockedComplaint ||
                !in_array(
                    $lockedComplaint['status'],
                    $allowedStatuses,
                    true
                )
            ) {
                throw new Exception(
                    'Complaint is no longer available for assignment.'
                );
            }

            $oldStatus = $lockedComplaint['status'];
            $newStatus = 'assigned';

            /*
            |--------------------------------------------------------------------------
            | Insert assignment
            |--------------------------------------------------------------------------
            */

            $insertStmt = $conn->prepare(
                "INSERT INTO complaint_assignments
                    (
                        complaint_id,
                        department_id,
                        assigned_to,
                        assigned_by,
                        assignment_note,
                        assigned_at
                    )
                 VALUES (?, ?, ?, ?, ?, NOW())"
            );

            $staffForDatabase = $selectedStaff > 0
                ? $selectedStaff
                : null;

            $insertStmt->bind_param(
                'iiiis',
                $complaintId,
                $selectedDepartment,
                $staffForDatabase,
                $assignedBy,
                $assignmentNote
            );

            $insertStmt->execute();
            $insertStmt->close();

            /*
            |--------------------------------------------------------------------------
            | Update complaint status
            |--------------------------------------------------------------------------
            */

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

            /*
            |--------------------------------------------------------------------------
            | Record complaint history
            |--------------------------------------------------------------------------
            */

            $historyMessage =
                'Complaint forwarded to the selected department.';

            if ($assignmentNote !== '') {
                $historyMessage .= ' Note: ' . $assignmentNote;
            }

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
                $assignedBy,
                $oldStatus,
                $newStatus,
                $historyMessage
            );

            $historyStmt->execute();
            $historyStmt->close();

            /*
            |--------------------------------------------------------------------------
            | Notify department staff
            |--------------------------------------------------------------------------
            */

            if ($selectedStaff > 0) {

                createNotification(
                    $selectedStaff,
                    'New Complaint Assigned',
                    'Complaint ' .
                    $complaint['complaint_number'] .
                    ' has been assigned to you.'
                );

            } else {

                $staffQuery = $conn->prepare(
                    "SELECT id
                     FROM users
                     WHERE role = 'department_staff'
                       AND department_id = ?
                       AND status = 'active'"
                );

                $staffQuery->bind_param(
                    'i',
                    $selectedDepartment
                );

                $staffQuery->execute();

                $staffResult = $staffQuery->get_result();

                while ($staffRow = $staffResult->fetch_assoc()) {

                    createNotification(
                        (int) $staffRow['id'],
                        'New Department Complaint',
                        'Complaint ' .
                        $complaint['complaint_number'] .
                        ' has been forwarded to your department.'
                    );
                }

                $staffQuery->close();
            }

            /*
            |--------------------------------------------------------------------------
            | Notify citizen
            |--------------------------------------------------------------------------
            */

            createNotification(
                (int) $lockedComplaint['citizen_id'],
                'Complaint Forwarded',
                'Your complaint ' .
                $complaint['complaint_number'] .
                ' has been forwarded to the concerned department.'
            );

            /*
            |--------------------------------------------------------------------------
            | Record audit log
            |--------------------------------------------------------------------------
            */

            logAudit(
                'assign_complaint',
                'complaint',
                $complaintId,
                'Complaint forwarded to department ID: ' . $selectedDepartment
            );

            /*
            |--------------------------------------------------------------------------
            | Commit transaction
            |--------------------------------------------------------------------------
            */

            $conn->commit();
            $transactionStarted = false;

            header(
                'Location: complaint-details.php?id=' .
                $complaintId .
                '&assigned=1'
            );

            exit;

        } catch (Throwable $exception) {

            if ($transactionStarted) {
                $conn->rollback();
            }

            error_log(
                'NagarSewa assignment error: ' .
                $exception->getMessage()
            );

            $errors[] = 'Unable to assign this complaint. Please try again.';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Reload staff after validation errors
    |--------------------------------------------------------------------------
    */

    $staffMembers = loadDepartmentStaff(
        $conn,
        $selectedDepartment
    );
}

/*
|--------------------------------------------------------------------------
| Load shared layout
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <span class="eyebrow">Ward Management</span>
        <h1>Assign Complaint</h1>
        <p>Forward this complaint to the appropriate municipal department.</p>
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

    <!-- Complaint information -->

    <section class="card">

        <div class="card-header">
            <div>
                <h2>Complaint Information</h2>
                <p>Review the complaint before forwarding it.</p>
            </div>

            <span class="status-badge status-<?= e(str_replace('_', '-', $complaint['status'])) ?>">
                <?= e(ucwords(str_replace('_', ' ', $complaint['status']))) ?>
            </span>
        </div>

        <div class="detail-list">

            <div class="detail-item">
                <span>Complaint Number</span>
                <strong><?= e($complaint['complaint_number']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Complaint Title</span>
                <strong><?= e($complaint['title']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Category</span>
                <strong>
                    <?= e($complaint['category_name'] ?? 'Not specified') ?>
                </strong>
            </div>

            <div class="detail-item">
                <span>Location</span>
                <strong><?= e($complaint['location']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Priority</span>
                <strong><?= e(ucfirst($complaint['priority'])) ?></strong>
            </div>

        </div>

        <div class="description-block">
            <h3>Description</h3>
            <p><?= nl2br(e($complaint['description'])) ?></p>
        </div>

    </section>

    <!-- Assignment form -->

    <section class="card">

        <div class="card-header">
            <div>
                <h2>Department Assignment</h2>
                <p>Select the department responsible for handling this complaint.</p>
            </div>
        </div>

        <form
            method="POST"
            action="assign-complaint.php?id=<?= (int) $complaintId ?>"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrfToken()) ?>"
            >

            <div class="form-group">

                <label for="department_id">
                    Select Department <span class="required">*</span>
                </label>

                <select
                    name="department_id"
                    id="department_id"
                    class="form-control"
                    required
                >

                    <option value="">Choose a department</option>

                    <?php foreach ($departments as $department): ?>

                        <option
                            value="<?= (int) $department['id'] ?>"
                            <?= $selectedDepartment === (int) $department['id'] ? 'selected' : '' ?>
                        >
                            <?= e($department['department_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group">

                <label for="assigned_to">
                    Assign to Staff Member
                </label>

                <select
                    name="assigned_to"
                    id="assigned_to"
                    class="form-control"
                >

                    <option value="">
                        Leave unassigned for department
                    </option>

                    <?php foreach ($staffMembers as $staff): ?>

                        <option
                            value="<?= (int) $staff['id'] ?>"
                            <?= $selectedStaff === (int) $staff['id'] ? 'selected' : '' ?>
                        >
                            <?= e($staff['full_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <small class="form-hint">
                    You may forward the complaint to the department without selecting an individual staff member.
                </small>

            </div>

            <div class="form-group">

                <label for="assignment_note">
                    Assignment Note
                </label>

                <textarea
                    name="assignment_note"
                    id="assignment_note"
                    class="form-control"
                    rows="4"
                    maxlength="1000"
                    placeholder="Add instructions or relevant information for the department..."
                ><?= e($assignmentNote) ?></textarea>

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
                >
                    Forward Complaint
                </button>

            </div>

        </form>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>