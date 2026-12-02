import { tmdb, element, titleOf, yearOf, scoreOf, votesOf, showRequestError } from './catalogo.js';
import { saveButton } from './guardar.js';

const page = document.querySelector('.detail-page');
const type = page.dataset.mediaType;
const id = new URLSearchParams(location.search).get('id');
const resource = type + '/' + id;
const content = document.querySelector('.detail-content');
const title = document.getElementById('detail-title');
const imageBase = 'https://image.tmdb.org/t/p/';
const dateFormat = new Intl.DateTimeFormat('es-AR', { year: 'numeric', month: 'short', day: 'numeric' });
const genreNames = new Map([[10759, 'Acción y aventura'], [10765, 'Ciencia ficción y fantasía'], [10768, 'Guerra y política']]);

function photo(path, size, alt = '', eager = false) {
  const image = element('img', '');
  image.src = imageBase + size + path;
  image.alt = alt;
  image.loading = eager ? 'eager' : 'lazy';
  image.decoding = 'async';
  return image;
}

function renderHero(item) {
  title.textContent = titleOf(item);
  document.title = title.textContent + ' | pediaTrailers';
  const duration = type === 'movie' ? item.runtime : item.episode_run_time?.[0] || item.last_episode_to_air?.runtime;
  const seasons = item.number_of_seasons;
  document.querySelector('.detail-meta').textContent = [
    type === 'movie' ? 'Película' : 'Serie',
    yearOf(item),
    duration ? duration + (type === 'movie' ? ' min' : ' min por episodio') : '',
    type === 'tv' && seasons ? seasons + (seasons === 1 ? ' temporada' : ' temporadas') : '',
  ].filter(Boolean).join(' · ');
  if (item.backdrop_path) {
    document.querySelector('.detail-backdrop').append(photo(item.backdrop_path, 'w1280', '', true));
  }
  if (item.poster_path) {
    const poster = document.querySelector('.detail-poster');
    poster.append(photo(item.poster_path, 'w342', '', true));
    poster.hidden = false;
  }
  const score = document.getElementById('detail-score');
  if (item.vote_count) {
    const star = element('span', '', '★');
    star.setAttribute('aria-hidden', 'true');
    score.append(star, ' ', element('strong', '', scoreOf(item) + ' / 10'),
      element('span', 'detail-votes', votesOf(item)));
    score.setAttribute('title', 'Puntuación de TMDB');
    score.hidden = false;
  }
  const genres = document.querySelector('.detail-genres');
  genres.replaceChildren(...(item.genres ?? []).map(genre => element('li', '', genreNames.get(genre.id) || genre.name)));
  genres.hidden = !genres.childElementCount;
  document.getElementById('favoriteForm').append(saveButton(type, item));
}

