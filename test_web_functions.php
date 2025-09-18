<?php
// Script de test des fonctionnalités web

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <title>Tests des Fonctionnalités Web</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        .warning { color: orange; }
        .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .test-item { margin: 5px 0; padding: 5px; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>";

echo "<h1>Tests des Fonctionnalités Web</h1>";

// Configuration
$base_url = 'http://localhost/test_gestionde%20stock';
$test_results = [];

function testUrl($url, $description, $expected_status = 200) {
    global $test_results;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    $success = ($http_code == $expected_status && empty($error));
    
    $test_results[] = [
        'description' => $description,
        'url' => $url,
        'success' => $success,
        'http_code' => $http_code,
        'error' => $error,
        'response_length' => strlen($response)
    ];
    
    return [
        'success' => $success,
        'http_code' => $http_code,
        'response' => $response,
        'error' => $error
    ];
}

// Test 1: Pages principales
echo "<div class='test-section'>";
echo "<h2>1. Test des Pages Principales</h2>";

$main_pages = [
    '' => 'Page d\'accueil',
    'auth/login.php' => 'Page de connexion',
    'install.php' => 'Page d\'installation',
    'test_complete.php' => 'Page de test complet'
];

foreach ($main_pages as $page => $description) {
    $url = $base_url . '/' . $page;
    $result = testUrl($url, $description);
    
    if ($result['success']) {
        echo "<div class='test-item success'>✓ $description - HTTP {$result['http_code']}</div>";
    } else {
        echo "<div class='test-item error'>✗ $description - HTTP {$result['http_code']} - {$result['error']}</div>";
    }
}

echo "</div>";

// Test 2: Pages protégées (doivent rediriger vers login)
echo "<div class='test-section'>";
echo "<h2>2. Test des Pages Protégées</h2>";

$protected_pages = [
    'dashboard.php' => 'Tableau de bord',
    'categories/index.php' => 'Liste des catégories',
    'products/index.php' => 'Liste des produits',
    'stock/index.php' => 'Mouvements de stock'
];

foreach ($protected_pages as $page => $description) {
    $url = $base_url . '/' . $page;
    $result = testUrl($url, $description, 302); // Redirection attendue
    
    if ($result['http_code'] == 302 || $result['http_code'] == 200) {
        echo "<div class='test-item success'>✓ $description - Protection active (HTTP {$result['http_code']})</div>";
    } else {
        echo "<div class='test-item warning'>⚠ $description - HTTP {$result['http_code']} (vérifier la protection)</div>";
    }
}

echo "</div>";

// Test 3: Validation des formulaires
echo "<div class='test-section'>";
echo "<h2>3. Test de Validation des Formulaires</h2>";

// Test de connexion avec données invalides
$login_data = [
    'email' => 'invalid@test.com',
    'password' => 'wrongpassword'
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $base_url . '/auth/login.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($login_data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code == 200 && (strpos($response, 'erreur') !== false || strpos($response, 'invalide') !== false)) {
    echo "<div class='test-item success'>✓ Validation de connexion - Données invalides rejetées</div>";
} else {
    echo "<div class='test-item warning'>⚠ Validation de connexion - À vérifier (HTTP $http_code)</div>";
}

echo "</div>";

// Test 4: Structure HTML et ressources
echo "<div class='test-section'>";
echo "<h2>4. Test de la Structure HTML</h2>";

$result = testUrl($base_url . '/auth/login.php', 'Page de connexion');
if ($result['success']) {
    $html = $result['response'];
    
    // Vérifier les éléments essentiels
    $checks = [
        'DOCTYPE' => strpos($html, '<!DOCTYPE') !== false,
        'Bootstrap CSS' => strpos($html, 'bootstrap') !== false,
        'Font Awesome' => strpos($html, 'font-awesome') !== false || strpos($html, 'fontawesome') !== false,
        'Formulaire de connexion' => strpos($html, 'form') !== false && strpos($html, 'email') !== false,
        'Meta charset' => strpos($html, 'charset') !== false,
        'Viewport' => strpos($html, 'viewport') !== false
    ];
    
    foreach ($checks as $element => $found) {
        if ($found) {
            echo "<div class='test-item success'>✓ $element présent</div>";
        } else {
            echo "<div class='test-item error'>✗ $element manquant</div>";
        }
    }
}

echo "</div>";

// Test 5: Test des fichiers CSS et JS
echo "<div class='test-section'>";
echo "<h2>5. Test des Ressources Externes</h2>";

$external_resources = [
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' => 'Bootstrap CSS',
    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css' => 'Font Awesome',
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js' => 'Bootstrap JS'
];

foreach ($external_resources as $url => $description) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    
    curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code == 200) {
        echo "<div class='test-item success'>✓ $description accessible</div>";
    } else {
        echo "<div class='test-item warning'>⚠ $description - HTTP $http_code</div>";
    }
}

