<?php
// Debug login issue
include('./conn/conn.php');

echo "<h2>Login Issue Debug</h2>";

// Check database connection
echo "<h3>1. Database Connection:</h3>";
try {
    $stmt = $conn->query("SELECT 1");
    echo "<p style='color: green;'>✅ Database connection working</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Check if users exist
echo "<h3>2. Users in Database:</h3>";
try {
    $stmt = $conn->query("SELECT COUNT(*) as count FROM `tbl_user`");
    $result = $stmt->fetch();
    $userCount = $result['count'];
    
    if ($userCount > 0) {
        echo "<p style='color: green;'>✅ Found $userCount users in database</p>";
        
        // Show all users
        $stmt = $conn->query("SELECT `username`, `activation_status` FROM `tbl_user`");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Username</th><th>Activation Status</th><th>Can Login?</th></tr>";
        foreach ($users as $user) {
            $status = trim($user['activation_status']);
            $canLogin = ($status === 'activated');
            $canLoginText = $canLogin ? 'Yes ✅' : 'No ❌';
            $canLoginColor = $canLogin ? 'green' : 'red';
            
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['username']) . "</td>";
            echo "<td>'" . htmlspecialchars($status) . "'</td>";
            echo "<td style='color: $canLoginColor;'>$canLoginText</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>❌ No users found in database</p>";
        echo "<p><a href='index.php'>Register a user first</a></p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking users: " . $e->getMessage() . "</p>";
}

// Test login form submission
if (isset($_POST['test_login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    echo "<h3>3. Testing Login for: " . htmlspecialchars($username) . "</h3>";
    
    try {
        $stmt = $conn->prepare("SELECT `tbl_user_id`, `password`, `activation_status`, `username`, `email` FROM `tbl_user` WHERE `username` = :username");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch();
            $stored_password = $row['password'];
            $activation_status = trim($row['activation_status']);
            $isActivated = ($activation_status === 'activated');
            
            echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
            echo "<h4>User Found:</h4>";
            echo "<p><strong>Username:</strong> " . htmlspecialchars($row['username']) . "</p>";
            echo "<p><strong>Activation Status:</strong> '" . htmlspecialchars($activation_status) . "'</p>";
            echo "<p><strong>Is Activated:</strong> " . ($isActivated ? 'YES ✅' : 'NO ❌') . "</p>";
            echo "</div>";
            
            if (!$isActivated) {
                echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                echo "<h4>❌ Login Blocked - Account Not Activated</h4>";
                echo "<p>This is why login is not working. The account status is: '" . htmlspecialchars($activation_status) . "'</p>";
                echo "<p>It needs to be exactly 'activated' to allow login.</p>";
                echo "</div>";
            } else {
                // Test password
                $passwordMatches = password_verify($password, $stored_password);
                
                if ($passwordMatches) {
                    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                    echo "<h4>✅ Login Should Work!</h4>";
                    echo "<p>Account is activated and password is correct.</p>";
                    echo "<p>If login is still not working, there might be a session or redirect issue.</p>";
                    echo "</div>";
                } else {
                    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                    echo "<h4>❌ Login Blocked - Wrong Password</h4>";
                    echo "<p>Account is activated but password is incorrect.</p>";
                    echo "</div>";
                }
            }
        } else {
            echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
            echo "<h4>❌ User Not Found</h4>";
            echo "<p>Username '" . htmlspecialchars($username) . "' does not exist in database.</p>";
            echo "</div>";
        }
    } catch (Exception $e) {
        echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>❌ Database Error</h4>";
        echo "<p>" . $e->getMessage() . "</p>";
        echo "</div>";
    }
}

// Quick fix option
if (isset($_POST['fix_all_users'])) {
    try {
        $stmt = $conn->prepare("UPDATE `tbl_user` SET `activation_status` = 'activated'");
        $stmt->execute();
        $count = $stmt->rowCount();
        
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>✅ Fixed $count Users!</h4>";
        echo "<p>All users have been set to 'activated' status. Try logging in now.</p>";
        echo "</div>";
    } catch (Exception $e) {
        echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>❌ Fix Failed</h4>";
        echo "<p>" . $e->getMessage() . "</p>";
        echo "</div>";
    }
}

echo "<h3>Test Login:</h3>";
echo "<form method='POST' style='background: #f8f9fa; padding: 20px; border-radius: 5px; margin: 20px 0;'>";
echo "<div style='margin: 10px 0;'>";
echo "<label><strong>Username:</strong></label><br>";
echo "<input type='text' name='username' required style='width: 300px; padding: 5px;' placeholder='Enter username'>";
echo "</div>";
echo "<div style='margin: 10px 0;'>";
echo "<label><strong>Password:</strong></label><br>";
echo "<input type='password' name='password' required style='width: 300px; padding: 5px;' placeholder='Enter password'>";
echo "</div>";
echo "<button type='submit' name='test_login' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>Test Login</button>";
echo "</form>";

echo "<h3>Quick Fix:</h3>";
echo "<form method='POST' style='background: #fff3cd; padding: 20px; border-radius: 5px; margin: 20px 0;'>";
echo "<p><strong>If users are not activated, click this to fix all users:</strong></p>";
echo "<button type='submit' name='fix_all_users' style='background: #ffc107; color: black; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>Fix All Users to Activated</button>";
echo "</form>";

echo "<p><a href='index.php'>← Back to Login Page</a></p>";
?>

