const apiKey = '5f4e3a08b9be2e852b443b4cb14f45f7';
const numberFormat = new Intl.NumberFormat('es-AR');
const scoreFormat = new Intl.NumberFormat('es-AR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });

export async function tmdb(path, params = {}) {
  const query = new URLSearchParams({ api_key: apiKey, language: 'es-ES', ...params });
  const response = await fetch('https://api.themoviedb.org/3/' + path + '?' + query, {
    signal: AbortSignal.timeout(8000),
  });
  if (!response.ok) {
    const error = new Error('TMDB no está disponible');
    error.status = response.status;
    throw error;
  }
  return response.json();
}

export function element(tag, className, value) {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (value !== undefined) node.textContent = value;
  return node;
}

export function showRequestError(status, message, retry) {
  const button = element('button', 'btn btn-outline-light', 'Reintentar');
  button.type = 'button';
  button.onclick = retry;
  status.hidden = false;
  status.replaceChildren(element('span', '', message), ' ', button);
}

export function titleOf(item) {
  return item.title || item.name || item.original_title || item.original_name || 'Título sin nombre';
}

export function yearOf(item) {
  return (item.release_date || item.first_air_date || '').slice(0, 4);
}

export function scoreOf(item) {
  return item.vote_count ? scoreFormat.format(item.vote_average) : 'Sin puntuación';
}

export function votesOf(item) {
  return numberFormat.format(item.vote_count) + (item.vote_count === 1 ? ' voto' : ' votos');
}

export function detailLink(type, id) {
  return (type === 'movie' ? 'detalle-pelicula.php?id=' : 'detalle-serie.php?id=') + id;
}

export function coverFor(item, size = 'w342') {
  const cover = element('div', 'poster-cover');
  if (item.poster_path) {
    const image = element('img');
    image.src = 'https://image.tmdb.org/t/p/' + size + item.poster_path;
    image.alt = '';
    image.loading = 'lazy';
    cover.append(image);
  }
  return cover;
}

export function selectType(buttons, type) {
  buttons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.type === type)));
}
