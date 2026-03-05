<?php
// Customers Page - COMPLETE FIXED VERSION
session_start();

require_once 'config.php';
requireLogin();

try {
    $conn = getConnection();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'create') {
                $firstName = sanitize($_POST['firstName'] ?? '');
                $lastName = sanitize($_POST['lastName'] ?? '');
                $email = sanitize($_POST['email'] ?? '');
                $phone = sanitize($_POST['phone'] ?? '');
                $address = sanitize($_POST['address'] ?? '');
                $city = sanitize($_POST['city'] ?? '');
                $state = sanitize($_POST['state'] ?? '');
                $zipCode = sanitize($_POST['zipCode'] ?? '');
                
                $stmt = $conn->prepare("
                    INSERT INTO Customers (FirstName, LastName, Email, Phone, Address, City, State, ZipCode)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                if ($stmt->execute([$firstName, $lastName, $email, $phone, $address, $city, $state, $zipCode])) {
                    showSuccess('Customer added successfully!');
                } else {
                    showError('Failed to add customer');
                }
            } elseif ($_POST['action'] === 'delete') {
                $customerID = $_POST['customerID'] ?? '';
                $stmt = $conn->prepare("DELETE FROM Customers WHERE CustomerID = ?");
                if ($stmt->execute([$customerID])) {
                    showSuccess('Customer deleted successfully!');
                }
            }
        }
    }
    
    $customersStmt = $conn->query("SELECT * FROM Customers ORDER BY FirstName");
    $customers = $customersStmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - Carwash Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 1rem 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .navbar-brand { font-size: 1.5em; font-weight: 700; color: white !important; }
        .navbar-nav .nav-link { color: rgba(255,255,255,0.8) !important; margin-left: 20px; }
        .navbar-nav .nav-link:hover { color: white !important; }
        .user-info { color: white; margin-right: 20px; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; border: 1px solid white; padding: 8px 20px; border-radius: 5px; cursor: pointer; text-decoration: none; }
        .logout-btn:hover { background: white; color: #667eea; }
        .main-content { padding: 30px; }
        .page-title h2 { font-size: 2em; color: #333; font-weight: 700; margin-bottom: 30px; }
        .card { border: none; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); margin-bottom: 30px; }
        .card-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 10px 10px 0 0; padding: 20px; font-weight: 600; }
        .card-body { padding: 25px; }
        .form-group { margin-bottom: 20px; }
        .form-label { font-weight: 600; color: #333; margin-bottom: 8px; }
        .form-control { border: 1px solid #ddd; padding: 10px; border-radius: 5px; }
        .form-control:focus { border-color: #667eea; box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25); }
        .btn { padding: 10px 25px; border-radius: 5px; font-weight: 600; transition: all 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3); color: white; }
        .table-container { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); padding: 25px; margin-top: 30px; }
        .table { margin: 0; }
        .table thead { background: #f8f9fa; }
        .table thead th { border: none; font-weight: 600; color: #666; padding: 15px; }
        .table tbody td { padding: 15px; border-color: #e9ecef; vertical-align: middle; }
        .table tbody tr:hover { background: #f8f9fa; }
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 0.85em; font-weight: 500; background: #d4edda; color: #155724; }
        .btn-sm { padding: 5px 12px; font-size: 0.85em; }
        .btn-danger { background: #dc3545; border: none; color: white; }
        .btn-warning { background: #ffc107; border: none; color: #333; }
        .alert { border-radius: 5px; border: none; margin-bottom: 20px; }
        .row-form { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        @media (max-width: 768px) { .row-form { grid-template-columns: 1fr; } .main-content { padding: 15px; } }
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
            <h2><i class="fas fa-users"></i> Manage Customers</h2>
        </div>

        <?php displayAlerts(); ?>

        <div class="card">
            <div class="card-header"><i class="fas fa-user-plus"></i> Add New Customer</div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create">
                    <div class="row-form">
                        <div class="form-group">
                            <label for="firstName" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="firstName" name="firstName" required>
                        </div>
                        <div class="form-group">
                            <label for="lastName" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="lastName" name="lastName" required>
                        </div>
                    </div>
                    <div class="row-form">
                        <div class="form-group">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="phone" name="phone" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="address" class="form-label">Address</label>
                        <input type="text" class="form-control" id="address" name="address">
                    </div>
                    <div class="row-form">
                        <div class="form-group">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control" id="city" name="city">
                        </div>
                        <div class="form-group">
                            <label for="state" class="form-label">State</label>
                            <input type="text" class="form-control" id="state" name="state">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="zipCode" class="form-label">Zip Code</label>
                        <input type="text" class="form-control" id="zipCode" name="zipCode">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Customer</button>
                </form>
            </div>
        </div>

        <div class="table-container">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-list"></i> All Customers</h3>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>City</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($customers)): ?>
                            <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><strong>#<?php echo $customer['CustomerID']; ?></strong></td>
                                <td><?php echo sanitize($customer['FirstName'] . ' ' . $customer['LastName']); ?></td>
                                <td><?php echo sanitize($customer['Email']); ?></td>
                                <td><?php echo sanitize($customer['Phone']); ?></td>
                                <td><?php echo sanitize($customer['City']); ?></td>
                                <td><span class="badge"><?php echo $customer['Status']; ?></span></td>
                                <td>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="customerID" value="<?php echo $customer['CustomerID']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">No customers found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
