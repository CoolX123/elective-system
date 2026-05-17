<?php
// This file checks if admin is logged in
// Include this in any admin-only pages

session_name('admin_session');
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}
?>
