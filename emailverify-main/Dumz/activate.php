<?php 
    include ('./conn/conn.php');

    $token = $_GET['token'] ?? '';

    // Debug information
    error_log("Activation attempt - Token: " . ($token ? 'Present' : 'Missing'));
    error_log("Activation attempt - Full URL: " . $_SERVER['REQUEST_URI']);

    if (!$token) {
        echo "
        <script>
            alert('Activation token missing. Please check your email for the correct activation link.');
            window.location.href = '/orale/emailverify-main/Dumz/index.php';
        </script>
        ";
        exit;
    }

    $tokenHash = hash('sha256', $token);
    
    // Debug: Log the activation attempt
    error_log("Activation attempt - Original token: " . $token);
    error_log("Activation attempt - Token hash: " . $tokenHash);

    try {
        // Find user by token and get more information
        $stmt = $conn->prepare("SELECT `tbl_user_id`, `username`, `email`, `first_name`, `last_name`, `activation_token_hash`, `activation_status` FROM `tbl_user` WHERE `activation_token_hash` = :token_hash");
        $stmt->execute([
            'token_hash' => $tokenHash,
        ]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            error_log("Activation failed - Token not found in database: " . $tokenHash);
            echo "
            <script>
                alert('Invalid or expired activation link. Please request a new activation email.');
                window.location.href = '/orale/emailverify-main/Dumz/index.php';
            </script>
            ";
            exit;
        }

        // Check if account is already activated
        if ($user['activation_status'] === 'activated') {
            echo "
            <script>
                alert('This account is already activated. You can log in now.');
                window.location.href = '/orale/emailverify-main/Dumz/index.php';
            </script>
            ";
            exit;
        }

        // Mark account as activated
        $update = $conn->prepare("UPDATE `tbl_user` SET `activation_token_hash` = NULL, `activation_status` = 'activated' WHERE `tbl_user_id` = :user_id");
        $updateResult = $update->execute([
            'user_id' => $user['tbl_user_id'],
        ]);

        if (!$updateResult) {
            throw new Exception("Failed to activate account in database");
        }

        // Verify the activation was successful
        $verifyStmt = $conn->prepare("SELECT `activation_status` FROM `tbl_user` WHERE `tbl_user_id` = :user_id");
        $verifyStmt->execute(['user_id' => $user['tbl_user_id']]);
        $verifyResult = $verifyStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($verifyResult['activation_status'] !== 'activated') {
            throw new Exception("Activation verification failed - status not set to activated");
        }

        // Store user info for display
        $activatedUser = $user;
        
        // Log activation for debugging (optional)
        error_log("Account activated successfully: User ID " . $user['tbl_user_id'] . " (" . $user['username'] . ")");
        error_log("Activation token cleared for user: " . $user['username']);
    } catch (PDOException $e) {
        echo "
        <script>
            alert('Database error occurred. Please try again later.');
            window.location.href = '/orale/emailverify-main/Dumz/index.php';
        </script>
        ";
        exit;
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Activated</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        body { display: flex; justify-content: center; align-items: center; height: 100vh; }
    </style>
    </head>
<body>
    <div class="text-center">
        <div class="alert alert-success" role="alert">
            <h1 class="alert-heading">✅ Account Activated Successfully!</h1>
            <p>Welcome <strong><?php echo htmlspecialchars($activatedUser['first_name'] . ' ' . $activatedUser['last_name']); ?></strong>!</p>
            <p>Your account has been successfully activated in the database.</p>
            <p><strong>Username:</strong> <?php echo htmlspecialchars($activatedUser['username']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($activatedUser['email']); ?></p>
            <hr>
            <p class="mb-0">
                <a href="index.php" class="btn btn-primary btn-lg">Go to Login Page</a>
            </p>
            <p class="mt-2">
                <small>You can now log in with your username and password.</small>
            </p>
        </div>
    </div>
</body>
</html>


