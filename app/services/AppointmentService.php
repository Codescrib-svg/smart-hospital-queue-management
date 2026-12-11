
<?php

/**
 * Create an appointment for a registered patient.
 *
 * Returns true when the appointment is successfully created.
 */
function createPatientAppointment(
    PDO $pdo,
    int $userId,
    int $doctorId,
    string $appointmentDate,
    string $appointmentTime,
    string $notes = ''
): bool {

    // Validate date.
    $date = DateTime::createFromFormat('!Y-m-d', $appointmentDate);

    if (!$date || $date->format('Y-m-d') !== $appointmentDate) {
        throw new InvalidArgumentException('Invalid appointment date.');
    }

    // Validate time.
    $time = DateTime::createFromFormat('!H:i', $appointmentTime);

    if (!$time || $time->format('H:i') !== $appointmentTime) {
        throw new InvalidArgumentException('Invalid appointment time.');
    }

    // Only allow 30-minute intervals.
    $minutes = (int) $time->format('i');

    if (!in_array($minutes, [0, 30], true)) {
        throw new InvalidArgumentException(
            'Appointments must use 30-minute intervals.'
        );
    }

    if (strlen($notes) > 255) {
        throw new InvalidArgumentException(
            'Appointment notes cannot exceed 255 characters.'
        );
    }

    $appointmentDateTime = DateTime::createFromFormat(
        '!Y-m-d H:i',
        $appointmentDate . ' ' . $appointmentTime
    );

    if ($appointmentDateTime <= new DateTime()) {
        throw new InvalidArgumentException(
            'You cannot book an appointment in the past.'
        );
    }

    // Begin transaction.
    $pdo->beginTransaction();

    try {

        // Lock the patient's record to serialize booking requests
        // from the same patient.
        $patientStmt = $pdo->prepare("
            SELECT patient_id
            FROM patients
            WHERE user_id = :user_id
            LIMIT 1
            FOR UPDATE
        ");

        $patientStmt->execute([
            ':user_id' => $userId
        ]);

        $patientId = $patientStmt->fetchColumn();

        if (!$patientId) {
            throw new RuntimeException('Patient profile not found.');
        }

        // Check for an existing active appointment on this date.
        $existingAppointmentStmt = $pdo->prepare("
            SELECT appointment_id
            FROM appointments
            WHERE patient_id = :patient_id
              AND appointment_date = :appointment_date
              AND status IN ('pending', 'confirmed')
            LIMIT 1
        ");

        $existingAppointmentStmt->execute([
            ':patient_id' => $patientId,
            ':appointment_date' => $appointmentDate
        ]);

        if ($existingAppointmentStmt->fetchColumn()) {
            throw new InvalidArgumentException(
                'You already have an active appointment on this date. Please choose another date.'
            );
        }

        // Confirm that the doctor is available.
        $doctorStmt = $pdo->prepare("
            SELECT doctor_id
            FROM doctors
            WHERE doctor_id = :doctor_id
              AND is_available = 1
            LIMIT 1
        ");

        $doctorStmt->execute([
            ':doctor_id' => $doctorId
        ]);

        if (!$doctorStmt->fetchColumn()) {
            throw new InvalidArgumentException(
                'The selected doctor is unavailable.'
            );
        }

        // Confirm that the selected time falls within the schedule.
        $scheduleStmt = $pdo->prepare("
            SELECT schedule_id
            FROM doctor_schedules
            WHERE doctor_id = :doctor_id
              AND available_date = :appointment_date
              AND status = 'available'
              AND start_time <= :appointment_start_time
              AND end_time >= ADDTIME(
                  :appointment_end_check_time,
                  '00:30:00'
              )
            LIMIT 1
        ");

        $scheduleStmt->execute([
            ':doctor_id' => $doctorId,
            ':appointment_date' => $appointmentDate,
            ':appointment_start_time' => $appointmentTime . ':00',
            ':appointment_end_check_time' => $appointmentTime . ':00'
        ]);

        if (!$scheduleStmt->fetchColumn()) {
            throw new InvalidArgumentException(
                'The selected time is outside the doctor\'s available schedule.'
            );
        }

        // Insert appointment.
        $insertStmt = $pdo->prepare("
            INSERT INTO appointments (
                patient_id,
                doctor_id,
                appointment_date,
                appointment_time,
                status,
                notes
            ) VALUES (
                :patient_id,
                :doctor_id,
                :appointment_date,
                :appointment_time,
                'pending',
                :notes
            )
        ");

        $success = $insertStmt->execute([
            ':patient_id' => $patientId,
            ':doctor_id' => $doctorId,
            ':appointment_date' => $appointmentDate,
            ':appointment_time' => $appointmentTime . ':00',
            ':notes' => $notes !== '' ? $notes : null
        ]);

        if (!$success) {
            throw new RuntimeException('Appointment insertion failed.');
        }

        // Commit transaction.
        $pdo->commit();

        return true;

    } catch (Throwable $exception) {

        // Undo database changes if anything fails.
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}

/**
 * Cancel a future appointment belonging to the logged-in patient.
 *
 * Returns true when the appointment is successfully cancelled.
 */
function cancelPatientAppointment(
    PDO $pdo,
    int $userId,
    int $appointmentId
): bool {

    if ($userId <= 0 || $appointmentId <= 0) {
        throw new InvalidArgumentException(
            'Invalid appointment details.'
        );
    }

    $pdo->beginTransaction();

    try {

        // Lock the appointment and verify patient ownership.
        $appointmentStmt = $pdo->prepare("
            SELECT
                a.appointment_id,
                a.appointment_date,
                a.appointment_time,
                a.status
            FROM appointments a
            INNER JOIN patients p
                ON p.patient_id = a.patient_id
            WHERE a.appointment_id = :appointment_id
              AND p.user_id = :user_id
            LIMIT 1
            FOR UPDATE
        ");

        $appointmentStmt->execute([
            ':appointment_id' => $appointmentId,
            ':user_id' => $userId
        ]);

        $appointment = $appointmentStmt->fetch(PDO::FETCH_ASSOC);

        if (!$appointment) {
            throw new InvalidArgumentException(
                'Appointment not found or access denied.'
            );
        }

        // Only pending and confirmed appointments can be cancelled.
        if (!in_array(
            $appointment['status'],
            ['pending', 'confirmed'],
            true
        )) {
            throw new InvalidArgumentException(
                'This appointment cannot be cancelled.'
            );
        }

        // Reject appointments that have already started.
        $appointmentDateTime = new DateTime(
            $appointment['appointment_date'] . ' ' .
            $appointment['appointment_time']
        );

        if ($appointmentDateTime <= new DateTime()) {
            throw new InvalidArgumentException(
                'Past appointments cannot be cancelled.'
            );
        }

        // Update the appointment without deleting its history.
        $updateStmt = $pdo->prepare("
            UPDATE appointments
            SET status = 'cancelled',
                updated_at = CURRENT_TIMESTAMP
            WHERE appointment_id = :appointment_id
              AND status IN ('pending', 'confirmed')
        ");

        $updateStmt->execute([
            ':appointment_id' => $appointmentId
        ]);

        if ($updateStmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Appointment cancellation failed.'
            );
        }

        $pdo->commit();

        return true;

    } catch (Throwable $exception) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}

// =====================================================
// RECEPTIONIST: VIEW APPOINTMENTS
// =====================================================

/**
 * Expire pending appointments whose scheduled dates have passed.
 *
 * Confirmed appointments are not affected.
 */
function expirePastPendingAppointments(PDO $pdo): int
{
    $stmt = $pdo->prepare("
        UPDATE appointments
        SET status = 'expired',
            updated_at = CURRENT_TIMESTAMP
        WHERE status = 'pending'
          AND appointment_date < CURDATE()
    ");

    $stmt->execute();

    return $stmt->rowCount();
}

function getReceptionAppointments(PDO $pdo): array
{
    // Automatically expire overdue pending appointments.
    expirePastPendingAppointments($pdo);

    $sql = "
        SELECT
            a.appointment_id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            a.notes,
            p.full_name AS patient_name,
            p.phone AS patient_phone,
            d.full_name AS doctor_name,
            d.specialization,
            q.queue_id,
            q.queue_number,
            q.queue_status
        FROM appointments a
        INNER JOIN patients p
            ON p.patient_id = a.patient_id
        INNER JOIN doctors d
            ON d.doctor_id = a.doctor_id
        LEFT JOIN queue q
            ON q.appointment_id = a.appointment_id
        ORDER BY
            a.appointment_date DESC,
            a.appointment_time ASC
    ";

    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

// =====================================================
// RECEPTIONIST: CONFIRM APPOINTMENT
// =====================================================

function confirmPatientAppointment(
    PDO $pdo,
    int $appointmentId
): bool {
    if ($appointmentId <= 0) {
        throw new InvalidArgumentException('Invalid appointment.');
    }

    $stmt = $pdo->prepare("
        UPDATE appointments
        SET status = 'confirmed',
            updated_at = CURRENT_TIMESTAMP
        WHERE appointment_id = :appointment_id
          AND status = 'pending'
          AND appointment_date >= CURDATE()
    ");

    $stmt->execute([
        ':appointment_id' => $appointmentId
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new InvalidArgumentException(
            'This appointment cannot be confirmed. It may already be processed or its date has passed.'
        );
    }

    return true;
}

// =====================================================
// RECEPTIONIST: CHECK IN PATIENT AND ASSIGN QUEUE NUMBER
// =====================================================

function checkInPatientAppointment(
    PDO $pdo,
    int $appointmentId
): int {
    if ($appointmentId <= 0) {
        throw new InvalidArgumentException('Invalid appointment.');
    }

    $today = date('Y-m-d');
    $lockName = 'hospital_queue_' . $today;
    $lockAcquired = false;

    try {
        // Serialize queue number generation for today's queue.
        $lockStmt = $pdo->prepare("
            SELECT GET_LOCK(:lock_name, 10)
        ");

        $lockStmt->execute([
            ':lock_name' => $lockName
        ]);

        $lockAcquired = ((int) $lockStmt->fetchColumn() === 1);

        if (!$lockAcquired) {
            throw new RuntimeException(
                'The queue is busy. Please try again.'
            );
        }

        $pdo->beginTransaction();

        $appointmentStmt = $pdo->prepare("
            SELECT
                appointment_id,
                appointment_date,
                status
            FROM appointments
            WHERE appointment_id = :appointment_id
            LIMIT 1
            FOR UPDATE
        ");

        $appointmentStmt->execute([
            ':appointment_id' => $appointmentId
        ]);

        $appointment = $appointmentStmt->fetch(PDO::FETCH_ASSOC);

        if (!$appointment) {
            throw new InvalidArgumentException(
                'Appointment not found.'
            );
        }

        if ($appointment['status'] !== 'confirmed') {
            throw new InvalidArgumentException(
                'Only confirmed appointments can be checked in.'
            );
        }

        if ($appointment['appointment_date'] !== $today) {
            throw new InvalidArgumentException(
                'Only appointments scheduled for today can be checked in.'
            );
        }

        $existingStmt = $pdo->prepare("
            SELECT queue_id
            FROM queue
            WHERE appointment_id = :appointment_id
            LIMIT 1
        ");

        $existingStmt->execute([
            ':appointment_id' => $appointmentId
        ]);

        if ($existingStmt->fetch()) {
            throw new InvalidArgumentException(
                'This patient has already been checked in.'
            );
        }

        $numberStmt = $pdo->prepare("
            SELECT COALESCE(MAX(queue_number), 0) + 1
            FROM queue
            WHERE queue_date = :queue_date
        ");

        $numberStmt->execute([
            ':queue_date' => $today
        ]);

        $queueNumber = (int) $numberStmt->fetchColumn();

        $insertStmt = $pdo->prepare("
            INSERT INTO queue (
                appointment_id,
                queue_number,
                queue_date,
                queue_status,
                checked_in_at
            ) VALUES (
                :appointment_id,
                :queue_number,
                :queue_date,
                'waiting',
                CURRENT_TIMESTAMP
            )
        ");

        $insertStmt->execute([
            ':appointment_id' => $appointmentId,
            ':queue_number' => $queueNumber,
            ':queue_date' => $today
        ]);

        $pdo->commit();

        return $queueNumber;

    } catch (Throwable $exception) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;

    } finally {

        if ($lockAcquired) {
            $releaseStmt = $pdo->prepare("
                SELECT RELEASE_LOCK(:lock_name)
            ");

            $releaseStmt->execute([
                ':lock_name' => $lockName
            ]);
        }
    }
}

// =====================================================
// RECEPTIONIST: GET TODAY'S QUEUE
// =====================================================

function getTodayQueue(PDO $pdo): array
{
    $sql = "
        SELECT
            q.queue_id,
            q.queue_number,
            q.queue_status,
            q.checked_in_at,
            q.called_at,
            a.appointment_time,
            p.full_name AS patient_name,
            p.phone AS patient_phone,
            d.full_name AS doctor_name,
            d.specialization
        FROM queue q
        INNER JOIN appointments a
            ON a.appointment_id = q.appointment_id
        INNER JOIN patients p
            ON p.patient_id = a.patient_id
        INNER JOIN doctors d
            ON d.doctor_id = a.doctor_id
        WHERE q.queue_date = CURDATE()
        ORDER BY q.queue_number ASC
    ";

    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

// =====================================================
// RECEPTIONIST: UPDATE QUEUE STATUS
// =====================================================

function updateQueueStatus(
    PDO $pdo,
    int $queueId,
    string $newStatus
): bool {
    if ($queueId <= 0) {
        throw new InvalidArgumentException('Invalid queue record.');
    }

    $allowedTransitions = [
        'waiting' => ['called', 'skipped'],
        'called' => ['in_consultation', 'skipped'],
        'in_consultation' => ['completed'],
        'completed' => [],
        'skipped' => []
    ];

    if (!array_key_exists($newStatus, [
        'called' => true,
        'in_consultation' => true,
        'completed' => true,
        'skipped' => true
    ])) {
        throw new InvalidArgumentException(
            'Invalid queue status.'
        );
    }

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare("
            SELECT
                queue_id,
                appointment_id,
                queue_status
            FROM queue
            WHERE queue_id = :queue_id
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->execute([
            ':queue_id' => $queueId
        ]);

        $queue = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$queue) {
            throw new InvalidArgumentException(
                'Queue record not found.'
            );
        }

        $currentStatus = $queue['queue_status'];

        if (!in_array(
            $newStatus,
            $allowedTransitions[$currentStatus],
            true
        )) {
            throw new InvalidArgumentException(
                'This queue status change is not permitted.'
            );
        }

        $calledAt = $newStatus === 'called'
            ? ', called_at = CURRENT_TIMESTAMP'
            : '';

        $completedAt = $newStatus === 'completed'
            ? ', completed_at = CURRENT_TIMESTAMP'
            : '';

        $updateStmt = $pdo->prepare("
            UPDATE queue
            SET queue_status = :new_status
                $calledAt
                $completedAt
            WHERE queue_id = :queue_id
        ");

        $updateStmt->execute([
            ':new_status' => $newStatus,
            ':queue_id' => $queueId
        ]);

        if ($newStatus === 'completed') {
            $appointmentStmt = $pdo->prepare("
                UPDATE appointments
                SET status = 'completed',
                    updated_at = CURRENT_TIMESTAMP
                WHERE appointment_id = :appointment_id
                  AND status = 'confirmed'
            ");

            $appointmentStmt->execute([
                ':appointment_id' => $queue['appointment_id']
            ]);

            if ($appointmentStmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'The appointment could not be marked as completed.'
                );
            }
        }

        $pdo->commit();

        return true;

    } catch (Throwable $exception) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}
