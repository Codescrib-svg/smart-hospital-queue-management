
<?php

/*
|--------------------------------------------------------------------------
| PATIENT SERVICE
|--------------------------------------------------------------------------
| Handles patient profiles, appointments and queue records.
*/


/**
 * Retrieve a patient's profile.
 */
function getPatientProfile(PDO $pdo, int $userId): ?array
{
    $sql = "
        SELECT
            p.patient_id,
            p.user_id,
            p.full_name,
            p.gender,
            p.phone,
            p.email,
            p.created_at,
            u.username,
            u.is_active
        FROM patients p
        INNER JOIN users u
            ON p.user_id = u.user_id
        WHERE p.user_id = :user_id
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $userId]);

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return $result ?: null;
}


/**
 * Update patient profile.
 */
function updatePatientProfile(
    PDO $pdo,
    int $userId,
    array $data
): bool {

    try {
        $pdo->beginTransaction();

        // Update patient information.
        $patientSql = "
            UPDATE patients
            SET
                full_name = :full_name,
                gender = :gender,
                phone = :phone,
                email = :email
            WHERE user_id = :user_id
        ";

        $patientStmt = $pdo->prepare($patientSql);

        $patientStmt->execute([
            ':full_name' => $data['full_name'],
            ':gender' => $data['gender'],
            ':phone' => $data['phone'],
            ':email' => $data['email'],
            ':user_id' => $userId
        ]);

        // Keep the central account email synchronized.
        $userSql = "
            UPDATE users
            SET email = :email
            WHERE user_id = :user_id
        ";

        $userStmt = $pdo->prepare($userSql);

        $userStmt->execute([
            ':email' => $data['email'],
            ':user_id' => $userId
        ]);

        $pdo->commit();

        return true;

    } catch (Throwable $exception) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}


/**
 * Retrieve all appointments belonging to a patient.
 */

function getPatientAppointments(
    PDO $pdo,
    int $userId
): array {

    $sql = "
        SELECT
            a.appointment_id,
            a.patient_id,
            a.doctor_id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            a.notes,
            a.created_at,
            d.full_name AS doctor_name,
            d.specialization
        FROM appointments a
        INNER JOIN patients p
            ON a.patient_id = p.patient_id
        INNER JOIN doctors d
            ON a.doctor_id = d.doctor_id
        WHERE p.user_id = :user_id
        ORDER BY
            a.appointment_date DESC,
            a.appointment_time DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $userId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getUpcomingAppointments(
    PDO $pdo,
    int $userId
): array {

    $sql = "
        SELECT
            a.appointment_id,
            a.patient_id,
            a.doctor_id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            a.notes,
            d.full_name AS doctor_name,
            d.specialization
        FROM appointments a
        INNER JOIN patients p
            ON a.patient_id = p.patient_id
        INNER JOIN doctors d
            ON a.doctor_id = d.doctor_id
        WHERE
            p.user_id = :user_id
            AND a.appointment_date >= CURDATE()
            AND a.status IN ('pending', 'confirmed')
        ORDER BY
            a.appointment_date ASC,
            a.appointment_time ASC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':user_id' => $userId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Retrieve a patient's queue records.
 */
function getPatientQueue(
    PDO $pdo,
    int $userId
): array {

    $sql = "
        SELECT
            q.queue_id,
            q.queue_number,
            q.queue_date,
            q.queue_status,
            d.full_name AS doctor_name
        FROM queue q
        INNER JOIN appointments a
            ON q.appointment_id = a.appointment_id
        INNER JOIN patients p
            ON a.patient_id = p.patient_id
        INNER JOIN doctors d
            ON a.doctor_id = d.doctor_id
        WHERE p.user_id = :user_id
        ORDER BY
            q.queue_date DESC,
            q.queue_id DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $userId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


/**
 * Search the patient directory.
 */
function searchPatients(
    PDO $pdo,
    string $search = ''
): array {

    $sql = "
        SELECT
            p.patient_id,
            p.full_name,
            p.gender,
            p.phone,
            p.email,
            p.created_at,
            u.username
        FROM patients p
        INNER JOIN users u
            ON p.user_id = u.user_id
        WHERE
            p.full_name LIKE :name
            OR p.phone LIKE :phone
            OR p.email LIKE :email
            OR u.username LIKE :username
        ORDER BY p.created_at DESC
        LIMIT 100
    ";

    $term = '%' . $search . '%';

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':name' => $term,
        ':phone' => $term,
        ':email' => $term,
        ':username' => $term
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
