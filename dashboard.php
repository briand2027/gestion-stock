<?php
require_once 'config/config.php';
require_once 'includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$page_title = 'Tableau de bord';

// Récupérer les statistiques
$stats = getDashboardStats();

// Récupérer les produits en stock faible
$lowStockProducts = getLowStockProducts();

// Récupérer les derniers mouvements de stock
$stmt = $conn->query("
    SELECT sm.*, p.name as product_name, u.username 
    FROM stock_movements sm
    JOIN products p ON sm.product_id = p.id
    JOIN users u ON sm.user_id = u.id
    ORDER BY sm.created_at DESC
    LIMIT 5
");
$recentMovements = $stmt->fetchAll();

// Récupérer les dernières factures
$stmt = $conn->query("
    SELECT i.*, c.name as customer_name 
    FROM invoices i
    JOIN customers c ON i.customer_id = c.id
    ORDER BY i.created_at DESC
    LIMIT 5
");
$recentInvoices = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="row g-4">
    <!-- Statistiques -->
    <div class="col-md-3">
        <div class="stats-card">
            <div class="stats-icon bg-primary bg-opacity-10 text-primary mb-3">
                <i class="fas fa-box"></i>
            </div>
            <h3 class="fs-2 fw-bold mb-1"><?php echo $stats['total_products']; ?></h3>
            <p class="text-secondary mb-0">Produits</p>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stats-card">
            <div class="stats-icon bg-warning bg-opacity-10 text-warning mb-3">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3 class="fs-2 fw-bold mb-1"><?php echo $stats['low_stock']; ?></h3>
            <p class="text-secondary mb-0">Stocks faibles</p>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stats-card">
            <div class="stats-icon bg-success bg-opacity-10 text-success mb-3">
                <i class="fas fa-truck"></i>
            </div>
            <h3 class="fs-2 fw-bold mb-1"><?php echo $stats['total_suppliers']; ?></h3>
            <p class="text-secondary mb-0">Fournisseurs</p>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stats-card">
            <div class="stats-icon bg-info bg-opacity-10 text-info mb-3">
                <i class="fas fa-users"></i>
            </div>
            <h3 class="fs-2 fw-bold mb-1"><?php echo $stats['total_customers']; ?></h3>
            <p class="text-secondary mb-0">Clients</p>
        </div>
    </div>

    <!-- Alertes de stock -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-exclamation-circle text-warning me-2"></i>
                    Alertes de stock
                </h5>
                <a href="products/index.php?filter=low_stock" class="btn btn-sm btn-outline-primary">
                    Voir tout
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Stock actuel</th>
                                <th>Stock minimum</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lowStockProducts)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-3">Aucune alerte de stock</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($lowStockProducts as $product): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                                        <td>
                                            <span class="badge bg-danger">
                                                <?php echo $product['quantity']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $product['min_quantity']; ?></td>
                                        <td>
                                            <a href="stock/add.php?product_id=<?php echo $product['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-plus-circle"></i> Ajouter
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Derniers mouvements -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-history text-info me-2"></i>
                    Derniers mouvements
                </h5>
                <a href="stock/index.php" class="btn btn-sm btn-outline-primary">
                    Voir tout
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Produit</th>
                                <th>Type</th>
                                <th>Quantité</th>
                                <th>Utilisateur</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentMovements)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-3">Aucun mouvement récent</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentMovements as $movement): ?>
                                    <tr>
                                        <td><?php echo formatDate($movement['created_at']); ?></td>
                                        <td><?php echo htmlspecialchars($movement['product_name']); ?></td>
                                        <td>
                                            <?php if ($movement['type'] === 'in'): ?>
                                                <span class="badge bg-success">Entrée</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Sortie</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $movement['quantity']; ?></td>
                                        <td><?php echo htmlspecialchars($movement['username']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Graphique des mouvements -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-line text-primary me-2"></i>
                    Mouvements de stock sur les 7 derniers jours
                </h5>
            </div>
            <div class="card-body">
                <canvas id="stockMovementsChart" height="100"></canvas>
            </div>
        </div>
    </div>
</div>

<?php
// Données pour le graphique
$stmt = $conn->query("
    SELECT 
        DATE(created_at) as date,
        type,
        SUM(quantity) as total
    FROM stock_movements
    WHERE created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY)
    GROUP BY DATE(created_at), type
    ORDER BY date
");
$chartData = $stmt->fetchAll();

$dates = [];
$entriesData = [];
$exitsData = [];

foreach ($chartData as $data) {
    $date = date('d/m', strtotime($data['date']));
    if (!in_array($date, $dates)) {
        $dates[] = $date;
    }
    if ($data['type'] === 'in') {
        $entriesData[$date] = $data['total'];
    } else {
        $exitsData[$date] = $data['total'];
    }
}

// Remplir les données manquantes avec des zéros
foreach ($dates as $date) {
    if (!isset($entriesData[$date])) $entriesData[$date] = 0;
    if (!isset($exitsData[$date])) $exitsData[$date] = 0;
}

$custom_js = "
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('stockMovementsChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: " . json_encode(array_values($dates)) . ",
            datasets: [{
                label: 'Entrées',
                data: " . json_encode(array_values($entriesData)) . ",
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4,
                fill: true
            },
            {
                label: 'Sorties',
                data: " . json_encode(array_values($exitsData)) . ",
                borderColor: '#ef4444',
                backgroundColor: 'rgba(239, 68, 68, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top',
                },
                title: {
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

include 'includes/footer.php';
?>
