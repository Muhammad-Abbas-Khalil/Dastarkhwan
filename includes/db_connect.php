<?php
// ============================================
//  DASTARKHWAN - Database Connection
//  File: includes/db_connect.php
//  Include this at the top of every PHP page
//  that needs database access.
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Default XAMPP username
define('DB_PASS', '');           // Default XAMPP password (empty)
define('DB_NAME', 'dastarkhwan');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Stop everything if connection fails
if (!$conn) {
    die("
        <div style='font-family:sans-serif; background:#fee; border:1px solid red;
                    padding:20px; margin:20px; border-radius:8px;'>
            <h3 style='color:red;'>&#9888; Database Connection Failed</h3>
            <p><strong>Error:</strong> " . mysqli_connect_error() . "</p>
            <p>Make sure MySQL is running in XAMPP Control Panel.</p>
        </div>
    ");
}

// Set character encoding to UTF-8 (handles Urdu text if needed)
mysqli_set_charset($conn, 'utf8mb4');
?>