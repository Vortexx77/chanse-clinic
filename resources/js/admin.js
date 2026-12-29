import './theme.js';
import { timeLimit } from './requests.js';
import { check, clearWhenFixed, showProblem } from './fields.js';

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const calm = matchMedia('(prefers-reduced-motion: reduce)');
const drawer = $('.drawer');
const toast = $('.toast');
const csrf = $('meta[name=csrf-token]').content;
const icon = name => `<svg class="icon" aria-hidden="true"><use href="#i-${name}"/></svg>`;

/* Talking to the server */
class Refused extends Error {}
const LOST = 'We couldn’t reach the website. Check the connection and try again.';

/** Every page and panel the staff may see comes from here. A finished session goes back to sign-in. */
async function read(url, headers = {}, signal = timeLimit(15000)) {
  const response = await fetch(url, { headers, signal });
  if (response.redirected || response.status === 401) {
    location.reload();
    return new Promise(() => {});
  }
  if (!response.ok) throw new Refused(response.status === 404 ? 'That record is no longer there.' : 'That didn’t open. Please try again.');
  return response.text();
}

async function send(url, body) {
  const response = await fetch(url, { method: 'POST', body, headers: { Accept: 'application/json' }, signal: timeLimit(30000) });
  if (response.ok) return response.json();
  const refusal = new Refused({
    401: 'You’ve been signed out. Reload the page to sign in again.',
    403: 'Your account isn’t allowed to do that.',
    404: 'That record is no longer there.',
    413: 'This photo is too large to upload. Please choose a smaller one.',
    419: 'You’ve been signed out. Reload the page to sign in again.',
  }[response.status] ?? 'That didn’t go through. Please try again.');
  if (response.status === 422) refusal.errors = (await response.json()).errors;
  throw refusal;
}
const reason = problem => problem instanceof Refused ? Object.values(problem.errors ?? {})[0]?.[0] ?? problem.message : LOST;

/* Drawing the page again after a change */
let reading;
async function refresh(url = location.href) {
  reading?.abort();
  const mine = reading = new AbortController();
  let page;
  try { page = await read(url, {}, timeLimit(15000, mine)); } finally { if (reading === mine) reading = null; }
  if (mine.signal.aborted) return;
  const fresh = new DOMParser().parseFromString(page, 'text/html');
  if (url !== location.href) history.replaceState(null, '', url);

  glide(() => {
    const key = document.activeElement?.dataset.key;
    for (const region of $$('[data-region]')) region.replaceWith($(`[data-region="${region.dataset.region}"]`, fresh));
    const counts = $$('[data-waiting]', fresh);
    $$('[data-waiting]').forEach((badge, i) => badge.replaceWith(counts[i]));
    if (key) focusOn(key);
  });
}
/** For refreshes nobody is waiting on, or whose failure must not hide what already succeeded. */
const refreshQuietly = () => refresh().catch(problem => { if (problem.name !== 'AbortError') console.warn('Refresh failed', problem); });
function focusOn(key) {
  const target = $(`[data-key="${CSS.escape(key)}"]`);
  // A card moved to the end can go no further that way, so focus passes to the arrow back.
  (target?.disabled ? $('button:enabled', target.closest('.arrows')) : target)?.focus({ preventScroll: true });
}

/** Rows and cards slide to their new places. */
function glide(update) {
  if (!document.startViewTransition || calm.matches || document.hidden) return update();
  const root = document.documentElement;
  const name = on => $$('[data-move]').forEach(element => {
    const { top, bottom } = element.getBoundingClientRect();
    element.style.viewTransitionName = on && bottom > 0 && top < innerHeight ? element.dataset.move : '';
  });
  name(true);
  root.classList.add('moving');
  const transition = document.startViewTransition(() => { update(); name(true); });
  // Skipped when another change starts first. The update itself still happens.
  transition.ready.catch(() => {});
  transition.finished.finally(() => { name(false); root.classList.remove('moving'); });
}

