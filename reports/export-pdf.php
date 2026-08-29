<?php
/**
 * PDF Exporter using TCPDF
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../database/config.php';
require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../vendor/autoload.php';

// Access Check: Require session active
requireLogin();

$db = getDBConnection();
$type = $_GET['type'] ?? '';

if (empty($type)) {
    die("Invalid report type requested.");
}

// Clean buffer to prevent corruption in PDF output
if (ob_get_level()) {
    ob_end_clean();
}

try {
    // Create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

    // Document Information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Deep Healthcare Health System');
    $pdf->SetTitle(ucfirst($type) . ' Report');

    // Remove default header/footer
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);

    // Set margins and auto page breaks
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(TRUE, 15);
    $pdf->SetFont('helvetica', '', 10);

    // Add a page
    $pdf->AddPage();

    if ($type === 'prescription') {
        $id = $_GET['id'] ?? 0;
        
        // Fetch prescription, patient, doctor, appointment details
        $stmt = $db->prepare("
            SELECT pr.*, p.first_name AS pat_first, p.last_name AS pat_last, p.dob, p.gender, p.blood_group,
                   d.first_name AS doc_first, d.last_name AS doc_last, d.specialization, d.phone AS doc_phone,
                   a.appointment_date, c.name AS clinic_name, c.address AS clinic_address
            FROM prescriptions pr
            JOIN patients p ON pr.patient_id = p.id
            JOIN doctors d ON pr.doctor_id = d.id
            JOIN appointments a ON pr.appointment_id = a.id
            JOIN clinics c ON a.clinic_id = c.id
            WHERE pr.id = ?
        ");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        
        if (!$data) {
            die("Prescription not found.");
        }

        // Restrict patient from downloading others' prescriptions
        if ($_SESSION['role'] === 'patient') {
            $stmt = $db->prepare("SELECT id FROM patients WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $currPatient = $stmt->fetch();
            if (!$currPatient || $currPatient['id'] != $data['patient_id']) {
                die("Unauthorized access.");
            }
        }

        $logoPath = __DIR__ . '/../assets/img/logo.jpg';
        // Prescription Header
        $html = '
        <table cellpadding="4">
            <tr>
                <td width="12%">
                    <img src="' . $logoPath . '" style="width: 40px; height: 40px;" />
                </td>
                <td width="53%">
                    <h2 style="color:#0066cc; margin:0; font-size:14px;">' . BRAND_NAME . '</h2>
                    <span style="color:#718096; font-size:8px; font-weight:bold;">Powered by ' . COMPANY_NAME . '</span><br>
                    <span style="color:#2d3748; font-weight:bold; font-size:8px;">Branch: ' . htmlspecialchars($data['clinic_name']) . '</span><br>
                    <span style="color:#718096; font-size:8px;">Address: ' . htmlspecialchars($data['clinic_address']) . '</span>
                </td>
                <td width="35%" style="text-align:right;">
                    <h3 style="color:#2d3748; margin:0; font-size:11px;">DIGITAL Rx</h3>
                    <span style="color:#718096; font-size:8px;">Date: ' . $data['appointment_date'] . '</span><br>
                    <span style="color:#ef4444; font-weight:bold; font-size:8px;">Verify: ' . htmlspecialchars($data['qr_verify_code'] ?? 'Rx_N/A') . '</span>
                </td>
            </tr>
        </table>
        <hr style="color:#e2e8f0; height:1px;">
        
        <h4 style="color:#0d8a72; margin-top:10px;">Patient Information</h4>
        <table cellpadding="4" style="background-color:#f8fafc;">
            <tr>
                <td width="50%"><strong>Name:</strong> ' . htmlspecialchars($data['pat_first'] . ' ' . $data['pat_last']) . '</td>
                <td width="50%"><strong>Gender:</strong> ' . ucfirst($data['gender']) . '</td>
            </tr>
            <tr>
                <td width="50%"><strong>DOB:</strong> ' . $data['dob'] . '</td>
                <td width="50%"><strong>Blood Group:</strong> ' . $data['blood_group'] . '</td>
            </tr>
        </table>
        
        <h4 style="color:#0d8a72; margin-top:20px;">Medication details</h4>
        <table cellpadding="8" border="1" style="border-color:#e2e8f0;">
            <tr style="background-color:#0d8a72; color:#ffffff; font-weight:bold;">
                <th width="40%">Medicine Name</th>
                <th width="20%">Dosage</th>
                <th width="20%">Frequency</th>
                <th width="20%">Duration</th>
            </tr>
            <tr>
                <td><strong>' . htmlspecialchars($data['medicine_name']) . '</strong></td>
                <td>' . htmlspecialchars($data['dosage']) . '</td>
                <td>' . htmlspecialchars($data['frequency']) . '</td>
                <td>' . htmlspecialchars($data['duration']) . '</td>
            </tr>
        </table>';
        
        if (!empty($data['instructions'])) {
            $html .= '
            <h4 style="color:#0d8a72; margin-top:20px;">Intake Instructions</h4>
            <div style="background-color:#fffbeb; padding:10px; border-left:4px solid #dd6b20;">
                ' . nl2br(htmlspecialchars($data['instructions'])) . '
            </div>';
        }

        $html .= '
        <br><br><br>
        <table cellpadding="4">
            <tr>
                <td width="50%">
                    <strong>Doctor Signature:</strong><br>';

        if (!empty($data['doctor_signature'])) {
            $html .= '<img src="' . htmlspecialchars($data['doctor_signature']) . '" style="width:150px; height:50px;" /><br>';
        } else {
            $html .= '<br><span style="color:#a0aec0; font-size:11px;">[No Signature Uploaded]</span><br><br>';
        }

        $html .= '
                    Dr. ' . htmlspecialchars($data['doc_first'] . ' ' . $data['doc_last']) . '<br>
                    <span style="color:#718096; font-size:9px;">' . htmlspecialchars($data['specialization']) . '</span>
                </td>
                <td width="50%" style="text-align:right; vertical-align:bottom;">
                    <span style="color:#718096; font-size:8px;">Scan the QR code to verify this digital prescription.<br>
                    © 2026 ' . BRAND_NAME . '. All Rights Reserved.<br>
                    Powered by ' . COMPANY_NAME . '</span>
                </td>
            </tr>
        </table>';

        $pdf->writeHTML($html, true, false, true, false, '');

        // Generate QR code for verification in TCPDF
        $barcode_style = array(
            'border' => 1,
            'vpadding' => 'auto',
            'hpadding' => 'auto',
            'fgcolor' => array(0, 102, 204), // Medical Blue #0066cc
            'bgcolor' => false,
            'module_width' => 1,
            'module_height' => 1
        );
        $verifyUrl = SITE_URL . '/reports/export-pdf.php?type=prescription&id=' . $data['id'];
        $pdf->write2DBarcode($verifyUrl, 'QRCODE,H', 158, $pdf->GetY() - 32, 28, 28, $barcode_style, 'N');

        $pdf->Output('Prescription_' . $data['id'] . '.pdf', 'I');
        exit();

    } elseif ($type === 'appointments') {
        requireRole('admin');
        $clinicId = $_GET['clinic_id'] ?? '';
        
        if (!empty($clinicId)) {
            $stmt = $db->prepare("
                SELECT a.*, p.first_name AS pat_first, p.last_name AS pat_last, d.first_name AS doc_first, d.last_name AS doc_last, c.name AS clinic_name
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                JOIN doctors d ON a.doctor_id = d.id
                JOIN clinics c ON a.clinic_id = c.id
                WHERE a.clinic_id = ?
                ORDER BY a.appointment_date DESC
            ");
            $stmt->execute([$clinicId]);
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

        $logoPath = __DIR__ . '/../assets/img/logo.jpg';
        // Render PDF
        $html = '
        <table cellpadding="4" style="margin-bottom: 15px;">
            <tr>
                <td width="12%">
                    <img src="' . $logoPath . '" style="width: 40px; height: 40px;" />
                </td>
                <td width="88%">
                    <h2 style="color:#0066cc; margin:0; font-size:14px;">' . BRAND_NAME . ' - Appointments Report</h2>
                    <span style="color:#718096; font-size:8px; font-weight:bold;">Powered by ' . COMPANY_NAME . ' | Generated on: ' . date('Y-m-d H:i:s') . '</span>
                </td>
            </tr>
        </table>
        <hr style="color:#e2e8f0; height:1px; margin-bottom:10px;">';
        $html .= '<table cellpadding="6" border="1" style="border-color:#e2e8f0;">
            <tr style="background-color:#f1f5f9; font-weight:bold;">
                <th>Patient</th>
                <th>Doctor</th>
                <th>Clinic</th>
                <th>Scheduled Time</th>
                <th>Status</th>
            </tr>';
        
        foreach ($records as $r) {
            $html .= '<tr>
                <td>' . htmlspecialchars($r['pat_first'] . ' ' . $r['pat_last']) . '</td>
                <td>Dr. ' . htmlspecialchars($r['doc_first'] . ' ' . $r['doc_last']) . '</td>
                <td>' . htmlspecialchars($r['clinic_name']) . '</td>
                <td>' . $r['appointment_date'] . ' ' . $r['appointment_time'] . '</td>
                <td>' . ucfirst($r['status']) . '</td>
            </tr>';
        }
        $html .= '</table>';

        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output('Appointments_Report.pdf', 'I');
        exit();

    } elseif ($type === 'revenue') {
        requireRole('admin');
        $clinicId = $_GET['clinic_id'] ?? '';
        
        if (!empty($clinicId)) {
            $stmt = $db->prepare("
                SELECT p.*, pat.first_name, pat.last_name, a.appointment_date
                FROM payments p
                JOIN patients pat ON p.patient_id = pat.id
                JOIN appointments a ON p.appointment_id = a.id
                WHERE a.clinic_id = ?
                ORDER BY p.payment_date DESC
            ");
            $stmt->execute([$clinicId]);
        } else {
            $stmt = $db->query("
                SELECT p.*, pat.first_name, pat.last_name, a.appointment_date
                FROM payments p
                JOIN patients pat ON p.patient_id = pat.id
                JOIN appointments a ON p.appointment_id = a.id
                ORDER BY p.payment_date DESC
            ");
        }
        $records = $stmt->fetchAll();

        $logoPath = __DIR__ . '/../assets/img/logo.jpg';
        // Render PDF
        $html = '
        <table cellpadding="4" style="margin-bottom: 15px;">
            <tr>
                <td width="12%">
                    <img src="' . $logoPath . '" style="width: 40px; height: 40px;" />
                </td>
                <td width="88%">
                    <h2 style="color:#0066cc; margin:0; font-size:14px;">' . BRAND_NAME . ' - Gross Revenue Report</h2>
                    <span style="color:#718096; font-size:8px; font-weight:bold;">Powered by ' . COMPANY_NAME . ' | Generated on: ' . date('Y-m-d H:i:s') . '</span>
                </td>
            </tr>
        </table>
        <hr style="color:#e2e8f0; height:1px; margin-bottom:10px;">';
        $html .= '<table cellpadding="6" border="1" style="border-color:#e2e8f0;">
            <tr style="background-color:#f1f5f9; font-weight:bold;">
                <th>Patient</th>
                <th>Appointment Date</th>
                <th>Payment Date</th>
                <th>Method</th>
                <th>Amount</th>
                <th>Status</th>
            </tr>';
        
        $total = 0;
        foreach ($records as $r) {
            $html .= '<tr>
                <td>' . htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) . '</td>
                <td>' . $r['appointment_date'] . '</td>
                <td>' . $r['payment_date'] . '</td>
                <td>' . ucfirst($r['payment_method']) . '</td>
                <td>$' . number_format($r['amount'], 2) . '</td>
                <td>' . ucfirst($r['status']) . '</td>
            </tr>';
            if ($r['status'] === 'completed') {
                $total += $r['amount'];
            }
        }
        $html .= '<tr style="background-color:#f8fafc; font-weight:bold;">
            <td colspan="4" style="text-align:right;">Total Gross Revenue:</td>
            <td colspan="2">$' . number_format($total, 2) . '</td>
        </tr>';
        $html .= '</table>';

        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output('Revenue_Report.pdf', 'I');
        exit();
    }

} catch (Exception $e) {
    die("PDF Generation Failed: " . $e->getMessage());
}
