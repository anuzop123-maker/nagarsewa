<?php
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$pageTitle = 'Create User';
$activePage = 'users';

$error = '';
$success = '';

$wards = $conn->query("
    SELECT id, ward_number, ward_name
    FROM wards
    WHERE is_active = 1
    ORDER BY ward_number
");

$departments = $conn->query("
    SELECT id, department_name
    FROM departments
    WHERE is_active = 1
    ORDER BY department_name
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please refresh the page.';

    } else {

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));
        $role = trim((string) ($_POST['role'] ?? ''));

        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        $wardId = filter_input(
            INPUT_POST,
            'ward_id',
            FILTER_VALIDATE_INT
        );

        $departmentId = filter_input(
            INPUT_POST,
            'department_id',
            FILTER_VALIDATE_INT
        );

        $wardId = is_int($wardId) ? $wardId : 0;
        $departmentId = is_int($departmentId) ? $departmentId : 0;

        if (
            $fullName === '' ||
            $email === '' ||
            $phone === '' ||
            $address === '' ||
            $password === '' ||
            $confirmPassword === ''
        ) {

            $error = 'Please complete all required fields.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = 'Please enter a valid email address.';

        } elseif (strlen($password) < 8) {

            $error = 'Password must contain at least 8 characters.';

        } elseif ($password !== $confirmPassword) {

            $error = 'Passwords do not match.';

        } elseif (!in_array($role, ['ward_officer', 'department_staff'], true)) {

            $error = 'Please select a valid user role.';

        } elseif ($role === 'ward_officer' && $wardId <= 0) {

            $error = 'Please select a ward for the ward officer.';

        } elseif ($role === 'department_staff' && $departmentId <= 0) {

            $error = 'Please select a department for the staff member.';

        } else {

            $transactionStarted = false;

            try {

                $conn->begin_transaction();
                $transactionStarted = true;

                $duplicateStmt = $conn->prepare("
                    SELECT id
                    FROM users
                    WHERE email = ?
                    LIMIT 1
                ");

                $duplicateStmt->bind_param('s', $email);
                $duplicateStmt->execute();

                $emailExists = $duplicateStmt
                    ->get_result()
                    ->num_rows > 0;

                $duplicateStmt->close();

                if ($emailExists) {
                    throw new RuntimeException(
                        'This email address is already registered.'
                    );
                }

                if ($role === 'ward_officer') {

                    $checkStmt = $conn->prepare("
                        SELECT id
                        FROM wards
                        WHERE id = ?
                          AND is_active = 1
                    ");

                    $checkStmt->bind_param('i', $wardId);
                    $checkStmt->execute();

                    if ($checkStmt->get_result()->num_rows === 0) {
                        $checkStmt->close();

                        throw new RuntimeException(
                            'Selected ward is invalid.'
                        );
                    }

                    $checkStmt->close();

                    $wardValue = $wardId;
                    $departmentValue = null;

                } else {

                    $checkStmt = $conn->prepare("
                        SELECT id
                        FROM departments
                        WHERE id = ?
                          AND is_active = 1
                    ");

                    $checkStmt->bind_param('i', $departmentId);
                    $checkStmt->execute();

                    if ($checkStmt->get_result()->num_rows === 0) {
                        $checkStmt->close();

                        throw new RuntimeException(
                            'Selected department is invalid.'
                        );
                    }

                    $checkStmt->close();

                    $wardValue = null;
                    $departmentValue = $departmentId;
                }

                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                if ($passwordHash === false) {
                    throw new RuntimeException(
                        'Unable to secure the password.'
                    );
                }

                $status = 'active';

                $insertStmt = $conn->prepare("
                    INSERT INTO users (
                        full_name,
                        email,
                        phone,
                        password_hash,
                        role,
                        ward_id,
                        department_id,
                        address,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $insertStmt->bind_param(
                    'sssssiiss',
                    $fullName,
                    $email,
                    $phone,
                    $passwordHash,
                    $role,
                    $wardValue,
                    $departmentValue,
                    $address,
                    $status
                );

                $insertStmt->execute();

                $newUserId = (int) $conn->insert_id;

                $insertStmt->close();

                logAudit(
                    'create_user',
                    'user',
                    $newUserId,
                    'Created account with role: ' . $role,
                    (int) $_SESSION['user_id']
                );

                $conn->commit();
                $transactionStarted = false;

                $success = 'User account created successfully.';

            } catch (Throwable $exception) {

                if ($transactionStarted) {
                    try {
                        $conn->rollback();
                    } catch (Throwable $rollbackError) {
                        error_log(
                            'NagarSewa rollback error: ' .
                            $rollbackError->getMessage()
                        );
                    }
                }

                error_log(
                    'NagarSewa create user error: ' .
                    $exception->getMessage()
                );

                $error = $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Unable to create user. Please check the database.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="content-section">

    <div class="card">

        <h2>Create Staff Account</h2>

        <p>
            Create login accounts for ward officers and department staff.
        </p>

        <?php if ($error !== ''): ?>

            <div class="alert alert-error">
                <?php echo e($error); ?>
            </div>

        <?php endif; ?>

        <?php if ($success !== ''): ?>

            <div class="alert alert-success">
                <?php echo e($success); ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo e(csrfToken()); ?>"
            >

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    class="form-control"
                    maxlength="150"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    maxlength="150"
                    required
                >
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    class="form-control"
                    maxlength="20"
                    required
                >
            </div>

            <div class="form-group">
                <label for="address">Address</label>
                <input
                    type="text"
                    id="address"
                    name="address"
                    class="form-control"
                    maxlength="255"
                    required
                >
            </div>

            <div class="form-group">
                <label for="role">Account Role</label>
                <select
                    id="role"
                    name="role"
                    class="form-control"
                    required
                >
                    <option value="">Select Role</option>
                    <option value="ward_officer">Ward Officer</option>
                    <option value="department_staff">Department Staff</option>
                </select>
            </div>

            <div class="form-group" id="ward-group">
                <label for="ward_id">Assigned Ward</label>

                <select
                    id="ward_id"
                    name="ward_id"
                    class="form-control"
                >
                    <option value="">Select Ward</option>

                    <?php while ($ward = $wards->fetch_assoc()): ?>
                        <option value="<?php echo (int) $ward['id']; ?>">
                            Ward <?php echo (int) $ward['ward_number']; ?>
                            - <?php echo e($ward['ward_name']); ?>
                        </option>
                    <?php endwhile; ?>

                </select>
            </div>

            <div class="form-group" id="department-group">
                <label for="department_id">Assigned Department</label>

                <select
                    id="department_id"
                    name="department_id"
                    class="form-control"
                >
                    <option value="">Select Department</option>

                    <?php while ($department = $departments->fetch_assoc()): ?>
                        <option value="<?php echo (int) $department['id']; ?>">
                            <?php echo e($department['department_name']); ?>
                        </option>
                    <?php endwhile; ?>

                </select>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    minlength="8"
                    required
                >
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    class="form-control"
                    minlength="8"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary">
                Create User Account
            </button>

            <a
                href="<?php echo e(APP_URL); ?>/admin/users.php"
                class="btn btn-secondary"
            >
                Back to Users
            </a>

        </form>

    </div>

</section>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const roleSelect = document.getElementById('role');
    const wardGroup = document.getElementById('ward-group');
    const departmentGroup = document.getElementById('department-group');

    const wardSelect = document.getElementById('ward_id');
    const departmentSelect = document.getElementById('department_id');

    function updateRoleFields() {

        const role = roleSelect.value;

        wardGroup.hidden = role !== 'ward_officer';
        departmentGroup.hidden = role !== 'department_staff';

        wardSelect.required = role === 'ward_officer';
        departmentSelect.required = role === 'department_staff';
    }

    roleSelect.addEventListener('change', updateRoleFields);

    updateRoleFields();
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>