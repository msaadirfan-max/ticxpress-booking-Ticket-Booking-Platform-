<?php
header("Content-Type: application/json");
require_once "db_config.php";

$response = ["success" => false, "message" => "Admin signup failed."];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username = trim($_POST["username"] ?? '');
  $email = trim($_POST["email"] ?? '');
  $phone = trim($_POST["phone_number"] ?? ''); // No validation
  $password = $_POST["password"] ?? '';

  // Validate only required fields (not phone)
  if (empty($username) || empty($email) || empty($password)) {
    $response["message"] = "Please fill all required fields.";
    echo json_encode($response);
    exit;
  }

  // Validate email format
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $response["message"] = "Invalid email format.";
    echo json_encode($response);
    exit;
  }

  // Hash password
  $hash = password_hash($password, PASSWORD_BCRYPT);
  if ($hash === false) {
    $response["message"] = "Password hashing failed.";
    echo json_encode($response);
    exit;
  }

  try {
    // Insert into database
    $stmt = $connection->prepare("INSERT INTO admins (username, email, phone_number, password_hash) VALUES (?, ?, ?, ?)");

    if ($stmt === false) {
      throw new Exception("Prepare failed: " . $connection->error);
    }

    // Convert empty phone to NULL
    $phone = empty($phone) ? null : $phone;
    $stmt->bind_param("ssss", $username, $email, $phone, $hash);

    if ($stmt->execute()) {
      $response["success"] = true;
      $response["message"] = "Admin registered successfully!";
    } else {
      if ($connection->errno === 1062) {
        $errorMsg = strtolower($connection->error);
        if (strpos($errorMsg, 'email') !== false) {
          $response["message"] = "Email already exists.";
        } elseif (strpos($errorMsg, 'username') !== false) {
          $response["message"] = "Username already exists.";
        } else {
          $response["message"] = "Duplicate entry detected.";
        }
      } else {
        throw new Exception("Execute failed: " . $stmt->error);
      }
    }
  } catch (Exception $e) {
    $response["message"] = "Error: " . $e->getMessage();
    error_log("Admin Signup Error: " . $e->getMessage());
  } finally {
    if (isset($stmt)) {
      $stmt->close();
    }
  }
}

echo json_encode($response);
?>