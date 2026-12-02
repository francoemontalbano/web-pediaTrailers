import { element, titleOf, yearOf, tmdb } from './catalogo.js';

const saved = new Set();
const genreLists = new Map();
const pending = new Set();
const api = 'biblioteca-api.php';
let account;

function credentials() {
  if (!account) {
    account = fetch(api).then(response => {
      if (!response.ok) throw new Error('No pudimos consultar tus favoritos.');
      return response.json();
    }).then(data => {
      for (const [type, ids] of Object.entries(data.saved || {})) {
        ids.forEach(id => saved.add(type + ':' + id));
      }
      return data;
    }).catch(error => {
      account = undefined;
      throw error;
    });
  }
  return account;
}

async function change(action, type, id, metadata = {}) {
  const { token } = await credentials();
  const response = await fetch(api, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action, type, id, token, ...metadata }),
  });
  const data = await response.json();
  if (!response.ok) throw new Error(data.message || 'No pudimos actualizar tus favoritos.');
  if (action !== 'metadata') {
    const key = type + ':' + id;
    if (data.saved) saved.add(key);
    else saved.delete(key);
    updateButtons(key);
    document.dispatchEvent(new CustomEvent('favorites:change'));
  }
  return data;
}

function notice(message, undo, signIn = false) {
  let panel = document.getElementById('favorite-notice');
  if (!panel) {
    panel = element('aside', 'favorite-notice');
    panel.id = 'favorite-notice';
    document.body.append(panel);
  }
  const text = element('span', '', message);
  text.setAttribute('role', 'status');
  panel.replaceChildren(text);
  if (signIn) {
    const link = element('a', 'btn btn-outline-light', 'Iniciar sesión');
    link.href = 'cerrarsesion.php';
    panel.append(link);
  }
  if (undo) {
    const button = element('button', 'btn btn-outline-light', 'Deshacer');
    button.onclick = async () => {
      button.disabled = true;
      try {
        await undo();
        notice('Favorito restaurado.');
      } catch (error) {
        notice(error.message);
      }
    };
    panel.append(button);
  }
  const close = element('button', 'favorite-notice-close', '×');
  close.setAttribute('aria-label', 'Cerrar aviso');
  close.onclick = () => panel.remove();
  panel.append(close);
}

function updateButtons(key) {
  document.querySelectorAll('[data-save-key]').forEach(button => {
    if (button.dataset.saveKey !== key) return;
    const active = saved.has(key);
    button.disabled = pending.has(key);
    button.setAttribute('aria-pressed', String(active));
    button.textContent = active ? '✓ Guardado' : '+ Guardar';
    button.setAttribute('aria-label', (active ? 'Quitar ' : 'Guardar ') + button.dataset.saveTitle);
  });
}

async function metadataFor(type, item) {
  let genre = item.genres?.[0]?.name;
  if (!genre && item.genre_ids?.length) {
    if (!genreLists.has(type)) {
      genreLists.set(type, tmdb('genre/' + type + '/list').then(data => data.genres).catch(() => {
        genreLists.delete(type);
        return [];
      }));
    }
    genre = (await genreLists.get(type)).find(entry => entry.id === item.genre_ids[0])?.name;
  }
  return { title: titleOf(item), year: yearOf(item), poster: item.poster_path, genre };
}

export async function removeFavorite(type, id) {
  const data = await change('remove', type, id);
  notice('Quitaste un título de favoritos.', data.undo ? () => change('undo', type, id) : null);
}

export async function fillFavoriteMetadata(type, item) {
  return change('metadata', type, item.id, await metadataFor(type, item));
}

export function saveButton(type, item) {
  const button = element('button', 'btn btn-outline-light save-toggle', '+ Guardar');
  button.type = 'button';
  const key = type + ':' + item.id;
  button.dataset.saveKey = key;
  button.dataset.saveTitle = titleOf(item);
  button.setAttribute('aria-pressed', 'false');

  credentials().then(() => updateButtons(key)).catch(() => {});
  button.addEventListener('click', async () => {
    if (pending.has(key)) return;
    pending.add(key);
    updateButtons(key);
    try {
      const accountData = await credentials();
      if (!accountData.enabled) {
        notice('Iniciá sesión para guardar en favoritos.', null, true);
        return;
      }
      if (saved.has(key)) await removeFavorite(type, item.id);
      else {
        await change('save', type, item.id, { title: titleOf(item), year: yearOf(item), poster: item.poster_path, genre: item.genres?.[0]?.name });
        if (!item.genres?.length && item.genre_ids?.length) fillFavoriteMetadata(type, item).catch(() => {});
        notice('Guardado en favoritos.');
      }
    } catch (error) {
      notice(error.message);
    } finally {
      pending.delete(key);
      updateButtons(key);
    }
  });
  return button;
}

export function saveableCard(link, type, item) {
  const card = element('article', 'save-card');
  card.append(link, saveButton(type, item));
  return card;
}

document.querySelectorAll('[data-save-item]').forEach(container => {
  const item = JSON.parse(container.dataset.saveItem);
  container.append(saveButton(item.media_type, item));
});
