<?php
// Script d'installation pour le système de gestion de stock

// Configuration de la base de données
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'gestion_stock';

$errors = [];
$success_messages = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Connexion à MySQL sans spécifier de base de données
        $conn = new PDO("mysql:host=$db_host", $db_user, $db_pass);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Créer la base de données si elle n'existe pas
        $conn->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $success_messages[] = "Base de données '$db_name' créée avec succès.";
        
        // Se connecter à la base de données
        $conn->exec("USE `$db_name`");
        
        // Lire et exécuter le script SQL
        $sql_file = 'database/gestion_stock.sql';
        if (file_exists($sql_file)) {
            $sql_content = file_get_contents($sql_file);
            
            // Nettoyer le contenu SQL
            $sql_content = preg_replace('/--.*$/m', '', $sql_content); // Supprimer les commentaires
            $sql_content = preg_replace('/\/\*.*?\*\//s', '', $sql_content); // Supprimer les commentaires multi-lignes
            
            // Diviser le contenu en requêtes individuelles
            $queries = array_filter(array_map('trim', explode(';', $sql_content)));
            
            foreach ($queries as $query) {
                $query = trim($query);
                if (!empty($query) && 
                    !preg_match('/^(SET|START|COMMIT)/', strtoupper($query)) &&
                    strlen($query) > 5) {
                    try {
                        $conn->exec($query);
                    } catch (PDOException $e) {
                        // Log l'erreur mais continue avec les autres requêtes
                        error_log("Erreur SQL: " . $e->getMessage() . " - Requête: " . $query);
                    }
                }
            }
            $success_messages[] = "Tables créées avec succès.";
        } else {
            $errors[] = "Fichier SQL non trouvé: $sql_file";
        }
        
        // Insérer quelques catégories par défaut
        $default_categories = [
            ['Électronique', 'Produits électroniques et informatiques'],
            ['Alimentaire', 'Produits alimentaires et boissons'],
            ['Textile', 'Vêtements et accessoires'],
            ['Mobilier', 'Meubles et équipements'],
            ['Papeterie', 'Fournitures de bureau et papeterie']
        ];
        
        $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        foreach ($default_categories as $category) {
            $stmt->execute($category);
        }
        $success_messages[] = "Catégories par défaut ajoutées.";
        
        // Créer un utilisateur administrateur par défaut
        $admin_username = $_POST['admin_username'] ?? 'admin';
        $admin_email = $_POST['admin_email'] ?? 'admin@example.com';
        $admin_password = $_POST['admin_password'] ?? 'admin123';
        
        $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')");
        $stmt->execute([$admin_username, $admin_email, $hashed_password]);
        $success_messages[] = "Utilisateur administrateur créé avec succès.";
        
        // Insérer quelques produits d'exemple
        $sample_products = [
            ['ELEC001', 'Ordinateur portable', 'Ordinateur portable 15 pouces', 1, 899.99, 10, 2],
            ['ELEC002', 'Souris sans fil', 'Souris optique sans fil', 1, 29.99, 25, 5],
            ['ALIM001', 'Café en grains', 'Café arabica 1kg', 2, 12.50, 50, 10],
            ['TEXT001', 'T-shirt coton', 'T-shirt 100% coton', 3, 19.99, 30, 5],
            ['MOBI001', 'Chaise de bureau', 'Chaise ergonomique', 4, 149.99, 8, 2]
        ];
        
        $stmt = $conn->prepare("INSERT INTO products (reference, name, description, category_id, unit_price, quantity, min_quantity) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($sample_products as $product) {
            $stmt->execute($product);
        }
        $success_messages[] = "Produits d'exemple ajoutés.";
        
        $success_messages[] = "Installation terminée avec succès!";
        
    } catch (PDOException $e) {
        $errors[] = "Erreur de base de données: " . $e->getMessage();
    } catch (Exception $e) {
        $errors[] = "Erreur: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - Système de Gestion de Stock</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .install-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            width: 100%;
            max-width: 600px;
            padding: 2rem;
        }

        .install-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .install-header h1 {
            color: #0f172a;
            font-size: 1.75rem;
            font-weight: 600;
            margin: 0;
        }

        .install-header p {
            color: #64748b;
            margin: 0.5rem 0 0;
        }

        .form-control {
            border: 2px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.75rem 1rem;
        }

        .form-control:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 0.2rem rgba(99, 102, 241, 0.25);
        }

        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            border: none;
            border-radius: 0.5rem;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            width: 100%;
        }

        .alert {
            border: none;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
        }

        .requirements {
            background: #f8fafc;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }

        .requirement-item {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .requirement-item:last-child {
            margin-bottom: 0;
        }

        .requirement-ok {
            color: #10b981;
        }

        .requirement-error {
            color: #ef4444;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12">
                <div class="install-card">
                    <div class="install-header">
                        <i class="fas fa-boxes fa-3x text-primary mb-3"></i>
                        <h1>Installation du Système</h1>
                        <p>Configuration initiale de la gestion de stock</p>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <h6><i class="fas fa-exclamation-triangle me-2"></i>Erreurs:</h6>
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($success_messages)): ?>
                        <div class="alert alert-success">
                            <h6><i class="fas fa-check-circle me-2"></i>Succès:</h6>
                            <ul class="mb-0">
                                <?php foreach ($success_messages as $message): ?>
                                    <li><?php echo htmlspecialchars($message); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <hr>
                            <div class="text-center">
                                <a href="auth/login.php" class="btn btn-success">
                                    <i class="fas fa-sign-in-alt me-2"></i>Accéder au système
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Vérification des prérequis -->
                        <div class="requirements">
                            <h6><i class="fas fa-list-check me-2"></i>Vérification des prérequis:</h6>
                            
                            <div class="requirement-item">
                                <?php if (extension_loaded('pdo')): ?>
                                    <i class="fas fa-check requirement-ok me-2"></i>
                                    <span>Extension PDO disponible</span>
                                <?php else: ?>
                                    <i class="fas fa-times requirement-error me-2"></i>
                                    <span>Extension PDO requise</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="requirement-item">
                                <?php if (extension_loaded('pdo_mysql')): ?>
                                    <i class="fas fa-check requirement-ok me-2"></i>
                                    <span>Extension PDO MySQL disponible</span>
                                <?php else: ?>
                                    <i class="fas fa-times requirement-error me-2"></i>
                                    <span>Extension PDO MySQL requise</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="requirement-item">
                                <?php if (is_writable('.')): ?>
                                    <i class="fas fa-check requirement-ok me-2"></i>
                                    <span>Répertoire accessible en écriture</span>
                                <?php else: ?>
                                    <i class="fas fa-times requirement-error me-2"></i>
                                    <span>Répertoire doit être accessible en écriture</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="requirement-item">
                                <?php if (file_exists('database/gestion_stock.sql')): ?>
                                    <i class="fas fa-check requirement-ok me-2"></i>
                                    <span>Fichier SQL trouvé</span>
                                <?php else: ?>
                                    <i class="fas fa-times requirement-error me-2"></i>
                                    <span>Fichier database/gestion_stock.sql manquant</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <form method="POST" action="">
                            <h6 class="mb-3">Configuration de l'administrateur:</h6>
                            
                            <div class="mb-3">
                                <label for="admin_username" class="form-label">Nom d'utilisateur</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="admin_username" 
                                       name="admin_username" 
                                       value="admin"
                                       required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="admin_email" class="form-label">Email</label>
                                <input type="email" 
                                       class="form-control" 
                                       id="admin_email" 
                                       name="admin_email" 
                                       value="admin@example.com"
                                       required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="admin_password" class="form-label">Mot de passe</label>
                                <input type="password" 
                                       class="form-control" 
                                       id="admin_password" 
                                       name="admin_password" 
                                       value="admin123"
                                       required>
                                <div class="form-text">
                                    Changez ce mot de passe après l'installation
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-cog me-2"></i>Installer le système
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
