
<?php

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/rate_limit.php";

header("Content-Type: application/json; charset=utf-8");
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
// REPORT ID VALIDATION
// ==========================

$reportId = $_GET["reportId"] ?? "";

if (!is_string($reportId)) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid Report ID."
    ]);

    exit;

}

$reportId = strtoupper(trim($reportId));

// Accept new random Report IDs
// Example: RPT-B60C308A4EFF33C2
//
// Also accept previous timestamp IDs
// Example: RPT-1794273542

if (!preg_match(
    '/^RPT-(?:[A-F0-9]{16}|[0-9]{10})$/D',
    $reportId
)) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid Report ID format."
    ]);

    exit;

}

// ==========================
// RETRIEVE REPORT
// ==========================

try {

    // Only retrieve public tracking information
    $sql = "SELECT
                report_id,
                animal_type,
                animal_condition,
                building_area,
                specific_location,
                submitted_at,
                status
            FROM reports
            WHERE report_id = ?
            LIMIT 1";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {

        throw new RuntimeException(
            "Unable to prepare tracking query."
        );

    }

    $stmt->bind_param("s", $reportId);

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Unable to execute tracking query."
        );

    }

    $result = $stmt->get_result();

    // Limit public tracking requests
    enforceRateLimit($conn, "track_report", 30, 60);

    // ==========================
    // REPORT FOUND
    // ==========================

    if ($result->num_rows > 0) {

        $report = $result->fetch_assoc();

        $report["success"] = true;

        echo json_encode($report);

    } else {

        // Report does not exist
        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "No report found."
        ]);

    }

    $stmt->close();

} catch (Throwable $e) {

    // Record error privately
    error_log(
        "Tracking error: " . $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve report. Please try again."
    ]);

}

$conn->close();
