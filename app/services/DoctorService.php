
<?php

/**
 * Retrieve all doctors who are currently available.
 */
function getAvailableDoctors(PDO $pdo): array
{
    $sql = "
        SELECT
            doctor_id,
            full_name,
            specialization,
            phone
        FROM doctors
        WHERE is_available = 1
        ORDER BY full_name ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


/**
 * Retrieve future available schedules for a specific doctor.
 */
function getDoctorSchedules(PDO $pdo, int $doctorId): array
{
    $sql = "
        SELECT
            ds.schedule_id,
            ds.doctor_id,
            ds.available_date,
            ds.start_time,
            ds.end_time
        FROM doctor_schedules ds
        INNER JOIN doctors d
            ON d.doctor_id = ds.doctor_id
        WHERE ds.doctor_id = :doctor_id
          AND ds.status = 'available'
          AND d.is_available = 1
          AND ds.available_date >= CURDATE()
        ORDER BY
            ds.available_date ASC,
            ds.start_time ASC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':doctor_id' => $doctorId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Retrieve one available doctor by ID.
 */
function getDoctorById(PDO $pdo, int $doctorId): ?array
{
    $sql = "
        SELECT
            doctor_id,
            full_name,
            specialization,
            phone
        FROM doctors
        WHERE doctor_id = :doctor_id
          AND is_available = 1
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':doctor_id' => $doctorId
    ]);

    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);

    return $doctor ?: null;
}


/**
 * Retrieve the logged-in doctor's dashboard information.
 */
