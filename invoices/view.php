<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect(base_url('auth/login.php'));
}

$page_title = 'Détails de la Facture';

// Récupérer l'ID de la facture
$invoice_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$invoice_id) {
    setFlashMessage('Facture non trouvée.', 'danger');
    redirect(base_url('invoices/index.php'));
}

// Récupérer les détails de la facture
$stmt = $conn->prepare("
    SELECT i.*, c.name as customer_name, c.email as customer_email, 
           c.phone as customer_phone, c.address as customer_address
    FROM invoices i 
    LEFT JOIN customers c ON i.customer_id = c.id 
    WHERE i.id = ?
");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    setFlashMessage('Facture non trouvée.', 'danger');
    redirect(base_url('invoices/index.php'));
}

// Récupérer les articles de la facture
$stmt = $conn->prepare("
    SELECT ii.*, p.name as product_name, p.reference as product_reference
    FROM invoice_items ii
    JOIN products p ON ii.product_id = p.id
    WHERE ii.invoice_id = ?
    ORDER BY p.name
");
$stmt->execute([$invoice_id]);
$invoice_items = $stmt->fetchAll();

// Traitement des actions (changement de statut)
if ($_POST && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $new_status = cleanInput($_POST['status']);
        $payment_method = cleanInput($_POST['payment_method'] ?? '');
        
        try {
            $conn->beginTransaction();
            
            // Mettre à jour le statut de la facture
            $stmt = $conn->prepare("UPDATE invoices SET status = ?, payment_method = ? WHERE id = ?");
            $stmt->execute([$new_status, $payment_method, $invoice_id]);
            
            // Si la facture passe à "payée", décrémenter le stock
            if ($new_status === 'paid' && $invoice['status'] !== 'paid') {
                foreach ($invoice_items as $item) {
                    recordStockMovement(
                        $item['product_id'], 
                        'out', 
                        $item['quantity'], 
                        $_SESSION['user_id'], 
                        $invoice['reference'], 
                        'Vente - Facture ' . $invoice['reference']
                    );
                }
            }
            
            $conn->commit();
            setFlashMessage('Statut de la facture mis à jour avec succès!', 'success');
            redirect(base_url('invoices/view.php?id=' . $invoice_id));
            
        } catch (Exception $e) {
            $conn->rollback();
            setFlashMessage('Erreur lors de la mise à jour: ' . $e->getMessage(), 'danger');
        }
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Facture <?php echo htmlspecialchars($invoice['reference']); ?></h1>
        <div>
            <a href="print.php?id=<?php echo $invoice['id']; ?>" class="btn btn-secondary" target="_blank">
                <i class="fas fa-print me-2"></i>Imprimer
            </a>
            <?php if ($invoice['status'] !== 'paid'): ?>
            <a href="edit.php?id=<?php echo $invoice['id']; ?>" class="btn btn-primary">
                <i class="fas fa-edit me-2"></i>Modifier
            </a>
            <?php endif; ?>
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Retour
            </a>
        </div>
    </div>
    
    <?php displayFlashMessage(); ?>
    
    <div class="row">
        <div class="col-md-8">
            <!-- Informations de la facture -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informations de la facture</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Référence:</strong> <?php echo htmlspecialchars($invoice['reference']); ?></p>
                            <p><strong>Date de création:</strong> <?php echo formatDate($invoice['created_at']); ?></p>
                            <p><strong>Statut:</strong> 
                                <span class="badge bg-<?php 
                                    echo $invoice['status'] === 'paid' ? 'success' : 
                                        ($invoice['status'] === 'pending' ? 'warning' : 'danger'); 
                                ?>">
                                    <?php echo ucfirst($invoice['status']); ?>
                                </span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <?php if ($invoice['payment_method']): ?>
                            <p><strong>Méthode de paiement:</strong> <?php echo htmlspecialchars($invoice['payment_method']); ?></p>
                            <?php endif; ?>
                            <p><strong>Montant total:</strong> <span class="fw-bold text-primary"><?php echo formatPrice($invoice['total_amount']); ?></span></p>
                        </div>
                    </div>
                    
                    <?php if ($invoice['notes']): ?>
                    <div class="mt-3">
                        <p><strong>Notes:</strong></p>
                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($invoice['notes'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Informations client -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informations client</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Nom:</strong> <?php echo htmlspecialchars($invoice['customer_name']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($invoice['customer_email']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Téléphone:</strong> <?php echo htmlspecialchars($invoice['customer_phone']); ?></p>
                            <p><strong>Adresse:</strong> <?php echo nl2br(htmlspecialchars($invoice['customer_address'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Articles de la facture -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Articles</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Référence</th>
                                    <th>Produit</th>
                                    <th>Prix unitaire</th>
                                    <th>Quantité</th>
                                    <th>Sous-total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total = 0;
                                foreach ($invoice_items as $item): 
                                    $subtotal = $item['quantity'] * $item['unit_price'];
                                    $total += $subtotal;
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['product_reference']); ?></td>
                                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                    <td><?php echo formatPrice($item['unit_price']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td><?php echo formatPrice($subtotal); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="table-active">
                                    <th colspan="4" class="text-end">Total:</th>
                                    <th><?php echo formatPrice($total); ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Actions rapides -->
            <?php if ($invoice['status'] !== 'paid'): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Actions rapides</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_status">
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Changer le statut</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="pending" <?php echo $invoice['status'] === 'pending' ? 'selected' : ''; ?>>En attente</option>
                                <option value="paid" <?php echo $invoice['status'] === 'paid' ? 'selected' : ''; ?>>Payée</option>
                                <option value="cancelled" <?php echo $invoice['status'] === 'cancelled' ? 'selected' : ''; ?>>Annulée</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="payment_method" class="form-label">Méthode de paiement</label>
                            <select class="form-select" id="payment_method" name="payment_method">
                                <option value="">Sélectionner</option>
                                <option value="cash" <?php echo $invoice['payment_method'] === 'cash' ? 'selected' : ''; ?>>Espèces</option>
                                <option value="card" <?php echo $invoice['payment_method'] === 'card' ? 'selected' : ''; ?>>Carte bancaire</option>
                                <option value="transfer" <?php echo $invoice['payment_method'] === 'transfer' ? 'selected' : ''; ?>>Virement</option>
                                <option value="check" <?php echo $invoice['payment_method'] === 'check' ? 'selected' : ''; ?>>Chèque</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-save me-2"></i>Mettre à jour
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Résumé -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Résumé</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Nombre d'articles:</span>
                        <span><?php echo count($invoice_items); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Quantité totale:</span>
                        <span><?php echo array_sum(array_column($invoice_items, 'quantity')); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Total HT:</span>
                        <span><?php echo formatPrice($invoice['total_amount']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>TVA (0%):</span>
                        <span>0,00 €</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold">
                        <span>Total TTC:</span>
                        <span><?php echo formatPrice($invoice['total_amount']); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
