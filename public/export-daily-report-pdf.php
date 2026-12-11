
<?php

require_once dirname(__DIR__) . '/app/config/bootstrap.php';

// Allow administrators only.
$user = current_user();

if (
    !$user ||
    ($user['role'] ?? '') !== 'administrator'
) {
    http_response_code(403);
    exit('Access denied. Administrator privileges required.');
}

// Validate report date.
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
    // Load FPDF.
    require_once dirname(__DIR__) .
        '/app/libraries/fpdf/fpdf.php';

    // Retrieve the same analytics used by CSV export.
    $pdo = getDatabaseConnection();

    $analytics = getDailyQueueAnalytics(
        $pdo,
        $reportDate
    );

    // Retrieve individual appointment records.
    $appointments = getDailyAppointmentDetails(
        $pdo,
        $reportDate
    );

    // Prepare report values.
    $metrics = [
        [
            'Daily Patients',
            (int) ($analytics['daily_patient_total'] ?? 0)
        ],
        [
            'Completed Consultations',
            (int) ($analytics['completed_consultations'] ?? 0)
        ],
        [
            'Waiting Patients',
            (int) ($analytics['waiting_patients'] ?? 0)
        ],
        [
            'Skipped Patients',
            (int) ($analytics['skipped_patients'] ?? 0)
        ],
        [
            'Average Waiting Time',
            $analytics['average_waiting_minutes'] !== null
                ? number_format(
                    (float) $analytics['average_waiting_minutes'],
                    1
                ) . ' minutes'
                : 'N/A'
        ]
    ];

    // Convert UTF-8 database text to FPDF-compatible encoding.
    function reportPdfText(string $value): string
    {
        if (function_exists('iconv')) {
            $converted = iconv(
                'UTF-8',
                'windows-1252//TRANSLIT',
                $value
            );

            if ($converted !== false) {
                return $converted;
            }
        }

        if (function_exists('mb_convert_encoding')) {
            return mb_convert_encoding(
                $value,
                'Windows-1252',
                'UTF-8'
            );
        }

        throw new RuntimeException(
            'No supported text encoding converter is available.'
        );
    }

    // Define the PDF layout.
    class DailyReportPDF extends FPDF
    {
        public function Header()
        {
            $this->SetFont('Helvetica', 'B', 17);
            $this->SetTextColor(30, 60, 100);

            $this->Cell(
                0,
                10,
                'SMART HOSPITAL',
                0,
                1,
                'C'
            );

            $this->SetFont('Helvetica', '', 11);
            $this->SetTextColor(90, 90, 90);

            $this->Cell(
                0,
                7,
                'Daily Reporting and Analytics',
                0,
                1,
                'C'
            );

            $this->Ln(8);
        }

        public function Footer()
        {
            $this->SetY(-20);

            $this->SetDrawColor(210, 210, 210);
            $this->Line(
                15,
                $this->GetY(),
                195,
                $this->GetY()
            );

            $this->Ln(3);

            $this->SetFont('Helvetica', 'I', 8);
            $this->SetTextColor(120, 120, 120);

            $this->Cell(
                0,
                6,
                'Smart Hospital - Daily Report | Page ' .
                $this->PageNo(),
                0,
                0,
                'C'
            );
        }

        // Draw the appointment table column headings.
        public function DrawTableHeader()
        {
            $this->SetFont('Helvetica', 'B', 7);
            $this->SetFillColor(30, 60, 100);
            $this->SetTextColor(255, 255, 255);

            $headers = [
                ['ID', 15],
                ['Time', 20],
                ['Patient', 43],
                ['Doctor', 43],
                ['Appointment', 27],
                ['Queue', 32]
            ];

            foreach ($headers as $header) {
                $this->Cell(
                    $header[1],
                    9,
                    $header[0],
                    1,
                    0,
                    'C',
                    true
                );
            }

            $this->Ln();
        }

        // Calculate the number of lines needed by a cell.
        public function NbLines($width, $text)
        {
            $cw = $this->CurrentFont['cw'];

            if ($width == 0) {
                $width = $this->w -
                    $this->rMargin -
                    $this->x;
            }

            $maxWidth = (
                $width -
                2 * $this->cMargin
            ) * 1000 / $this->FontSize;

            $text = str_replace("\r", '', $text);

            $length = strlen($text);

            if (
                $length > 0 &&
                $text[$length - 1] === "\n"
            ) {
                $length--;
            }

            $separator = -1;
            $i = 0;
            $j = 0;
            $lineWidth = 0;
            $lines = 1;

            while ($i < $length) {
                $character = $text[$i];

                if ($character === "\n") {
                    $i++;
                    $separator = -1;
                    $j = $i;
                    $lineWidth = 0;
                    $lines++;
                    continue;
                }

                if ($character === ' ') {
                    $separator = $i;
                }

                $lineWidth += $cw[$character] ?? 500;

                if ($lineWidth > $maxWidth) {
                    if ($separator === -1) {
                        if ($i === $j) {
                            $i++;
                        }
                    } else {
                        $i = $separator + 1;
                    }

                    $separator = -1;
                    $j = $i;
                    $lineWidth = 0;
                    $lines++;
                } else {
                    $i++;
                }
            }

            return $lines;
        }

        // Print a row and repeat the column headings after page breaks.
        public function AppointmentRow(array $values)
        {
            $widths = [15, 20, 43, 43, 27, 32];
            $lineHeight = 5;

            $this->SetFont('Helvetica', '', 7);

            $maxLines = 1;

            foreach ($values as $index => $value) {
                $lines = $this->NbLines(
                    $widths[$index],
                    $value
                );

                $maxLines = max($maxLines, $lines);
            }

            $rowHeight = $lineHeight * $maxLines;

            // Leave enough space for the row and footer.
            if (
                $this->GetY() + $rowHeight >
                $this->PageBreakTrigger
            ) {
                $this->AddPage();
                $this->DrawTableHeader();
            }

            $this->SetFillColor(240, 244, 249);
            $this->SetTextColor(40, 40, 40);

            $startX = $this->GetX();
            $startY = $this->GetY();

            foreach ($values as $index => $value) {
                $width = $widths[$index];

                $currentX = $this->GetX();

                $this->Rect(
                    $currentX,
                    $startY,
                    $width,
                    $rowHeight,
                    'DF'
                );

                $this->MultiCell(
                    $width,
                    $lineHeight,
                    $value,
                    0,
                    'L'
                );

                $this->SetXY(
                    $currentX + $width,
                    $startY
                );
            }

            $this->SetXY(
                $startX,
                $startY + $rowHeight
            );
        }
    }

    $pdf = new DailyReportPDF('P', 'mm', 'A4');

    $pdf->SetTitle(
        'Smart Hospital Daily Report - ' . $reportDate
    );

    $pdf->SetAuthor('Smart Hospital');

    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 25);

    $pdf->AddPage();

    // Report date.
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetTextColor(40, 40, 40);

    $pdf->Cell(
        45,
        9,
        'Report Date:',
        0,
        0
    );

    $pdf->SetFont('Helvetica', '', 11);

    $pdf->Cell(
        0,
        9,
        $reportDate,
        0,
        1
    );

    $pdf->Ln(7);

    // Summary section.
    $pdf->SetFont('Helvetica', 'B', 12);
    $pdf->SetTextColor(30, 60, 100);

    $pdf->Cell(
        0,
        9,
        'Daily Summary',
        0,
        1
    );

    $pdf->SetFillColor(30, 60, 100);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Helvetica', 'B', 10);

    $pdf->Cell(
        115,
        11,
        'Metric',
        1,
        0,
        'L',
        true
    );

    $pdf->Cell(
        65,
        11,
        'Value',
        1,
        1,
        'C',
        true
    );

    $pdf->SetFont('Helvetica', '', 9);

    foreach ($metrics as $index => $metric) {
        $pdf->SetTextColor(40, 40, 40);

        if ($index % 2 === 0) {
            $pdf->SetFillColor(240, 244, 249);
        } else {
            $pdf->SetFillColor(255, 255, 255);
        }

        $pdf->Cell(
            115,
            11,
            $metric[0],
            1,
            0,
            'L',
            true
        );

        $pdf->Cell(
            65,
            11,
            (string) $metric[1],
            1,
            1,
            'C',
            true
        );
    }

    // Waiting-time definition.
    $pdf->Ln(7);

    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->Cell(
        0,
        7,
        'Waiting Time Definition',
        0,
        1
    );

    $pdf->SetFont('Helvetica', '', 8);

    $pdf->MultiCell(
        0,
        5,
        'Average waiting time is measured from patient check-in ' .
        'until the first call by the hospital staff.'
    );

    // Appointment and queue details section.
    $pdf->Ln(7);

    $pdf->SetFont('Helvetica', 'B', 12);
    $pdf->SetTextColor(30, 60, 100);

    $pdf->Cell(
        0,
        9,
        'Appointment and Queue Details',
        0,
        1
    );

    if (empty($appointments)) {
        $pdf->SetFont('Helvetica', 'I', 9);
        $pdf->SetTextColor(100, 100, 100);

        $pdf->MultiCell(
            0,
            7,
            'No appointments were recorded for this date.'
        );
    } else {
        $pdf->DrawTableHeader();

        foreach ($appointments as $appointment) {
            $appointmentTime = date(
                'h:i A',
                strtotime($appointment['appointment_time'])
            );

            $queueDetails = $appointment['queue_status']
                ? '#' . $appointment['queue_number'] .
                    ' - ' . $appointment['queue_status']
                : 'Not checked in';

            $row = [
                (string) $appointment['appointment_id'],
                $appointmentTime,
                reportPdfText(
                    $appointment['patient_name']
                ),
                reportPdfText(
                    $appointment['doctor_name']
                ),
                reportPdfText(
                    ucfirst(
                        str_replace(
                            '_',
                            ' ',
                            $appointment['appointment_status']
                        )
                    )
                ),
                reportPdfText($queueDetails)
            ];

            $pdf->AppointmentRow($row);
        }
    }

    // Generate PDF in memory.
    $filename = 'hospital_daily_report_' .
        $reportDate . '.pdf';

    $pdfContent = $pdf->Output('S');

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/pdf');

    header(
        'Content-Disposition: attachment; filename="' .
        $filename . '"'
    );

    header('Content-Length: ' . strlen($pdfContent));
    header('Cache-Control: private, no-store, no-cache');

    echo $pdfContent;
    exit;

} catch (Throwable $exception) {
    error_log(
        'Daily report PDF export error: ' .
        $exception->getMessage()
    );

    http_response_code(500);

    exit(
        'Unable to generate the PDF report. Please try again.'
    );
}
