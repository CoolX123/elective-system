<?php
session_name('admin_session');
session_start();

// Destroy all session data
session_destroy();

// Redirect to login page
header("Location: ../../admin/login.php");
exit;
?>
