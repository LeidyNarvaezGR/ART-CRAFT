import './bootstrap';
import '@hotwired/turbo';
import './menu';

function usarImagenAlternativa(imagen) {
    const alternativa = imagen.dataset.imagenAlternativa;
    if (alternativa && imagen.getAttribute('src') !== alternativa) {
        imagen.src = alternativa;
    }
}

document.addEventListener('error', (evento) => {
    if (evento.target instanceof HTMLImageElement) {
        usarImagenAlternativa(evento.target);
    }
}, true);

document.querySelectorAll('img[data-imagen-alternativa]').forEach((imagen) => {
    if (imagen.complete && imagen.naturalWidth === 0) {
        usarImagenAlternativa(imagen);
    }
});
