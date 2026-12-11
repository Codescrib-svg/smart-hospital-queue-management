
<?php
// Restrict this page to administrators.
if (!isset($user) || ($user['role'] ?? '') !== 'administrator') {
    http_response_code(403);
    echo '<div class="alert alert-danger">Access denied. Administrators only.</div>';
    return;
}

// Retrieve dashboard information.
$pdo = getDatabaseConnection();

$dashboardData = getAdminDashboardData($pdo);

$statistics = $dashboardData['statistics'];
$recentAppointments = $dashboardData['recent_appointments'];

// Validate the selected reporting date.
$reportDate = $_GET['report_date'] ?? date('Y-m-d');

$dateObject = DateTime::createFromFormat(
    '!Y-m-d',
    $reportDate
);

if (
    !$dateObject ||
    $dateObject->format('Y-m-d') !== $reportDate
) {
    $reportDate = date('Y-m-d');
}

// Retrieve daily queue analytics.
$dailyAnalytics = getDailyQueueAnalytics(
    $pdo,
    $reportDate
);

// Format appointment and queue status labels.
function adminDashboardStatusBadge(?string $status): string
{
    $status = $status ?? 'not checked in';

    $classes = [
        'pending' => 'bg-warning text-dark',
        'confirmed' => 'bg-primary',
        'cancelled' => 'bg-danger',
        'completed' => 'bg-success',
        'no_show' => 'bg-secondary',
        'expired' => 'bg-dark',
        'waiting' => 'bg-warning text-dark',
        'called' => 'bg-info text-dark',
        'in_consultation' => 'bg-primary',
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

    <!-- Dashboard heading -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Administrator Dashboard</h2>
            <p class="text-muted mb-0">
                Hospital management overview
            </p>
        </div>

        <span class="badge bg-primary fs-6">
            Administrator
        </span>
    </div>

    <!-- Statistics cards -->
    <div class="row g-3 mb-4">

        <div class="col-md-4 col-lg-2">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Total Patients</h6>
                    <h2>
                        <?= (int) $statistics['total_patients'] ?>
                    </h2>
                    <i class="bi bi-people text-primary fs-4"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Total Doctors</h6>
                    <h2>
                        <?= (int) $statistics['total_doctors'] ?>
                    </h2>
                    <i class="bi bi-person-badge text-success fs-4"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Receptionists</h6>
                    <h2>
                        <?= (int) $statistics['total_receptionists'] ?>
                    </h2>
                    <i class="bi bi-person-workspace text-info fs-4"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Today's Appointments</h6>
                    <h2>
                        <?= (int) $statistics['today_appointments'] ?>
                    </h2>
                    <i class="bi bi-calendar-check text-primary fs-4"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Pending Appointments</h6>
                    <h2>
                        <?= (int) $statistics['pending_appointments'] ?>
                    </h2>
                    <i class="bi bi-clock-history text-warning fs-4"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-muted">Completed Today</h6>
                    <h2>
                        <?= (int) $statistics['completed_consultations'] ?>
                    </h2>
                    <i class="bi bi-check-circle text-success fs-4"></i>
                </div>
            </div>
        </div>

    </div>

    <!-- Daily Reporting and Analytics -->
    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header bg-white py-3">
            <h5 class="mb-1">Daily Reporting and Analytics</h5>

            <small class="text-muted">
                Patient flow and consultation performance
            </small>
        </div>

        <div class="card-body">

            <!-- Report date selector -->
            <form method="GET" action="index.php"
                  class="row g-3 align-items-end mb-4">

                <input type="hidden"
                       name="page"
                       value="dashboard">

                <div class="col-md-4">
                    <label for="report_date"
                           class="form-label">
                        Report Date
                    </label>

                    <input type="date"
                           id="report_date"
                           name="report_date"
                           class="form-control"
                           value="<?= htmlspecialchars($reportDate) ?>"
                           max="<?= date('Y-m-d') ?>">
                </div>

                <div class="col-md-3">
                    <button type="submit"
                            class="btn btn-primary">
                        Generate Report
                    </button>

                    <a href="export-daily-report.php?report_date=<?= urlencode($reportDate) ?>"
                       class="btn btn-success">
                        <i class="bi bi-download"></i>
                        Export CSV
                    </a>

                    <a href="export-daily-report-pdf.php?report_date=<?= urlencode($reportDate) ?>"
                       class="btn btn-danger">
                        <i class="bi bi-file-earmark-pdf"></i>
                        Export PDF
                    </a>

                    <a href="index.php?page=dashboard"
                       class="btn btn-outline-secondary">
                        Today
                    </a>
                </div>

            </form>

            <h6 class="mb-3">
                Report for
                <?= htmlspecialchars(
                    date('d M Y', strtotime($reportDate))
                ) ?>
            </h6>

            <div class="row g-3">

                <!-- Total patients -->
                <div class="col-md-4 col-lg">
                    <div class="card bg-light border-0 h-100">
                        <div class="card-body">
                            <h6 class="text-muted">
                                Daily Patients
                            </h6>

                            <h2>
                                <?= (int) $dailyAnalytics['daily_patient_total'] ?>
                            </h2>

                            <i class="bi bi-people text-primary fs-4"></i>
                        </div>
                    </div>
                </div>

                <!-- Completed -->
                <div class="col-md-4 col-lg">
                    <div class="card bg-light border-0 h-100">
                        <div class="card-body">
                            <h6 class="text-muted">
                                Completed Consultations
                            </h6>

                            <h2>
                                <?= (int) $dailyAnalytics['completed_consultations'] ?>
                            </h2>

                            <i class="bi bi-check-circle text-success fs-4"></i>
                        </div>
                    </div>
                </div>

                <!-- Waiting -->
                <div class="col-md-4 col-lg">
                    <div class="card bg-light border-0 h-100">
                        <div class="card-body">
                            <h6 class="text-muted">
                                Waiting Patients
                            </h6>

                            <h2>
                                <?= (int) $dailyAnalytics['waiting_patients'] ?>
                            </h2>

                            <i class="bi bi-clock-history text-warning fs-4"></i>
                        </div>
                    </div>
                </div>

                <!-- Skipped -->
                <div class="col-md-4 col-lg">
                    <div class="card bg-light border-0 h-100">
                        <div class="card-body">
                            <h6 class="text-muted">
                                Skipped Patients
                            </h6>

                            <h2>
                                <?= (int) $dailyAnalytics['skipped_patients'] ?>
                            </h2>

                            <i class="bi bi-person-x text-danger fs-4"></i>
                        </div>
                    </div>
                </div>

                <!-- Average waiting time -->
                <div class="col-md-4 col-lg">
                    <div class="card bg-light border-0 h-100">
                        <div class="card-body">
                            <h6 class="text-muted">
                                Average Waiting Time
                            </h6>

                            <h2>
                                <?php if (
                                    $dailyAnalytics['average_waiting_minutes'] !== null
                                ): ?>

                                    <?= number_format(
                                        (float) $dailyAnalytics['average_waiting_minutes'],
                                        1
                                    ) ?>

                                    <small class="fs-6">min</small>

                                <?php else: ?>

                                    N/A

                                <?php endif; ?>
                            </h2>

                            <i class="bi bi-hourglass-split text-info fs-4"></i>
                        </div>
                    </div>
                </div>

            </div>

            <p class="text-muted small mt-3 mb-0">
                Average waiting time is calculated using patients
                who have been called. It measures the time between
                check-in and the first call.
            </p>

        </div>
    </div>

    <!-- Recent appointments -->
    <div class="card shadow-sm border-0">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0">Recent Appointments</h5>
            <small class="text-muted">
                Latest 10 appointments recorded in the system
            </small>
        </div>

        <div class="card-body">

            <?php if (empty($recentAppointments)): ?>

                <div class="alert alert-info mb-0">
                    No appointments have been recorded yet.
                </div>

            <?php else: ?>

                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">

                        <thead>
                            <tr>
                                <th>Appointment ID</th>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Appointment Status</th>
                                <th>Queue Number</th>
                                <th>Queue Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($recentAppointments as $appointment): ?>

                                <tr>
                                    <td>
                                        #<?= (int) $appointment['appointment_id'] ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $appointment['patient_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $appointment['doctor_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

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
                                        <?= adminDashboardStatusBadge(
                                            $appointment['appointment_status']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            (string) ($appointment['queue_number'] ?? 'Not assigned')
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= adminDashboardStatusBadge(
                                            $appointment['queue_status']
                                        ) ?>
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
