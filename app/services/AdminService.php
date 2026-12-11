<?php

/**
 * Retrieve hospital statistics for the administrator dashboard.
 */
function getAdminDashboardData(PDO $pdo): array
{
    $statisticsQuery = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM patients) AS total_patients,

            (SELECT COUNT(*) FROM doctors) AS total_doctors,

            (SELECT COUNT(*)
             FROM users
             WHERE role = 'receptionist'
               AND is_active = 1) AS total_receptionists,

            (SELECT COUNT(*)
             FROM appointments
             WHERE appointment_date = CURDATE()
               AND status NOT IN ('cancelled', 'no_show')
            ) AS today_appointments,

            (SELECT COUNT(*)
             FROM appointments
             WHERE status = 'pending'
            ) AS pending_appointments,

            (SELECT COUNT(*)
             FROM queue
             WHERE queue_date = CURDATE()
               AND queue_status = 'completed'
            ) AS completed_consultations
    ");

    $statistics = $statisticsQuery->fetch(PDO::FETCH_ASSOC);

    $recentQuery = $pdo->query("
        SELECT
            a.appointment_id,
            a.appointment_date,
            a.appointment_time,
            a.status AS appointment_status,
            p.full_name AS patient_name,
            d.full_name AS doctor_name,
            q.queue_number,
            q.queue_status
        FROM appointments a
        INNER JOIN patients p
            ON a.patient_id = p.patient_id
        INNER JOIN doctors d
            ON a.doctor_id = d.doctor_id
        LEFT JOIN queue q
            ON a.appointment_id = q.appointment_id
        ORDER BY a.appointment_date DESC,
                 a.appointment_time DESC
        LIMIT 10
    ");

    $recentAppointments = $recentQuery->fetchAll(PDO::FETCH_ASSOC);

    return [
        'statistics' => $statistics,
        'recent_appointments' => $recentAppointments
    ];
}

/**
 * Retrieve user accounts with optional search and role filters.
 */
