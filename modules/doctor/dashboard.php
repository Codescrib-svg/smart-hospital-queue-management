
<?php
// Allow doctors only.
if (!isset($user) || ($user['role'] ?? '') !== 'doctor') {
    http_response_code(403);
    echo '<div class="alert alert-danger">Access denied. Doctors only.</div>';
    return;
}

$pdo = getDatabaseConnection();
$dashboardData = getDoctorDashboardData($pdo, (int) $user['user_id']);

$doctor = $dashboardData['doctor'];
$appointments = $dashboardData['appointments'];
$pending = $dashboardData['pending'];
$completed = $dashboardData['completed'];

$upcomingAppointments = [];
$appointmentHistory = [];

if ($doctor) {
    $doctorId = (int) $doctor['doctor_id'];

    $upcomingAppointments = getDoctorUpcomingAppointments(
        $pdo,
        $doctorId
    );

    $appointmentHistory = getDoctorAppointmentHistory(
        $pdo,
        $doctorId
    );
}

if (!$doctor) {
    echo '<div class="alert alert-danger">Doctor profile not found. Contact the administrator.</div>';
    return;
}

function doctorDashboardStatusBadge(?string $status): string
{
    $status = $status ?? 'not checked in';

    $classes = [
        'pending' => 'bg-warning text-dark',
        'confirmed' => 'bg-primary',
        'waiting' => 'bg-warning text-dark',
        'called' => 'bg-info text-dark',
        'in_consultation' => 'bg-primary',
        'completed' => 'bg-success',
        'skipped' => 'bg-secondary',
        'not checked in' => 'bg-secondary'
    ];

    $class = $classes[$status] ?? 'bg-secondary';
    $label = ucwords(str_replace('_', ' ', $status));

    return '<span class="badge ' . $class . '">' .
        htmlspecialchars($label, ENT_QUOTES, 'UTF-8') .
        '</span>';
}
?>

