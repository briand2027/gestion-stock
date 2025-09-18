<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect(base_url('auth/login.php'));
}

$page_title = 'Détails du Fournisseur';

// Vérifier si l'ID est fourni
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlashMessage('Fournisseur non trouvé.', 'danger');
    redirect(base_url('suppliers/index.php'));
}

$supplier_id = $_GET['id'];

// Récupérer les informations du fournisseur
try {
    $stmt = $conn->prepare("SELECT * FROM suppliers WHERE id = ?");
    $stmt->execute([$supplier_id]);
    $supplier = $stmt->fetch();
    
    if (!$supplier) {
        setFlashMessage('Fournisseur non trouvé.', 'danger');
        redirect(base_url('suppliers/index.php'));
    }
} catch (PDOException $e) {
    setFlashMessage('Erreur lors de la récupération du fournisseur.', 'danger');
    redirect(base_url('suppliers/index.php'));
}

// Récupérer les commandes liées à ce fournisseur
try {
    $stmt = $conn->prepare("SELECT * FROM orders WHERE supplier_id = ? ORDER BY created_at DESC LIMIT 10");
    $stmt->execute([$supplier_id]);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    $orders = [];
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Détails du Fournisseur</h1>
        <div class="btn-group">
            <a href="edit.php?id=<?php echo $supplier['id']; ?>" class="btn btn-primary">
                <i class="fas fa-edit me-2"></i>Modifier
            </a>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Retour
            </a>
        </div>
    </div>
    
    <?php displayFlashMessage(); ?>
    
    <div class="row">
        <div class="col-md-8">
            <!-- Informations générales -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informations générales</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Nom:</strong><br>
                            <?php echo htmlspecialchars($supplier['name']); ?></p>
                            
                            <p><strong>Personne de contact:</strong><br>
                            <?php echo htmlspecialchars($supplier['contact_person'] ?? 'Non renseigné'); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Email:</strong><br>
                            <?php if (!empty($supplier['email'])): ?>
                                <a href="mailto:<?php echo htmlspecialchars($supplier['email']); ?>">
                                    <?php echo htmlspecialchars($supplier['email']); ?>
                                </a>
                            <?php else: ?>
                                Non renseigné
                            <?php endif; ?></p>
                            
                            <p><strong>Téléphone:</strong><br>
                            <?php if (!empty($supplier['phone'])): ?>
                                <a href="tel:<?php echo htmlspecialchars($supplier['phone']); ?>">
                                    <?php echo htmlspecialchars($supplier['phone']); ?>
                                </a>
                            <?php else: ?>
                                Non renseigné
                            <?php endif; ?></p>
                        </div>
                    </div>
                    
                    <p><strong>Adresse:</strong><br>
                    <?php echo nl2br(htmlspecialchars($supplier['address'] ?: 'Non renseignée')); ?></p>
                </div>
            </div>
            
            <!-- Commandes récentes -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Commandes récentes</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($orders)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Aucune commande trouvée pour ce fournisseur</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Référence</th>
                                        <th>Statut</th>
                                        <th>Montant</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td>
                                                <code><?php echo htmlspecialchars($order['reference']); ?></code>
                                            </td>
                                            <td>
                                                <?php
                                                $status_class = [
                                                    'pending' => 'bg-warning',
                                                    'confirmed' => 'bg-info',
                                                    'delivered' => 'bg-success',
                                                    'cancelled' => 'bg-danger'
                                                ];
                                                $status_text = [
                                                    'pending' => 'En attente',
                                                    'confirmed' => 'Confirmée',
                                                    'delivered' => 'Livrée',
                                                    'cancelled' => 'Annulée'
                                                ];
                                                ?>
                                                <span class="badge <?php echo $status_class[$order['status']]; ?>">
                                                    <?php echo $status_text[$order['status']]; ?>
                                                </span>
                                            </td>
                                            <td><?php echo formatPrice($order['total_amount']); ?></td>
                                            <td><?php echo formatDate($order['created_at']); ?></td>
                                            <td>
                                                <a href="../orders/view.php?id=<?php echo $order['id']; ?>" 
                                                   class="btn btn-sm btn-outline-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Statistiques -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Statistiques</h5>
                </div>
                <div class="card-body">
                    <?php
                    // Calculer les statistiques
                    $stmt = $conn->prepare("SELECT COUNT(*) as total_orders, SUM(total_amount) as total_amount FROM orders WHERE supplier_id = ?");
                    $stmt->execute([$supplier_id]);
                    $stats = $stmt->fetch();
                    ?>
                    
                    <div class="text-center mb-3">
                        <h3 class="text-primary"><?php echo $stats['total_orders']; ?></h3>
                        <p class="text-muted mb-0">Commandes totales</p>
                    </div>
                    
                    <div class="text-center">
                        <h3 class="text-success"><?php echo formatPrice($stats['total_amount'] ?: 0); ?></h3>
                        <p class="text-muted mb-0">Montant total</p>
                    </div>
                </div>
            </div>
            
            <!-- Informations système -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informations système</h5>
                </div>
                <div class="card-body">
                    <p><strong>ID:</strong> <?php echo $supplier['id']; ?></p>
                    <p><strong>Créé le:</strong><br>
                    <?php echo formatDate($supplier['created_at']); ?></p>
                    
                    <?php if ($supplier['updated_at'] != $supplier['created_at']): ?>
                    <p><strong>Modifié le:</strong><br>
                    <?php echo formatDate($supplier['updated_at']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
