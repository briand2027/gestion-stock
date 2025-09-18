<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$page_title = 'Nouveau Mouvement de Stock';

// Récupérer les paramètres pré-remplis
$product_id = $_GET['product_id'] ?? '';
$movement_type = $_GET['type'] ?? '';

// Récupérer tous les produits
$stmt = $conn->query("
    SELECT p.*, c.name as category_name 
    FROM products p
    JOIN categories c ON p.category_id = c.id
    ORDER BY p.name ASC
");
$products = $stmt->fetchAll();

// Si un produit spécifique est sélectionné, récupérer ses détails
$selected_product = null;
if ($product_id && is_numeric($product_id)) {
    $stmt = $conn->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.id = ?
    ");
    $stmt->execute([$product_id]);
    $selected_product = $stmt->fetch();
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'];
    $type = $_POST['type'];
    $quantity = $_POST['quantity'];
    $reference = cleanInput($_POST['reference']);
    $notes = cleanInput($_POST['notes']);
    
    // Validation
    $errors = [];
    
    if (empty($product_id) || !is_numeric($product_id)) {
        $errors[] = "Veuillez sélectionner un produit valide.";
    }
    
    if (empty($type) || !in_array($type, ['in', 'out'])) {
        $errors[] = "Veuillez sélectionner un type de mouvement valide.";
    }
    
    if (empty($quantity) || !is_numeric($quantity) || $quantity <= 0) {
        $errors[] = "La quantité doit être un nombre positif.";
    }
    
    // Vérifier si le produit existe
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        $errors[] = "Le produit sélectionné n'existe pas.";
    }
    
    // Vérifier le stock disponible pour les sorties
    if ($type === 'out' && $product && $quantity > $product['quantity']) {
        $errors[] = "Stock insuffisant. Stock disponible: " . $product['quantity'] . " unités.";
    }
    
    if (empty($errors)) {
        try {
            // Enregistrer le mouvement de stock
            if (recordStockMovement($product_id, $type, $quantity, $_SESSION['user_id'], $reference, $notes)) {
                $type_text = $type === 'in' ? 'entrée' : 'sortie';
                setFlashMessage("Mouvement de stock ({$type_text}) enregistré avec succès!", 'success');
                
                // Rediriger vers la page appropriée
                if (isset($_POST['save_and_new'])) {
                    redirect('add.php');
                } else {
                    redirect('index.php');
                }
            } else {
                setFlashMessage('Erreur lors de l\'enregistrement du mouvement.', 'danger');
            }
        } catch (Exception $e) {
            setFlashMessage('Erreur lors de l\'enregistrement du mouvement.', 'danger');
        }
    } else {
        setFlashMessage(implode('<br>', $errors), 'danger');
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Nouveau Mouvement de Stock</h1>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour
        </a>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <form action="" method="POST" class="needs-validation" novalidate id="stockForm">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="product_id" class="form-label">Produit <span class="text-danger">*</span></label>
                                    <select class="form-select select2" id="product_id" name="product_id" required>
                                        <option value="">Sélectionner un produit</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?php echo $product['id']; ?>" 
                                                    data-stock="<?php echo $product['quantity']; ?>"
                                                    data-price="<?php echo $product['unit_price']; ?>"
                                                    data-category="<?php echo htmlspecialchars($product['category_name']); ?>"
                                                    <?php echo ($_POST['product_id'] ?? $product_id) == $product['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($product['reference'] . ' - ' . $product['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner un produit.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="type" class="form-label">Type de mouvement <span class="text-danger">*</span></label>
                                    <select class="form-select" id="type" name="type" required>
                                        <option value="">Sélectionner</option>
                                        <option value="in" <?php echo ($_POST['type'] ?? $movement_type) === 'in' ? 'selected' : ''; ?>>
                                            Entrée de stock
                                        </option>
                                        <option value="out" <?php echo ($_POST['type'] ?? $movement_type) === 'out' ? 'selected' : ''; ?>>
                                            Sortie de stock
                                        </option>
                                    </select>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner un type de mouvement.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="quantity" class="form-label">Quantité <span class="text-danger">*</span></label>
                                    <input type="number" 
                                           class="form-control" 
                                           id="quantity" 
                                           name="quantity" 
                                           value="<?php echo $_POST['quantity'] ?? ''; ?>"
                                           min="1"
                                           required>
                                    <div class="invalid-feedback">
                                        La quantité est requise et doit être positive.
                                    </div>
                                    <div id="stock-warning" class="form-text text-danger" style="display: none;">
                                        Stock insuffisant!
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="reference" class="form-label">Référence du document</label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="reference" 
                                           name="reference" 
                                           value="<?php echo $_POST['reference'] ?? ''; ?>"
                                           placeholder="Ex: BON001, FACT123, etc.">
                                    <div class="form-text">
                                        Référence du bon de livraison, facture, etc. (optionnel)
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control" 
                                      id="notes" 
                                      name="notes" 
                                      rows="3"
                                      placeholder="Commentaires, raison du mouvement, etc."><?php echo $_POST['notes'] ?? ''; ?></textarea>
                        </div>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="index.php" class="btn btn-light">Annuler</a>
                            <button type="submit" name="save_and_new" class="btn btn-outline-primary">
                                <i class="fas fa-plus me-2"></i>Enregistrer et Nouveau
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Enregistrer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Informations du produit sélectionné -->
            <div class="card" id="product-info" style="display: none;">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Informations du produit
                    </h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <strong>Catégorie:</strong>
                            <span id="product-category" class="float-end"></span>
                        </li>
                        <li class="mb-2">
                            <strong>Stock actuel:</strong>
                            <span id="product-stock" class="float-end badge"></span>
                        </li>
                        <li class="mb-2">
                            <strong>Prix unitaire:</strong>
                            <span id="product-price" class="float-end"></span>
                        </li>
                        <li>
                            <strong>Valeur du mouvement:</strong>
                            <span id="movement-value" class="float-end fw-bold text-primary"></span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <!-- Conseils -->
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="card-title">
                        <i class="fas fa-lightbulb me-2"></i>
                        Conseils
                    </h6>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-1">• Vérifiez le stock avant une sortie</li>
                        <li class="mb-1">• Ajoutez une référence pour traçabilité</li>
                        <li class="mb-1">• Précisez la raison dans les notes</li>
                        <li>• Double-vérifiez la quantité</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$custom_js = "
<script>
document.addEventListener('DOMContentLoaded', function() {
    const productSelect = document.getElementById('product_id');
    const typeSelect = document.getElementById('type');
    const quantityInput = document.getElementById('quantity');
    const productInfo = document.getElementById('product-info');
    const stockWarning = document.getElementById('stock-warning');
    
    function updateProductInfo() {
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        
        if (selectedOption.value) {
            const stock = parseInt(selectedOption.dataset.stock);
            const price = parseFloat(selectedOption.dataset.price);
            const category = selectedOption.dataset.category;
            
            document.getElementById('product-category').textContent = category;
            document.getElementById('product-stock').textContent = stock + ' unités';
            document.getElementById('product-stock').className = 'float-end badge ' + 
                (stock <= 5 ? 'bg-danger' : stock <= 10 ? 'bg-warning' : 'bg-success');
            document.getElementById('product-price').textContent = price.toFixed(2) + ' €';
            
            productInfo.style.display = 'block';
            updateMovementValue();
            checkStock();
        } else {
            productInfo.style.display = 'none';
        }
    }
    
    function updateMovementValue() {
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        const quantity = parseInt(quantityInput.value) || 0;
        
        if (selectedOption.value && quantity > 0) {
            const price = parseFloat(selectedOption.dataset.price);
            const value = quantity * price;
            document.getElementById('movement-value').textContent = value.toFixed(2) + ' €';
        } else {
            document.getElementById('movement-value').textContent = '0.00 €';
        }
    }
    
    function checkStock() {
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        const quantity = parseInt(quantityInput.value) || 0;
        const type = typeSelect.value;
        
        if (selectedOption.value && type === 'out' && quantity > 0) {
            const stock = parseInt(selectedOption.dataset.stock);
            if (quantity > stock) {
                stockWarning.style.display = 'block';
                stockWarning.textContent = 'Stock insuffisant! Disponible: ' + stock + ' unités';
            } else {
                stockWarning.style.display = 'none';
            }
        } else {
            stockWarning.style.display = 'none';
        }
    }
    
    productSelect.addEventListener('change', updateProductInfo);
    typeSelect.addEventListener('change', checkStock);
    quantityInput.addEventListener('input', function() {
        updateMovementValue();
        checkStock();
    });
    
    // Initialiser si un produit est déjà sélectionné
    if (productSelect.value) {
        updateProductInfo();
    }
});
</script>";

include '../includes/footer.php';
?>
