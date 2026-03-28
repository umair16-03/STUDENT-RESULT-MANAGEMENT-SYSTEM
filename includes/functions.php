<?php
// Common functions for SRMS

// Start session
session_start();

// Redirect function
function redirect($url) {
    header("Location: $url");
    exit();
}

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Check if student is logged in
function isStudentLoggedIn() {
    return isset($_SESSION['student_id']);
}

// Admin login check
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        redirect('admin_login.php');
    }
}

// Student login check
function requireStudentLogin() {
    if (!isStudentLoggedIn()) {
        redirect('student_login.php');
    }
}

// Calculate grade based on percentage
function calculateGrade($percentage) {
    if ($percentage >= 90) return 'A+';
    if ($percentage >= 80) return 'A';
    if ($percentage >= 70) return 'B';
    if ($percentage >= 60) return 'C';
    if ($percentage >= 50) return 'D';
    return 'Fail';
}

// Clean input data
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Display success message
function displaySuccess($message) {
    return "<div class='alert alert-success'>$message</div>";
}

// Display error message
function displayError($message) {
    return "<div class='alert alert-danger'>$message</div>";
}

// Format date
function formatDate($date) {
    return date('d M Y', strtotime($date));
}
?>
