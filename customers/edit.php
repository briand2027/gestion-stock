<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect(base_url('auth/login.php'));
}

$page_title = 'Modifier le Client';

// Récupérer l'ID du client
$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$customer_id) {
    setFlashMessage('Client non trouvé.', 'danger');
    redirect(base_url('customers/index.php'));
}

// Récupérer les détails du client
$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    setFlashMessage('Client non trouvé.', 'danger');
    redirect(base_url('customers/index.php'));
}

// Traitement du formulaire
if ($_POST) {
    try {
        $name = cleanInput($_POST['name']);
        $email = cleanInput($_POST['email']);
        $phone = cleanInput($_POST['phone']);
        $address = cleanInput($_POST['address']);
        
        // Validation
        if (empty($name)) {
            throw new Exception("Le nom du client est obligatoire.");
        }
        
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("L'adresse email n'est pas valide.");
        }
        
        // Vérifier si un autre client existe déjà avec ce nom ou email
        $stmt = $conn->prepare("SELECT id FROM customers WHERE (name = ? OR (email = ? AND email != '')) AND id != ?");
        $stmt->execute([$name, $email, $customer_id]);
        if ($stmt->fetch()) {
            throw new Exception("Un autre client avec ce nom ou cette adresse email existe déjà.");
        }
        
        // Mettre à jour le client
        $stmt = $conn->prepare("UPDATE customers SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
        $stmt->execute([$name, $email, $phone, $address, $customer_id]);
        
        setFlashMessage('Client modifié avec succès!', 'success');
        redirect(base_url('customers/view.php?id=' . $customer_id));
        
    } catch (Exception $e) {
        setFlashMessage('Erreur lors de la modification du client: ' . $e->getMessage(), 'danger');
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Modifier le Client</h1>
        <a href="view.php?id=<?php echo $customer['id']; ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour
        </a>
    </div>
    
    <?php displayFlashMessage(); ?>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informations du client</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="name" class="form-label">Nom du client *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : htmlspecialchars($customer['name']); ?>" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : htmlspecialchars($customer['email']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Téléphone</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : htmlspecialchars($customer['phone']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Adresse</label>
                            <textarea class="form-control" id="address" name="address" rows="4"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : htmlspecialchars($customer['address']); ?></textarea>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Sauvegarder les modifications
                            </button>
                            <a href="view.php?id=<?php echo $customer['id']; ?>" class="btn btn-secondary">Annuler</a>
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
                    <p><strong>Client créé le:</strong><br>
                    <?php echo formatDate($customer['created_at']); ?></p>
                    
                    <?php if ($customer['updated_at'] !== $customer['created_at']): ?>
                    <p><strong>Dernière modification:</strong><br>
                    <?php echo formatDate($customer['updated_at']); ?></p>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <h6>Conseils</h6>
                    <ul class="small">
                        <li>Assurez-vous que le nom est unique</li>
                        <li>L'email sera utilisé pour l'envoi des factures</li>
                        <li>Le téléphone est utile pour les relances</li>
                        <li>L'adresse complète est nécessaire pour la facturation</li>
                    </ul>
                </div>
            </div>
            
            <!-- Actions supplémentaires -->
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="view.php?id=<?php echo $customer['id']; ?>" class="btn btn-outline-info">
                            <i class="fas fa-eye me-2"></i>Voir les détails
                        </a>
                        <a href="../invoices/create.php?customer_id=<?php echo $customer['id']; ?>" class="btn btn-outline-primary">
                            <i class="fas fa-file-invoice me-2"></i>Nouvelle facture
                        </a>
                        <?php if (!empty($customer['email'])): ?>
                        <a href="mailto:<?php echo htmlspecialchars($customer['email']); ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-envelope me-2"></i>Envoyer un email
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
