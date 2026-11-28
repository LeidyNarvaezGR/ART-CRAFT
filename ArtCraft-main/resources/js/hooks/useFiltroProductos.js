import { useState } from 'react';

const DESTACADOS = 'destacados';
const TODAS = 'todas';

export function useFiltroProductos(productos, destacados, categorias) {
    const categoriaInicial = destacados.length ? DESTACADOS : TODAS;
    const [seleccion, setCategoria] = useState(categoriaInicial);
    const opciones = [
        { id: DESTACADOS, nombre: 'Destacados' },
        { id: TODAS, nombre: 'Todas' },
        ...categorias.map((nombre) => ({ id: `categoria:${nombre}`, nombre })),
    ];
    const categoria = opciones.find(({ id }) => id === seleccion).nombre;
    const esCategoria = seleccion.startsWith('categoria:');
    const visibles = esCategoria
        ? productos.filter((producto) => producto.categoria === categoria)
        : seleccion === DESTACADOS ? destacados : productos;

    return {
        categoria,
        setCategoria,
        opciones,
        seleccion,
        visibles,
        modo: esCategoria ? 'categoria' : seleccion,
        hayFiltros: seleccion !== categoriaInicial,
        limpiar: () => setCategoria(categoriaInicial),
    };
}
