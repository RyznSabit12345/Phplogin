<?php
include('../conn/conn.php');
include('../config/email_config.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$mail = new PHPMailer(true);

if (isset($_POST['register'])) {
    try {
        $firstName = $_POST['first_name'];
        $lastName = $_POST['last_name'];
        $contactNumber = $_POST['contact_number'];
        $email = $_POST['email'];
        $username = $_POST['username'];
        $password = $_POST['password'];

        // HASH THE PASSWORD HERE
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $conn->beginTransaction();

        $stmt = $conn->prepare("SELECT `first_name`, `last_name` FROM `tbl_user` WHERE `first_name` = :first_name AND `last_name` = :last_name");
        $stmt->execute([
            'first_name' => $firstName,
            'last_name' => $lastName
        ]);
        $nameExist = $stmt->fetch(PDO::FETCH_ASSOC);

        if (empty($nameExist)) {
            // Generate activation token and store its hash
            $activationToken = bin2hex(random_bytes(16));
            $activationTokenHash = hash('sha256', $activationToken);

            $insertStmt = $conn->prepare("INSERT INTO `tbl_user` (`tbl_user_id`, `first_name`, `last_name`, `contact_number`, `email`, `username`, `password`, `activation_token_hash`, `activation_status`) VALUES (NULL, :first_name, :last_name, :contact_number, :email, :username, :password, :activation_token_hash, 'pending')");
            $insertStmt->bindParam(':first_name', $firstName, PDO::PARAM_STR);
            $insertStmt->bindParam(':last_name', $lastName, PDO::PARAM_STR);
            $insertStmt->bindParam(':contact_number', $contactNumber, PDO::PARAM_STR); // changed to STR in case of leading zeros
            $insertStmt->bindParam(':email', $email, PDO::PARAM_STR);
            $insertStmt->bindParam(':username', $username, PDO::PARAM_STR);
            $insertStmt->bindParam(':password', $hashedPassword, PDO::PARAM_STR); // use hashed password here
            $insertStmt->bindParam(':activation_token_hash', $activationTokenHash, PDO::PARAM_STR);
            $insertStmt->execute();
    
            //Server settings
            $mail->isSMTP(); 
            $mail->Host       = SMTP_HOST; 
            $mail->SMTPAuth   = true; 
            $mail->Username   = SMTP_USERNAME;
            $mail->Password   = SMTP_PASSWORD;
            $mail->SMTPSecure = SMTP_SECURE;
            $mail->Port       = SMTP_PORT;                                    
        
            //Recipients
            $mail->setFrom(FROM_EMAIL, FROM_NAME);
            $mail->addAddress($email);   
            $mail->addReplyTo(REPLY_TO_EMAIL, REPLY_TO_NAME); 
        
            // Build activation link - more robust method
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            
            // Get the current script directory and go up one level to reach the main directory
            $currentDir = dirname($_SERVER['PHP_SELF']); // /path/to/endpoint
            $parentDir = dirname($currentDir); // /path/to/Dumz
            $activateUrl = sprintf('%s://%s%s/activate.php?token=%s', $scheme, $host, $parentDir, $activationToken);

            //Content
            $mail->isHTML(true);  
            $mail->Subject = 'Activate your account - Email Verification';
            $mail->Body    = '
            <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
                <h2 style="color: #333;">Welcome to our platform!</h2>
                <p>Hello ' . htmlspecialchars($firstName . ' ' . $lastName) . ',</p>
                <p>Thank you for registering with us. To complete your registration and activate your account, please click the button below:</p>
                <div style="text-align: center; margin: 30px 0;">
                    <a href="' . $activateUrl . '" style="background-color: #007bff; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">Activate Account</a>
                </div>
                <p>If the button doesn\'t work, you can also copy and paste this link into your browser:</p>
                <p style="word-break: break-all; color: #666;">' . $activateUrl . '</p>
                <p>This activation link will expire in 24 hours for security reasons.</p>
                <p>If you didn\'t create an account with us, please ignore this email.</p>
                <hr style="margin: 30px 0; border: none; border-top: 1px solid #eee;">
                <p style="color: #666; font-size: 12px;">This is an automated message, please do not reply to this email.</p>
            </div>'; 
            
            // Send email and handle errors
            try {
                $mail->send();
                
                session_start();
        
                echo "
                <script>
                    alert('Registration successful! Please check your email for the activation link.');
                    window.location.href = '/orale/emailverify-main/Dumz/index.php';
                </script>
                ";

                $conn->commit();
            } catch (Exception $e) {
                $conn->rollBack();
                echo "
                <script>
                    alert('Registration failed: Could not send activation email. Please try again.');
                    window.location.href = '/orale/emailverify-main/Dumz/index.php';
                </script>
                ";
            }
        } else {
            echo "
            <script>
                alert('User Already Exists');
                window.location.href = '/orale/emailverify-main/Dumz/index.php';
            </script>
            ";
        }
    } catch (PDOException $e) {
        $conn->rollBack();
        echo "Error: " . $e->getMessage();
    }
}

// Pin-code verification flow removed in favor of email activation link
?>
