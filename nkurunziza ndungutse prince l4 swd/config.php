<?php
// Database Configuration File - MySQL/MariaDB Version
// config_mysql.php
// ⚠️ IMPORTANT: Do NOT call session_start() here!
// Each PHP file should call it at the very top, before any output

// MySQL Configuration
$serverName = "localhost";
$database = "CarwashDB_PHP";
$username = "root";  // Change to your MySQL username
$password = "";      // Change to your MySQL password (empty for local dev)

// Create connection using PDO
try {
    $conn = new PDO(
        "mysql:host=$serverName;dbname=$database;charset=utf8mb4",
        $username,
        $password,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        )
    );
} catch(PDOException $e) {
    die("Connection Error: " . $e->getMessage());
}

// Define roles
define('ROLE_ADMIN', 'admin');
define('ROLE_STAFF', 'staff');

// Define session timeout (30 minutes)
$session_timeout = 1800;

// Check session timeout (only if session is active)
if (isset($_SESSION) && !empty($_SESSION)) {
    if (isset($_SESSION['last_activity'])) {
        if (time() - $_SESSION['last_activity'] > $session_timeout) {
            session_destroy();
            header("Location: login.php?msg=Session expired. Please login again.");
            exit();
        }
    }
    $_SESSION['last_activity'] = time();
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['UserID']) && !empty($_SESSION['UserID']);
}

// Function to check user role
function hasRole($role) {
    return isset($_SESSION['Role']) && $_SESSION['Role'] === $role;
}

// Function to redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Function to get database connection
function getConnection() {
    global $conn;
    return $conn;
}

// Function to escape string for security
function sanitize($input) {
    return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
}

// Function to format currency (RWANDAN FRANCS - RWF)
function formatCurrency($amount) {
    return "FRw " . number_format($amount, 2);
}

// Function to format date
function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

// Function to format datetime
function formatDateTime($datetime) {
    return date('M d, Y h:i A', strtotime($datetime));
}

// Success message function
function showSuccess($message) {
    $_SESSION['success'] = $message;
}

// Error message function
function showError($message) {
    $_SESSION['error'] = $message;
}

// Display alerts
function displayAlerts() {
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success" role="alert">' . $_SESSION['success'] . '</div>';
        unset($_SESSION['success']);
    }
    if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-danger" role="alert">' . $_SESSION['error'] . '</div>';
        unset($_SESSION['error']);
    }
}
?>
