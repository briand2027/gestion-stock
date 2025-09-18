# Système de Gestion de Stock

Un système complet de gestion de stock développé en PHP avec MySQL, offrant une interface moderne et intuitive pour gérer vos produits, stocks, fournisseurs et clients.

## 🚀 Fonctionnalités

### Gestion des Produits
- ✅ Création, modification et suppression de produits
- ✅ Organisation par catégories
- ✅ Gestion des références et codes-barres
- ✅ Suivi des prix unitaires
- ✅ Alertes de stock faible

### Gestion des Stocks
- ✅ Mouvements d'entrée et de sortie
- ✅ Historique complet des mouvements
- ✅ Traçabilité avec références de documents
- ✅ Calcul automatique des stocks
- ✅ Exportation Excel des données

### Tableau de Bord
- ✅ Vue d'ensemble des statistiques
- ✅ Graphiques d'évolution
- ✅ Alertes en temps réel
- ✅ Indicateurs de performance

### Gestion des Utilisateurs
- ✅ Système d'authentification sécurisé
- ✅ Gestion des rôles (Admin, Manager, Employé)
- ✅ Contrôle d'accès granulaire

## 🛠️ Technologies Utilisées

- **Backend**: PHP 7.4+
- **Base de données**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript
- **Framework CSS**: Bootstrap 5.3
- **Graphiques**: Chart.js
- **Icons**: Font Awesome 6
- **Tableaux**: DataTables

## 📋 Prérequis

- PHP 7.4 ou supérieur
- MySQL 5.7 ou supérieur
- Serveur web (Apache/Nginx)
- Extensions PHP requises:
  - PDO
  - PDO_MySQL
  - mbstring
  - json

## 🔧 Installation

### 1. Téléchargement
```bash
git clone https://github.com/votre-repo/gestion-stock.git
cd gestion-stock
```

### 2. Configuration de la base de données
1. Créez une base de données MySQL nommée `gestion_stock`
2. Modifiez les paramètres de connexion dans `config/database.php`

### 3. Installation automatique
1. Accédez à `http://votre-domaine/install.php`
2. Suivez les instructions d'installation
3. Configurez le compte administrateur

### 4. Installation manuelle (alternative)
```sql
-- Importez le fichier SQL
mysql -u root -p gestion_stock < database/gestion_stock.sql

-- Créez un utilisateur administrateur
INSERT INTO users (username, email, password, role) 
VALUES ('admin', 'admin@example.com', '$2y$10$...', 'admin');
```

## 🎯 Utilisation

### Première connexion
- **URL**: `http://votre-domaine/`
- **Identifiants par défaut**:
  - Email: `admin@example.com`
  - Mot de passe: `admin123`

⚠️ **Important**: Changez le mot de passe par défaut après la première connexion.

### Navigation
1. **Tableau de bord**: Vue d'ensemble et statistiques
2. **Produits**: Gestion du catalogue produits
3. **Catégories**: Organisation des produits
4. **Stock**: Mouvements et historique
5. **Fournisseurs**: Gestion des partenaires
6. **Clients**: Base de données clients
7. **Factures**: Gestion commerciale

## 📊 Structure de la Base de Données

### Tables principales
- `users` - Utilisateurs du système
- `categories` - Catégories de produits
- `products` - Catalogue produits
- `stock_movements` - Mouvements de stock
- `suppliers` - Fournisseurs
- `customers` - Clients
- `invoices` - Factures
- `invoice_items` - Lignes de factures

## 🔐 Sécurité

- Mots de passe hashés avec bcrypt
- Protection CSRF
- Validation des données côté serveur
- Contrôle d'accès basé sur les rôles
- Sessions sécurisées

## 📱 Interface Responsive

L'interface s'adapte automatiquement à tous les écrans :
- 💻 Desktop
- 📱 Tablette
- 📱 Mobile

## 🎨 Personnalisation

### Thème
Modifiez les variables CSS dans `includes/header.php` :
```css
:root {
    --primary-color: #6366f1;
    --secondary-color: #f8fafc;
    /* ... autres variables */
}
```

### Logo
Remplacez l'icône dans le header par votre logo.

## 📈 Fonctionnalités Avancées

### Exportation de Données
- Export Excel des mouvements de stock
- Filtrage par période, produit, type
- Format compatible avec tous les tableurs

### Alertes Automatiques
- Stock faible
- Produits expirés (si applicable)
- Notifications en temps réel

### Rapports
- Évolution des stocks
- Analyse des mouvements
- Statistiques de performance

## 🔄 Sauvegarde

### Sauvegarde de la base de données
```bash
mysqldump -u root -p gestion_stock > backup_$(date +%Y%m%d_%H%M%S).sql
```

### Restauration
```bash
mysql -u root -p gestion_stock < backup_file.sql
```

## 🐛 Dépannage

### Problèmes courants

**Erreur de connexion à la base de données**
- Vérifiez les paramètres dans `config/database.php`
- Assurez-vous que MySQL est démarré

**Page blanche**
- Activez l'affichage des erreurs PHP
- Vérifiez les logs du serveur web

**Problèmes de permissions**
- Vérifiez les droits d'écriture sur le dossier
- Configurez les permissions appropriées

## 📞 Support

Pour obtenir de l'aide :
1. Consultez la documentation
2. Vérifiez les issues GitHub
3. Contactez l'équipe de développement

## 🤝 Contribution

Les contributions sont les bienvenues ! Pour contribuer :
1. Fork le projet
2. Créez une branche feature
3. Committez vos changements
4. Poussez vers la branche
5. Ouvrez une Pull Request

## 📄 Licence

Ce projet est sous licence MIT. Voir le fichier `LICENSE` pour plus de détails.

## 🔄 Changelog

### Version 1.0.0
- ✅ Gestion complète des produits et catégories
- ✅ Système de mouvements de stock
- ✅ Interface utilisateur moderne
- ✅ Tableau de bord avec statistiques
- ✅ Système d'authentification
- ✅ Export Excel

## 🚀 Roadmap

### Version 1.1.0 (À venir)
- [ ] Gestion des fournisseurs
- [ ] Module de facturation
- [ ] API REST
- [ ] Application mobile

### Version 1.2.0 (Planifiée)
- [ ] Gestion multi-entrepôts
- [ ] Codes-barres et QR codes
- [ ] Intégration e-commerce
- [ ] Rapports avancés

---

**Développé avec ❤️ pour simplifier la gestion de stock**
