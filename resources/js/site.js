import './theme.js';
import { timeLimit } from './requests.js';
import { check, clearWhenFixed, showProblem } from './fields.js';

for (const rotator of document.querySelectorAll('[data-rotator]')) {
  const stacks = [...rotator.querySelectorAll('.stack')];
  const buttons = [...rotator.querySelectorAll('[data-go]')];
  const pause = rotator.querySelector('[data-pause]');
  let current = 0;
  let timer = null;

  const halo = rotator.querySelector('.halo');
  halo?.addEventListener('animationend', () => halo.classList.remove('run'));

  const show = index => {
    current = index;
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) halo?.classList.add('run');
    for (const stack of stacks) [...stack.children].forEach((slide, i) => slide.classList.toggle('on', i === index));
    buttons.forEach((button, i) => button.setAttribute('aria-current', i === index));
  };
  const play = on => {
    clearInterval(timer);
    timer = on ? setInterval(() => document.hidden || show((current + 1) % buttons.length), 7000) : null;
    pause.setAttribute('aria-label', on ? 'Pause slides' : 'Play slides');
    pause.querySelector('use').setAttribute('href', on ? '#i-pause' : '#i-play');
  };
  buttons.forEach((button, i) => button.addEventListener('click', () => { show(i); if (pause) play(false); }));
  if (pause) {
    pause.addEventListener('click', () => play(!timer));
    play(!matchMedia('(prefers-reduced-motion: reduce)').matches);
  }
}

const dialog = document.querySelector('#booking');
const bookingForm = dialog?.querySelector('form');
function openBooking(answers = {}) {
  bookingForm.hidden = false;
  dialog.querySelector('.sent').hidden = true;
  for (const [name, value] of Object.entries(answers)) if (value) bookingForm.elements[name].value = value;
  dialog.showModal();
}
// Every opener is also a link to the booking page, which is where it goes if there is no dialog.
if (dialog) {
  document.addEventListener('click', event => {
    const opener = event.target.closest('[data-book]');
    if (opener && !event.ctrlKey && !event.metaKey && !event.shiftKey) { event.preventDefault(); openBooking({ service: opener.dataset.book }); }
    if (event.target.closest('[data-close]')) dialog.close();
  });
  // Pressing on the backdrop closes it. A drag that starts in a field and ends outside does not.
  dialog.addEventListener('mousedown', event => { if (event.target === dialog) dialog.close(); });
  document.querySelector('.quick')?.addEventListener('submit', event => {
    event.preventDefault();
    openBooking(Object.fromEntries(new FormData(event.target)));
  });
}

const phoneNumber = document.querySelector('.foot-contact a').textContent.trim();
const FAILURES = {
  419: 'This page has been open for a while. Please reload it and try again.',
  429: `Too many tries. Please wait a few minutes, or call us on ${phoneNumber}.`,
};
const post = (form, timeout = 20000) => fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, signal: timeLimit(timeout) });

for (const form of document.querySelectorAll('form[data-sends]')) {
  form.noValidate = true;
  const inputs = [...form.querySelectorAll('.field :is(input, select, textarea)')];
  const button = form.querySelector('.btn-main');
  const failed = form.querySelector('.failed');
  const fail = message => { failed.textContent = message; failed.hidden = false; };
  for (const input of inputs) {
    input.addEventListener('input', () => clearWhenFixed(input));
    input.addEventListener('change', () => check(input));
  }

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (button.getAttribute('aria-busy') === 'true') return;
    failed.hidden = true;
    const wrong = inputs.filter(input => !check(input));
    if (wrong.length) return wrong[0].focus();

    button.setAttribute('aria-busy', true);
    try {
      const response = await post(form);
      if (response.status === 422) {
        const { errors } = await response.json();
        const refused = inputs.filter(input => errors[input.name]);
        refused.forEach(input => showProblem(input, errors[input.name][0]));
        if (refused.length) return refused[0].focus();
        return fail(Object.values(errors)[0][0]);
      }
      if (!response.ok) return fail(FAILURES[response.status] ?? `That didn’t go through. Please try again, or call us on ${phoneNumber}.`);

      const sent = form.parentElement.querySelector('.sent');
      form.reset();
      // The next request from this page is a new one, not a repeat of this.
      form.elements.submission_key.value = crypto.randomUUID?.() ?? form.elements.submission_key.value;
      form.hidden = true;
      sent.hidden = false;
      sent.querySelector('h3').focus();
    } catch {
      // The same key goes with every try, so sending again can never book twice.
      fail(`We couldn’t reach the clinic’s website. Check your connection and try again, or call us on ${phoneNumber}.`);
    } finally {
      button.removeAttribute('aria-busy');
    }
  });
}

