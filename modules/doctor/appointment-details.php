
<?php

// Doctors only.
if (!isset($user) || ($user['role'] ?? '') !== 'doctor') {
    http_response_code(403);
    echo '<div class="alert alert-danger">Access denied. Doctors only.</div>';
    return;
}

$appointmentId = filter_input(
    INPUT_GET,
    'appointment_id',
    FILTER_VALIDATE_INT
);

if (!$appointmentId || $appointmentId < 1) {
    http_response_code(400);
    echo '<div class="alert alert-danger">Invalid appointment reference.</div>';
    return;
}

$pdo = getDatabaseConnection();

$appointment = getDoctorAppointmentDetails(
    $pdo,
    (int) $user['user_id'],
    $appointmentId
);

if (!$appointment) {
    http_response_code(404);
    echo '<div class="alert alert-danger">Appointment not found or you are not authorized to view it.</div>';
    return;
}

function doctorAppointmentDetailBadge(?string $status): string
{
    $status = $status ?? 'not checked in';

    $classes = [
        'pending' => 'bg-warning text-dark',
        'confirmed' => 'bg-primary',
        'waiting' => 'bg-warning text-dark',
        'called' => 'bg-info text-dark',
        'in_consultation' => 'bg-primary',
        'completed' => 'bg-success',
        'cancelled' => 'bg-danger',
        'no_show' => 'bg-secondary',
        'expired' => 'bg-dark',
        'skipped' => 'bg-secondary',
        'not checked in' => 'bg-secondary'
    ];

    $class = $classes[$status] ?? 'bg-secondary';
    $label = ucwords(str_replace('_', ' ', $status));

    return '<span class="badge ' . $class . '">' .
        e($label) .
        '</span>';
}
?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Appointment Details</h2>
            <p class="text-muted mb-0">
                Appointment #<?= e($appointment['appointment_id']) ?>
            </p>
        </div>

        <a href="index.php?page=dashboard"
           class="btn btn-outline-secondary">
            Back to Dashboard
        </a>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Patient Information</h5>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <strong>Patient Name</strong>
                    <p><?= e($appointment['patient_name']) ?></p>
                </div>

                <div class="col-md-6">
                    <strong>Phone Number</strong>
                    <p><?= e($appointment['patient_phone'] ?? 'N/A') ?></p>
                </div>

                <div class="col-md-6">
                    <strong>Email Address</strong>
                    <p><?= e($appointment['patient_email'] ?? 'N/A') ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Appointment Information</h5>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <strong>Doctor</strong>
                    <p><?= e($appointment['doctor_name']) ?></p>
                </div>

                <div class="col-md-6">
                    <strong>Specialization</strong>
                    <p><?= e($appointment['specialization']) ?></p>
                </div>

                <div class="col-md-6">
                    <strong>Date</strong>
                    <p>
                        <?= e(date(
                            'd M Y',
                            strtotime($appointment['appointment_date'])
                        )) ?>
                    </p>
                </div>

                <div class="col-md-6">
                    <strong>Time</strong>
                    <p>
                        <?= e(date(
                            'h:i A',
                            strtotime($appointment['appointment_time'])
                        )) ?>
                    </p>
                </div>

                <div class="col-md-6">
                    <strong>Appointment Status</strong>
                    <p>
                        <?= doctorAppointmentDetailBadge(
                            $appointment['appointment_status']
                        ) ?>
                    </p>
                </div>

                <div class="col-md-6">
                    <strong>Booking Notes</strong>
                    <p>
                        <?= nl2br(e(
                            $appointment['notes'] ?: 'No notes provided.'
                        )) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0">Queue Information</h5>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <strong>Queue Number</strong>
                    <p>
                        <?= e(
                            $appointment['queue_number'] ?? 'Not assigned'
                        ) ?>
                    </p>
                </div>

                <div class="col-md-6">
                    <strong>Queue Status</strong>
                    <p>
                        <?= doctorAppointmentDetailBadge(
                            $appointment['queue_status']
                        ) ?>
                    </p>
                </div>

                <div class="col-md-4">
                    <strong>Check-in Time</strong>
                    <p>
                        <?= e($appointment['checked_in_at'] ?? 'N/A') ?>
                    </p>
                </div>

                <div class="col-md-4">
                    <strong>Called Time</strong>
                    <p>
                        <?= e($appointment['called_at'] ?? 'N/A') ?>
                    </p>
                </div>

                <div class="col-md-4">
                    <strong>Completion Time</strong>
                    <p>
                        <?= e($appointment['completed_at'] ?? 'N/A') ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

</div>
