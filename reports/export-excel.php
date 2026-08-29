<?php
/**
 * Excel Exporter using PhpSpreadsheet
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../database/config.php';
require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../vendor/autoload.php';

// Access Check: Admin only
requireRole('admin');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$db = getDBConnection();
$type = $_GET['type'] ?? '';

if (empty($type)) {
    die("Invalid report type requested.");
}

// Clean output buffer
if (ob_get_level()) {
    ob_end_clean();
}

try {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    if ($type === 'appointments') {
        $doctorId = $_GET['doctor_id'] ?? '';
        
        if (!empty($doctorId)) {
            $stmt = $db->prepare("
                SELECT a.*, p.first_name AS pat_first, p.last_name AS pat_last, d.first_name AS doc_first, d.last_name AS doc_last, c.name AS clinic_name
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                JOIN doctors d ON a.doctor_id = d.id
                JOIN clinics c ON a.clinic_id = c.id
                WHERE a.doctor_id = ?
                ORDER BY a.appointment_date DESC
            ");
            $stmt->execute([$doctorId]);
        } else {
            $stmt = $db->query("
                SELECT a.*, p.first_name AS pat_first, p.last_name AS pat_last, d.first_name AS doc_first, d.last_name AS doc_last, c.name AS clinic_name
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                JOIN doctors d ON a.doctor_id = d.id
                JOIN clinics c ON a.clinic_id = c.id
                ORDER BY a.appointment_date DESC
            ");
        }
        $records = $stmt->fetchAll();

        // Write Headers
        $sheet->setCellValue('A1', 'Appointment ID');
        $sheet->setCellValue('B1', 'Patient Name');
        $sheet->setCellValue('C1', 'Doctor Name');
        $sheet->setCellValue('D1', 'Clinic Branch');
        $sheet->setCellValue('E1', 'Date');
        $sheet->setCellValue('F1', 'Time');
        $sheet->setCellValue('G1', 'Status');
        $sheet->setCellValue('H1', 'Reason');

        $rowNum = 2;
        foreach ($records as $r) {
            $sheet->setCellValue('A' . $rowNum, $r['id']);
            $sheet->setCellValue('B' . $rowNum, $r['pat_first'] . ' ' . $r['pat_last']);
            $sheet->setCellValue('C' . $rowNum, 'Dr. ' . $r['doc_first'] . ' ' . $r['doc_last']);
            $sheet->setCellValue('D' . $rowNum, $r['clinic_name']);
            $sheet->setCellValue('E' . $rowNum, $r['appointment_date']);
            $sheet->setCellValue('F' . $rowNum, $r['appointment_time']);
            $sheet->setCellValue('G' . $rowNum, ucfirst($r['status']));
            $sheet->setCellValue('H' . $rowNum, $r['reason']);
            $rowNum++;
        }

        $fileName = 'Appointments_Log_' . date('Y-m-d') . '.xlsx';

    } elseif ($type === 'revenue') {
        $doctorFilter = $_GET['doctor_id'] ?? '';
        
        if (!empty($doctorFilter)) {
            $stmt = $db->prepare("
                SELECT p.*, pat.first_name, pat.last_name, a.appointment_date, a.appointment_time
                FROM payments p
                JOIN patients pat ON p.patient_id = pat.id
                JOIN appointments a ON p.appointment_id = a.id
                WHERE a.doctor_id = ?
                ORDER BY p.payment_date DESC
            ");
            $stmt->execute([$doctorFilter]);
        } else {
            $stmt = $db->query("
                SELECT p.*, pat.first_name, pat.last_name, a.appointment_date, a.appointment_time
                FROM payments p
                JOIN patients pat ON p.patient_id = pat.id
                JOIN appointments a ON p.appointment_id = a.id
                ORDER BY p.payment_date DESC
            ");
        }
        $records = $stmt->fetchAll();

        // Write Headers
        $sheet->setCellValue('A1', 'Payment ID');
        $sheet->setCellValue('B1', 'Patient Name');
        $sheet->setCellValue('C1', 'Appointment Date');
        $sheet->setCellValue('D1', 'Billing Date');
        $sheet->setCellValue('E1', 'Method');
        $sheet->setCellValue('F1', 'Amount');
        $sheet->setCellValue('G1', 'Status');

        $rowNum = 2;
        $total = 0;
        foreach ($records as $r) {
            $sheet->setCellValue('A' . $rowNum, $r['id']);
            $sheet->setCellValue('B' . $rowNum, $r['first_name'] . ' ' . $r['last_name']);
            $sheet->setCellValue('C' . $rowNum, $r['appointment_date']);
            $sheet->setCellValue('D' . $rowNum, $r['payment_date']);
            $sheet->setCellValue('E' . $rowNum, ucfirst($r['payment_method']));
            $sheet->setCellValue('F' . $rowNum, $r['amount']);
            $sheet->setCellValue('G' . $rowNum, ucfirst($r['status']));
            
            if ($r['status'] === 'completed') {
                $total += $r['amount'];
            }
            $rowNum++;
        }

        // Add Total Row
        $sheet->setCellValue('D' . $rowNum, 'Gross Revenue:');
        $sheet->setCellValue('F' . $rowNum, $total);
        
        $fileName = 'Revenue_Report_' . date('Y-m-d') . '.xlsx';
    }

    // Set headers for Excel download
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $fileName . '"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();

} catch (Exception $e) {
    die("Excel Generation Failed: " . $e->getMessage());
}
