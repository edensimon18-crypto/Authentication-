<?php
session_start();

if(!isset($_SESSION['loggedin'])){
    header("Location: login.php");
    exit();
}

// Set a default username if not set
if(!isset($_SESSION['username'])) {
    $_SESSION['username'] = "User";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Home</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .welcome-container {
            text-align: center;
        }
        .logout-btn {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #ff4757;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .logout-btn:hover {
            background-color: #ff6b81;
        }
    </style>
</head>
<body>

<div class="container welcome-container">
    <h2>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>! 🎉</h2>
    <p>Email: <?php echo htmlspecialchars($_SESSION['email']); ?></p>
    <p>You have successfully logged in.</p>
    <a href="logout.php" class="logout-btn">Logout</a>
</div>

</body>
</html>