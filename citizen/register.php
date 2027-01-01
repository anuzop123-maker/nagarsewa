
<?php
require_once __DIR__ . '/../includes/auth.php';

if (isset($_SESSION['user_id'])) {
    redirectByRole($_SESSION['role']);
}

$errors = [];
$fullName = '';
$email = '';
$phone = '';
$address = '';
$wardId = '';

$wardsResult = $conn->query("
    SELECT id, ward_number, ward_name
    FROM wards
    WHERE is_active = 1
    ORDER BY ward_number ASC
");

$wards = $wardsResult->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your security token is invalid. Please refresh the page and try again.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $wardId = trim($_POST['ward_id'] ?? '');

        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 100) {
            $errors[] = 'Full name must contain between 3 and 100 characters.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
            $errors[] = 'Please enter a valid phone number.';
        }

        if ($address === '' || mb_strlen($address) > 255) {
            $errors[] = 'Please enter your address (maximum 255 characters).';
        }

        $wardNumber = filter_var($wardId, FILTER_VALIDATE_INT);
        $validWard = false;

        if ($wardNumber !== false && $wardNumber > 0) {
            $wardStmt = $conn->prepare("
                SELECT id
                FROM wards
                WHERE id = ? AND is_active = 1
                LIMIT 1
            ");

            $wardStmt->bind_param('i', $wardNumber);
            $wardStmt->execute();
            $validWard = (bool) $wardStmt->get_result()->fetch_assoc();
            $wardStmt->close();
        }

        if (!$validWard) {
            $errors[] = 'Please select a valid ward.';
        }

        if (strlen($password) < 8) {
            $errors[] = 'Password must contain at least 8 characters.';
        }

        if ($password !== $confirmPassword) {
            $errors[] = 'Password and confirmation password do not match.';
        }

        if (empty($errors)) {
            $emailStmt = $conn->prepare("
                SELECT id
                FROM users
                WHERE email = ?
                LIMIT 1
            ");

            $emailStmt->bind_param('s', $email);
            $emailStmt->execute();

            if ($emailStmt->get_result()->fetch_assoc()) {
                $errors[] = 'An account with this email address already exists.';
            }

            $emailStmt->close();
        }

        if (empty($errors)) {
            try {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $role = 'citizen';

                $conn->begin_transaction();

                $insertStmt = $conn->prepare("
                    INSERT INTO users
                        (full_name, email, phone, password_hash, role, ward_id, address, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
                ");

                $insertStmt->bind_param(
                    'sssssis',
                    $fullName,
                    $email,
                    $phone,
                    $passwordHash,
                    $role,
                    $wardNumber,
                    $address
                );

                $insertStmt->execute();
                $newUserId = (int) $conn->insert_id;
                $insertStmt->close();

                logAudit(
                    'citizen_registered',
                    'user',
                    $newUserId,
                    'New citizen account registered.'
                );

                $conn->commit();

                header('Location: ../login.php?registered=1');
                exit;

            } catch (mysqli_sql_exception $e) {
                try {
                    $conn->rollback();
                } catch (Throwable $rollbackError) {
                    error_log('NagarSewa registration rollback error: ' . $rollbackError->getMessage());
                }

                error_log('NagarSewa registration error: ' . $e->getMessage());
                $errors[] = 'Registration could not be completed. Please try again.';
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

    <title>Citizen Registration | NagarSewa</title>

    <link rel="stylesheet" href="../assets/css/auth.css">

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

        .register-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .register-topbar {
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

        .register-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #173b63;
        }

        .register-brand-mark {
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

        .register-brand-name {
            margin: 0;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        .register-brand-subtitle {
            display: block;
            margin-top: 3px;
            color: #64748b;
            font-size: 12px;
        }

        .register-nav {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .register-nav a {
            color: #475569;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .register-nav a:hover {
            color: #174a78;
        }

        .register-nav .register-login-link {
            padding: 11px 19px;
            border: 1px solid #174a78;
            border-radius: 7px;
            color: #174a78;
        }

        .register-nav .register-login-link:hover {
            background: #174a78;
            color: #ffffff;
        }

        .register-main {
            width: 100%;
            flex: 1;
            padding: 42px 20px 55px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }

        .register-layout {
            width: 100%;
            max-width: 1080px;
            display: grid;
            grid-template-columns: 0.85fr 1.15fr;
            align-items: stretch;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 12px 35px rgba(15, 35, 60, 0.07);
        }

        .register-information {
            padding: 48px 38px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: #ffffff;
            background: linear-gradient(145deg, #123b63, #17628a);
        }

        .register-info-label {
            display: inline-block;
            margin-bottom: 20px;
            color: #b9d9ef;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.6px;
        }

        .register-information h1 {
            margin: 0 0 18px;
            font-size: clamp(27px, 3vw, 36px);
            line-height: 1.25;
            letter-spacing: -0.7px;
        }

        .register-information > div > p {
            margin: 0;
            color: #d7e7f3;
            font-size: 15px;
            line-height: 1.8;
        }

        .register-benefits {
            margin: 34px 0 0;
            padding: 0;
            list-style: none;
        }

        .register-benefits li {
            margin: 0 0 19px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            color: #f0f7fc;
            font-size: 14px;
            line-height: 1.6;
        }

        .register-benefit-icon {
            width: 23px;
            height: 23px;
            flex: 0 0 23px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.16);
            font-size: 13px;
        }

        .register-info-footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            color: #c6dceb;
            font-size: 12px;
            line-height: 1.7;
        }

        .register-form-panel {
            padding: 42px 45px;
        }

        .register-heading {
            margin-bottom: 27px;
        }

        .register-eyebrow {
            display: inline-block;
            margin-bottom: 10px;
            color: #17628a;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.4px;
        }

        .register-heading h2 {
            margin: 0 0 9px;
            color: #172b43;
            font-size: 27px;
            letter-spacing: -0.5px;
        }

        .register-heading p {
            margin: 0;
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
        }

        .register-errors {
            margin-bottom: 22px;
            padding: 14px 17px;
            border: 1px solid #fecaca;
            border-radius: 8px;
            background: #fef2f2;
            color: #991b1b;
            font-size: 13px;
        }

        .register-errors strong {
            display: block;
            margin-bottom: 7px;
        }

        .register-errors ul {
            margin: 0;
            padding-left: 19px;
        }

        .register-errors li {
            margin: 4px 0;
            line-height: 1.5;
        }

        .register-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px 16px;
        }

        .register-field {
            min-width: 0;
        }

        .register-field-full {
            grid-column: 1 / -1;
        }

        .register-field label {
            display: block;
            margin-bottom: 8px;
            color: #334155;
            font-size: 13px;
            font-weight: 700;
        }

        .register-field input,
        .register-field select {
            width: 100%;
            min-height: 45px;
            padding: 11px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            outline: none;
            background: #ffffff;
            color: #1e293b;
            font: inherit;
            font-size: 14px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .register-field input::placeholder {
            color: #94a3b8;
        }

        .register-field input:focus,
        .register-field select:focus {
            border-color: #2874a6;
            box-shadow: 0 0 0 3px rgba(40, 116, 166, 0.12);
        }

        .register-field select {
            cursor: pointer;
        }

        .register-password-note {
            margin-top: 7px;
            color: #64748b;
            font-size: 11px;
            line-height: 1.5;
        }

        .register-submit {
            grid-column: 1 / -1;
            width: 100%;
            min-height: 47px;
            margin-top: 5px;
            border: 0;
            border-radius: 7px;
            background: #174a78;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }

        .register-submit:hover {
            background: #10395e;
        }

        .register-submit:focus-visible,
        .register-nav a:focus-visible {
            outline: 3px solid #60a5fa;
            outline-offset: 3px;
        }

        .register-switch {
            margin: 24px 0 0;
            text-align: center;
            color: #64748b;
            font-size: 13px;
        }

        .register-switch a {
            color: #17628a;
            font-weight: 700;
            text-decoration: none;
        }

        .register-switch a:hover {
            text-decoration: underline;
        }

        .register-footer {
            padding: 18px 20px;
            border-top: 1px solid #e2e8f0;
            background: #ffffff;
            color: #64748b;
            text-align: center;
            font-size: 12px;
        }

        @media (max-width: 800px) {
            .register-layout {
                max-width: 600px;
                grid-template-columns: 1fr;
            }

            .register-information {
                padding: 30px;
            }

            .register-information h1 {
                font-size: 28px;
            }

            .register-benefits {
                margin-top: 23px;
            }

            .register-info-footer {
                margin-top: 25px;
            }

            .register-form-panel {
                padding: 34px 30px;
            }
        }

        @media (max-width: 520px) {
            .register-topbar {
                padding: 12px 17px;
                align-items: flex-start;
            }

            .register-brand-name {
                font-size: 18px;
            }

            .register-nav {
                gap: 10px;
                flex-wrap: wrap;
                justify-content: flex-end;
            }

            .register-nav a {
                font-size: 12px;
            }

            .register-nav .register-login-link {
                padding: 9px 11px;
            }

            .register-main {
                padding: 20px 12px 30px;
            }

            .register-information {
                padding: 25px 22px;
            }

            .register-form-panel {
                padding: 28px 20px;
            }

            .register-form {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .register-field-full,
            .register-submit {
                grid-column: auto;
            }

            .register-heading h2 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

<div class="register-page">

    <header class="register-topbar">
        <a href="../index.php" class="register-brand">
            <div class="register-brand-mark">NS</div>
            <div>
                <p class="register-brand-name">NagarSewa</p>
                <span class="register-brand-subtitle">Godawari Municipality</span>
            </div>
        </a>

        <nav class="register-nav" aria-label="Main navigation">
            <a href="../index.php">Home</a>
            <a href="../login.php" class="register-login-link">Sign In</a>
        </nav>
    </header>

    <main class="register-main">

        <div class="register-layout">

            <section class="register-information">
                <div>
                    <span class="register-info-label">CITIZEN SERVICE PORTAL</span>

                    <h1>Your voice matters in building a better municipality.</h1>

                    <p>
                        NagarSewa connects citizens with municipal services.
                        Register to report local issues and follow the progress
                        of your complaints.
                    </p>

                    <ul class="register-benefits">
                        <li>
                            <span class="register-benefit-icon">✓</span>
                            <span>Submit municipal complaints online.</span>
                        </li>
                        <li>
                            <span class="register-benefit-icon">✓</span>
                            <span>Track complaint status and progress.</span>
                        </li>
                        <li>
                            <span class="register-benefit-icon">✓</span>
                            <span>Receive updates from municipal departments.</span>
                        </li>
                    </ul>
                </div>

                <div class="register-info-footer">
                    Digital Citizen Complaint Management System<br>
                    Godawari Municipality, Lalitpur, Nepal
                </div>
            </section>

            <section class="register-form-panel">

                <div class="register-heading">
                    <span class="register-eyebrow">CITIZEN REGISTRATION</span>
                    <h2>Create your account</h2>
                    <p>
                        Enter your details below to create your NagarSewa
                        citizen account.
                    </p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="register-errors" role="alert">
                        <strong>Please correct the following:</strong>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="register-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrfToken()) ?>"
                    >

                    <div class="register-field register-field-full">
                        <label for="full_name">Full Name</label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            maxlength="100"
                            value="<?= e($fullName) ?>"
                            placeholder="Enter your full name"
                            autocomplete="name"
                            required
                        >
                    </div>

                    <div class="register-field">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            maxlength="150"
                            value="<?= e($email) ?>"
                            placeholder="example@email.com"
                            autocomplete="email"
                            required
                        >
                    </div>

                    <div class="register-field">
                        <label for="phone">Phone Number</label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            maxlength="20"
                            value="<?= e($phone) ?>"
                            placeholder="Enter phone number"
                            autocomplete="tel"
                            required
                        >
                    </div>

                    <div class="register-field register-field-full">
                        <label for="address">Address</label>
                        <input
                            type="text"
                            id="address"
                            name="address"
                            maxlength="255"
                            value="<?= e($address) ?>"
                            placeholder="Enter your residential address"
                            autocomplete="street-address"
                            required
                        >
                    </div>

                    <div class="register-field register-field-full">
                        <label for="ward_id">Municipal Ward</label>
                        <select name="ward_id" id="ward_id" required>
                            <option value="">Select your ward</option>

                            <?php foreach ($wards as $ward): ?>
                                <option
                                    value="<?= (int) $ward['id'] ?>"
                                    <?= (string) $wardId === (string) $ward['id'] ? 'selected' : '' ?>
                                >
                                    Ward <?= (int) $ward['ward_number'] ?>
                                    - <?= e($ward['ward_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="register-field">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            minlength="8"
                            placeholder="Create a password"
                            autocomplete="new-password"
                            required
                        >
                        <div class="register-password-note">
                            Minimum 8 characters.
                        </div>
                    </div>

                    <div class="register-field">
                        <label for="confirm_password">Confirm Password</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            minlength="8"
                            placeholder="Re-enter password"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <button type="submit" class="register-submit">
                        Create Citizen Account
                    </button>

                </form>

                <p class="register-switch">
                    Already registered?
                    <a href="../login.php">Sign in to your account</a>
                </p>

            </section>

        </div>

    </main>

    <footer class="register-footer">
        © <?= date('Y') ?> NagarSewa · Godawari Municipality · All rights reserved.
    </footer>

</div>

</body>
</html>
