import { tmdb, showRequestError } from './catalogo.js';
import { saveableCard, saveButton } from './guardar.js';

const filters = document.querySelector('.catalog-filters');
const grid = document.getElementById('movie-posters');
const status = document.getElementById('catalog-status');
const imageBase = 'https://image.tmdb.org/t/p/';
const labels = { movie: 'Película', tv: 'Serie' };
const buttons = [...filters.querySelectorAll('button')];
let activeFilter = 'all';
let items = [];
let missingTypes = new Set();

function detailUrl(item) {
  return (item.media_type === 'movie' ? 'detalle-pelicula.php' : 'detalle-serie.php') + '?id=' + item.id;
}

function showFeature(item) {
  const art = document.getElementById('featured-art');
  const backdrop = new Image();
  backdrop.onload = () => { art.src = backdrop.src; };
  backdrop.src = imageBase + 'w1280' + item.backdrop_path;
  document.getElementById('featured-title').textContent = item.title || item.name;
  const metadata = document.getElementById('featured-meta');
  const year = (item.release_date || item.first_air_date || '').slice(0, 4);
  metadata.textContent = [labels[item.media_type], year, item.vote_average ? '★ ' + item.vote_average.toFixed(1) : ''].filter(Boolean).join('  ·  ');
  metadata.hidden = false;
  const summary = document.getElementById('featured-summary');
  summary.textContent = item.overview || '';
  summary.hidden = !item.overview;
  const link = document.getElementById('featured-link');
  link.href = detailUrl(item);
  link.textContent = 'Ver ficha y tráiler';
  link.parentElement.querySelector('.save-toggle')?.remove();
  link.parentElement.append(saveButton(item.media_type, item));
}

function posterCard(item) {
  const link = document.createElement('a');
  link.className = 'poster-card';
  link.href = detailUrl(item);

  const cover = document.createElement('div');
  cover.className = 'poster-cover';
  if (item.poster_path) {
    const image = document.createElement('img');
    image.src = imageBase + 'w342' + item.poster_path;
    image.alt = '';
    image.loading = 'lazy';
    cover.append(image);
  }

  const title = document.createElement('strong');
  title.textContent = item.title || item.name;
  const type = document.createElement('span');
  type.textContent = labels[item.media_type];
  link.append(cover, title, type);
  return saveableCard(link, item.media_type, item);
}

async function loadTrending(type) {
  const data = await tmdb('trending/' + type + '/day');
  return data.results.map(item => ({ ...item, media_type: type }));
}

function renderCatalog() {
  const visible = items.filter(item => activeFilter === 'all' || item.media_type === activeFilter);
  grid.replaceChildren(...visible.map(posterCard));
  const hasError = activeFilter === 'all' ? missingTypes.size > 0 : missingTypes.has(activeFilter);
  if (hasError) {
    const message = visible.length ? 'Algunas tendencias no se pudieron cargar.' : 'No se pudieron cargar las tendencias.';
    showRequestError(status, message, loadCatalog);
  } else {
    status.hidden = visible.length > 0;
    status.textContent = 'Todavía no hay tendencias en esta categoría.';
  }
  buttons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.filter === activeFilter)));
}

async function loadCatalog() {
  status.hidden = false;
  status.textContent = 'Cargando tendencias…';
  buttons.forEach(button => { button.disabled = true; });
  const results = await Promise.allSettled([loadTrending('movie'), loadTrending('tv')]);
  const [movies, series] = results.map(result => result.status === 'fulfilled' ? result.value : []);
  missingTypes = new Set(['movie', 'tv'].filter((_, index) => results[index].status === 'rejected'));
  items = Array.from({ length: Math.max(movies.length, series.length) }, (_, index) => [movies[index], series[index]])
    .flat().filter(Boolean);
  const featured = items.find(item => item.backdrop_path);
  if (featured) showFeature(featured);

  buttons.forEach(button => { button.disabled = false; });
  renderCatalog();
}

buttons.forEach(button => button.addEventListener('click', () => {
  activeFilter = button.dataset.filter;
  renderCatalog();
}));
loadCatalog();
