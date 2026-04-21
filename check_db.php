<?php
$host = 'localhost';
$dbname = 'authentication';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "Table 'users' exists<br>";
        
        // Show columns
        $columns = $pdo->query("DESCRIBE users");
        echo "Columns in users table:<br>";
        foreach($columns as $column) {
            echo "- " . $column['Field'] . "<br>";
        }
    } else {
        echo "Table 'users' does NOT exist! Please create it.<br>";
    }
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>