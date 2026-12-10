
<?php

require_once __DIR__ . "/auth_check.php";
require_once __DIR__ . "/csrf_check.php";
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/mail_config.php";

header("Content-Type: application/json; charset=utf-8");

// ==========================
// GET INPUT SAFELY
// ==========================

$reportId = $_POST["id"] ?? "";
$status = $_POST["status"] ?? "";

// Check input types
if (!is_string($reportId) || !is_string($status)) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid input."
    ]);

    exit;

}

$reportId = strtoupper(trim($reportId));
$status = trim($status);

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
// STATUS ALLOWLIST VALIDATION
// ==========================

$allowedStatuses = [
    "Pending",
    "Verified",
    "In Progress",
    "Resolved"
];

if (!in_array($status, $allowedStatuses, true)) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid report status."
    ]);

    exit;

}

// ==========================
// DATABASE OPERATIONS
// ==========================

try {

    // ==========================
    // CHECK IF REPORT EXISTS
    // ==========================

    $get = $conn->prepare("
        SELECT
            reporter_name,
            reporter_email,
            animal_type,
            animal_condition,
            status
        FROM reports
        WHERE report_id = ?
        LIMIT 1
    ");

    if (!$get) {

        throw new RuntimeException(
            "Unable to prepare report query."
        );

    }

    $get->bind_param("s", $reportId);

    if (!$get->execute()) {

        throw new RuntimeException(
            "Unable to retrieve report."
        );

    }

    $result = $get->get_result();

    if ($result->num_rows === 0) {

        $get->close();

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Report not found."
        ]);

        exit;

    }

    $report = $result->fetch_assoc();

    $get->close();

    // ==========================
    // CHECK CURRENT STATUS
    // ==========================

    if ($report["status"] === $status) {

        echo json_encode([
            "success" => true,
            "message" => "Report status is already up to date."
        ]);

        exit;

    }

    // ==========================
    // STATUS TRANSITION VALIDATION
    // ==========================

    $allowedTransitions = [
        "Pending" => ["Verified"],
        "Verified" => ["In Progress"],
        "In Progress" => ["Resolved"],
        "Resolved" => []
    ];

    $currentStatus = $report["status"];

    if (!in_array(
        $status,
        $allowedTransitions[$currentStatus] ?? [],
        true
    )) {

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" => "Invalid status transition."
        ]);

        exit;

    }


    // ==========================
    // UPDATE REPORT STATUS
    // ==========================
    $sql = "UPDATE reports
            SET status = ?
            WHERE report_id = ?
            AND status = ?";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {

        throw new RuntimeException(
            "Unable to prepare status update."
        );

    }

    $stmt->bind_param(
        "sss",
        $status,
        $reportId,
        $currentStatus
    );

    if (!$stmt->execute()) {

        throw new RuntimeException(
            "Unable to update report status."
        );

    }

    if ($stmt->affected_rows === 0) {

        $stmt->close();

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" => "Report was not updated. Please refresh and try again."
        ]);

        exit;

    }

    $stmt->close();

    // ==========================
    // GET REPORT INFORMATION
    // ==========================

    $name = $report["reporter_name"];
    $email = $report["reporter_email"];
    $animal = $report["animal_type"];
    $condition = $report["animal_condition"];

    // ==========================
    // STATUS MESSAGE
    // ==========================

  
if ($status === "Pending") {

    $message =
        "Your report has been received and is waiting for veterinary review.";

} elseif ($status === "Verified") {

    $message =
        "Your report has been verified by the Veterinary Department and is awaiting an appropriate response.";

} elseif ($status === "In Progress") {

    $message =
        "The Veterinary Department is currently responding to your report.";

} elseif ($status === "Resolved") {

    $message =
        "The veterinary team has marked your report as resolved.";

}


    // ==========================
    // SEND EMAIL NOTIFICATION
    // ==========================

    if (
        !empty($email) &&
        filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        try {

            $mail = getMailer();

            $mail->addAddress($email, $name);

            // ==========================
            // HTML EMAIL ESCAPING
            // ==========================

            $safeName = htmlspecialchars(
                $name,
                ENT_QUOTES | ENT_SUBSTITUTE,
                "UTF-8"
            );

            $safeReportId = htmlspecialchars(
                $reportId,
                ENT_QUOTES | ENT_SUBSTITUTE,
                "UTF-8"
            );

            $safeAnimal = htmlspecialchars(
                $animal,
                ENT_QUOTES | ENT_SUBSTITUTE,
                "UTF-8"
            );

            $safeCondition = htmlspecialchars(
                $condition,
                ENT_QUOTES | ENT_SUBSTITUTE,
                "UTF-8"
            );

            $safeStatus = htmlspecialchars(
                $status,
                ENT_QUOTES | ENT_SUBSTITUTE,
                "UTF-8"
            );

            $safeMessage = htmlspecialchars(
                $message,
                ENT_QUOTES | ENT_SUBSTITUTE,
                "UTF-8"
            );

            // ==========================
            // EMAIL CONTENT
            // ==========================

            $mail->Subject =
                "Animal Report Status Updated";

            $mail->Body = "

            <div style='font-family:Arial,sans-serif;
                        max-width:600px;
                        margin:auto;
                        border:1px solid #ddd;
                        border-radius:10px;
                        overflow:hidden;'>

                <div style='background:#2563eb;
                            color:white;
                            padding:20px;
                            text-align:center;'>

                    <h2>Report Status Updated</h2>

                </div>

                <div style='padding:25px;'>

                    <p>
                        Hello <strong>$safeName</strong>,
                    </p>

                    <p>
                        Your animal incident report has been updated.
                    </p>

                    <table
                        cellpadding='8'
                        style='width:100%;
                               border-collapse:collapse;'>

                        <tr>
                            <td><strong>Report ID</strong></td>
                            <td>$safeReportId</td>
                        </tr>

                        <tr>
                            <td><strong>Animal</strong></td>
                            <td>$safeAnimal</td>
                        </tr>

                        <tr>
                            <td><strong>Condition</strong></td>
                            <td>$safeCondition</td>
                        </tr>

                        <tr>
                            <td><strong>Current Status</strong></td>
                            <td><strong>$safeStatus</strong></td>
                        </tr>

                    </table>

                    <br>

                    <div style='background:#f5f5f5;
                                padding:15px;
                                border-radius:8px;'>

                        $safeMessage

                    </div>

                    <br>

                    <p>
                        You may continue tracking your report
                        anytime using your
                        <strong>Report ID</strong>.
                    </p>

                    <hr>

                    <p style='font-size:13px;color:#666;'>

                        Campus Animal Care System<br>

                        CvSU Veterinary Department

                    </p>

                </div>

            </div>

            ";

            if (!$mail->send()) {

                error_log(
                    "Status notification email failed for " .
                    $reportId
                );

            }

        } catch (Throwable $e) {

            // Status remains updated even if email fails
            error_log(
                "Status email error: " .
                $e->getMessage()
            );

        }

    }

    // ==========================
    // SUCCESS RESPONSE
    // ==========================

    echo json_encode([
        "success" => true,
        "message" => "Report status updated successfully."
    ]);

} catch (Throwable $e) {

    // Record database error privately
    error_log(
        "Update status error: " .
        $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to update report status. Please try again."
    ]);

}

$conn->close();
