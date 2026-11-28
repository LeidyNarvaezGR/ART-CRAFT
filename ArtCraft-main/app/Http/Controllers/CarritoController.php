<?php

namespace App\Http\Controllers;

use App\Services\CarritoSesion;
use App\Services\CarritoWeb;
use App\Support\Notificaciones;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CarritoController extends Controller
{
    public function __construct(private CarritoWeb $carrito)
    {
    }

    public function index(Request $request): View
    {
        return view('carrito', $this->carrito->resumen($this->carrito->items($request)));
    }

    public function agregar(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'producto_id' => ['required', 'integer', 'min:1'],
            'cantidad' => ['sometimes', 'required', 'integer', 'min:1', 'max:'.CarritoSesion::MAXIMO],
        ]);

        $items = $this->carrito->items($request);
        $id = (int) $datos['producto_id'];
        $cantidad = ($items[$id] ?? 0) + (int) ($datos['cantidad'] ?? 1);

        if ($cantidad > CarritoSesion::MAXIMO) {
            return $this->error($request, 'El máximo es de 99 unidades por producto.');
        }

        $productos = $this->carrito->productos();

        if ($productos === null) {
            return $this->error($request, 'No pudimos consultar el catálogo. Inténtalo de nuevo.');
        }

        if (! $productos->has($id)) {
            return $this->error($request, 'Este producto ya no está disponible.');
        }

        $items[$id] = $cantidad;
        $this->carrito->guardar($request, $items);
        Notificaciones::registrar(
            'carrito',
            'Producto agregado al carrito',
            $productos->get($id)->nombre.' ya está en tu carrito.',
            route('carrito')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'pendientes' => Notificaciones::pendientes(),
                'total_carrito' => array_sum($items),
            ]);
        }

        return ($request->input('ir_a') === 'pagar' ? redirect()->route('pagar') : back())
            ->with('mensaje', 'Producto agregado al carrito.');
    }

    public function actualizar(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'producto_id' => ['required', 'integer', 'min:1'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:'.CarritoSesion::MAXIMO],
        ]);

        $items = $this->carrito->items($request);
        $id = (int) $datos['producto_id'];

        if (! isset($items[$id])) {
            return back()->withErrors(['carrito' => 'El producto no está en tu carrito.']);
        }

        $productos = $this->carrito->productos();

        if ($productos === null || ! $productos->has($id)) {
            return $this->error($request, $productos === null
                ? 'No pudimos consultar el catálogo. Inténtalo de nuevo.'
                : 'Este producto ya no está disponible. Puedes quitarlo del carrito.');
        }

        $items[$id] = (int) $datos['cantidad'];
        $this->carrito->guardar($request, $items);

        return back()->with('mensaje', 'Cantidad actualizada.');
    }

    public function quitar(Request $request): RedirectResponse
    {
        $datos = $request->validate(['producto_id' => ['required', 'integer', 'min:1']]);
        $items = $this->carrito->items($request);
        unset($items[$datos['producto_id']]);
        $this->carrito->guardar($request, $items);

        return back()->with('mensaje', 'Producto eliminado del carrito.');
    }

    public function vaciar(Request $request): RedirectResponse
    {
        $this->carrito->items($request);
        $this->carrito->guardar($request, []);

        return back()->with('mensaje', 'Carrito vaciado.');
    }

    private function error(Request $request, string $mensaje): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['ok' => false, 'error' => $mensaje], 422)
            : back()->withErrors(['carrito' => $mensaje]);
    }
}
