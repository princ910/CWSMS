<?php
session_start();
require_once 'config.php';
requireLogin();

if ($_SESSION['Role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

try {
    $conn = getConnection();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'create') {
                $username = sanitize($_POST['username'] ?? '');
                $email = sanitize($_POST['email'] ?? '');
                $password = sanitize($_POST['password'] ?? '');
                $fullName = sanitize($_POST['fullName'] ?? '');
                $role = sanitize($_POST['role'] ?? 'staff');
                
                $checkStmt = $conn->prepare("SELECT UserID FROM Users WHERE Username = ? OR Email = ?");
                $checkStmt->execute([$username, $email]);
                
                if ($checkStmt->rowCount() > 0) {
                    showError('Username or Email already exists!');
                } else {
                    $stmt = $conn->prepare("INSERT INTO Users (Username, Email, Password, FullName, Role, Status) VALUES (?, ?, ?, ?, ?, 'Active')");
                    if ($stmt->execute([$username, $email, $password, $fullName, $role])) {
                        showSuccess('User created successfully!');
                    } else {
                        showError('Failed to create user');
                    }
                }
            } elseif ($_POST['action'] === 'update') {
                $userID = intval($_POST['userID'] ?? 0);
                $email = sanitize($_POST['email'] ?? '');
                $fullName = sanitize($_POST['fullName'] ?? '');
                $role = sanitize($_POST['role'] ?? 'staff');
                $status = sanitize($_POST['status'] ?? 'Active');
                $password = sanitize($_POST['password'] ?? '');
                
                if ($password) {
                    $stmt = $conn->prepare("UPDATE Users SET Email=?, FullName=?, Role=?, Status=?, Password=? WHERE UserID=?");
                    $stmt->execute([$email, $fullName, $role, $status, $password, $userID]);
                } else {
                    $stmt = $conn->prepare("UPDATE Users SET Email=?, FullName=?, Role=?, Status=? WHERE UserID=?");
                    $stmt->execute([$email, $fullName, $role, $status, $userID]);
                }
                showSuccess('User updated successfully!');
            } elseif ($_POST['action'] === 'delete') {
                $userID = intval($_POST['userID'] ?? 0);
                if ($userID == $_SESSION['UserID']) {
                    showError('You cannot delete your own account!');
                } else {
                    $stmt = $conn->prepare("DELETE FROM Users WHERE UserID = ?");
                    if ($stmt->execute([$userID])) {
                        showSuccess('User deleted successfully!');
                    }
                }
            }
        }
    }
    
    $usersStmt = $conn->query("SELECT * FROM Users ORDER BY CreatedDate DESC");
    $users = $usersStmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Carwash Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fa; font-family: 'Segoe UI'; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 1rem 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .navbar-brand { font-size: 1.5em; font-weight: 700; color: white !important; }
        .user-info { color: white; margin-right: 20px; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; border: 1px solid white; padding: 8px 20px; border-radius: 5px; text-decoration: none; }
        .logout-btn:hover { background: white; color: #667eea; }
        .main-content { padding: 30px; }
        .page-title h2 { font-size: 2em; color: #333; font-weight: 700; margin-bottom: 30px; }
        .card { border: none; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); margin-bottom: 30px; }
        .card-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 10px 10px 0 0; padding: 20px; font-weight: 600; }
        .form-control, .form-select { border: 1px solid #ddd; padding: 10px; border-radius: 5px; }
        .form-control:focus { border-color: #667eea; box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25); }
        .btn { padding: 10px 25px; border-radius: 5px; font-weight: 600; transition: all 0.3s; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3); color: white; }
        .table-container { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); padding: 25px; }
        .table { margin: 0; }
        .table thead { background: #f8f9fa; }
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 0.85em; font-weight: 500; }
        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }
        .btn-edit { background: #ffc107; color: #333; border: none; }
        .btn-delete { background: #dc3545; color: white; border: none; }
        .modal-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-car-side"></i> CWSMS</a>
            <div class="ms-auto d-flex align-items-center">
                <div class="user-info me-3">
                    <span><?php echo sanitize($_SESSION['FullName'] ?? 'User'); ?></span><br>
                    <small><?php echo ucfirst($_SESSION['Role'] ?? 'staff'); ?></small>
                </div>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="main-content container-fluid">
        <div class="page-title">
            <h2><i class="fas fa-users"></i> User Management (Admin Only)</h2>
        </div>

        <?php displayAlerts(); ?>

        <div class="card">
            <div class="card-header"><i class="fas fa-user-plus"></i> Add New User</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="create">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="fullName" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select class="form-select" name="role" required>
                            <option value="staff">Staff</option>
                            <option value="manager">Manager</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create User</button>
                </form>
            </div>
        </div>

        <div class="table-container">
            <h3><i class="fas fa-list"></i> All Users</h3>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Full Name</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><strong><?php echo sanitize($user['Username']); ?></strong></td>
                            <td><?php echo sanitize($user['Email']); ?></td>
                            <td><?php echo sanitize($user['FullName']); ?></td>
                            <td><span class="badge" style="background:#cfe2ff;color:#084298;"><?php echo ucfirst($user['Role']); ?></span></td>
                            <td><span class="badge status-<?php echo strtolower($user['Status']); ?>"><?php echo $user['Status']; ?></span></td>
                            <td><?php echo $user['LastLogin'] ? formatDateTime($user['LastLogin']) : 'Never'; ?></td>
                            <td>
                                <button class="btn btn-sm btn-edit" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $user['UserID']; ?>"><i class="fas fa-edit"></i> Edit</button>
                                <?php if ($user['UserID'] != $_SESSION['UserID']): ?>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="userID" value="<?php echo $user['UserID']; ?>">
                                    <button type="submit" class="btn btn-sm btn-delete"><i class="fas fa-trash"></i> Delete</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <div class="modal fade" id="editModal<?php echo $user['UserID']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit: <?php echo sanitize($user['Username']); ?></h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="userID" value="<?php echo $user['UserID']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Email</label>
                                                <input type="email" class="form-control" name="email" value="<?php echo sanitize($user['Email']); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Full Name</label>
                                                <input type="text" class="form-control" name="fullName" value="<?php echo sanitize($user['FullName']); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">New Password (leave blank to keep)</label>
                                                <input type="password" class="form-control" name="password">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Role</label>
                                                <select class="form-select" name="role" required>
                                                    <option value="staff" <?php echo $user['Role'] === 'staff' ? 'selected' : ''; ?>>Staff</option>
                                                    <option value="manager" <?php echo $user['Role'] === 'manager' ? 'selected' : ''; ?>>Manager</option>
                                                    <option value="admin" <?php echo $user['Role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Status</label>
                                                <select class="form-select" name="status" required>
                                                    <option value="Active" <?php echo $user['Status'] === 'Active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="Inactive" <?php echo $user['Status'] === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            <button type="submit" class="btn btn-primary">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
