<div class="sidebar">
    <div class="sidebar-header">
        <h3>Administration</h3>
    </div>
    <div class="sidebar-menu">
        <ul>
            <li>
                <a href="/fin/admin/index.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Tableau de bord</span>
                </a>
            </li>
            <li>
                <a href="/fin/admin/plats.php">
                    <i class="fas fa-utensils"></i>
                    <span>Gestion des plats</span>
                </a>
            </li>
            <li>
                <a href="/fin/admin/categories.php">
                    <i class="fas fa-tags"></i>
                    <span>Catégories</span>
                </a>
            </li>
            <li>
                <a href="/fin/admin/commandes.php">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Commandes</span>
                </a>
            </li>
            <li>
                <a href="/fin/admin/reservations.php">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Réservations</span>
                </a>
            </li>
            <li>
                <a href="/fin/admin/utilisateurs.php">
                    <i class="fas fa-users"></i>
                    <span>Utilisateurs</span>
                </a>
            </li>
            <li>
                <a href="/fin/admin/parametres.php">
                    <i class="fas fa-cog"></i>
                    <span>Paramètres</span>
                </a>
            </li>
            <li>
                <a href="/fin/admin/logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </a>
            </li>
        </ul>
    </div>
</div>

<style>
.sidebar {
    height: 100%;
    width: 100%;
    color: #fff;
}

.sidebar-header {
    padding: 20px;
    text-align: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.sidebar-header h3 {
    margin: 0;
    font-size: 1.5rem;
    color: #fff;
}

.sidebar-menu {
    padding: 20px 0;
}

.sidebar-menu ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.sidebar-menu li {
    margin-bottom: 5px;
}

.sidebar-menu a {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    transition: all 0.3s;
}

.sidebar-menu a:hover,
.sidebar-menu a.active {
    background-color: rgba(255, 255, 255, 0.1);
    color: #fff;
    border-left: 4px solid var(--secondary-color);
}

.sidebar-menu i {
    margin-right: 10px;
    font-size: 1.1rem;
    width: 20px;
    text-align: center;
}

@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        height: auto;
    }
    
    .sidebar-menu {
        display: flex;
        overflow-x: auto;
        padding: 10px 0;
    }
    
    .sidebar-menu ul {
        display: flex;
        width: 100%;
    }
    
    .sidebar-menu li {
        margin-bottom: 0;
        margin-right: 5px;
    }
    
    .sidebar-menu a {
        padding: 10px 15px;
        flex-direction: column;
        text-align: center;
        font-size: 0.8rem;
    }
    
    .sidebar-menu i {
        margin-right: 0;
        margin-bottom: 5px;
        font-size: 1.2rem;
    }
    
    .sidebar-menu span {
        display: none;
    }
}
</style>
