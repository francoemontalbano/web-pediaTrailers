import { tmdb, titleOf, yearOf, element, showRequestError } from './catalogo.js';
import { saveButton } from './guardar.js';

export function renderComments(container, comments) {
  if (!comments.length) {
    container.replaceChildren(element('p', '', 'No hay comentarios.'));
    return;
  }
  const format = new Intl.DateTimeFormat(undefined, { year: 'numeric', month: 'long', day: 'numeric' });
  container.replaceChildren(...comments.map(comment => {
    const date = new Date(comment.fecha);
    const byline = [Number.isNaN(date.getTime()) ? '' : format.format(date), comment.nombre_usuario].filter(Boolean).join(' - ');
    const entry = element('div', 'comment');
    entry.append(element('p', '', comment.comentario), element('span', '', byline));
    return entry;
  }));
}

export function showDetails(type, item) {
  const title = titleOf(item);
  document.querySelector('.detail-hero h1').textContent = title;
  document.title = title + ' | pediaTrailers';
  const duration = type === 'movie' ? item.runtime : item.episode_run_time?.[0] || item.last_episode_to_air?.runtime;
  const metadata = [type === 'movie' ? 'Película' : 'Serie', yearOf(item),
    duration ? duration + ' min' : '',
    type === 'tv' && item.number_of_seasons ? item.number_of_seasons + (item.number_of_seasons === 1 ? ' temporada' : ' temporadas') : '',
  ].filter(Boolean);
  document.querySelector('.detail-meta').textContent = metadata.join(' · ');
  const synopsis = document.querySelector('.detail-synopsis');
  synopsis.textContent = item.overview || 'Sin sinopsis disponible.';
  if (item.overview?.length > 240) {
    const button = element('button', 'detail-expand', 'Leer sinopsis completa');
    button.type = 'button';
    button.setAttribute('aria-expanded', 'false');
    button.onclick = () => {
      const expanded = synopsis.classList.toggle('detail-synopsis-expanded');
      button.setAttribute('aria-expanded', String(expanded));
      button.textContent = expanded ? 'Ver sinopsis breve' : 'Leer sinopsis completa';
    };
    synopsis.after(button);
  }
  document.querySelector('.detail-genres').textContent = item.genres?.map(genre => genre.name).join(' · ') || '';
  document.getElementById('favoriteForm').replaceChildren(saveButton(type, item));
  showTrailer(type, item);
}

function exploreLink() {
  const link = element('a', 'btn btn-outline-light', 'Volver a explorar');
  link.href = 'index.php#tendencias';
  return link;
}

export function showDetailError(error) {
  document.querySelector('.detail-hero h1').textContent = error.status === 404 ? 'Título no encontrado' : 'No pudimos cargar la ficha';
  const status = document.querySelector('.detail-synopsis');
  if (error.status === 404) status.replaceChildren(exploreLink());
  else showRequestError(status, 'Probá cargar la ficha de nuevo.', () => location.reload());
  document.querySelector('.detail-media').hidden = true;
  document.querySelectorAll('.detail-page > .section').forEach(section => { section.hidden = true; });
}

async function showTrailer(type, item) {
  const container = document.querySelector('.detail-trailer');
  const status = element('div', 'detail-trailer-message', 'Buscando tráiler…');
  status.setAttribute('role', 'status');
  container.replaceChildren(status);
  const footer = document.querySelector('.detail-trailer-links');
  footer.hidden = true;
  if (item.backdrop_path) container.style.backgroundImage = 'linear-gradient(#10111533, #101115b3), url("https://image.tmdb.org/t/p/w780' + item.backdrop_path + '")';
  const path = type + '/' + item.id + '/videos';
  const findTrailer = data => data.results?.find(video =>
    video.site === 'YouTube' && video.type === 'Trailer' && /^[\w-]{11}$/.test(video.key));
  const responses = await Promise.allSettled(['es-ES', 'en-US'].map(language => tmdb(path, { language })));
  const trailer = responses.map(response => response.status === 'fulfilled' ? findTrailer(response.value) : null).find(Boolean);
  if (!trailer) {
    if (responses.some(response => response.status === 'rejected')) {
      showRequestError(status, 'No pudimos cargar el tráiler.', () => showTrailer(type, item));
    } else {
      status.replaceChildren(element('p', '', 'Este título no tiene un tráiler disponible en TMDB.'), exploreLink());
    }
    return;
  }
  const play = element('button', 'btn btn-primary detail-play', '▶  Ver tráiler');
  play.type = 'button';
  play.onclick = () => {
    const frame = element('iframe');
    frame.src = 'https://www.youtube-nocookie.com/embed/' + trailer.key + '?autoplay=1&rel=0&cc_lang_pref=es';
    frame.title = 'Tráiler de ' + titleOf(item);
    frame.allow = 'autoplay; encrypted-media; picture-in-picture';
    frame.allowFullscreen = true;
    container.replaceChildren(frame);
    frame.focus();
  };
  const youtube = element('a', '', 'Ver en YouTube');
  youtube.href = 'https://www.youtube.com/watch?v=' + trailer.key;
  youtube.target = '_blank';
  youtube.rel = 'noopener noreferrer';
  footer.replaceChildren(youtube);
  footer.hidden = false;
  container.replaceChildren(play);
}
