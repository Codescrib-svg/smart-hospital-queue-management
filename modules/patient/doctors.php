
<?php

// Ensure only logged-in patients can access this page.
if (
    !isset($user) ||
    ($user['role'] ?? '') !== 'patient'
) {
    http_response_code(403);
    exit('Access denied.');
}

$pdo = getDatabaseConnection();

// Retrieve available doctors.
$doctors = getAvailableDoctors($pdo);
?>

<div class="container mt-4">

    <div class="dashboard-card">

        <h2>Find a Doctor</h2>

        <p>
            Browse our available doctors and their specializations.
        </p>

        <hr>

        <?php if (empty($doctors)): ?>

            <div class="alert alert-info">
                No doctors are currently available.
                Please check again later.
            </div>

        <?php else: ?>

            <div class="row">

                <?php foreach ($doctors as $doctor): ?>

                    <div class="col-md-6 col-lg-4 mb-4">

                        <div class="card h-100 shadow-sm">

                            <div class="card-body">

                                <h5 class="card-title">
                                    <?= e($doctor['full_name']) ?>
                                </h5>

                                <p class="card-text">
                                    <strong>Specialization:</strong><br>
                                    <?= e($doctor['specialization']) ?>
                                </p>

                                <p class="card-text">
                                    <strong>Phone:</strong><br>
                                    <?= e($doctor['phone'] ?? 'Not provided') ?>
                                </p>

                                <span class="badge bg-success">
                                    Available
                                </span>
<div class="mt-3">
    <a
        href="index.php?page=doctor-schedules&doctor_id=<?= (int) $doctor['doctor_id'] ?>"
        class="btn btn-primary"
    >
        View Schedules
    </a>
</div>
                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <a href="index.php?page=dashboard"
           class="btn btn-secondary mt-3">
            Back to Dashboard
        </a>

    </div>

</div>
