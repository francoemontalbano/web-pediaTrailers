import { tmdb } from './catalogo.js';
import { saveableCard, saveButton } from './guardar.js';

const filters = document.querySelector('.catalog-filters');
const grid = document.getElementById('movie-posters');
const status = document.getElementById('catalog-status');
const imageBase = 'https://image.tmdb.org/t/p/';
const labels = { movie: 'Película', tv: 'Serie' };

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

async function initCatalog() {
  const results = await Promise.allSettled([loadTrending('movie'), loadTrending('tv')]);
  const [movies, series] = results.map(result => result.status === 'fulfilled' ? result.value : []);
  const items = Array.from({ length: Math.max(movies.length, series.length) }, (_, index) => [movies[index], series[index]])
    .flat().filter(Boolean);
  const featured = items.find(item => item.backdrop_path);
  if (featured) showFeature(featured);

  const buttons = [...filters.querySelectorAll('button')];
  function render(filter) {
    const visible = items.filter(item => filter === 'all' || item.media_type === filter);
    grid.replaceChildren(...visible.map(posterCard));
    status.hidden = visible.length > 0;
    status.textContent = 'No se pudieron cargar las tendencias. Volvé a intentarlo en unos minutos.';
    buttons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.filter === filter)));
  }

  buttons.forEach(button => button.addEventListener('click', () => render(button.dataset.filter)));
  render('all');
}

initCatalog();
