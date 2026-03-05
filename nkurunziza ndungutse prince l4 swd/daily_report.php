<?php
session_start();
require_once 'config.php';
requireLogin();

try {
    $conn = getConnection();
    $reportDate = isset($_GET['report_date']) ? sanitize($_GET['report_date']) : date('Y-m-d');
    
    $reportStmt = $conn->prepare("
        SELECT b.BookingID, c.FirstName, c.LastName, b.PlateNumber, b.DriverName,
               s.ServiceName, b.BookingDate, b.Status, b.PaymentStatus, b.TotalAmount
        FROM Bookings b
        JOIN Customers c ON b.CustomerID = c.CustomerID
        JOIN Services s ON b.ServiceID = s.ServiceID
        WHERE DATE(b.BookingDate) = ?
        ORDER BY b.BookingDate ASC
    ");
    $reportStmt->execute([$reportDate]);
    $dailyBookings = $reportStmt->fetchAll();
    
    $totalBookings = count($dailyBookings);
    $completedBookings = $pendingBookings = $totalRevenue = $paidAmount = $unpaidAmount = 0;
    
    foreach ($dailyBookings as $booking) {
        if ($booking['Status'] === 'Completed') $completedBookings++;
        if ($booking['Status'] === 'Pending') $pendingBookings++;
        $totalRevenue += $booking['TotalAmount'];
        if ($booking['PaymentStatus'] === 'Paid') {
            $paidAmount += $booking['TotalAmount'];
        } else {
            $unpaidAmount += $booking['TotalAmount'];
        }
    }
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Car Wash Report</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 1rem 0; }
        .navbar-brand { font-size: 1.5em; font-weight: 700; color: white !important; }
        .navbar-nav .nav-link { color: rgba(255,255,255,0.8) !important; margin-left: 20px; }
        .navbar-nav .nav-link:hover { color: white !important; }
        .user-info { color: white; margin-right: 20px; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; border: 1px solid white; padding: 8px 20px; border-radius: 5px; text-decoration: none; }
        .logout-btn:hover { background: white; color: #667eea; }
        .main-content { padding: 30px; }
        .page-title h2 { font-size: 2em; color: #333; font-weight: 700; margin-bottom: 30px; }
        .report-filters { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); padding: 20px; margin-bottom: 30px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); text-align: center; border-top: 4px solid #667eea; }
        .stat-number { font-size: 2.5em; font-weight: 700; color: #333; margin-bottom: 5px; }
        .stat-label { color: #999; font-size: 0.9em; }
        .table-container { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); padding: 25px; margin-top: 30px; }
        .table { margin: 0; }
        .table thead { background: #f8f9fa; }
        .table thead th { border: none; font-weight: 600; color: #666; padding: 15px; }
        .table tbody td { padding: 15px; border-color: #e9ecef; vertical-align: middle; }
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 0.85em; font-weight: 500; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-paid { background: #d4edda; color: #155724; }
        .status-unpaid { background: #f8d7da; color: #721c24; }
        .btn { padding: 10px 25px; border-radius: 5px; font-weight: 600; margin-right: 10px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3); color: white; }
        .btn-print { background: #28a745; border: none; color: white; }
        .btn-print:hover { background: #218838; }
        .btn-export { background: #007bff; border: none; color: white; }
        .form-control { border: 1px solid #ddd; padding: 10px; border-radius: 5px; }
        .form-control:focus { border-color: #667eea; box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25); }
        .summary-section { margin-top: 30px; padding-top: 20px; border-top: 2px solid #ddd; }
        .summary-row { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; }
        .summary-item { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eee; }
        .no-data { text-align: center; padding: 40px; color: #999; }
        .report-header { text-align: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #667eea; }
        @media print { .navbar, .report-filters, .btn-print, .btn-primary, .btn-export { display: none !important; } }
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
            <h2><i class="fas fa-file-pdf"></i> Daily Car Wash Report</h2>
        </div>

        <div class="report-filters">
            <form method="GET" action="" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="report_date" class="form-label">Select Date</label>
                    <input type="date" class="form-control" id="report_date" name="report_date" value="<?php echo $reportDate; ?>" required>
                </div>
                <div class="col-md-8">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Generate Report</button>
                    <button type="button" class="btn btn-print" onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
                    <button type="button" class="btn btn-export" onclick="exportToCSV()"><i class="fas fa-download"></i> Export CSV</button>
                </div>
            </form>
        </div>

        <div class="report-header">
            <h1>CARWASH MANAGEMENT SYSTEM</h1>
            <p>Daily Vehicle Service Report</p>
            <p><strong><?php echo date('F d, Y', strtotime($reportDate)); ?></strong></p>
        </div>

        <div class="stats-grid">
            <div class="stat-card"><div class="stat-number"><?php echo $totalBookings; ?></div><div class="stat-label">Total Bookings</div></div>
            <div class="stat-card" style="border-top-color: #28a745;"><div class="stat-number"><?php echo $completedBookings; ?></div><div class="stat-label">Completed</div></div>
            <div class="stat-card" style="border-top-color: #ffc107;"><div class="stat-number"><?php echo $pendingBookings; ?></div><div class="stat-label">Pending</div></div>
            <div class="stat-card" style="border-top-color: #17a2b8;"><div class="stat-number"><?php echo formatCurrency($totalRevenue); ?></div><div class="stat-label">Total Revenue</div></div>
            <div class="stat-card" style="border-top-color: #28a745;"><div class="stat-number"><?php echo formatCurrency($paidAmount); ?></div><div class="stat-label">Amount Paid</div></div>
            <div class="stat-card"><div class="stat-number"><?php echo formatCurrency($unpaidAmount); ?></div><div class="stat-label">Outstanding</div></div>
        </div>

        <div class="table-container">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-list"></i> Vehicles Serviced on <?php echo date('F d, Y', strtotime($reportDate)); ?></h3>

            <?php if (!empty($dailyBookings)): ?>
            <div class="table-responsive">
                <table class="table table-hover" id="reportTable">
                    <thead>
                        <tr>
                            <th>ID</th><th>Plate #</th><th>Driver</th><th>Customer</th><th>Service</th><th>Time</th><th>Amount (RWF)</th><th>Status</th><th>Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dailyBookings as $booking): ?>
                        <tr>
                            <td><strong>#<?php echo $booking['BookingID']; ?></strong></td>
                            <td><strong style="color: #667eea;"><?php echo sanitize($booking['PlateNumber']); ?></strong></td>
                            <td><?php echo sanitize($booking['DriverName']); ?></td>
                            <td><?php echo sanitize($booking['FirstName'] . ' ' . $booking['LastName']); ?></td>
                            <td><?php echo sanitize($booking['ServiceName']); ?></td>
                            <td><?php echo date('h:i A', strtotime($booking['BookingDate'])); ?></td>
                            <td><?php echo formatCurrency($booking['TotalAmount']); ?></td>
                            <td><span class="badge <?php echo $booking['Status'] === 'Completed' ? 'status-completed' : 'status-pending'; ?>"><?php echo $booking['Status']; ?></span></td>
                            <td><span class="badge <?php echo $booking['PaymentStatus'] === 'Paid' ? 'status-paid' : 'status-unpaid'; ?>"><?php echo $booking['PaymentStatus']; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="summary-section">
                <h4>Daily Summary Report</h4>
                <div class="summary-row">
                    <div>
                        <div class="summary-item"><strong>Total Vehicles:</strong><span><?php echo $totalBookings; ?></span></div>
                        <div class="summary-item"><strong>Completed:</strong><span><?php echo $completedBookings; ?></span></div>
                        <div class="summary-item"><strong>Pending:</strong><span><?php echo $pendingBookings; ?></span></div>
                    </div>
                    <div>
                        <div class="summary-item"><strong>Total Revenue:</strong><span><?php echo formatCurrency($totalRevenue); ?></span></div>
                        <div class="summary-item"><strong>Collected:</strong><span><?php echo formatCurrency($paidAmount); ?></span></div>
                        <div class="summary-item"><strong>Outstanding:</strong><span><?php echo formatCurrency($unpaidAmount); ?></span></div>
                    </div>
                </div>
                <div style="margin-top: 20px; padding-top: 20px; border-top: 2px solid #ddd;">
                    <p style="color: #666;"><strong>Report Generated:</strong> <?php echo date('F d, Y - h:i A'); ?></p>
                </div>
            </div>
            <?php else: ?>
            <div class="no-data">
                <h4>No Car Wash Records Found</h4>
                <p>No vehicles were serviced on <?php echo date('F d, Y', strtotime($reportDate)); ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        function exportToCSV() {
            var table = document.getElementById("reportTable");
            if (!table) return;
            var csv = [];
            var rows = table.querySelectorAll("tr");
            for (var i = 0; i < rows.length; i++) {
                var row = [], cols = rows[i].querySelectorAll("td, th");
                for (var j = 0; j < cols.length; j++) {
                    row.push(cols[j].innerText);
                }
                csv.push(row.join(","));
            }
            var csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
            var downloadLink = document.createElement("a");
            downloadLink.href = URL.createObjectURL(csvFile);
            downloadLink.download = "daily_report_<?php echo $reportDate; ?>.csv";
            document.body.appendChild(downloadLink);
            downloadLink.click();
        }
    </script>
</body>
</html>
