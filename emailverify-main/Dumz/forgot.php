<?php 
include ('./conn/conn.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require './endpoint/PHPMailer/src/Exception.php';
require './endpoint/PHPMailer/src/PHPMailer.php';
require './endpoint/PHPMailer/src/SMTP.php';

$message = '';

if ($_SERVER["REQUEST_METHOD"] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($username === '' || $email === '') {
        $message = 'Please enter your username and registered email.';
    } else {
        try {
            // find user
            $stmt = $conn->prepare("SELECT tbl_user_id, username, email FROM tbl_user WHERE username = :username AND email = :email");
            $stmt->execute(['username' => $username, 'email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $message = 'Account not found for the provided username and email.';
            } else {
                // generate reset token
                $token = bin2hex(random_bytes(20));
                $tokenHash = hash('sha256', $token);
                $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hour

                // store token
                $conn->prepare("CREATE TABLE IF NOT EXISTS password_resets (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    tbl_user_id INT NOT NULL,
                    token_hash VARCHAR(64) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    INDEX (tbl_user_id), INDEX (token_hash)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")->execute();

                $conn->prepare("DELETE FROM password_resets WHERE tbl_user_id = :uid")->execute(['uid' => $user['tbl_user_id']]);
                $ins = $conn->prepare("INSERT INTO password_resets (tbl_user_id, token_hash, expires_at) VALUES (:uid, :th, :exp)");
                $ins->execute(['uid' => $user['tbl_user_id'], 'th' => $tokenHash, 'exp' => $expiresAt]);

                // build reset link
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $base = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
                $resetUrl = sprintf('%s://%s%s/reset.php?token=%s', $scheme, $host, $base, $token);

                // send mail
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'jteneorale@gmail.com';
                $mail->Password = 'huon ujmo expo wwjv';
                $mail->SMTPSecure = 'ssl';
                $mail->Port = 465;
                $mail->setFrom('jteneorale@gmail.com', 'Password Reset');
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = 'Reset your password';
                $mail->Body = 'Click <a href="' . $resetUrl . '">this link</a> to reset your password. This link expires in 1 hour.';
                $mail->send();

                $message = 'A reset link has been sent to your email.';
            }
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
</head>
<body class="p-4">
    <div class="container" style="max-width: 480px;">
        <h3 class="mb-3">Forgot Password</h3>
        <?php if (!empty($message)): ?>
            <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control">
            </div>
            <div class="form-group">
                <label>Registered Email</label>
                <input type="email" name="email" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary">Send Reset Link</button>
            <a href="index.php" class="btn btn-link">Back to login</a>
        </form>
    </div>
</body>
</html>

