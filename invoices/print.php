<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect(base_url('auth/login.php'));
}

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
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture <?php echo htmlspecialchars($invoice['reference']); ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            .page-break {
                page-break-after: always;
            }
            body {
                font-size: 12px;
            }
            .container {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
        }
        
        .invoice-header {
            border-bottom: 3px solid #007bff;
            margin-bottom: 30px;
            padding-bottom: 20px;
        }
        
        .company-info {
            text-align: right;
        }
        
        .invoice-details {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        
        .customer-info {
            background-color: #e9ecef;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        
        .invoice-table th {
            background-color: #007bff;
            color: white;
        }
        
        .total-section {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
        }
        
        .status-badge {
            font-size: 1.2em;
            padding: 8px 16px;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <!-- Boutons d'action -->
        <div class="no-print mb-4">
            <div class="d-flex justify-content-between">
                <a href="view.php?id=<?php echo $invoice['id']; ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Retour
                </a>
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print me-2"></i>Imprimer
                </button>
            </div>
        </div>
        
        <!-- En-tête de la facture -->
        <div class="invoice-header">
            <div class="row">
                <div class="col-md-6">
                    <h1 class="text-primary"><?php echo SITE_NAME; ?></h1>
                    <p class="mb-1">Système de Gestion de Stock</p>
                    <p class="mb-1">123 Rue de l'Exemple</p>
                    <p class="mb-1">75000 Paris, France</p>
                    <p class="mb-0">Tél: +33 1 23 45 67 89</p>
                </div>
                <div class="col-md-6 company-info">
                    <h2 class="text-primary mb-3">FACTURE</h2>
                    <p class="mb-1"><strong>N° <?php echo htmlspecialchars($invoice['reference']); ?></strong></p>
                    <p class="mb-1">Date: <?php echo formatDate($invoice['created_at'], 'd/m/Y'); ?></p>
                    <span class="badge status-badge bg-<?php 
                        echo $invoice['status'] === 'paid' ? 'success' : 
                            ($invoice['status'] === 'pending' ? 'warning' : 'danger'); 
                    ?>">
                        <?php echo ucfirst($invoice['status']); ?>
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Informations client -->
        <div class="customer-info">
            <h5 class="mb-3">Facturé à:</h5>
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-1"><strong><?php echo htmlspecialchars($invoice['customer_name']); ?></strong></p>
                    <p class="mb-1"><?php echo nl2br(htmlspecialchars($invoice['customer_address'])); ?></p>
                </div>
                <div class="col-md-6">
                    <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($invoice['customer_email']); ?></p>
                    <p class="mb-1"><strong>Téléphone:</strong> <?php echo htmlspecialchars($invoice['customer_phone']); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Détails de la facture -->
        <div class="invoice-details">
            <div class="row">
                <div class="col-md-4">
                    <p class="mb-1"><strong>Référence:</strong> <?php echo htmlspecialchars($invoice['reference']); ?></p>
                    <p class="mb-0"><strong>Date de création:</strong> <?php echo formatDate($invoice['created_at'], 'd/m/Y H:i'); ?></p>
                </div>
                <div class="col-md-4">
                    <?php if ($invoice['payment_method']): ?>
                    <p class="mb-1"><strong>Méthode de paiement:</strong> <?php echo htmlspecialchars($invoice['payment_method']); ?></p>
                    <?php endif; ?>
                    <?php if ($invoice['updated_at'] !== $invoice['created_at']): ?>
                    <p class="mb-0"><strong>Dernière modification:</strong> <?php echo formatDate($invoice['updated_at'], 'd/m/Y H:i'); ?></p>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <p class="mb-0"><strong>Montant total:</strong> <span class="text-primary fw-bold"><?php echo formatPrice($invoice['total_amount']); ?></span></p>
                </div>
            </div>
        </div>
        
        <!-- Articles de la facture -->
        <div class="table-responsive mb-4">
            <table class="table table-bordered invoice-table">
                <thead>
                    <tr>
                        <th>Réf.</th>
                        <th>Description</th>
                        <th class="text-center">Qté</th>
                        <th class="text-end">Prix unitaire</th>
                        <th class="text-end">Montant</th>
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
                        <td class="text-center"><?php echo $item['quantity']; ?></td>
                        <td class="text-end"><?php echo formatPrice($item['unit_price']); ?></td>
                        <td class="text-end"><?php echo formatPrice($subtotal); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Section totaux -->
        <div class="row">
            <div class="col-md-6">
                <?php if ($invoice['notes']): ?>
                <div class="mb-4">
                    <h6>Notes:</h6>
                    <p class="text-muted"><?php echo nl2br(htmlspecialchars($invoice['notes'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <div class="total-section">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Sous-total HT:</span>
                        <span><?php echo formatPrice($total); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>TVA (0%):</span>
                        <span>0,00 €</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Remise:</span>
                        <span>0,00 €</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>Total TTC:</span>
                        <span class="text-primary"><?php echo formatPrice($total); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Informations de paiement -->
        <div class="mt-5 pt-4 border-top">
            <div class="row">
                <div class="col-md-6">
                    <h6>Conditions de paiement:</h6>
                    <p class="small text-muted">
                        Paiement à réception de facture.<br>
                        En cas de retard de paiement, des pénalités de 3 fois le taux d'intérêt légal seront appliquées.
                    </p>
                </div>
                <div class="col-md-6">
                    <h6>Informations légales:</h6>
                    <p class="small text-muted">
                        <?php echo SITE_NAME; ?><br>
                        SIRET: 123 456 789 00012<br>
                        TVA non applicable - Article 293B du CGI
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Pied de page -->
        <div class="text-center mt-4 pt-3 border-top">
            <p class="small text-muted mb-0">
                Merci pour votre confiance ! - <?php echo SITE_NAME; ?> - 
                Généré le <?php echo date('d/m/Y à H:i'); ?>
            </p>
        </div>
    </div>
    
    <script>
        // Auto-print si demandé
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('auto_print') === '1') {
            window.onload = function() {
                window.print();
            };
        }
    </script>
</body>
</html>
