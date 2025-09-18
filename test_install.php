<?php
// Script de test pour vérifier l'installation

// Configuration de la base de données
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'gestion_stock';

echo "<h2>Test de l'installation du système de gestion de stock</h2>";

try {
    // Test de connexion à la base de données
    $conn = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'>✓ Connexion à la base de données réussie</p>";
    
    // Vérifier les tables
    $tables = ['users', 'categories', 'products', 'stock_movements', 'suppliers', 'customers', 'orders', 'order_items', 'invoices', 'invoice_items', 'alerts'];
    
    foreach ($tables as $table) {
        $stmt = $conn->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green;'>✓ Table '$table' existe</p>";
        } else {
            echo "<p style='color: red;'>✗ Table '$table' manquante</p>";
        }
    }
    
    // Vérifier les données de test
    $stmt = $conn->query("SELECT COUNT(*) FROM categories");
    $category_count = $stmt->fetchColumn();
    echo "<p style='color: blue;'>ℹ Nombre de catégories: $category_count</p>";
    
    $stmt = $conn->query("SELECT COUNT(*) FROM products");
    $product_count = $stmt->fetchColumn();
    echo "<p style='color: blue;'>ℹ Nombre de produits: $product_count</p>";
    
    $stmt = $conn->query("SELECT COUNT(*) FROM users");
    $user_count = $stmt->fetchColumn();
    echo "<p style='color: blue;'>ℹ Nombre d'utilisateurs: $user_count</p>";
    
    // Test des fonctions principales
    require_once 'includes/functions.php';
    
    if (function_exists('formatPrice')) {
        echo "<p style='color: green;'>✓ Fonction formatPrice disponible</p>";
    } else {
        echo "<p style='color: red;'>✗ Fonction formatPrice manquante</p>";
    }
    
    if (function_exists('recordStockMovement')) {
        echo "<p style='color: green;'>✓ Fonction recordStockMovement disponible</p>";
    } else {
        echo "<p style='color: red;'>✗ Fonction recordStockMovement manquante</p>";
    }
    
    echo "<h3>Test terminé avec succès!</h3>";
    echo "<p><a href='auth/login.php'>Accéder au système</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Erreur de connexion: " . $e->getMessage() . "</p>";
    echo "<p>Veuillez exécuter le script d'installation d'abord: <a href='install.php'>install.php</a></p>";
}
?>