/* The message at the bottom, with a way back */
let toastTimer;
const hush = () => { clearTimeout(toastTimer); toast.classList.remove('show'); };
function say(message, undo) {
  clearTimeout(toastTimer);
  toast.replaceChildren(message);
  if (undo) {
    const button = Object.assign(document.createElement('button'), { type: 'button', innerHTML: `${icon('undo-2')}Undo` });
    button.addEventListener('click', async () => {
      hush();
      $('#main').focus({ preventScroll: true });
      try {
        await send(undo.url, undoBody(undo.fields));
        refreshQuietly();
      } catch (problem) { say(reason(problem)); }
    });
    toast.append(button);
  }
  toast.classList.add('show');
  toastTimer = setTimeout(hush, 8000);
}
function undoBody(fields) {
  const body = new FormData();
  body.set('_token', csrf);
  for (const [name, value] of Object.entries(fields)) {
    if (Array.isArray(value)) value.forEach(entry => body.append(`${name}[]`, entry));
    else body.set(name, typeof value === 'boolean' ? Number(value) : value ?? '');
  }
  return body;
}
for (const arrival of ['pointerenter', 'focusin']) toast.addEventListener(arrival, () => clearTimeout(toastTimer));
for (const departure of ['pointerleave', 'focusout']) toast.addEventListener(departure, () => { clearTimeout(toastTimer); toastTimer = setTimeout(hush, 3000); });
if (toast.classList.contains('show')) toastTimer = setTimeout(hush, 8000);

/** While the drawer is open the page behind it, toast included, is out of reach. */
function complain(message) {
  if (!drawer.open) return say(message);
  $('.drawer-foot > .bad', drawer)?.remove();
  $('.drawer-foot', drawer).prepend(Object.assign(document.createElement('p'), { className: 'bad', role: 'alert', textContent: message }));
}

/* The drawer */
let written = '';
let openedFrom;
let preparing = null;
const formText = () => {
  const form = $('.drawer-form', drawer);
  return form ? JSON.stringify([...new FormData(form)].map(([name, value]) => [name, value instanceof File ? value.name : value])) : '';
};
function fillDrawer(content) {
  drawer.innerHTML = content;
  $$('form', drawer).forEach(form => { form.noValidate = true; });
  preparing = null;
  written = formText();
}
async function openDrawer(link) {
  if (link.getAttribute('aria-busy') === 'true') return;
  link.setAttribute('aria-busy', true);
  try {
    const content = await read(link.href, { 'X-Drawer': '1' });
    openedFrom = link.dataset.key;
    drawer.dataset.url = link.href;
    fillDrawer(content);
    drawer.showModal();
    $$('.art', drawer).forEach(play);
  } catch (problem) {
    say(reason(problem));
    if (problem instanceof Refused) refreshQuietly();
  } finally { link.removeAttribute('aria-busy'); }
}
function ask(question, yes, no, act) {
  if (!$('.ask', drawer)) {
    const box = Object.assign(document.createElement('div'), { className: 'ask', innerHTML: `<p>${question}</p><button class="btn btn-danger" type="button">${yes}</button><button class="btn btn-quiet" type="button">${no}</button>` });
    box.setAttribute('role', 'alertdialog');
    box.setAttribute('aria-label', question);
    $('.btn-danger', box).addEventListener('click', () => { box.remove(); act(); });
    $('.btn-quiet', box).addEventListener('click', () => { box.remove(); $('.close', drawer).focus(); });
    $('.drawer-foot', drawer).append(box);
  }
  $('.ask .btn-quiet', drawer).focus();
}
function leaveDrawer() {
  if (formText() === written) return drawer.close();
  ask('Leave without saving your changes?', 'Leave', 'Keep editing', () => drawer.close());
}
drawer.addEventListener('cancel', event => { event.preventDefault(); leaveDrawer(); });
drawer.addEventListener('mousedown', event => { if (event.target === drawer) leaveDrawer(); });
drawer.addEventListener('close', () => {
  drawer.replaceChildren();
  // The link that opened the drawer may have been drawn again since.
  if (openedFrom) focusOn(openedFrom);
});

