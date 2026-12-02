import { tmdb, element, titleOf, yearOf, scoreOf, detailLink, coverFor, selectType } from './catalogo.js';
import { saveableCard } from './guardar.js';

const buttons = [...document.querySelectorAll('[data-type]')];
const genre = document.getElementById('genre-select');
const sort = document.getElementById('genre-sort');
const heading = document.getElementById('genre-title');
const status = document.getElementById('genre-status');
const grid = document.getElementById('genre-results');
const more = document.getElementById('genre-more');
const genreCache = new Map();
const selectedGenres = new Map();
let type = 'movie';
let request = 0;
let page = 0;

function genreCard(item) {
  const link = element('a', 'poster-card');
  link.href = detailLink(type, item.id);
  const metadata = [yearOf(item), item.vote_count ? '★ ' + scoreOf(item) : ''].filter(Boolean);
  link.append(coverFor(item), element('strong', '', titleOf(item)), element('span', '', metadata.join(' · ')));
  return saveableCard(link, type, item);
}

async function showResults(append = false) {
  if (!genre.value) return;
  const current = ++request;
  const nextPage = append ? page + 1 : 1;
  const typeLabel = type === 'movie' ? 'Películas' : 'Series';
  heading.textContent = typeLabel + ' · ' + genre.selectedOptions[0].textContent;
  if (!append) grid.replaceChildren();
  more.hidden = true;
  status.hidden = false;
  status.textContent = 'Cargando títulos…';

  try {
    const date = type === 'movie' ? 'primary_release_date' : 'first_air_date';
    const filters = {
      with_genres: genre.value,
      sort_by: sort.value === 'date' ? date + '.desc' : sort.value,
      page: nextPage,
    };
    if (sort.value === 'vote_average.desc') filters['vote_count.gte'] = 50;
    if (sort.value === 'date') filters[date + '.lte'] = new Date().toISOString().slice(0, 10);
    const data = await tmdb('discover/' + type, filters);
    if (current !== request) return;
    grid.append(...data.results.map(genreCard));
    page = nextPage;
    status.hidden = grid.childElementCount > 0;
    status.textContent = 'No hay títulos para este género y orden.';
    more.hidden = page >= Math.min(data.total_pages, 500) || data.results.length === 0;
    more.textContent = 'Cargar más';
  } catch {
    if (current !== request) return;
    status.textContent = 'No se pudieron cargar los títulos.';
    more.hidden = false;
    more.textContent = 'Reintentar';
  }
}

async function showGenres(nextType) {
  const current = ++request;
  type = nextType;
  page = 0;
  selectType(buttons, type);
  genre.disabled = true;
  genre.replaceChildren();
  grid.replaceChildren();
  more.hidden = true;
  heading.textContent = type === 'movie' ? 'Películas' : 'Series';
  status.hidden = false;
  status.textContent = 'Cargando géneros…';

  try {
    if (!genreCache.has(nextType)) {
      const data = await tmdb('genre/' + nextType + '/list');
      genreCache.set(nextType, data.genres);
    }
    if (current !== request) return;
    const genres = genreCache.get(nextType);
    genre.replaceChildren(...genres.map(item => new Option(item.name, item.id)));
    if (!genres.length) {
      status.textContent = 'No hay géneros disponibles.';
      return;
    }
    if (selectedGenres.has(type)) genre.value = selectedGenres.get(type);
    genre.disabled = false;
    showResults();
  } catch {
    if (current === request) status.textContent = 'No se pudieron cargar los géneros. Volvé a seleccionar el tipo de contenido para reintentar.';
  }
}

buttons.forEach(button => button.addEventListener('click', () => showGenres(button.dataset.type)));
genre.addEventListener('change', () => {
  selectedGenres.set(type, genre.value);
  page = 0;
  showResults();
});
sort.addEventListener('change', () => {
  page = 0;
  showResults();
});
more.addEventListener('click', () => showResults(page > 0));
showGenres('movie');
