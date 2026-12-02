import { tmdb, coverFor, titleOf, yearOf } from './catalogo.js';
import { fillFavoriteMetadata, removeFavorite } from './guardar.js';

const observer = new IntersectionObserver(entries => {
  entries.forEach(async entry => {
    if (!entry.isIntersecting) return;
    const card = entry.target;
    observer.unobserve(card);
    const { favoriteType, favoriteId } = card.dataset;
    try {
      const item = await tmdb(favoriteType + '/' + favoriteId);
      card.querySelector('.poster-cover').replaceWith(coverFor(item));
      card.querySelector('.poster-card strong').textContent = titleOf(item);
      const metadata = card.querySelector('.favorite-meta');
      metadata.textContent = [metadata.textContent, yearOf(item)].filter(Boolean).join(' · ');
      await fillFavoriteMetadata(favoriteType, item);
    } catch {
      // La ficha guardada sigue accesible cuando TMDB falla.
    }
  });
}, { rootMargin: '200px' });

function observeCards() {
  observer.disconnect();
  document.querySelectorAll('[data-needs-metadata]').forEach(card => observer.observe(card));
}

let revision = 0;
document.addEventListener('favorites:change', async () => {
  const current = ++revision;
  try {
    const response = await fetch(location.href, { cache: 'no-store' });
    if (!response.ok) throw new Error();
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    if (current !== revision) return;
    const main = page.querySelector('main');
    if (!main) throw new Error();
    document.querySelector('main').replaceWith(main);
    observeCards();
  } catch {
    if (current === revision) location.reload();
  }
});

document.addEventListener('submit', async event => {
  if (!event.target.matches('.library-form')) return;
  event.preventDefault();
  const card = event.target.closest('.library-card');
  const { favoriteType, favoriteId } = card.dataset;
  const button = event.target.querySelector('button');
  button.disabled = true;
  try {
    await removeFavorite(favoriteType, favoriteId);
  } catch {
    button.disabled = false;
    const message = document.createElement('p');
    message.setAttribute('role', 'status');
    message.textContent = 'No pudimos quitar el título. Volvé a intentarlo.';
    const previous = event.target.querySelector('[role="status"]');
    if (previous) previous.replaceWith(message);
    else event.target.append(message);
  }
});

observeCards();
