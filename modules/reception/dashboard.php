<?php

$user = current_user();

if (!$user || ($user['role'] ?? '') !== 'receptionist') {
    http_response_code(403);
    exit('Access denied.');
}

$pdo = getDatabaseConnection();

$appointments = getReceptionAppointments($pdo);
$queue = getTodayQueue($pdo);

?>

<div class="dashboard-card">

    <h2>Receptionist Dashboard</h2>

    <p class="text-muted">
        Manage appointments, patient check-ins and the daily queue.
    </p>

    <h3>Appointment Management</h3>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Queue</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($appointments as $appointment): ?>

                <tr>
                    <td>
                        <?= e($appointment['patient_name']) ?>
                        <br>
                        <small>
                            <?= e($appointment['patient_phone'] ?? '') ?>
                        </small>
                    </td>

                    <td>
                        <?= e($appointment['doctor_name']) ?>
                        <br>
                        <small>
                            <?= e($appointment['specialization']) ?>
                        </small>
                    </td>

                    <td>
                        <?= e($appointment['appointment_date']) ?>
                    </td>

                    <td>
                        <?= e(substr($appointment['appointment_time'], 0, 5)) ?>
                    </td>

                    <td>
                        <?= e(ucfirst($appointment['status'])) ?>
                    </td>

                    <td>
                        <?php if ($appointment['queue_number'] !== null): ?>
                            #<?= e((string) $appointment['queue_number']) ?>
                            (<?= e($appointment['queue_status']) ?>)
                        <?php else: ?>
                            Not checked in
                        <?php endif; ?>
                    </td>

                    <td>

                        <?php if ($appointment['status'] === 'pending'): ?>

                            <form method="POST" action="index.php">
                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action"
                                       value="confirm_appointment">
                                <input type="hidden" name="appointment_id"
                                       value="<?= (int) $appointment['appointment_id'] ?>">

                                <button type="submit" class="btn btn-primary">
                                    Confirm
                                </button>
                            </form>

                        <?php elseif (
                            $appointment['status'] === 'confirmed' &&
                            $appointment['appointment_date'] === date('Y-m-d') &&
                            $appointment['queue_id'] === null
                        ): ?>

                            <form method="POST" action="index.php">
                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action"
                                       value="check_in_patient">
                                <input type="hidden" name="appointment_id"
                                       value="<?= (int) $appointment['appointment_id'] ?>">

                                <button type="submit" class="btn btn-success">
                                    Check In
                                </button>
                            </form>

                        <?php else: ?>

                            <span class="text-muted">—</span>

                        <?php endif; ?>

                    </td>
                </tr>

            <?php endforeach; ?>

            <?php if (empty($appointments)): ?>
                <tr>
                    <td colspan="7">No appointments found.</td>
                </tr>
            <?php endif; ?>

            </tbody>
        </table>
    </div>

</div>

<div class="dashboard-card">

    <h3>Today's Patient Queue</h3>

    <div class="table-responsive">
        <table class="table">

            <thead>
                <tr>
                    <th>Queue No.</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Appointment</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($queue as $item): ?>

                <tr>
                    <td>
                        <strong>#<?= (int) $item['queue_number'] ?></strong>
                    </td>

                    <td><?= e($item['patient_name']) ?></td>

                    <td><?= e($item['doctor_name']) ?></td>

                    <td>
                        <?= e(substr($item['appointment_time'], 0, 5)) ?>
                    </td>

                    <td>
                        <?= e(ucwords(str_replace(
                            '_',
                            ' ',
                            $item['queue_status']
                        ))) ?>
                    </td>

                    <td>

                        <?php
                        $nextAction = [
                            'waiting' => [
                                'status' => 'called',
                                'label' => 'Call Patient'
                            ],
                            'called' => [
                                'status' => 'in_consultation',
                                'label' => 'Start Consultation'
                            ],
                            'in_consultation' => [
                                'status' => 'completed',
                                'label' => 'Complete'
                            ]
                        ];
                        ?>

                        <?php if (isset($nextAction[$item['queue_status']])): ?>

                            <form method="POST" action="index.php">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">

                                <input type="hidden" name="action"
                                       value="update_queue_status">

                                <input type="hidden" name="queue_id"
                                       value="<?= (int) $item['queue_id'] ?>">

                                <input type="hidden" name="new_status"
                                       value="<?= e($nextAction[$item['queue_status']]['status']) ?>">

                                <button type="submit" class="btn btn-primary">
                                    <?= e($nextAction[$item['queue_status']]['label']) ?>
                                </button>

                            </form>

                        <?php elseif ($item['queue_status'] === 'skipped'): ?>

                            <span class="text-muted">Skipped</span>

                        <?php else: ?>

                            <span class="text-muted">Completed</span>

                        <?php endif; ?>

                        <?php if (in_array(
                            $item['queue_status'],
                            ['waiting', 'called'],
                            true
                        )): ?>

                            <form method="POST" action="index.php">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">

                                <input type="hidden" name="action"
                                       value="update_queue_status">

                                <input type="hidden" name="queue_id"
                                       value="<?= (int) $item['queue_id'] ?>">

                                <input type="hidden" name="new_status"
                                       value="skipped">

                                <button type="submit" class="btn btn-outline-danger">
                                    Skip
                                </button>

                            </form>

                        <?php endif; ?>

                    </td>
                </tr>

            <?php endforeach; ?>

            <?php if (empty($queue)): ?>
                <tr>
                    <td colspan="6">
                        No patients have checked in today.
                    </td>
                </tr>
            <?php endif; ?>

            </tbody>

        </table>
    </div>

</div>
