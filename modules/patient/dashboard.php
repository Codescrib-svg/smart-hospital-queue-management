
<?php

/*
|--------------------------------------------------------------------------
| PATIENT DASHBOARD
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

$appointments = getPatientAppointments($pdo, $userId);

$upcomingAppointments = getUpcomingAppointments(
    $pdo,
    $userId
);

$queueRecords = getPatientQueue($pdo, $userId);

// Count appointment statuses.
$totalAppointments = count($appointments);

$pendingAppointments = count(array_filter(
    $appointments,
    fn($appointment) => $appointment['status'] === 'pending'
));

$completedAppointments = count(array_filter(
    $appointments,
    fn($appointment) => $appointment['status'] === 'completed'
));

// Latest queue record.
$latestQueue = $queueRecords[0] ?? null;

?>

<div class="patient-dashboard">

    <div class="dashboard-heading">

        <div>
            <h2>Patient Dashboard</h2>

            <p>
                Welcome back,
                <strong><?= e($patient['full_name']) ?></strong>.
            </p>
        </div>

        <a
            href="index.php?page=patient-profile"
            class="btn btn-outline-primary">
            My Profile
        </a>

    </div>


    <!-- PATIENT INFORMATION -->

    <div class="patient-welcome-card">

        <div class="patient-avatar">
            <?= e(strtoupper(substr($patient['full_name'], 0, 1))) ?>
        </div>

        <div>
            <h4><?= e($patient['full_name']) ?></h4>

            <p>
                Patient ID:
                <?= e($patient['patient_id']) ?>
            </p>

            <p>
                <?= e($patient['email'] ?? 'No email registered') ?>
            </p>
        </div>

    </div>


    <!-- STATISTICS -->

    <div class="dashboard-stats">

        <div class="stat-card">
            <span>Total Appointments</span>
            <h3><?= $totalAppointments ?></h3>
        </div>

        <div class="stat-card">
            <span>Upcoming Appointments</span>
            <h3><?= count($upcomingAppointments) ?></h3>
        </div>

        <div class="stat-card">
            <span>Pending Appointments</span>
            <h3><?= $pendingAppointments ?></h3>
        </div>

        <div class="stat-card">
            <span>Completed Appointments</span>
            <h3><?= $completedAppointments ?></h3>
        </div>

    </div>


    <!-- UPCOMING APPOINTMENTS -->

    <section class="dashboard-section">

        <div class="section-heading">
            <h3>Upcoming Appointments</h3>
        </div>

        <?php if (empty($upcomingAppointments)): ?>

            <div class="empty-state">
                You currently have no upcoming appointments.
            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Specialization</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($upcomingAppointments as $appointment): ?>

                        <tr>

                            <td>
                                <?= e($appointment['doctor_name']) ?>
                            </td>

                            <td>
                                <?= e($appointment['specialization']) ?>
                            </td>

                            <td>
                                <?= e($appointment['appointment_date']) ?>
                            </td>

                            <td>
                                <?= e(date(
                                    'h:i A',
                                    strtotime($appointment['appointment_time'])
                                )) ?>
                            </td>

                            <td>
                                <span class="status-badge">
                                    <?= e(ucfirst($appointment['status'])) ?>
                                </span>
                            </td>

                            <td>
                                <?php if (
                                    in_array(
                                        $appointment['status'],
                                        ['pending', 'confirmed'],
                                        true
                                    )
                                    && strtotime(
                                        $appointment['appointment_date'] . ' ' .
                                        $appointment['appointment_time']
                                    ) > time()
                                ): ?>

                                    <form
                                        method="POST"
                                        action="index.php?page=dashboard"
                                        onsubmit="return confirm('Are you sure you want to cancel this appointment?');">

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="cancel_appointment">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e(csrf_token()) ?>">

                                        <input
                                            type="hidden"
                                            name="appointment_id"
                                            value="<?= e($appointment['appointment_id']) ?>">

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-outline-danger">
                                            Cancel
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="text-muted">—</span>

                                <?php endif; ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>


    <!-- QUEUE STATUS -->

    <section class="dashboard-section">

        <div class="section-heading">
            <h3>My Queue Status</h3>
        </div>

        <?php if (!$latestQueue): ?>

            <div class="empty-state">
                You do not currently have a queue record.
            </div>

        <?php else: ?>

            <div class="queue-card">

                <div>
                    <span>Queue Number</span>

                    <h2>
                        <?= e($latestQueue['queue_number']) ?>
                    </h2>
                </div>

                <div>
                    <span>Queue Date</span>

                    <h4>
                        <?= e($latestQueue['queue_date']) ?>
                    </h4>
                </div>

                <div>
                    <span>Queue Status</span>

                    <h4>
                        <?= e(
                            ucwords(
                                str_replace(
                                    '_',
                                    ' ',
                                    $latestQueue['queue_status']
                                )
                            )
                        ) ?>
                    </h4>
                </div>

                <div>
                    <span>Doctor</span>

                    <h4>
                        <?= e($latestQueue['doctor_name']) ?>
                    </h4>
                </div>

            </div>

        <?php endif; ?>

    </section>


    <!-- APPOINTMENT HISTORY -->

    <section class="dashboard-section">

        <div class="section-heading">
            <h3>Recent Appointment History</h3>
        </div>

        <?php if (empty($appointments)): ?>

            <div class="empty-state">
                No appointment history available.
            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach (array_slice($appointments, 0, 5) as $appointment): ?>

                        <tr>

                            <td>
                                <?= e($appointment['doctor_name']) ?>
                            </td>

                            <td>
                                <?= e($appointment['appointment_date']) ?>
                            </td>

                            <td>
                                <?= e(date(
                                    'h:i A',
                                    strtotime($appointment['appointment_time'])
                                )) ?>
                            </td>

                            <td>
                                <?= e(ucwords(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $appointment['status']
                                    )
                                )) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</div>
