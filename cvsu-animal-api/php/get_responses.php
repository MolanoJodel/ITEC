
<?php

header("Content-Type: application/json");
header("Cache-Control: no-store");

// ==========================
// REQUEST METHOD VALIDATION
// ==========================

if ($_SERVER["REQUEST_METHOD"] !== "GET") {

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
require_once __DIR__ . "/db.php";

// ==========================
// REPORT ID VALIDATION
// ==========================

if (
    !isset($_GET["report_id"]) ||
    !is_string($_GET["report_id"])
) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Report ID is required."
    ]);

    exit;

}

$reportId = strtoupper(trim($_GET["report_id"]));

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
// RETRIEVE RESPONSE HISTORY
// ==========================

try {

    // Check if report exists

    $stmt = $conn->prepare(
        "SELECT report_id
         FROM reports
         WHERE report_id = ?
         LIMIT 1"
    );

    $stmt->bind_param("s", $reportId);

    $stmt->execute();

    $report = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$report) {

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Report not found."
        ]);

        exit;

    }

    // Retrieve case responses

    $stmt = $conn->prepare(
        "SELECT
            id,
            report_id,
            responder_name,
            action_taken,
            remarks,
            response_at,
            created_at
         FROM case_responses
         WHERE report_id = ?
         ORDER BY response_at DESC, id DESC"
    );

    $stmt->bind_param("s", $reportId);

    $stmt->execute();

    $result = $stmt->get_result();

    $responses = [];

    while ($row = $result->fetch_assoc()) {

        $responses[] = $row;

    }

    $stmt->close();

    echo json_encode([
        "success" => true,
        "total" => count($responses),
        "responses" => $responses
    ]);

} catch (Throwable $error) {

    error_log(
        "Get responses error: " .
        $error->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" =>
            "Unable to retrieve case responses."
    ]);

}
