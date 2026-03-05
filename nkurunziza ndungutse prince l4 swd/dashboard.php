<?php
// Dashboard Page - FIXED VERSION
// dashboard.php

// ⚠️ IMPORTANT: session_start() MUST be at the very top!
session_start();

require_once 'config.php';

// Check if user is logged in
requireLogin();

try {
    $conn = getConnection();
    
    // Get total bookings
    $bookingsStmt = $conn->query("SELECT COUNT(*) as total FROM Bookings");
    $totalBookings = $bookingsStmt->fetch()['total'];
    
    // Get total customers
    $customersStmt = $conn->query("SELECT COUNT(*) as total FROM Customers");
    $totalCustomers = $customersStmt->fetch()['total'];
    
    // Get total services
    $servicesStmt = $conn->query("SELECT COUNT(*) as total FROM Services WHERE Status = 'Active'");
    $totalServices = $servicesStmt->fetch()['total'];
    
    // Get total revenue (completed payments)
    $revenueStmt = $conn->query("SELECT SUM(Amount) as total FROM Payments WHERE Status = 'Completed'");
    $result = $revenueStmt->fetch();
    $totalRevenue = $result['total'] ?? 0;
    
    // Get pending bookings
    $pendingStmt = $conn->query("SELECT COUNT(*) as total FROM Bookings WHERE Status = 'Pending'");
    $pendingBookings = $pendingStmt->fetch()['total'];
    
    // Get recent bookings with customer and service details
    $recentBookingsStmt = $conn->query("
        SELECT 
            b.BookingID, 
            c.FirstName, 
            c.LastName, 
            s.ServiceName, 
            b.BookingDate, 
            b.TotalAmount, 
            b.Status, 
            b.PaymentStatus
        FROM Bookings b
        JOIN Customers c ON b.CustomerID = c.CustomerID
        JOIN Services s ON b.ServiceID = s.ServiceID
        ORDER BY b.BookingDate DESC
        LIMIT 10
    ");
    $recentBookings = $recentBookingsStmt->fetchAll();
    
    // Get low stock inventory
    $lowStockStmt = $conn->query("
        SELECT InventoryID, ItemName, Quantity, ReorderLevel 
        FROM Inventory 
        WHERE Quantity <= ReorderLevel AND Status = 'Active'
        ORDER BY Quantity ASC
        LIMIT 5
    ");
    $lowStockItems = $lowStockStmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Carwash Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Header/Navbar */
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            font-size: 1.5em;
            font-weight: 700;
            color: white !important;
        }

        .navbar-nav .nav-link {
            color: rgba(255,255,255,0.8) !important;
            margin-left: 20px;
            transition: all 0.3s;
        }

        .navbar-nav .nav-link:hover {
            color: white !important;
        }

        .user-info {
            color: white;
            margin-right: 20px;
        }

        .user-name {
            font-weight: 600;
        }

        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid white;
            padding: 8px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .logout-btn:hover {
            background: white;
            color: #667eea;
        }

        /* Sidebar */
        .sidebar {
            background: white;
            height: calc(100vh - 70px);
            overflow-y: auto;
            padding: 20px 0;
            box-shadow: 2px 0 5px rgba(0,0,0,0.05);
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 10px;
        }

        .sidebar-menu a {
            display: block;
            padding: 15px 20px;
            color: #666;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #f8f9fa;
            color: #667eea;
            border-left-color: #667eea;
            font-weight: 600;
        }

        /* Main Content */
        .main-content {
            padding: 30px;
        }

        .page-title {
            margin-bottom: 30px;
        }

        .page-title h2 {
            font-size: 2em;
            color: #333;
            font-weight: 700;
        }

        /* Statistics Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border-top: 4px solid #667eea;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .stat-card.revenue {
            border-top-color: #28a745;
        }

        .stat-card.customers {
            border-top-color: #007bff;
        }

        .stat-card.services {
            border-top-color: #ffc107;
        }

        .stat-card.pending {
            border-top-color: #dc3545;
        }

        .stat-icon {
            font-size: 2.5em;
            margin-bottom: 15px;
        }

        .stat-number {
            font-size: 2.5em;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #999;
            font-size: 0.95em;
        }

        /* Tables */
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            padding: 25px;
            margin-bottom: 30px;
        }

        .table-title {
            font-size: 1.3em;
            font-weight: 700;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-title i {
            color: #667eea;
        }

        .table {
            margin: 0;
        }

        .table thead {
            background: #f8f9fa;
        }

        .table thead th {
            border: none;
            font-weight: 600;
            color: #666;
            padding: 15px;
        }

        .table tbody td {
            padding: 15px;
            border-color: #e9ecef;
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: #f8f9fa;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 500;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-paid {
            background: #d4edda;
            color: #155724;
        }

        .status-unpaid {
            background: #f8d7da;
            color: #721c24;
        }

        .status-low-stock {
            background: #f8d7da;
            color: #721c24;
        }

        /* Grid Layout */
        .container-fluid {
            max-width: 1400px;
            margin: 0 auto;
        }

        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }

            .sidebar.active {
                display: block;
                position: fixed;
                left: 0;
                top: 70px;
                width: 250px;
                z-index: 1000;
                background: white;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .main-content {
                padding: 15px;
            }

            .table-responsive {
                font-size: 0.9em;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand" href="#"><i class="fas fa-car-side"></i> CWSMS</a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="bookings.php">Bookings</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="customers.php">Customers</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="services.php">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="inventory.php">Inventory</a>
                    </li>
                </ul>
            </div>

            <div class="user-info">
                <span class="user-name"><?php echo sanitize($_SESSION['FullName'] ?? 'User'); ?></span><br>
                <small><?php echo ucfirst($_SESSION['Role'] ?? 'staff'); ?></small>
            </div>

            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-md-block sidebar">
                <ul class="sidebar-menu">
                    <li><a href="dashboard.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                    <li><a href="bookings.php"><i class="fas fa-calendar-check"></i> Bookings</a></li>
                    <li><a href="customers.php"><i class="fas fa-users"></i> Customers</a></li>
                    <li><a href="services.php"><i class="fas fa-spray-can"></i> Services</a></li>
                    <li><a href="inventory.php"><i class="fas fa-boxes"></i> Inventory</a></li>
                </ul>
            </nav>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4 main-content">
                <div class="page-title">
                    <h2><i class="fas fa-chart-line"></i> Dashboard</h2>
                    <p class="text-muted">Welcome back, <?php echo sanitize($_SESSION['FullName'] ?? 'User'); ?>!</p>
                </div>

                <?php displayAlerts(); ?>

                <!-- Statistics Cards -->
                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-icon" style="color: #667eea;">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-number"><?php echo $totalBookings; ?></div>
                        <div class="stat-label">Total Bookings</div>
                    </div>

                    <div class="stat-card customers">
                        <div class="stat-icon" style="color: #007bff;">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-number"><?php echo $totalCustomers; ?></div>
                        <div class="stat-label">Total Customers</div>
                    </div>

                    <div class="stat-card services">
                        <div class="stat-icon" style="color: #ffc107;">
                            <i class="fas fa-spray-can"></i>
                        </div>
                        <div class="stat-number"><?php echo $totalServices; ?></div>
                        <div class="stat-label">Services Offered</div>
                    </div>

                    <div class="stat-card revenue">
                        <div class="stat-icon" style="color: #28a745;">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-number"><?php echo formatCurrency($totalRevenue); ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>

                    <div class="stat-card pending">
                        <div class="stat-icon" style="color: #dc3545;">
                            <i class="fas fa-hourglass-half"></i>
                        </div>
                        <div class="stat-number"><?php echo $pendingBookings; ?></div>
                        <div class="stat-label">Pending Bookings</div>
                    </div>
                </div>

                <!-- Recent Bookings -->
                <div class="table-container">
                    <div class="table-title">
                        <i class="fas fa-calendar-check"></i> Recent Bookings
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Customer</th>
                                    <th>Service</th>
                                    <th>Date & Time</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recentBookings)): ?>
                                    <?php foreach ($recentBookings as $booking): ?>
                                    <tr>
                                        <td><strong>#<?php echo $booking['BookingID']; ?></strong></td>
                                        <td><?php echo sanitize($booking['FirstName'] . ' ' . $booking['LastName']); ?></td>
                                        <td><?php echo sanitize($booking['ServiceName']); ?></td>
                                        <td><?php echo formatDateTime($booking['BookingDate']); ?></td>
                                        <td><?php echo formatCurrency($booking['TotalAmount']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $booking['Status'] === 'Completed' ? 'status-completed' : 'status-pending'; ?>">
                                                <?php echo $booking['Status']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $booking['PaymentStatus'] === 'Paid' ? 'status-paid' : 'status-unpaid'; ?>">
                                                <?php echo $booking['PaymentStatus']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No bookings found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Low Stock Inventory -->
                <?php if (!empty($lowStockItems)): ?>
                <div class="table-container">
                    <div class="table-title">
                        <i class="fas fa-exclamation-triangle"></i> Low Stock Items
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>Current Stock</th>
                                    <th>Reorder Level</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lowStockItems as $item): ?>
                                <tr>
                                    <td><?php echo sanitize($item['ItemName']); ?></td>
                                    <td><?php echo $item['Quantity']; ?></td>
                                    <td><?php echo $item['ReorderLevel']; ?></td>
                                    <td>
                                        <span class="badge status-low-stock">
                                            <i class="fas fa-exclamation"></i> Low Stock
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