const newsForm = document.querySelector('.news-form');
newsForm.addEventListener('submit', async event => {
  event.preventDefault();
  const answer = newsForm.nextElementSibling;
  try {
    const response = await post(newsForm);
    const { message, errors } = await response.json();
    answer.textContent = Object.values(errors ?? {})[0]?.[0] ?? (response.ok ? message : FAILURES[response.status] ?? 'That didn’t go through. Please try again.');
    if (response.ok) newsForm.reset();
  } catch {
    answer.textContent = 'That didn’t go through. Check your connection and try again.';
  }
});

const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

// The nav's glass droplet rests on the current page and flows to whatever is pointed at.
const dock = document.querySelector('.dock');
const lens = dock.querySelector('.lens');
// Pages outside the menu, such as privacy, have no resting place, so the droplet shrinks away.
const here = dock.querySelector('[aria-current]');
const flowTo = link => {
  lens.style.setProperty('--w', `${link?.offsetWidth ?? 0}px`);
  if (link) lens.style.setProperty('--x', `${link.offsetLeft}px`);
};
new ResizeObserver(() => flowTo(here)).observe(dock);
document.fonts.ready.then(() => { flowTo(here); requestAnimationFrame(() => lens.classList.add('ready')); });
for (const link of dock.querySelectorAll('a')) {
  link.addEventListener('pointerenter', event => event.pointerType === 'mouse' && flowTo(link));
  link.addEventListener('focus', () => flowTo(link));
  link.addEventListener('blur', () => flowTo(here));
}
dock.addEventListener('pointerleave', () => flowTo(here));

// Glass takes a dark or light tint from the section behind it; the ring shows how far down the page we are.
const nav = document.querySelector('.nav');
const toTop = document.querySelector('.to-top');
const chat = document.querySelector('.chat');
const quickBar = document.querySelector('.quick');
const darkAreas = [...document.querySelectorAll('main .dark, footer')];
const isOverDark = element => {
  if (document.documentElement.dataset.theme === 'dark') return true;
  const box = element.getBoundingClientRect();
  const middle = box.top + box.height / 2;
  return darkAreas.some(area => { const { top, bottom } = area.getBoundingClientRect(); return top <= middle && bottom >= middle; });
};
let queued = false;
function onScroll() {
  queued = false;
  const length = document.documentElement.scrollHeight - innerHeight;
  const read = length > 0 ? Math.min(1, Math.max(0, scrollY / length)) : 0;
  toTop.style.setProperty('--read', read);
  toTop.querySelector('.percent').textContent = `${Math.round(read * 100)}%`;
  toTop.classList.toggle('show', scrollY > 480);
  chat.classList.toggle('raised', scrollY > 480);
  nav.classList.toggle('over-dark', isOverDark(nav));
  dock.classList.toggle('over-dark', isOverDark(dock));
  // The chat button would sit on top of the quick booking bar on smaller screens.
  const bar = quickBar?.getBoundingClientRect();
  chat.classList.toggle('away', Boolean(bar) && bar.bottom > innerHeight - 180 && bar.top < innerHeight);
}
const queueScroll = () => { if (!queued) { queued = true; requestAnimationFrame(onScroll); } };
addEventListener('scroll', queueScroll, { passive: true });
addEventListener('resize', queueScroll);
onScroll();

document.addEventListener('themechange', onScroll);
toTop.addEventListener('click', event => {
  event.preventDefault();
  scrollTo({ top: 0, behavior: calm ? 'auto' : 'smooth' });
  document.querySelector('.brand').focus({ preventScroll: true });
});

// Icons act out their job when they come into view, and again when pointed at.
function play(art) {
  if (calm || art.classList.contains('play')) return;
  art.classList.add('play');
  Promise.allSettled(art.getAnimations({ subtree: true }).map(animation => animation.finished)).then(() => art.classList.remove('play'));
}
const arrivals = new IntersectionObserver(entries => {
  for (const { isIntersecting, target } of entries) {
    if (!isIntersecting) continue;
    if (target.matches('.art')) play(target);
    if (target.matches('.beat')) target.classList.add('seen');
    if (target.matches('.wait')) {
      target.classList.add('come');
      target.classList.remove('wait');
      setTimeout(() => target.classList.remove('come'), 1600);
    }
    arrivals.unobserve(target);
  }
}, { threshold: .15 });
document.querySelectorAll('.art, .beat').forEach(target => arrivals.observe(target));
document.addEventListener('pointerover', event => {
  const area = event.target.closest('.tile, .card, .more a, .chip, .float, .rows article, .reach dl div, .values > div, .sos-text, .doors li');
  if (area && !area.contains(event.relatedTarget)) area.querySelectorAll('.art').forEach(play);
});
if (!calm) {
  for (const target of document.querySelectorAll('.section .head, .bento > *, .card, .more a, .news article, .rows > article, .leads article, .people article, .values > div, .journey li, .welcome > *, .story > *, .voices .wrap > *, .sos .wrap > *, .reach > *')) {
    if (target.getBoundingClientRect().top < innerHeight) continue;
    const place = [...target.parentElement.children].indexOf(target);
    target.style.setProperty('--late', `${(place % 4) * .08}s`);
    target.classList.add('wait');
    arrivals.observe(target);
  }
}

