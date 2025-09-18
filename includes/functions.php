<?php
// Définir le chemin racine du projet
define('PROJECT_ROOT', dirname(__DIR__));

// Inclure les fichiers de configuration avec des chemins absolus
require_once PROJECT_ROOT . '/config/database.php';
require_once PROJECT_ROOT . '/config/config.php';

// Fonction pour générer une URL absolue
function base_url($path = '') {
    return BASE_PATH . '/' . ltrim($path, '/');
}

// Fonction pour rediriger
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Fonction pour afficher les messages flash
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        $message = $_SESSION['flash_message'];
        
        echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                {$message}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";
        
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
    }
}

// Fonction pour définir un message flash
function setFlashMessage($message, $type = 'info') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

// Fonction pour vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Fonction pour nettoyer les données d'entrée
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Fonction pour vérifier le rôle
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

// Fonction pour vérifier les permissions
function checkPermission($required_role) {
    if (!isLoggedIn()) {
        redirect(base_url('auth/login.php'));
    }
    
    $user_role = $_SESSION['user_role'];
    $role_hierarchy = ['employee' => 1, 'manager' => 2, 'admin' => 3];
    
    if ($role_hierarchy[$user_role] < $role_hierarchy[$required_role]) {
        setFlashMessage('Accès refusé. Permissions insuffisantes.', 'danger');
        redirect(base_url('dashboard.php'));
    }
}

// Fonction pour obtenir les informations utilisateur
function getUserInfo($user_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

// Fonction pour obtenir tous les produits avec stock faible
function getLowStockProducts() {
    global $conn;
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name 
                           FROM products p 
                           JOIN categories c ON p.category_id = c.id 
                           WHERE p.quantity <= p.min_quantity");
    $stmt->execute();
    return $stmt->fetchAll();
}

// Fonction pour obtenir les statistiques du dashboard
function getDashboardStats() {
    global $conn;
    
    // Total des produits
    $stmt = $conn->prepare("SELECT COUNT(*) as total_products FROM products");
    $stmt->execute();
    $total_products = $stmt->fetch()['total_products'];
    
    // Produits en stock faible
    $stmt = $conn->prepare("SELECT COUNT(*) as low_stock FROM products WHERE quantity <= min_quantity");
    $stmt->execute();
    $low_stock = $stmt->fetch()['low_stock'];
    
    // Total des fournisseurs
    $stmt = $conn->prepare("SELECT COUNT(*) as total_suppliers FROM suppliers");
    $stmt->execute();
    $total_suppliers = $stmt->fetch()['total_suppliers'];
    
    // Total des clients
    $stmt = $conn->prepare("SELECT COUNT(*) as total_customers FROM customers");
    $stmt->execute();
    $total_customers = $stmt->fetch()['total_customers'];
    
    return [
        'total_products' => $total_products,
        'low_stock' => $low_stock,
        'total_suppliers' => $total_suppliers,
        'total_customers' => $total_customers
    ];
}

// Fonction pour enregistrer un mouvement de stock
function recordStockMovement($product_id, $type, $quantity, $user_id, $reference = null, $notes = null) {
    global $conn;
    
    try {
        $conn->beginTransaction();
        
        // Enregistrer le mouvement
        $stmt = $conn->prepare("INSERT INTO stock_movements (product_id, type, quantity, user_id, reference_document, notes) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$product_id, $type, $quantity, $user_id, $reference, $notes]);
        
        // Mettre à jour le stock du produit
        if ($type === 'in') {
            $stmt = $conn->prepare("UPDATE products SET quantity = quantity + ? WHERE id = ?");
        } else {
            $stmt = $conn->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
        }
        $stmt->execute([$quantity, $product_id]);
        
        $conn->commit();
        return true;
    } catch (Exception $e) {
        $conn->rollback();
        return false;
    }
}

// Fonction pour générer une référence unique
function generateReference($prefix = 'REF') {
    return $prefix . date('Ymd') . rand(1000, 9999);
}

// Fonction pour formater la date
function formatDate($date, $format = 'd/m/Y H:i') {
    return date($format, strtotime($date));
}

// Fonction pour formater le prix
function formatPrice($price) {
    return number_format($price, 2, ',', ' ') . ' €';
}
?>
