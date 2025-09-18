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

$page_title = 'Ajouter un Produit';

// Récupérer toutes les catégories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

if (empty($categories)) {
    setFlashMessage('Vous devez d\'abord créer au moins une catégorie.', 'warning');
    redirect('../categories/add.php');
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reference = cleanInput($_POST['reference']);
    $name = cleanInput($_POST['name']);
    $description = cleanInput($_POST['description']);
    $category_id = $_POST['category_id'];
    $unit_price = $_POST['unit_price'];
    $quantity = $_POST['quantity'];
    $min_quantity = $_POST['min_quantity'];
    
    // Validation
    $errors = [];
    
    if (empty($reference)) {
        $errors[] = "La référence du produit est requise.";
    }
    
    if (empty($name)) {
        $errors[] = "Le nom du produit est requis.";
    }
    
    if (empty($category_id) || !is_numeric($category_id)) {
        $errors[] = "Veuillez sélectionner une catégorie valide.";
    }
    
    if (empty($unit_price) || !is_numeric($unit_price) || $unit_price < 0) {
        $errors[] = "Le prix unitaire doit être un nombre positif.";
    }
    
    if (!is_numeric($quantity) || $quantity < 0) {
        $errors[] = "La quantité doit être un nombre positif ou zéro.";
    }
    
    if (!is_numeric($min_quantity) || $min_quantity < 0) {
        $errors[] = "La quantité minimale doit être un nombre positif ou zéro.";
    }
    
    // Vérifier si la référence existe déjà
    $stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE reference = ?");
    $stmt->execute([$reference]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = "Un produit avec cette référence existe déjà.";
    }
    
    // Vérifier si la catégorie existe
    $stmt = $conn->prepare("SELECT COUNT(*) FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    if ($stmt->fetchColumn() == 0) {
        $errors[] = "La catégorie sélectionnée n'existe pas.";
    }
    
    if (empty($errors)) {
        try {
            $conn->beginTransaction();
            
            // Insérer le produit
            $stmt = $conn->prepare("
                INSERT INTO products (reference, name, description, category_id, unit_price, quantity, min_quantity) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$reference, $name, $description, $category_id, $unit_price, $quantity, $min_quantity]);
            
            $product_id = $conn->lastInsertId();
            
            // Enregistrer le mouvement de stock initial si quantité > 0
            if ($quantity > 0) {
                // Enregistrer le mouvement directement sans transaction imbriquée
                $stmt = $conn->prepare("INSERT INTO stock_movements (product_id, type, quantity, user_id, reference_document, notes) 
                                       VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$product_id, 'in', $quantity, $_SESSION['user_id'], 'INIT', 'Stock initial']);
            }
            
            $conn->commit();
            
            setFlashMessage('Produit ajouté avec succès!', 'success');
            redirect('index.php');
        } catch (PDOException $e) {
            if ($conn->inTransaction()) {
                $conn->rollback();
            }
            setFlashMessage('Erreur lors de l\'ajout du produit: ' . $e->getMessage(), 'danger');
        }
    } else {
        setFlashMessage(implode('<br>', $errors), 'danger');
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Ajouter un Produit</h1>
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
                                    <label for="reference" class="form-label">Référence <span class="text-danger">*</span></label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="reference" 
                                           name="reference" 
                                           value="<?php echo $_POST['reference'] ?? ''; ?>"
                                           required
                                           maxlength="50"
                                           autofocus>
                                    <div class="invalid-feedback">
                                        La référence du produit est requise.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category_id" class="form-label">Catégorie <span class="text-danger">*</span></label>
                                    <select class="form-select select2" id="category_id" name="category_id" required>
                                        <option value="">Sélectionner une catégorie</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" 
                                                    <?php echo ($_POST['category_id'] ?? '') == $category['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner une catégorie.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="name" class="form-label">Nom du produit <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   id="name" 
                                   name="name" 
                                   value="<?php echo $_POST['name'] ?? ''; ?>"
                                   required
                                   maxlength="100">
                            <div class="invalid-feedback">
                                Le nom du produit est requis.
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" 
                                      id="description" 
                                      name="description" 
                                      rows="3"><?php echo $_POST['description'] ?? ''; ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="unit_price" class="form-label">Prix unitaire (€) <span class="text-danger">*</span></label>
                                    <input type="number" 
                                           class="form-control" 
                                           id="unit_price" 
                                           name="unit_price" 
                                           value="<?php echo $_POST['unit_price'] ?? ''; ?>"
                                           step="0.01"
                                           min="0"
                                           required>
                                    <div class="invalid-feedback">
                                        Le prix unitaire est requis.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="quantity" class="form-label">Quantité initiale</label>
                                    <input type="number" 
                                           class="form-control" 
                                           id="quantity" 
                                           name="quantity" 
                                           value="<?php echo $_POST['quantity'] ?? '0'; ?>"
                                           min="0"
                                           required>
                                    <div class="form-text">
                                        Quantité en stock lors de la création
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="min_quantity" class="form-label">Stock minimum</label>
                                    <input type="number" 
                                           class="form-control" 
                                           id="min_quantity" 
                                           name="min_quantity" 
                                           value="<?php echo $_POST['min_quantity'] ?? '5'; ?>"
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
                                <i class="fas fa-save me-2"></i>Enregistrer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card bg-light">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="fas fa-info-circle me-2"></i>
                        Informations
                    </h5>
                    <hr>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            La référence doit être unique dans le système.
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            Le prix peut contenir des décimales (ex: 12.50).
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            Le stock minimum déclenche les alertes.
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-info-circle text-info me-2"></i>
                            La quantité initiale créera un mouvement de stock.
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="card-title">
                        <i class="fas fa-lightbulb me-2"></i>
                        Conseils
                    </h6>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-1">• Utilisez des références courtes et parlantes</li>
                        <li class="mb-1">• Définissez un stock minimum réaliste</li>
                        <li class="mb-1">• Ajoutez une description détaillée</li>
                        <li>• Vérifiez la catégorie avant validation</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
