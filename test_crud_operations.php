<?php
// Script de test des opérations CRUD

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuration de la base de données
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'gestion_stock';

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <title>Tests des Opérations CRUD</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        .warning { color: orange; }
        .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .test-item { margin: 5px 0; padding: 5px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>";

echo "<h1>Tests des Opérations CRUD</h1>";

$test_results = [];

function addTestResult($test_name, $success, $message = '') {
    global $test_results;
    $test_results[] = [
        'name' => $test_name,
        'success' => $success,
        'message' => $message
    ];
}

// Connexion à la base de données
try {
    $conn = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<div class='test-item success'>✓ Connexion à la base de données établie</div>";
} catch (PDOException $e) {
    echo "<div class='test-item error'>✗ Erreur de connexion: " . $e->getMessage() . "</div>";
    die("Impossible de continuer sans connexion à la base de données");
}

// Inclure les fonctions
require_once 'includes/functions.php';

// Test 1: CRUD Catégories
echo "<div class='test-section'>";
echo "<h2>1. Test CRUD - Catégories</h2>";

try {
    // CREATE - Créer une nouvelle catégorie
    $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
    $stmt->execute(['Test Catégorie', 'Description de test']);
    $category_id = $conn->lastInsertId();
    echo "<div class='test-item success'>✓ CREATE: Catégorie créée (ID: $category_id)</div>";
    addTestResult("Création catégorie", true);
    
    // READ - Lire la catégorie
    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $category = $stmt->fetch();
    if ($category && $category['name'] == 'Test Catégorie') {
        echo "<div class='test-item success'>✓ READ: Catégorie lue correctement</div>";
        addTestResult("Lecture catégorie", true);
    } else {
        echo "<div class='test-item error'>✗ READ: Erreur lecture catégorie</div>";
        addTestResult("Lecture catégorie", false);
    }
    
    // UPDATE - Modifier la catégorie
    $stmt = $conn->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
    $stmt->execute(['Test Catégorie Modifiée', 'Description modifiée', $category_id]);
    
    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $updated_category = $stmt->fetch();
    if ($updated_category && $updated_category['name'] == 'Test Catégorie Modifiée') {
        echo "<div class='test-item success'>✓ UPDATE: Catégorie modifiée correctement</div>";
        addTestResult("Modification catégorie", true);
    } else {
        echo "<div class='test-item error'>✗ UPDATE: Erreur modification catégorie</div>";
        addTestResult("Modification catégorie", false);
    }
    
    // DELETE - Supprimer la catégorie (après avoir testé les produits)
    // On garde l'ID pour plus tard
    
} catch (PDOException $e) {
    echo "<div class='test-item error'>✗ Erreur CRUD catégories: " . $e->getMessage() . "</div>";
    addTestResult("CRUD catégories", false, $e->getMessage());
}

echo "</div>";

// Test 2: CRUD Produits
echo "<div class='test-section'>";
echo "<h2>2. Test CRUD - Produits</h2>";

try {
    // CREATE - Créer un nouveau produit
    $stmt = $conn->prepare("INSERT INTO products (reference, name, description, category_id, unit_price, quantity, min_quantity) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute(['TESTPROD001', 'Produit Test CRUD', 'Description test CRUD', $category_id, 99.99, 50, 10]);
    $product_id = $conn->lastInsertId();
    echo "<div class='test-item success'>✓ CREATE: Produit créé (ID: $product_id)</div>";
    addTestResult("Création produit", true);
    
    // READ - Lire le produit avec JOIN
    $stmt = $conn->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ?
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    if ($product && $product['reference'] == 'TESTPROD001') {
        echo "<div class='test-item success'>✓ READ: Produit lu avec JOIN (Catégorie: {$product['category_name']})</div>";
        addTestResult("Lecture produit avec JOIN", true);
    } else {
        echo "<div class='test-item error'>✗ READ: Erreur lecture produit</div>";
        addTestResult("Lecture produit avec JOIN", false);
    }
    
    // UPDATE - Modifier le produit
    $stmt = $conn->prepare("UPDATE products SET name = ?, unit_price = ?, quantity = ? WHERE id = ?");
    $stmt->execute(['Produit Test CRUD Modifié', 149.99, 75, $product_id]);
    
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $updated_product = $stmt->fetch();
    if ($updated_product && $updated_product['unit_price'] == 149.99) {
        echo "<div class='test-item success'>✓ UPDATE: Produit modifié (nouveau prix: {$updated_product['unit_price']}€)</div>";
        addTestResult("Modification produit", true);
    } else {
        echo "<div class='test-item error'>✗ UPDATE: Erreur modification produit</div>";
        addTestResult("Modification produit", false);
    }
    
} catch (PDOException $e) {
    echo "<div class='test-item error'>✗ Erreur CRUD produits: " . $e->getMessage() . "</div>";
    addTestResult("CRUD produits", false, $e->getMessage());
}

echo "</div>";

// Test 3: Test des mouvements de stock
echo "<div class='test-section'>";
echo "<h2>3. Test des Mouvements de Stock</h2>";

try {
    // Récupérer un utilisateur pour les mouvements
    $stmt = $conn->query("SELECT id FROM users LIMIT 1");
    $user = $stmt->fetch();
    $user_id = $user['id'];
    
    // Test de la fonction recordStockMovement
    if (function_exists('recordStockMovement')) {
        // Mouvement d'entrée
        $result_in = recordStockMovement($product_id, 'in', 25, $user_id, 'TEST-IN-001', 'Test entrée stock');
        if ($result_in) {
            echo "<div class='test-item success'>✓ Mouvement d'entrée enregistré (+25)</div>";
            addTestResult("Mouvement entrée", true);
        } else {
            echo "<div class='test-item error'>✗ Erreur mouvement d'entrée</div>";
            addTestResult("Mouvement entrée", false);
        }
        
        // Vérifier la mise à jour du stock
        $stmt = $conn->prepare("SELECT quantity FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $new_quantity = $stmt->fetchColumn();
        if ($new_quantity == 100) { // 75 + 25
            echo "<div class='test-item success'>✓ Stock mis à jour correctement (nouveau stock: $new_quantity)</div>";
            addTestResult("Mise à jour stock entrée", true);
        } else {
            echo "<div class='test-item error'>✗ Stock non mis à jour (stock: $new_quantity, attendu: 100)</div>";
            addTestResult("Mise à jour stock entrée", false);
        }
        
        // Mouvement de sortie
        $result_out = recordStockMovement($product_id, 'out', 15, $user_id, 'TEST-OUT-001', 'Test sortie stock');
        if ($result_out) {
            echo "<div class='test-item success'>✓ Mouvement de sortie enregistré (-15)</div>";
            addTestResult("Mouvement sortie", true);
        } else {
            echo "<div class='test-item error'>✗ Erreur mouvement de sortie</div>";
            addTestResult("Mouvement sortie", false);
        }
        
        // Vérifier la mise à jour du stock
        $stmt = $conn->prepare("SELECT quantity FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $final_quantity = $stmt->fetchColumn();
        if ($final_quantity == 85) { // 100 - 15
            echo "<div class='test-item success'>✓ Stock mis à jour correctement (stock final: $final_quantity)</div>";
            addTestResult("Mise à jour stock sortie", true);
        } else {
            echo "<div class='test-item error'>✗ Stock non mis à jour (stock: $final_quantity, attendu: 85)</div>";
            addTestResult("Mise à jour stock sortie", false);
        }
        
        // Test de sortie avec stock insuffisant
        $result_insufficient = recordStockMovement($product_id, 'out', 200, $user_id, 'TEST-FAIL-001', 'Test stock insuffisant');
        if (!$result_insufficient) {
            echo "<div class='test-item success'>✓ Protection stock insuffisant fonctionne</div>";
            addTestResult("Protection stock insuffisant", true);
        } else {
            echo "<div class='test-item error'>✗ Protection stock insuffisant défaillante</div>";
            addTestResult("Protection stock insuffisant", false);
        }
        
    } else {
        echo "<div class='test-item error'>✗ Fonction recordStockMovement non disponible</div>";
        addTestResult("Fonction mouvements stock", false);
    }
    
} catch (Exception $e) {
    echo "<div class='test-item error'>✗ Erreur mouvements de stock: " . $e->getMessage() . "</div>";
    addTestResult("Mouvements de stock", false, $e->getMessage());
}

echo "</div>";

// Test 4: Test des requêtes complexes
echo "<div class='test-section'>";
echo "<h2>4. Test des Requêtes Complexes</h2>";

try {
    // Requête avec agrégation
    $stmt = $conn->query("
        SELECT 
            c.name as category_name,
            COUNT(p.id) as product_count,
            SUM(p.quantity * p.unit_price) as total_value
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id
        GROUP BY c.id, c.name
        ORDER BY total_value DESC
    ");
    $stats = $stmt->fetchAll();
    
    if (count($stats) > 0) {
        echo "<div class='test-item success'>✓ Requête d'agrégation réussie (" . count($stats) . " catégories)</div>";
        addTestResult("Requête agrégation", true);
        
        echo "<table>";
        echo "<tr><th>Catégorie</th><th>Nb Produits</th><th>Valeur Totale</th></tr>";
        foreach ($stats as $stat) {
            $value = $stat['total_value'] ? number_format($stat['total_value'], 2) . '€' : '0€';
            echo "<tr><td>{$stat['category_name']}</td><td>{$stat['product_count']}</td><td>$value</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='test-item error'>✗ Requête d'agrégation échouée</div>";
        addTestResult("Requête agrégation", false);
    }
    
    // Requête historique des mouvements
    $stmt = $conn->query("
        SELECT 
            sm.type,
            sm.quantity,
            sm.created_at,
            p.name as product_name,
            u.username
        FROM stock_movements sm
        JOIN products p ON sm.product_id = p.id
        JOIN users u ON sm.user_id = u.id
        ORDER BY sm.created_at DESC
        LIMIT 10
    ");
    $movements = $stmt->fetchAll();
    
    if (count($movements) > 0) {
        echo "<div class='test-item success'>✓ Requête historique mouvements réussie (" . count($movements) . " mouvements)</div>";
        addTestResult("Requête historique", true);
        
        echo "<table>";
        echo "<tr><th>Type</th><th>Produit</th><th>Quantité</th><th>Date</th><th>Utilisateur</th></tr>";
        foreach (array_slice($movements, 0, 5) as $movement) {
            $type_badge = $movement['type'] == 'in' ? 'Entrée' : 'Sortie';
            echo "<tr><td>$type_badge</td><td>{$movement['product_name']}</td><td>{$movement['quantity']}</td><td>{$movement['created_at']}</td><td>{$movement['username']}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='test-item info'>ℹ Aucun mouvement trouvé (normal si première installation)</div>";
        addTestResult("Requête historique", true);
    }
    
} catch (PDOException $e) {
    echo "<div class='test-item error'>✗ Erreur requêtes complexes: " . $e->getMessage() . "</div>";
    addTestResult("Requêtes complexes", false, $e->getMessage());
}

echo "</div>";

// Test 5: Nettoyage et suppression
echo "<div class='test-section'>";
echo "<h2>5. Test de Suppression (Nettoyage)</h2>";

try {
    // Supprimer les mouvements de test
    $stmt = $conn->prepare("DELETE FROM stock_movements WHERE product_id = ?");
    $stmt->execute([$product_id]);
    echo "<div class='test-item success'>✓ Mouvements de test supprimés</div>";
    
    // DELETE - Supprimer le produit de test
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    
    $stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $count = $stmt->fetchColumn();
    if ($count == 0) {
        echo "<div class='test-item success'>✓ DELETE: Produit supprimé correctement</div>";
        addTestResult("Suppression produit", true);
    } else {
        echo "<div class='test-item error'>✗ DELETE: Erreur suppression produit</div>";
        addTestResult("Suppression produit", false);
    }
    
    // DELETE - Supprimer la catégorie de test
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    
    $stmt = $conn->prepare("SELECT COUNT(*) FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $count = $stmt->fetchColumn();
    if ($count == 0) {
        echo "<div class='test-item success'>✓ DELETE: Catégorie supprimée correctement</div>";
        addTestResult("Suppression catégorie", true);
    } else {
        echo "<div class='test-item error'>✗ DELETE: Erreur suppression catégorie</div>";
        addTestResult("Suppression catégorie", false);
    }
    
} catch (PDOException $e) {
    echo "<div class='test-item error'>✗ Erreur suppression: " . $e->getMessage() . "</div>";
    addTestResult("Nettoyage", false, $e->getMessage());
}

echo "</div>";

// Résumé final
echo "<div class='test-section'>";
echo "<h2>Résumé des Tests CRUD</h2>";

$total_tests = count($test_results);
$successful_tests = array_filter($test_results, function($test) { return $test['success']; });
$success_count = count($successful_tests);

echo "<div class='test-item info'>Total des tests CRUD: $total_tests</div>";
echo "<div class='test-item success'>Tests réussis: $success_count</div>";
echo "<div class='test-item " . ($total_tests - $success_count > 0 ? 'error' : 'success') . "'>Tests échoués: " . ($total_tests - $success_count) . "</div>";

echo "<h3>Détails des Tests CRUD:</h3>";
echo "<table>";
echo "<tr><th>Test</th><th>Résultat</th><th>Message</th></tr>";

foreach ($test_results as $test) {
    $status_class = $test['success'] ? 'success' : 'error';
    $status_text = $test['success'] ? '✓ Réussi' : '✗ Échoué';
    
    echo "<tr>";
    echo "<td>{$test['name']}</td>";
    echo "<td class='$status_class'>$status_text</td>";
    echo "<td>{$test['message']}</td>";
    echo "</tr>";
}

echo "</table>";

$success_rate = ($success_count / $total_tests) * 100;

if ($success_rate >= 90) {
    echo "<div style='background: #d4edda; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #155724; margin: 0;'>🎉 Excellent! Toutes les opérations CRUD fonctionnent parfaitement!</h3>";
    echo "<p style='margin: 10px 0 0 0;'>Taux de réussite: " . round($success_rate, 1) . "%</p>";
    echo "</div>";
} elseif ($success_rate >= 75) {
    echo "<div style='background: #fff3cd; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #856404; margin: 0;'>⚠️ Bon! La plupart des opérations CRUD fonctionnent</h3>";
    echo "<p style='margin: 10px 0 0 0;'>Taux de réussite: " . round($success_rate, 1) . "% - Quelques améliorations possibles</p>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #721c24; margin: 0;'>❌ Problèmes détectés dans les opérations CRUD</h3>";
    echo "<p style='margin: 10px 0 0 0;'>Taux de réussite: " . round($success_rate, 1) . "% - Corrections nécessaires</p>";
    echo "</div>";
}

echo "</div>";

echo "<p><a href='test_complete.php'>← Tests complets</a> | <a href='test_web_functions.php'>Tests web →</a> | <a href='auth/login.php'>Accéder au système →</a></p>";

echo "</body></html>";
?>
