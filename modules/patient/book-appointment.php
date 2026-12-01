
<?php

if (
    !isset($user) ||
    ($user['role'] ?? '') !== 'patient'
) {
    http_response_code(403);
    exit('Access denied.');
}

$pdo = getDatabaseConnection();

$doctors = getAvailableDoctors($pdo);

// Only active appointments should block a doctor's time slot.
$bookedStmt = $pdo->prepare("
    SELECT doctor_id, appointment_date, appointment_time
    FROM appointments
    WHERE appointment_date >= CURDATE()
      AND status IN ('pending', 'confirmed')
");

$bookedStmt->execute();

$bookedSlots = [];

foreach ($bookedStmt->fetchAll(PDO::FETCH_ASSOC) as $booking) {
    $key = $booking['doctor_id'] . '|'
         . $booking['appointment_date'] . '|'
         . substr($booking['appointment_time'], 0, 5);

    $bookedSlots[$key] = true;
}

?>

<div class="container mt-4">

    <div class="dashboard-card">

        <h2>Book an Appointment</h2>

        <p class="text-muted">
            Select a doctor and choose an available appointment time.
            Appointments are scheduled in 30-minute intervals.
        </p>

        <?php if (empty($doctors)): ?>

            <div class="alert alert-info">
                No doctors are currently available.
            </div>

        <?php else: ?>

            <?php foreach ($doctors as $doctor): ?>

                <?php
                $schedules = getDoctorSchedules(
                    $pdo,
                    (int) $doctor['doctor_id']
                );
                ?>

                <div class="card mb-4">

                    <div class="card-body">

                        <h4>
                            <?= e($doctor['full_name']) ?>
                        </h4>

                        <p>
                            <strong>Specialization:</strong>
                            <?= e($doctor['specialization']) ?>
                        </p>

                        <p>
                            <strong>Phone:</strong>
                            <?= e($doctor['phone'] ?? 'Not provided') ?>
                        </p>

                        <?php if (empty($schedules)): ?>

                            <div class="alert alert-secondary">
                                No upcoming schedules available.
                            </div>

                        <?php else: ?>

                            <?php foreach ($schedules as $schedule): ?>

                                <?php
                                $start = new DateTime(
                                    $schedule['available_date'] . ' '
                                    . $schedule['start_time']
                                );

                                $end = new DateTime(
                                    $schedule['available_date'] . ' '
                                    . $schedule['end_time']
                                );

                                $now = new DateTime();

                                ?>

                                <h5 class="mt-3">
                                    <?= e(date(
                                        'd M Y',
                                        strtotime($schedule['available_date'])
                                    )) ?>
                                </h5>

                                <div class="d-flex flex-wrap gap-2">

                                    <?php

                                    $slot = clone $start;

                                    while (
                                        (clone $slot)->modify('+30 minutes') <= $end
                                    ):

                                        $slotEnd = (clone $slot)->modify(
                                            '+30 minutes'
                                        );

                                        $timeValue = $slot->format('H:i');
                                        $notesInputId = 'appointment-notes-'
                                            . (int) $doctor['doctor_id'] . '-'
                                            . (int) $schedule['schedule_id'] . '-'
                                            . str_replace(':', '', $timeValue);

                                        $bookingKey =
                                            $doctor['doctor_id'] . '|'
                                            . $schedule['available_date'] . '|'
                                            . $timeValue;

                                        $isBooked = isset(
                                            $bookedSlots[$bookingKey]
                                        );

                                        $isPast = $slot <= $now;

                                        ?>

                                        <?php if (!$isBooked && !$isPast): ?>

                                            <form
                                                method="POST"
                                                action="index.php?page=book-appointment"
                                                class="border rounded p-2 mb-2"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="book_appointment"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e(csrf_token()) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="doctor_id"
                                                    value="<?= (int) $doctor['doctor_id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="appointment_date"
                                                    value="<?= e($schedule['available_date']) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="appointment_time"
                                                    value="<?= e($timeValue) ?>"
                                                >

                                                <table class="table table-sm align-middle mb-2">
                                                    <thead>
                                                        <tr>
                                                            <th scope="col">Field</th>
                                                            <th scope="col">Value</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <th scope="row">Doctor</th>
                                                            <td><?= e($doctor['full_name']) ?></td>
                                                        </tr>
                                                        <tr>
                                                            <th scope="row">Date</th>
                                                            <td><?= e(date(
                                                                'd F Y',
                                                                strtotime($schedule['available_date'])
                                                            )) ?></td>
                                                        </tr>
                                                        <tr>
                                                            <th scope="row">Time</th>
                                                            <td><?= e($slot->format('h:i A')) ?></td>
                                                        </tr>
                                                        <tr>
                                                            <th scope="row">
                                                                <label for="<?= e($notesInputId) ?>">
                                                                    Notes
                                                                </label>
                                                            </th>
                                                            <td>
                                                                <input
                                                                    type="text"
                                                                    name="notes"
                                                                    id="<?= e($notesInputId) ?>"
                                                                    class="form-control form-control-sm"
                                                                    maxlength="255"
                                                                    placeholder=""
                                                                >
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>

                                                <button
                                                    type="submit"
                                                    class="btn btn-primary btn-sm"
                                                >
                                                    Book this time
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <span class="badge bg-secondary p-2 mb-2">
                                                <?= e($slot->format('h:i A')) ?>
                                                <?= $isBooked ? '- Booked' : '- Past' ?>
                                            </span>

                                        <?php endif; ?>

                                        <?php
                                        $slot->modify('+30 minutes');
                                        ?>

                                    <?php endwhile; ?>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

        <a
            href="index.php?page=doctors"
            class="btn btn-secondary"
        >
            Back to Doctors
        </a>

    </div>

</div>
