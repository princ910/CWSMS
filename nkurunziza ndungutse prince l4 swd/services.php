<?php
// Services Page - COMPLETE FIXED VERSION
session_start();

require_once 'config.php';
requireLogin();

try {
    $conn = getConnection();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'create') {
                $serviceName = sanitize($_POST['serviceName'] ?? '');
                $description = sanitize($_POST['description'] ?? '');
                $basePrice = floatval($_POST['basePrice'] ?? 0);
                $durationMinutes = intval($_POST['durationMinutes'] ?? 0);
                
                $stmt = $conn->prepare("
                    INSERT INTO Services (ServiceName, Description, BasePrice, DurationMinutes)
                    VALUES (?, ?, ?, ?)
                ");
                
                if ($stmt->execute([$serviceName, $description, $basePrice, $durationMinutes])) {
                    showSuccess('Service added successfully!');
                }
            } elseif ($_POST['action'] === 'delete') {
                $serviceID = $_POST['serviceID'] ?? '';
                $stmt = $conn->prepare("DELETE FROM Services WHERE ServiceID = ?");
                if ($stmt->execute([$serviceID])) {
                    showSuccess('Service deleted successfully!');
                }
            }
        }
    }
    
    $servicesStmt = $conn->query("SELECT * FROM Services ORDER BY ServiceName");
    $services = $servicesStmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - Carwash Management System</title>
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
            <h2><i class="fas fa-spray-can"></i> Manage Services</h2>
        </div>

        <?php displayAlerts(); ?>

        <div class="card">
            <div class="card-header"><i class="fas fa-plus-circle"></i> Add New Service</div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create">
                    <div class="form-group">
                        <label for="serviceName" class="form-label">Service Name</label>
                        <input type="text" class="form-control" id="serviceName" name="serviceName" required>
                    </div>
                    <div class="form-group">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="row-form">
                        <div class="form-group">
                            <label for="basePrice" class="form-label">Price ($)</label>
                            <input type="number" class="form-control" id="basePrice" name="basePrice" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="durationMinutes" class="form-label">Duration (minutes)</label>
                            <input type="number" class="form-control" id="durationMinutes" name="durationMinutes" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Service</button>
                </form>
            </div>
        </div>

        <div class="table-container">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-list"></i> All Services</h3>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Service Name</th>
                            <th>Description</th>
                            <th>Price</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($services)): ?>
                            <?php foreach ($services as $service): ?>
                            <tr>
                                <td><strong>#<?php echo $service['ServiceID']; ?></strong></td>
                                <td><?php echo sanitize($service['ServiceName']); ?></td>
                                <td><?php echo sanitize(substr($service['Description'], 0, 50)); ?></td>
                                <td><?php echo formatCurrency($service['BasePrice']); ?></td>
                                <td><?php echo $service['DurationMinutes']; ?> min</td>
                                <td><span class="badge"><?php echo $service['Status']; ?></span></td>
                                <td>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="serviceID" value="<?php echo $service['ServiceID']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">No services found</td>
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
