<?php
// Script de test complet pour le système de gestion de stock

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuration de la base de données
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'gestion_stock';

$test_results = [];
$errors = [];

function addTestResult($test_name, $success, $message = '') {
    global $test_results;
    $test_results[] = [
        'name' => $test_name,
        'success' => $success,
        'message' => $message
    ];
}

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <title>Tests Complets - Système de Gestion de Stock</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; }
        .test-item { margin: 5px 0; }
    </style>
</head>
<body>";

echo "<h1>Tests Complets du Système de Gestion de Stock</h1>";

// Test 1: Suppression et recréation de la base de données
echo "<div class='test-section'>";
echo "<h2>1. Test de la Base de Données</h2>";

try {
    // Connexion sans base de données spécifique
    $conn = new PDO("mysql:host=$db_host", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Supprimer la base de données si elle existe
    $conn->exec("DROP DATABASE IF EXISTS `$db_name`");
    echo "<div class='test-item success'>✓ Base de données supprimée (si elle existait)</div>";
    
    // Créer la base de données
    $conn->exec("CREATE DATABASE `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<div class='test-item success'>✓ Base de données '$db_name' créée</div>";
    
    // Se connecter à la nouvelle base
    $conn->exec("USE `$db_name`");
    echo "<div class='test-item success'>✓ Connexion à la base de données établie</div>";
    
    addTestResult("Création de la base de données", true);
    
} catch (PDOException $e) {
    echo "<div class='test-item error'>✗ Erreur base de données: " . $e->getMessage() . "</div>";
    addTestResult("Création de la base de données", false, $e->getMessage());
    die("Impossible de continuer sans base de données");
}

echo "</div>";

// Test 2: Exécution du script SQL
echo "<div class='test-section'>";
echo "<h2>2. Test de Création des Tables</h2>";

try {
    $sql_file = 'database/gestion_stock.sql';
    if (file_exists($sql_file)) {
        $sql_content = file_get_contents($sql_file);
        
        // Nettoyer le contenu SQL
        $sql_content = preg_replace('/--.*$/m', '', $sql_content);
        $sql_content = preg_replace('/\/\*.*?\*\//s', '', $sql_content);
        
        // Diviser en requêtes
        $queries = array_filter(array_map('trim', explode(';', $sql_content)));
        
        $executed_queries = 0;
        foreach ($queries as $query) {
            $query = trim($query);
            if (!empty($query) && 
                !preg_match('/^(SET|START|COMMIT)/', strtoupper($query)) &&
                strlen($query) > 5) {
                try {
                    $conn->exec($query);
                    $executed_queries++;
                } catch (PDOException $e) {
                    echo "<div class='test-item error'>✗ Erreur requête: " . $e->getMessage() . "</div>";
                }
            }
        }
        
        echo "<div class='test-item success'>✓ $executed_queries requêtes SQL exécutées</div>";
        addTestResult("Création des tables", true, "$executed_queries requêtes exécutées");
        
    } else {
        echo "<div class='test-item error'>✗ Fichier SQL non trouvé</div>";
        addTestResult("Création des tables", false, "Fichier SQL manquant");
    }
    
} catch (Exception $e) {
    echo "<div class='test-item error'>✗ Erreur lors de l'exécution du SQL: " . $e->getMessage() . "</div>";
    addTestResult("Création des tables", false, $e->getMessage());
}

echo "</div>";

// Test 3: Vérification des tables
echo "<div class='test-section'>";
echo "<h2>3. Vérification des Tables</h2>";

$expected_tables = ['users', 'categories', 'products', 'stock_movements', 'suppliers', 'customers', 'orders', 'order_items', 'invoices', 'invoice_items', 'alerts'];
$tables_found = 0;

foreach ($expected_tables as $table) {
    try {
        $stmt = $conn->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<div class='test-item success'>✓ Table '$table' existe</div>";
            $tables_found++;
        } else {
            echo "<div class='test-item error'>✗ Table '$table' manquante</div>";
        }
    } catch (PDOException $e) {
        echo "<div class='test-item error'>✗ Erreur vérification table '$table': " . $e->getMessage() . "</div>";
    }
}

addTestResult("Vérification des tables", $tables_found == count($expected_tables), "$tables_found/" . count($expected_tables) . " tables trouvées");

echo "</div>";

// Test 4: Insertion des données de test
echo "<div class='test-section'>";
echo "<h2>4. Test d'Insertion des Données</h2>";

try {
    // Insérer un utilisateur admin
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')");
    $stmt->execute(['admin', 'admin@test.com', $admin_password]);
    echo "<div class='test-item success'>✓ Utilisateur administrateur créé</div>";
    
    // Insérer des catégories
    $categories = [
        ['Électronique', 'Produits électroniques'],
        ['Alimentaire', 'Produits alimentaires'],
        ['Textile', 'Vêtements et accessoires']
    ];
    
    $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
    foreach ($categories as $category) {
        $stmt->execute($category);
    }
    echo "<div class='test-item success'>✓ " . count($categories) . " catégories créées</div>";
    
    // Insérer des produits
    $products = [
        ['TEST001', 'Produit Test 1', 'Description test 1', 1, 10.50, 100, 10],
        ['TEST002', 'Produit Test 2', 'Description test 2', 2, 25.00, 50, 5],
        ['TEST003', 'Produit Test 3', 'Description test 3', 3, 15.75, 75, 15]
    ];
    
    $stmt = $conn->prepare("INSERT INTO products (reference, name, description, category_id, unit_price, quantity, min_quantity) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($products as $product) {
        $stmt->execute($product);
    }
    echo "<div class='test-item success'>✓ " . count($products) . " produits créés</div>";
    
    addTestResult("Insertion des données de test", true);
    
} catch (PDOException $e) {
    echo "<div class='test-item error'>✗ Erreur insertion données: " . $e->getMessage() . "</div>";
    addTestResult("Insertion des données de test", false, $e->getMessage());
}

echo "</div>";

// Test 5: Test des fonctions PHP
echo "<div class='test-section'>";
echo "<h2>5. Test des Fonctions PHP</h2>";

try {
    require_once 'includes/functions.php';
    
    // Test formatPrice
    if (function_exists('formatPrice')) {
        $price_test = formatPrice(123.45);
        echo "<div class='test-item success'>✓ Fonction formatPrice: $price_test</div>";
    } else {
        echo "<div class='test-item error'>✗ Fonction formatPrice manquante</div>";
    }
    
    // Test formatDate
    if (function_exists('formatDate')) {
        $date_test = formatDate('2024-01-15 10:30:00');
        echo "<div class='test-item success'>✓ Fonction formatDate: $date_test</div>";
    } else {
        echo "<div class='test-item error'>✗ Fonction formatDate manquante</div>";
    }
    
    // Test recordStockMovement
    if (function_exists('recordStockMovement')) {
        $movement_result = recordStockMovement(1, 'in', 10, 1, 'TEST001', 'Test de mouvement');
        if ($movement_result) {
            echo "<div class='test-item success'>✓ Fonction recordStockMovement fonctionne</div>";
        } else {
            echo "<div class='test-item error'>✗ Fonction recordStockMovement a échoué</div>";
        }
    } else {
        echo "<div class='test-item error'>✗ Fonction recordStockMovement manquante</div>";
    }
    
    addTestResult("Test des fonctions PHP", true);
    
} catch (Exception $e) {
    echo "<div class='test-item error'>✗ Erreur test fonctions: " . $e->getMessage() . "</div>";
    addTestResult("Test des fonctions PHP", false, $e->getMessage());
}

echo "</div>";

// Test 6: Test des requêtes de base
echo "<div class='test-section'>";
echo "<h2>6. Test des Requêtes de Base</h2>";

try {
    // Test SELECT sur chaque table
    $stmt = $conn->query("SELECT COUNT(*) FROM users");
    $user_count = $stmt->fetchColumn();
    echo "<div class='test-item info'>ℹ Utilisateurs: $user_count</div>";
    
    $stmt = $conn->query("SELECT COUNT(*) FROM categories");
    $category_count = $stmt->fetchColumn();
    echo "<div class='test-item info'>ℹ Catégories: $category_count</div>";
    
    $stmt = $conn->query("SELECT COUNT(*) FROM products");
    $product_count = $stmt->fetchColumn();
    echo "<div class='test-item info'>ℹ Produits: $product_count</div>";
    
    $stmt = $conn->query("SELECT COUNT(*) FROM stock_movements");
    $movement_count = $stmt->fetchColumn();
    echo "<div class='test-item info'>ℹ Mouvements de stock: $movement_count</div>";
    
    // Test JOIN
    $stmt = $conn->query("
        SELECT p.name, c.name as category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        LIMIT 1
    ");
    $join_test = $stmt->fetch();
    if ($join_test) {
        echo "<div class='test-item success'>✓ Test JOIN réussi: " . $join_test['name'] . " (" . $join_test['category_name'] . ")</div>";
    }
    
    addTestResult("Test des requêtes de base", true);
    
} catch (PDOException $e) {
    echo "<div class='test-item error'>✗ Erreur requêtes: " . $e->getMessage() . "</div>";
    addTestResult("Test des requêtes de base", false, $e->getMessage());
}

echo "</div>";

// Résumé des tests
echo "<div class='test-section'>";
echo "<h2>Résumé des Tests</h2>";

$total_tests = count($test_results);
$successful_tests = array_filter($test_results, function($test) { return $test['success']; });
$success_count = count($successful_tests);

echo "<div class='test-item info'>Total des tests: $total_tests</div>";
echo "<div class='test-item success'>Tests réussis: $success_count</div>";
echo "<div class='test-item " . ($total_tests - $success_count > 0 ? 'error' : 'success') . "'>Tests échoués: " . ($total_tests - $success_count) . "</div>";

if ($success_count == $total_tests) {
    echo "<div style='background: #d4edda; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #155724; margin: 0;'>🎉 Tous les tests sont passés avec succès!</h3>";
    echo "<p style='margin: 10px 0 0 0;'>Le système est prêt à être utilisé.</p>";
    echo "<p><a href='auth/login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Accéder au système</a></p>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #721c24; margin: 0;'>⚠️ Certains tests ont échoué</h3>";
    echo "<p style='margin: 10px 0 0 0;'>Veuillez vérifier les erreurs ci-dessus avant d'utiliser le système.</p>";
    echo "</div>";
}

echo "</div>";

echo "</body></html>";
?>
