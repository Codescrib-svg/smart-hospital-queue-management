
<?php

require_once dirname(__DIR__) . '/app/config/bootstrap.php';

/*
|--------------------------------------------------------------------------
| Application Request Handler
|--------------------------------------------------------------------------
*/

$page = $_GET['page'] ?? 'dashboard';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // Validate CSRF token.
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {

        set_flash(
            'error',
            'Your session expired or the form was invalid. Please try again.'
        );

        header('Location: index.php?page=login');
        exit;
    }

    // =================================================
    // LOGIN
    // =================================================

    if ($action === 'login') {

        $identifier = trim($_POST['identifier'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($identifier === '' || $password === '') {

            set_flash('error', 'Enter your login credentials.');

            header('Location: index.php?page=login');
            exit;
        }

        try {

            $pdo = getDatabaseConnection();

            $user = authenticateUser(
                $pdo,
                $identifier,
                $password
            );

            if ($user === null) {

                set_flash(
                    'error',
                    'Invalid login credentials or inactive account.'
                );

                header('Location: index.php?page=login');
                exit;
            }

            header('Location: index.php?page=dashboard');
            exit;

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            set_flash(
                'error',
                'Unable to process login. Please try again.'
            );

            header('Location: index.php?page=login');
            exit;
        }
    }

    // =================================================
    // PATIENT REGISTRATION
    // =================================================

    if ($action === 'register') {

        $data = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'username' => trim($_POST['username'] ?? ''),
            'email' => strtolower(trim($_POST['email'] ?? '')),
            'phone' => trim($_POST['phone'] ?? ''),
            'gender' => trim($_POST['gender'] ?? ''),
            'password' => $_POST['password'] ?? ''
        ];

        $confirmPassword = $_POST['confirm_password'] ?? '';

        $errors = [];

        // Validate full name.
        if (
            strlen($data['full_name']) < 2 ||
            strlen($data['full_name']) > 150
        ) {
            $errors[] = 'Enter a valid full name.';
        }

        // Validate username.
        if (!preg_match(
            '/^[A-Za-z0-9._-]{3,80}$/',
            $data['username']
        )) {
            $errors[] = 'Username must contain 3–80 letters, numbers, dots, underscores or hyphens.';
        }

        // Validate email.
        if (
            !filter_var($data['email'], FILTER_VALIDATE_EMAIL) ||
            strlen($data['email']) > 190
        ) {
            $errors[] = 'Enter a valid email address.';
        }

        // Validate phone number.
        if (
            !preg_match(
                '/^[0-9+\s().-]{7,25}$/',
                $data['phone']
            )
        ) {
            $errors[] = 'Enter a valid phone number.';
        }

        // Validate gender.
        $allowedGenders = [
            'Male',
            'Female',
            'Other',
            'Prefer not to say'
        ];

        if (!in_array(
            $data['gender'],
            $allowedGenders,
            true
        )) {
            $errors[] = 'Select a valid gender option.';
        }

        // Validate password.
        if (strlen($data['password']) < 10) {
            $errors[] = 'Password must contain at least 10 characters.';
        }

        if ($data['password'] !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        if (!empty($errors)) {

            set_flash('error', implode(' ', $errors));

            header('Location: index.php?page=register');
            exit;
        }

        try {

            $pdo = getDatabaseConnection();

            createPatientAccount($pdo, $data);

            set_flash(
                'success',
                'Your account was created successfully. You can now sign in.'
            );

            header('Location: index.php?page=login');
            exit;

        } catch (PDOException $exception) {

            if ($exception->getCode() === '23000') {

                set_flash(
                    'error',
                    'That username or email address is already registered.'
                );

            } else {

                error_log($exception->getMessage());

                set_flash(
                    'error',
                    'Unable to create your account. Please try again.'
                );
            }

            header('Location: index.php?page=register');
            exit;

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            set_flash(
                'error',
                'An unexpected error occurred during registration.'
            );

            header('Location: index.php?page=register');
            exit;
        }
    }

    // =================================================
    // LOGOUT
    // =================================================

    if ($action === 'logout') {

        logoutUser();

        header('Location: index.php?page=login');
        exit;
    }

    http_response_code(400);
    exit('Invalid application request.');
}


// =====================================================
// PAGE ACCESS CONTROL
// =====================================================

$allowedPages = [
    'login',
    'register',
    'dashboard',
    'patient-profile'
];

if (!in_array($page, $allowedPages, true)) {
    http_response_code(404);
    exit('Page not found.');
}

$user = current_user();

if ($page === 'dashboard' && !$user) {

    header('Location: index.php?page=login');
    exit;
}

if (
    $user &&
    in_array($page, ['login', 'register'], true)
) {

    header('Location: index.php?page=dashboard');
    exit;
}


// Retrieve notifications.
$successMessage = get_flash('success');
$errorMessage = get_flash('error');

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Smart Hospital Management System</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="assets/css/style.css"
        rel="stylesheet">

</head>

<body>

<header class="main-header">

    <div class="container">

        <a href="index.php" class="brand">
            <span class="brand-symbol">+</span>
            Smart Hospital
        </a>

    </div>

</header>

<main class="container main-content">

    <?php if ($successMessage): ?>

        <div class="alert alert-success">
            <?= e($successMessage) ?>
        </div>

    <?php endif; ?>

    <?php if ($errorMessage): ?>

        <div class="alert alert-danger">
            <?= e($errorMessage) ?>
        </div>

    <?php endif; ?>


    <?php if ($page === 'login'): ?>

        <?php require dirname(__DIR__) . '/modules/auth/login.php'; ?>

    <?php elseif ($page === 'register'): ?>

        <?php require dirname(__DIR__) . '/modules/auth/register.php'; ?>

    
<?php elseif ($page === 'dashboard'): ?>

    <?php if (($user['role'] ?? '') === 'patient'): ?>

        <?php
        require dirname(__DIR__)
            . '/modules/patient/dashboard.php';
        ?>

    <?php else: ?>

        <div class="dashboard-card">

            <h2>
                Welcome, <?= e($user['username']) ?>
            </h2>

            <p class="text-muted">
                You are successfully authenticated.
            </p>

            <p>
                Your role:
                <?= e(ucfirst($user['role'])) ?>
            </p>

            <form method="POST" action="index.php">

                <input type="hidden"
                       name="action"
                       value="logout">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <button type="submit"
                        class="btn btn-outline-danger">
                    Sign Out
                </button>

            </form>

        </div>

    <?php endif; ?>

    <?php elseif ($page === 'patient-profile'): ?>

        <?php if (($user['role'] ?? '') === 'patient'): ?>

            <?php
            require dirname(__DIR__)
                . '/modules/patient/profile.php';
            ?>

        <?php else: ?>

            <div class="alert alert-danger">
                Access denied. This page is available to patients only.
            </div>

        <?php endif; ?>

    <?php endif; ?>

</main>

<footer class="main-footer">

    <p>
        Smart Hospital Queue Management and Appointment
        Scheduling System
    </p>

</footer>

</body>
</html>