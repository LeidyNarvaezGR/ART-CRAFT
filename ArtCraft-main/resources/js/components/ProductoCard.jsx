import { precioFormato } from '../utils/formato';

export default function ProductoCard({ producto, ocupado, onAgregar, imagenAlternativa }) {
    return (
        <article className="producto">
            <a href={producto.url} className="marco-imagen" title={`Ver ${producto.nombre}`}>
                <img
                    className="imagen-producto"
                    src={producto.imagen}
                    alt={producto.nombre}
                    data-imagen-alternativa={imagenAlternativa}
                    loading="lazy"
                    width="500"
                    height="500"
                />
            </a>

            <p className="categoria-producto">{producto.categoria}</p>
            <p className="nombre-producto">{producto.nombre}</p>
            <p className="precio-producto">{precioFormato(producto.precio)}</p>

            <div className="acciones-producto">
                <a href={producto.url} className="boton-principal boton-chico">
                    Ver más
                </a>

                <button type="button" className="boton-agregar" disabled={ocupado} onClick={() => onAgregar(producto.id)}>
                    <i className="fa-solid fa-cart-plus"></i>
                    Agregar
                </button>
            </div>
        </article>
    );
}
