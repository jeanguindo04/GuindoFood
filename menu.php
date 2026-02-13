<?php
session_start();
require_once 'includes/config.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    // Sauvegarder la page de destination pour la redirection après connexion
    $_SESSION['redirect_after_login'] = 'menu.php';
    header("Location: login.php");
    exit();
}

require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Paramètres de pagination et filtres
$plats_par_page = 12;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$categorie = isset($_GET['categorie']) ? (int)$_GET['categorie'] : null;
$recherche = isset($_GET['recherche']) ? trim($_GET['recherche']) : '';
$tri = isset($_GET['tri']) ? $_GET['tri'] : 'nom';

// Récupérer les catégories
$stmt = $db->query("SELECT * FROM categories ORDER BY nom");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Préparer les conditions WHERE
$where_conditions = [];
$params = [];

if ($categorie) {
    $where_conditions[] = "p.categorie_id = ?";
    $params[] = $categorie;
}

if ($recherche) {
    $where_conditions[] = "(p.nom LIKE ? OR p.description LIKE ?)";
    $params[] = "%$recherche%";
    $params[] = "%$recherche%";
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Compter le nombre total de plats
$count_sql = "SELECT COUNT(*) FROM plats p $where_clause";
$stmt = $db->prepare($count_sql);
$stmt->execute($params);
$total_plats = $stmt->fetchColumn();

// Calculer le nombre total de pages
$total_pages = ceil($total_plats / $plats_par_page);
$page = min($page, max(1, $total_pages));

// Calculer l'offset
$offset = ($page - 1) * $plats_par_page;

// Définir l'ordre de tri
$order_by = match($tri) {
    'prix_asc' => 'p.prix ASC',
    'prix_desc' => 'p.prix DESC',
    'populaire' => 'p.est_populaire DESC, p.nom ASC',
    default => 'p.nom ASC'
};

// Construire et exécuter la requête principale
$sql = "
    SELECT p.*, c.nom as categorie_nom 
    FROM plats p 
    LEFT JOIN categories c ON p.categorie_id = c.id 
    $where_clause 
    ORDER BY $order_by 
    LIMIT $plats_par_page OFFSET $offset
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$plats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Si c'est une requête AJAX, renvoyer uniquement le HTML des plats
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    ob_start();
    foreach ($plats as $plat) {
        include 'includes/menu-item.php';
    }
    echo json_encode([
        'html' => ob_get_clean(),
        'total_pages' => $total_pages
    ]);
    exit;
}

