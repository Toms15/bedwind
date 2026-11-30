/**
 * Script del blocco Carosello (acf/carousel): script module caricato solo nelle
 * pagine che mostrano il blocco (App\Blocks\BlockAssets), una volta per pagina
 * anche con più istanze. Non importare CSS da qui: usa style.css.
 *
 * Ogni [data-block="carousel"] è un carosello Swiper indipendente, con i propri
 * pulsanti (<x-content.carousel-navigation id="carousel">) e la propria
 * paginazione, cercati dentro la sezione. Solo i moduli usati: Navigation,
 * Pagination e A11y. Niente autoplay. Con prefers-reduced-motion le slide
 * cambiano senza animazione (speed 0), anche se la preferenza cambia mentre la
 * pagina è aperta.
 *
 * Tastiera: niente modulo Keyboard di Swiper, che ascolta keydown su document
 * e, finché un carosello è visibile, blocca PageUp/PageDown e le frecce in
 * tutta la pagina (e fa scorrere tutti i caroselli visibili). Qui le frecce
 * ←/→ cambiano slide solo con il focus dentro la sezione (pulsanti, bullet,
 * link delle slide); PageUp/PageDown restano alla pagina.
 */

import Swiper from 'swiper';
import { A11y, Navigation, Pagination } from 'swiper/modules';

/** Durata della transizione fra le slide, in millisecondi. */
const SPEED = 400;

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

/**
 * Messaggi del modulo A11y, tradotti nel modulo Blade (data-messages): i
 * segnaposto %1$s e %2$s diventano quelli di Swiper.
 *
 * @param {HTMLElement} section
 * @returns {Record<string, string>}
 */
function messages(section) {
  let parsed = {};

  try {
    parsed = JSON.parse(section.dataset.messages ?? '{}');
  } catch {
    // Messaggi non validi: restano quelli di default di Swiper.
  }

  const placeholders = (text) =>
    typeof text === 'string'
      ? text.replace('%1$s', '{{index}}').replace('%2$s', '{{slidesLength}}')
      : undefined;

  return Object.fromEntries(
    Object.entries({
      prevSlideMessage: parsed.prev,
      nextSlideMessage: parsed.next,
      firstSlideMessage: parsed.first,
      lastSlideMessage: parsed.last,
      paginationBulletMessage: placeholders(parsed.bullet),
      slideLabelMessage: placeholders(parsed.slide),
      containerRoleDescriptionMessage: parsed.carousel,
      itemRoleDescriptionMessage: parsed.item,
    }).filter(([, value]) => typeof value === 'string' && value !== ''),
  );
}

/**
 * Frecce ←/→ con il focus dentro la sezione: slide precedente/successiva.
 * Ignora i tasti con un modificatore e i campi di testo.
 *
 * @param {HTMLElement} section
 * @param {Swiper} swiper
 */
function bindKeyboard(section, swiper) {
  section.addEventListener('keydown', (event) => {
    if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
      return;
    }

    if (
      event.target instanceof Element &&
      event.target.closest('input, textarea, select, [contenteditable]')
    ) {
      return;
    }

    if (event.key === 'ArrowLeft') {
      event.preventDefault();
      swiper.slidePrev();
    } else if (event.key === 'ArrowRight') {
      event.preventDefault();
      swiper.slideNext();
    }
  });
}

const carousels = [];

for (const section of document.querySelectorAll('[data-block="carousel"]')) {
  const element = section.querySelector('.swiper');

  if (!element) {
    continue;
  }

  const swiper = new Swiper(element, {
    modules: [Navigation, Pagination, A11y],
    slidesPerView: 1,
    spaceBetween: 24,
    speed: reducedMotion.matches ? 0 : SPEED,
    // Breakpoint di Tailwind: md (48rem) e lg (64rem).
    breakpoints: {
      768: { slidesPerView: 2 },
      1024: { slidesPerView: 3 },
    },
    navigation: {
      prevEl: section.querySelector('.carousel-prev'),
      nextEl: section.querySelector('.carousel-next'),
    },
    pagination: {
      el: section.querySelector('.swiper-pagination'),
      clickable: true,
    },
    a11y: messages(section),
  });

  bindKeyboard(section, swiper);
  carousels.push(swiper);
}

reducedMotion.addEventListener('change', () => {
  for (const swiper of carousels) {
    swiper.params.speed = reducedMotion.matches ? 0 : SPEED;
  }
});
