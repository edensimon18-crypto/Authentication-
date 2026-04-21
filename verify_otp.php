<?php
require_once 'connection.php';

if (!isset($_SESSION['temp_user_id']) || !isset($_SESSION['temp_email'])) {
    header("Location: signin.php");
    exit();
}

$error = '';

// Show debug OTP for testing
if (isset($_SESSION['debug_otp'])) {
    $debug_otp = $_SESSION['debug_otp'];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $otp = trim($_POST['otp']);
    $user_id = $_SESSION['temp_user_id'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND otp_code = ? AND otp_expiry > NOW()");
        $stmt->execute([$user_id, $otp]);
        
        if ($stmt->rowCount() > 0) {
            // Verify user
            $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, otp_code = NULL, otp_expiry = NULL WHERE id = ?");
            $stmt->execute([$user_id]);
            
            // Set session
            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $_SESSION['temp_username'];
            
            // Clear temp session
            unset($_SESSION['temp_user_id']);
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP</title>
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
            margin-bottom: 20px;
            color: #333;
        }
        
        .info {
            text-align: center;
            color: #666;
            margin-bottom: 20px;
        }
        
        .debug-otp {
            background: #fff3cd;
            color: #856404;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #ffeeba;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 18px;
            text-align: center;
            letter-spacing: 5px;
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
        
        .resend {
            text-align: center;
            margin-top: 20px;
        }
        
        .resend a {
            color: #667eea;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Verify Your Email</h2>
        <div class="info">
            Please enter the 6-digit code sent to <?php echo htmlspecialchars($_SESSION['temp_email']); ?>
        </div>
        
        <?php if(isset($debug_otp)): ?>
            <div class="debug-otp">
                <strong>⚠️ Development Mode:</strong> Your OTP is: <strong><?php echo $debug_otp; ?></strong>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <input type="text" name="otp" maxlength="6" placeholder="000000" required>
            </div>
            <button type="submit">Verify</button>
        </form>
        
        <div class="resend">
            <a href="resend_otp.php">Resend OTP</a>
        </div>
    </div>
</body>
</html>