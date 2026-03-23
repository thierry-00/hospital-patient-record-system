<?php
// config.php
session_start();

$db_host = 'localhost';
$db_user = 'root'; // default XAMPP user
$db_pass = '';     // default XAMPP password
$db_name = 'hospital_db';

try {
    $conn = new PDO("mysql:host=$db_host", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Select DB if it exists (for regular pages)
    $stmt = $conn->query("SHOW DATABASES LIKE '$db_name'");
    if($stmt->rowCount() > 0) {
        $conn->query("USE $db_name");
    }
} catch(PDOException $e) {
    die("Database Connection failed: " . $e->getMessage());
}
?>
