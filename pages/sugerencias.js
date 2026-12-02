import { tmdb, element, coverFor, detailLink, titleOf, yearOf } from './catalogo.js';

const form = document.querySelector('.pedia-search');
const input = form.querySelector('input[type="search"]');
const suggestions = document.getElementById('search-suggestions');
const cache = new Map();
let timer;
let revision = 0;

function closeSuggestions() {
  revision++;
  clearTimeout(timer);
  suggestions.hidden = true;
}

function suggestionLink(item) {
  const link = element('a', 'search-suggestion');
  link.href = detailLink(item.media_type, item.id);
  const caption = element('span', '');
  caption.append(element('strong', '', titleOf(item)), element('small', '',
    [item.media_type === 'movie' ? 'Película' : 'Serie', yearOf(item)].filter(Boolean).join(' · ')));
  link.append(coverFor(item, 'w92'), caption);
  return link;
}

input.setAttribute('autocomplete', 'off');
input.setAttribute('aria-controls', suggestions.id);
input.addEventListener('input', () => {
  closeSuggestions();
  const query = input.value.trim();
  if (query.length < 2) return;
  const current = revision;
  timer = setTimeout(async () => {
    try {
      if (!cache.has(query)) {
        const data = await tmdb('search/multi', { query });
        if (cache.size >= 25) cache.clear();
        cache.set(query, data.results.filter(item => item.media_type === 'movie' || item.media_type === 'tv').slice(0, 6));
      }
      if (current !== revision || !form.contains(document.activeElement)) return;
      const items = cache.get(query);
      const all = element('a', 'search-all', 'Ver todos los resultados');
      all.href = 'resultados.php?' + new URLSearchParams({ searchTerm: query });
      const links = items.map(suggestionLink);
      suggestions.replaceChildren(...(links.length ? links : [element('p', 'search-empty', 'Sin coincidencias')]), all);
      suggestions.hidden = false;
    } catch {
      // El formulario de búsqueda sigue disponible.
    }
  }, 250);
});
input.addEventListener('focus', () => {
  if (input.value.trim().length >= 2) input.dispatchEvent(new Event('input'));
});
form.addEventListener('focusout', event => {
  if (!form.contains(event.relatedTarget)) closeSuggestions();
});
form.addEventListener('keydown', event => {
  if (suggestions.hidden) return;
  if (event.key === 'Escape') {
    closeSuggestions();
    input.focus();
    closeSuggestions();
    return;
  }
  if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
  const options = [input, ...suggestions.querySelectorAll('a')];
  const position = options.indexOf(document.activeElement);
  if (position < 0) return;
  event.preventDefault();
  options[(position + (event.key === 'ArrowDown' ? 1 : options.length - 1)) % options.length].focus();
});
