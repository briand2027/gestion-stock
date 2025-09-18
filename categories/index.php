<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

// Vérifier les permissions (seuls admin et manager peuvent gérer les catégories)
if (!hasRole('admin') && !hasRole('manager')) {
    setFlashMessage('Accès refusé. Permissions insuffisantes.', 'danger');
    redirect('../dashboard.php');
}

$page_title = 'Gestion des Catégories';

// Supprimer une catégorie
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        
        if ($stmt->rowCount() > 0) {
            setFlashMessage('Catégorie supprimée avec succès.', 'success');
        } else {
            setFlashMessage('Catégorie non trouvée.', 'danger');
        }
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            setFlashMessage('Impossible de supprimer cette catégorie car elle contient des produits.', 'danger');
        } else {
            setFlashMessage('Erreur lors de la suppression de la catégorie.', 'danger');
        }
    }
    redirect('index.php');
}

// Récupérer toutes les catégories
try {
    $stmt = $conn->query("
        SELECT 
            c.*,
            COUNT(p.id) as product_count
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id
        GROUP BY c.id
        ORDER BY c.name ASC
    ");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    setFlashMessage('Erreur lors de la récupération des catégories.', 'danger');
    $categories = [];
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Gestion des Catégories</h1>
    <a href="add.php" class="btn btn-primary">
        <i class="fas fa-plus-circle me-2"></i>Nouvelle Catégorie
    </a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Description</th>
                        <th>Nombre de Produits</th>
                        <th>Date de création</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <i class="fas fa-box-open fa-3x text-secondary mb-3"></i>
                                <p class="text-secondary mb-0">Aucune catégorie trouvée</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?php echo $category['id']; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-tag text-primary me-2"></i>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    $description = htmlspecialchars($category['description']);
                                    echo strlen($description) > 50 ? substr($description, 0, 50) . '...' : $description;
                                    ?>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $category['product_count']; ?> produit(s)
                                    </span>
                                </td>
                                <td><?php echo formatDate($category['created_at']); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="edit.php?id=<?php echo $category['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($category['product_count'] == 0): ?>
                                            <a href="index.php?delete=<?php echo $category['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger btn-delete"
                                               data-bs-toggle="tooltip"
                                               title="Supprimer">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php else: ?>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-danger" 
                                                    disabled
                                                    data-bs-toggle="tooltip"
                                                    title="Impossible de supprimer une catégorie contenant des produits">
                                                <i class="fas fa-trash"></i>
                                            </button>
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

<?php include '../includes/footer.php'; ?>
