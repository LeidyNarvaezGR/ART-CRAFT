import Navbar from './Navbar';
import Hero from './Hero';
import Destacados from './Destacados';
import Footer from './Footer';
import { useCarrito } from '../hooks/useCarrito';
import { useFiltroProductos } from '../hooks/useFiltroProductos';

export default function App({ productos, destacados, categorias, catalogoDisponible, notificaciones, urls }) {
    const carrito = useCarrito(urls.carritoAgregar);
    const filtro = useFiltroProductos(productos, destacados, categorias);

    return (
        <>
            <Navbar
                urls={urls}
                totalCarrito={carrito.total}
                totalNotificaciones={carrito.notificaciones ?? notificaciones}
            />

            <main className="pagina-inicio">
                <Hero urls={urls} />

                <Destacados
                    productos={filtro.visibles}
                    opciones={filtro.opciones}
                    categoria={filtro.categoria}
                    seleccion={filtro.seleccion}
                    onCategoria={filtro.setCategoria}
                    onLimpiar={filtro.limpiar}
                    hayFiltros={filtro.hayFiltros}
                    modo={filtro.modo}
                    catalogoDisponible={catalogoDisponible}
                    carrito={carrito}
                    urls={urls}
                />
            </main>

            <Footer urls={urls} />
        </>
    );
}