// Doorways open for a pointer, a tap or the Tab key. The short wait ignores a pointer passing through.
const doors = [...document.querySelectorAll('.doors li')];
function openDoor(door) {
  for (const other of doors) {
    other.classList.toggle('open', other === door);
    other.querySelector('button').setAttribute('aria-pressed', other === door);
  }
}
let opening;
for (const door of doors) {
  door.addEventListener('pointerenter', event => { clearTimeout(opening); if (event.pointerType === 'mouse') opening = setTimeout(() => openDoor(door), 120); });
  door.addEventListener('pointerleave', () => clearTimeout(opening));
  door.querySelector('button').addEventListener('click', () => openDoor(door));
  door.querySelector('button').addEventListener('focus', () => openDoor(door));
}

const clock = document.querySelector('[data-clock]');
if (clock) {
  const format = new Intl.DateTimeFormat('en-US', { timeZone: 'Africa/Kampala', hour: 'numeric', minute: '2-digit' });
  const tick = () => { clock.textContent = `${format.format(new Date())} in Namulanda`; };
  tick();
  setInterval(tick, 15000);
}

// Real refraction: a map of how far each pixel near the rim should bend. Only Chromium can
// use an SVG filter as a backdrop, and phones keep the plain frosted glass to save battery.
if (navigator.userAgentData?.brands.some(({ brand }) => brand === 'Chromium') && matchMedia('(hover: hover)').matches) {
  const defs = document.querySelector('body > svg defs');
  document.querySelectorAll('.glass').forEach((glass, index) => {
    let size = '';
    new ResizeObserver(() => {
      const width = Math.round(glass.offsetWidth);
      const height = Math.round(glass.offsetHeight);
      if (!width || !height || size === `${width}x${height}`) return;
      size = `${width}x${height}`;
      const radius = Math.min(parseFloat(getComputedStyle(glass).borderTopLeftRadius) || 0, width / 2, height / 2);
      const rim = Math.min(26, height / 3);
      const canvas = Object.assign(document.createElement('canvas'), { width, height });
      const context = canvas.getContext('2d');
      const pixels = context.createImageData(width, height);
      for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
          const cx = Math.max(radius, Math.min(width - radius, x + .5));
          const cy = Math.max(radius, Math.min(height - radius, y + .5));
          let dx = x + .5 - cx;
          let dy = y + .5 - cy;
          let depth = radius - Math.hypot(dx, dy);
          if (!dx && !dy) {
            const edges = [[x, -1, 0], [width - x, 1, 0], [y, 0, -1], [height - y, 0, 1]].sort((a, b) => a[0] - b[0]);
            [depth, dx, dy] = edges[0];
          }
          const pull = depth < rim ? (1 - Math.max(0, depth) / rim) ** 2 : 0;
          const reach = Math.hypot(dx, dy) || 1;
          const at = (y * width + x) * 4;
          pixels.data[at] = 128 - (dx / reach) * pull * 127;
          pixels.data[at + 1] = 128 - (dy / reach) * pull * 127;
          pixels.data[at + 2] = 128;
          pixels.data[at + 3] = 255;
        }
      }
      context.putImageData(pixels, 0, 0);
      const id = `bend-${index}`;
      document.getElementById(id)?.remove();
      defs.insertAdjacentHTML('beforeend', `<filter id="${id}" x="0" y="0" width="${width}" height="${height}" filterUnits="userSpaceOnUse" primitiveUnits="userSpaceOnUse" color-interpolation-filters="sRGB"><feImage href="${canvas.toDataURL()}" x="0" y="0" width="${width}" height="${height}" result="map"/><feDisplacementMap in="SourceGraphic" in2="map" scale="52" xChannelSelector="R" yChannelSelector="G"/></filter>`);
      glass.style.setProperty('--bend', `url(#${id})`);
      glass.style.setProperty('--frost', '8px');
    }).observe(glass);
  });
}