/* Forms */
function showRefusals(form, errors) {
  let first;
  for (const [name, [message]] of Object.entries(errors)) {
    const field = name.split('.')[0];
    if (field === 'photo') tellAboutPhoto(message, true);
    else if (field === 'offers') tellAboutOffers(form, message);
    else {
      const input = form.elements[name];
      if (!input?.closest?.('.field')) { complain(message); continue; }
      showProblem(input, message);
      first ??= input;
    }
  }
  first?.focus();
}
function tellAboutOffers(form, message) {
  const rows = $('.offer-rows', form);
  $('.bad', rows.parentElement)?.remove();
  if (!message) return;
  rows.insertAdjacentElement('afterend', Object.assign(document.createElement('span'), { className: 'bad', role: 'alert', textContent: message }));
  $('input', rows)?.focus();
}
function isComplete(form) {
  const wrong = $$('.field > :is(input, select, textarea)', form).filter(input => !check(input));
  if (wrong.length) { wrong[0].focus(); return false; }
  if ($('.offer-rows', form)) {
    const missing = !$$('.offer-rows input', form).some(input => input.value.trim());
    tellAboutOffers(form, missing ? 'Please add at least one line.' : '');
    if (missing) return false;
  }
  return true;
}

async function submit(form) {
  if (form.getAttribute('aria-busy') === 'true') return;
  if ('checked' in form.dataset && !isComplete(form)) return;

  form.setAttribute('aria-busy', true);
  try {
    await preparing;
    const { message, undo } = await send(form.action, new FormData(form));
    // By now it may be another patient's drawer.
    if (drawer.contains(form)) drawer.close();
    if (message) say(message, undo);
    refreshQuietly();
  } catch (problem) {
    if (problem.errors && 'checked' in form.dataset && drawer.contains(form)) return showRefusals(form, problem.errors);
    if ('instant' in form.dataset) form.reset();
    // A colleague may have got there first, so show how things stand now.
    const redrawn = problem.errors && await redrawDrawer(form).catch(() => false);
    if (redrawn || drawer.contains(form)) complain(reason(problem)); else say(reason(problem));
    if (problem instanceof Refused && !('checked' in form.dataset)) refreshQuietly();
  } finally { form.removeAttribute('aria-busy'); }
}

/** Saves the agreed day and time as they are chosen. A choice made during a save is saved right after it. */
let saving = null;
function autosave(form) {
  if (!form.elements.visit_date.value) return;
  if (form.getAttribute('aria-busy') === 'true') { form.dataset.again = ''; return; }
  const mine = saving = saveChoices(form).finally(() => { if (saving === mine) saving = null; });
}
/** Resolves to whether everything chosen is saved and drawn. */
async function saveChoices(form) {
  form.setAttribute('aria-busy', true);
  let redrawn = false;
  try {
    let message;
    do {
      delete form.dataset.again;
      const body = new FormData(form);
      ({ message } = await send(form.action, body));
      form.elements.from_date.value = body.get('visit_date');
      form.elements.from_slot.value = body.get('time_slot');
      if (!('again' in form.dataset)) redrawn = await redrawDrawer(form);
    } while ('again' in form.dataset);
    if (redrawn) $('.saved', drawer).textContent = message;
  } catch (problem) {
    delete form.dataset.again;
    const shown = problem.errors && await redrawDrawer(form).catch(() => false);
    if (shown || drawer.contains(form)) complain(reason(problem)); else say(reason(problem));
  } finally { form.removeAttribute('aria-busy'); }
  refreshQuietly();
  return redrawn;
}
/** A step pressed while the day is still being saved waits for it, then uses the buttons drawn for the new day. */
async function moveAfterSaving(form) {
  if (form.getAttribute('aria-busy') === 'true') return;
  form.setAttribute('aria-busy', true);
  const { value } = form.elements.status;
  if (!await saving) return form.removeAttribute('aria-busy');
  const redrawn = $$('.move-visit', drawer).find(step => step.elements.status.value === value);
  if (redrawn) submit(redrawn);
}
/** The day decides which steps the footer offers, so a new day means a new drawer. */
async function redrawDrawer(form) {
  if (!drawer.contains(form)) return false;
  const content = await read(drawer.dataset.url, { 'X-Drawer': '1' });
  // It may have been closed, or another patient opened, in the meantime.
  if (!drawer.contains(form) || 'again' in form.dataset) return false;
  const { id } = document.activeElement;
  const { scrollTop } = $('.drawer-body', drawer);
  fillDrawer(content);
  $('.drawer-body', drawer).scrollTop = scrollTop;
  ((id && document.getElementById(id)) || $('.close', drawer)).focus();
  return true;
}

