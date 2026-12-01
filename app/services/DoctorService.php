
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
            schedule_id,
            doctor_id,
            available_date,
            start_time,
            end_time
        FROM doctor_schedules
        WHERE doctor_id = :doctor_id
          AND status = 'available'
          AND available_date >= CURDATE()
        ORDER BY available_date ASC, start_time ASC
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