<div class="container-fluid py-4">

    <div class="mb-4">
        <h2>Doctor Dashboard</h2>
        <p class="text-muted mb-1">
            Welcome, <?= htmlspecialchars($doctor['full_name']) ?>
        </p>
        <p class="text-muted">
            <?= htmlspecialchars($doctor['specialization']) ?>
        </p>
    </div>

    <!-- Dashboard statistics -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Today's Appointments</h6>
                    <h2><?= count($appointments) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Pending Consultations</h6>
                    <h2><?= count($pending) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Completed Consultations</h6>
                    <h2><?= count($completed) ?></h2>
                </div>
            </div>
        </div>

    </div>

    <!-- Today's appointments -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Today's Appointments</h5>
        </div>

        <div class="card-body">

            <?php if (empty($appointments)): ?>

                <p class="text-muted mb-0">
                    No appointments scheduled for today.
                </p>

            <?php else: ?>

                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Patient</th>
                                <th>Phone</th>
                                <th>Appointment Status</th>
                                <th>Queue Number</th>
                                <th>Queue Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($appointments as $appointment): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars(
                                            date('h:i A', strtotime($appointment['appointment_time']))
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($appointment['patient_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($appointment['patient_phone'] ?? 'N/A') ?>
                                    </td>

                                    <td>
                                        <?= doctorDashboardStatusBadge(
                                            $appointment['appointment_status']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            (string) ($appointment['queue_number'] ?? 'Not assigned')
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= doctorDashboardStatusBadge(
                                            $appointment['queue_status']
                                        ) ?>
                                    </td>

                                    <td>
                                        <a href="index.php?page=doctor-appointment&appointment_id=<?= (int) $appointment['appointment_id'] ?>"
                                           class="btn btn-outline-primary btn-sm">
                                            View Details
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>

        </div>
    </div>

    <!-- Pending consultations -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Pending Consultations</h5>
        </div>

        <div class="card-body">

            <?php if (empty($pending)): ?>

                <p class="text-muted mb-0">
                    There are no pending consultations.
                </p>

            <?php else: ?>

                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Appointment Time</th>
                                <th>Queue Number</th>
                                <th>Queue Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($pending as $appointment): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($appointment['patient_name']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars(
                                            date('h:i A', strtotime($appointment['appointment_time']))
                                        ) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars(
                                            (string) ($appointment['queue_number'] ?? 'Not assigned')
                                        ) ?>
                                    </td>
                                    <td>
                                        <?= doctorDashboardStatusBadge(
                                            $appointment['queue_status']
                                        ) ?>
                                    </td>
                                    <td>
                                        <a href="index.php?page=doctor-appointment&appointment_id=<?= (int) $appointment['appointment_id'] ?>"
                                           class="btn btn-outline-primary btn-sm">
                                            View Details
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>

        </div>
    </div>

    <!-- Completed consultations -->
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0">Completed Consultations</h5>
        </div>

        <div class="card-body">

            <?php if (empty($completed)): ?>

                <p class="text-muted mb-0">
                    No consultations have been completed today.
                </p>

            <?php else: ?>

                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Appointment Time</th>
                                <th>Queue Number</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($completed as $appointment): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($appointment['patient_name']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars(
                                            date('h:i A', strtotime($appointment['appointment_time']))
                                        ) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars(
                                            (string) ($appointment['queue_number'] ?? 'N/A')
                                        ) ?>
                                    </td>
                                    <td>
                                        <?= doctorDashboardStatusBadge('completed') ?>
                                    </td>
                                    <td>
                                        <a href="index.php?page=doctor-appointment&appointment_id=<?= (int) $appointment['appointment_id'] ?>"
                                           class="btn btn-outline-primary btn-sm">
                                            View Details
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>

        </div>
    </div>

    <!-- Upcoming Appointments -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Upcoming Appointments</h5>
        </div>

        <div class="card-body">
            <?php if (empty($upcomingAppointments)): ?>
                <p class="text-muted mb-0">
                    No upcoming appointments scheduled.
                </p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Patient</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingAppointments as $appointment): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars(
                                            date('d M Y', strtotime($appointment['appointment_date']))
                                        ) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars(
                                            date('h:i A', strtotime($appointment['appointment_time']))
                                        ) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($appointment['patient_name']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($appointment['patient_phone'] ?? 'N/A') ?>
                                    </td>
                                    <td>
                                        <?= doctorDashboardStatusBadge(
                                            $appointment['appointment_status']
                                        ) ?>
                                    </td>
                                    <td>
                                        <a href="index.php?page=doctor-appointment&appointment_id=<?= (int) $appointment['appointment_id'] ?>"
                                           class="btn btn-outline-primary btn-sm">
                                            View Details
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Appointment History -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Recent Appointment History</h5>
        </div>

        <div class="card-body">
            <?php if (empty($appointmentHistory)): ?>
                <p class="text-muted mb-0">
                    No appointment history available.
                </p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Patient</th>
                                <th>Phone</th>
                                <th>Appointment Status</th>
                                <th>Queue Number</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointmentHistory as $appointment): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars(
                                            date('d M Y', strtotime($appointment['appointment_date']))
                                        ) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars(
                                            date('h:i A', strtotime($appointment['appointment_time']))
                                        ) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($appointment['patient_name']) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($appointment['patient_phone'] ?? 'N/A') ?>
                                    </td>
                                    <td>
                                        <?= doctorDashboardStatusBadge(
                                            $appointment['appointment_status']
                                        ) ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars(
                                            (string) ($appointment['queue_number'] ?? 'N/A')
                                        ) ?>
                                    </td>
                                    <td>
                                        <a href="index.php?page=doctor-appointment&appointment_id=<?= (int) $appointment['appointment_id'] ?>"
                                           class="btn btn-outline-primary btn-sm">
                                            View Details
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>
