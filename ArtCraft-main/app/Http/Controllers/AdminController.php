<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    // INICIO DE SESIÓN

    public function login(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->rol === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function ingresar(Request $request): RedirectResponse
    {
        $credenciales = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt($credenciales, $request->boolean('recordarme'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Credenciales incorrectas o sin permisos de administrador.'
                ]);
        }

        if (auth()->user()->rol !== 'admin') {

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Esta cuenta no tiene permisos de administrador.'
                ]);
        }

        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')
            ->with('mensaje', 'Bienvenido al panel de administración.');
    }

    // CERRAR SESIÓN

    public function salir(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('mensaje', 'Sesión cerrada.');
    }

    // DASHBOARD

    public function dashboard(): View
    {
        $totalUsuarios = User::whereIn('rol', [
            'cliente', 'artesano'
        ])->count();

        $totalClientes = User::where('rol', 'cliente')->count();

        $totalArtesanos = User::where('rol', 'artesano')->count();

        $totalProductos = null;
        $ultimosProductos = collect();
        $categorias = collect();
        $errorApi = null;

        try {

            $respuesta = Http::timeout(10)
                ->acceptJson()
                ->get(
                    config('services.artcraft_api.url') . '/catalogo'
                );

            $respuesta->throw();

            $productos = collect($respuesta->json());

            $totalProductos = $productos->count();

            $ultimosProductos = $productos
                ->sortByDesc('id')
                ->take(5);

            $categorias = $productos
                ->groupBy('categoria')
                ->map(fn ($grupo) => $grupo->count());

        } catch (\Exception $e) {

            report($e);

            $errorApi = 'No se pudo consultar el catálogo del backend.';
        }

        return view('admin.dashboard', compact(
            'totalUsuarios',
            'totalClientes',
            'totalArtesanos',
            'totalProductos',
            'ultimosProductos',
            'categorias',
            'errorApi'
        ));
    }

    // GESTIONAR PRODUCTOS

    public function productos(): View
    {
        $respuesta = Http::timeout(10)->get(
            config('services.artcraft_api.url') . '/catalogo'
        );

        $respuesta->throw();

        $lista = collect($respuesta->json())
            ->map(fn ($producto) => (object) $producto)
            ->sortByDesc('id')
            ->values();

        $pagina = LengthAwarePaginator::resolveCurrentPage();

        $porPagina = 10;

        $productos = new LengthAwarePaginator(
            $lista->forPage($pagina, $porPagina)->values(),
            $lista->count(),
            $porPagina,
            $pagina,
            ['path' => request()->url()]
        );

        return view('admin.productos', [
            'productos' => $productos,
            'total' => $lista->count(),
        ]);
    }

    // ELIMINAR PRODUCTOS

    public function eliminar($producto): RedirectResponse
    {
        abort_unless(
            Auth::check() && Auth::user()->rol === 'admin',
            403
        );

        try {

            $respuesta = Http::timeout(10)
                ->withToken(config('services.admin_api.token'))
                ->acceptJson()
                ->delete(
                    config('services.artcraft_api.url')
                    . '/admin/productos/' . $producto
                );

            if ($respuesta->successful()) {

                return back()->with(
                    'mensaje',
                    'Producto eliminado correctamente.'
                );
            }

            return back()->withErrors([
                'producto' => 'No se pudo eliminar el producto.'
            ]);

        } catch (\Illuminate\Http\Client\ConnectionException $e) {

            return back()->withErrors([
                'producto' => 'No se pudo conectar con el backend.'
            ]);
        }
    }

    // GESTIONAR USUARIOS

    public function usuarios(Request $request): View
    {
        $consulta = User::whereIn('rol', [
            'cliente', 'artesano'
        ]);

        if ($request->filled('buscar')) {

            $buscar = $request->input('buscar');

            $consulta->where(function ($query) use ($buscar) {

                $query->where('name', 'like', '%' . $buscar . '%')
                    ->orWhere('email', 'like', '%' . $buscar . '%');

            });
        }

        if (in_array(
            $request->input('rol'),
            ['cliente', 'artesano'],
            true
        )) {

            $consulta->where('rol', $request->input('rol'));
        }

        $usuarios = $consulta
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.usuarios', compact('usuarios'));
    }

    // BLOQUEAR USUARIOS

    public function bloquear($id): RedirectResponse
    {
        $usuario = User::whereIn('rol', [
            'cliente', 'artesano'
        ])->findOrFail($id);

        $usuario->bloqueado = true;

        $usuario->save();

        return back()->with(
            'mensaje',
            'Usuario bloqueado correctamente.'
        );
    }

    // DESBLOQUEAR USUARIOS

    public function desbloquear($id): RedirectResponse
    {
        $usuario = User::whereIn('rol', [
            'cliente', 'artesano'
        ])->findOrFail($id);

        $usuario->bloqueado = false;

        $usuario->save();

        return back()->with(
            'mensaje',
            'Usuario desbloqueado correctamente.'
        );
    }

    // GESTIONAR PEDIDOS Y PAGOS

    public function pedidos(Request $request): View
    {
        $pedidos = collect();
        $errorApi = null;

        try {

            $respuesta = Http::timeout(10)
                ->withToken(config('services.admin_api.token'))
                ->acceptJson()
                ->get(
                    config('services.artcraft_api.url')
                    . '/admin/pedidos'
                );

            $respuesta->throw();

            $pedidos = collect($respuesta->json());

        } catch (\Exception $e) {

            report($e);

            $errorApi = 'No se pudieron consultar los pedidos.';
        }

        $totalPedidos = $pedidos->count();

        $pagosAprobados = $pedidos
            ->where('estado_pago', 'aprobado')
            ->count();

        $pagosPendientes = $pedidos
            ->where('estado_pago', 'pendiente')
            ->count();

        $totalVentas = $pedidos
            ->where('estado_pago', 'aprobado')
            ->sum('total');

        if ($request->filled('buscar')) {

            $buscar = mb_strtolower(
                $request->input('buscar')
            );

            $pedidos = $pedidos->filter(
                function ($pedido) use ($buscar) {

                    return str_contains(
                        mb_strtolower($pedido['nombre_cliente'] ?? ''),
                        $buscar
                    ) || str_contains(
                        mb_strtolower($pedido['referencia'] ?? ''),
                        $buscar
                    ) || str_contains(
                        mb_strtolower($pedido['email'] ?? ''),
                        $buscar
                    );
                }
            );
        }

        if ($request->filled('estado')) {

            $pedidos = $pedidos->where(
                'estado_pago',
                $request->input('estado')
            );
        }

        return view('admin.pedidos', compact(
            'pedidos',
            'totalPedidos',
            'pagosAprobados',
            'pagosPendientes',
            'totalVentas',
            'errorApi'
        ));
    }

    // PERFIL ADMINISTRATIVO

    public function perfil(): View
    {
        return view('admin.perfil');
    }

    // ACTUALIZAR INFORMACIÓN PERSONAL

    public function actualizarPerfil(Request $request): RedirectResponse
    {
        $usuario = Auth::user();

        abort_unless(
            $usuario && $usuario->rol === 'admin',
            403
        );

        $datos = $request->validate([

            'name' => ['required', 'string', 'max:120'],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($usuario->id),
            ],

            'password_actual' => [
                'required',
                'current_password'
            ],
        ]);

        $usuario->name = $datos['name'];

        $usuario->email = $datos['email'];

        $usuario->save();

        $request->session()->put('usuario', [
            'id' => $usuario->id,
            'nombre' => $usuario->name,
            'email' => $usuario->email,
            'rol' => $usuario->rol,
        ]);

        return back()->with(
            'mensaje',
            'Perfil actualizado correctamente.'
        );
    }

    // CAMBIAR CONTRASEÑA

    public function cambiarPassword(Request $request): RedirectResponse
    {
        $usuario = Auth::user();

        abort_unless(
            $usuario && $usuario->rol === 'admin',
            403
        );

        $datos = $request->validate([

            'password_actual' => [
                'required',
                'current_password'
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'different:password_actual',
            ],
        ]);

        $usuario->password = Hash::make(
            $datos['password']
        );

        $usuario->setRememberToken(
            \Illuminate\Support\Str::random(60)
        );

        $usuario->save();

        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with(
                'mensaje',
                'Contraseña actualizada. Inicia sesión nuevamente.'
            );
    }

    // =====================================
    // REPORTES DE VENTAS
    // =====================================

    private function datosReporte(Request $request): array
    {
        abort_unless(
            Auth::check() && Auth::user()->rol === 'admin',
            403
        );

        // VALIDAR FILTROS DE FECHAS

        $filtros = $request->validate([

            'desde' => 'nullable|date_format:Y-m-d',

            'hasta' => 'nullable|date_format:Y-m-d'
                . ($request->filled('desde')
                    ? '|after_or_equal:desde'
                    : ''),
        ]);

        $errorApi = null;

        $pedidos = collect();

        // CONSULTAR PEDIDOS DEL BACKEND

        try {

            $respuesta = Http::timeout(10)
                ->withToken(config('services.admin_api.token'))
                ->acceptJson()
                ->get(
                    config('services.artcraft_api.url')
                    . '/admin/pedidos'
                );

            $respuesta->throw();

            $pedidos = collect($respuesta->json())
                ->filter(function ($pedido) use ($filtros) {

                    $fecha = substr(
                        $pedido['created_at'] ?? '',
                        0,
                        10
                    );

                    return (
                        empty($filtros['desde'])
                        || (
                            $fecha !== ''
                            && $fecha >= $filtros['desde']
                        )
                    ) && (
                        empty($filtros['hasta'])
                        || (
                            $fecha !== ''
                            && $fecha <= $filtros['hasta']
                        )
                    );
                });

        } catch (\Exception $e) {

            report($e);

            $errorApi = 'No se pudieron consultar los pedidos del backend.';
        }

        // ESTADÍSTICAS GENERALES

        $aprobados = $pedidos->where(
            'estado_pago',
            'aprobado'
        );

        $totalPedidos = $pedidos->count();

        $totalVentas = $aprobados->sum('total');

        $pagosAprobados = $aprobados->count();

        // VENTAS POR MES

        $ventasMes = $aprobados

            ->filter(
                fn ($pedido) => !empty($pedido['created_at'])
            )

            ->groupBy(
                fn ($pedido) => substr(
                    $pedido['created_at'],
                    0,
                    7
                )
            )

            ->map(
                fn ($grupo) => $grupo->sum('total')
            )

            ->sortKeys();

        // PRODUCTOS MÁS VENDIDOS

        $productos = $aprobados

            ->flatMap(
                fn ($pedido) => $pedido['items'] ?? []
            )

            ->groupBy('producto_id')

            ->map(fn ($grupo) => [

                'nombre' => $grupo->first()['nombre'] ?? 'Producto',

                'cantidad' => $grupo->sum('cantidad'),

            ])

            ->sortByDesc('cantidad')

            ->take(10);

        // MÉTODOS DE PAGO MÁS UTILIZADOS

        $metodos = $aprobados

            ->groupBy('metodo_pago')

            ->map(
                fn ($grupo) => $grupo->count()
            );

        return compact(
            'errorApi',
            'pedidos',
            'totalPedidos',
            'totalVentas',
            'pagosAprobados',
            'ventasMes',
            'productos',
            'metodos'
        );
    }

    // MOSTRAR VISTA DE REPORTES

    public function reportes(Request $request): View
    {
        return view(
            'admin.reportes',
            $this->datosReporte($request)
        );
    }

    // EXPORTAR REPORTES A CSV

    public function exportarReportes(Request $request)
    {
        $datos = $this->datosReporte($request);

        abort_if(
            $datos['errorApi'],
            503,
            'No se pudo generar el reporte.'
        );

        return response()->streamDownload(

            function () use ($datos) {

                $archivo = fopen('php://output', 'w');

                fwrite($archivo, "\xEF\xBB\xBF");

                // ENCABEZADOS DEL ARCHIVO

                fputcsv($archivo, [
                    'ID',
                    'Fecha pedido',
                    'Metodo de pago',
                    'Estado pago',
                    'Total COP'
                ], ';', '"', '');

                // PROTEGER CELDAS DEL CSV

                $seguro = fn ($valor) =>
                    preg_match('/^[\s]*[=+@-]/u', $valor)
                        ? "'" . $valor
                        : $valor;

                // REGISTROS DE PEDIDOS

                foreach ($datos['pedidos'] as $pedido) {

                    $metodo = (string) (
                        $pedido['metodo_pago'] ?? ''
                    );

                    $estado = (string) (
                        $pedido['estado_pago'] ?? ''
                    );

                    fputcsv($archivo, [

                        (int) $pedido['id'],

                        $seguro(
                            substr(
                                $pedido['created_at'] ?? '',
                                0,
                                10
                            )
                        ),

                        $seguro($metodo),

                        $seguro($estado),

                        (float) $pedido['total'],

                    ], ';', '"', '');
                }

                fclose($archivo);

            },

            'reporte-artcraft.csv',

            [
                'Content-Type' => 'text/csv; charset=UTF-8'
            ]
        );
    }
}
