
<?php

header("Content-Type: application/json");
header("Cache-Control: no-store");

// ==========================
// REQUEST METHOD VALIDATION
// ==========================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Method not allowed."
    ]);

    exit;

}

// ==========================
// SECURITY REQUIREMENTS
// ==========================

require_once __DIR__ . "/auth_check.php";
require_once __DIR__ . "/csrf_check.php";
require_once __DIR__ . "/db.php";

// ==========================
// INPUT VALIDATION
// ==========================

if (
    !isset($_POST["id"]) ||
    !is_string($_POST["id"])
) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Report ID is required."
    ]);

    exit;

}

$reportId = strtoupper(trim($_POST["id"]));

// ==========================
// REPORT ID VALIDATION
// ==========================

if (!preg_match(
    '/^RPT-(?:[A-F0-9]{16}|[0-9]{10})$/D',
    $reportId
)) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid Report ID."
    ]);

    exit;

}

// ==========================
// ARCHIVE REPORT
// ==========================

try {

    // Check current report information

    $stmt = $conn->prepare(
        "SELECT status, is_archived
         FROM reports
         WHERE report_id = ?
         LIMIT 1"
    );

    $stmt->bind_param("s", $reportId);

    $stmt->execute();

    $report = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    // ==========================
    // REPORT EXISTENCE VALIDATION
    // ==========================

    if (!$report) {

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Report not found."
        ]);

        exit;

    }

    // ==========================
    // ARCHIVE STATUS VALIDATION
    // ==========================

    if ((int) $report["is_archived"] === 1) {

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" => "This report is already archived."
        ]);

        exit;

    }

    // ==========================
    // RESOLVED REPORTS ONLY
    // ==========================

    if ($report["status"] !== "Resolved") {

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" =>
                "Only resolved reports can be archived."
        ]);

        exit;

    }

    // ==========================
    // PHILIPPINE DATE AND TIME
    // ==========================

    $timezone = new DateTimeZone("Asia/Manila");

    $archivedAt = (
        new DateTimeImmutable("now", $timezone)
    )->format("Y-m-d H:i:s");

    // ==========================
    // SECURE ARCHIVE UPDATE
    // ==========================

    $stmt = $conn->prepare(
        "UPDATE reports
         SET is_archived = 1,
             archived_at = ?
         WHERE report_id = ?
         AND status = 'Resolved'
         AND is_archived = 0"
    );

    $stmt->bind_param(
        "ss",
        $archivedAt,
        $reportId
    );

    $stmt->execute();

    $affectedRows = $stmt->affected_rows;

    $stmt->close();

    // ==========================
    // CONCURRENT UPDATE CHECK
    // ==========================

    if ($affectedRows !== 1) {

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" =>
                "Unable to archive report. Please refresh and try again."
        ]);

        exit;

    }

    // ==========================
    // SUCCESS RESPONSE
    // ==========================

    echo json_encode([
        "success" => true,
        "message" => "Report archived successfully."
    ]);

} catch (Throwable $error) {

    error_log(
        "Archive report error: " .
        $error->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" =>
            "Unable to archive report. Please try again."
    ]);

}
