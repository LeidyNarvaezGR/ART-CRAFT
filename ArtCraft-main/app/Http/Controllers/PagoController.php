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

        // Generar un identificador único para esta compra.
        $intentoCompra = $request->session()->get('intento_compra');

        if (! $intentoCompra || $request->session()->get('intento_compra_firma') !== $firma) {
            $intentoCompra = (string) \Illuminate\Support\Str::uuid();

            $request->session()->put([
                'intento_compra' => $intentoCompra,
                'intento_compra_firma' => $firma,
            ]);
        }

        try {
            $respuesta = Http::timeout(15)
                ->acceptJson()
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

            if ((int) ($orden['total'] ?? -1) !== $resumen['total']) {
                return response()->json([
                    'ok' => false,
                    'error' => 'El total del pedido cambió. Revisa el carrito antes de continuar.',
                ], 422);
            }

            $confirmacion = Http::timeout(15)
                ->acceptJson()
                ->withHeaders([
                    'X-Artcraft-Demo-Key' => $clave,
                ])
                ->post($this->apiUrl() . '/pago/confirmar-simulado', [
                    'orden_id' => $orden['orden_id'],
                    'referencia' => $orden['referencia'],
                ]);

            if (
                ! $confirmacion->successful() ||
                $confirmacion->json('estado_pago') !== 'aprobado'
            ) {
                return response()->json([
                    'ok' => false,
                    'error' => 'La orden fue creada, pero el pago no se confirmó. No vuelvas a enviarlo todavía.',
                ], 502);
            }

            $orden['estado_pago'] = 'aprobado';

            DB::transaction(function () use ($orden, $cliente, $datos, $resumen) {
                $pedido = Orden::firstOrCreate(
                    ['referencia' => $orden['referencia'], 'usuario_id' => $cliente->getKey()],
                    [
                        'nombre_cliente' => $datos['nombre'],
                        'email' => $datos['email'],
                        'telefono' => $datos['telefono'],
                        'direccion' => $datos['direccion'],
                        'ciudad' => $datos['ciudad'],
                        'subtotal' => $resumen['subtotal'],
                        'envio' => $resumen['envio'],
                        'total' => $resumen['total'],
                        'moneda' => 'COP',
                        'estado' => 'aprobado',
                        'metodo_pago' => $datos['metodo_pago'],
                    ],
                );

                if ($pedido->wasRecentlyCreated) {
                    $pedido->items()->createMany(array_map(static fn ($fila) => [
                        'nombre' => $fila['producto']->nombre,
                        'precio' => $fila['producto']->precio,
                        'cantidad' => $fila['cantidad'],
                        'subtotal' => $fila['total'],
                    ], $resumen['filas']));
                }
            });

            $this->carrito->guardar($request, []);
            $request->session()->put('orden_reciente', $orden);
            $request->session()->forget(['intento_compra', 'intento_compra_firma', 'resumen_checkout']);

            return response()->json([
                'ok' => true,
                'orden_id' => $orden['orden_id'],
                'referencia' => $orden['referencia'],
                'total' => $orden['total'],
                'estado' => 'aprobado',
                'mensaje' => 'Pago de demostración aprobado.',
                'redirect' => route('pago.respuesta', [
                    'orden' => $orden['orden_id'],
                ]),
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
        abort_unless($this->clientes->usuario($request), 403);
        $reciente = $request->session()->get('orden_reciente');

        if (
            ! is_array($reciente) ||
            (string) ($reciente['orden_id'] ?? '') !== (string) $orden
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
            'transactionId' => null,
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
}
