<?php
// dashboard.php
require_once 'config.php';

// Auth check
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['user_role'];
$username = $_SESSION['username'];

// Get dashboard stats
// 1. Total Patients
try {
    $stmt = $conn->query("SELECT COUNT(*) FROM patients");
    $total_patients = $stmt->fetchColumn();
} catch(PDOException $e) {
    $total_patients = 0;
}

// 2. Recent Medical Records
$recent_records = [];
if($role == 'doctor' || $role == 'admin') {
    try {
        $stmt = $conn->query("
            SELECT m.diagnosis, m.record_date, p.name as patient_name, u.username as doctor_name 
            FROM medical_records m
            JOIN patients p ON m.patient_id = p.id
            JOIN users u ON m.doctor_id = u.id
            ORDER BY m.record_date DESC LIMIT 5
        ");
        $recent_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $recent_records = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Hospital Record System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .stat-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; padding: 1.5rem; border-radius: 16px; border: 1px solid var(--border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .stat-value { font-size: 2.5rem; font-weight: 700; color: var(--primary); margin-top: 0.5rem; }
        .stat-label { color: var(--text-muted); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; }
    </style>
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">MediCore</div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item active">Dashboard</a>
                
                <?php if($role === 'receptionist' || $role === 'admin'): ?>
                <a href="patient_new.php" class="nav-item">+ New Patient</a>
                <?php endif; ?>
                
                <a href="patients.php" class="nav-item">Patient Records</a>
                
                <?php if($role === 'admin'): ?>
                <a href="admin_users.php" class="nav-item">Manage Staff</a>
                <?php endif; ?>
            </nav>
            <div class="sidebar-footer">
                <div style="margin-bottom: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">Logged in as <b><?= htmlspecialchars(ucfirst($role)) ?></b></div>
                <a href="logout.php" class="btn btn-secondary" style="width: 100%; box-sizing: border-box;">Logout</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="flex-between mb-4">
                <h2>Welcome back, <?= htmlspecialchars(ucfirst($username)) ?>!</h2>
            </div>
            
            <div class="stat-cards">
                <div class="stat-card">
                    <div class="stat-label">Total Patients</div>
                    <div class="stat-value"><?= $total_patients ?></div>
                </div>
            </div>

            <?php if($role == 'doctor' || $role == 'admin'): ?>
            <div class="container" style="margin: 0; padding: 1.5rem;">
                <h3 style="margin-bottom: 1.5rem;">Recent Medical Notes</h3>
                <?php if(count($recent_records) > 0): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Patient</th>
                                    <th>Diagnosis</th>
                                    <th>Doctor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recent_records as $rec): ?>
                                <tr>
                                    <td><?= date('M d, Y', strtotime($rec['record_date'])) ?></td>
                                    <td><strong><?= htmlspecialchars($rec['patient_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($rec['diagnosis']) ?></td>
                                    <td>Dr. <?= htmlspecialchars($rec['doctor_name']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: var(--text-muted); margin-bottom: 0;">No records found yet.</p>
                <?php endif; ?>
            </div>
            <?php else: ?>
                <div class="container" style="margin: 0; padding: 1.5rem;">
                    <h3 style="margin-bottom: 1rem;">Receptionist Duties</h3>
                    <p style="color: var(--text-muted);">Use the sidebar to register new patients or search existing records.</p>
                    <a href="patient_new.php" class="btn btn-primary mt-4">Register New Patient</a>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
