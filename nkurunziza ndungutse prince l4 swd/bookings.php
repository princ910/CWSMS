<?php
// Bookings Page - WITH PLATE NUMBER AND DRIVER NAME
// bookings.php

session_start();

require_once 'config.php';
requireLogin();

try {
    $conn = getConnection();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'create') {
                $customerID = $_POST['customerID'] ?? '';
                $serviceID = $_POST['serviceID'] ?? '';
                $bookingDate = $_POST['bookingDate'] ?? '';
                $plateNumber = sanitize($_POST['plateNumber'] ?? '');
                $driverName = sanitize($_POST['driverName'] ?? '');
                $notes = sanitize($_POST['notes'] ?? '');
                
                $serviceStmt = $conn->prepare("SELECT BasePrice FROM Services WHERE ServiceID = ?");
                $serviceStmt->execute([$serviceID]);
                $service = $serviceStmt->fetch();
                
                if ($service) {
                    $stmt = $conn->prepare("
                        INSERT INTO Bookings (CustomerID, ServiceID, PlateNumber, DriverName, BookingDate, TotalAmount, Notes, Status, PaymentStatus)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending', 'Unpaid')
                    ");
                    
                    if ($stmt->execute([$customerID, $serviceID, $plateNumber, $driverName, $bookingDate, $service['BasePrice'], $notes])) {
                        showSuccess('Booking created successfully!');
                    }
                }
            } elseif ($_POST['action'] === 'update_status') {
                $bookingID = $_POST['bookingID'] ?? '';
                $status = $_POST['status'] ?? '';
                $stmt = $conn->prepare("UPDATE Bookings SET Status = ? WHERE BookingID = ?");
                $stmt->execute([$status, $bookingID]);
                showSuccess('Booking status updated!');
            } elseif ($_POST['action'] === 'update_payment') {
                $bookingID = $_POST['bookingID'] ?? '';
                $paymentStatus = $_POST['paymentStatus'] ?? '';
                $stmt = $conn->prepare("UPDATE Bookings SET PaymentStatus = ? WHERE BookingID = ?");
                $stmt->execute([$paymentStatus, $bookingID]);
                showSuccess('Payment status updated!');
            }
        }
    }
    
    $bookingsStmt = $conn->query("
        SELECT b.BookingID, b.CustomerID, b.ServiceID, c.FirstName, c.LastName, c.Phone,
               b.PlateNumber, b.DriverName, s.ServiceName, s.BasePrice, s.DurationMinutes,
               b.BookingDate, b.Status, b.PaymentStatus, b.TotalAmount, b.Notes
        FROM Bookings b
        JOIN Customers c ON b.CustomerID = c.CustomerID
        JOIN Services s ON b.ServiceID = s.ServiceID
        ORDER BY b.BookingDate DESC
    ");
    $bookings = $bookingsStmt->fetchAll();
    
    $customersStmt = $conn->query("SELECT CustomerID, FirstName, LastName FROM Customers ORDER BY FirstName");
    $customers = $customersStmt->fetchAll();
    
    $servicesStmt = $conn->query("SELECT ServiceID, ServiceName, BasePrice FROM Services WHERE Status = 'Active'");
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
    <title>Bookings - Carwash Management System</title>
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
        .form-control, .form-select { border: 1px solid #ddd; padding: 10px; border-radius: 5px; }
        .form-control:focus, .form-select:focus { border-color: #667eea; box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25); }
        .btn { padding: 10px 25px; border-radius: 5px; font-weight: 600; transition: all 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3); color: white; }
        .table-container { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); padding: 25px; margin-top: 30px; }
        .table { margin: 0; }
        .table thead { background: #f8f9fa; }
        .table thead th { border: none; font-weight: 600; color: #666; padding: 15px; }
        .table tbody td { padding: 15px; border-color: #e9ecef; vertical-align: middle; }
        .table tbody tr:hover { background: #f8f9fa; }
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 0.85em; font-weight: 500; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-paid { background: #d4edda; color: #155724; }
        .status-unpaid { background: #f8d7da; color: #721c24; }
        .action-buttons { display: flex; gap: 5px; flex-wrap: wrap; }
        .btn-sm { padding: 5px 12px; font-size: 0.85em; }
        .btn-info { background: #17a2b8; border: none; color: white; }
        .btn-success { background: #28a745; border: none; color: white; }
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
            <h2><i class="fas fa-calendar-check"></i> Manage Bookings</h2>
        </div>

        <?php displayAlerts(); ?>

        <div class="card">
            <div class="card-header"><i class="fas fa-plus-circle"></i> Create New Booking</div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create">
                    <div class="row-form">
                        <div class="form-group">
                            <label for="customerID" class="form-label">Customer</label>
                            <select class="form-select" id="customerID" name="customerID" required>
                                <option value="">Select a customer</option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?php echo $customer['CustomerID']; ?>">
                                        <?php echo sanitize($customer['FirstName'] . ' ' . $customer['LastName']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="serviceID" class="form-label">Service</label>
                            <select class="form-select" id="serviceID" name="serviceID" required>
                                <option value="">Select a service</option>
                                <?php foreach ($services as $service): ?>
                                    <option value="<?php echo $service['ServiceID']; ?>">
                                        <?php echo sanitize($service['ServiceName']); ?> - <?php echo formatCurrency($service['BasePrice']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row-form">
                        <div class="form-group">
                            <label for="plateNumber" class="form-label">Rwandan Plate Number</label>
                            <input type="text" class="form-control" id="plateNumber" name="plateNumber" placeholder="e.g., RAJ 123 A" required>
                        </div>
                        <div class="form-group">
                            <label for="driverName" class="form-label">Driver Name</label>
                            <input type="text" class="form-control" id="driverName" name="driverName" placeholder="Driver's full name" required>
                        </div>
                    </div>
                    <div class="row-form">
                        <div class="form-group">
                            <label for="bookingDate" class="form-label">Date & Time</label>
                            <input type="datetime-local" class="form-control" id="bookingDate" name="bookingDate" required>
                        </div>
                        <div class="form-group">
                            <label for="notes" class="form-label">Notes</label>
                            <input type="text" class="form-control" id="notes" name="notes" placeholder="Optional notes">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Booking</button>
                </form>
            </div>
        </div>

        <div class="table-container">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-list"></i> All Bookings</h3>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th><th>Customer</th><th>Plate #</th><th>Driver</th><th>Service</th><th>Date & Time</th><th>Amount</th><th>Status</th><th>Payment</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($bookings)): ?>
                            <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td><strong>#<?php echo $booking['BookingID']; ?></strong></td>
                                <td><?php echo sanitize($booking['FirstName'] . ' ' . $booking['LastName']); ?></td>
                                <td><strong><?php echo sanitize($booking['PlateNumber']); ?></strong></td>
                                <td><?php echo sanitize($booking['DriverName']); ?></td>
                                <td><?php echo sanitize($booking['ServiceName']); ?></td>
                                <td><?php echo formatDateTime($booking['BookingDate']); ?></td>
                                <td><?php echo formatCurrency($booking['TotalAmount']); ?></td>
                                <td><span class="badge <?php echo $booking['Status'] === 'Completed' ? 'status-completed' : 'status-pending'; ?>"><?php echo $booking['Status']; ?></span></td>
                                <td><span class="badge <?php echo $booking['PaymentStatus'] === 'Paid' ? 'status-paid' : 'status-unpaid'; ?>"><?php echo $booking['PaymentStatus']; ?></span></td>
                                <td>
                                    <div class="action-buttons">
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="bookingID" value="<?php echo $booking['BookingID']; ?>">
                                            <input type="hidden" name="status" value="<?php echo $booking['Status'] === 'Pending' ? 'Completed' : 'Pending'; ?>">
                                            <button type="submit" class="btn btn-sm btn-info"><?php echo $booking['Status'] === 'Pending' ? 'Complete' : 'Pending'; ?></button>
                                        </form>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="update_payment">
                                            <input type="hidden" name="bookingID" value="<?php echo $booking['BookingID']; ?>">
                                            <input type="hidden" name="paymentStatus" value="<?php echo $booking['PaymentStatus'] === 'Unpaid' ? 'Paid' : 'Unpaid'; ?>">
                                            <button type="submit" class="btn btn-sm btn-success"><?php echo $booking['PaymentStatus'] === 'Unpaid' ? 'Mark Paid' : 'Mark Unpaid'; ?></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="10" class="text-center text-muted">No bookings found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
