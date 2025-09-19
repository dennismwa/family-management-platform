<?php
require_once 'config/config.php';

// Perform logout
Auth::logout();

// Redirect to home page with success message
header('Location: /?logged_out=1');
exit();
?>