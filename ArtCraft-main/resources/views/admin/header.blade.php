
<header class="admin-header-superior">

    <a href="{{ route('admin.dashboard') }}"
       class="admin-header-marca">

        <div class="admin-header-escudo">
            <i class="fa-solid fa-shield-halved"></i>
        </div>

        <div>

            <h2>ART CRAFT</h2>

            <p>Panel de administración</p>

        </div>

    </a>

    <div class="admin-header-derecha">

        <a href="{{ route('inicio') }}"
           class="admin-header-tienda">

            <i class="fa-solid fa-store"></i>

            <span>Ver tienda</span>

        </a>

        <a href="{{ route('admin.perfil') }}"
           class="admin-header-usuario">

            <div class="admin-header-avatar">

                <i class="fa-solid fa-user-shield"></i>

            </div>

            <div class="admin-header-informacion">

                <strong>{{ auth()->user()->name }}</strong>

                <span>Administrador</span>

            </div>

        </a>

        <form action="{{ route('admin.salir') }}"
              method="POST"
              class="admin-header-form">

            @csrf

            <button type="submit"
                    class="admin-header-salir"
                    title="Cerrar sesión">

                <i class="fa-solid fa-right-from-bracket"></i>

                <span>Salir</span>

            </button>

        </form>

    </div>

</header>
