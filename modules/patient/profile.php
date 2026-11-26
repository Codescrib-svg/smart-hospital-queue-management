
<?php

/*
|--------------------------------------------------------------------------
| PATIENT PROFILE
|--------------------------------------------------------------------------
*/

$userId = (int) ($user['user_id'] ?? 0);

if ($userId <= 0 || ($user['role'] ?? '') !== 'patient') {
    http_response_code(403);
    exit('Access denied.');
}

$pdo = getDatabaseConnection();
$patient = getPatientProfile($pdo, $userId);

if (!$patient) {
    http_response_code(404);
    exit('Patient profile not found.');
}

?>

<div class="patient-dashboard">

    <div class="dashboard-heading">
        <div>
            <h2>My Profile</h2>
            <p>View and update your personal information.</p>
        </div>

        <a href="index.php?page=dashboard"
           class="btn btn-outline-primary">
            Back to Dashboard
        </a>
    </div>

    <?php if (($_GET['updated'] ?? '') === '1'): ?>
        <div class="alert alert-success">
            Your profile was updated successfully.
        </div>
    <?php endif; ?>

    <?php if (!empty($_GET['error'])): ?>
        <div class="alert alert-danger">
            <?= e($_GET['error']) ?>
        </div>
    <?php endif; ?>

    <div class="dashboard-section">

        <h3>Personal Information</h3>

        <form method="POST" action="index.php?page=patient-profile">

            <input type="hidden"
                   name="action"
                   value="update_patient_profile">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <div class="mb-3">
                <label for="full_name" class="form-label">
                    Full Name
                </label>

                <input
                    type="text"
                    class="form-control"
                    id="full_name"
                    name="full_name"
                    value="<?= e($patient['full_name'] ?? '') ?>"
                    maxlength="150"
                    required
                >
            </div>

            <div class="mb-3">
                <label for="gender" class="form-label">
                    Gender
                </label>

                <select class="form-select" id="gender" name="gender">
                    <option value="">Select gender</option>

                    <?php
                    $genders = [
                        'Male',
                        'Female',
                        'Other',
                        'Prefer not to say'
                    ];
                    ?>

                    <?php foreach ($genders as $gender): ?>
                        <option
                            value="<?= e($gender) ?>"
                            <?= ($patient['gender'] ?? '') === $gender
                                ? 'selected'
                                : '' ?>
                        >
                            <?= e($gender) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="mb-3">
                <label for="phone" class="form-label">
                    Phone Number
                </label>

                <input
                    type="tel"
                    class="form-control"
                    id="phone"
                    name="phone"
                    value="<?= e($patient['phone'] ?? '') ?>"
                    maxlength="25"
                >
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">
                    Email Address
                </label>

                <input
                    type="email"
                    class="form-control"
                    id="email"
                    name="email"
                    value="<?= e($patient['email'] ?? '') ?>"
                    maxlength="190"
                >
            </div>

            <button type="submit" class="btn btn-primary">
                Save Changes
            </button>

        </form>

    </div>

    <div class="dashboard-section">

        <h3>Account Information</h3>

        <p>
            <strong>Patient ID:</strong>
            <?= e($patient['patient_id']) ?>
        </p>

        <p>
            <strong>Username:</strong>
            <?= e($user['username'] ?? '') ?>
        </p>

        <p>
            <strong>Account Role:</strong>
            Patient
        </p>

        <p>
            <strong>Registration Date:</strong>
            <?= e($patient['created_at'] ?? 'Not available') ?>
        </p>

    </div>

</div>
