
<aside class="admin-sidebar">

    <div class="admin-sidebar-logo">
        <i class="fa-solid fa-shield-halved"></i>
        <h2>ART CRAFT</h2>
        <p>Administración</p>
    </div>

    <div class="admin-menu">

        <span class="admin-menu-titulo">GENERAL</span>

        <a href="{{ route('admin.dashboard') }}"
           class="{{ request()->routeIs('admin.dashboard') ? 'activo' : '' }}">
            <i class="fa-solid fa-chart-pie"></i>
            Dashboard
        </a>

        <a href="{{ route('admin.usuarios') }}"
           class="{{ request()->routeIs('admin.usuarios*') ? 'activo' : '' }}">
            <i class="fa-solid fa-users"></i>
            Gestionar usuarios
        </a>

        <a href="{{ route('admin.productos') }}"
           class="{{ request()->routeIs('admin.productos*') ? 'activo' : '' }}">
            <i class="fa-solid fa-box-open"></i>
            Gestionar productos
        </a>

        <a href="{{ route('admin.pedidos') }}"
           class="{{ request()->routeIs('admin.pedidos*') ? 'activo' : '' }}">
            <i class="fa-solid fa-cart-shopping"></i>
            Gestionar pedidos
        </a>

        <a href="{{ route('admin.reportes') }}"
           class="{{ request()->routeIs('admin.reportes*') ? 'activo' : '' }}">
            <i class="fa-solid fa-chart-line"></i>
            Reportes de ventas
        </a>

        <span class="admin-menu-titulo">MI CUENTA</span>

        <a href="{{ route('admin.perfil') }}"
           class="{{ request()->routeIs('admin.perfil*') ? 'activo' : '' }}">
            <i class="fa-solid fa-user-shield"></i>
            Mi perfil
        </a>

    </div>

</aside>
