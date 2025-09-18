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

// Empêcher la suppression de son propre compte
if ($user_id == $_SESSION['user_id']) {
    setFlashMessage('Vous ne pouvez pas supprimer votre propre compte.', 'danger');
    redirect('users.php');
}

// Vérifier si l'utilisateur existe
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    setFlashMessage('Utilisateur non trouvé.', 'danger');
    redirect('users.php');
}

try {
    // Vérifier s'il y a des dépendances (mouvements de stock)
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM stock_movements WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $stock_movements_count = $stmt->fetch()['count'];
    
    if ($stock_movements_count > 0) {
        setFlashMessage(
            'Impossible de supprimer l\'utilisateur "' . htmlspecialchars($user['username']) . 
            '" car il a ' . $stock_movements_count . ' mouvement(s) de stock associé(s). ' .
            'Vous pouvez désactiver le compte à la place.',
            'warning'
        );
        redirect('users.php');
        exit;
    }
    
    // Supprimer l'utilisateur s'il n'y a pas de dépendances
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    
    if ($stmt->rowCount() > 0) {
        setFlashMessage(
            'L\'utilisateur "' . htmlspecialchars($user['username']) . '" a été supprimé avec succès!',
            'success'
        );
    } else {
        setFlashMessage('Aucun utilisateur n\'a été supprimé.', 'warning');
    }
    
} catch (PDOException $e) {
    // Gestion d'erreur plus détaillée
    $error_message = 'Erreur lors de la suppression de l\'utilisateur';
    
    // Vérifier le type d'erreur
    if (strpos($e->getMessage(), '1451') !== false || strpos($e->getMessage(), 'foreign key constraint') !== false) {
        $error_message = 'Impossible de supprimer l\'utilisateur car il a des données associées dans le système. Vous pouvez désactiver le compte à la place.';
    } elseif (strpos($e->getMessage(), '1062') !== false) {
        $error_message = 'Erreur de contrainte d\'unicité lors de la suppression.';
    } else {
        $error_message .= ': ' . $e->getMessage();
    }
    
    setFlashMessage($error_message, 'danger');
} catch (Exception $e) {
    setFlashMessage('Erreur inattendue lors de la suppression: ' . $e->getMessage(), 'danger');
}

redirect('users.php');
