
<?php

/*
|--------------------------------------------------------------------------
| UPDATE PATIENT PROFILE
|--------------------------------------------------------------------------
*/

require_once dirname(__DIR__, 2) . '/app/config/bootstrap.php';

// Confirm that a user is logged in.
$user = current_user();

if (!$user || ($user['role'] ?? '') !== 'patient') {
    http_response_code(403);
    exit('Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../public/index.php?page=patient-profile');
    exit;
}

// Validate CSRF token.
$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['patient_profile_csrf'] ?? '';

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit('Invalid form submission. Please reload the profile page.');
}

// Collect and sanitize submitted values.
$fullName = trim($_POST['full_name'] ?? '');
$gender = trim($_POST['gender'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');

// Validate full name.
if ($fullName === '' || mb_strlen($fullName) > 150) {
    header('Location: ../../public/index.php?page=patient-profile&error=' . urlencode('Enter a valid full name.'));
    exit;
}

// Validate gender.
$allowedGenders = ['', 'Male', 'Female', 'Other'];

if (!in_array($gender, $allowedGenders, true)) {
    header('Location: ../../public/index.php?page=patient-profile&error=' . urlencode('Invalid gender selection.'));
    exit;
}

// Validate phone number.
if (
    $phone !== '' &&
    (
        mb_strlen($phone) > 25 ||
        !preg_match('/^[0-9+\s().-]+$/', $phone)
    )
) {
    header('Location: ../../public/index.php?page=patient-profile&error=' . urlencode('Enter a valid phone number.'));
    exit;
}

// Validate email address.
if (
    $email !== '' &&
    (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        mb_strlen($email) > 190
    )
) {
    header('Location: ../../public/index.php?page=patient-profile&error=' . urlencode('Enter a valid email address.'));
    exit;
}

try {

    $pdo = getDatabaseConnection();

    $userId = (int) $user['user_id'];

    $data = [
        'full_name' => $fullName,
        'gender' => $gender,
        'phone' => $phone,
        'email' => $email
    ];

    updatePatientProfile($pdo, $userId, $data);

    // Regenerate token after successful submission.
    $_SESSION['patient_profile_csrf'] = bin2hex(random_bytes(32));

    header('Location: ../../public/index.php?page=patient-profile&updated=1');
    exit;

} catch (PDOException $exception) {

    error_log('Patient profile update failed: ' . $exception->getMessage());

    header('Location: ../../public/index.php?page=patient-profile&error=' . urlencode('Unable to update your profile. Check whether the email address is already registered.'));
    exit;

} catch (Throwable $exception) {

    error_log('Patient profile update error: ' . $exception->getMessage());

    header('Location: ../../public/index.php?page=patient-profile&error=' . urlencode('An unexpected error occurred.'));
    exit;
}
