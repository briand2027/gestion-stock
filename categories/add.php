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

$page_title = 'Ajouter une Catégorie';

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
    
    // Vérifier si le nom existe déjà
    $stmt = $conn->prepare("SELECT COUNT(*) FROM categories WHERE name = ?");
    $stmt->execute([$name]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = "Une catégorie avec ce nom existe déjà.";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO categories (name, description) 
                VALUES (?, ?)
            ");
            $stmt->execute([$name, $description]);
            
            setFlashMessage('Catégorie ajoutée avec succès!', 'success');
            redirect('index.php');
        } catch (PDOException $e) {
            setFlashMessage('Erreur lors de l\'ajout de la catégorie.', 'danger');
        }
    } else {
        setFlashMessage(implode('<br>', $errors), 'danger');
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Ajouter une Catégorie</h1>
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
                                   value="<?php echo $_POST['name'] ?? ''; ?>"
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
                                      rows="4"><?php echo $_POST['description'] ?? ''; ?></textarea>
                            <div class="form-text">
                                Une description claire aidera à mieux organiser vos produits.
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
                            Les catégories permettent d'organiser vos produits.
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            Un nom clair et descriptif facilitera la recherche.
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            La description est optionnelle mais recommandée.
                        </li>
                        <li>
                            <i class="fas fa-exclamation-circle text-warning me-2"></i>
                            Le nom de la catégorie doit être unique.
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
