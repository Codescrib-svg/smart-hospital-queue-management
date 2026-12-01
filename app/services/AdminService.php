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