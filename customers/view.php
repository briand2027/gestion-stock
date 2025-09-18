<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect(base_url('auth/login.php'));
}

$page_title = 'Détails du Client';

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

// Récupérer les factures du client
$stmt = $conn->prepare("
    SELECT * FROM invoices 
    WHERE customer_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$customer_id]);
$invoices = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Client: <?php echo htmlspecialchars($customer['name']); ?></h1>
        <div>
            <a href="edit.php?id=<?php echo $customer['id']; ?>" class="btn btn-primary">
                <i class="fas fa-edit me-2"></i>Modifier
            </a>
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Retour
            </a>
        </div>
    </div>
    
    <?php displayFlashMessage(); ?>
    
    <div class="row">
        <div class="col-md-8">
            <!-- Informations du client -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informations du client</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Nom:</strong> <?php echo htmlspecialchars($customer['name']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($customer['email']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Téléphone:</strong> <?php echo htmlspecialchars($customer['phone']); ?></p>
                            <p><strong>Date de création:</strong> <?php echo formatDate($customer['created_at']); ?></p>
                        </div>
                    </div>
                    
                    <?php if ($customer['address']): ?>
                    <div class="mt-3">
                        <p><strong>Adresse:</strong></p>
                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($customer['address'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Factures du client -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Factures</h5>
                    <a href="../invoices/create.php?customer_id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-1"></i>Nouvelle facture
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($invoices)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-file-invoice fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Aucune facture pour ce client</p>
                            <a href="../invoices/create.php?customer_id=<?php echo $customer['id']; ?>" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Créer une facture
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Référence</th>
                                        <th>Date</th>
                                        <th>Montant</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($invoices as $invoice): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($invoice['reference']); ?></td>
                                        <td><?php echo formatDate($invoice['created_at']); ?></td>
                                        <td><?php echo formatPrice($invoice['total_amount']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $invoice['status'] === 'paid' ? 'success' : 
                                                    ($invoice['status'] === 'pending' ? 'warning' : 'danger'); 
                                            ?>">
                                                <?php echo ucfirst($invoice['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="../invoices/view.php?id=<?php echo $invoice['id']; ?>" 
                                                   class="btn btn-sm btn-outline-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if ($invoice['status'] !== 'paid'): ?>
                                                <a href="../invoices/edit.php?id=<?php echo $invoice['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Statistiques -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Statistiques</h5>
                </div>
                <div class="card-body">
                    <?php
                    $total_invoices = count($invoices);
                    $total_amount = array_sum(array_column($invoices, 'total_amount'));
                    $paid_invoices = count(array_filter($invoices, function($inv) { return $inv['status'] === 'paid'; }));
                    $pending_invoices = count(array_filter($invoices, function($inv) { return $inv['status'] === 'pending'; }));
                    ?>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span>Total factures:</span>
                        <span class="fw-bold"><?php echo $total_invoices; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Factures payées:</span>
                        <span class="text-success fw-bold"><?php echo $paid_invoices; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>En attente:</span>
                        <span class="text-warning fw-bold"><?php echo $pending_invoices; ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span>Montant total:</span>
                        <span class="text-primary fw-bold"><?php echo formatPrice($total_amount); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Actions rapides -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Actions rapides</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="../invoices/create.php?customer_id=<?php echo $customer['id']; ?>" class="btn btn-primary">
                            <i class="fas fa-file-invoice me-2"></i>Nouvelle facture
                        </a>
                        <a href="edit.php?id=<?php echo $customer['id']; ?>" class="btn btn-outline-primary">
                            <i class="fas fa-edit me-2"></i>Modifier le client
                        </a>
                        <?php if (!empty($customer['email'])): ?>
                        <a href="mailto:<?php echo htmlspecialchars($customer['email']); ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-envelope me-2"></i>Envoyer un email
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($customer['phone'])): ?>
                        <a href="tel:<?php echo htmlspecialchars($customer['phone']); ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-phone me-2"></i>Appeler
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
