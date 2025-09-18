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

$page_title = 'Modifier une Catégorie';

// Vérifier si l'ID est fourni
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlashMessage('ID de catégorie invalide.', 'danger');
    redirect('index.php');
}

$category_id = $_GET['id'];

// Récupérer la catégorie
try {
    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $category = $stmt->fetch();
    
    if (!$category) {
        setFlashMessage('Catégorie non trouvée.', 'danger');
        redirect('index.php');
    }
} catch (PDOException $e) {
    setFlashMessage('Erreur lors de la récupération de la catégorie.', 'danger');
    redirect('index.php');
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = cleanInput($_POST['name']);
    $description = cleanInput($_POST['description']);
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Le nom de la catégorie est requis.";
    }
    
    if (strlen($name) > 100) {
        $errors[] = "Le nom de la catégorie ne doit pas dépasser 100 caractères.";
    }
    
    // Vérifier si le nom existe déjà (sauf pour la catégorie actuelle)
    $stmt = $conn->prepare("SELECT COUNT(*) FROM categories WHERE name = ? AND id != ?");
    $stmt->execute([$name, $category_id]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = "Une catégorie avec ce nom existe déjà.";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("
                UPDATE categories 
                SET name = ?, description = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([$name, $description, $category_id]);
            
            setFlashMessage('Catégorie modifiée avec succès!', 'success');
            redirect('index.php');
        } catch (PDOException $e) {
            setFlashMessage('Erreur lors de la modification de la catégorie.', 'danger');
        }
    } else {
        setFlashMessage(implode('<br>', $errors), 'danger');
    }
}

// Récupérer le nombre de produits dans cette catégorie
$stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
$stmt->execute([$category_id]);
$product_count = $stmt->fetchColumn();

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Modifier une Catégorie</h1>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour
        </a>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <form action="" method="POST" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="name" class="form-label">Nom de la catégorie <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   id="name" 
                                   name="name" 
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? $category['name']); ?>"
                                   required
                                   maxlength="100"
                                   autofocus>
                            <div class="invalid-feedback">
                                Le nom de la catégorie est requis.
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" 
                                      id="description" 
                                      name="description" 
                                      rows="4"><?php echo htmlspecialchars($_POST['description'] ?? $category['description']); ?></textarea>
                            <div class="form-text">
                                Une description claire aidera à mieux organiser vos produits.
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
            <div class="card bg-light">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="fas fa-info-circle me-2"></i>
                        Informations
                    </h5>
                    <hr>
                    <ul class="list-unstyled mb-3">
                        <li class="mb-2">
                            <strong>ID:</strong> <?php echo $category['id']; ?>
                        </li>
                        <li class="mb-2">
                            <strong>Créée le:</strong> <?php echo formatDate($category['created_at']); ?>
                        </li>
                        <li class="mb-2">
                            <strong>Modifiée le:</strong> <?php echo formatDate($category['updated_at']); ?>
                        </li>
                        <li class="mb-2">
                            <strong>Produits associés:</strong> 
                            <span class="badge bg-info"><?php echo $product_count; ?></span>
                        </li>
                    </ul>
                    
                    <?php if ($product_count > 0): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Cette catégorie contient <?php echo $product_count; ?> produit(s). 
                            La modification du nom affectera l'organisation de ces produits.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($product_count > 0): ?>
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="card-title">
                        <i class="fas fa-box me-2"></i>
                        Actions rapides
                    </h6>
                    <a href="../products/index.php?category=<?php echo $category_id; ?>" 
                       class="btn btn-outline-primary btn-sm w-100">
                        <i class="fas fa-eye me-2"></i>
                        Voir les produits de cette catégorie
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
