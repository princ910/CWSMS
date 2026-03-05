<?php
// Inventory Page - COMPLETE FIXED VERSION
session_start();

require_once 'config.php';
requireLogin();

try {
    $conn = getConnection();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'create') {
                $itemName = sanitize($_POST['itemName'] ?? '');
                $itemDescription = sanitize($_POST['itemDescription'] ?? '');
                $quantity = intval($_POST['quantity'] ?? 0);
                $unit = sanitize($_POST['unit'] ?? '');
                $reorderLevel = intval($_POST['reorderLevel'] ?? 0);
                $price = floatval($_POST['price'] ?? 0);
                
                $stmt = $conn->prepare("
                    INSERT INTO Inventory (ItemName, ItemDescription, Quantity, Unit, ReorderLevel, Price, LastRestockDate)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                
                if ($stmt->execute([$itemName, $itemDescription, $quantity, $unit, $reorderLevel, $price])) {
                    showSuccess('Inventory item added successfully!');
                }
            } elseif ($_POST['action'] === 'delete') {
                $inventoryID = $_POST['inventoryID'] ?? '';
                $stmt = $conn->prepare("DELETE FROM Inventory WHERE InventoryID = ?");
                if ($stmt->execute([$inventoryID])) {
                    showSuccess('Inventory item deleted successfully!');
                }
            }
        }
    }
    
    $inventoryStmt = $conn->query("SELECT * FROM Inventory ORDER BY ItemName");
    $inventory = $inventoryStmt->fetchAll();
    
    $lowStockStmt = $conn->query("
        SELECT * FROM Inventory 
        WHERE Quantity <= ReorderLevel AND Status = 'Active'
        ORDER BY Quantity ASC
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
    <title>Inventory - Carwash Management System</title>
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
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 0.85em; font-weight: 500; }
        .status-in-stock { background: #d4edda; color: #155724; }
        .status-low-stock { background: #f8d7da; color: #721c24; }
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
            <h2><i class="fas fa-boxes"></i> Manage Inventory</h2>
        </div>

        <?php displayAlerts(); ?>

        <div class="card">
            <div class="card-header"><i class="fas fa-plus-circle"></i> Add New Item</div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create">
                    <div class="form-group">
                        <label for="itemName" class="form-label">Item Name</label>
                        <input type="text" class="form-control" id="itemName" name="itemName" required>
                    </div>
                    <div class="form-group">
                        <label for="itemDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="itemDescription" name="itemDescription" rows="2"></textarea>
                    </div>
                    <div class="row-form">
                        <div class="form-group">
                            <label for="quantity" class="form-label">Quantity</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" required>
                        </div>
                        <div class="form-group">
                            <label for="unit" class="form-label">Unit</label>
                            <input type="text" class="form-control" id="unit" name="unit" placeholder="e.g., Bottles, Pieces" required>
                        </div>
                    </div>
                    <div class="row-form">
                        <div class="form-group">
                            <label for="reorderLevel" class="form-label">Reorder Level</label>
                            <input type="number" class="form-control" id="reorderLevel" name="reorderLevel" required>
                        </div>
                        <div class="form-group">
                            <label for="price" class="form-label">Price ($)</label>
                            <input type="number" class="form-control" id="price" name="price" step="0.01" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Item</button>
                </form>
            </div>
        </div>

        <?php if (!empty($lowStockItems)): ?>
        <div class="alert alert-warning" role="alert">
            <i class="fas fa-exclamation-triangle"></i> <strong>Low Stock Alert!</strong> 
            <?php echo count($lowStockItems); ?> item(s) are below reorder level.
        </div>
        <?php endif; ?>

        <div class="table-container">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-list"></i> All Inventory Items</h3>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Item Name</th>
                            <th>Quantity</th>
                            <th>Unit</th>
                            <th>Reorder Level</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($inventory)): ?>
                            <?php foreach ($inventory as $item): ?>
                            <?php $isLowStock = ($item['Quantity'] <= $item['ReorderLevel']); ?>
                            <tr <?php echo $isLowStock ? 'style="background-color: #fff3cd;"' : ''; ?>>
                                <td><strong>#<?php echo $item['InventoryID']; ?></strong></td>
                                <td><?php echo sanitize($item['ItemName']); ?></td>
                                <td><?php echo $item['Quantity']; ?></td>
                                <td><?php echo sanitize($item['Unit']); ?></td>
                                <td><?php echo $item['ReorderLevel']; ?></td>
                                <td><?php echo formatCurrency($item['Price']); ?></td>
                                <td>
                                    <?php if ($isLowStock): ?>
                                        <span class="badge status-low-stock"><i class="fas fa-exclamation"></i> Low Stock</span>
                                    <?php else: ?>
                                        <span class="badge status-in-stock">In Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="inventoryID" value="<?php echo $item['InventoryID']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">No inventory items found</td>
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
