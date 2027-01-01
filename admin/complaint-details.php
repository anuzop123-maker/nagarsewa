<?php
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$pageTitle = 'Complaint Details';
$activePage = 'complaints';

$complaintIdValue = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$complaintId = is_int($complaintIdValue) ? $complaintIdValue : 0;

if ($complaintId <= 0) {
    header('Location: complaints.php');
    exit;
}

$stmt = $conn->prepare("
    SELECT
        c.*,
        u.full_name AS citizen_name,
        u.email AS citizen_email,
        u.phone AS citizen_phone,
        w.ward_number,
        w.ward_name,
        cc.category_name
    FROM complaints c
    INNER JOIN users u ON c.citizen_id = u.id
    INNER JOIN wards w ON c.ward_id = w.id
    INNER JOIN complaint_categories cc ON c.category_id = cc.id
    WHERE c.id = ?
    LIMIT 1
");

$stmt->bind_param('i', $complaintId);
$stmt->execute();

$complaint = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$complaint) {
    header('Location: complaints.php');
    exit;
}

// Assignment history
$assignmentStmt = $conn->prepare("
    SELECT
        ca.id,
        ca.assignment_note,
        ca.assigned_at,
        d.department_name,
        assigned_user.full_name AS assigned_staff,
        assigning_user.full_name AS assigning_user
    FROM complaint_assignments ca
    INNER JOIN departments d ON ca.department_id = d.id
    LEFT JOIN users assigned_user ON ca.assigned_to = assigned_user.id
    LEFT JOIN users assigning_user ON ca.assigned_by = assigning_user.id
    WHERE ca.complaint_id = ?
    ORDER BY ca.assigned_at DESC
");

$assignmentStmt->bind_param('i', $complaintId);
$assignmentStmt->execute();
$assignments = $assignmentStmt->get_result();

// Progress history
$updateStmt = $conn->prepare("
    SELECT
        cu.old_status,
        cu.new_status,
        cu.update_message,
        cu.image_path,
        cu.created_at,
        u.full_name AS updated_by
    FROM complaint_updates cu
    LEFT JOIN users u ON cu.updated_by = u.id
    WHERE cu.complaint_id = ?
    ORDER BY cu.created_at DESC
");

$updateStmt->bind_param('i', $complaintId);
$updateStmt->execute();
$updates = $updateStmt->get_result();

// Feedback
$feedbackStmt = $conn->prepare("
    SELECT
        f.rating,
        f.comment,
        f.created_at,
        u.full_name AS citizen_name
    FROM feedback f
    INNER JOIN users u ON f.citizen_id = u.id
    WHERE f.complaint_id = ?
    LIMIT 1
");

$feedbackStmt->bind_param('i', $complaintId);
$feedbackStmt->execute();
$feedback = $feedbackStmt->get_result()->fetch_assoc();

require_once __DIR__ . '/../includes/header.php';
?>

<section class="content-section">

    <div class="section-heading">
        <div>
            <h2>Complaint Information</h2>
            <p>
                Complaint number:
                <strong><?php echo e($complaint['complaint_number']); ?></strong>
            </p>
        </div>

        <a href="complaints.php" class="btn btn-secondary">
            Back to Complaints
        </a>
    </div>

    <div class="detail-grid">

        <div class="card">

            <h3>Complaint Details</h3>

            <p>
                <strong>Title:</strong>
                <?php echo e($complaint['title']); ?>
            </p>

            <p>
                <strong>Category:</strong>
                <?php echo e($complaint['category_name']); ?>
            </p>

            <p>
                <strong>Description:</strong><br>
                <?php echo nl2br(e($complaint['description'])); ?>
            </p>

            <p>
                <strong>Location:</strong>
                <?php echo e($complaint['location']); ?>
            </p>

            <p>
                <strong>Ward:</strong>
                <?php
                echo 'Ward ' . (int) $complaint['ward_number'] .
                     ' - ' . e($complaint['ward_name']);
                ?>
            </p>

            <p>
                <strong>Priority:</strong>
                <?php echo e(ucfirst($complaint['priority'])); ?>
            </p>

            <p>
                <strong>Status:</strong>

                <span class="status-badge status-<?php
                    echo e($complaint['status']);
                ?>">
                    <?php
                    echo e(
                        ucwords(
                            str_replace('_', ' ', $complaint['status'])
                        )
                    );
                    ?>
                </span>
            </p>

            <p>
                <strong>Submitted:</strong>
                <?php
                echo e(
                    date(
                        'd M Y, h:i A',
                        strtotime($complaint['created_at'])
                    )
                );
                ?>
            </p>

            <?php if (!empty($complaint['image_path'])): ?>
                <p>
                    <strong>Attached Image:</strong>
                </p>

                <a
                    href="<?php echo e(APP_URL . '/' . ltrim($complaint['image_path'], '/')); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    View Complaint Image
                </a>
            <?php endif; ?>

        </div>

        <div class="card">

            <h3>Citizen Information</h3>

            <p>
                <strong>Name:</strong>
                <?php echo e($complaint['citizen_name']); ?>
            </p>

            <p>
                <strong>Email:</strong>
                <?php echo e($complaint['citizen_email']); ?>
            </p>

            <p>
                <strong>Phone:</strong>
                <?php echo e($complaint['citizen_phone']); ?>
            </p>

        </div>

    </div>

</section>

<section class="content-section">

    <div class="section-heading">
        <h2>Department Assignment History</h2>
    </div>

    <?php if ($assignments->num_rows > 0): ?>

        <div class="table-responsive">
            <table class="data-table">

                <thead>
                    <tr>
                        <th>Department</th>
                        <th>Assigned Staff</th>
                        <th>Assigned By</th>
                        <th>Assignment Note</th>
                        <th>Date</th>
                    </tr>
                </thead>

                <tbody>

                    <?php while ($assignment = $assignments->fetch_assoc()): ?>

                        <tr>
                            <td>
                                <?php echo e($assignment['department_name']); ?>
                            </td>

                            <td>
                                <?php
                                echo e(
                                    $assignment['assigned_staff'] ??
                                    'Not assigned yet'
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo e(
                                    $assignment['assigning_user'] ??
                                    'Unavailable'
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo e(
                                    $assignment['assignment_note'] ??
                                    'No note'
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo e(
                                    date(
                                        'd M Y, h:i A',
                                        strtotime($assignment['assigned_at'])
                                    )
                                );
                                ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                </tbody>

            </table>
        </div>

    <?php else: ?>

        <div class="empty-state">
            <p>This complaint has not been assigned to a department yet.</p>
        </div>

    <?php endif; ?>

</section>

<section class="content-section">

    <div class="section-heading">
        <h2>Complaint Progress Timeline</h2>
    </div>

    <?php if ($updates->num_rows > 0): ?>

        <div class="timeline">

            <?php while ($update = $updates->fetch_assoc()): ?>

                <div class="timeline-item">

                    <div class="timeline-content">

                        <h3>
                            <?php
                            echo e(
                                ucwords(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $update['new_status'] ?? 'Update'
                                    )
                                )
                            );
                            ?>
                        </h3>

                        <p>
                            <?php
                            echo e(
                                $update['update_message'] ??
                                'No additional message.'
                            );
                            ?>
                        </p>

                        <small>
                            Updated by:
                            <?php echo e($update['updated_by'] ?? 'Unknown'); ?>
                        </small>

                        <br>

                        <small>
                            <?php
                            echo e(
                                date(
                                    'd M Y, h:i A',
                                    strtotime($update['created_at'])
                                )
                            );
                            ?>
                        </small>

                        <?php if (!empty($update['image_path'])): ?>
                            <p>
                                <a
                                    href="<?php echo e(APP_URL . '/' . ltrim($update['image_path'], '/')); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    View Progress Image
                                </a>
                            </p>
                        <?php endif; ?>

                    </div>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">
            <p>No progress updates have been recorded.</p>
        </div>

    <?php endif; ?>

</section>

<section class="content-section">

    <div class="section-heading">
        <h2>Citizen Feedback</h2>
    </div>

    <?php if ($feedback): ?>

        <div class="card">

            <p>
                <strong>Rating:</strong>
                <?php echo (int) $feedback['rating']; ?> / 5
            </p>

            <p>
                <strong>Comment:</strong>
                <?php
                echo e(
                    $feedback['comment'] !== null &&
                    $feedback['comment'] !== ''
                        ? $feedback['comment']
                        : 'No comment provided.'
                );
                ?>
            </p>

            <p>
                <strong>Submitted:</strong>
                <?php
                echo e(
                    date(
                        'd M Y, h:i A',
                        strtotime($feedback['created_at'])
                    )
                );
                ?>
            </p>

        </div>

    <?php else: ?>

        <div class="empty-state">
            <p>No citizen feedback has been submitted yet.</p>
        </div>

    <?php endif; ?>

</section>

<?php
$assignmentStmt->close();
$updateStmt->close();
$feedbackStmt->close();

require_once __DIR__ . '/../includes/footer.php';
?>