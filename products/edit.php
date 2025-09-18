<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

// Vérifier les permissions
if (!hasRole('admin') && !hasRole('manager')) {
    setFlashMessage('Accès refusé. Permissions insuffisantes.', 'danger');
    redirect('../dashboard.php');
}

$page_title = 'Modifier un Produit';

// Vérifier si l'ID est fourni
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlashMessage('ID de produit invalide.', 'danger');
    redirect('index.php');
}

$product_id = $_GET['id'];

// Récupérer le produit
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

// Récupérer toutes les catégories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

// Récupérer l'historique des mouvements
$stmt = $conn->prepare("
    SELECT sm.*, u.username
    FROM stock_movements sm
    JOIN users u ON sm.user_id = u.id
    WHERE sm.product_id = ?
    ORDER BY sm.created_at DESC
    LIMIT 5
");
$stmt->execute([$product_id]);
$recent_movements = $stmt->fetchAll();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = cleanInput($_POST['name']);
    $description = cleanInput($_POST['description']);
    $category_id = $_POST['category_id'];
    $unit_price = $_POST['unit_price'];
    $min_quantity = $_POST['min_quantity'];
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Le nom du produit est requis.";
    }
    
    if (empty($category_id) || !is_numeric($category_id)) {
        $errors[] = "Veuillez sélectionner une catégorie valide.";
    }
    
    if (empty($unit_price) || !is_numeric($unit_price) || $unit_price < 0) {
        $errors[] = "Le prix unitaire doit être un nombre positif.";
    }
    
    if (!is_numeric($min_quantity) || $min_quantity < 0) {
        $errors[] = "La quantité minimale doit être un nombre positif ou zéro.";
    }
    
    // Vérifier si la catégorie existe
    $stmt = $conn->prepare("SELECT COUNT(*) FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    if ($stmt->fetchColumn() == 0) {
        $errors[] = "La catégorie sélectionnée n'existe pas.";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("
                UPDATE products 
                SET name = ?, description = ?, category_id = ?, unit_price = ?, min_quantity = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([$name, $description, $category_id, $unit_price, $min_quantity, $product_id]);
            
            setFlashMessage('Produit modifié avec succès!', 'success');
            redirect('index.php');
        } catch (PDOException $e) {
            setFlashMessage('Erreur lors de la modification du produit.', 'danger');
        }
    } else {
        setFlashMessage(implode('<br>', $errors), 'danger');
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Modifier un Produit</h1>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour
        </a>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <form action="" method="POST" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Référence</label>
                                    <input type="text" 
                                           class="form-control" 
                                           value="<?php echo htmlspecialchars($product['reference']); ?>"
                                           readonly>
                                    <div class="form-text">
                                        La référence ne peut pas être modifiée
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category_id" class="form-label">Catégorie <span class="text-danger">*</span></label>
                                    <select class="form-select select2" id="category_id" name="category_id" required>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" 
                                                    <?php echo ($_POST['category_id'] ?? $product['category_id']) == $category['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="name" class="form-label">Nom du produit <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   id="name" 
                                   name="name" 
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? $product['name']); ?>"
                                   required
                                   maxlength="100">
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" 
                                      id="description" 
                                      name="description" 
                                      rows="3"><?php echo htmlspecialchars($_POST['description'] ?? $product['description']); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="unit_price" class="form-label">Prix unitaire (€) <span class="text-danger">*</span></label>
                                    <input type="number" 
                                           class="form-control" 
                                           id="unit_price" 
                                           name="unit_price" 
                                           value="<?php echo $_POST['unit_price'] ?? $product['unit_price']; ?>"
                                           step="0.01"
                                           min="0"
                                           required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="min_quantity" class="form-label">Stock minimum</label>
                                    <input type="number" 
                                           class="form-control" 
                                           id="min_quantity" 
                                           name="min_quantity" 
                                           value="<?php echo $_POST['min_quantity'] ?? $product['min_quantity']; ?>"
                                           min="0"
                                           required>
                                    <div class="form-text">
                                        Seuil d'alerte de stock faible
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="index.php" class="btn btn-light">Annuler</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Enregistrer les modifications
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Informations du produit -->
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="fas fa-info-circle me-2"></i>
                        État actuel
                    </h5>
                    <hr>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <strong>Stock actuel:</strong>
                            <span class="float-end">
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
                            </span>
                        </li>
                        <li class="mb-2">
                            <strong>Valeur du stock:</strong>
                            <span class="float-end">
                                <?php echo formatPrice($product['quantity'] * $product['unit_price']); ?>
                            </span>
                        </li>
                        <li class="mb-2">
                            <strong>Créé le:</strong>
                            <span class="float-end">
                                <?php echo formatDate($product['created_at']); ?>
                            </span>
                        </li>
                        <li>
                            <strong>Dernière mise à jour:</strong>
                            <span class="float-end">
                                <?php echo formatDate($product['updated_at']); ?>
                            </span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Derniers mouvements -->
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title d-flex justify-content-between align-items-center">
                        <span>
                            <i class="fas fa-history me-2"></i>
                            Derniers mouvements
                        </span>
                        <a href="../stock/add.php?product_id=<?php echo $product_id; ?>" 
                           class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-plus-circle me-1"></i>
                            Nouveau
                        </a>
                    </h5>
                    <hr>
                    <?php if (empty($recent_movements)): ?>
                        <p class="text-muted mb-0">Aucun mouvement enregistré</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Qté</th>
                                        <th>Par</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_movements as $movement): ?>
                                        <tr>
                                            <td><?php echo formatDate($movement['created_at'], 'd/m/Y'); ?></td>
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
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
