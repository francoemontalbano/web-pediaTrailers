import { tmdb, element, titleOf, yearOf, scoreOf, votesOf, detailLink, coverFor, selectType } from './catalogo.js';
import { saveButton } from './guardar.js';

const buttons = [...document.querySelectorAll('[data-type]')];
const heading = document.getElementById('ranking-title');
const status = document.getElementById('ranking-status');
const list = document.getElementById('ranking-list');
const cache = new Map();
let request = 0;

function rankingEntry(item, type, rank) {
  const row = element('li', 'ranking-entry');
  const link = element('a', 'ranking-link');
  link.href = detailLink(type, item.id);

  const description = element('div', 'ranking-description');
  description.append(element('h3', '', titleOf(item)));
  if (yearOf(item)) description.append(element('p', '', yearOf(item)));
  if (item.overview) description.append(element('p', 'ranking-overview', item.overview));

  const rating = element('div', 'ranking-rating');
  rating.append(
    element('strong', '', item.vote_count ? scoreOf(item) + ' / 10' : scoreOf(item)),
    element('span', '', votesOf(item)),
  );
  const position = element('span', 'ranking-position', String(rank));
  position.setAttribute('aria-label', 'Puesto ' + rank);
  link.append(position, coverFor(item, 'w185'), description, rating);
  row.append(link, saveButton(type, item));
  return row;
}

async function showRanking(type) {
  const current = ++request;
  selectType(buttons, type);
  heading.textContent = type === 'movie' ? 'Top 10 de películas' : 'Top 10 de series';
  status.hidden = false;
  status.textContent = 'Cargando ranking…';
  list.replaceChildren();

  try {
    if (!cache.has(type)) {
      const data = await tmdb(type + '/top_rated');
      cache.set(type, data.results.slice(0, 10));
    }
    if (current !== request) return;
    const items = cache.get(type);
    list.replaceChildren(...items.map((item, index) => rankingEntry(item, type, index + 1)));
    status.hidden = items.length > 0;
    status.textContent = 'No hay títulos disponibles para este ranking.';
  } catch {
    if (current === request) status.textContent = 'No se pudo cargar el ranking. Volvé a seleccionar Películas o Series para reintentar.';
  }
}

buttons.forEach(button => button.addEventListener('click', () => showRanking(button.dataset.type)));
showRanking('movie');