async function showSynopsis(item) {
  const synopsis = document.querySelector('.detail-synopsis');
  let overview = item.overview?.trim();
  if (!overview) {
    synopsis.textContent = 'Buscando sinopsis…';
    try {
      const fallback = await tmdb(resource, { language: 'en-US' });
      overview = fallback.overview?.trim();
      if (overview) {
        const label = element('small', 'detail-language', 'Sinopsis en inglés');
        synopsis.before(label);
        synopsis.lang = 'en';
      }
    } catch {
      // La ficha se mantiene disponible cuando falla el idioma alternativo.
    }
  }
  synopsis.textContent = overview || 'Sin sinopsis disponible.';
  if (overview && synopsis.scrollHeight > synopsis.clientHeight + 1) {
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
}

async function showTrailer(item) {
  const container = document.querySelector('.detail-trailer');
  const watch = document.getElementById('detail-watch');
  const youtube = document.getElementById('trailer-youtube');
  watch.hidden = true;
  youtube.hidden = true;
  const status = element('div', 'detail-trailer-message', 'Buscando tráiler…');
  status.setAttribute('role', 'status');
  container.replaceChildren(status);
  if (item.backdrop_path) container.prepend(photo(item.backdrop_path, 'w780'));
  const findTrailer = data => data.results?.find(video =>
    video.site === 'YouTube' && video.type === 'Trailer' && /^[\w-]{11}$/.test(video.key));
  const responses = await Promise.allSettled(['es-ES', 'en-US'].map(language => tmdb(resource + '/videos', { language })));
  const trailer = responses.map(response => response.status === 'fulfilled' ? findTrailer(response.value) : null).find(Boolean);
  if (!trailer) {
    if (responses.some(response => response.status === 'rejected')) {
      showRequestError(status, 'No pudimos cargar el tráiler.', () => showTrailer(item));
    } else {
      status.textContent = 'Este título no tiene un tráiler disponible.';
    }
    return;
  }
  const play = element('button', 'btn btn-primary detail-play', '▶  Reproducir tráiler');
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
  watch.hidden = false;
  watch.onclick = () => {
    if (container.contains(play)) play.click();
  };
  youtube.hidden = false;
  youtube.href = 'https://www.youtube.com/watch?v=' + trailer.key;
  status.replaceWith(play);
  const preview = element('img', '');
  preview.alt = '';
  preview.onload = () => {
    if (!container.contains(play)) return;
    container.querySelector('img')?.remove();
    container.prepend(preview);
  };
  preview.src = 'https://i.ytimg.com/vi/' + trailer.key + '/hqdefault.jpg';
}

async function showProviders() {
  const panel = document.getElementById('detail-providers');
  panel.textContent = 'Cargando plataformas…';
  try {
    const data = await tmdb(resource + '/watch/providers');
    const argentina = data.results?.AR || {};
    const groups = [
      ['Suscripción', argentina.flatrate ?? []],
      ['Gratis', [...(argentina.free ?? []), ...(argentina.ads ?? [])]],
      ['Alquiler o compra', [...(argentina.rent ?? []), ...(argentina.buy ?? [])]],
    ].filter(([, providers]) => providers.length > 0);

    if (!groups.length) {
      panel.textContent = 'No hay opciones informadas para Argentina.';
      return;
    }
    panel.replaceChildren(...groups.map(([name, providers]) => {
      const group = element('div', 'detail-provider-group');
      const list = element('ul', 'detail-provider-list');
      const unique = new Map(providers.map(provider => [provider.provider_id, provider]));
      list.append(...Array.from(unique.values(), provider => {
        const row = element('li', '');
        if (provider.logo_path) row.append(photo(provider.logo_path, 'w92'));
        row.append(element('span', '', provider.provider_name));
        return row;
      }));
      group.append(element('h3', '', name), list);
      return group;
    }));
    const source = element('small', 'detail-language', 'Disponibilidad informada por JustWatch.');
    panel.append(source);
  } catch {
    showRequestError(panel, 'No pudimos consultar las plataformas.', showProviders);
  }
}

function setupCastScroll(list) {
  const controls = document.querySelector('[data-scroll-target="detail-cast"]');
  const [previous, next] = controls.querySelectorAll('button');
  const update = () => {
    const max = list.scrollWidth - list.clientWidth;
    controls.hidden = max < 4;
    previous.disabled = list.scrollLeft <= 2;
    next.disabled = list.scrollLeft >= max - 2;
  };
  controls.addEventListener('click', event => {
    const step = Number(event.target.closest('button')?.dataset.scroll);
    if (!step) return;
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
    list.scrollBy({ left: step * Math.round(list.clientWidth * .8), behavior: reducedMotion ? 'auto' : 'smooth' });
  });
  list.addEventListener('scroll', update, { passive: true });
  new ResizeObserver(update).observe(list);
  update();
}

async function showCast() {
  const status = document.getElementById('cast-status');
  const list = document.getElementById('detail-cast');
  status.textContent = 'Cargando reparto…';
  try {
    const { cast = [] } = await tmdb(resource + '/credits');
    if (!cast.length) {
      status.textContent = 'No se informó el reparto de este título.';
      return;
    }
    list.replaceChildren(...cast.slice(0, 10).map(person => {
      const card = element('li', 'detail-cast-card');
      const portrait = element('div', 'detail-cast-photo');
      if (person.profile_path) portrait.append(photo(person.profile_path, 'w185'));
      card.append(portrait, element('strong', '', person.name));
      if (person.character) card.append(element('span', '', person.character));
      return card;
    }));
    status.hidden = true;
    list.hidden = false;
    setupCastScroll(list);
  } catch {
    showRequestError(status, 'No pudimos cargar el reparto.', showCast);
  }
}

async function showGallery() {
  const status = document.getElementById('gallery-status');
  const list = document.getElementById('detail-gallery');
  status.textContent = 'Cargando imágenes…';
  try {
    const { backdrops = [] } = await tmdb(resource + '/images', { language: 'en-US', include_image_language: 'es,en,null' });
    if (!backdrops.length) {
      status.textContent = 'No hay imágenes disponibles para este título.';
      return;
    }
    list.replaceChildren(...backdrops.slice(0, 3).map(({ file_path }, index) => {
      const entry = element('li', '');
      const link = element('a', '');
      link.href = imageBase + 'original' + file_path;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.setAttribute('aria-label', 'Abrir imagen ' + (index + 1) + ' en tamaño completo');
      link.append(photo(file_path, 'w780'));
      entry.append(link);
      return entry;
    }));
    status.hidden = true;
    list.hidden = false;
  } catch {
    showRequestError(status, 'No pudimos cargar las imágenes.', showGallery);
  }
}

async function loadComments() {
  const comments = document.getElementById('comments-container');
  try {
    const query = new URLSearchParams({ mediaId: id, type });
    const response = await fetch('obtener-comentarios.php?' + query, { signal: AbortSignal.timeout(8000) });
    if (!response.ok) throw new Error();
    const data = await response.json();
    comments.replaceChildren(...(data.length ? data.map(comment => {
      const article = element('article', 'detail-comment');
      const person = comment.nombre_usuario || 'Usuario';
      const avatar = element('span', 'detail-comment-avatar', Array.from(person)[0].toLocaleUpperCase('es-AR'));
      avatar.setAttribute('aria-hidden', 'true');
      const header = element('div', 'detail-comment-byline');
      header.append(element('strong', '', person));
      const date = new Date(comment.fecha?.replace(' ', 'T'));
      if (!Number.isNaN(date.getTime())) {
        const time = element('time', '', dateFormat.format(date));
        time.dateTime = date.toISOString();
        header.append(time);
      }
      article.append(avatar, header, element('p', '', comment.comentario || ''));
      return article;
    }) : [element('p', '', 'Todavía no hay comentarios.')]));
  } catch {
    showRequestError(comments, 'No pudimos cargar los comentarios.', loadComments);
  }
}

function setupComments() {
  const form = document.getElementById('commentForm');
  form?.addEventListener('submit', async event => {
    event.preventDefault();
    const text = document.getElementById('commentText');
    const status = document.getElementById('comment-status');
    const submit = form.querySelector('button');
    const comment = text.value.trim();
    if (!comment) {
      status.textContent = 'Escribí un comentario antes de publicarlo.';
      return;
    }
    submit.disabled = true;
    status.textContent = 'Publicando…';
    try {
      const endpoint = type === 'movie' ? 'agregar-comentario-pelicula.php' : 'agregar-comentario-serie.php';
      const response = await fetch(endpoint, {
        method: 'POST',
        body: new URLSearchParams({
          mediaId: id,
          commentText: comment,
          fecha: new Date().toISOString().slice(0, 19).replace('T', ' '),
        }),
        signal: AbortSignal.timeout(8000),
      });
      if (!response.ok) throw new Error();
      const result = await response.json();
      if (!result.success) {
        status.textContent = result.message || 'No se pudo publicar el comentario.';
        return;
      }
      text.value = '';
      status.textContent = 'Comentario publicado.';
      await loadComments();
    } catch {
      status.textContent = 'No se pudo publicar. Volvé a intentarlo.';
    } finally {
      submit.disabled = false;
    }
  });
  loadComments();
}

function showDetailError(error) {
  const notice = document.getElementById('detail-error');
  notice.hidden = false;
  if (error.status === 404) {
    title.textContent = 'Título no encontrado';
    const link = element('a', 'btn btn-outline-light', 'Volver a explorar');
    link.href = 'index.php#tendencias';
    notice.replaceChildren(link);
  } else {
    title.textContent = 'No pudimos cargar la ficha';
    showRequestError(notice, 'Probá cargar la ficha de nuevo.', () => location.reload());
  }
}

async function loadDetail() {
  try {
    if (!/^\d+$/.test(id ?? '')) throw Object.assign(new Error(), { status: 404 });
    const item = await tmdb(resource);
    renderHero(item);
    content.hidden = false;
    showSynopsis(item);
    showTrailer(item);
    showProviders();
    showCast();
    showGallery();
    setupComments();
  } catch (error) {
    showDetailError(error);
  }
}

loadDetail();
