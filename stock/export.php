<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

// Récupérer les filtres de l'URL
$product_filter = $_GET['product'] ?? '';
$type_filter = $_GET['type'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Construction de la requête avec filtres
$where_conditions = [];
$params = [];

if (!empty($product_filter) && is_numeric($product_filter)) {
    $where_conditions[] = "sm.product_id = ?";
    $params[] = $product_filter;
}

if (!empty($type_filter) && in_array($type_filter, ['in', 'out'])) {
    $where_conditions[] = "sm.type = ?";
    $params[] = $type_filter;
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(sm.created_at) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(sm.created_at) <= ?";
    $params[] = $date_to;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Récupérer les mouvements
try {
    $sql = "
        SELECT 
            sm.created_at,
            p.reference as product_reference,
            p.name as product_name,
            c.name as category_name,
            CASE 
                WHEN sm.type = 'in' THEN 'Entrée'
                ELSE 'Sortie'
            END as movement_type,
            sm.quantity,
            sm.reference_document,
            sm.notes,
            u.username
        FROM stock_movements sm
        JOIN products p ON sm.product_id = p.id
        JOIN categories c ON p.category_id = c.id
        JOIN users u ON sm.user_id = u.id
        $where_clause
        ORDER BY sm.created_at DESC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $movements = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Erreur lors de la récupération des données.");
}

// Définir les en-têtes pour le téléchargement
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename=mouvements_stock_' . date('Y-m-d_His') . '.xls');
header('Pragma: no-cache');
header('Expires: 0');

// Créer le contenu Excel
$excel_content = "<?xml version='1.0' encoding='UTF-8'?>
<?mso-application progid='Excel.Sheet'?>
<Workbook xmlns='urn:schemas-microsoft-com:office:spreadsheet' xmlns:x='urn:schemas-microsoft-com:office:excel' xmlns:ss='urn:schemas-microsoft-com:office:spreadsheet' xmlns:html='http://www.w3.org/TR/REC-html40'>
<Worksheet ss:Name='Mouvements de Stock'>
<Table>";

// En-têtes des colonnes
$headers = [
    'Date',
    'Référence Produit',
    'Nom Produit',
    'Catégorie',
    'Type',
    'Quantité',
    'Document',
    'Notes',
    'Utilisateur'
];

// Ajouter les en-têtes
$excel_content .= "<Row>";
foreach ($headers as $header) {
    $excel_content .= "<Cell><Data ss:Type='String'>" . htmlspecialchars($header) . "</Data></Cell>";
}
$excel_content .= "</Row>";

// Ajouter les données
foreach ($movements as $movement) {
    $excel_content .= "<Row>";
    
    // Date
    $excel_content .= "<Cell><Data ss:Type='String'>" . date('d/m/Y H:i', strtotime($movement['created_at'])) . "</Data></Cell>";
    
    // Référence Produit
    $excel_content .= "<Cell><Data ss:Type='String'>" . htmlspecialchars($movement['product_reference']) . "</Data></Cell>";
    
    // Nom Produit
    $excel_content .= "<Cell><Data ss:Type='String'>" . htmlspecialchars($movement['product_name']) . "</Data></Cell>";
    
    // Catégorie
    $excel_content .= "<Cell><Data ss:Type='String'>" . htmlspecialchars($movement['category_name']) . "</Data></Cell>";
    
    // Type
    $excel_content .= "<Cell><Data ss:Type='String'>" . htmlspecialchars($movement['movement_type']) . "</Data></Cell>";
    
    // Quantité
    $excel_content .= "<Cell><Data ss:Type='Number'>" . $movement['quantity'] . "</Data></Cell>";
    
    // Document
    $excel_content .= "<Cell><Data ss:Type='String'>" . htmlspecialchars($movement['reference_document'] ?? '') . "</Data></Cell>";
    
    // Notes
    $excel_content .= "<Cell><Data ss:Type='String'>" . htmlspecialchars($movement['notes'] ?? '') . "</Data></Cell>";
    
    // Utilisateur
    $excel_content .= "<Cell><Data ss:Type='String'>" . htmlspecialchars($movement['username']) . "</Data></Cell>";
    
    $excel_content .= "</Row>";
}

// Fermer le document Excel
$excel_content .= "</Table></Worksheet></Workbook>";

// Envoyer le contenu
echo $excel_content;
exit;
?>
