<?php
// ==============================================
// HEADERS AND INITIALIZATION
// ==============================================
header("Content-Type: application/json");
require_once "db_config.php";

// Initialize response array
$response = [
    "success" => false,
    "message" => "Signup failed.",
    "errors" => []
];

// ==============================================
// REQUEST METHOD VALIDATION
// ==============================================
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $response["message"] = "Invalid request method.";
    echo json_encode($response);
    exit;
}

// ==============================================
// DATA COLLECTION AND SANITIZATION
// ==============================================
// Get raw POST data
$rawData = file_get_contents('php://input');
$data = json_decode($rawData, true) ?? $_POST; // Fallback to regular POST

// Trim all string inputs
$name = trim($data["full_name"] ?? '');
$email = trim($data["email"] ?? '');
$phone = trim($data["phone_number"] ?? ''); // Stored exactly as provided
$role = trim($data["role"] ?? '');
$password = $data["password"] ?? '';

// ==============================================
// INPUT VALIDATION
// ==============================================
// Validate required fields
$errors = [];
if (empty($name))
    $errors[] = "Full name is required.";
if (empty($email))
    $errors[] = "Email is required.";
if (empty($password))
    $errors[] = "Password is required.";
if (empty($role))
    $errors[] = "Role is required.";

// Validate email format
if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Invalid email format.";
}

// Return validation errors if any
if (!empty($errors)) {
    $response["message"] = "Validation failed";
    $response["errors"] = $errors;
    echo json_encode($response);
    exit;
}

// ==============================================
// PASSWORD PROCESSING
// ==============================================
// Hash the password securely
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);
if ($hashedPassword === false) {
    $response["message"] = "Password hashing failed.";
    echo json_encode($response);
    exit;
}

// ==============================================
// DATABASE OPERATION
// ==============================================
try {
    // Prepare SQL statement
    $sql = "INSERT INTO users (full_name, email, phone_number, password_hash, role) 
            VALUES (?, ?, ?, ?, ?)";

    $stmt = $connection->prepare($sql);
    if ($stmt === false) {
        throw new Exception("Prepare failed: " . $connection->error);
    }

    // Bind parameters and execute
    $stmt->bind_param("sssss", $name, $email, $phone, $hashedPassword, $role);

    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    // ==============================================
    // SUCCESS RESPONSE
    // ==============================================
    $response["success"] = true;
    $response["message"] = "Account created successfully!";
    $response["user_id"] = $stmt->insert_id;

} catch (Exception $e) {
    // ==============================================
    // ERROR HANDLING
    // ==============================================
    $errorCode = $e->getCode();

    // Handle duplicate entries
    if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
        if (strpos($e->getMessage(), 'email') !== false) {
            $response["message"] = "Email already exists.";
        } elseif (strpos($e->getMessage(), 'phone_number') !== false) {
            $response["message"] = "Phone number already exists.";
        } else {
            $response["message"] = "Duplicate entry detected.";
        }
    } else {
        $response["message"] = "Database error: " . $e->getMessage();
    }

    error_log("Signup Error: " . $e->getMessage());

} finally {
    // ==============================================
    // CLEANUP
    // ==============================================
    if (isset($stmt)) {
        $stmt->close();
    }
}

// ==============================================
// FINAL RESPONSE
// ==============================================
echo json_encode($response);
?>