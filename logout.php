<?php
require_once 'includes/functions.php';

// Destroy all session data
session_destroy();

// Redirect to home page
redirect('index.php');
?>
