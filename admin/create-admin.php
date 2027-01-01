<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Create Administrator';
$activePage = '';

$error = '';
$success = '';
$adminExists = false;

/*
|--------------------------------------------------------------------------
| Check existing administrator
|--------------------------------------------------------------------------
*/

try {
    $checkStmt = $conn->prepare("
        SELECT id
        FROM users
        WHERE role = 'admin'
        LIMIT 1
    ");

    $checkStmt->execute();

    $adminExists = $checkStmt->get_result()->num_rows > 0;

    $checkStmt->close();

} catch (Throwable $exception) {

    error_log(
        'NagarSewa admin check error: ' .
        $exception->getMessage()
    );

    $error = 'Unable to check administrator account.';
}

/*
|--------------------------------------------------------------------------
| Create initial administrator
|--------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    !$adminExists &&
    $error === ''
) {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please refresh the page.';

    } else {

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));

        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        /*
        |--------------------------------------------------------------------------
        | Validate form
        |--------------------------------------------------------------------------
        */

        if (
            $fullName === '' ||
            $email === '' ||
            $phone === '' ||
            $address === '' ||
            $password === '' ||
            $confirmPassword === ''
        ) {

            $error = 'Please complete all fields.';

        } elseif (strlen($fullName) > 150) {

            $error = 'Full name cannot exceed 150 characters.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = 'Please enter a valid email address.';

        } elseif (strlen($email) > 150) {

            $error = 'Email address cannot exceed 150 characters.';

        } elseif (strlen($phone) > 20) {

            $error = 'Phone number cannot exceed 20 characters.';

        } elseif (strlen($address) > 255) {

            $error = 'Address cannot exceed 255 characters.';

        } elseif (strlen($password) < 8) {

            $error = 'Password must contain at least 8 characters.';

        } elseif ($password !== $confirmPassword) {

            $error = 'Passwords do not match.';

        } else {

            $transactionStarted = false;

            try {

                /*
                |--------------------------------------------------------------------------
                | Lock users table against concurrent initial setup
                |--------------------------------------------------------------------------
                | MySQL table-level write locking prevents two setup
                | requests from creating administrators simultaneously.
                |--------------------------------------------------------------------------
                */

                $conn->query("LOCK TABLES users WRITE");

                try {

                    $checkStmt = $conn->prepare("
                        SELECT id
                        FROM users
                        WHERE role = 'admin'
                        LIMIT 1
                    ");

                    $checkStmt->execute();

                    $adminExists = $checkStmt->get_result()->num_rows > 0;

                    $checkStmt->close();

                    if ($adminExists) {
                        throw new RuntimeException(
                            'An administrator account already exists.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Check duplicate email
                    |--------------------------------------------------------------------------
                    */

                    $duplicateStmt = $conn->prepare("
                        SELECT id
                        FROM users
                        WHERE email = ?
                        LIMIT 1
                    ");

                    $duplicateStmt->bind_param('s', $email);
                    $duplicateStmt->execute();

                    $emailExists =
                        $duplicateStmt->get_result()->num_rows > 0;

                    $duplicateStmt->close();

                    if ($emailExists) {
                        throw new RuntimeException(
                            'This email address is already registered.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Secure password
                    |--------------------------------------------------------------------------
                    */

                    $passwordHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    if ($passwordHash === false) {
                        throw new RuntimeException(
                            'Unable to secure the password.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Insert administrator
                    |--------------------------------------------------------------------------
                    */

                    $role = 'admin';
                    $status = 'active';

                    $insertStmt = $conn->prepare("
                        INSERT INTO users (
                            full_name,
                            email,
                            phone,
                            password_hash,
                            role,
                            address,
                            status,
                            ward_id,
                            department_id
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, NULL, NULL)
                    ");

                    $insertStmt->bind_param(
                        'sssssss',
                        $fullName,
                        $email,
                        $phone,
                        $passwordHash,
                        $role,
                        $address,
                        $status
                    );

                    $insertStmt->execute();

                    $adminId = (int) $conn->insert_id;

                    $insertStmt->close();

                    /*
                    |--------------------------------------------------------------------------
                    | Release lock before audit helper
                    |--------------------------------------------------------------------------
                    */

                    $conn->query("UNLOCK TABLES");

                    /*
                    |--------------------------------------------------------------------------
                    | Audit log
                    |--------------------------------------------------------------------------
                    | logAudit accepts exactly four arguments.
                    |--------------------------------------------------------------------------
                    */

                    logAudit(
                        'create_administrator',
                        'user',
                        $adminId,
                        'Initial administrator account created.'
                    );

                    $adminExists = true;

                    $success =
                        'Administrator account created successfully. You can now log in.';

                } finally {

                    /*
                    | Always release the table lock.
                    */

                    try {
                        $conn->query("UNLOCK TABLES");
                    } catch (Throwable $unlockError) {
                        error_log(
                            'NagarSewa admin table unlock error: ' .
                            $unlockError->getMessage()
                        );
                    }
                }

            } catch (Throwable $exception) {

                error_log(
                    'NagarSewa administrator creation error: ' .
                    $exception->getMessage()
                );

                if ($exception instanceof RuntimeException) {

                    $error = $exception->getMessage();

                } else {

                    $error = 'Unable to create administrator account. Please try again.';
                }
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| Page layout
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../includes/header.php';
?>

<section class="content-section">

    <div class="card">

        <div class="card-header">

            <h2>Create Administrator Account</h2>

            <p>
                Set up the initial administrator account for NagarSewa.
            </p>

        </div>

        <?php if ($error !== ''): ?>

            <div class="alert alert-error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <?php if ($success !== ''): ?>

            <div class="alert alert-success">
                <?= e($success) ?>
            </div>

            <a
                href="<?= e(APP_URL) ?>/login.php"
                class="btn btn-primary"
            >
                Go to Login
            </a>

        <?php elseif ($adminExists): ?>

            <div class="alert alert-info">

                An administrator account already exists.

                Please log in using your administrator credentials.

            </div>

            <a
                href="<?= e(APP_URL) ?>/login.php"
                class="btn btn-primary"
            >
                Go to Login
            </a>

        <?php else: ?>

            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(csrfToken()) ?>"
                >

                <div class="form-group">

                    <label for="full_name">
                        Full Name
                    </label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        class="form-control"
                        value="<?= e($_POST['full_name'] ?? '') ?>"
                        maxlength="150"
                        autocomplete="name"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="email">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        value="<?= e($_POST['email'] ?? '') ?>"
                        maxlength="150"
                        autocomplete="email"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="phone">
                        Phone Number
                    </label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        class="form-control"
                        value="<?= e($_POST['phone'] ?? '') ?>"
                        maxlength="20"
                        autocomplete="tel"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="address">
                        Address
                    </label>

                    <input
                        type="text"
                        id="address"
                        name="address"
                        class="form-control"
                        value="<?= e($_POST['address'] ?? '') ?>"
                        maxlength="255"
                        autocomplete="street-address"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="password">
                        Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="confirm_password">
                        Confirm Password
                    </label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        class="form-control"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                </div>

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Create Administrator
                </button>

            </form>

        <?php endif; ?>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>