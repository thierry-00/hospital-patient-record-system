<?php
// patient_new.php
require_once 'config.php';

// Auth & Role check (Admin & Receptionist only)
if(!isset($_SESSION['user_id']) || ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'receptionist')) {
    header("Location: dashboard.php");
    exit();
}

$role = $_SESSION['user_role'];
$msg = '';

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'register') {
    $name = trim($_POST['name']);
    $age = (int)$_POST['age'];
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);

    if($name && $age && $address && $phone) {
        try {
            $stmt = $conn->prepare("INSERT INTO patients (name, age, address, phone) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $age, $address, $phone]);
            $new_id = $conn->lastInsertId();
            $msg = "<div class='alert alert-success'>Patient registered successfully! <a href='patient_view.php?id=$new_id' style='color:inherit;text-decoration:underline;'>View Profile</a></div>";
        } catch(PDOException $e) {
            $msg = "<div class='alert alert-danger'>Error registering patient.</div>";
        }
    } else {
        $msg = "<div class='alert alert-danger'>Please fill all fields.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Patient - Hospital Record System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">MediCore</div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">Dashboard</a>
                <a href="patient_new.php" class="nav-item active">+ New Patient</a>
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
                <h2>Register New Patient</h2>
            </div>
            
            <?= $msg ?>

            <div class="container" style="margin: 0; max-width: 600px;">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="register">
                    
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Age</label>
                        <input type="number" name="age" class="form-control" required min="0" max="150">
                    </div>
                    
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address" class="form-control" rows="3" required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Patient Record</button>
                    <a href="patients.php" class="btn btn-secondary" style="margin-left: 1rem;">Cancel</a>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
