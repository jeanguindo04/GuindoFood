<?php
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING);
    
    if (!empty($name) && !empty($email) && !empty($message)) {
        // Here you would typically send an email or save to database
        // For now, we'll just redirect back with a success message
        header("Location: ../contact.php?status=success");
        exit();
    } else {
        header("Location: ../contact.php?status=error");
        exit();
    }
} else {
    header("Location: ../contact.php");
    exit();
}
