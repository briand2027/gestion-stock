<?php
require_once 'config/config.php';
require_once 'includes/functions.php';

// Rediriger vers le tableau de bord si connecté, sinon vers la page de connexion
if (isLoggedIn()) {
    redirect('dashboard.php');
} else {
    redirect('auth/login.php');
}
?>
