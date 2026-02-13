<?php
session_start();
require_once 'config/admin_auth.php';

// Déconnecter l'administrateur
logout_admin();

// Si la fonction logout_admin n'a pas redirigé
header('Location: login.php');
exit();
