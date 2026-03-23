<?php
// patient_view.php
require_once 'config.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['user_role'];
$doctor_id = $_SESSION['user_id'];
$patient_id = $_GET['id'] ?? 0;

if(!$patient_id) {
    header("Location: patients.php");
    exit();
}

// Fetch Patient Info
$stmt = $conn->prepare("SELECT * FROM patients WHERE id = ?");
$stmt->execute([$patient_id]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$patient) {
    die("Patient not found.");
}

$msg = '';

// Handle Add Medical Record (Doctor & Admin only)
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_record') {
    if($role === 'doctor' || $role === 'admin') {
        $diagnosis = trim($_POST['diagnosis']);
        $treatment = trim($_POST['treatment']);

        if($diagnosis && $treatment) {
            $insert = $conn->prepare("INSERT INTO medical_records (patient_id, doctor_id, diagnosis, treatment) VALUES (?, ?, ?, ?)");
            $insert->execute([$patient_id, $doctor_id, $diagnosis, $treatment]);
            $msg = "<div class='alert alert-success'>Medical record added successfully!</div>";
        }
    }
}

// Fetch Medical History
$stmt = $conn->prepare("
    SELECT m.*, u.username as doctor_name 
    FROM medical_records m
    JOIN users u ON m.doctor_id = u.id
    WHERE m.patient_id = ?
    ORDER BY m.record_date DESC
");
$stmt->execute([$patient_id]);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($patient['name']) ?> - Record Details</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">MediCore</div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">Dashboard</a>
                <?php if($role === 'admin' || $role === 'receptionist'): ?>
                <a href="patient_new.php" class="nav-item">+ New Patient</a>
                <?php endif; ?>
                <a href="patients.php" class="nav-item active">Patient Records</a>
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
                <h2>Patient File: <?= htmlspecialchars($patient['name']) ?></h2>
                <a href="patients.php" class="btn btn-secondary">&larr; Back to List</a>
            </div>
            
            <?= $msg ?>

            <div style="display: flex; gap: 2rem; align-items: flex-start; flex-wrap: wrap;">
                <!-- Patient Profile -->
                <div class="container" style="margin: 0; flex: 1; min-width: 300px; padding: 1.5rem;">
                    <h3 style="margin-bottom: 1rem; border-bottom: 1px solid var(--border); padding-bottom: 0.5rem;">Profile Overview</h3>
                    <p style="margin-bottom: 0.75rem;"><strong>Patient ID:</strong> #<?= str_pad($patient['id'], 4, '0', STR_PAD_LEFT) ?></p>
                    <p style="margin-bottom: 0.75rem;"><strong>Age:</strong> <?= htmlspecialchars($patient['age']) ?> years</p>
                    <p style="margin-bottom: 0.75rem;"><strong>Phone:</strong> <?= htmlspecialchars($patient['phone']) ?></p>
                    <p style="margin-bottom: 0.75rem;"><strong>Address:</strong> <?= nl2br(htmlspecialchars($patient['address'])) ?></p>
                    <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 2rem;">Registered: <?= date('M d, Y', strtotime($patient['created_at'])) ?></p>
                </div>

                <!-- Medical History -->
                <div style="flex: 2; min-width: 400px; display: flex; flex-direction: column; gap: 2rem;">
                    
                    <?php if($role === 'doctor' || $role === 'admin'): ?>
                    <!-- Add Medical Note (Doctor only) -->
                    <div class="container" style="margin: 0; padding: 1.5rem; background-color: rgba(255,255,255,0.95); border-left: 4px solid var(--primary);">
                        <h3 style="margin-bottom: 1rem;">Add Medical Note</h3>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="add_record">
                            <div class="form-group">
                                <label>Diagnosis</label>
                                <input type="text" name="diagnosis" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Treatment Plan</label>
                                <textarea name="treatment" class="form-control" rows="3" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Save Note</button>
                        </form>
                    </div>
                    <?php endif; ?>

                    <!-- History Timeline -->
                    <div class="container" style="margin: 0; padding: 1.5rem;">
                        <h3 style="margin-bottom: 1.5rem;">Medical History</h3>
                        
                        <?php if(count($records) > 0): ?>
                            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                                <?php foreach($records as $rec): ?>
                                    <div style="padding: 1.5rem; border: 1px solid var(--border); border-radius: 8px; background: white; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                                        <div class="flex-between" style="border-bottom: 1px solid var(--border); padding-bottom: 0.6rem; margin-bottom: 1rem;">
                                            <div style="font-weight: 600; color: var(--primary);">Dr. <?= htmlspecialchars($rec['doctor_name']) ?></div>
                                            <div style="font-size: 0.85rem; color: var(--text-muted); padding: 0.2rem 0.5rem; background: var(--background); border-radius: 4px;"><?= date('M d, Y \a\t h:i A', strtotime($rec['record_date'])) ?></div>
                                        </div>
                                        <div style="margin-bottom: 1.25rem;">
                                            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 0.3rem;">Diagnosis</div>
                                            <div style="font-size: 1.1rem; font-weight: 500;"><?= htmlspecialchars($rec['diagnosis']) ?></div>
                                        </div>
                                        <div>
                                            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 0.3rem;">Treatment</div>
                                            <div style="line-height: 1.5;"><?= nl2br(htmlspecialchars($rec['treatment'])) ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div style="text-align: center; padding: 2rem 0; background: #f8fafc; border-radius: 8px; border: 1px dashed var(--border);">
                                <p style="color: var(--text-muted); margin: 0;">No medical records found for this patient.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
