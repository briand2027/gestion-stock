<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

// Vérifier si l'ID est fourni
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlashMessage('ID de produit invalide.', 'danger');
    redirect('index.php');
}

$product_id = $_GET['id'];

// Récupérer le produit avec ses détails
try {
    $stmt = $conn->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.id = ?
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        setFlashMessage('Produit non trouvé.', 'danger');
        redirect('index.php');
    }
} catch (PDOException $e) {
    setFlashMessage('Erreur lors de la récupération du produit.', 'danger');
    redirect('index.php');
}

// Récupérer l'historique complet des mouvements
$stmt = $conn->prepare("
    SELECT sm.*, u.username
    FROM stock_movements sm
    JOIN users u ON sm.user_id = u.id
    WHERE sm.product_id = ?
    ORDER BY sm.created_at DESC
");
$stmt->execute([$product_id]);
$movements = $stmt->fetchAll();

$page_title = 'Détails du Produit: ' . $product['name'];

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Détails du Produit</h1>
        <div class="btn-group">
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Retour
            </a>
            <?php if (hasRole('admin') || hasRole('manager')): ?>
                <a href="edit.php?id=<?php echo $product_id; ?>" class="btn btn-primary">
                    <i class="fas fa-edit me-2"></i>Modifier
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <!-- Informations principales -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Informations du produit
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Référence:</th>
                                    <td><code><?php echo htmlspecialchars($product['reference']); ?></code></td>
                                </tr>
                                <tr>
                                    <th>Nom:</th>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Catégorie:</th>
                                    <td>
                                        <span class="badge bg-secondary">
                                            <?php echo htmlspecialchars($product['category_name']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Prix unitaire:</th>
                                    <td><?php echo formatPrice($product['unit_price']); ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Stock actuel:</th>
                                    <td>
                                        <?php
                                        $stock_status = '';
                                        if ($product['quantity'] <= $product['min_quantity']) {
                                            $stock_status = 'bg-danger';
                                        } elseif ($product['quantity'] <= $product['min_quantity'] * 1.5) {
                                            $stock_status = 'bg-warning';
                                        } else {
                                            $stock_status = 'bg-success';
                                        }
                                        ?>
                                        <span class="badge <?php echo $stock_status; ?>">
                                            <?php echo $product['quantity']; ?> unités
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Stock minimum:</th>
                                    <td><?php echo $product['min_quantity']; ?> unités</td>
                                </tr>
                                <tr>
                                    <th>Valeur du stock:</th>
                                    <td><?php echo formatPrice($product['quantity'] * $product['unit_price']); ?></td>
                                </tr>
                                <tr>
                                    <th>Dernière mise à jour:</th>
                                    <td><?php echo formatDate($product['updated_at']); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <?php if (!empty($product['description'])): ?>
                        <div class="mt-3">
                            <h6>Description:</h6>
                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Historique des mouvements -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-history me-2"></i>
                        Historique des mouvements
                    </h5>
                    <a href="../stock/add.php?product_id=<?php echo $product_id; ?>" 
                       class="btn btn-sm btn-primary">
                        <i class="fas fa-plus-circle me-2"></i>
                        Nouveau mouvement
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($movements)): ?>
                        <p class="text-muted mb-0">Aucun mouvement enregistré pour ce produit.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover data-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Quantité</th>
                                        <th>Référence</th>
                                        <th>Notes</th>
                                        <th>Utilisateur</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($movements as $movement): ?>
                                        <tr>
                                            <td><?php echo formatDate($movement['created_at']); ?></td>
                                            <td>
                                                <?php if ($movement['type'] === 'in'): ?>
                                                    <span class="badge bg-success">Entrée</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Sortie</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo $movement['quantity']; ?></strong>
                                            </td>
                                            <td>
                                                <?php if ($movement['reference_document']): ?>
                                                    <code><?php echo htmlspecialchars($movement['reference_document']); ?></code>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($movement['notes']): ?>
                                                    <?php echo htmlspecialchars($movement['notes']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($movement['username']); ?></td>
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
            <!-- Graphique d'évolution du stock -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-line me-2"></i>
                        Évolution du stock
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="stockChart" height="300"></canvas>
                </div>
            </div>

            <!-- Actions rapides -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-bolt me-2"></i>
                        Actions rapides
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="../stock/add.php?product_id=<?php echo $product_id; ?>&type=in" 
                           class="btn btn-success">
                            <i class="fas fa-plus-circle me-2"></i>
                            Entrée de stock
                        </a>
                        <a href="../stock/add.php?product_id=<?php echo $product_id; ?>&type=out" 
                           class="btn btn-danger">
                            <i class="fas fa-minus-circle me-2"></i>
                            Sortie de stock
                        </a>
                        <?php if (hasRole('admin') || hasRole('manager')): ?>
                            <a href="edit.php?id=<?php echo $product_id; ?>" 
                               class="btn btn-primary">
                                <i class="fas fa-edit me-2"></i>
                                Modifier le produit
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Préparer les données pour le graphique
$dates = [];
$quantities = [];
$currentQty = $product['quantity'];

// Parcourir les mouvements en ordre chronologique inverse pour reconstituer l'historique
foreach (array_reverse($movements) as $movement) {
    $date = date('d/m', strtotime($movement['created_at']));
    $qty = $movement['type'] === 'in' ? -$movement['quantity'] : $movement['quantity'];
    $previousQty = $currentQty - $qty;
    
    $dates[] = $date;
    $quantities[] = $previousQty;
    $currentQty = $previousQty;
}

// Ajouter le point actuel
$dates[] = 'Actuel';
$quantities[] = $product['quantity'];

// Inverser les tableaux pour avoir l'ordre chronologique
$dates = array_reverse($dates);
$quantities = array_reverse($quantities);

$custom_js = "
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('stockChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: " . json_encode($dates) . ",
            datasets: [{
                label: 'Niveau de stock',
                data: " . json_encode($quantities) . ",
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        drawBorder: false
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>";

include '../includes/footer.php';
?>
