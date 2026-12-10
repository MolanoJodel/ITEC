
<?php

// ==========================
// RATE LIMITING FUNCTION
// ==========================

function checkRateLimit(
    mysqli $conn,
    string $action,
    int $maxAttempts,
    int $windowSeconds
): array {

    // Get the client's IP address
    $ipAddress = $_SERVER["REMOTE_ADDR"] ?? "";

    if (!filter_var($ipAddress, FILTER_VALIDATE_IP)) {
        throw new RuntimeException("Invalid client IP address.");
    }

    // Start transaction
    $conn->begin_transaction();

    try {

        // Create a record if one does not exist
        $insert = $conn->prepare("
            INSERT INTO rate_limits
                (ip_address, action_type, attempts, window_start)
            VALUES (?, ?, 0, NOW())
            ON DUPLICATE KEY UPDATE id = id
        ");

        $insert->bind_param("ss", $ipAddress, $action);
        $insert->execute();
        $insert->close();

        // Get current request count
        $get = $conn->prepare("
            SELECT
                id,
                attempts,
                TIMESTAMPDIFF(
                    SECOND,
                    window_start,
                    NOW()
                ) AS elapsed
            FROM rate_limits
            WHERE ip_address = ?
            AND action_type = ?
            FOR UPDATE
        ");

        $get->bind_param("ss", $ipAddress, $action);
        $get->execute();

        $result = $get->get_result();
        $record = $result->fetch_assoc();

        $get->close();

        if (!$record) {
            throw new RuntimeException(
                "Rate limit record not found."
            );
        }

        $id = (int) $record["id"];
        $attempts = (int) $record["attempts"];
        $elapsed = (int) $record["elapsed"];

        // ==========================
        // RESET EXPIRED WINDOW
        // ==========================

        if ($elapsed >= $windowSeconds) {

            $reset = $conn->prepare("
                UPDATE rate_limits
                SET attempts = 1,
                    window_start = NOW()
                WHERE id = ?
            ");

            $reset->bind_param("i", $id);
            $reset->execute();
            $reset->close();

            $conn->commit();

            return [
                "allowed" => true,
                "retry_after" => 0
            ];

        }

        // ==========================
        // CHECK REQUEST LIMIT
        // ==========================

        if ($attempts >= $maxAttempts) {

            $conn->commit();

            return [
                "allowed" => false,
                "retry_after" => max(
                    1,
                    $windowSeconds - $elapsed
                )
            ];

        }

        // ==========================
        // INCREASE REQUEST COUNT
        // ==========================

        $update = $conn->prepare("
            UPDATE rate_limits
            SET attempts = attempts + 1
            WHERE id = ?
        ");

        $update->bind_param("i", $id);
        $update->execute();
        $update->close();

        $conn->commit();

        return [
            "allowed" => true,
            "retry_after" => 0
        ];

    } catch (Throwable $e) {

        $conn->rollback();

        throw $e;

    }

}

// ==========================
// REJECT EXCESSIVE REQUESTS
// ==========================

function enforceRateLimit(
    mysqli $conn,
    string $action,
    int $maxAttempts,
    int $windowSeconds
): void {

    try {

        $result = checkRateLimit(
            $conn,
            $action,
            $maxAttempts,
            $windowSeconds
        );

        if (!$result["allowed"]) {

            http_response_code(429);

            header(
                "Content-Type: application/json; charset=utf-8"
            );

            header(
                "Retry-After: " . $result["retry_after"]
            );

            echo json_encode([
                "success" => false,
                "message" =>
                    "Too many requests. Please try again later.",
                "retry_after" => $result["retry_after"]
            ]);

            exit;

        }

    } catch (Throwable $e) {

        error_log(
            "Rate limiting error: " . $e->getMessage()
        );

        http_response_code(503);

        header(
            "Content-Type: application/json; charset=utf-8"
        );

        echo json_encode([
            "success" => false,
            "message" =>
                "Service temporarily unavailable. Please try again."
        ]);

        exit;

    }

}

// ==========================
// RESET RATE LIMIT
// ==========================

function resetRateLimit(
    mysqli $conn,
    string $action
): void {

    $ipAddress = $_SERVER["REMOTE_ADDR"] ?? "";

    $stmt = $conn->prepare("
        DELETE FROM rate_limits
        WHERE ip_address = ?
        AND action_type = ?
    ");

    $stmt->bind_param(
        "ss",
        $ipAddress,
        $action
    );

    $stmt->execute();
    $stmt->close();

}
