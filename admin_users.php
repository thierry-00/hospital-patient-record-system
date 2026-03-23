<?php
// admin_users.php
require_once 'config.php';

// Auth & Role check
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

$role = $_SESSION['user_role'];
$msg = '';

// Handle Create User
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create') {
    $new_username = trim($_POST['username']);
    $new_password = $_POST['password'];
    $new_role = $_POST['role'];

    if($new_username && $new_password && $new_role) {
        try {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
            $stmt->execute([$new_username, $hash, $new_role]);
            $msg = "<div class='alert alert-success'>User created successfully!</div>";
        } catch(PDOException $e) {
            $msg = "<div class='alert alert-danger'>Error: Username might already exist.</div>";
        }
    }
}

// Handle Delete User
if(isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    if($del_id !== $_SESSION['user_id']) { // prevent self-deletion
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$del_id]);
        $msg = "<div class='alert alert-success'>User deleted.</div>";
    } else {
        $msg = "<div class='alert alert-danger'>Cannot delete your own account.</div>";
    }
}

// Fetch all users
$stmt = $conn->query("SELECT id, username, role, created_at FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff - Hospital Record System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">MediCore</div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">Dashboard</a>
                <a href="patient_new.php" class="nav-item">+ New Patient</a>
                <a href="patients.php" class="nav-item">Patient Records</a>
                <a href="admin_users.php" class="nav-item active">Manage Staff</a>
            </nav>
            <div class="sidebar-footer">
                <div style="margin-bottom: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">Logged in as <b><?= htmlspecialchars(ucfirst($role)) ?></b></div>
                <a href="logout.php" class="btn btn-secondary" style="width: 100%; box-sizing: border-box;">Logout</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="flex-between mb-4">
                <h2>Manage Staff Accounts</h2>
            </div>
            
            <?= $msg ?>

            <div style="display: flex; gap: 2rem; align-items: flex-start; flex-wrap: wrap;">
                <!-- Add User Form -->
                <div class="container" style="margin: 0; flex: 1; min-width: 300px; padding: 1.5rem;">
                    <h3 style="margin-bottom: 1rem;">Add New User</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="create">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" required autocomplete="off">
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required autocomplete="new-password">
                        </div>
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role" class="form-control" required>
                                <option value="doctor">Doctor</option>
                                <option value="receptionist">Receptionist</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: 100%;">Create User</button>
                    </form>
                </div>

                <!-- Users List -->
                <div class="container" style="margin: 0; flex: 2; min-width: 400px; padding: 1.5rem;">
                    <h3 style="margin-bottom: 1rem;">Current Staff</h3>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($users as $u): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                                    <td><span style="padding: 0.25rem 0.5rem; background: var(--border); border-radius: 4px; font-size: 0.85rem;"><?= ucfirst($u['role']) ?></span></td>
                                    <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                                    <td>
                                        <?php if($u['id'] !== $_SESSION['user_id']): ?>
                                        <a href="?delete_id=<?= $u['id'] ?>" class="btn btn-danger" style="padding: 0.4rem 0.8rem; font-size: 0.85rem;" onclick="return confirm('Are you sure you want to delete this user?');">Delete</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
