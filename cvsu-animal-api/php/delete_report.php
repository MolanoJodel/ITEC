
<?php

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

// ==========================
// HTTP METHOD VALIDATION
// ==========================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);
    header("Allow: POST");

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
        "message" => "Invalid or missing report ID."
    ]);

    exit;
}

$reportId = strtoupper(trim($_POST["id"]));

if (!preg_match(
    '/^RPT-(?:[A-F0-9]{16}|[0-9]{10})$/D',
    $reportId
)) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid report ID format."
    ]);

    exit;
}

$transactionStarted = false;

try {

    // ==========================
    // START DATABASE TRANSACTION
    // ==========================

    $conn->begin_transaction();

    $transactionStarted = true;

    // ==========================
    // FIND AND LOCK REPORT
    // ==========================

    $get = $conn->prepare(
        "SELECT image_path, status, is_archived
         FROM reports
         WHERE report_id = ?
         FOR UPDATE"
    );

    $get->bind_param("s", $reportId);

    $get->execute();

    $result = $get->get_result();

    $row = $result->fetch_assoc();

    $get->close();

    // ==========================
    // REPORT EXISTENCE CHECK
    // ==========================

    if (!$row) {

        $conn->rollback();

        $transactionStarted = false;

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Report not found."
        ]);

        exit;
    }

    // ==========================
    // ARCHIVED REPORT PROTECTION
    // ==========================

    if ((int) $row["is_archived"] === 1) {

        $conn->rollback();

        $transactionStarted = false;

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" => "Archived reports cannot be deleted."
        ]);

        exit;
    }

    // ==========================
    // RESOLVED REPORT PROTECTION
    // ==========================

    if ($row["status"] === "Resolved") {

        $conn->rollback();

        $transactionStarted = false;

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" => "Resolved reports cannot be deleted. Archive the report instead."
        ]);

        exit;
    }

    // ==========================
    // CASE RESPONSE PROTECTION
    // ==========================

    $checkResponse = $conn->prepare(
        "SELECT id
         FROM case_responses
         WHERE report_id = ?
         LIMIT 1"
    );

    $checkResponse->bind_param("s", $reportId);

    $checkResponse->execute();

    $responseResult = $checkResponse->get_result();

    $hasResponses = $responseResult->num_rows > 0;

    $checkResponse->close();

    if ($hasResponses) {

        $conn->rollback();

        $transactionStarted = false;

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" => "This report contains veterinary response records and cannot be deleted."
        ]);

        exit;
    }

    // ==========================
    // SECURE DATABASE DELETION
    // ==========================

    $delete = $conn->prepare(
        "DELETE FROM reports
         WHERE report_id = ?
         AND is_archived = 0
         AND status IN (
             'Pending',
             'Verified',
             'In Progress'
         )"
    );

    $delete->bind_param("s", $reportId);

    $delete->execute();

    $affectedRows = $delete->affected_rows;

    $delete->close();

    if ($affectedRows !== 1) {

        $conn->rollback();

        $transactionStarted = false;

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" => "The report could not be deleted."
        ]);

        exit;
    }

    // ==========================
    // COMMIT DATABASE DELETION
    // ==========================

    $conn->commit();

    $transactionStarted = false;

    // ==========================
    // SAFE IMAGE DELETION
    // ==========================

    $imagePath = $row["image_path"] ?? "";

    if (
        is_string($imagePath) &&
        preg_match(
            '/^uploads\/[a-zA-Z0-9_.-]+\.(jpg|jpeg|png)$/iD',
            $imagePath
        )
    ) {

        $uploadsDirectory = realpath(
            __DIR__ . "/../uploads"
        );

        $candidatePath =
            __DIR__ . "/../" . $imagePath;

        $filePath = realpath($candidatePath);

        if (
            $uploadsDirectory !== false &&
            $filePath !== false &&
            !is_link($candidatePath) &&
            dirname($filePath) === $uploadsDirectory &&
            is_file($filePath)
        ) {

            if (!@unlink($filePath)) {

                error_log(
                    "Report image cleanup failed: " .
                    $reportId
                );

            }

        }

    }

    // ==========================
    // SUCCESS RESPONSE
    // ==========================

    http_response_code(200);

    echo json_encode([
        "success" => true,
        "message" => "Report deleted successfully.",
        "deletedId" => $reportId
    ]);

} catch (Throwable $error) {

    // ==========================
    // ROLLBACK FAILED TRANSACTION
    // ==========================

    if ($transactionStarted) {

        $conn->rollback();

    }

    // ==========================
    // FOREIGN KEY PROTECTION
    // ==========================

    if (
        $error instanceof mysqli_sql_exception &&
        (int) $error->getCode() === 1451
    ) {

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" => "This report contains related records and cannot be deleted."
        ]);

        exit;
    }

    // ==========================
    // SECURE ERROR HANDLING
    // ==========================

    error_log(
        "Delete report error: " .
        $error->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to delete the report."
    ]);

}
