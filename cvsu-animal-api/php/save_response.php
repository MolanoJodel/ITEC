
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

$requiredFields = [
    "report_id",
    "responder_name",
    "action_taken",
    "response_at"
];

foreach ($requiredFields as $field) {

    if (
        !isset($_POST[$field]) ||
        !is_string($_POST[$field]) ||
        trim($_POST[$field]) === ""
    ) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Please complete all required fields."
        ]);

        exit;

    }

}

if (
    isset($_POST["remarks"]) &&
    !is_string($_POST["remarks"])
) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid remarks."
    ]);

    exit;

}

// ==========================
// CLEAN INPUT
// ==========================

$reportId = strtoupper(trim($_POST["report_id"]));

$responderName = trim($_POST["responder_name"]);

$actionTaken = trim($_POST["action_taken"]);

$remarks = trim($_POST["remarks"] ?? "");

$responseAt = trim($_POST["response_at"]);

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
// LENGTH VALIDATION
// ==========================

if (
    strlen($responderName) > 150 ||
    strlen($actionTaken) > 3000 ||
    strlen($remarks) > 3000
) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Input exceeds the allowed length."
    ]);

    exit;

}

// ==========================
// DATE AND TIME VALIDATION
// ==========================

$timezone = new DateTimeZone("Asia/Manila");

$date = DateTimeImmutable::createFromFormat(
    "!Y-m-d\TH:i",
    $responseAt,
    $timezone
);

if (
    !$date ||
    $date->format("Y-m-d\TH:i") !== $responseAt ||
    $date > new DateTimeImmutable("now", $timezone)
) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid response date or time."
    ]);

    exit;

}

$responseAt = $date->format("Y-m-d H:i:s");

// ==========================
// DATABASE TRANSACTION
// ==========================

$transactionStarted = false;

try {

    $conn->begin_transaction();

    $transactionStarted = true;

    // ==========================
    // VERIFY EXISTING REPORT
    // ==========================

    $stmt = $conn->prepare(
        "SELECT status
         FROM reports
         WHERE report_id = ?
         FOR UPDATE"
    );

    $stmt->bind_param("s", $reportId);

    $stmt->execute();

    $report = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$report) {

        $conn->rollback();

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Report not found."
        ]);

        exit;

    }

    // ==========================
    // STATUS VALIDATION
    // ==========================

    $allowedStatuses = [
        "Verified",
        "In Progress"
    ];

    if (!in_array(
        $report["status"],
        $allowedStatuses,
        true
    )) {

        $conn->rollback();

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" =>
                "Responses can only be recorded for verified or in-progress reports."
        ]);

        exit;

    }

    // ==========================
    // SAVE CASE RESPONSE
    // ==========================

    $stmt = $conn->prepare(
        "INSERT INTO case_responses (
            report_id,
            responder_name,
            action_taken,
            remarks,
            response_at
        ) VALUES (?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "sssss",
        $reportId,
        $responderName,
        $actionTaken,
        $remarks,
        $responseAt
    );

    $stmt->execute();

    $responseId = $conn->insert_id;

    $stmt->close();

    $conn->commit();

    $transactionStarted = false;

    http_response_code(201);

    echo json_encode([
        "success" => true,
        "message" => "Case response recorded successfully.",
        "response_id" => $responseId
    ]);

} catch (Throwable $error) {

    if ($transactionStarted) {

        try {

            $conn->rollback();

        } catch (Throwable $rollbackError) {

            error_log(
                "Response rollback error: " .
                $rollbackError->getMessage()
            );

        }

    }

    error_log(
        "Save response error: " .
        $error->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" =>
            "Unable to save case response. Please try again."
    ]);

}
