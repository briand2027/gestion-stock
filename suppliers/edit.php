<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect(base_url('auth/login.php'));
}

$page_title = 'Modifier Fournisseur';

// Vérifier si l'ID est fourni
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlashMessage('Fournisseur non trouvé.', 'danger');
    redirect(base_url('suppliers/index.php'));
}

$supplier_id = $_GET['id'];

// Récupérer les informations du fournisseur
try {
    $stmt = $conn->prepare("SELECT * FROM suppliers WHERE id = ?");
    $stmt->execute([$supplier_id]);
    $supplier = $stmt->fetch();
    
    if (!$supplier) {
        setFlashMessage('Fournisseur non trouvé.', 'danger');
        redirect(base_url('suppliers/index.php'));
    }
} catch (PDOException $e) {
    setFlashMessage('Erreur lors de la récupération du fournisseur.', 'danger');
    redirect(base_url('suppliers/index.php'));
}

// Traitement du formulaire
if ($_POST) {
    try {
        $name = cleanInput($_POST['name']);
        $email = cleanInput($_POST['email']);
        $phone = cleanInput($_POST['phone']);
        $address = cleanInput($_POST['address']);
        $contact_person = cleanInput($_POST['contact_person'] ?? '');
        
        // Validation
        if (empty($name)) {
            throw new Exception("Le nom du fournisseur est obligatoire.");
        }
        
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("L'adresse email n'est pas valide.");
        }
        
        // Vérifier si un autre fournisseur avec le même nom ou email existe
        $stmt = $conn->prepare("SELECT id FROM suppliers WHERE (name = ? OR (email = ? AND email != '')) AND id != ?");
        $stmt->execute([$name, $email, $supplier_id]);
        if ($stmt->fetch()) {
            throw new Exception("Un autre fournisseur avec ce nom ou cette adresse email existe déjà.");
        }
        
        // Mettre à jour le fournisseur
        $stmt = $conn->prepare("UPDATE suppliers SET name = ?, contact_person = ?, email = ?, phone = ?, address = ? WHERE id = ?");
        $stmt->execute([$name, $contact_person, $email, $phone, $address, $supplier_id]);
        
        setFlashMessage('Fournisseur modifié avec succès!', 'success');
        redirect(base_url('suppliers/index.php'));
        
    } catch (Exception $e) {
        setFlashMessage('Erreur lors de la modification du fournisseur: ' . $e->getMessage(), 'danger');
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Modifier Fournisseur</h1>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour
        </a>
    </div>
    
    <?php displayFlashMessage(); ?>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informations du fournisseur</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="name" class="form-label">Nom du fournisseur *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : htmlspecialchars($supplier['name']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="contact_person" class="form-label">Personne de contact</label>
                            <input type="text" class="form-control" id="contact_person" name="contact_person" 
                                   value="<?php echo isset($_POST['contact_person']) ? htmlspecialchars($_POST['contact_person']) : htmlspecialchars($supplier['contact_person'] ?? ''); ?>">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : htmlspecialchars($supplier['email']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Téléphone</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : htmlspecialchars($supplier['phone']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Adresse</label>
                            <textarea class="form-control" id="address" name="address" rows="4"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : htmlspecialchars($supplier['address']); ?></textarea>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Enregistrer les modifications
                            </button>
                            <a href="index.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informations</h5>
                </div>
                <div class="card-body">
                    <p><strong>Créé le:</strong><br>
                    <?php echo formatDate($supplier['created_at']); ?></p>
                    
                    <?php if ($supplier['updated_at'] != $supplier['created_at']): ?>
                    <p><strong>Modifié le:</strong><br>
                    <?php echo formatDate($supplier['updated_at']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
