<?php
require_once 'connection.php';

$error = '';
$step = 1; // 1: credentials, 2: OTP

// Check if user is in OTP verification step
if (isset($_SESSION['temp_auth'])) {
    $step = 2;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($step == 1) {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_verified = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Generate OTP for 2nd step
                $otp = rand(100000, 999999);
                $otp_expiry = date('Y-m-d H:i:s', strtotime('+5 minutes'));
                
                $stmt = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expiry = ? WHERE id = ?");
                $stmt->execute([$otp, $otp_expiry, $user['id']]);
                
                // Store in session
                $_SESSION['temp_auth'] = $user['id'];
                $_SESSION['temp_email'] = $email;
                $_SESSION['temp_username'] = $user['username'];
                $_SESSION['debug_otp'] = $otp; // For testing
                
                $step = 2;
                $error = "OTP sent to your email!";
            } else {
                $error = "Invalid email or password!";
            }
        } catch(PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } elseif ($step == 2) {
        $otp = trim($_POST['otp']);
        $user_id = $_SESSION['temp_auth'];
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND otp_code = ? AND otp_expiry > NOW()");
            $stmt->execute([$user_id, $otp]);
            
            if ($stmt->rowCount() > 0) {
                // Clear OTP
                $stmt = $pdo->prepare("UPDATE users SET otp_code = NULL, otp_expiry = NULL WHERE id = ?");
                $stmt->execute([$user_id]);
                
                // Set session
                $_SESSION['user_id'] = $user_id;
                $_SESSION['username'] = $_SESSION['temp_username'];
                
                unset($_SESSION['temp_auth']);
                unset($_SESSION['temp_email']);
                unset($_SESSION['temp_username']);
                unset($_SESSION['debug_otp']);
                
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid or expired OTP!";
            }
        } catch(PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            width: 400px;
            padding: 40px;
        }
        
        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        
        input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .debug-otp {
            background: #fff3cd;
            color: #856404;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .signup-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .signup-link a {
            color: #667eea;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if($step == 1): ?>
            <h2>Login</h2>
            <?php if($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                
                <button type="submit">Login</button>
            </form>
            
            <div class="signup-link">
                Don't have an account? <a href="signin.php">Sign Up</a>
            </div>
            
        <?php else: ?>
            <h2>Two-Step Verification</h2>
            <div class="info">
                Please enter the 6-digit code sent to <?php echo htmlspecialchars($_SESSION['temp_email']); ?>
            </div>
            
            <?php if(isset($_SESSION['debug_otp'])): ?>
                <div class="debug-otp">
                    <strong>⚠️ Development Mode:</strong> Your OTP is: <strong><?php echo $_SESSION['debug_otp']; ?></strong>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <input type="text" name="otp" maxlength="6" placeholder="000000" required>
                </div>
                <button type="submit">Verify & Login</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>