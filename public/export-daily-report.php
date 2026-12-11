
<?php

require_once dirname(__DIR__) . '/app/config/bootstrap.php';

// Restrict CSV downloads to administrators.
$user = current_user();

if (!$user || ($user['role'] ?? '') !== 'administrator') {
    http_response_code(403);
    exit('Access denied. Administrator privileges required.');
}

// Validate the requested report date.
$reportDate = $_GET['report_date'] ?? date('Y-m-d');

$dateObject = DateTime::createFromFormat(
    '!Y-m-d',
    $reportDate
);

if (
    !$dateObject ||
    $dateObject->format('Y-m-d') !== $reportDate
) {
    http_response_code(400);
    exit('Invalid report date.');
}

if ($reportDate > date('Y-m-d')) {
    http_response_code(400);
    exit('Future dates cannot be exported.');
}

try {
    $pdo = getDatabaseConnection();

    $analytics = getDailyQueueAnalytics(
        $pdo,
        $reportDate
    );

    // Prepare the average waiting time.
    $averageWaitingTime =
        $analytics['average_waiting_minutes'] !== null
            ? number_format(
                (float) $analytics['average_waiting_minutes'],
                1
            ) . ' minutes'
            : 'N/A';

    // Prevent unrelated output from corrupting the CSV.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $filename = 'hospital_daily_report_' . $reportDate . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header(
        'Content-Disposition: attachment; filename="' .
        $filename . '"'
    );
    header('Pragma: no-cache');
    header('Expires: 0');

    // Open the output stream.
    $output = fopen('php://output', 'w');

    // UTF-8 BOM for compatibility with Microsoft Excel.
    fwrite($output, "\xEF\xBB\xBF");

    // Report heading.
    fputcsv($output, ['SMART HOSPITAL']);
    fputcsv($output, ['Daily Reporting and Analytics']);
    fputcsv($output, ['Report Date', $reportDate]);
    fputcsv($output, []);

    // Report metrics.
    fputcsv($output, ['Metric', 'Value']);

    fputcsv($output, [
        'Daily Patients',
        (int) $analytics['daily_patient_total']
    ]);

    fputcsv($output, [
        'Completed Consultations',
        (int) $analytics['completed_consultations']
    ]);

    fputcsv($output, [
        'Waiting Patients',
        (int) $analytics['waiting_patients']
    ]);

    fputcsv($output, [
        'Skipped Patients',
        (int) $analytics['skipped_patients']
    ]);

    fputcsv($output, [
        'Average Waiting Time',
        $averageWaitingTime
    ]);

    fputcsv($output, []);
    fputcsv($output, [
        'Average waiting time is measured from patient check-in until the first call.'
    ]);

    fclose($output);
    exit;

} catch (Throwable $exception) {
    error_log(
        'Daily report CSV export error: ' .
        $exception->getMessage()
    );

    http_response_code(500);
    exit('Unable to generate the report. Please try again.');
}
