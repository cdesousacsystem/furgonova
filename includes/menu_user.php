<link rel="stylesheet" href="assets/css/menu_user.css">

<div class="dashboard-container">
    <div class="dashboard-menu">
        <div class="menu-item" onclick="navigateTo('inicio.php?page=modulo/fichajes&menu=no&tiempo=no')">
            <div class="icon-container">
                <i class="fa-solid fa-clock"></i>
            </div>
            <span class="menu-label">Fichar</span>
        </div>

        <div class="menu-item" onclick="navigateTo('inicio.php?page=vacaciones/mis_solicitudes')">
            <div class="icon-container">
                <i class="fa-solid fa-umbrella-beach"></i>
            </div>
            <span class="menu-label">Vacaciones</span>
        </div>

        <div class="menu-item" onclick="navigateTo('logout.php')">
            <div class="icon-container">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </div>
            <span class="menu-label">Salir</span>
        </div>
    </div>
</div>
<script src="assets/js/menu_user.js"></script>
