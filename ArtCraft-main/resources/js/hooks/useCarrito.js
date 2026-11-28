import { useRef, useState } from 'react';

export function useCarrito(urlAgregar) {
    const datosInicio = document.getElementById('artcraft-inicio')?.dataset;
    const [total, setTotal] = useState(Number(datosInicio?.carritoTotal || 0));
    const [notificaciones, setNotificaciones] = useState(Number(datosInicio?.notificaciones || 0));
    const [ocupado, setOcupado] = useState(false);
    const [mensaje, setMensaje] = useState('');
    const [error, setError] = useState(false);
    const enviando = useRef(false);

    async function agregar(id) {
        if (enviando.current) return;

        enviando.current = true;
        setOcupado(true);
        setMensaje('');

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const respuesta = await fetch(urlAgregar, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
                body: new URLSearchParams({ producto_id: id, cantidad: 1 }),
            });
            const datos = await respuesta.json();

            if (!respuesta.ok || !datos.ok) {
                throw new Error(datos.error || 'No pudimos agregar el producto. Inténtalo de nuevo.');
            }

            setTotal(datos.total_carrito);
            setNotificaciones(datos.pendientes);
            setError(false);
            setMensaje('Producto agregado al carrito.');
        } catch (fallo) {
            setError(true);
            setMensaje(fallo instanceof SyntaxError || fallo instanceof TypeError
                ? 'No pudimos agregar el producto. Inténtalo de nuevo.'
                : fallo.message);
        } finally {
            enviando.current = false;
            setOcupado(false);
        }
    }

    return { total, notificaciones, ocupado, mensaje, error, agregar };
}
