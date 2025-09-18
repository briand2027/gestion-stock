<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect(base_url('auth/login.php'));
}

// Vérifier les permissions admin
if (!hasRole('admin')) {
    setFlashMessage('Accès refusé. Permissions insuffisantes.', 'danger');
    redirect(base_url('dashboard.php'));
}

$page_title = 'Gestion des Utilisateurs';

// Récupérer tous les utilisateurs
$stmt = $conn->query("SELECT * FROM users ORDER BY username ASC");
$users = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Gestion des Utilisateurs</h1>
        <a href="add_user.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Nouvel Utilisateur
        </a>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Nom d'utilisateur</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Statut</th>
                            <th>Date de création</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="fas fa-user-cog fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Aucun utilisateur enregistré</p>
                                    <a href="add_user.php" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Ajouter un utilisateur
                                    </a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($user['username']); ?></h6>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $user['role'] === 'admin' ? 'danger' : 
                                                ($user['role'] === 'manager' ? 'warning' : 'info'); 
                                        ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $user['status'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $user['status'] ? 'Actif' : 'Inactif'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatDate($user['created_at'], 'd/m/Y'); ?></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="edit_user.php?id=<?php echo $user['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary"
                                               title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <a href="toggle_user.php?id=<?php echo $user['id']; ?>" 
                                               class="btn btn-sm btn-outline-<?php echo $user['status'] ? 'warning' : 'success'; ?>"
                                               title="<?php echo $user['status'] ? 'Désactiver' : 'Activer'; ?>"
                                               onclick="return confirm('Êtes-vous sûr de vouloir <?php echo $user['status'] ? 'désactiver' : 'activer'; ?> cet utilisateur ?');">
                                                <i class="fas fa-<?php echo $user['status'] ? 'ban' : 'check'; ?>"></i>
                                            </a>
                                            <a href="delete_user.php?id=<?php echo $user['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               title="Supprimer"
                                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?\n\nATTENTION: Si cet utilisateur a des données associées (mouvements de stock, etc.), la suppression échouera.\nDans ce cas, utilisez plutôt la désactivation (bouton orange).\n\nCette action est irréversible.');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Statistiques des utilisateurs -->
    <div class="row mt-4">
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stats-icon bg-primary bg-opacity-10 text-primary">
                    <i class="fas fa-users"></i>
                </div>
                <h3 class="h2 mb-2"><?php echo count($users); ?></h3>
                <p class="text-muted mb-0">Total Utilisateurs</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stats-icon bg-danger bg-opacity-10 text-danger">
                    <i class="fas fa-user-shield"></i>
                </div>
                <h3 class="h2 mb-2"><?php echo count(array_filter($users, function($u) { return $u['role'] === 'admin'; })); ?></h3>
                <p class="text-muted mb-0">Administrateurs</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stats-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fas fa-user-tie"></i>
                </div>
                <h3 class="h2 mb-2"><?php echo count(array_filter($users, function($u) { return $u['role'] === 'manager'; })); ?></h3>
                <p class="text-muted mb-0">Managers</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stats-icon bg-success bg-opacity-10 text-success">
                    <i class="fas fa-user-check"></i>
                </div>
                <h3 class="h2 mb-2"><?php echo count(array_filter($users, function($u) { return $u['status'] == 1; })); ?></h3>
                <p class="text-muted mb-0">Utilisateurs Actifs</p>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-sm {
    width: 40px;
    height: 40px;
    font-size: 0.875rem;
}
</style>

<?php include '../includes/footer.php'; ?>
