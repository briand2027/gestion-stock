<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Détruire la session
session_destroy();

// Rediriger vers la page de connexion
setFlashMessage('Vous avez été déconnecté avec succès.', 'success');
redirect('login.php');
?>
