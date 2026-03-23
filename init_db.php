<?php
// init_db.php
require_once 'config.php';

try {
    // 1. Create Database
    $conn->exec("CREATE DATABASE IF NOT EXISTS hospital_db");
    $conn->exec("USE hospital_db");

    // 2. Create Users Table
    $conn->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('admin', 'doctor', 'receptionist') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 3. Create Patients Table
    $conn->exec("CREATE TABLE IF NOT EXISTS patients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        age INT NOT NULL,
        address TEXT NOT NULL,
        phone VARCHAR(20) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 4. Create Medical Records Table
    $conn->exec("CREATE TABLE IF NOT EXISTS medical_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id INT NOT NULL,
        doctor_id INT NOT NULL,
        diagnosis TEXT NOT NULL,
        treatment TEXT NOT NULL,
        record_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
        FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // 5. Seed Users (Admin, Doctor, Receptionist)
    $users = [
        ['admin', 'admin123', 'admin'],
        ['doctor', 'doctor123', 'doctor'],
        ['receptionist', 'receptionist123', 'receptionist']
    ];
    
    foreach($users as $u) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$u[0]]);
        if($stmt->fetchColumn() == 0) {
            $hash = password_hash($u[1], PASSWORD_DEFAULT);
            $insert = $conn->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
            $insert->execute([$u[0], $hash, $u[2]]);
            echo ucfirst($u[2]) . " user created successfully (username: {$u[0]}).<br>";
        }
    }

    echo "Database and tables initialized successfully! <br><br>";
    echo "<a href='index.php'>Go to Login</a>";

} catch(PDOException $e) {
    echo "Error creating database/tables: " . $e->getMessage();
}
?>