function getDoctorDashboardData(PDO $pdo, int $userId): array
{
    // Find the doctor record linked to this user account.
    $doctorStmt = $pdo->prepare("
        SELECT
            doctor_id,
            full_name,
            specialization,
            phone,
            is_available
        FROM doctors
        WHERE user_id = :user_id
        LIMIT 1
    ");

    $doctorStmt->execute([
        ':user_id' => $userId
    ]);

    $doctor = $doctorStmt->fetch(PDO::FETCH_ASSOC);

    if (!$doctor) {
        return [
            'doctor' => null,
            'appointments' => [],
            'pending' => [],
            'completed' => []
        ];
    }

    // Retrieve today's appointments assigned to this doctor.
    $appointmentStmt = $pdo->prepare("
        SELECT
            a.appointment_id,
            a.appointment_date,
            a.appointment_time,
            a.status AS appointment_status,
            a.notes,
            p.full_name AS patient_name,
            p.phone AS patient_phone,
            p.email AS patient_email,
            q.queue_number,
            q.queue_status
        FROM appointments a
        INNER JOIN patients p
            ON p.patient_id = a.patient_id
        LEFT JOIN queue q
            ON q.appointment_id = a.appointment_id
        WHERE a.doctor_id = :doctor_id
          AND a.appointment_date = CURDATE()
          AND a.status NOT IN ('cancelled', 'no_show')
        ORDER BY a.appointment_time ASC
    ");

    $appointmentStmt->execute([
        ':doctor_id' => (int) $doctor['doctor_id']
    ]);

    $appointments = $appointmentStmt->fetchAll(PDO::FETCH_ASSOC);

    // Separate pending and completed consultations.
    $pending = [];
    $completed = [];

    foreach ($appointments as $appointment) {
        if ($appointment['appointment_status'] === 'completed'
            || $appointment['queue_status'] === 'completed') {

            $completed[] = $appointment;

        } elseif (
            $appointment['appointment_status'] === 'confirmed'
            && !in_array(
                $appointment['queue_status'],
                ['skipped'],
                true
            )
        ) {
            $pending[] = $appointment;
        }
    }

    return [
        'doctor' => $doctor,
        'appointments' => $appointments,
        'pending' => $pending,
        'completed' => $completed
    ];
}

/**
 * Retrieve a doctor's upcoming appointments.
 */
function getDoctorUpcomingAppointments(PDO $pdo, int $doctorId): array
{
    $stmt = $pdo->prepare("
        SELECT
            a.appointment_id,
            a.appointment_date,
            a.appointment_time,
            a.status AS appointment_status,
            a.notes,
            p.full_name AS patient_name,
            p.phone AS patient_phone,
            q.queue_number,
            q.queue_status
        FROM appointments a
        INNER JOIN patients p
            ON p.patient_id = a.patient_id
        LEFT JOIN queue q
            ON q.appointment_id = a.appointment_id
        WHERE a.doctor_id = :doctor_id
          AND a.appointment_date > CURDATE()
          AND a.status IN ('pending', 'confirmed')
        ORDER BY
            a.appointment_date ASC,
            a.appointment_time ASC
        LIMIT 20
    ");

    $stmt->execute([
        ':doctor_id' => $doctorId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Retrieve a doctor's recent appointment history.
 */
function getDoctorAppointmentHistory(PDO $pdo, int $doctorId): array
{
    $stmt = $pdo->prepare("
        SELECT
            a.appointment_id,
            a.appointment_date,
            a.appointment_time,
            a.status AS appointment_status,
            p.full_name AS patient_name,
            p.phone AS patient_phone,
            q.queue_number,
            q.queue_status
        FROM appointments a
        INNER JOIN patients p
            ON p.patient_id = a.patient_id
        LEFT JOIN queue q
            ON q.appointment_id = a.appointment_id
        WHERE a.doctor_id = :doctor_id
          AND (
              a.appointment_date < CURDATE()
              OR a.status IN (
                  'completed',
                  'cancelled',
                  'no_show',
                  'expired'
              )
          )
        ORDER BY
            a.appointment_date DESC,
            a.appointment_time DESC
        LIMIT 20
    ");

    $stmt->execute([
        ':doctor_id' => $doctorId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Retrieve appointment details belonging to a specific doctor.
 */
function getDoctorAppointmentDetails(
    PDO $pdo,
    int $userId,
    int $appointmentId
): ?array {
    $stmt = $pdo->prepare("
        SELECT
            a.appointment_id,
            a.appointment_date,
            a.appointment_time,
            a.status AS appointment_status,
            a.notes,
            p.full_name AS patient_name,
            p.phone AS patient_phone,
            p.email AS patient_email,
            q.queue_number,
            q.queue_status,
            q.checked_in_at,
            q.called_at,
            q.completed_at,
            d.full_name AS doctor_name,
            d.specialization
        FROM appointments a
        INNER JOIN doctors d
            ON d.doctor_id = a.doctor_id
        INNER JOIN patients p
            ON p.patient_id = a.patient_id
        INNER JOIN users u
            ON u.user_id = d.user_id
        LEFT JOIN queue q
            ON q.appointment_id = a.appointment_id
        WHERE a.appointment_id = :appointment_id
          AND u.user_id = :user_id
          AND u.role = 'doctor'
        LIMIT 1
    ");

    $stmt->execute([
        ':appointment_id' => $appointmentId,
        ':user_id' => $userId
    ]);

    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

    return $appointment ?: null;
}


/**
 * Retrieve all doctors, including those marked unavailable.
 */
function getAdminDoctorList(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT
            doctor_id,
            user_id,
            full_name,
            specialization,
            phone,
            is_available
        FROM doctors
        ORDER BY full_name ASC
    ");

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


/**
 * Retrieve all doctor schedules for administrator management.
 */
function getAdminDoctorSchedules(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT
            s.schedule_id,
            s.doctor_id,
            s.available_date,
            s.start_time,
            s.end_time,
            s.status,
            d.full_name AS doctor_name,
            d.specialization
        FROM doctor_schedules s
        INNER JOIN doctors d
            ON d.doctor_id = s.doctor_id
        ORDER BY
            s.available_date DESC,
            s.start_time ASC,
            d.full_name ASC
    ");

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


/**
 * Retrieve one schedule for administrator editing.
 */
function getDoctorScheduleForAdmin(
    PDO $pdo,
    int $scheduleId
): ?array {
    if ($scheduleId < 1) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT
            schedule_id,
            doctor_id,
            available_date,
            start_time,
            end_time,
            status
        FROM doctor_schedules
        WHERE schedule_id = :schedule_id
        LIMIT 1
    ");

    $stmt->execute([
        ':schedule_id' => $scheduleId
    ]);

    $schedule = $stmt->fetch(PDO::FETCH_ASSOC);

    return $schedule ?: null;
}


/**
 * Validate administrator schedule input.
 */
function validateAdminScheduleData(array $data): array
{
    $doctorId = filter_var(
        $data['doctor_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $date = trim($data['available_date'] ?? '');
    $startTime = trim($data['start_time'] ?? '');
    $endTime = trim($data['end_time'] ?? '');
    $status = trim($data['status'] ?? 'available');

    if (!$doctorId || $doctorId < 1) {
        throw new InvalidArgumentException(
            'Please select a valid doctor.'
        );
    }

    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    if (
        !$dateObject
        || $dateObject->format('Y-m-d') !== $date
    ) {
        throw new InvalidArgumentException(
            'Please provide a valid schedule date.'
        );
    }

    if (
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $startTime)
        || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $endTime)
    ) {
        throw new InvalidArgumentException(
            'Please provide valid start and end times.'
        );
    }

    if ($startTime >= $endTime) {
        throw new InvalidArgumentException(
            'The end time must be later than the start time.'
        );
    }

    if (!in_array($status, ['available', 'unavailable'], true)) {
        throw new InvalidArgumentException(
            'Invalid schedule status.'
        );
    }

    return [
        'doctor_id' => (int) $doctorId,
        'available_date' => $date,
        'start_time' => $startTime . ':00',
        'end_time' => $endTime . ':00',
        'status' => $status
    ];
}


/**
 * Prevent overlapping available schedules for the same doctor.
 */
function checkDoctorScheduleOverlap(
    PDO $pdo,
    array $data,
    ?int $excludeScheduleId = null
): bool {
    if ($data['status'] !== 'available') {
        return false;
    }

    $sql = "
        SELECT COUNT(*)
        FROM doctor_schedules
        WHERE doctor_id = :doctor_id
          AND available_date = :available_date
          AND status = 'available'
          AND start_time < :end_time
          AND end_time > :start_time
    ";

    $params = [
        ':doctor_id' => $data['doctor_id'],
        ':available_date' => $data['available_date'],
        ':start_time' => $data['start_time'],
        ':end_time' => $data['end_time']
    ];

    if ($excludeScheduleId !== null) {
        $sql .= " AND schedule_id <> :schedule_id";
        $params[':schedule_id'] = $excludeScheduleId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn() > 0;
}


/**
 * Create a doctor availability schedule.
 */
function createDoctorSchedule(
    PDO $pdo,
    array $data
): int {
    $schedule = validateAdminScheduleData($data);

    $doctorStmt = $pdo->prepare("
        SELECT doctor_id
        FROM doctors
        WHERE doctor_id = :doctor_id
        LIMIT 1
    ");

    $doctorStmt->execute([
        ':doctor_id' => $schedule['doctor_id']
    ]);

    if (!$doctorStmt->fetchColumn()) {
        throw new InvalidArgumentException(
            'The selected doctor does not exist.'
        );
    }

    if (checkDoctorScheduleOverlap($pdo, $schedule)) {
        throw new InvalidArgumentException(
            'This schedule overlaps an existing available schedule.'
        );
    }

    $stmt = $pdo->prepare("
        INSERT INTO doctor_schedules (
            doctor_id,
            available_date,
            start_time,
            end_time,
            status
        ) VALUES (
            :doctor_id,
            :available_date,
            :start_time,
            :end_time,
            :status
        )
    ");

    $stmt->execute($schedule);

    return (int) $pdo->lastInsertId();
}


/**
 * Update an existing doctor schedule.
 */
function updateDoctorSchedule(
    PDO $pdo,
    int $scheduleId,
    array $data
): bool {
    if ($scheduleId < 1) {
        throw new InvalidArgumentException(
            'Invalid schedule selected.'
        );
    }

    $schedule = validateAdminScheduleData($data);

    $existing = getDoctorScheduleForAdmin($pdo, $scheduleId);

    if (!$existing) {
        throw new InvalidArgumentException(
            'The selected schedule does not exist.'
        );
    }

    $doctorStmt = $pdo->prepare("
        SELECT doctor_id
        FROM doctors
        WHERE doctor_id = :doctor_id
        LIMIT 1
    ");

    $doctorStmt->execute([
        ':doctor_id' => $schedule['doctor_id']
    ]);

    if (!$doctorStmt->fetchColumn()) {
        throw new InvalidArgumentException(
            'The selected doctor does not exist.'
        );
    }

    if (
        checkDoctorScheduleOverlap(
            $pdo,
            $schedule,
            $scheduleId
        )
    ) {
        throw new InvalidArgumentException(
            'This schedule overlaps another available schedule.'
        );
    }

    $schedule['schedule_id'] = $scheduleId;

    $stmt = $pdo->prepare("
        UPDATE doctor_schedules
        SET
            doctor_id = :doctor_id,
            available_date = :available_date,
            start_time = :start_time,
            end_time = :end_time,
            status = :status
        WHERE schedule_id = :schedule_id
    ");

    $stmt->execute($schedule);

    return true;
}


/**
 * Delete a doctor schedule.
 */
function deleteDoctorSchedule(
    PDO $pdo,
    int $scheduleId
): bool {
    if ($scheduleId < 1) {
        throw new InvalidArgumentException(
            'Invalid schedule selected.'
        );
    }

    $stmt = $pdo->prepare("
        DELETE FROM doctor_schedules
        WHERE schedule_id = :schedule_id
    ");

    $stmt->execute([
        ':schedule_id' => $scheduleId
    ]);

    if ($stmt->rowCount() === 0) {
        throw new InvalidArgumentException(
            'The selected schedule does not exist.'
        );
    }

    return true;
}


/**
 * Change the general availability of a doctor.
 */
function updateDoctorAvailability(
    PDO $pdo,
    int $doctorId,
    int $isAvailable
): bool {
    if (
        $doctorId < 1
        || !in_array($isAvailable, [0, 1], true)
    ) {
        throw new InvalidArgumentException(
            'Invalid doctor availability information.'
        );
    }

    $stmt = $pdo->prepare("
        UPDATE doctors
        SET is_available = :is_available
        WHERE doctor_id = :doctor_id
    ");

    $stmt->execute([
        ':is_available' => $isAvailable,
        ':doctor_id' => $doctorId
    ]);

    if ($stmt->rowCount() === 0) {
        $check = $pdo->prepare("
            SELECT doctor_id
            FROM doctors
            WHERE doctor_id = :doctor_id
        ");

        $check->execute([
            ':doctor_id' => $doctorId
        ]);

        if (!$check->fetchColumn()) {
            throw new InvalidArgumentException(
                'The selected doctor does not exist.'
            );
        }
    }

    return true;
}
