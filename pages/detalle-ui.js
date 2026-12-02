import { tmdb, titleOf, yearOf, element } from './catalogo.js';
import { saveButton } from './guardar.js';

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

async function showTrailer(type, item) {
  const container = document.querySelector('.detail-trailer');
  const status = element('p', '', 'Buscando tráiler…');
  container.replaceChildren(status);
  const path = type + '/' + item.id + '/videos';
  const findTrailer = data => data.results?.find(video =>
    video.site === 'YouTube' && video.type === 'Trailer' && /^[\w-]{11}$/.test(video.key));
  const english = tmdb(path, { language: 'en-US' }).catch(() => null);
  let trailer;
  try {
    trailer = findTrailer(await tmdb(path, { language: 'es-ES' }));
  } catch {
    // La versión en inglés puede estar disponible.
  }
  if (!trailer) trailer = findTrailer(await english || {});
  if (!trailer) {
    status.textContent = 'Tráiler no disponible.';
    if (item.backdrop_path) container.style.backgroundImage = 'linear-gradient(#10111566, #101115cc), url("https://image.tmdb.org/t/p/w780' + item.backdrop_path + '")';
    return;
  }
  const frame = element('iframe');
  frame.src = 'https://www.youtube-nocookie.com/embed/' + trailer.key + '?rel=0&cc_lang_pref=es';
  frame.title = 'Tráiler de ' + titleOf(item);
  frame.allowFullscreen = true;
  container.replaceChildren(frame);
}
