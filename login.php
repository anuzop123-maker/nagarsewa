
<?php
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirectByRole();
}

$error = '';
$success = '';
$email = '';

if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $success = 'Your citizen account has been created successfully. You can now sign in.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please refresh the page and try again.';

    } else {

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {

            $error = 'Please enter your email address and password.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = 'Please enter a valid email address.';

        } else {

            try {

                $stmt = $conn->prepare("
                    SELECT
                        id,
                        full_name,
                        email,
                        password_hash,
                        role,
                        ward_id,
                        department_id,
                        status
                    FROM users
                    WHERE email = ?
                    LIMIT 1
                ");

                $stmt->bind_param('s', $email);
                $stmt->execute();

                $user = $stmt->get_result()->fetch_assoc();

                $stmt->close();

                if (
                    !$user ||
                    !password_verify($password, $user['password_hash'])
                ) {

                    $error = 'Incorrect email address or password.';

                } elseif ($user['status'] !== 'active') {

                    $error = 'Your account is inactive. Please contact the municipality administrator.';

                } else {

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];

                    $_SESSION['ward_id'] = $user['ward_id'] !== null
                        ? (int) $user['ward_id']
                        : null;

                    $_SESSION['department_id'] = $user['department_id'] !== null
                        ? (int) $user['department_id']
                        : null;

                    logAudit(
                        'user_login',
                        'user',
                        (int) $user['id'],
                        'User logged into NagarSewa.'
                    );

                    redirectByRole();
                }

            } catch (Throwable $exception) {

                error_log(
                    'NagarSewa login error: ' .
                    $exception->getMessage()
                );

                $error = 'Unable to process login. Please try again later.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sign In | NagarSewa</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: #f3f6fa;
            color: #1e293b;
            font-family: Arial, Helvetica, sans-serif;
        }

        .login-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Navigation */

        .login-topbar {
            width: 100%;
            min-height: 76px;
            padding: 12px 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
        }

        .login-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #173b63;
            text-decoration: none;
        }

        .login-brand-mark {
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: #174a78;
            color: #ffffff;
            font-size: 17px;
            font-weight: 800;
        }

        .login-brand-name {
            margin: 0;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        .login-brand-subtitle {
            display: block;
            margin-top: 3px;
            color: #64748b;
            font-size: 12px;
        }

        .login-nav {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .login-nav a {
            color: #475569;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .login-nav a:hover {
            color: #174a78;
        }

        .login-nav .login-register-link {
            padding: 11px 19px;
            border: 1px solid #174a78;
            border-radius: 7px;
            color: #174a78;
        }

        .login-nav .login-register-link:hover {
            background: #174a78;
            color: #ffffff;
        }

        /* Main layout */

        .login-main {
            width: 100%;
            flex: 1;
            padding: 55px 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-layout {
            width: 100%;
            max-width: 1000px;
            min-height: 540px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 12px 35px rgba(15, 35, 60, 0.07);
        }

        /* Information panel */

        .login-information {
            padding: 48px 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: #ffffff;
            background: linear-gradient(145deg, #123b63, #17628a);
        }

        .login-info-label {
            display: inline-block;
            margin-bottom: 20px;
            color: #b9d9ef;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.6px;
        }

        .login-information h1 {
            margin: 0 0 18px;
            font-size: clamp(27px, 3vw, 36px);
            line-height: 1.25;
            letter-spacing: -0.7px;
        }

        .login-information > div > p {
            margin: 0;
            color: #d7e7f3;
            font-size: 15px;
            line-height: 1.8;
        }

        .login-benefits {
            margin: 34px 0 0;
            padding: 0;
            list-style: none;
        }

        .login-benefits li {
            margin-bottom: 19px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            color: #f0f7fc;
            font-size: 14px;
            line-height: 1.6;
        }

        .login-benefit-icon {
            width: 23px;
            height: 23px;
            flex: 0 0 23px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.16);
            font-size: 13px;
        }

        .login-info-footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            color: #c6dceb;
            font-size: 12px;
            line-height: 1.7;
        }

        /* Login form */

        .login-form-panel {
            padding: 55px 45px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-heading {
            margin-bottom: 30px;
        }

        .login-eyebrow {
            display: inline-block;
            margin-bottom: 11px;
            color: #17628a;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.4px;
        }

        .login-heading h2 {
            margin: 0 0 10px;
            color: #172b43;
            font-size: 29px;
            letter-spacing: -0.5px;
        }

        .login-heading p {
            margin: 0;
            color: #64748b;
            font-size: 14px;
            line-height: 1.7;
        }

        .login-message {
            margin-bottom: 22px;
            padding: 14px 16px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.6;
        }

        .login-error {
            border: 1px solid #fecaca;
            background: #fef2f2;
            color: #991b1b;
        }

        .login-success {
            border: 1px solid #bbf7d0;
            background: #f0fdf4;
            color: #166534;
        }

        .login-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .login-field label {
            display: block;
            margin-bottom: 9px;
            color: #334155;
            font-size: 13px;
            font-weight: 700;
        }

        .login-field input {
            width: 100%;
            min-height: 47px;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            outline: none;
            background: #ffffff;
            color: #1e293b;
            font-family: inherit;
            font-size: 14px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .login-field input::placeholder {
            color: #94a3b8;
        }

        .login-field input:focus {
            border-color: #2874a6;
            box-shadow: 0 0 0 3px rgba(40, 116, 166, 0.12);
        }

        .login-submit {
            width: 100%;
            min-height: 48px;
            margin-top: 5px;
            border: 0;
            border-radius: 7px;
            background: #174a78;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .login-submit:hover {
            background: #10395e;
        }

        .login-register-note {
            margin: 27px 0 0;
            padding-top: 22px;
            border-top: 1px solid #e2e8f0;
            color: #64748b;
            text-align: center;
            font-size: 13px;
            line-height: 1.7;
        }

        .login-register-note a {
            color: #17628a;
            font-weight: 700;
            text-decoration: none;
        }

        .login-register-note a:hover {
            text-decoration: underline;
        }

        .login-footer {
            padding: 18px 20px;
            border-top: 1px solid #e2e8f0;
            background: #ffffff;
            color: #64748b;
            text-align: center;
            font-size: 12px;
        }

        a:focus-visible,
        button:focus-visible {
            outline: 3px solid #60a5fa;
            outline-offset: 3px;
        }

        /* Responsive */

        @media (max-width: 800px) {
            .login-main {
                padding: 35px 18px;
            }

            .login-layout {
                max-width: 580px;
                grid-template-columns: 1fr;
            }

            .login-information {
                padding: 35px 30px;
            }

            .login-information h1 {
                font-size: 29px;
            }

            .login-benefits {
                margin-top: 24px;
            }

            .login-info-footer {
                margin-top: 25px;
            }

            .login-form-panel {
                padding: 40px 32px;
            }
        }

        @media (max-width: 520px) {
            .login-topbar {
                padding: 12px 17px;
                align-items: center;
            }

            .login-brand-name {
                font-size: 18px;
            }

            .login-nav {
                gap: 10px;
            }

            .login-nav a {
                font-size: 12px;
            }

            .login-nav .login-register-link {
                padding: 9px 11px;
            }

            .login-main {
                padding: 20px 12px 30px;
            }

            .login-information {
                padding: 27px 22px;
            }

            .login-form-panel {
                padding: 32px 22px;
            }

            .login-heading h2 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

<div class="login-page">

    <header class="login-topbar">

        <a href="<?= e(APP_URL) ?>/index.php" class="login-brand">
            <div class="login-brand-mark">NS</div>

            <div>
                <p class="login-brand-name">NagarSewa</p>
                <span class="login-brand-subtitle">
                    Godawari Municipality
                </span>
            </div>
        </a>

        <nav class="login-nav" aria-label="Main navigation">
            <a href="<?= e(APP_URL) ?>/index.php">Home</a>

            <a
                href="<?= e(APP_URL) ?>/citizen/register.php"
                class="login-register-link"
            >
                Register
            </a>
        </nav>

    </header>

    <main class="login-main">

        <div class="login-layout">

            <section class="login-information">

                <div>
                    <span class="login-info-label">
                        MUNICIPAL DIGITAL SERVICES
                    </span>

                    <h1>Welcome to NagarSewa.</h1>

                    <p>
                        A digital platform connecting citizens,
                        ward offices, and municipal departments
                        to improve public services.
                    </p>

                    <ul class="login-benefits">

                        <li>
                            <span class="login-benefit-icon">✓</span>
                            <span>
                                Submit and manage municipal complaints.
                            </span>
                        </li>

                        <li>
                            <span class="login-benefit-icon">✓</span>
                            <span>
                                Follow complaint progress and updates.
                            </span>
                        </li>

                        <li>
                            <span class="login-benefit-icon">✓</span>
                            <span>
                                Support transparent municipal service delivery.
                            </span>
                        </li>

                    </ul>
                </div>

                <div class="login-info-footer">
                    Digital Citizen Complaint Management System<br>
                    <?= e(MUNICIPALITY_NAME) ?>,
                    <?= e(MUNICIPALITY_DISTRICT) ?>, Nepal
                </div>

            </section>

            <section class="login-form-panel">

                <div class="login-heading">

                    <span class="login-eyebrow">
                        SECURE ACCOUNT ACCESS
                    </span>

                    <h2>Sign in</h2>

                    <p>
                        Enter your account credentials to continue
                        to your NagarSewa dashboard.
                    </p>

                </div>

                <?php if ($error !== ''): ?>
                    <div class="login-message login-error" role="alert">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success !== ''): ?>
                    <div class="login-message login-success" role="status">
                        <?= e($success) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="login-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrfToken()) ?>"
                    >

                    <div class="login-field">

                        <label for="email">Email Address</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email address"
                            value="<?= e($email) ?>"
                            maxlength="150"
                            autocomplete="username"
                            required
                        >

                    </div>

                    <div class="login-field">

                        <label for="password">Password</label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >

                    </div>

                    <button type="submit" class="login-submit">
                        Sign In to NagarSewa
                    </button>

                </form>

                <p class="login-register-note">
                    Don't have a citizen account?
                    <a href="<?= e(APP_URL) ?>/citizen/register.php">
                        Create an account
                    </a>
                </p>

            </section>

        </div>

    </main>

    <footer class="login-footer">
        © <?= date('Y') ?> NagarSewa ·
        <?= e(MUNICIPALITY_NAME) ?> · All rights reserved.
    </footer>

</div>

</body>
</html>
