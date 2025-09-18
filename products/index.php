<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$page_title = 'Gestion des Produits';

// Supprimer un produit
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    // Vérifier les permissions
    if (!hasRole('admin') && !hasRole('manager')) {
        setFlashMessage('Accès refusé. Permissions insuffisantes.', 'danger');
        redirect('index.php');
    }
    
    try {
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        
        if ($stmt->rowCount() > 0) {
            setFlashMessage('Produit supprimé avec succès.', 'success');
        } else {
            setFlashMessage('Produit non trouvé.', 'danger');
        }
    } catch (PDOException $e) {
        setFlashMessage('Erreur lors de la suppression du produit.', 'danger');
    }
    redirect('index.php');
}

// Filtres
$filter = $_GET['filter'] ?? '';
$category_filter = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

// Construction de la requête avec filtres
$where_conditions = [];
$params = [];

if ($filter === 'low_stock') {
    $where_conditions[] = "p.quantity <= p.min_quantity";
}

if (!empty($category_filter) && is_numeric($category_filter)) {
    $where_conditions[] = "p.category_id = ?";
    $params[] = $category_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(p.name LIKE ? OR p.reference LIKE ? OR p.description LIKE ?)";
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Récupérer tous les produits avec filtres
try {
    $sql = "
        SELECT 
            p.*,
            c.name as category_name,
            CASE 
                WHEN p.quantity <= p.min_quantity THEN 'low'
                WHEN p.quantity <= (p.min_quantity * 1.5) THEN 'medium'
                ELSE 'good'
            END as stock_status
        FROM products p
        JOIN categories c ON p.category_id = c.id
        $where_clause
        ORDER BY p.name ASC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    setFlashMessage('Erreur lors de la récupération des produits.', 'danger');
    $products = [];
}

// Récupérer toutes les catégories pour le filtre
$stmt = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Gestion des Produits</h1>
    <?php if (hasRole('admin') || hasRole('manager')): ?>
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus-circle me-2"></i>Nouveau Produit
        </a>
    <?php endif; ?>
</div>

<!-- Filtres -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="search" class="form-label">Recherche</label>
                <input type="text" 
                       class="form-control" 
                       id="search" 
                       name="search" 
                       value="<?php echo htmlspecialchars($search); ?>"
                       placeholder="Nom, référence, description...">
            </div>
            
            <div class="col-md-3">
                <label for="category" class="form-label">Catégorie</label>
                <select class="form-select" id="category" name="category">
                    <option value="">Toutes les catégories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" 
                                <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="filter" class="form-label">État du stock</label>
                <select class="form-select" id="filter" name="filter">
                    <option value="">Tous les produits</option>
                    <option value="low_stock" <?php echo $filter === 'low_stock' ? 'selected' : ''; ?>>
                        Stock faible
                    </option>
                </select>
            </div>
            
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="fas fa-search me-2"></i>Filtrer
                </button>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-2"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Statistiques rapides -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Total Produits</h6>
                        <h3><?php echo count($products); ?></h3>
                    </div>
                    <i class="fas fa-box fa-2x opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Stock Faible</h6>
                        <h3><?php echo count(array_filter($products, fn($p) => $p['stock_status'] === 'low')); ?></h3>
                    </div>
                    <i class="fas fa-exclamation-triangle fa-2x opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Valeur Stock</h6>
                        <h3><?php echo formatPrice(array_sum(array_map(fn($p) => $p['quantity'] * $p['unit_price'], $products))); ?></h3>
                    </div>
                    <i class="fas fa-euro-sign fa-2x opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Catégories</h6>
                        <h3><?php echo count($categories); ?></h3>
                    </div>
                    <i class="fas fa-tags fa-2x opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Table des produits -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th>Prix unitaire</th>
                        <th>Stock</th>
                        <th>Stock min.</th>
                        <th>État</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="fas fa-box-open fa-3x text-secondary mb-3"></i>
                                <p class="text-secondary mb-0">Aucun produit trouvé</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <code><?php echo htmlspecialchars($product['reference']); ?></code>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-cube text-primary me-2"></i>
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?php echo htmlspecialchars($product['category_name']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatPrice($product['unit_price']); ?></td>
                                <td>
                                    <strong><?php echo $product['quantity']; ?></strong>
                                </td>
                                <td><?php echo $product['min_quantity']; ?></td>
                                <td>
                                    <?php
                                    $status_class = [
                                        'low' => 'bg-danger',
                                        'medium' => 'bg-warning',
                                        'good' => 'bg-success'
                                    ];
                                    $status_text = [
                                        'low' => 'Stock faible',
                                        'medium' => 'Stock moyen',
                                        'good' => 'Stock bon'
                                    ];
                                    ?>
                                    <span class="badge <?php echo $status_class[$product['stock_status']]; ?>">
                                        <?php echo $status_text[$product['stock_status']]; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="view.php?id=<?php echo $product['id']; ?>" 
                                           class="btn btn-sm btn-outline-info"
                                           data-bs-toggle="tooltip"
                                           title="Voir les détails">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        
                                        <?php if (hasRole('admin') || hasRole('manager')): ?>
                                            <a href="edit.php?id=<?php echo $product['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary"
                                               data-bs-toggle="tooltip"
                                               title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            
                                            <a href="index.php?delete=<?php echo $product['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger btn-delete"
                                               data-bs-toggle="tooltip"
                                               title="Supprimer">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="../stock/add.php?product_id=<?php echo $product['id']; ?>" 
                                           class="btn btn-sm btn-outline-success"
                                           data-bs-toggle="tooltip"
                                           title="Mouvement de stock">
                                            <i class="fas fa-exchange-alt"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
