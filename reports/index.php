<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect(base_url('auth/login.php'));
}

// Vérifier les permissions
if (!hasRole('admin') && !hasRole('manager')) {
    setFlashMessage('Accès refusé. Permissions insuffisantes.', 'danger');
    redirect(base_url('dashboard.php'));
}

$page_title = 'Rapports';

// Obtenir les statistiques
$stats = getDashboardStats();

// Obtenir les produits en stock faible
$lowStockProducts = getLowStockProducts();

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Rapports</h1>
        <div class="btn-group">
            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                <i class="fas fa-download me-2"></i>Exporter
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="export.php?type=stock"><i class="fas fa-boxes me-2"></i>État du stock</a></li>
                <li><a class="dropdown-item" href="export.php?type=movements"><i class="fas fa-exchange-alt me-2"></i>Mouvements</a></li>
                <li><a class="dropdown-item" href="export.php?type=sales"><i class="fas fa-chart-line me-2"></i>Ventes</a></li>
            </ul>
        </div>
    </div>

    <!-- Statistiques -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stats-icon bg-primary bg-opacity-10 text-primary">
                    <i class="fas fa-box"></i>
                </div>
                <h3 class="h2 mb-2"><?php echo $stats['total_products']; ?></h3>
                <p class="text-muted mb-0">Produits</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stats-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h3 class="h2 mb-2"><?php echo $stats['low_stock']; ?></h3>
                <p class="text-muted mb-0">Stock Faible</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stats-icon bg-info bg-opacity-10 text-info">
                    <i class="fas fa-truck"></i>
                </div>
                <h3 class="h2 mb-2"><?php echo $stats['total_suppliers']; ?></h3>
                <p class="text-muted mb-0">Fournisseurs</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stats-icon bg-success bg-opacity-10 text-success">
                    <i class="fas fa-users"></i>
                </div>
                <h3 class="h2 mb-2"><?php echo $stats['total_customers']; ?></h3>
                <p class="text-muted mb-0">Clients</p>
            </div>
        </div>
    </div>

    <!-- Alertes Stock -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                Alertes de Stock Faible
            </h5>
        </div>
        <div class="card-body">
            <?php if (empty($lowStockProducts)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                    <p class="text-muted">Aucun produit en stock faible</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Référence</th>
                                <th>Produit</th>
                                <th>Catégorie</th>
                                <th>Stock Actuel</th>
                                <th>Stock Minimum</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowStockProducts as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['reference']); ?></td>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                    <td>
                                        <span class="badge bg-danger"><?php echo $product['quantity']; ?></span>
                                    </td>
                                    <td><?php echo $product['min_quantity']; ?></td>
                                    <td>
                                        <a href="../stock/add.php?product_id=<?php echo $product['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-plus me-1"></i>Ajouter du stock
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

<?php include '../includes/footer.php'; ?>
