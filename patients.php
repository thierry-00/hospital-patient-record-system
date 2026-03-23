<?php
// patients.php
require_once 'config.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['user_role'];
$search = $_GET['q'] ?? '';

// Search Query
$query = "SELECT id, name, age, phone, created_at FROM patients";
$params = [];
if($search) {
    $query .= " WHERE name LIKE ? OR phone LIKE ?";
    $params = ["%$search%", "%$search%"];
}
$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients - Hospital Record System</title>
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
                <h2>Patient Records</h2>
                <?php if($role === 'admin' || $role === 'receptionist'): ?>
                <a href="patient_new.php" class="btn btn-primary">+ Register Patient</a>
                <?php endif; ?>
            </div>

            <!-- Search Bar -->
            <div class="container" style="margin: 0 0 2rem 0; padding: 1rem;">
                <form method="GET" action="" style="display: flex; gap: 1rem;">
                    <input type="text" name="q" class="form-control" placeholder="Search by name or phone..." value="<?= htmlspecialchars($search) ?>" style="flex: 1;">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <?php if($search): ?>
                    <a href="patients.php" class="btn btn-secondary">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Age</th>
                            <th>Phone</th>
                            <th>Registration Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($patients) > 0): ?>
                            <?php foreach($patients as $p): ?>
                            <tr>
                                <td>#<?= str_pad($p['id'], 4, '0', STR_PAD_LEFT) ?></td>
                                <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                                <td><?= htmlspecialchars($p['age']) ?></td>
                                <td><?= htmlspecialchars($p['phone']) ?></td>
                                <td><?= date('M d, Y', strtotime($p['created_at'])) ?></td>
                                <td>
                                    <a href="patient_view.php?id=<?= $p['id'] ?>" class="btn btn-primary" style="padding: 0.4rem 0.8rem; font-size: 0.85rem;">View Details</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-muted);">No patients found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
