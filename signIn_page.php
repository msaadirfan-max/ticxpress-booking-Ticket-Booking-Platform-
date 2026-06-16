<?php
// Start output buffering and session
ob_start();
session_start();

header("Content-Type: application/json");
require_once __DIR__ . "/db_config.php";

$response = ["success" => false, "message" => "Something went wrong."];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST["email"] ?? '';
    $phone = $_POST["phone_number"] ?? '';
    $password = $_POST["password"] ?? '';

    if ((!empty($email) || !empty($phone)) && !empty($password)) {
        // Check users table
        $query = !empty($email)
            ? "SELECT * FROM users WHERE email = ?"
            : "SELECT * FROM users WHERE phone_number = ?";
        $param = !empty($email) ? $email : $phone;

        $stmt = $connection->prepare($query);
        if ($stmt) {
            $stmt->bind_param("s", $param);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                if (password_verify($password, $row["password_hash"])) {
                    // Regenerate session ID for security
                    session_regenerate_id(true);

                    // Standardize session variables
                    $_SESSION["user_id"] = $row["user_id"];
                    $_SESSION["email"] = $row["email"];
                    $_SESSION["role"] = $row["role"];
                    $_SESSION["username"] = $row["username"] ?? $row["email"];
                    $_SESSION["last_activity"] = time();

                    $response = [
                        "success" => true,
                        "message" => "Login successful!",
                        "role" => $row["role"]
                    ];
                }
                $stmt->close();
                echo json_encode($response);
                exit;
            }
        }

        // Check admins table
        $query = !empty($email)
            ? "SELECT * FROM admins WHERE email = ?"
            : "SELECT * FROM admins WHERE phone_number = ?";
        $param = !empty($email) ? $email : $phone;

        $stmt = $connection->prepare($query);
        if ($stmt) {
            $stmt->bind_param("s", $param);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                if (password_verify($password, $row["password_hash"])) {
                    // Regenerate session ID for security
                    session_regenerate_id(true);

                    // Standardize session variables (using user_id for both)
                    $_SESSION["user_id"] = $row["admin_id"];
                    $_SESSION["email"] = $row["email"];
                    $_SESSION["role"] = "admin";
                    $_SESSION["username"] = $row["username"] ?? $row["email"];
                    $_SESSION["last_activity"] = time();

                    $response = [
                        "success" => true,
                        "message" => "Admin login successful!",
                        "role" => "admin"
                    ];
                }
            }
            $stmt->close();
        }
    }
}

echo json_encode($response);
ob_end_flush();
?>