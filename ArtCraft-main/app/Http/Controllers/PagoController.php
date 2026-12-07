<?php

namespace App\Http\Controllers;

use App\Models\Orden;
use App\Services\CarritoWeb;
use App\Services\ClienteSesion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class PagoController extends Controller
{
    public function __construct(private CarritoWeb $carrito, private ClienteSesion $clientes)
    {
    }

    private function apiUrl(): string
    {
        return rtrim(
            config('services.artcraft_api.url'),
            '/'
        );
    }

    private function productosCarrito(array $carrito): array
    {

        $items = [];

        foreach ($carrito as $id => $cantidad) {
            $items[] = [
                'id' => (int) $id,
                'cantidad' => (int) $cantidad,
            ];
        }

        return $items;
    }

    public function index(Request $request): View|RedirectResponse
    {
        $items = $this->carrito->items($request);

        if ($items === []) {
            return redirect()
                ->route('carrito')
                ->with('mensaje', 'Tu carrito está vacío.');
        }

        $cliente = $this->clientes->usuario($request);

        if (! $cliente) {
            if ($request->session()->has('usuario')) {
                return redirect()->route('cliente.acceso')
                    ->with('mensaje', 'Inicia sesión como cliente para continuar.');
            }

            return redirect()
                ->route('carrito')
                ->with('abrir_acceso', true)
                ->with('destino_acceso', route('pagar'))
                ->with('mensaje', 'Inicia sesión para continuar.');
        }

        $resumen = $this->carrito->resumen($items);

        if (! $resumen['catalogoDisponible'] || $resumen['noDisponibles']) {
            return redirect()->route('carrito')
                ->withErrors(['carrito' => 'Revisa la disponibilidad de tus productos antes de continuar.']);
        }

        $request->session()->put('resumen_checkout', $this->firmaResumen($resumen));

        return view('pagar', $resumen + ['cliente' => $cliente]);
    }

    public function crear(Request $request): JsonResponse
    {
        if (! app()->environment('local')) {
            return response()->json([
                'ok' => false,
                'error' => 'Los pagos de prueba no están disponibles.',
            ], 403);
        }

        $cliente = $this->clientes->usuario($request);

        if (! $cliente) {
            return response()->json([
                'ok' => false,
                'error' => 'Debes iniciar sesión.',
            ], 401);
        }

        $datos = $request->validate([
            'nombre' => 'required|string|max:120',
            'email' => 'required|email|max:255',
            'telefono' => 'required|string|max:30',
            'direccion' => 'required|string|max:200',
            'ciudad' => 'required|string|max:100',
            'metodo_pago' => 'required|in:tarjeta,nequi,pse',
            'escenario' => 'required|in:aprobado,rechazado,pendiente',
        ]);

        $carrito = $this->carrito->items($request);
        $items = $this->productosCarrito($carrito);

        if ($items === []) {
            return response()->json([
                'ok' => false,
                'error' => 'Tu carrito está vacío.',
            ], 422);
        }

        $resumen = $this->carrito->resumen($carrito);

        if (! $resumen['catalogoDisponible'] || $resumen['noDisponibles']) {
            return response()->json([
                'ok' => false,
                'error' => 'Revisa la disponibilidad de tus productos antes de continuar.',
            ], 422);
        }

        $firma = $this->firmaResumen($resumen);

        if ($request->session()->get('resumen_checkout') !== $firma) {
            return response()->json([
                'ok' => false,
                'error' => 'El carrito cambió. Vuelve al carrito y revisa el total antes de continuar.',
            ], 422);
        }

        $clave = config('services.artcraft_demo.key');

        if (! is_string($clave) || trim($clave) === '') {
            return response()->json([
                'ok' => false,
                'error' => 'El pago de prueba no está disponible en este momento.',
            ], 500);
        }

        // Reusar el intento únicamente si la compra y el escenario son iguales.
        $firmaIntento = hash('sha256', serialize([$firma, $cliente->getKey(), $datos]));
        $intentoCompra = $request->session()->get('intento_compra');
        if (! $intentoCompra || $request->session()->get('simulador_firma') !== $firmaIntento) {
            $intentoCompra = (string) \Illuminate\Support\Str::uuid();
            $request->session()->put([
                'intento_compra' => $intentoCompra,
                'simulador_firma' => $firmaIntento,
            ]);
        }

        try {
            $respuesta = Http::timeout(15)
                ->acceptJson()
                ->withHeaders(['X-Artcraft-Demo-Key' => $clave])
                ->post($this->apiUrl() . '/pago/crear', [
                    ...$datos,
                    'productos' => $items,
                    'intento_compra' => $intentoCompra,
                ]);

            if (! $respuesta->successful()) {
                return response()->json([
                    'ok' => false,
                    'error' => $respuesta->json('message')
                        ?? 'No se pudo crear la orden.',
                ], $respuesta->status());
            }

            $orden = $respuesta->json();

            if (! ($orden['success'] ?? false)) {
                return response()->json([
                    'ok' => false,
                    'error' => 'El backend no confirmó la orden.',
                ], 502);
            }

            if ((int) ($orden['total'] ?? -1) !== (int) $resumen['total']) {
                return response()->json([
                    'ok' => false,
                    'error' => 'El total del pedido cambió. Revisa el carrito antes de continuar.',
                ], 422);
            }

            // El backend ya registró el resultado de la simulación.
            $estado = $orden['estado_pago'] ?? null;
            if (! in_array($estado, ['aprobado', 'rechazado', 'pendiente'], true) ||
                $estado !== $datos['escenario'] ||
                ! isset($orden['orden_id'], $orden['referencia']) ||
                ! str_starts_with($orden['referencia'], 'SIM-')) {
                return response()->json([
                    'ok' => false,
                    'error' => 'El backend no devolvió un resultado válido del nuevo simulador.',
                ], 502);
            }

            // Compatible con una BD compartida o con bases de datos separadas.
            DB::transaction(function () use ($orden, $cliente, $datos, $resumen, $estado) {
                $pedido = Orden::where('referencia', $orden['referencia'])
                    ->lockForUpdate()->first();
                if ($pedido) {
                    abort_unless($pedido->usuario_id === null ||
                        (string) $pedido->usuario_id === (string) $cliente->getKey(), 403);
                    abort_unless((int) $pedido->total === (int) $resumen['total'] &&
                        $pedido->metodo_pago === $datos['metodo_pago'], 409);
                } else {
                    $pedido = new Orden([
                        'referencia' => $orden['referencia'],
                        'nombre_cliente' => $datos['nombre'],
                        'email' => $datos['email'],
                        'telefono' => $datos['telefono'],
                        'direccion' => $datos['direccion'],
                        'ciudad' => $datos['ciudad'],
                        'subtotal' => $resumen['subtotal'],
                        'envio' => $resumen['envio'],
                        'total' => $resumen['total'],
                        'moneda' => 'COP',
                        'metodo_pago' => $datos['metodo_pago'],
                    ]);
                }
                $pedido->usuario_id = $cliente->getKey();
                $pedido->estado = $estado;
                if (\Illuminate\Support\Facades\Schema::hasColumn('ordenes', 'estado_pago')) {
                    $pedido->estado_pago = $estado;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('ordenes', 'fecha_pago')) {
                    $pedido->fecha_pago = $estado === 'aprobado' ? ($pedido->fecha_pago ?? now()) : null;
                }
                $pedido->save();

                if (! $pedido->items()->exists()) {
                    $pedido->items()->createMany(array_map(static fn ($fila) => [
                        'nombre' => $fila['producto']->nombre,
                        'precio' => $fila['producto']->precio,
                        'cantidad' => $fila['cantidad'],
                        'subtotal' => $fila['total'],
                    ], $resumen['filas']));
                }
            });

            // Una orden pendiente queda registrada; una rechazada conserva el carrito.
            if ($estado !== 'rechazado') {
                $this->carrito->guardar($request, []);
            }
            $orden['usuario_id'] = $cliente->getKey();
            $request->session()->put('orden_reciente', $orden);
            $request->session()->forget(['intento_compra', 'simulador_firma',
                'intento_compra_firma', 'intento_compra_metodo', 'resumen_checkout']);

            return response()->json([
                'ok' => true,
                'orden_id' => $orden['orden_id'],
                'referencia' => $orden['referencia'],
                'total' => $orden['total'],
                'estado' => $estado,
                'mensaje' => 'Resultado de prueba: ' . $estado,
                'redirect' => route('pago.respuesta', ['orden' => $orden['orden_id']]),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'error' => 'No se pudo procesar el pedido. Revisa el registro de Laravel.',
            ], 502);
        }
    }

    private function firmaResumen(array $resumen): string
    {
        $filas = array_map(static fn ($fila) => [
            $fila['producto']->id, $fila['producto']->precio, $fila['cantidad'],
        ], $resumen['filas']);

        return hash('sha256', serialize([$filas, $resumen['envio']]));
    }

    public function respuesta(Request $request, $orden): View
    {
        $cliente = $this->clientes->usuario($request);
        abort_unless($cliente, 403);
        $reciente = $request->session()->get('orden_reciente');

        if (
            ! is_array($reciente) ||
            (string) ($reciente['orden_id'] ?? '') !== (string) $orden ||
            (isset($reciente['usuario_id']) && (string) $reciente['usuario_id'] !== (string) $cliente->getKey())
        ) {
            abort(403, 'No puedes consultar esta orden.');
        }

        return view('pago_respuesta', [
            'orden' => (object) [
                'id' => $reciente['orden_id'],
                'referencia' => $reciente['referencia'],
                'total' => $reciente['total'],
                'estado_pago' => $reciente['estado_pago'],
                'estado' => $reciente['estado_pago'],
            ],
            'estado' => $reciente['estado_pago'],
            'referencia' => $reciente['referencia'],
            'transactionId' => $reciente['referencia'],
        ]);
    }

    public function misOrdenes(Request $request): View
    {
        $cliente = $request->attributes->get('cliente');
        $consulta = Orden::query()->where('usuario_id', $cliente->getKey());
        $reciente = $request->session()->get('orden_reciente');

        if (
            ! is_array($reciente) ||
            ($reciente['estado_pago'] ?? null) !== 'aprobado' ||
            ! isset($reciente['orden_id'], $reciente['referencia'], $reciente['total']) ||
            Orden::query()->where('referencia', $reciente['referencia'])->exists()
        ) {
            $reciente = null;
        }

        return view('mis_ordenes', [
            'ordenes' => $consulta->latest('id')->paginate(15),
            'reciente' => $reciente,
        ]);
    }

    public function detalleOrden(Request $request, string $orden): View
    {
        $cliente = $request->attributes->get('cliente');
        $pedido = Orden::query()->with('items')
            ->where('usuario_id', $cliente->getKey())
            ->findOrFail($orden);

        return view('detalle-pedido', ['pedido' => $pedido]);
    }

    public function respuestaPayu(Request $request): View
    {
        abort_unless(app()->environment('local'), 403);

        $cliente = $this->clientes->usuario($request);
        abort_unless($cliente, 403);

        $datos = $request->validate([
            'referenceCode' => 'required|string|max:255',
        ]);

        $referencia = $datos['referenceCode'];

        $pedido = Orden::where('referencia', $referencia)
            ->where('usuario_id', $cliente->getKey())
            ->where('metodo_pago', 'payu')
            ->firstOrFail();

        $aviso = null;

        try {
            $respuesta = Http::timeout(30)
                ->acceptJson()
                ->withHeaders([
                    'X-Artcraft-Demo-Key' => config('services.artcraft_demo.key'),
                ])
                ->post($this->apiUrl() . '/pago/payu/consultar', [
                    'referencia' => $referencia,
                ]);

            if ($respuesta->successful() && $respuesta->json('success')) {
                $estado = $respuesta->json('estado_pago');

                if (in_array($estado, ['aprobado', 'rechazado', 'pendiente'], true)) {
                    Orden::whereKey($pedido->id)
                        ->where('estado', '!=', 'aprobado')
                        ->update(['estado' => $estado]);

                    $pedido->refresh();
                } else {
                    $aviso = 'PayU devolvió un estado desconocido. Consulta nuevamente.';
                }
            } else {
                $aviso = 'No se pudo verificar el pago. Consulta nuevamente.';
            }
        } catch (\Throwable $e) {
            report($e);
            $aviso = 'No se pudo conectar con PayU. Intenta consultar nuevamente.';
        }

        return view('pago_payu_respuesta', [
            'pedido' => $pedido,
            'estado' => $pedido->estado,
            'aviso' => $aviso,
        ]);
    }
}