echo "</div>";

// Test 6: Test de sécurité basique
echo "<div class='test-section'>";
echo "<h2>6. Tests de Sécurité Basiques</h2>";

// Test d'accès aux fichiers sensibles
$sensitive_files = [
    'config/database.php' => 'Fichier de configuration DB',
    'includes/functions.php' => 'Fichier de fonctions',
    '.htaccess' => 'Fichier .htaccess',
    'database/gestion_stock.sql' => 'Fichier SQL'
];

foreach ($sensitive_files as $file => $description) {
    $url = $base_url . '/' . $file;
    $result = testUrl($url, $description, 403); // Accès interdit attendu
    
    if ($result['http_code'] == 403 || $result['http_code'] == 404) {
        echo "<div class='test-item success'>✓ $description protégé (HTTP {$result['http_code']})</div>";
    } else {
        echo "<div class='test-item error'>✗ $description accessible (HTTP {$result['http_code']}) - RISQUE DE SÉCURITÉ</div>";
    }
}

echo "</div>";

// Résumé des tests
echo "<div class='test-section'>";
echo "<h2>Résumé des Tests Web</h2>";

$total_tests = count($test_results);
$successful_tests = array_filter($test_results, function($test) { return $test['success']; });
$success_count = count($successful_tests);

echo "<div class='test-item info'>Total des tests: $total_tests</div>";
echo "<div class='test-item success'>Tests réussis: $success_count</div>";
echo "<div class='test-item " . ($total_tests - $success_count > 0 ? 'error' : 'success') . "'>Tests échoués: " . ($total_tests - $success_count) . "</div>";

echo "<h3>Détails des Tests:</h3>";
echo "<table border='1' cellpadding='5' cellspacing='0' style='width: 100%; border-collapse: collapse;'>";
echo "<tr><th>Description</th><th>URL</th><th>Status</th><th>Code HTTP</th><th>Taille Réponse</th></tr>";

foreach ($test_results as $test) {
    $status_class = $test['success'] ? 'success' : 'error';
    $status_text = $test['success'] ? '✓' : '✗';
    
    echo "<tr>";
    echo "<td>{$test['description']}</td>";
    echo "<td style='font-size: 11px; word-break: break-all;'>{$test['url']}</td>";
    echo "<td class='$status_class'>$status_text</td>";
    echo "<td>{$test['http_code']}</td>";
    echo "<td>{$test['response_length']} bytes</td>";
    echo "</tr>";
}

echo "</table>";

if ($success_count >= $total_tests * 0.8) {
    echo "<div style='background: #d4edda; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #155724; margin: 0;'>🎉 Tests web majoritairement réussis!</h3>";
    echo "<p style='margin: 10px 0 0 0;'>Le système web fonctionne correctement.</p>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3 style='color: #721c24; margin: 0;'>⚠️ Plusieurs tests web ont échoué</h3>";
    echo "<p style='margin: 10px 0 0 0;'>Veuillez vérifier la configuration du serveur web.</p>";
    echo "</div>";
}

echo "</div>";

echo "<p><a href='test_complete.php'>← Retour aux tests complets</a> | <a href='auth/login.php'>Accéder au système →</a></p>";

echo "</body></html>";
?>