function getAdminUsers(
    PDO $pdo,
    string $search = '',
    string $role = ''
): array {
    $sql = "
        SELECT
            user_id,
            username,
            email,
            role,
            is_active,
            created_at
        FROM users
        WHERE 1 = 1
    ";

    $parameters = [];

    if ($search !== '') {
        $sql .= "
            AND (
                username LIKE :username
                OR email LIKE :email
            )
        ";

        $parameters['username'] = '%' . $search . '%';
        $parameters['email'] = '%' . $search . '%';
    }

    $validRoles = [
        'patient',
        'doctor',
        'receptionist',
        'administrator'
    ];

    if (in_array($role, $validRoles, true)) {
        $sql .= " AND role = :role";
        $parameters['role'] = $role;
    }

    $sql .= " ORDER BY created_at DESC LIMIT 100";

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Activate or deactivate a user account.
 */
function updateUserAccountStatus(
    PDO $pdo,
    int $targetUserId,
    int $newStatus,
    int $actorUserId
): bool {
    if (!in_array($newStatus, [0, 1], true)) {
        throw new InvalidArgumentException(
            'Invalid account status.'
        );
    }

    if ($targetUserId < 1 || $actorUserId < 1) {
        throw new InvalidArgumentException(
            'Invalid user account.'
        );
    }

    if ($targetUserId === $actorUserId && $newStatus === 0) {
        throw new InvalidArgumentException(
            'You cannot deactivate your own administrator account.'
        );
    }

    $statement = $pdo->prepare("
        UPDATE users
        SET is_active = :status
        WHERE user_id = :user_id
    ");

    $statement->execute([
        'status' => $newStatus,
        'user_id' => $targetUserId
    ]);

    if ($statement->rowCount() === 0) {
        $check = $pdo->prepare("
            SELECT user_id
            FROM users
            WHERE user_id = :user_id
        ");

        $check->execute(['user_id' => $targetUserId]);

        if (!$check->fetch(PDO::FETCH_ASSOC)) {
            throw new InvalidArgumentException(
                'The selected user account does not exist.'
            );
        }
    }

    return true;
}


function createStaffAccount(PDO $pdo, array $data): int
{
    $username = trim($data['username'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $role = trim($data['role'] ?? '');
    $fullName = trim($data['full_name'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $specialization = trim($data['specialization'] ?? '');

    // Validate common account fields.
    if ($username === '' || strlen($username) > 80) {
        throw new InvalidArgumentException(
            'Username is required and must not exceed 80 characters.'
        );
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 190) {
        throw new InvalidArgumentException(
            'Enter a valid email address.'
        );
    }

    if (strlen($password) < 8) {
        throw new InvalidArgumentException(
            'The initial password must contain at least 8 characters.'
        );
    }

    if (!in_array($role, ['doctor', 'receptionist'], true)) {
        throw new InvalidArgumentException(
            'Select either doctor or receptionist.'
        );
    }

    if ($phone !== '' && strlen($phone) > 25) {
        throw new InvalidArgumentException(
            'Phone number must not exceed 25 characters.'
        );
    }

    // Validate doctor profile fields.
    if ($role === 'doctor') {
        if ($fullName === '' || strlen($fullName) > 150) {
            throw new InvalidArgumentException(
                'Doctor full name is required and must not exceed 150 characters.'
            );
        }

        if ($specialization === '' || strlen($specialization) > 120) {
            throw new InvalidArgumentException(
                'Doctor specialization is required and must not exceed 120 characters.'
            );
        }
    }

    try {
        $pdo->beginTransaction();

        // Create the login account.
        $statement = $pdo->prepare(
            "INSERT INTO users
                (username, email, password_hash, role, is_active)
             VALUES
                (:username, :email, :password_hash, :role, 1)"
        );

        $statement->execute([
            ':username' => $username,
            ':email' => $email,
            ':password_hash' => password_hash(
                $password,
                PASSWORD_DEFAULT
            ),
            ':role' => $role
        ]);

        $userId = (int) $pdo->lastInsertId();

        // Doctors require a corresponding doctor profile.
        if ($role === 'doctor') {
            $doctorStatement = $pdo->prepare(
                "INSERT INTO doctors
                    (user_id, full_name, specialization, phone)
                 VALUES
                    (:user_id, :full_name, :specialization, :phone)"
            );

            $doctorStatement->execute([
                ':user_id' => $userId,
                ':full_name' => $fullName,
                ':specialization' => $specialization,
                ':phone' => $phone !== '' ? $phone : null
            ]);
        }

        $pdo->commit();

        return $userId;

    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}


/**
 * Retrieve a staff account for administrator editing.
 */
function getStaffAccountForEditing(PDO $pdo, int $userId): ?array
{
    if ($userId < 1) {
        return null;
    }

    $statement = $pdo->prepare("
        SELECT
            u.user_id,
            u.username,
            u.email,
            u.role,
            d.full_name,
            d.specialization,
            d.phone
        FROM users u
        LEFT JOIN doctors d
            ON u.user_id = d.user_id
        WHERE u.user_id = :user_id
          AND u.role IN ('doctor', 'receptionist')
        LIMIT 1
    ");

    $statement->execute(['user_id' => $userId]);

    $account = $statement->fetch(PDO::FETCH_ASSOC);

    return $account ?: null;
}

/**
 * Update a doctor or receptionist account and its profile.
 */
function updateStaffAccount(PDO $pdo, int $userId, array $data): bool
{
    $username = trim($data['username'] ?? '');
    $email = trim($data['email'] ?? '');
    $fullName = trim($data['full_name'] ?? '');
    $specialization = trim($data['specialization'] ?? '');
    $phone = trim($data['phone'] ?? '');

    if ($userId < 1) {
        throw new InvalidArgumentException('Invalid staff account.');
    }

    if ($username === '' || strlen($username) > 80) {
        throw new InvalidArgumentException(
            'Username is required and must not exceed 80 characters.'
        );
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 190) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }

    if ($phone !== '' && strlen($phone) > 25) {
        throw new InvalidArgumentException(
            'Phone number must not exceed 25 characters.'
        );
    }

    try {
        $pdo->beginTransaction();

        $check = $pdo->prepare("
            SELECT role
            FROM users
            WHERE user_id = :user_id
              AND role IN ('doctor', 'receptionist')
            FOR UPDATE
        ");

        $check->execute(['user_id' => $userId]);
        $account = $check->fetch(PDO::FETCH_ASSOC);

        if (!$account) {
            throw new InvalidArgumentException(
                'Staff account not found.'
            );
        }

        $role = $account['role'];

        if ($role === 'doctor') {
            if ($fullName === '' || strlen($fullName) > 150) {
                throw new InvalidArgumentException(
                    'Doctor full name is required and must not exceed 150 characters.'
                );
            }

            if ($specialization === '' || strlen($specialization) > 120) {
                throw new InvalidArgumentException(
                    'Doctor specialization is required and must not exceed 120 characters.'
                );
            }
        }

        $userUpdate = $pdo->prepare("
            UPDATE users
            SET username = :username,
                email = :email
            WHERE user_id = :user_id
        ");

        $userUpdate->execute([
            'username' => $username,
            'email' => $email,
            'user_id' => $userId
        ]);

        if ($role === 'doctor') {
            $doctorUpdate = $pdo->prepare("
                UPDATE doctors
                SET full_name = :full_name,
                    specialization = :specialization,
                    phone = :phone
                WHERE user_id = :user_id
            ");

            $doctorUpdate->execute([
                'full_name' => $fullName,
                'specialization' => $specialization,
                'phone' => $phone !== '' ? $phone : null,
                'user_id' => $userId
            ]);

            if ($doctorUpdate->rowCount() === 0) {
                $profileCheck = $pdo->prepare("
                    SELECT doctor_id
                    FROM doctors
                    WHERE user_id = :user_id
                ");

                $profileCheck->execute(['user_id' => $userId]);

                if (!$profileCheck->fetch(PDO::FETCH_ASSOC)) {
                    throw new RuntimeException(
                        'The doctor profile could not be found.'
                    );
                }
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

/**
 * Retrieve daily patient and queue analytics.
 *
 * Daily patients are distinct patients with appointments
 * on the selected date.
 *
 * Average waiting time is measured from check-in
 * until the first call.
 */
function getDailyQueueAnalytics(
    PDO $pdo,
    string $reportDate
): array {
    $date = DateTime::createFromFormat('!Y-m-d', $reportDate);

    if (
        !$date ||
        $date->format('Y-m-d') !== $reportDate
    ) {
        throw new InvalidArgumentException(
            'Invalid report date.'
        );
    }

    $stmt = $pdo->prepare("
        SELECT
            COUNT(DISTINCT
                CASE
                    WHEN a.status NOT IN ('cancelled', 'expired')
                    THEN a.patient_id
                END
            ) AS daily_patient_total,

            COALESCE(
                SUM(a.status = 'completed'),
                0
            ) AS completed_consultations,

            COALESCE(
                SUM(q.queue_status = 'waiting'),
                0
            ) AS waiting_patients,

            COALESCE(
                SUM(q.queue_status = 'skipped'),
                0
            ) AS skipped_patients,

            AVG(
                CASE
                    WHEN q.checked_in_at IS NOT NULL
                     AND q.called_at IS NOT NULL
                    THEN TIMESTAMPDIFF(
                        SECOND,
                        q.checked_in_at,
                        q.called_at
                    ) / 60
                    ELSE NULL
                END
            ) AS average_waiting_minutes

        FROM appointments a
        LEFT JOIN queue q
            ON q.appointment_id = a.appointment_id

        WHERE a.appointment_date = :report_date
    ");

    $stmt->execute([
        ':report_date' => $reportDate
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// =====================================================
// ADMIN: GET APPOINTMENT AND QUEUE DETAILS FOR A DATE
// =====================================================

function getDailyAppointmentDetails(
    PDO $pdo,
    string $reportDate
): array {
    $date = DateTime::createFromFormat('!Y-m-d', $reportDate);

    if (
        !$date ||
        $date->format('Y-m-d') !== $reportDate
    ) {
        throw new InvalidArgumentException(
            'Invalid report date.'
        );
    }

    $stmt = $pdo->prepare("
        SELECT
            a.appointment_id,
            a.appointment_time,
            a.status AS appointment_status,
            p.full_name AS patient_name,
            d.full_name AS doctor_name,
            q.queue_number,
            q.queue_status

        FROM appointments a

        INNER JOIN patients p
            ON p.patient_id = a.patient_id

        INNER JOIN doctors d
            ON d.doctor_id = a.doctor_id

        LEFT JOIN queue q
            ON q.appointment_id = a.appointment_id

        WHERE a.appointment_date = :report_date

        ORDER BY
            a.appointment_time ASC,
            a.appointment_id ASC
    ");

    $stmt->execute([
        ':report_date' => $reportDate
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
