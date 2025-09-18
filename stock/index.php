<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$page_title = 'Mouvements de Stock';

// Filtres
$product_filter = $_GET['product'] ?? '';
$type_filter = $_GET['type'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Construction de la requête avec filtres
$where_conditions = [];
$params = [];

if (!empty($product_filter) && is_numeric($product_filter)) {
    $where_conditions[] = "sm.product_id = ?";
    $params[] = $product_filter;
}

if (!empty($type_filter) && in_array($type_filter, ['in', 'out'])) {
    $where_conditions[] = "sm.type = ?";
    $params[] = $type_filter;
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(sm.created_at) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(sm.created_at) <= ?";
    $params[] = $date_to;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Récupérer tous les mouvements avec filtres
try {
    $sql = "
        SELECT 
            sm.*,
            p.name as product_name,
            p.reference as product_reference,
            u.username,
            c.name as category_name
        FROM stock_movements sm
        JOIN products p ON sm.product_id = p.id
        JOIN users u ON sm.user_id = u.id
        JOIN categories c ON p.category_id = c.id
        $where_clause
        ORDER BY sm.created_at DESC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $movements = $stmt->fetchAll();
} catch (PDOException $e) {
    setFlashMessage('Erreur lors de la récupération des mouvements.', 'danger');
    $movements = [];
}

// Récupérer tous les produits pour le filtre
$stmt = $conn->query("SELECT id, name, reference FROM products ORDER BY name ASC");
$products = $stmt->fetchAll();

// Calculer les statistiques
$total_entries = 0;
$total_exits = 0;
foreach ($movements as $movement) {
    if ($movement['type'] === 'in') {
        $total_entries += $movement['quantity'];
    } else {
        $total_exits += $movement['quantity'];
    }
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Mouvements de Stock</h1>
    <a href="add.php" class="btn btn-primary">
        <i class="fas fa-plus-circle me-2"></i>Nouveau Mouvement
    </a>
</div>

<!-- Statistiques -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Total Mouvements</h6>
                        <h3><?php echo count($movements); ?></h3>
                    </div>
                    <i class="fas fa-exchange-alt fa-2x opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Total Entrées</h6>
                        <h3><?php echo $total_entries; ?></h3>
                    </div>
                    <i class="fas fa-arrow-down fa-2x opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-danger text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Total Sorties</h6>
                        <h3><?php echo $total_exits; ?></h3>
                    </div>
                    <i class="fas fa-arrow-up fa-2x opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Solde Net</h6>
                        <h3><?php echo $total_entries - $total_exits; ?></h3>
                    </div>
                    <i class="fas fa-balance-scale fa-2x opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filtres -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="product" class="form-label">Produit</label>
                <select class="form-select select2" id="product" name="product">
                    <option value="">Tous les produits</option>
                    <?php foreach ($products as $prod): ?>
                        <option value="<?php echo $prod['id']; ?>" 
                                <?php echo $product_filter == $prod['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($prod['reference'] . ' - ' . $prod['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label for="type" class="form-label">Type</label>
                <select class="form-select" id="type" name="type">
                    <option value="">Tous les types</option>
                    <option value="in" <?php echo $type_filter === 'in' ? 'selected' : ''; ?>>Entrée</option>
                    <option value="out" <?php echo $type_filter === 'out' ? 'selected' : ''; ?>>Sortie</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label for="date_from" class="form-label">Date début</label>
                <input type="date" 
                       class="form-control" 
                       id="date_from" 
                       name="date_from" 
                       value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            
            <div class="col-md-2">
                <label for="date_to" class="form-label">Date fin</label>
                <input type="date" 
                       class="form-control" 
                       id="date_to" 
                       name="date_to" 
                       value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="fas fa-search me-2"></i>Filtrer
                </button>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-2"></i>Reset
                </a>
                <button type="button" class="btn btn-outline-success" onclick="exportToExcel()">
                    <i class="fas fa-file-excel me-2"></i>Export
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Table des mouvements -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Produit</th>
                        <th>Catégorie</th>
                        <th>Type</th>
                        <th>Quantité</th>
                        <th>Référence</th>
                        <th>Notes</th>
                        <th>Utilisateur</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movements)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="fas fa-exchange-alt fa-3x text-secondary mb-3"></i>
                                <p class="text-secondary mb-0">Aucun mouvement trouvé</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movements as $movement): ?>
                            <tr>
                                <td><?php echo formatDate($movement['created_at']); ?></td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span><?php echo htmlspecialchars($movement['product_name']); ?></span>
                                        <small class="text-muted">
                                            <code><?php echo htmlspecialchars($movement['product_reference']); ?></code>
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?php echo htmlspecialchars($movement['category_name']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($movement['type'] === 'in'): ?>
                                        <span class="badge bg-success">
                                            <i class="fas fa-arrow-down me-1"></i>Entrée
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">
                                            <i class="fas fa-arrow-up me-1"></i>Sortie
                                        </span>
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
                                        <span data-bs-toggle="tooltip" 
                                              title="<?php echo htmlspecialchars($movement['notes']); ?>">
                                            <?php 
                                            $notes = htmlspecialchars($movement['notes']);
                                            echo strlen($notes) > 30 ? substr($notes, 0, 30) . '...' : $notes;
                                            ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($movement['username']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$custom_js = "
<script>
function exportToExcel() {
    // Créer les paramètres de l'URL actuelle
    const params = new URLSearchParams(window.location.search);
    params.set('export', 'excel');
    
    // Rediriger vers l'export
    window.location.href = 'export.php?' + params.toString();
}

// Initialiser les tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle=\"tooltip\"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>";

include '../includes/footer.php';
?>