document.addEventListener('submit', async event => {
  const form = event.target;
  if ('filter' in form.dataset) { event.preventDefault(); return filter(); }
  if (!('send' in form.dataset)) return;
  if (form.closest('.standalone')) return leavePage(event, form);
  event.preventDefault();
  if ('autosave' in form.dataset) return autosave(form);
  if ('ask' in form.dataset) return ask('Delete this for good?', 'Delete', 'Keep it', () => submit(form));
  if (saving && form.matches('.drawer .move-visit')) return moveAfterSaving(form);
  submit(form);
});
/** A record opened in its own tab is an ordinary page with ordinary forms. */
async function leavePage(event, form) {
  if ('ask' in form.dataset && !confirm('Delete this for good?')) return event.preventDefault();
  if ('checked' in form.dataset && !isComplete(form)) return event.preventDefault();
  if (!preparing) return;
  event.preventDefault();
  await preparing;
  form.submit();
}

/* Photos */
const tellAboutPhoto = (message, wrong = false) => {
  const help = $('.photo-pick small');
  help.classList.toggle('bad', wrong);
  help.textContent = message;
};
/** Phone photos run to several megabytes and can carry the place they were taken. A redrawn copy has neither problem. */
async function shrink(file) {
  const bitmap = await createImageBitmap(file);
  const scale = Math.min(1, 1200 / Math.max(bitmap.width, bitmap.height));
  const canvas = Object.assign(document.createElement('canvas'), { width: Math.round(bitmap.width * scale), height: Math.round(bitmap.height * scale) });
  canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
  const save = type => new Promise(done => canvas.toBlob(done, type, .82));
  let blob = await save('image/webp');
  // Safari can't write WebP and hands back a large PNG.
  if (blob.type !== 'image/webp') blob = await save('image/jpeg');
  return new File([blob], `photo.${blob.type.split('/')[1]}`, { type: blob.type });
}
async function choosePhoto(input) {
  const [file] = input.files;
  if (!file) return;
  const refuse = message => { input.value = ''; tellAboutPhoto(message, true); };
  if (file.size > 5 * 1024 * 1024) return refuse('This photo is over 5 MB. Please choose a smaller one.');
  try {
    const photo = await shrink(file);
    // The form then sends the redrawn copy, never the original.
    const files = new DataTransfer();
    files.items.add(photo);
    input.files = files.files;
    const preview = Object.assign(new Image(), { alt: '', src: URL.createObjectURL(photo) });
    preview.addEventListener('load', () => URL.revokeObjectURL(preview.src), { once: true });
    $('.photo-pick .frame').replaceChildren(preview);
    tellAboutPhoto(file.name);
  } catch { refuse('This file can’t be opened as a photo. Please choose a JPG, PNG or WebP.'); }
}

/* Finding requests */
const filters = $('[data-filter]');
const filter = () => go(`${filters.action}?${new URLSearchParams([...new FormData(filters)].filter(([, value]) => value))}`);
const go = url => refresh(url).catch(problem => { if (problem.name !== 'AbortError') say(reason(problem)); });
let typing;
filters?.elements.find.addEventListener('input', () => { clearTimeout(typing); typing = setTimeout(filter, 250); });

