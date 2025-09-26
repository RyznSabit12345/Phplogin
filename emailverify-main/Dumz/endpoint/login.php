<?php
include ('../conn/conn.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT `tbl_user_id`, `password`, `activation_status`, `activation_token_hash`, `username`, `email` FROM `tbl_user` WHERE `username` = :username");
    $stmt->bindParam(':username', $username);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch();
        $stored_password = $row['password'];
        // Safely read activation fields
        $activation_status_raw = isset($row['activation_status']) ? (string)$row['activation_status'] : '';
        $activation_token_hash = isset($row['activation_token_hash']) ? (string)$row['activation_token_hash'] : '';
        
        // Clean and normalize activation status (handles NULL/empty gracefully)
        $activation_status = strtolower(trim($activation_status_raw));
        
        // Check if account is activated - either status is 'activated' or token has been cleared
        $isActivated = ($activation_status === 'activated') || ($activation_token_hash === '');
        
        // Debug logging
        error_log("Login attempt - User: $username, Status: '$activation_status', TokenEmpty: " . ($activation_token_hash === '' ? 'YES' : 'NO') . ", IsActivated: " . ($isActivated ? 'YES' : 'NO'));

        // CRITICAL: Check if account is activated FIRST
        if (!$isActivated) {
            // Log the blocked attempt with detailed info
            error_log("Login blocked - Account not activated for user: $username (Status: '$activation_status', Length: " . strlen($activation_status) . ")");
            
            echo "
            <script>
                alert('Account not activated! Please check your email and click the activation link before logging in.');
                window.location.href = '/orale/emailverify-main/Dumz/index.php';
            </script>
            ";
        } else if (password_verify($password, $stored_password)) {
            // Log successful login
            error_log("Login successful - Activated account for user: $username (User ID: " . $row['tbl_user_id'] . ", Status: '$activation_status')");
            
            // Start session for the user
            session_start();
            $_SESSION['user_id'] = $row['tbl_user_id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['email'] = $row['email'];
            $_SESSION['logged_in'] = true;
            
            // Account is activated and password is correct - SUCCESS
            echo "
            <script>
                alert('Login Successfully!');
                window.location.href = '/orale/emailverify-main/Dumz/home.php';
            </script>
            "; 
        } else {
            // Account is activated but password is wrong
            error_log("Login failed - Incorrect password for activated user: $username (Status: '$activation_status')");
            echo "
            <script>
                alert('Login Failed, Incorrect Password!');
                window.location.href = '/orale/emailverify-main/Dumz/index.php';
            </script>
            ";
        }
    } else {
        echo "
        <script>
            alert('Login Failed, User Not Found!');
            window.location.href = '/orale/emailverify-main/Dumz/index.php';
        </script>
        ";
    }
}
?>