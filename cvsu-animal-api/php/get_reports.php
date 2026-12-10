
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
// RETRIEVE REPORTS
// ==========================

try {

    $sql = "SELECT * FROM reports
            ORDER BY submitted_at DESC";

    $result = $conn->query($sql);

    $reports = [];

    while ($row = $result->fetch_assoc()) {

        $reports[] = [

            "id" => $row["id"],

            // Existing report information

            "reportId" => $row["report_id"],
            "animalType" => $row["animal_type"],
            "condition" => $row["animal_condition"],
            "description" => $row["description"],
            "buildingArea" => $row["building_area"],
            "specificLocation" => $row["specific_location"],
            "coordinates" => $row["coordinates"],

            // Reporter information

            "reporterName" => $row["reporter_name"],
            "email" => $row["reporter_email"],
            "phone" => $row["reporter_phone"],

            // Report status

            "status" => $row["status"],
            "submittedAt" => $row["submitted_at"],

            // Archive information

            "isArchived" => (int) $row["is_archived"],
            "archivedAt" => $row["archived_at"],

            // Existing image compatibility

            "images" => !empty($row["image_path"])
                ? [$row["image_path"]]
                : []

        ];

    }

    echo json_encode(
        $reports,
        JSON_THROW_ON_ERROR
    );

} catch (Throwable $error) {

    error_log(
        "Get reports error: " .
        $error->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve reports."
    ]);

}
