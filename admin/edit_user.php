<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté et admin
if (!isLoggedIn() || !hasRole('admin')) {
    setFlashMessage('Accès refusé. Permissions insuffisantes.', 'danger');
    redirect(base_url('dashboard.php'));
}

$page_title = 'Modifier un Utilisateur';

// Récupérer l'ID de l'utilisateur
$user_id = $_GET['id'] ?? null;
if (!$user_id) {
    setFlashMessage('ID utilisateur non spécifié.', 'danger');
    redirect('users.php');
}

// Récupérer les informations de l'utilisateur
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    setFlashMessage('Utilisateur non trouvé.', 'danger');
    redirect('users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = cleanInput($_POST['username']);
    $email = cleanInput($_POST['email']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    // Validation
    if (empty($username)) {
        $errors[] = "Le nom d'utilisateur est requis.";
    }
    
    if (empty($email)) {
        $errors[] = "L'email est requis.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email n'est pas valide.";
    }
    
    if (!in_array($role, ['admin', 'manager', 'employee'])) {
        $errors[] = "Le rôle sélectionné n'est pas valide.";
    }
    
    // Vérifier si l'email existe déjà (sauf pour l'utilisateur actuel)
    $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $user_id]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = "Cet email est déjà utilisé.";
    }
    
    // Vérifier le mot de passe si fourni
    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
        }
        if ($password !== $confirm_password) {
            $errors[] = "Les mots de passe ne correspondent pas.";
        }
    }
    
    if (empty($errors)) {
        try {
            if (!empty($password)) {
                $stmt = $conn->prepare("
                    UPDATE users 
                    SET username = ?, email = ?, role = ?, password = ? 
                    WHERE id = ?
                ");
                $stmt->execute([
                    $username,
                    $email,
                    $role,
                    password_hash($password, PASSWORD_DEFAULT),
                    $user_id
                ]);
            } else {
                $stmt = $conn->prepare("
                    UPDATE users 
                    SET username = ?, email = ?, role = ? 
                    WHERE id = ?
                ");
                $stmt->execute([
                    $username,
                    $email,
                    $role,
                    $user_id
                ]);
            }
            
            setFlashMessage('Utilisateur modifié avec succès!', 'success');
            redirect('users.php');
        } catch (PDOException $e) {
            setFlashMessage('Erreur lors de la modification de l\'utilisateur.', 'danger');
        }
    } else {
        setFlashMessage(implode('<br>', $errors), 'danger');
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Modifier un Utilisateur</h1>
        <a href="users.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour
        </a>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <form action="" method="POST" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="username" class="form-label">Nom d'utilisateur <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   id="username" 
                                   name="username" 
                                   value="<?php echo $_POST['username'] ?? $user['username']; ?>"
                                   required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" 
                                   class="form-control" 
                                   id="email" 
                                   name="email" 
                                   value="<?php echo $_POST['email'] ?? $user['email']; ?>"
                                   required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="role" class="form-label">Rôle <span class="text-danger">*</span></label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="">Sélectionner un rôle</option>
                                <option value="admin" <?php echo ($user['role'] === 'admin') ? 'selected' : ''; ?>>Administrateur</option>
                                <option value="manager" <?php echo ($user['role'] === 'manager') ? 'selected' : ''; ?>>Manager</option>
                                <option value="employee" <?php echo ($user['role'] === 'employee') ? 'selected' : ''; ?>>Employé</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Nouveau mot de passe</label>
                            <input type="password" 
                                   class="form-control" 
                                   id="password" 
                                   name="password">
                            <div class="form-text">Laissez vide pour conserver le mot de passe actuel</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirmer le nouveau mot de passe</label>
                            <input type="password" 
                                   class="form-control" 
                                   id="confirm_password" 
                                   name="confirm_password">
                        </div>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="users.php" class="btn btn-light">Annuler</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Enregistrer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card bg-light">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="fas fa-info-circle me-2"></i>
                        Informations
                    </h5>
                    <hr>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            Le mot de passe doit contenir au moins 6 caractères
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            L'email doit être unique dans le système
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            Les rôles déterminent les permissions
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
