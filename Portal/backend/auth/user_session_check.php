<?php
// This file checks if user is logged in
// Include this in any user-only pages

session_name('user_session');
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}
?>
