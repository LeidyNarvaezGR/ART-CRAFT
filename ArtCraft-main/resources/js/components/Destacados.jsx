import ProductoCard from './ProductoCard';

export default function Destacados({
    productos,
    opciones,
    categoria,
    seleccion,
    onCategoria,
    onLimpiar,
    hayFiltros,
    modo,
    catalogoDisponible,
    carrito,
    urls,
}) {
    const esCategoria = modo === 'categoria';
    const esDestacados = modo === 'destacados';
    const titulo = esCategoria ? categoria : esDestacados ? 'Productos destacados' : 'Catálogo de productos';
    const mensajeVacio = esCategoria
        ? `Todavía no hay productos en ${categoria}.`
        : esDestacados && opciones.length > 2
            ? 'Todavía no hay productos marcados como destacados.'
            : 'Todavía no hay productos en el catálogo.';

    return (
        <section className="destacados" id="destacados">
            <h2>{titulo}</h2>
            <p className="intro-destacados">Explora el catálogo de artesanías.</p>

            {catalogoDisponible && (
                <div className="filtros-categoria" role="group" aria-label="Filtrar productos">
                    {opciones.map(({ id, nombre }) => (
                        <button
                            key={id}
                            type="button"
                            className={`chip ${seleccion === id ? 'activo' : ''}`}
                            aria-pressed={seleccion === id}
                            onClick={() => onCategoria(id)}
                        >
                            {nombre}
                        </button>
                    ))}

                    <span className="contador-carrito-resumen">
                        <i className="fa-solid fa-cart-shopping"></i> {carrito.total} en el carrito
                    </span>
                </div>
            )}

            {carrito.mensaje && (
                <p className="alerta" role={carrito.error ? 'alert' : 'status'}>{carrito.mensaje}</p>
            )}

            {!catalogoDisponible ? (
                <div className="sin-resultados" role="status">
                    <p>El catálogo no está disponible en este momento. Inténtalo de nuevo en unos minutos.</p>
                </div>
            ) : productos.length === 0 ? (
                <div className="sin-resultados" role="status">
                    <i className="fa-solid fa-magnifying-glass"></i>
                    <p>{mensajeVacio}</p>
                </div>
            ) : (
                <>
                    <p className="conteo-productos" aria-live="polite">
                        {productos.length} {productos.length === 1 ? 'producto' : 'productos'}
                        {hayFiltros && (
                            <button type="button" className="enlace-limpiar" onClick={onLimpiar}>
                                Quitar filtro
                            </button>
                        )}
                    </p>

                    <div className="productos">
                        {productos.map((producto) => (
                            <ProductoCard
                                key={producto.id}
                                producto={producto}
                                ocupado={carrito.ocupado}
                                onAgregar={carrito.agregar}
                                imagenAlternativa={`${urls.base}/imagenes/sin-imagen.png`}
                            />
                        ))}
                    </div>
                </>
            )}

            <div className="enlaces-inicio">
                <a href={urls.categorias} className="boton-principal">
                    Ver todo el catálogo
                </a>
            </div>
        </section>
    );
}
