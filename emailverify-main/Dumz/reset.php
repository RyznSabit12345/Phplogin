<?php 
include ('./conn/conn.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require './endpoint/PHPMailer/src/Exception.php';
require './endpoint/PHPMailer/src/PHPMailer.php';
require './endpoint/PHPMailer/src/SMTP.php';

$token = $_GET['token'] ?? '';
$error = '';
$info = '';
$canReset = false;
$userId = null;

if ($token === '') {
    $error = 'Missing reset token.';
} else {
    // Locate token
    $tokenHash = hash('sha256', $token);
    try {
        // Ensure table exists (in case)
        $conn->prepare("CREATE TABLE IF NOT EXISTS password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tbl_user_id INT NOT NULL,
            token_hash VARCHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            INDEX (tbl_user_id), INDEX (token_hash)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")->execute();

        $stmt = $conn->prepare("SELECT tbl_user_id, expires_at FROM password_resets WHERE token_hash = :th");
        $stmt->execute(['th' => $tokenHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $error = 'Invalid or expired reset link.';
        } else {
            if (strtotime($row['expires_at']) < time()) {
                $error = 'This reset link has expired.';
                // Clean expired token
                $conn->prepare("DELETE FROM password_resets WHERE token_hash = :th")->execute(['th' => $tokenHash]);
            } else {
                $canReset = true;
                $userId = (int)$row['tbl_user_id'];
            }
        }
    } catch (PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
}

// Handle password submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password']) && isset($_POST['confirm_password'])) {
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    $token = $_POST['token'] ?? '';
    $tokenHash = hash('sha256', $token);

    if ($new === '' || $confirm === '') {
        $error = 'Please enter and confirm your new password.';
        $canReset = true;
    } elseif ($new !== $confirm) {
        $error = 'Passwords do not match.';
        $canReset = true;
    } elseif (strlen($new) < 6) {
        $error = 'Password must be at least 6 characters.';
        $canReset = true;
    } else {
        try {
            // Re-fetch token to get user id and validate expiry
            $stmt = $conn->prepare("SELECT tbl_user_id, expires_at FROM password_resets WHERE token_hash = :th");
            $stmt->execute(['th' => $tokenHash]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $error = 'Invalid or expired reset link.';
            } elseif (strtotime($row['expires_at']) < time()) {
                $error = 'This reset link has expired.';
                $conn->prepare("DELETE FROM password_resets WHERE token_hash = :th")->execute(['th' => $tokenHash]);
            } else {
                $userId = (int)$row['tbl_user_id'];
                // Update password
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $up = $conn->prepare("UPDATE tbl_user SET password = :p WHERE tbl_user_id = :id");
                $up->execute(['p' => $hash, 'id' => $userId]);
                // Remove token
                $conn->prepare("DELETE FROM password_resets WHERE token_hash = :th")->execute(['th' => $tokenHash]);
                
                // Fetch user email for notification
                $usr = $conn->prepare("SELECT username, email FROM tbl_user WHERE tbl_user_id = :id");
                $usr->execute(['id' => $userId]);
                $userRow = $usr->fetch(PDO::FETCH_ASSOC);

                // Build login URL
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $base = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
                $loginUrl = sprintf('%s://%s%s/index.php', $scheme, $host, $base);

                // Send confirmation email with login link (best-effort)
                try {
                    if (!empty($userRow['email'])) {
                        $mail = new PHPMailer(true);
                        $mail->isSMTP();
                        $mail->Host = 'smtp.gmail.com';
                        $mail->SMTPAuth = true;
                        $mail->Username = 'jteneorale@gmail.com';
                        $mail->Password = 'huon ujmo expo wwjv';
                        $mail->SMTPSecure = 'ssl';
                        $mail->Port = 465;
                        $mail->setFrom('jteneorale@gmail.com', 'Password Reset Confirmation');
                        $mail->addAddress($userRow['email']);
                        $mail->isHTML(true);
                        $mail->Subject = 'Your password has been reset';
                        $mail->Body = 'Hello ' . htmlspecialchars($userRow['username']) . ',<br><br>Your password has been reset successfully. You can now <a href="' . $loginUrl . '">log in here</a> using your new password.';
                        $mail->send();
                    }
                } catch (Exception $e) {
                    // swallow email errors to not block the flow
                }

                $info = 'Password reset successful. A confirmation was sent to your email. You can now log in.';
                $canReset = false;
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
</head>
<body class="p-4">
    <div class="container" style="max-width: 480px;">
        <h3 class="mb-3">Reset Password</h3>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($info): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($info); ?></div>
        <?php endif; ?>
        <?php if ($canReset): ?>
            <form method="POST">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" class="form-control">
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary">Reset Password</button>
                <a href="index.php" class="btn btn-link">Back to login</a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>

