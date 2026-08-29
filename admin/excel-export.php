<?php
/**
 * Excel Bulk Exporter - Deep Technologies Healthcare Solutions
 */
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/audit_helper.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Access Check
requireRole('admin');

$db = getDBConnection();
$type = $_GET['type'] ?? 'patients';

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$filename = '';

try {
    if ($type === 'hospitals') {
        $filename = 'hospitals_export_' . date('Ymd_His') . '.xlsx';
        $headers = ['ID', 'Name', 'Code', 'Address', 'Colony', 'Area', 'City', 'Mandal', 'District', 'State', 'Pincode', 'Phone', 'Email', 'Website', 'Departments', 'Status', 'Created At'];
        
        $hospitals = $db->query("SELECT * FROM hospitals ORDER BY id ASC")->fetchAll();
        
        // Write headers
        foreach ($headers as $colIndex => $header) {
            $sheet->setCellValue([$colIndex + 1, 1], $header);
            $sheet->getStyle([$colIndex + 1, 1])->getFont()->setBold(true);
        }
        
        // Write data
        $row = 2;
        foreach ($hospitals as $hosp) {
            $sheet->setCellValue([1, $row], $hosp['id']);
            $sheet->setCellValue([2, $row], $hosp['name']);
            $sheet->setCellValue([3, $row], $hosp['code']);
            $sheet->setCellValue([4, $row], $hosp['address']);
            $sheet->setCellValue([5, $row], $hosp['colony']);
            $sheet->setCellValue([6, $row], $hosp['area']);
            $sheet->setCellValue([7, $row], $hosp['village_town_city']);
            $sheet->setCellValue([8, $row], $hosp['mandal']);
            $sheet->setCellValue([9, $row], $hosp['district']);
            $sheet->setCellValue([10, $row], $hosp['state']);
            $sheet->setCellValue([11, $row], $hosp['pincode']);
            $sheet->setCellValue([12, $row], $hosp['phone']);
            $sheet->setCellValue([13, $row], $hosp['email']);
            $sheet->setCellValue([14, $row], $hosp['website']);
            $sheet->setCellValue([15, $row], $hosp['departments']);
            $sheet->setCellValue([16, $row], $hosp['status']);
            $sheet->setCellValue([17, $row], $hosp['created_at']);
            $row++;
        }
        
    } elseif ($type === 'doctors') {
        $filename = 'doctors_export_' . date('Ymd_His') . '.xlsx';
        $headers = ['ID', 'Username', 'Email', 'First Name', 'Last Name', 'Phone', 'Specialization', 'Experience', 'Qualification', 'Reg Number', 'Fee', 'Hospital Assigned', 'Colony', 'Area', 'City', 'Mandal', 'District', 'State', 'Pincode', 'Status'];
        
        $doctors = $db->query("
            SELECT d.*, u.username, u.email, h.name AS hosp_name, dl.colony, dl.area, dl.village_town_city, dl.mandal, dl.district, dl.state, dl.pincode
            FROM doctors d
            JOIN users u ON d.user_id = u.id
            LEFT JOIN hospitals h ON d.hospital_id = h.id
            LEFT JOIN doctor_locations dl ON dl.doctor_id = d.id
            ORDER BY d.id ASC
        ")->fetchAll();
        
        foreach ($headers as $colIndex => $header) {
            $sheet->setCellValue([$colIndex + 1, 1], $header);
            $sheet->getStyle([$colIndex + 1, 1])->getFont()->setBold(true);
        }
        
        $row = 2;
        foreach ($doctors as $doc) {
            $sheet->setCellValue([1, $row], $doc['id']);
            $sheet->setCellValue([2, $row], $doc['username']);
            $sheet->setCellValue([3, $row], $doc['email']);
            $sheet->setCellValue([4, $row], $doc['first_name']);
            $sheet->setCellValue([5, $row], $doc['last_name']);
            $sheet->setCellValue([6, $row], $doc['phone']);
            $sheet->setCellValue([7, $row], $doc['specialization']);
            $sheet->setCellValue([8, $row], $doc['experience_years']);
            $sheet->setCellValue([9, $row], $doc['qualification']);
            $sheet->setCellValue([10, $row], $doc['registration_number']);
            $sheet->setCellValue([11, $row], $doc['consultation_fee']);
            $sheet->setCellValue([12, $row], $doc['hosp_name'] ?: 'None');
            $sheet->setCellValue([13, $row], $doc['colony']);
            $sheet->setCellValue([14, $row], $doc['area']);
            $sheet->setCellValue([15, $row], $doc['village_town_city']);
            $sheet->setCellValue([16, $row], $doc['mandal']);
            $sheet->setCellValue([17, $row], $doc['district']);
            $sheet->setCellValue([18, $row], $doc['state']);
            $sheet->setCellValue([19, $row], $doc['pincode']);
            $sheet->setCellValue([20, $row], $doc['status']);
            $row++;
        }
    } else {
        // Default: Patients
        $type = 'patients';
        $filename = 'patients_export_' . date('Ymd_His') . '.xlsx';
        $headers = ['ID', 'Username', 'Email', 'First Name', 'Last Name', 'Phone', 'Alt Phone', 'Emergency Contact', 'DOB', 'Gender', 'Blood Group', 'Address', 'Colony', 'Area', 'City', 'Mandal', 'District', 'State', 'Pincode', 'Created At'];
        
        $patients = $db->query("
            SELECT p.*, u.username, u.email, pl.colony, pl.area, pl.village_town_city, pl.mandal, pl.district, pl.state, pl.pincode
            FROM patients p
            JOIN users u ON p.user_id = u.id
            LEFT JOIN patient_locations pl ON pl.patient_id = p.id
            ORDER BY p.id ASC
        ")->fetchAll();
        
        foreach ($headers as $colIndex => $header) {
            $sheet->setCellValue([$colIndex + 1, 1], $header);
            $sheet->getStyle([$colIndex + 1, 1])->getFont()->setBold(true);
        }
        
        $row = 2;
        foreach ($patients as $pat) {
            $sheet->setCellValue([1, $row], $pat['id']);
            $sheet->setCellValue([2, $row], $pat['username']);
            $sheet->setCellValue([3, $row], $pat['email']);
            $sheet->setCellValue([4, $row], $pat['first_name']);
            $sheet->setCellValue([5, $row], $pat['last_name']);
            $sheet->setCellValue([6, $row], $pat['phone']);
            $sheet->setCellValue([7, $row], $pat['alt_phone']);
            $sheet->setCellValue([8, $row], $pat['emergency_contact']);
            $sheet->setCellValue([9, $row], $pat['dob']);
            $sheet->setCellValue([10, $row], $pat['gender']);
            $sheet->setCellValue([11, $row], $pat['blood_group']);
            $sheet->setCellValue([12, $row], $pat['address']);
            $sheet->setCellValue([13, $row], $pat['colony']);
            $sheet->setCellValue([14, $row], $pat['area']);
            $sheet->setCellValue([15, $row], $pat['village_town_city']);
            $sheet->setCellValue([16, $row], $pat['mandal']);
            $sheet->setCellValue([17, $row], $pat['district']);
            $sheet->setCellValue([18, $row], $pat['state']);
            $sheet->setCellValue([19, $row], $pat['pincode']);
            $sheet->setCellValue([20, $row], $pat['created_at']);
            $row++;
        }
    }
    
    logAudit($_SESSION['user_id'], 'excel_export', "Exported {$type} to Excel.");
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
    
} catch (Exception $e) {
    die("Export Failed: " . $e->getMessage());
}