/* Everything clickable */
document.addEventListener('click', event => {
  if (event.ctrlKey || event.metaKey || event.shiftKey) return;
  const hit = selector => event.target.closest(selector);
  let target;
  if ((target = hit('[data-drawer]'))) { event.preventDefault(); openDrawer(target); }
  else if ((target = hit('[data-swap]'))) {
    event.preventDefault();
    if (target.dataset.swap === 'clear') { filters.elements.find.value = ''; filters.elements.when.value = ''; }
    go(target.href);
  } else if (hit('[data-close]') && drawer.open) { event.preventDefault(); leaveDrawer(); }
  else if ((target = hit('[data-add-offer]'))) {
    const rows = $('.offer-rows');
    const row = rows.firstElementChild.cloneNode(true);
    $('input', row).value = '';
    $('button', row).setAttribute('aria-label', 'Remove this line');
    rows.append(row);
    $('input', row).focus();
    countOffers();
  } else if ((target = hit('[data-drop-offer]'))) {
    const row = target.closest('li');
    // The last line is emptied, not removed, so there is always one to copy.
    if ($$('.offer-rows li').length > 1) row.remove(); else $('input', row).value = '';
    countOffers();
    $('[data-add-offer]').focus();
  }
});
const countOffers = () => {
  const rows = $('.offer-rows');
  $('[data-add-offer]').disabled = $$('li', rows).length >= Number(rows.dataset.most);
};
document.addEventListener('change', event => {
  const input = event.target;
  const { form } = input;
  if (input.name === 'photo') preparing = choosePhoto(input);
  else if (form && 'instant' in form.dataset) submit(form);
  else if (form && 'autosave' in form.dataset) { if (form.elements.visit_date.value) form.requestSubmit(); }
  else if (form && 'filter' in form.dataset) filter();
  else if (form && 'checked' in form.dataset && input.matches('.field > :is(input, select, textarea)')) check(input);
});

document.addEventListener('input', event => {
  if (event.target.closest('.field') && event.target.matches('[data-checked] .field > :is(input, textarea)')) clearWhenFixed(event.target);
});

/* Icons act when pointed at, as on the website. */
function play(art) {
  if (calm.matches || art.classList.contains('play')) return;
  art.classList.add('play');
  Promise.allSettled(art.getAnimations({ subtree: true }).map(animation => animation.finished)).then(() => art.classList.remove('play'));
}
document.addEventListener('pointerover', event => {
  const area = event.target.closest('.next, .queue li, .list tr, .offers article, .roles > div, .empty');
  if (area && !area.contains(event.relatedTarget)) $$('.art', area).forEach(play);
});
$$('.next .art, .empty .art').forEach(play);

/* The clinic's date and time, wherever the device is, and new requests as they come in. */
const inKampala = options => new Intl.DateTimeFormat('en-GB', { timeZone: 'Africa/Kampala', ...options });
const today = inKampala({ weekday: 'long', day: 'numeric', month: 'long' });
const clock = new Intl.DateTimeFormat('en-US', { timeZone: 'Africa/Kampala', hour: 'numeric', minute: '2-digit' });
const isBusy = () => reading || drawer.open || document.hidden || toast.classList.contains('show') || $('form[aria-busy=true]');

/* The refresh below keeps the session alive, so a screen nobody is using has to sign itself out. */
const IDLE_LIMIT = Number(document.body.dataset.idle ?? 0) * 60e3;
let lastUsed = 0;
function noteUse() {
  if (Date.now() - lastUsed < 10e3) return;
  lastUsed = Date.now();
  // Shared, so that work in one tab counts for the others.
  try { localStorage.setItem('admin-last-used', lastUsed); } catch { /* Storage can be switched off. */ }
}
function isAbandoned() {
  let elsewhere = 0;
  try { elsewhere = Number(localStorage.getItem('admin-last-used')); } catch { /* Storage can be switched off. */ }
  return IDLE_LIMIT > 0 && Date.now() - Math.max(lastUsed, elsewhere) > IDLE_LIMIT;
}
for (const sign of ['pointerdown', 'pointermove', 'keydown', 'wheel', 'touchstart']) document.addEventListener(sign, noteUse, { passive: true });
noteUse();
async function signOut() {
  document.body.hidden = true;
  const body = new FormData();
  body.set('_token', csrf);
  // The session may be over already. Loading the page again leads to sign-in either way.
  await fetch($('.side form').action, { method: 'POST', body, signal: timeLimit(15000) }).catch(() => {});
  location.reload();
}

setInterval(() => {
  if (isAbandoned()) return signOut();
  const now = new Date();
  $('[data-day]').textContent = today.format(now).replace(',', '');
  $('[data-time]').textContent = `${clock.format(now)} in Namulanda`;
  if ($('[data-refresh]') && !isBusy()) refreshQuietly();
}, 30e3);
