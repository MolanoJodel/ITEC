<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function reportError($message, $status = 400) {
    http_response_code($status);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    reportError('Method not allowed.', 405);
}
// Apply rate limiting before processing report data.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/rate_limit.php';

enforceRateLimit($conn, "submit_report", 5, 600);

function getInput($field, $label, $maxLength) {
    $value = $_POST[$field] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        reportError('Invalid ' . $label . '.');
    }
    $value = trim($value);
    if ($value === '' || preg_match('/^\s*$/u', $value)) {
        reportError($label . ' is required.');
    }
    if (mb_strlen($value, 'UTF-8') > $maxLength) {
        reportError($label . ' must not exceed ' . $maxLength . ' characters.');
    }
    return $value;
}

// Validate all fields before saving anything.
$animalType = getInput('animalType', 'Animal type', 100);
$condition = getInput('condition', 'Condition', 20);
$description = getInput('description', 'Description', 2000);
$buildingArea = getInput('buildingArea', 'Building area', 150);
$specificLocation = getInput('specificLocation', 'Specific location', 255);
$coordinates = getInput('coordinates', 'Coordinates', 100);
$reporterName = getInput('reporterName', 'Reporter name', 100);
$email = getInput('email', 'Email', 150);
$phone = getInput('phone', 'Phone number', 30);

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    reportError('Please enter a valid email address.');
}

$phone = preg_replace('/[\s-]+/', '', $phone);
if (!preg_match('/\A(?:09[0-9]{9}|\+639[0-9]{9})\z/', $phone)) {
    reportError('Please enter a valid Philippine mobile number.');
}

$allowedConditions = ['Injured', 'Sick', 'Weak', 'Aggressive', 'Dead', 'Other'];
if (!in_array($condition, $allowedConditions, true)) {
    reportError('Invalid animal condition.');
}

if (!preg_match('/\ALat:\s*(-?\d+(?:\.\d+)?),\s*Lng:\s*(-?\d+(?:\.\d+)?)\z/', $coordinates, $matches)) {
    reportError('Please select a valid location on the map.');
}
$latitude = (float) $matches[1];
$longitude = (float) $matches[2];
if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
    reportError('Invalid map coordinates.');
}

// Required photo validation.
$photo = $_FILES['photo'] ?? null;
if (!is_array($photo) || !isset($photo['error']) || !is_int($photo['error'])) {
    reportError('A photo is required.');
}
if ($photo['error'] === UPLOAD_ERR_INI_SIZE || $photo['error'] === UPLOAD_ERR_FORM_SIZE) {
    reportError('Photo exceeds the upload size limit.', 413);
}
if ($photo['error'] !== UPLOAD_ERR_OK) {
    reportError('A valid photo is required. Please upload it again.');
}
if (!isset($photo['tmp_name']) || !is_string($photo['tmp_name']) || !is_uploaded_file($photo['tmp_name'])) {
    reportError('Invalid photo upload.');
}
$tmp = $photo['tmp_name'];
$size = filesize($tmp);
if ($size === false || $size <= 0) {
    reportError('Invalid or empty photo.');
}
if ($size > 10 * 1024 * 1024) {
    reportError('Photo must not exceed 10MB.', 413);
}

$targetFile = null;
$photoSaved = false;
try {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($tmp);
    $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    $imageInfo = @getimagesize($tmp);
    if (!isset($allowedTypes[$mimeType]) || $imageInfo === false || $imageInfo['mime'] !== $mimeType) {
        reportError('Only valid JPG and PNG photos are allowed.');
    }

    $report_id = 'RPT-' . strtoupper(bin2hex(random_bytes(8)));
    $targetDir = __DIR__ . '/../uploads/';
    if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        throw new RuntimeException('Unable to create upload directory.');
    }
    $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
    $targetFile = $targetDir . $fileName;
    if (!@move_uploaded_file($tmp, $targetFile)) {
        throw new RuntimeException('Unable to save uploaded photo.');
    }
    $photoSaved = true;
    $imagePath = 'uploads/' . $fileName;

    $sql = 'INSERT INTO reports (
        report_id, animal_type, animal_condition, description,
        building_area, specific_location, coordinates,
        reporter_name, reporter_email, reporter_phone, image_path
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
    $stmt = $conn->prepare($sql);
    if (!$stmt || !$stmt->bind_param('sssssssssss', $report_id, $animalType,
        $condition, $description, $buildingArea, $specificLocation,
        $coordinates, $reporterName, $email, $phone, $imagePath) || !$stmt->execute()) {
        throw new RuntimeException('Database insert failed.');
    }
} catch (Throwable $e) {
    if ($photoSaved && is_file($targetFile) && !@unlink($targetFile)) {
        error_log('Report upload cleanup failed.');
    }
    error_log('Report submission failed: ' . $e->getMessage());
    reportError('Unable to save report. Please try again.', 500);
}

// The report is saved. Email failure must not undo it.
try {
    require_once __DIR__ . '/mail_config.php';
    $mail = getMailer();
    $mail->addAddress($email, $reporterName);
    $mail->isHTML(true);
    $safeReporterName = htmlspecialchars($reporterName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeAnimalType = htmlspecialchars($animalType, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeCondition = htmlspecialchars($condition, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $mail->Subject = 'Animal Incident Report Received';
    $mail->Body = "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;border:1px solid #ddd;border-radius:10px;overflow:hidden;'>
            <div style='background:#16a34a;color:white;padding:20px;text-align:center;'>
                <h2>Animal Report Received</h2>
            </div>
            <div style='padding:25px;'>
                <p>Hello <strong>$safeReporterName</strong>,</p>
                <p>Thank you for reporting an injured animal. Your report has been successfully received by the Campus Animal Care System.</p>
                <div style='background:#f5f5f5;padding:20px;border-radius:8px;'>
                    <h3>Your Report ID</h3>
                    <h2 style='color:#16a34a'>$report_id</h2>
                    <p>Keep this Report ID safe. You will use it to track the progress of your report.</p>
                </div>
                <br>
                <table cellpadding='8' style='width:100%;border-collapse:collapse;'>
                    <tr><td><strong>Animal</strong></td><td>$safeAnimalType</td></tr>
                    <tr><td><strong>Condition</strong></td><td>$safeCondition</td></tr>
                    <tr><td><strong>Status</strong></td><td>Pending</td></tr>
                </table>
                <br>
                <p>You can monitor your report anytime using the <strong>Track Report</strong> page.</p>
                <hr>
                <p style='font-size:13px;color:#666;'>Campus Animal Care System<br>CvSU Veterinary Department</p>
            </div>
        </div>";
    if (!$mail->send()) {
        error_log('Report confirmation email could not be sent.');
    }
} catch (Throwable $e) {
    error_log('Report confirmation email failed: ' . $e->getMessage());
}

echo json_encode(['success' => true, 'reportId' => $report_id]);
