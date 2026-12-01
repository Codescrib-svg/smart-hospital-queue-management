
<?php

if (
    !isset($user) ||
    ($user['role'] ?? '') !== 'patient'
) {
    http_response_code(403);
    exit('Access denied.');
}

$pdo = getDatabaseConnection();

$doctorId = filter_input(
    INPUT_GET,
    'doctor_id',
    FILTER_VALIDATE_INT
);

if (!$doctorId || $doctorId < 1) {
    http_response_code(400);
    exit('Invalid doctor selection.');
}

$doctor = getDoctorById($pdo, $doctorId);

if (!$doctor) {
    http_response_code(404);
    exit('Doctor not found or unavailable.');
}

$schedules = getDoctorSchedules($pdo, $doctorId);

?>

<div class="container mt-4">

    <div class="dashboard-card">

        <h2>Doctor Appointment Schedules</h2>

        <div class="card mb-4">
            <div class="card-body">

                <h4><?= e($doctor['full_name']) ?></h4>

                <p>
                    <strong>Specialization:</strong>
                    <?= e($doctor['specialization']) ?>
                </p>

                <p>
                    <strong>Phone:</strong>
                    <?= e($doctor['phone'] ?? 'Not provided') ?>
                </p>

            </div>
        </div>

        <h4>Available Appointment Slots</h4>

        <?php if (empty($schedules)): ?>

            <div class="alert alert-info">
                This doctor has no available schedules at the moment.
            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Starting Time</th>
                            <th>Ending Time</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($schedules as $schedule): ?>

                            <tr>
                                <td>
                                    <?= e($schedule['available_date']) ?>
                                </td>

                                <td>
                                    <?= e(date(
                                        'h:i A',
                                        strtotime($schedule['start_time'])
                                    )) ?>
                                </td>

                                <td>
                                    <?= e(date(
                                        'h:i A',
                                        strtotime($schedule['end_time'])
                                    )) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <a
            href="index.php?page=doctors"
            class="btn btn-secondary"
        >
            Back to Doctors
        </a>

    </div>

</div>
