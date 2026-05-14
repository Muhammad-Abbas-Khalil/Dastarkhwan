<?php
// ============================================
//  DASTARKHWAN - Logout
//  File: auth/logout.php
// ============================================
session_start();
session_unset();
session_destroy();
header('Location: /dastarkhwan/auth/login.php');
exit;
?>
