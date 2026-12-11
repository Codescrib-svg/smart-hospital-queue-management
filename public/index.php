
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

    if ($action === 'update_patient_profile') {

        $user = current_user();

        if (!$user || ($user['role'] ?? '') !== 'patient') {
            http_response_code(403);
            exit('Access denied.');
        }

        $fullName = is_string($_POST['full_name'] ?? null)
            ? trim($_POST['full_name'])
            : '';
        $gender = is_string($_POST['gender'] ?? null)
            ? trim($_POST['gender'])
            : '';
        $phone = is_string($_POST['phone'] ?? null)
            ? trim($_POST['phone'])
            : '';
        $email = is_string($_POST['email'] ?? null)
            ? strtolower(trim($_POST['email']))
            : '';

        $errors = [];
        $allowedGenders = [
            '',
            'Male',
            'Female',
            'Other',
            'Prefer not to say'
        ];

        if (strlen($fullName) < 2 || strlen($fullName) > 150) {
            $errors[] = 'Enter a valid full name.';
        }

        if (!in_array($gender, $allowedGenders, true)) {
            $errors[] = 'Select a valid gender option.';
        }

        if (
            $phone !== '' &&
            (
                strlen($phone) > 25 ||
                !preg_match('/^[0-9+\s().-]+$/', $phone)
            )
        ) {
            $errors[] = 'Enter a valid phone number.';
        }

        if (
            $email !== '' &&
            (
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 190
            )
        ) {
            $errors[] = 'Enter a valid email address.';
        }

        if (!empty($errors)) {
            set_flash('error', implode(' ', $errors));
            header('Location: index.php?page=patient-profile');
            exit;
        }

        try {

            $pdo = getDatabaseConnection();

            updatePatientProfile(
                $pdo,
                (int) $user['user_id'],
                [
                    'full_name' => $fullName,
                    'gender' => $gender,
                    'phone' => $phone,
                    'email' => $email
                ]
            );

            set_flash('success', 'Your profile was updated successfully.');

        } catch (PDOException $exception) {

            error_log('Patient profile update failed: ' . $exception->getMessage());

            set_flash(
                'error',
                'Unable to update your profile. Check whether the email address is already registered.'
            );

        } catch (Throwable $exception) {

            error_log('Patient profile update error: ' . $exception->getMessage());

            set_flash('error', 'An unexpected error occurred.');
        }

        header('Location: index.php?page=patient-profile');
        exit;
    }

    // =================================================
    // PATIENT APPOINTMENT BOOKING
    // =================================================

    if ($action === 'book_appointment') {

        $user = current_user();

        if (!$user || ($user['role'] ?? '') !== 'patient') {
            http_response_code(403);
            exit('Access denied.');
        }

        $doctorId = filter_var(
            $_POST['doctor_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $appointmentDate = is_string($_POST['appointment_date'] ?? null)
            ? trim($_POST['appointment_date'])
            : '';

        $appointmentTime = is_string($_POST['appointment_time'] ?? null)
            ? trim($_POST['appointment_time'])
            : '';

        $notes = is_string($_POST['notes'] ?? null)
            ? trim($_POST['notes'])
            : '';

        try {

            if (!$doctorId || $doctorId < 1) {
                throw new InvalidArgumentException(
                    'Please select a valid doctor.'
                );
            }

            $pdo = getDatabaseConnection();

            createPatientAppointment(
                $pdo,
                (int) $user['user_id'],
                (int) $doctorId,
                $appointmentDate,
                $appointmentTime,
                $notes
            );

            set_flash(
                'success',
                'Your appointment has been booked successfully. It is awaiting confirmation.'
            );

        } catch (InvalidArgumentException $exception) {

            set_flash('error', $exception->getMessage());

        } catch (PDOException $exception) {

            error_log(
                'Appointment booking database error: '
                . $exception->getMessage()
            );

            if ($exception->getCode() === '23000') {

                set_flash(
                    'error',
                    'This appointment time has already been booked. Please select another time.'
                );

            } else {

                set_flash(
                    'error',
                    'Unable to book your appointment. Please try again.'
                );
            }

        } catch (Throwable $exception) {

            error_log(
                'Appointment booking error: '
                . $exception->getMessage()
            );

            set_flash(
                'error',
                'An unexpected error occurred while booking your appointment.'
            );
        }

        header('Location: index.php?page=book-appointment');
        exit;
    }

    // =================================================
    // PATIENT APPOINTMENT CANCELLATION
    // =================================================

    if ($action === 'cancel_appointment') {

        $user = current_user();

        if (!$user || ($user['role'] ?? '') !== 'patient') {
            http_response_code(403);
            exit('Access denied.');
        }

        $appointmentId = filter_var(
            $_POST['appointment_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        try {

            if (!$appointmentId || $appointmentId < 1) {
                throw new InvalidArgumentException(
                    'Please select a valid appointment.'
                );
            }

            cancelPatientAppointment(
                getDatabaseConnection(),
                (int) $user['user_id'],
                (int) $appointmentId
            );

            set_flash(
                'success',
                'Your appointment has been cancelled successfully.'
            );

        } catch (InvalidArgumentException $exception) {

            set_flash('error', $exception->getMessage());

        } catch (Throwable $exception) {

            error_log(
                'Appointment cancellation error: '
                . $exception->getMessage()
            );

            set_flash(
                'error',
                'Unable to cancel your appointment. Please try again.'
            );
        }

        header('Location: index.php?page=dashboard');
        exit;
    }

    // =================================================
    // RECEPTIONIST OPERATIONS
    // =================================================

    $receptionActions = [
        'confirm_appointment',
        'check_in_patient',
        'update_queue_status'
    ];

    if (in_array($action, $receptionActions, true)) {

        $user = current_user();

        if (!$user || ($user['role'] ?? '') !== 'receptionist') {
            http_response_code(403);
            exit('Access denied.');
        }

        try {

            $pdo = getDatabaseConnection();

            if ($action === 'confirm_appointment') {

                $appointmentId = filter_var(
                    $_POST['appointment_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (!$appointmentId || $appointmentId < 1) {
                    throw new InvalidArgumentException(
                        'Invalid appointment.'
                    );
                }

                confirmPatientAppointment($pdo, (int) $appointmentId);

                set_flash(
                    'success',
                    'Appointment confirmed successfully.'
                );

            } elseif ($action === 'check_in_patient') {

                $appointmentId = filter_var(
                    $_POST['appointment_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (!$appointmentId || $appointmentId < 1) {
                    throw new InvalidArgumentException(
                        'Invalid appointment.'
                    );
                }

                $queueNumber = checkInPatientAppointment(
                    $pdo,
                    (int) $appointmentId
                );

                set_flash(
                    'success',
                    'Patient checked in successfully. Queue number: '
                    . $queueNumber
                );

            } elseif ($action === 'update_queue_status') {

                $queueId = filter_var(
                    $_POST['queue_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                $newStatus = $_POST['new_status'] ?? '';

                if (!$queueId || $queueId < 1) {
                    throw new InvalidArgumentException(
                        'Invalid queue record.'
                    );
                }

                updateQueueStatus(
                    $pdo,
                    (int) $queueId,
                    (string) $newStatus
                );

                set_flash(
                    'success',
                    'Patient queue status updated successfully.'
                );
            }

        } catch (InvalidArgumentException $exception) {

            set_flash('error', $exception->getMessage());

        } catch (Throwable $exception) {

            error_log(
                'Receptionist operation failed: '
                . $exception->getMessage()
            );

            set_flash(
                'error',
                'Unable to complete the receptionist operation.'
            );
        }

        header('Location: index.php?page=dashboard');
        exit;
    }

    // =================================================
    // ADMINISTRATOR USER MANAGEMENT
    // =================================================

    if ($action === 'update_staff_account') {

        $user = current_user();

        if (!$user || ($user['role'] ?? '') !== 'administrator') {
            http_response_code(403);
            exit('Access denied.');
        }

        try {

            $targetUserId = filter_var(
                $_POST['user_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$targetUserId || $targetUserId < 1) {
                throw new InvalidArgumentException(
                    'Invalid staff account.'
                );
            }

            $pdo = getDatabaseConnection();

            updateStaffAccount(
                $pdo,
                (int) $targetUserId,
                [
                    'username' => $_POST['username'] ?? '',
                    'email' => $_POST['email'] ?? '',
                    'full_name' => $_POST['full_name'] ?? '',
                    'specialization' => $_POST['specialization'] ?? '',
                    'phone' => $_POST['phone'] ?? ''
                ]
            );

            set_flash(
                'success',
                'Staff account updated successfully.'
            );

        } catch (InvalidArgumentException $exception) {

            set_flash('error', $exception->getMessage());

        } catch (PDOException $exception) {

            error_log(
                'Staff account update database error: '
                . $exception->getMessage()
            );

            if ($exception->getCode() === '23000') {
                set_flash(
                    'error',
                    'That username or email address is already in use.'
                );
            } else {
                set_flash(
                    'error',
                    'Unable to update the staff account.'
                );
            }

        } catch (Throwable $exception) {

            error_log(
                'Staff account update error: '
                . $exception->getMessage()
            );

            set_flash(
                'error',
                'Unable to update the staff account.'
            );
        }

        header('Location: index.php?page=admin-users');
        exit;
    }

    if ($action === 'create_staff_account') {

        $user = current_user();

        if (!$user || ($user['role'] ?? '') !== 'administrator') {
            http_response_code(403);
            exit('Access denied.');
        }

        try {

            $pdo = getDatabaseConnection();

            $newUserId = createStaffAccount($pdo, [
                'username' => $_POST['username'] ?? '',
                'email' => $_POST['email'] ?? '',
                'password' => $_POST['password'] ?? '',
                'role' => $_POST['role'] ?? '',
                'full_name' => $_POST['full_name'] ?? '',
                'phone' => $_POST['phone'] ?? '',
                'specialization' => $_POST['specialization'] ?? ''
            ]);

            set_flash(
                'success',
                'Staff account created successfully. User ID: '
                . $newUserId
            );

        } catch (InvalidArgumentException $exception) {

            set_flash('error', $exception->getMessage());

        } catch (PDOException $exception) {

            error_log(
                'Staff account database error: '
                . $exception->getMessage()
            );

            if ($exception->getCode() === '23000') {
                set_flash(
                    'error',
                    'That username or email address is already in use.'
                );
            } else {
                set_flash(
                    'error',
                    'Unable to create the staff account.'
                );
            }

        } catch (Throwable $exception) {

            error_log(
                'Staff account creation error: '
                . $exception->getMessage()
            );

            set_flash(
                'error',
                'Unable to create the staff account.'
            );
        }

        header('Location: index.php?page=admin-users');
        exit;
    }

    // =================================================
    // ADMINISTRATOR DOCTOR SCHEDULE MANAGEMENT
    // =================================================

    $scheduleActions = [
        'create_doctor_schedule',
        'update_doctor_schedule',
        'delete_doctor_schedule',
        'update_doctor_availability'
    ];

    if (in_array($action, $scheduleActions, true)) {

        $user = current_user();

        if (!$user || ($user['role'] ?? '') !== 'administrator') {
            http_response_code(403);
            exit('Access denied.');
        }

        try {

            $pdo = getDatabaseConnection();

            if ($action === 'create_doctor_schedule') {

                $scheduleId = createDoctorSchedule($pdo, [
                    'doctor_id' => $_POST['doctor_id'] ?? '',
                    'available_date' => $_POST['available_date'] ?? '',
                    'start_time' => $_POST['start_time'] ?? '',
                    'end_time' => $_POST['end_time'] ?? '',
                    'status' => $_POST['status'] ?? 'available'
                ]);

                set_flash(
                    'success',
                    'Doctor schedule created successfully. Schedule ID: '
                    . $scheduleId
                );

            } elseif ($action === 'update_doctor_schedule') {

                $scheduleId = filter_var(
                    $_POST['schedule_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (!$scheduleId || $scheduleId < 1) {
                    throw new InvalidArgumentException(
                        'Invalid schedule selected.'
                    );
                }

                updateDoctorSchedule(
                    $pdo,
                    (int) $scheduleId,
                    [
                        'doctor_id' => $_POST['doctor_id'] ?? '',
                        'available_date' => $_POST['available_date'] ?? '',
                        'start_time' => $_POST['start_time'] ?? '',
                        'end_time' => $_POST['end_time'] ?? '',
                        'status' => $_POST['status'] ?? 'available'
                    ]
                );

                set_flash(
                    'success',
                    'Doctor schedule updated successfully.'
                );

            } elseif ($action === 'delete_doctor_schedule') {

                $scheduleId = filter_var(
                    $_POST['schedule_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (!$scheduleId || $scheduleId < 1) {
                    throw new InvalidArgumentException(
                        'Invalid schedule selected.'
                    );
                }

                deleteDoctorSchedule($pdo, (int) $scheduleId);

                set_flash(
                    'success',
                    'Doctor schedule deleted successfully.'
                );

            } elseif ($action === 'update_doctor_availability') {

                $doctorId = filter_var(
                    $_POST['doctor_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                $newAvailability = $_POST['is_available'] ?? null;

                if (!$doctorId || $doctorId < 1) {
                    throw new InvalidArgumentException(
                        'Invalid doctor selected.'
                    );
                }

                if (!in_array($newAvailability, ['0', '1'], true)) {
                    throw new InvalidArgumentException(
                        'Invalid doctor availability status.'
                    );
                }

                updateDoctorAvailability(
                    $pdo,
                    (int) $doctorId,
                    (int) $newAvailability
                );

                set_flash(
                    'success',
                    $newAvailability === '1'
                        ? 'Doctor marked as available.'
                        : 'Doctor marked as unavailable.'
                );
            }

        } catch (InvalidArgumentException $exception) {

            set_flash('error', $exception->getMessage());

        } catch (Throwable $exception) {

            error_log(
                'Doctor schedule management error: '
                . $exception->getMessage()
            );

            set_flash(
                'error',
                'Unable to complete the doctor schedule operation.'
            );
        }

        header('Location: index.php?page=admin-doctor-schedules');
        exit;
    }

    if ($action === 'update_user_status') {

        $user = current_user();

        if (!$user || ($user['role'] ?? '') !== 'administrator') {
            http_response_code(403);
            exit('Access denied.');
        }

        try {

            $targetUserId = filter_var(
                $_POST['user_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $newStatus = $_POST['is_active'] ?? null;

            if (!$targetUserId || $targetUserId < 1) {
                throw new InvalidArgumentException(
                    'Invalid user account.'
                );
            }

            if (!in_array($newStatus, ['0', '1'], true)) {
                throw new InvalidArgumentException(
                    'Invalid account status.'
                );
            }

            $pdo = getDatabaseConnection();

            updateUserAccountStatus(
                $pdo,
                (int) $targetUserId,
                (int) $newStatus,
                (int) $user['user_id']
            );

            set_flash(
                'success',
                $newStatus === '1'
                    ? 'User account activated successfully.'
                    : 'User account deactivated successfully.'
            );

        } catch (InvalidArgumentException $exception) {

            set_flash('error', $exception->getMessage());

        } catch (Throwable $exception) {

            error_log(
                'Administrator user-management error: '
                . $exception->getMessage()
            );

            set_flash(
                'error',
                'Unable to update the user account.'
            );
        }

        header('Location: index.php?page=admin-users');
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
    'patient-profile',
    'doctors',
    'doctor-schedules',
    'book-appointment',
    'admin-users',
    'admin-doctor-schedules',
    'doctor-appointment'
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

if ($page === 'book-appointment' && !$user) {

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

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link
        href="assets/css/style.css"
        rel="stylesheet">

</head>

<body>

<header class="main-header bg-white border-bottom shadow-sm">

    <nav class="container d-flex flex-wrap align-items-center justify-content-between gap-3 py-3">

        <!-- Application Brand -->
        <a href="index.php?page=dashboard"
           class="brand text-decoration-none fw-bold text-primary fs-4">

            <span class="brand-symbol">+</span>
            Smart Hospital

        </a>

        <!-- Navigation Links -->
        <div class="d-flex flex-wrap align-items-center gap-2">

            <?php if ($user): ?>

                <?php if ($user['role'] === 'patient'): ?>

                    <a href="index.php?page=dashboard"
                       class="btn btn-outline-primary btn-sm">
                        Dashboard
                    </a>

                    <a href="index.php?page=doctors"
                       class="btn btn-outline-primary btn-sm">
                        Doctors
                    </a>

                    <a href="index.php?page=book-appointment"
                       class="btn btn-primary btn-sm">
                        Book Appointment
                    </a>

                    <a href="index.php?page=patient-profile"
                       class="btn btn-outline-primary btn-sm">
                        My Profile
                    </a>

                <?php elseif ($user['role'] === 'receptionist'): ?>

                    <a href="index.php?page=dashboard"
                       class="btn btn-outline-primary btn-sm">
                        Reception Dashboard
                    </a>

                <?php elseif ($user['role'] === 'doctor'): ?>

                    <a href="index.php?page=dashboard"
                       class="btn btn-outline-primary btn-sm">
                        Doctor Dashboard
                    </a>

                <?php elseif ($user['role'] === 'administrator'): ?>

                    <a href="index.php?page=dashboard"
                       class="btn btn-outline-primary btn-sm">
                        Admin Dashboard
                    </a>

                    <a href="index.php?page=admin-users"
                        class="btn btn-outline-primary btn-sm">
                        User Management
                    </a>

                    <a href="index.php?page=admin-doctor-schedules"
                        class="btn btn-outline-primary btn-sm">
                        Doctor Schedules
                    </a>

                <?php endif; ?>

                <!-- Logout -->
                <form method="POST"
                      action="index.php"
                      class="m-0">

                    <input type="hidden"
                           name="action"
                           value="logout">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e(csrf_token()) ?>">

                    <button type="submit"
                            class="btn btn-danger btn-sm">
                        <i class="bi bi-box-arrow-right"></i>
                        Logout
                    </button>

                </form>

            <?php else: ?>

                <a href="index.php?page=login"
                   class="btn btn-outline-primary btn-sm">
                    Login
                </a>

                <a href="index.php?page=register"
                   class="btn btn-primary btn-sm">
                    Register
                </a>

            <?php endif; ?>

        </div>

    </nav>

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

    <?php elseif (($user['role'] ?? '') === 'receptionist'): ?>

        <?php
        require dirname(__DIR__)
            . '/modules/reception/dashboard.php';
        ?>

    <?php elseif (($user['role'] ?? '') === 'doctor'): ?>

        <?php
        require dirname(__DIR__)
            . '/modules/doctor/dashboard.php';
        ?>

    <?php elseif (($user['role'] ?? '') === 'administrator'): ?>

        <?php
        require dirname(__DIR__)
            . '/modules/admin/dashboard.php';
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

    <?php elseif ($page === 'doctors'): ?>

        <?php if (($user['role'] ?? '') === 'patient'): ?>

            <?php
            require dirname(__DIR__)
                . '/modules/patient/doctors.php';
            ?>

        <?php else: ?>

            <div class="alert alert-danger">
                Access denied. This page is for patients only.
            </div>

        <?php endif; ?>

    <?php elseif ($page === 'doctor-schedules'): ?>

        <?php if (($user['role'] ?? '') === 'patient'): ?>

            <?php
            require dirname(__DIR__)
                . '/modules/patient/doctor-schedules.php';
            ?>

        <?php else: ?>

            <div class="alert alert-danger">
                Access denied. This page is for patients only.
            </div>

        <?php endif; ?>

    <?php elseif ($page === 'book-appointment'): ?>

        <?php if (($user['role'] ?? '') === 'patient'): ?>

            <?php
            require dirname(__DIR__)
                . '/modules/patient/book-appointment.php';
            ?>

        <?php else: ?>

            <div class="alert alert-danger">
                Access denied. This page is available to patients only.
            </div>

        <?php endif; ?>

    <?php elseif ($page === 'admin-users'): ?>

        <?php if (($user['role'] ?? '') === 'administrator'): ?>

            <?php
            require dirname(__DIR__)
                . '/modules/admin/users.php';
            ?>

        <?php else: ?>

            <div class="alert alert-danger">
                Access denied. This page is available to administrators only.
            </div>

        <?php endif; ?>

    <?php elseif ($page === 'admin-doctor-schedules'): ?>

        <?php if (($user['role'] ?? '') === 'administrator'): ?>

            <?php
            require dirname(__DIR__)
                . '/modules/admin/doctor-availability.php';
            ?>

        <?php else: ?>

            <div class="alert alert-danger">
                Access denied. This page is available to administrators only.
            </div>

        <?php endif; ?>

    <?php elseif ($page === 'doctor-appointment'): ?>

        <?php if (($user['role'] ?? '') === 'doctor'): ?>

            <?php
            require dirname(__DIR__)
                . '/modules/doctor/appointment-details.php';
            ?>

        <?php else: ?>

            <div class="alert alert-danger">
                Access denied. This page is available to doctors only.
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