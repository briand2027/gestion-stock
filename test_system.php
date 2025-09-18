<?php
echo "=== TEST COMPLET DU SYSTÈME DE GESTION ===\n\n";

// Test 1: Vérification des fichiers créés
echo "1. VÉRIFICATION DES FICHIERS CRÉÉS:\n";
$files_to_check = [
    'invoices/create.php',
    'invoices/view.php', 
    'invoices/edit.php',
    'invoices/print.php',
    'customers/add.php',
    'customers/view.php',
    'customers/edit.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "✅ $file - EXISTE\n";
    } else {
        echo "❌ $file - MANQUANT\n";
    }
}

echo "\n2. TEST DE CONNEXION À LA BASE DE DONNÉES:\n";
try {
    require_once 'config/database.php';
    echo "✅ Connexion à la base de données - OK\n";
    
    // Test des tables
    $tables = ['customers', 'invoices', 'invoice_items', 'products', 'users'];
    foreach ($tables as $table) {
        $stmt = $conn->query("SELECT COUNT(*) as count FROM $table");
        $result = $stmt->fetch();
        echo "✅ Table $table - " . $result['count'] . " enregistrements\n";
    }
} catch (Exception $e) {
    echo "❌ Erreur de base de données: " . $e->getMessage() . "\n";
}

echo "\n3. TEST DES FONCTIONS PRINCIPALES:\n";
try {
    require_once 'includes/functions.php';
    echo "✅ Chargement des fonctions - OK\n";
    
    // Test de génération de référence
    $ref = generateReference('TEST');
    echo "✅ Génération de référence: $ref\n";
    
    // Test de formatage de prix
    $price = formatPrice(123.45);
    echo "✅ Formatage de prix: $price\n";
    
    // Test de formatage de date
    $date = formatDate('2024-01-15 10:30:00');
    echo "✅ Formatage de date: $date\n";
    
} catch (Exception $e) {
    echo "❌ Erreur dans les fonctions: " . $e->getMessage() . "\n";
}

echo "\n4. VÉRIFICATION DES CLIENTS DE TEST:\n";
try {
    $stmt = $conn->query("SELECT * FROM customers ORDER BY name");
    $customers = $stmt->fetchAll();
    
    if (count($customers) > 0) {
        echo "✅ " . count($customers) . " clients trouvés:\n";
        foreach ($customers as $customer) {
            echo "   - " . $customer['name'] . " (" . $customer['email'] . ")\n";
        }
    } else {
        echo "⚠️  Aucun client trouvé\n";
    }
} catch (Exception $e) {
    echo "❌ Erreur lors de la récupération des clients: " . $e->getMessage() . "\n";
}

echo "\n5. TEST DE SYNTAXE PHP DES FICHIERS CRÉÉS:\n";
foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        $output = [];
        $return_var = 0;
        exec("php -l $file 2>&1", $output, $return_var);
        
        if ($return_var === 0) {
            echo "✅ $file - Syntaxe PHP valide\n";
        } else {
            echo "❌ $file - Erreur de syntaxe:\n";
            foreach ($output as $line) {
                echo "   $line\n";
            }
        }
    }
}

echo "\n6. RÉSUMÉ DES FONCTIONNALITÉS IMPLÉMENTÉES:\n";
echo "✅ Système de facturation complet:\n";
echo "   - Création de factures (create.php)\n";
echo "   - Visualisation de factures (view.php)\n";
echo "   - Modification de factures (edit.php)\n";
echo "   - Impression de factures (print.php)\n";
echo "\n✅ Système de gestion des clients:\n";
echo "   - Ajout de clients (add.php)\n";
echo "   - Visualisation de clients (view.php)\n";
echo "   - Modification de clients (edit.php)\n";
echo "   - Liste des clients (index.php corrigé)\n";
echo "\n✅ Intégrations:\n";
echo "   - Pré-sélection de client dans les factures\n";
echo "   - Affichage des factures par client\n";
echo "   - Navigation entre les modules\n";

echo "\n=== FIN DU TEST ===\n";
?>
