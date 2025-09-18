<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté et admin
if (!isLoggedIn() || !hasRole('admin')) {
    setFlashMessage('Accès refusé. Permissions insuffisantes.', 'danger');
    redirect(base_url('dashboard.php'));
}

// Récupérer l'ID de l'utilisateur
$user_id = $_GET['id'] ?? null;
if (!$user_id) {
    setFlashMessage('ID utilisateur non spécifié.', 'danger');
    redirect('users.php');
}

// Empêcher la désactivation de son propre compte
if ($user_id == $_SESSION['user_id']) {
    setFlashMessage('Vous ne pouvez pas désactiver votre propre compte.', 'danger');
    redirect('users.php');
}

// Récupérer le statut actuel de l'utilisateur
$stmt = $conn->prepare("SELECT status FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    setFlashMessage('Utilisateur non trouvé.', 'danger');
    redirect('users.php');
}

try {
    // Inverser le statut
    $new_status = $user['status'] ? 0 : 1;
    
    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $user_id]);
    
    setFlashMessage(
        'Le compte utilisateur a été ' . ($new_status ? 'activé' : 'désactivé') . ' avec succès!',
        'success'
    );
} catch (PDOException $e) {
    setFlashMessage('Erreur lors de la modification du statut.', 'danger');
}

redirect('users.php');
