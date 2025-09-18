<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect(base_url('auth/login.php'));
}

$page_title = 'Modifier la Facture';

// Récupérer l'ID de la facture
$invoice_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$invoice_id) {
    setFlashMessage('Facture non trouvée.', 'danger');
    redirect(base_url('invoices/index.php'));
}

// Récupérer les détails de la facture
$stmt = $conn->prepare("SELECT * FROM invoices WHERE id = ?");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    setFlashMessage('Facture non trouvée.', 'danger');
    redirect(base_url('invoices/index.php'));
}

// Vérifier si la facture peut être modifiée
if ($invoice['status'] === 'paid') {
    setFlashMessage('Impossible de modifier une facture payée.', 'warning');
    redirect(base_url('invoices/view.php?id=' . $invoice_id));
}

// Récupérer tous les clients
$stmt = $conn->query("SELECT * FROM customers ORDER BY name");
$customers = $stmt->fetchAll();

// Récupérer tous les produits
$stmt = $conn->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.name");
$products = $stmt->fetchAll();

// Récupérer les articles actuels de la facture
$stmt = $conn->prepare("
    SELECT ii.*, p.name as product_name, p.reference as product_reference
    FROM invoice_items ii
    JOIN products p ON ii.product_id = p.id
    WHERE ii.invoice_id = ?
    ORDER BY p.name
");
$stmt->execute([$invoice_id]);
$current_items = $stmt->fetchAll();

// Traitement du formulaire
if ($_POST) {
    try {
        $customer_id = cleanInput($_POST['customer_id']);
        $notes = cleanInput($_POST['notes'] ?? '');
        $payment_method = cleanInput($_POST['payment_method'] ?? '');
        $status = cleanInput($_POST['status'] ?? 'pending');
        
        // Validation des données
        if (empty($customer_id)) {
            throw new Exception("Veuillez sélectionner un client.");
        }
        
        // Calculer le nouveau montant total
        $total_amount = 0;
        $invoice_items = [];
        
        if (isset($_POST['products']) && is_array($_POST['products'])) {
            foreach ($_POST['products'] as $index => $item) {
                if (!empty($item['product_id']) && !empty($item['quantity']) && $item['quantity'] > 0) {
                    $product_id = (int)$item['product_id'];
                    $quantity = (int)$item['quantity'];
                    $unit_price = (float)$item['unit_price'];
                    
                    // Validation des données du produit
                    if ($product_id <= 0 || $quantity <= 0 || $unit_price < 0) {
                        throw new Exception("Données de produit invalides.");
                    }
                    
                    $subtotal = $quantity * $unit_price;
                    $total_amount += $subtotal;
                    
                    $invoice_items[] = [
                        'product_id' => $product_id,
                        'quantity' => $quantity,
                        'unit_price' => $unit_price
                    ];
                }
            }
        }
        
        if (empty($invoice_items)) {
            throw new Exception("Veuillez ajouter au moins un produit à la facture.");
        }
        
        // Commencer la transaction seulement après les validations
        $conn->beginTransaction();
        
        // Mettre à jour la facture
        $stmt = $conn->prepare("UPDATE invoices SET customer_id = ?, total_amount = ?, status = ?, payment_method = ?, notes = ? WHERE id = ?");
        $stmt->execute([$customer_id, $total_amount, $status, $payment_method, $notes, $invoice_id]);
        
        // Supprimer les anciens articles
        $stmt = $conn->prepare("DELETE FROM invoice_items WHERE invoice_id = ?");
        $stmt->execute([$invoice_id]);
        
        // Insérer les nouveaux articles
        $stmt = $conn->prepare("INSERT INTO invoice_items (invoice_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
        foreach ($invoice_items as $item) {
            $stmt->execute([$invoice_id, $item['product_id'], $item['quantity'], $item['unit_price']]);
        }
        
        // Préparer les mouvements de stock si nécessaire
        $stock_movements = [];
        if ($status === 'paid' && $invoice['status'] !== 'paid') {
            foreach ($invoice_items as $item) {
                $stock_movements[] = [
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity']
                ];
            }
        }
        
        $conn->commit();
        
        // Traiter les mouvements de stock après le commit
        if (!empty($stock_movements)) {
            foreach ($stock_movements as $movement) {
                try {
                    recordStockMovement($movement['product_id'], 'out', $movement['quantity'], $_SESSION['user_id'], $invoice['reference'], 'Vente - Facture ' . $invoice['reference']);
                } catch (Exception $stock_error) {
                    // Log l'erreur mais ne pas faire échouer la modification de facture
                    error_log("Erreur mouvement de stock: " . $stock_error->getMessage());
                }
            }
        }
        
        setFlashMessage('Facture modifiée avec succès!', 'success');
        redirect(base_url('invoices/view.php?id=' . $invoice_id));
        
    } catch (Exception $e) {
        // Vérifier si une transaction est active avant de faire rollback
        try {
            if ($conn->inTransaction()) {
                $conn->rollback();
            }
        } catch (Exception $rollback_error) {
            // Ignorer les erreurs de rollback
        }
        setFlashMessage('Erreur lors de la modification de la facture: ' . $e->getMessage(), 'danger');
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Modifier la Facture <?php echo htmlspecialchars($invoice['reference']); ?></h1>
        <a href="view.php?id=<?php echo $invoice['id']; ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour
        </a>
    </div>
    
    <?php displayFlashMessage(); ?>
    
    <form method="POST" id="invoiceForm">
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Informations de la facture</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="customer_id" class="form-label">Client *</label>
                                    <select class="form-select" id="customer_id" name="customer_id" required>
                                        <option value="">Sélectionner un client</option>
                                        <?php foreach ($customers as $customer): ?>
                                            <option value="<?php echo $customer['id']; ?>" <?php echo $customer['id'] == $invoice['customer_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($customer['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Statut</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="pending" <?php echo $invoice['status'] === 'pending' ? 'selected' : ''; ?>>En attente</option>
                                        <option value="paid" <?php echo $invoice['status'] === 'paid' ? 'selected' : ''; ?>>Payée</option>
                                        <option value="cancelled" <?php echo $invoice['status'] === 'cancelled' ? 'selected' : ''; ?>>Annulée</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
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
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo htmlspecialchars($invoice['notes']); ?></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Produits</h5>
                        <button type="button" class="btn btn-sm btn-primary" onclick="addProductRow()">
                            <i class="fas fa-plus me-1"></i>Ajouter un produit
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table" id="productsTable">
                                <thead>
                                    <tr>
                                        <th>Produit</th>
                                        <th>Prix unitaire</th>
                                        <th>Quantité</th>
                                        <th>Sous-total</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Les lignes de produits existantes seront ajoutées ici -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Résumé</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total HT:</span>
                            <span id="totalHT"><?php echo formatPrice($invoice['total_amount']); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>TVA (0%):</span>
                            <span id="totalTVA">0,00 €</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold">
                            <span>Total TTC:</span>
                            <span id="totalTTC"><?php echo formatPrice($invoice['total_amount']); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="d-grid gap-2 mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Sauvegarder les modifications
                    </button>
                    <a href="view.php?id=<?php echo $invoice['id']; ?>" class="btn btn-secondary">Annuler</a>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
const products = <?php echo json_encode($products); ?>;
const currentItems = <?php echo json_encode($current_items); ?>;
let rowCounter = 0;

function addProductRow(productId = '', quantity = '', unitPrice = '') {
    const tbody = document.querySelector('#productsTable tbody');
    const row = document.createElement('tr');
    row.innerHTML = `
        <td>
            <select class="form-select" name="products[${rowCounter}][product_id]" onchange="updatePrice(this, ${rowCounter})" required>
                <option value="">Sélectionner un produit</option>
                ${products.map(product => `<option value="${product.id}" data-price="${product.unit_price}" data-stock="${product.quantity}" ${product.id == productId ? 'selected' : ''}>${product.name} (Stock: ${product.quantity})</option>`).join('')}
            </select>
        </td>
        <td>
            <input type="number" class="form-control" name="products[${rowCounter}][unit_price]" step="0.01" value="${unitPrice}" readonly>
        </td>
        <td>
            <input type="number" class="form-control" name="products[${rowCounter}][quantity]" min="1" value="${quantity}" onchange="updateSubtotal(${rowCounter})" required>
        </td>
        <td>
            <span class="subtotal">0,00 €</span>
        </td>
        <td>
            <button type="button" class="btn btn-sm btn-danger" onclick="removeRow(this)">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;
    tbody.appendChild(row);
    
    // Mettre à jour le sous-total pour cette ligne
    if (quantity && unitPrice) {
        updateSubtotal(rowCounter);
    }
    
    rowCounter++;
}

function updatePrice(select, rowIndex) {
    const selectedOption = select.options[select.selectedIndex];
    const priceInput = select.closest('tr').querySelector('input[name*="unit_price"]');
    const quantityInput = select.closest('tr').querySelector('input[name*="quantity"]');
    
    if (selectedOption.value) {
        const price = selectedOption.getAttribute('data-price');
        const stock = selectedOption.getAttribute('data-stock');
        priceInput.value = price;
        quantityInput.max = stock;
        quantityInput.placeholder = `Max: ${stock}`;
    } else {
        priceInput.value = '';
        quantityInput.max = '';
        quantityInput.placeholder = '';
    }
    updateSubtotal(rowIndex);
}

function updateSubtotal(rowIndex) {
    const row = document.querySelector(`input[name="products[${rowIndex}][quantity]"]`).closest('tr');
    const price = parseFloat(row.querySelector('input[name*="unit_price"]').value) || 0;
    const quantity = parseInt(row.querySelector('input[name*="quantity"]').value) || 0;
    const subtotal = price * quantity;
    
    row.querySelector('.subtotal').textContent = subtotal.toLocaleString('fr-FR', {
        style: 'currency',
        currency: 'EUR'
    });
    
    updateTotals();
}

function removeRow(button) {
    button.closest('tr').remove();
    updateTotals();
}

function updateTotals() {
    let total = 0;
    document.querySelectorAll('.subtotal').forEach(subtotalElement => {
        const subtotalText = subtotalElement.textContent.replace(/[^\d,]/g, '').replace(',', '.');
        total += parseFloat(subtotalText) || 0;
    });
    
    document.getElementById('totalHT').textContent = total.toLocaleString('fr-FR', {
        style: 'currency',
        currency: 'EUR'
    });
    document.getElementById('totalTVA').textContent = '0,00 €';
    document.getElementById('totalTTC').textContent = total.toLocaleString('fr-FR', {
        style: 'currency',
        currency: 'EUR'
    });
}

// Charger les articles existants
document.addEventListener('DOMContentLoaded', function() {
    if (currentItems.length > 0) {
        currentItems.forEach(item => {
            addProductRow(item.product_id, item.quantity, item.unit_price);
        });
    } else {
        addProductRow();
    }
});
</script>

<?php include '../includes/footer.php'; ?>
