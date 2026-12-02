import { tmdb, element, titleOf, detailLink, coverFor, selectType } from './catalogo.js';
import { saveableCard } from './guardar.js';

const buttons = [...document.querySelectorAll('[data-type]')];
const heading = document.getElementById('releases-title');
const weekSelect = document.getElementById('releases-week');
const previous = document.getElementById('releases-prev');
const next = document.getElementById('releases-next');
const status = document.getElementById('releases-status');
const results = document.getElementById('releases-results');
const more = document.getElementById('releases-more');
const formatter = new Intl.DateTimeFormat('es-AR', { day: 'numeric', month: 'long', timeZone: 'UTC' });
const today = new Intl.DateTimeFormat('sv-SE', { timeZone: 'America/Argentina/Buenos_Aires' }).format(new Date());
const batchSize = 8;

function addDays(day, days) {
  const date = new Date(day);
  date.setUTCDate(date.getUTCDate() + days);
  return date.toISOString().slice(0, 10);
}

function weeksBetween(from, to, alignToEnd = false) {
  const weeks = [];
  const initialEnd = alignToEnd ? addDays(to, -7 * Math.floor((Date.parse(to) - Date.parse(from)) / 604800000)) : addDays(from, 6);
  let end = initialEnd;
  while (from <= to) {
    const lastDay = end < to ? end : to;
    weeks.push({ from, to: lastDay, page: 0, totalPages: 1, items: new Map() });
    from = addDays(lastDay, 1);
    end = addDays(end, 7);
  }
  return weeks;
}

const views = {
  recent: { label: 'Estrenos recientes', order: 'desc', weeks: weeksBetween(addDays(today, -29), today, true) },
  upcoming: { label: 'Próximos estrenos', order: 'asc', weeks: weeksBetween(addDays(today, 1), addDays(today, 45)) },
};
views.recent.index = views.recent.weeks.length - 1;
views.upcoming.index = 0;

let mode = 'recent';
let request = 0;
let limit = batchSize;

function releaseCard(item) {
  const link = element('a', 'poster-card');
  link.href = detailLink('movie', item.id);
  const date = element('time', '', formatter.format(new Date(item.release_date)));
  date.dateTime = item.release_date;
  link.append(coverFor(item), element('strong', '', titleOf(item)), date);
  return saveableCard(link, 'movie', item);
}

function render(view, week) {
  const movies = [...week.items.values()].sort((a, b) => {
    const order = a.release_date.localeCompare(b.release_date);
    return (view.order === 'asc' ? order : -order) || titleOf(a).localeCompare(titleOf(b), 'es-AR');
  });
  results.replaceChildren(...movies.slice(0, limit).map(releaseCard));
  more.textContent = 'Mostrar más de esta semana';
  more.hidden = movies.length <= limit && week.page >= week.totalPages;
  status.hidden = movies.length > 0;
  status.textContent = more.hidden ? 'No hay estrenos informados para esta semana.' : 'Todavía no hay títulos con fecha en esta tanda.';
}

async function loadWeek(view, week) {
  const current = ++request;
  const page = week.page + 1;
  status.hidden = false;
  status.textContent = 'Cargando estrenos…';
  more.hidden = true;

  try {
    const data = await tmdb('discover/movie', {
      region: 'AR',
      with_release_type: '3',
      'release_date.gte': week.from,
      'release_date.lte': week.to,
      sort_by: 'release_date.' + view.order,
      page,
    });
    const entries = await Promise.all(data.results.map(async movie => {
      if (movie.release_date && movie.release_date >= week.from && movie.release_date <= week.to) return movie;
      // Algunos reestrenos devuelven la fecha original en la búsqueda.
      try {
        const releases = await tmdb('movie/' + movie.id + '/release_dates');
        const argentina = releases.results.find(country => country.iso_3166_1 === 'AR');
        const dates = argentina?.release_dates.filter(release => release.type === 3)
          .map(release => release.release_date.slice(0, 10))
          .filter(date => date >= week.from && date <= week.to).sort() || [];
        const date = view.order === 'asc' ? dates[0] : dates.at(-1);
        return date ? { ...movie, release_date: date } : null;
      } catch {
        return null;
      }
    }));
    if (current !== request) return;
    entries.filter(Boolean).forEach(movie => week.items.set(movie.id, movie));
    week.page = page;
    week.totalPages = Math.min(data.total_pages, 500);
    render(view, week);
  } catch {
    if (current !== request) return;
    status.textContent = 'No se pudieron cargar los estrenos.';
    more.textContent = 'Reintentar';
    more.hidden = false;
  }
}

function showWeek(index) {
  request++;
  limit = batchSize;
  const view = views[mode];
  view.index = index;
  weekSelect.selectedIndex = index;
  previous.disabled = index === 0;
  next.disabled = index === view.weeks.length - 1;
  results.replaceChildren();
  const week = view.weeks[index];
  if (week.page) render(view, week);
  else loadWeek(view, week);
}

function showReleases(nextMode) {
  mode = nextMode;
  const view = views[mode];
  selectType(buttons, mode);
  heading.textContent = view.label;
  weekSelect.replaceChildren(...view.weeks.map(week =>
    new Option(formatter.formatRange(new Date(week.from), new Date(week.to)))));
  showWeek(view.index);
}

buttons.forEach(button => button.addEventListener('click', () => showReleases(button.dataset.type)));
weekSelect.addEventListener('change', () => showWeek(weekSelect.selectedIndex));
previous.addEventListener('click', () => showWeek(views[mode].index - 1));
next.addEventListener('click', () => showWeek(views[mode].index + 1));
more.addEventListener('click', () => {
  const view = views[mode];
  const week = view.weeks[view.index];
  if (week.items.size > limit) {
    limit += batchSize;
    render(view, week);
  } else {
    if (week.items.size >= limit) limit += batchSize;
    loadWeek(view, week);
  }
});
showReleases('recent');