$page_title = 'Menu';
$additional_css = ['assets/css/menu.css'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - GuindoFood</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/menu.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="menu-container">
        <section class="search-section">
            <div class="search-bar">
                <input type="text" id="search" class="search-input" 
                       placeholder="Rechercher un plat..." 
                       value="<?php echo htmlspecialchars($recherche); ?>">
            </div>
            
            <div class="filters">
                <button class="filter-btn <?php echo !$categorie ? 'active' : ''; ?>" 
                        data-categorie="">Tous</button>
                <?php foreach ($categories as $cat): ?>
                        <button class="filter-btn <?php echo $categorie === $cat['id'] ? 'active' : ''; ?>" 
                                data-categorie="<?php echo $cat['id']; ?>">
                            <?php echo htmlspecialchars($cat['nom']); ?>
                        </button>
                <?php endforeach; ?>
                
                <select id="tri" class="filter-btn">
                    <option value="nom" <?php echo $tri === 'nom' ? 'selected' : ''; ?>>
                        Trier par nom
                    </option>
                    <option value="populaire" <?php echo $tri === 'populaire' ? 'selected' : ''; ?>>
                        Les plus populaires
                    </option>
                    <option value="prix_asc" <?php echo $tri === 'prix_asc' ? 'selected' : ''; ?>>
                        Prix croissant
                    </option>
                    <option value="prix_desc" <?php echo $tri === 'prix_desc' ? 'selected' : ''; ?>>
                        Prix décroissant
                    </option>
                </select>
            </div>
        </section>

        <div class="menu-grid">
            <?php foreach ($plats as $plat): ?>
                <?php include 'includes/menu-item.php'; ?>
            <?php endforeach; ?>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&categorie=<?php echo $categorie ?: ''; ?>&tri=<?php echo $tri; ?>&recherche=<?php echo urlencode($recherche); ?>" 
               class="page-btn <?php echo $page === $i ? 'active' : ''; ?>"
               onclick="event.preventDefault(); updatePlats(<?php echo $i; ?>);">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const menuGrid = document.querySelector('.menu-grid');
        const searchInput = document.querySelector('#search');
        const filterBtns = document.querySelectorAll('.filter-btn');
        const triSelect = document.querySelector('#tri');
        
        async function updatePlats(page = 1) {
            const searchValue = encodeURIComponent(searchInput.value);
            const categorieBtn = document.querySelector('.filter-btn.active');
            const categorie = categorieBtn.dataset.categorie;
            const tri = triSelect.value;
            
            try {
                menuGrid.style.opacity = '0';
                
                const response = await fetch(
                    `menu.php?recherche=${searchValue}&categorie=${categorie}&tri=${tri}&page=${page}`,
                    {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );
                
                const data = await response.json();
                
                setTimeout(() => {
                    menuGrid.innerHTML = data.html;
                    menuGrid.style.opacity = '1';
                    
                    // Mettre à jour l'URL sans recharger la page
                    const url = new URL(window.location);
                    url.searchParams.set('page', page);
                    url.searchParams.set('categorie', categorie);
                    url.searchParams.set('tri', tri);
                    url.searchParams.set('recherche', searchInput.value);
                    window.history.pushState({}, '', url);
                    
                    // Mettre à jour la pagination
                    updatePagination(data.total_pages, page);
                }, 300);
                
            } catch (error) {
                console.error('Erreur:', error);
                menuGrid.style.opacity = '1';
            }
        }
        
        let searchTimeout;
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => updatePlats(1), 300);
        });
        
        filterBtns.forEach(btn => {
            if (!(btn instanceof HTMLSelectElement)) {
                btn.addEventListener('click', () => {
                    filterBtns.forEach(b => {
                        if (!(b instanceof HTMLSelectElement)) {
                            b.classList.remove('active');
                        }
                    });
                    btn.classList.add('active');
                    updatePlats(1);
                });
            }
        });
        
        triSelect.addEventListener('change', () => updatePlats(1));
        
        function updatePagination(totalPages, currentPage) {
            const pagination = document.querySelector('.pagination');
            if (!pagination) return;
            
            let html = '';
            for (let i = 1; i <= totalPages; i++) {
                html += `
                    <a href="#" 
                       class="page-btn ${currentPage === i ? 'active' : ''}"
                       onclick="event.preventDefault(); updatePlats(${i});">
                        ${i}
                    </a>
                `;
            }
            pagination.innerHTML = html;
        }
    });
    
    // Fonction pour gérer les favoris
    function toggleFavorite(platId) {
        // Vérifier si l'utilisateur est connecté
        <?php if (!isset($_SESSION['user_id'])): ?>
        window.location.href = 'login.php';
        return;
        <?php endif; ?>
        
        const btn = document.querySelector(`.favorite-btn[data-id="${platId}"]`);
        const isFavorite = btn.classList.contains('active');
        const action = isFavorite ? 'remove' : 'add';
        
        fetch('ajax/favorites.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                action: action,
                plat_id: platId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.isFavorite) {
                    btn.classList.add('active');
                    showNotification('Plat ajouté aux favoris');
                } else {
                    btn.classList.remove('active');
                    showNotification('Plat retiré des favoris');
                }
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
        });
    }
    
    // Fonction pour afficher une notification
    function showNotification(message) {
        const notification = document.createElement('div');
        notification.className = 'notification';
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-check-circle"></i>
                <p>${message}</p>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Afficher la notification
        setTimeout(() => {
            notification.classList.add('show');
        }, 10);
        
        // Masquer et supprimer la notification après 3 secondes
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => {
                document.body.removeChild(notification);
            }, 300);
        }, 3000);
    }
    </script>
    
    <style>
    .notification {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 1000;
        transform: translateY(100px);
        opacity: 0;
        transition: transform 0.3s ease, opacity 0.3s ease;
    }

    .notification.show {
        transform: translateY(0);
        opacity: 1;
    }

    .notification-content {
        display: flex;
        align-items: center;
        gap: 1rem;
        background: white;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    .notification-content i {
        color: #28a745;
        font-size: 1.5rem;
    }

    .notification-content p {
        margin: 0;
        color: var(--text-dark);
    }
    </style>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
