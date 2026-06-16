<?php
session_start();
require 'db_config.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: signIn_page.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch admin data
$admin = [];
$stmt = $connection->prepare("SELECT * FROM admins WHERE admin_id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate input
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $phone_number = trim($_POST['phone_number'] ?? '');
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($username) || empty($email)) {
            throw new Exception("Username and email are required");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }

        // Check if email already exists for another admin
        $stmt = $connection->prepare("SELECT admin_id FROM admins WHERE email = ? AND admin_id != ?");
        $stmt->bind_param("si", $email, $admin_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception("Email already in use by another admin");
        }
        $stmt->close();

        // Handle password change if requested
        if (!empty($current_password)) {
            if (empty($new_password) || empty($confirm_password)) {
                throw new Exception("New password fields are required");
            }

            if ($new_password !== $confirm_password) {
                throw new Exception("New passwords don't match");
            }

            if (strlen($new_password) < 8) {
                throw new Exception("Password must be at least 8 characters");
            }

            // Verify current password
            $stmt = $connection->prepare("SELECT password_hash FROM admins WHERE admin_id = ?");
            $stmt->bind_param("i", $admin_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $db_password = $result->fetch_assoc()['password_hash'];
            $stmt->close();

            if (!password_verify($current_password, $db_password)) {
                throw new Exception("Current password is incorrect");
            }

            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        }

        // Update admin data
        $update_sql = "UPDATE admins SET 
                      username = ?, 
                      email = ?, 
                      phone_number = ?";

        $params = [$username, $email, $phone_number];
        $types = "sss";

        if (!empty($current_password)) {
            $update_sql .= ", password_hash = ?";
            $params[] = $password_hash;
            $types .= "s";
        }

        $update_sql .= " WHERE admin_id = ?";
        $params[] = $admin_id;
        $types .= "i";

        $stmt = $connection->prepare($update_sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            $success = "Profile updated successfully!";
            // Refresh admin data
            $stmt = $connection->prepare("SELECT * FROM admins WHERE admin_id = ?");
            $stmt->bind_param("i", $admin_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $admin = $result->fetch_assoc();
            $stmt->close();
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile | TicXpress</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome@6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .profile-card {
            max-width: 800px;
            margin: 30px auto;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            background-color: white;
        }

        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .profile-pic {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 20px;
            border: 5px solid #f1f1f1;
        }

        .form-label {
            font-weight: 500;
        }

        .btn-save {
            background: linear-gradient(45deg, #6c757d, #495057);
            border: none;
            padding: 10px 25px;
            font-weight: 500;
        }

        .admin-actions {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="profile-card">
            <div class="profile-header">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($admin['username']) ?>&size=150&background=6c757d&color=fff"
                    alt="Profile Picture" class="profile-pic">
                <h2>Admin Profile</h2>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>
            </div>

            <form method="POST">
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username"
                            value="<?= htmlspecialchars($admin['username'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email"
                            value="<?= htmlspecialchars($admin['email'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" name="phone_number"
                            value="<?= htmlspecialchars($admin['phone_number'] ?? '') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Account Created</label>
                        <input type="text" class="form-control"
                            value="<?= date('F j, Y', strtotime($admin['created_at'])) ?>" disabled>
                    </div>
                </div>

                <h5 class="mb-3">Change Password</h5>
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" class="form-control" name="current_password">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" class="form-control" name="new_password">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" name="confirm_password">
                    </div>
                    <small class="text-muted">Leave blank to keep current password</small>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <div class="admin-actions">
                        <a href="admin_dashboard.php" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
              
                    </div>
                    <button type="submit" class="btn btn-save text-white">
                        <i class="fas fa-save me-2"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Simple client-side validation
        document.querySelector('form').addEventListener('submit', function (e) {
            const currentPass = document.querySelector('[name="current_password"]').value;
            const newPass = document.querySelector('[name="new_password"]').value;
            const confirmPass = document.querySelector('[name="confirm_password"]').value;

            if (currentPass || newPass || confirmPass) {
                if (!currentPass || !newPass || !confirmPass) {
                    alert('Please fill all password fields to change your password');
                    e.preventDefault();
                } else if (newPass !== confirmPass) {
                    alert('New passwords do not match');
                    e.preventDefault();
                } else if (newPass.length < 8) {
                    alert('Password must be at least 8 characters');
                    e.preventDefault();
                }
            }
        });
    </script>
</body>

</html>