const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const esc = text => String(text ?? '').replace(/[&<>"']/g, mark => `&#${mark.charCodeAt()};`);
const icon = name => `<svg class="icon" aria-hidden="true"><use href="#i-${name}"/></svg>`;
const picture = name => $(`[data-name="${name}"]`, $('#pictures').content)?.innerHTML ?? '';
const calm = matchMedia('(prefers-reduced-motion: reduce)');
const page = document.body.dataset.page;
const drawer = $('.drawer');
const toast = $('.toast');

const STATUS = { requested: 'Needs a call', confirmed: 'Confirmed', completed: 'Completed', cancelled: 'Cancelled' };
const SLOTS = { morning: ['Morning', '6 am to 12 pm', 6, 12], afternoon: ['Afternoon', '12 to 5 pm', 12, 17], evening: ['Evening', '5 to 10 pm', 17, 22], night: ['Night', 'from 10 pm', 22, 30] };
const GROUPS = { doctors: 'Doctors', nursing: 'Nurses and midwives', laboratory: 'Laboratory', support: 'Support' };
const ROLES = { desk: 'Front desk', admin: 'Administrator' };
const PAGE_SIZE = 10;
const MAX_OFFERS = 8;

// The preview keeps its changes for this browser tab only.
const STORE = 'chanse-admin-preview';
function restore() {
  try {
    const saved = JSON.parse(sessionStorage.getItem(STORE));
    // Sample dates are relative to today, so yesterday's copy would be out of step.
    if (saved?.madeOn === dayFrom(0)) return saved;
  } catch {}
  return { madeOn: dayFrom(0), ...makeSample() };
}
let state = restore();
const keep = () => { try { sessionStorage.setItem(STORE, JSON.stringify(state)); } catch {} };

/* Dates and words. Everything is in clinic time, wherever the device is. */
const inKampala = options => new Intl.DateTimeFormat('en-GB', { timeZone: 'Africa/Kampala', ...options });
const noon = day => new Date(`${day}T12:00:00+03:00`);
const clinicHour = () => {
  const [hour, minute] = inKampala({ hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(new Date()).split(':').map(Number);
  return hour + minute / 60;
};
const clinicTime = stamp => new Intl.DateTimeFormat('en-US', { timeZone: 'Africa/Kampala', hour: 'numeric', minute: '2-digit' }).format(stamp);
function dayName(day) {
  if (day === dayFrom(0)) return 'Today';
  if (day === dayFrom(1)) return 'Tomorrow';
  if (day === dayFrom(-1)) return 'Yesterday';
  return inKampala({ weekday: 'short', day: 'numeric', month: 'short' }).format(noon(day));
}
function age(stamp) {
  const minutes = Math.max(0, Math.round((Date.now() - stamp) / 60e3));
  if (minutes < 1) return 'less than a minute';
  if (minutes < 60) return `${minutes} min`;
  if (minutes < 24 * 60) return `${Math.floor(minutes / 60)} hr${minutes % 60 ? ` ${minutes % 60} min` : ''}`;
  const days = Math.floor(minutes / 1440);
  return `${days} ${days === 1 ? 'day' : 'days'}`;
}
const count = (number, one, many = `${one}s`) => `${number} ${number === 1 ? one : many}`;
const service = id => state.services.find(entry => entry.id === id) ?? { name: 'Service removed', art: 'care' };
const when = visit => `${dayName(visit.day)}, ${SLOTS[visit.slot][0].toLowerCase()}`;
// Mid-sentence: "tomorrow, morning", but still "Wed 30 Dec, morning".
const whenInline = visit => when(visit).replace(/^(Today|Tomorrow|Yesterday)/, word => word.toLowerCase());
const waiting = () => state.visits.filter(visit => visit.status === 'requested').sort((a, b) => a.asked - b.asked);
const status = name => `<span class="status ${name}">${STATUS[name]}</span>`;
const callLinks = (visit, look = 'btn-main') => `<a class="btn ${look}" href="tel:${visit.phone.replace(/\s/g, '')}" data-call="${esc(visit.phone)}">${icon('phone')}Call</a><a class="btn btn-quiet" href="https://wa.me/256${visit.phone.replace(/\s/g, '').slice(1)}" data-call="${esc(visit.phone)}">${icon('message-circle')}WhatsApp</a>`;

/* Changes: draw again, slide things to their new places, and offer a way back. */
function draw() {
  const key = document.activeElement?.dataset.key;
  views[page]();
  const calls = waiting().length;
  $$('[data-waiting]').forEach(badge => { badge.hidden = !calls; badge.textContent = calls; badge.setAttribute('aria-label', `${calls} waiting for a call`); });
  if (key) $(`[data-key="${CSS.escape(key)}"]`)?.focus({ preventScroll: true });
}
function change(edit, message) {
  const before = structuredClone(state);
  edit();
  keep();
  move(draw);
  if (message) say(message, () => { state = before; keep(); move(draw); });
}
function move(update) {
  if (!document.startViewTransition || calm.matches) return update();
  const root = document.documentElement;
  root.classList.add('moving');
  document.startViewTransition(update).finished.finally(() => root.classList.remove('moving'));
}
let toastTimer;
function say(message, undo) {
  clearTimeout(toastTimer);
  toast.replaceChildren(message);
  if (undo) {
    const button = Object.assign(document.createElement('button'), { type: 'button', innerHTML: `${icon('undo-2')}Undo` });
    button.addEventListener('click', () => { hush(); undo(); $('#main').focus({ preventScroll: true }); });
    toast.append(button);
  }
  toast.classList.add('show');
  toastTimer = setTimeout(hush, 8000);
}
const hush = () => { clearTimeout(toastTimer); toast.classList.remove('show'); };
toast.addEventListener('pointerenter', () => clearTimeout(toastTimer));
toast.addEventListener('pointerleave', () => { toastTimer = setTimeout(hush, 3000); });

const setStatus = (id, name) => {
  const visit = state.visits.find(entry => entry.id === id);
  const done = { requested: 'is back in the call list', confirmed: 'is confirmed', completed: 'is marked completed', cancelled: 'is cancelled' }[name];
  change(() => { visit.status = name; visit.handled = name === 'requested' ? null : { by: 'Administrator', at: Date.now() }; }, `${visit.name} ${done}.`);
};

/* Today */
let chosenDay = dayFrom(0);
const SUN = { x: 200, y: 200, r: 150 };
const at = (hour, radius = SUN.r) => {
  const angle = Math.PI * (1 - (hour - 6) / 24);
  return [SUN.x + radius * Math.cos(angle), SUN.y - radius * Math.sin(angle)].map(value => value.toFixed(1));
};
const stretch = (from, to) => `M${at(from)}A${SUN.r} ${SUN.r} 0 0 1 ${at(to)}`;

/** The day as the arch from the clinic's logo: 6 am on the left, round to 6 am on the right. */
function dayArch(visits, isToday) {
  const now = clinicHour() < 6 ? clinicHour() + 24 : clinicHour();
  const night = now >= 18.75;
  const tracks = Object.values(SLOTS).map(([, , from, to]) => {
    const [a, b] = [from + .45, to - .45];
    const passed = isToday && now > a ? `<path class="passed" d="${stretch(a, Math.min(b, now))}"/>` : '';
    return `<path d="${stretch(a, b)}"/>${passed}`;
  }).join('');
  const counts = Object.entries(SLOTS).map(([slot, [, , from, to]]) => {
    const total = visits.filter(visit => visit.slot === slot).length;
    const [x, y] = at((from + to) / 2);
    return total ? `<g><circle cx="${x}" cy="${y}" r="15"/><text x="${x}" y="${y}">${total}</text></g>` : '';
  }).join('');
  const hours = [[6, '6 am'], [12, '12 pm'], [17, '5 pm'], [22, '10 pm'], [30, '6 am']].map(([hour, label]) => {
    const flat = hour === 6 || hour === 30;
    const [x, y] = flat ? [at(hour)[0], SUN.y + 26] : at(hour, SUN.r + 33);
    return `<text x="${x}" y="${y}">${label}</text>`;
  }).join('');
  const [sx, sy] = at(now);
  const body = night ? `<path d="M5 -9.500A10.500 10.500 0 1 0 9.500 5 8.500 8.500 0 0 1 5 -9.500z"/>` : `<circle r="7.500"/><path class="rays" d="M0-15v3.500M0 11.500V15M-15 0h3.500M11.500 0H15M-10.600-10.600l2.500 2.500M8.100 8.100l2.500 2.500M-10.600 10.600l2.500-2.500M8.100-8.100l2.500-2.500"/>`;
  return `<svg class="day-arch" viewBox="0 0 400 236" aria-hidden="true"><g class="tracks">${tracks}</g><g class="hours">${hours}</g><g class="counts">${counts}</g>${isToday ? `<g class="sky ${night ? 'moon' : 'sunny'}" transform="translate(${sx} ${sy})"><circle class="aura" r="25"/><circle class="orb" r="19"/>${body}</g>` : ''}</svg>`;
}

function drawToday() {
  const hour = clinicHour();
  $('[data-greeting]').innerHTML = `Good <span class="grad">${hour < 5 ? 'night' : hour < 12 ? 'morning' : hour < 17 ? 'afternoon' : 'evening'}</span>`;
  const queue = waiting();
  const [next, ...rest] = queue;
  $('.calls').innerHTML = next ? `
    <article class="next" data-move="visit-${next.id}">
      <div class="doorway">${picture(service(next.service).art)}</div>
      <p class="waited">Waiting ${age(next.asked)}</p>
      <h2>${esc(next.name)}</h2>
      <p class="for">${esc(service(next.service).name)}, ${whenInline(next)}</p>
      ${next.note ? `<blockquote>${esc(next.note)}</blockquote>` : ''}
      <a class="tel" href="tel:${next.phone.replace(/\s/g, '')}" data-call="${esc(next.phone)}">${esc(next.phone)}</a>
      <div class="actions">${callLinks(next, 'btn-white')}<button class="btn btn-quiet" type="button" data-set="confirmed" data-id="${next.id}" data-key="confirm-next">${icon('check')}Confirm visit</button></div>
      <button class="round more" type="button" data-open="${next.id}" data-key="open-${next.id}" aria-label="Details for ${esc(next.name)}">${icon('ellipsis')}</button>
    </article>
    ${rest.length ? `<h2 class="after">Then call <span>${count(rest.length, 'more patient')}</span></h2>
    <ul class="queue">${rest.map(visit => `<li data-move="visit-${visit.id}">
      <button class="row-link" type="button" data-open="${visit.id}" data-key="open-${visit.id}"><span class="disc">${picture(service(visit.service).art)}</span><span class="who"><b>${esc(visit.name)}</b><span>${esc(service(visit.service).name)}, ${whenInline(visit)}</span></span><span class="ago">${age(visit.asked)}</span></button>
      <a class="round call" href="tel:${visit.phone.replace(/\s/g, '')}" data-call="${esc(visit.phone)}" aria-label="Call ${esc(visit.name)}">${icon('phone')}</a></li>`).join('')}</ul>` : ''}`
    : `<div class="panel empty">${picture('care')}<h2>Everyone has been called</h2><p>New requests from the website appear here.</p><a class="btn btn-quiet" href="requests.html?status=all">See all requests</a></div>`;

  const agreed = state.visits.filter(visit => ['confirmed', 'completed'].includes(visit.status));
  const visits = agreed.filter(visit => visit.day === chosenDay);
  const isToday = chosenDay === dayFrom(0);
  $('.day').innerHTML = `
    <div class="arch-box">${dayArch(visits, isToday)}<p><b>${visits.length}</b>${visits.length === 1 ? 'visit' : 'visits'} ${isToday ? 'today' : dayName(chosenDay).replace('Tomorrow', 'tomorrow')}</p></div>
    <div class="week" role="group" aria-label="Next 7 days">${[0, 1, 2, 3, 4, 5, 6].map(ahead => {
      const day = dayFrom(ahead);
      const total = agreed.filter(visit => visit.day === day).length;
      return `<button type="button" data-day-pick="${day}" data-key="day-${day}" aria-pressed="${day === chosenDay}" aria-label="${dayName(day)}, ${count(total, 'visit')}"><span>${inKampala({ weekday: 'short' }).format(noon(day))}</span><b>${Number(day.slice(-2))}</b><i${total ? '' : ' class="none"'}></i></button>`;
    }).join('')}</div>
    ${visits.length ? `<div class="slots">${Object.entries(SLOTS).map(([slot, [label, hours]]) => {
      const here = visits.filter(visit => visit.slot === slot);
      return here.length ? `<section><h3>${label}<span>${hours}</span></h3><ul>${here.map(visit => `<li data-move="visit-${visit.id}"><button class="row-link" type="button" data-open="${visit.id}" data-key="open-${visit.id}"><span class="who"><b>${esc(visit.name)}</b><span>${esc(service(visit.service).name)}</span></span>${visit.status === 'completed' ? `<span class="came">${icon('check')}Completed</span>` : ''}</button>${visit.status === 'confirmed' && isToday ? `<button class="round" type="button" data-set="completed" data-id="${visit.id}" data-key="done-${visit.id}" aria-label="Mark ${esc(visit.name)} completed">${icon('check')}</button>` : ''}</li>`).join('')}</ul></section>` : '';
    }).join('')}</div>` : '<p class="quiet">No confirmed visits for this day yet.</p>'}`;
}

/* Requests */
const asked = new URLSearchParams(location.search);
const filter = { status: [...Object.keys(STATUS), 'all'].includes(asked.get('status')) ? asked.get('status') : 'requested', find: asked.get('find') ?? '', when: ['today', 'week', 'past'].includes(asked.get('when')) ? asked.get('when') : '' };
let shown = PAGE_SIZE;

function drawRequests() {
  const digits = filter.find.replace(/\D/g, '').replace(/^256/, '0');
  const words = filter.find.trim().toLowerCase();
  const matching = state.visits.filter(visit => {
    const found = !words || visit.name.toLowerCase().includes(words) || (digits.length > 2 && visit.phone.replace(/\s/g, '').includes(digits));
    const inRange = { '': true, today: visit.day === dayFrom(0), week: visit.day >= dayFrom(0) && visit.day <= dayFrom(6), past: visit.day < dayFrom(0) }[filter.when];
    return found && inRange;
  });
  const order = Object.keys(STATUS);
  const list = matching.filter(visit => filter.status === 'all' || visit.status === filter.status).sort((a, b) => order.indexOf(a.status) - order.indexOf(b.status) || (a.status === 'requested' ? a.asked - b.asked : a.status === 'confirmed' ? a.day.localeCompare(b.day) : b.day.localeCompare(a.day)));

  $('.tabs').innerHTML = [...order, 'all'].map(name => `<button type="button" data-tab="${name}" data-key="tab-${name}" aria-pressed="${name === filter.status}">${STATUS[name] ?? 'All'}<span>${name === 'all' ? matching.length : matching.filter(visit => visit.status === name).length}</span></button>`).join('');
  $('.list').innerHTML = list.length ? `<table><thead><tr><th scope="col">Patient</th><th scope="col">Visit</th><th scope="col">Status</th><th scope="col">Asked</th><th scope="col"><span class="hide">Contact</span></th></tr></thead><tbody>${list.slice(0, shown).map(visit => `<tr data-move="visit-${visit.id}">
      <td><button class="row-link" type="button" data-open="${visit.id}" data-key="open-${visit.id}"><span class="disc">${picture(service(visit.service).art)}</span><span class="who"><b>${esc(visit.name)}</b><span>${esc(visit.phone)}</span></span></button></td>
      <td><b>${when(visit)}</b><span>${esc(service(visit.service).name)}</span></td>
      <td>${status(visit.status)}</td>
      <td class="asked">${age(visit.asked)} ago</td>
      <td><a class="round call" href="tel:${visit.phone.replace(/\s/g, '')}" data-call="${esc(visit.phone)}" aria-label="Call ${esc(visit.name)}">${icon('phone')}</a></td></tr>`).join('')}</tbody></table>
      <div class="list-foot"><span>${Math.min(shown, list.length)} of ${count(list.length, 'request')}</span>${list.length > shown ? '<button class="btn btn-quiet" type="button" data-more>Show more</button>' : ''}</div>`
    : `<div class="empty">${picture(filter.find ? 'vision' : 'care')}<h2>${filter.find ? 'No one by that name or number' : filter.status === 'requested' ? 'Everyone has been called' : 'Nothing here yet'}</h2><p>${filter.find ? 'Check the spelling, or look in all requests.' : 'New requests from the website appear under “Needs a call”.'}</p>${filter.status === 'all' && !filter.when && !filter.find ? '' : '<button class="btn btn-quiet" type="button" data-clear>See all requests</button>'}</div>`;
}
function setFilter(edit) {
  Object.assign(filter, edit);
  shown = PAGE_SIZE;
  const query = new URLSearchParams(Object.entries(filter).filter(([, value]) => value));
  history.replaceState(null, '', `?${query}`);
  draw();
}

/* Team, services and accounts */
let arranging = false;
const sign = (kind, entry, field, label) => `<label class="switch"><input type="checkbox" role="switch" data-flip="${kind}" data-field="${field}" data-id="${entry.id}" data-key="flip-${entry.id}" ${entry[field] ? 'checked' : ''} ${entry.me ? 'disabled' : ''}><span></span><em>${label}</em></label>`;
const arrows = (kind, entry, siblings) => {
  const place = siblings.indexOf(entry);
  return `<div class="arrows"><button class="round" type="button" data-shift="-1" data-kind="${kind}" data-id="${entry.id}" data-key="up-${entry.id}" ${place ? '' : 'disabled'} aria-label="Move ${esc(entry.name)} earlier">${icon('arrow-up')}</button><button class="round" type="button" data-shift="1" data-kind="${kind}" data-id="${entry.id}" data-key="down-${entry.id}" ${place === siblings.length - 1 ? 'disabled' : ''} aria-label="Move ${esc(entry.name)} later">${icon('arrow-down')}</button></div>`;
};
const portrait = (entry, extra = '') => entry.photo ? `<img src="${esc(entry.photo)}" alt="" ${extra}>` : `<span class="blank">${esc(entry.name.split(' ').map(word => word[0]).slice(-2).join(''))}</span>`;

function drawTeam() {
  $('.groups').innerHTML = Object.entries(GROUPS).map(([group, label]) => {
    const members = state.team.filter(member => member.group === group);
    return `<section><h2>${label}<span>${members.length}</span></h2>${members.length ? `<div class="faces">${members.map(member => `<article class="${member.visible ? '' : 'hidden-one'}" data-move="member-${member.id}">
      <button class="photo" type="button" data-edit="team" data-id="${member.id}" data-key="edit-${member.id}" aria-label="Edit ${esc(member.name)}">${portrait(member, 'width="480" height="520" loading="lazy"')}<span class="round">${icon('pencil')}</span></button>
      <h3>${esc(member.name)}</h3><p>${esc(member.job)}</p>${arranging ? arrows('team', member, members) : sign('team', member, 'visible', member.visible ? 'On website' : 'Hidden')}</article>`).join('')}</div>` : '<p class="quiet">No one here yet.</p>'}</section>`;
  }).join('');
}
function drawServices() {
  $('.offers').innerHTML = state.services.map(entry => `<article class="panel ${entry.visible ? '' : 'hidden-one'}" data-move="service-${entry.id}">
    <button class="photo" type="button" data-edit="services" data-id="${esc(entry.id)}" data-key="edit-${esc(entry.id)}" aria-label="Edit ${esc(entry.name)}">${portrait(entry, 'width="400" height="440" loading="lazy"')}<span class="round">${icon('pencil')}</span></button>
    <div>${picture(entry.art)}<h2>${esc(entry.name)}</h2><p>${esc(entry.summary)}</p>${arranging ? arrows('services', entry, state.services) : sign('services', entry, 'visible', entry.visible ? 'On website' : 'Hidden')}</div></article>`).join('');
}
function drawAccounts() {
  $('.people').innerHTML = `<ul>${state.accounts.map(entry => `<li class="${entry.active ? '' : 'hidden-one'}" data-move="account-${entry.id}"><button class="row-link" type="button" data-edit="accounts" data-id="${entry.id}" data-key="edit-${entry.id}"><span class="face">${esc(entry.name.split(' ').map(word => word[0]).join('').slice(0, 2).toUpperCase())}</span><span class="who"><b>${esc(entry.name)}${entry.me ? ' <small>You</small>' : ''}</b><span>${esc(entry.email)}</span></span></button><span class="role ${entry.role}">${ROLES[entry.role]}</span>${sign('accounts', entry, 'active', entry.active ? 'Can sign in' : 'Locked')}</li>`).join('')}</ul>`;
}
const views = { index: drawToday, requests: drawRequests, team: drawTeam, services: drawServices, accounts: drawAccounts };

/* The drawer */
let written = '';
let openedFrom;
const formText = () => { const form = $('form', drawer); return form ? JSON.stringify([...new FormData(form)].map(([name, value]) => [name, value instanceof File ? value.name : value])) + $$('[type=checkbox]', form).map(box => box.checked) : ''; };
function openDrawer(content) {
  openedFrom = document.activeElement?.dataset.key;
  drawer.innerHTML = content;
  written = formText();
  drawer.showModal();
  $('.drawer-body', drawer).scrollTop = 0;
  $$('.art', drawer).forEach(play);
}
const ask = (question, yes, no, action) => `<div class="ask" role="alertdialog" aria-label="${question}"><p>${question}</p><button class="btn btn-danger" type="button" ${action}>${yes}</button><button class="btn btn-quiet" type="button" data-never>${no}</button></div>`;
function leaveDrawer() {
  if (formText() === written) return drawer.close();
  if (!$('.ask', drawer)) $('.drawer-foot', drawer).insertAdjacentHTML('beforeend', ask('Leave without saving your changes?', 'Leave', 'Keep editing', 'data-leave'));
  $('.ask .btn-quiet', drawer).focus();
}
drawer.addEventListener('cancel', event => { event.preventDefault(); leaveDrawer(); });
drawer.addEventListener('close', () => {
  drawer.replaceChildren();
  // The button that opened the drawer may have been drawn again since.
  if (openedFrom) $(`[data-key="${CSS.escape(openedFrom)}"]`)?.focus({ preventScroll: true });
});
drawer.addEventListener('mousedown', event => { if (event.target === drawer) leaveDrawer(); });
const closeButton = `<button class="round close" type="button" data-close aria-label="Close">${icon('x')}</button>`;

function openVisit(id) {
  const visit = state.visits.find(entry => entry.id === id);
  const set = (name, label, look, symbol) => `<button class="btn ${look}" type="button" data-set="${name}" data-id="${id}">${icon(symbol)}${label}</button>`;
  const actions = {
    requested: set('confirmed', 'Confirm visit', 'btn-main', 'check') + set('cancelled', 'Cancel visit', 'btn-quiet', 'x'),
    confirmed: set('completed', 'Mark completed', 'btn-main', 'check') + set('cancelled', 'Cancel visit', 'btn-quiet', 'x') + set('requested', 'Call again', 'btn-quiet', 'undo-2'),
    completed: set('confirmed', 'Back to confirmed', 'btn-quiet', 'undo-2'),
    cancelled: set('requested', 'Back to call list', 'btn-quiet', 'undo-2'),
  }[visit.status];
  const open = ['requested', 'confirmed'].includes(visit.status);
  const days = [...new Set([visit.day, ...Array.from({ length: 31 }, (_, ahead) => dayFrom(ahead))])].sort();
  openDrawer(`<header class="drawer-top">${closeButton}<div class="doorway">${picture(service(visit.service).art)}</div>${status(visit.status)}<h2 id="drawer-title">${esc(visit.name)}</h2><a class="tel" href="tel:${visit.phone.replace(/\s/g, '')}" data-call="${esc(visit.phone)}">${esc(visit.phone)}</a><div class="actions">${callLinks(visit, 'btn-white')}</div></header>
  <div class="drawer-body">
    <p class="call-note" role="status" hidden></p>
    ${visit.note ? `<h3>What the patient wrote</h3><blockquote>${esc(visit.note)}</blockquote>` : ''}
    ${open ? `<h3>Agreed visit</h3><div class="two"><label class="field" for="v-day">Day<select id="v-day" data-agree="day" data-id="${id}">${days.map(day => `<option value="${day}" ${day === visit.day ? 'selected' : ''}>${dayName(day)}</option>`).join('')}</select></label><label class="field" for="v-slot">Time<select id="v-slot" data-agree="slot" data-id="${id}">${Object.entries(SLOTS).map(([slot, [label]]) => `<option value="${slot}" ${slot === visit.slot ? 'selected' : ''}>${label}</option>`).join('')}</select></label></div><p class="saved" role="status"></p>` : ''}
    <dl>${open ? '' : `<div><dt>Visit</dt><dd>${when(visit)}</dd></div>`}<div><dt>Service</dt><dd>${esc(service(visit.service).name)}</dd></div><div><dt>Asked</dt><dd>${dayName(inKampala({ year: 'numeric', month: '2-digit', day: '2-digit' }).format(visit.asked).split('/').reverse().join('-'))}, ${clinicTime(visit.asked)}</dd></div>${visit.handled ? `<div><dt>Handled by</dt><dd>${esc(visit.handled.by)}, ${age(visit.handled.at)} ago</dd></div>` : ''}</dl>
    <button class="text-danger" type="button" data-remove="visits" data-id="${id}">${icon('trash-2')}Delete this request</button>
  </div>
  <footer class="drawer-foot"><div class="actions">${actions}</div></footer>`);
}

const field = (name, label, control, help = '') => `<label class="field" for="f-${name}">${label}${control.replace(/^<(\w+)/, `<$1 id="f-${name}" name="${name}"`)}${help && `<small>${help}</small>`}</label>`;
const offerRow = (text = '') => `<li><input name="offer" value="${esc(text)}" maxlength="80" aria-label="What this service offers"><button class="round" type="button" data-drop-offer aria-label="Remove ${esc(text) || 'this line'}">${icon('x')}</button></li>`;
const photoField = entry => `<div class="photo-pick"><span class="frame">${portrait(entry)}</span><div><label class="btn btn-quiet">${icon('image-up')}${entry.photo ? 'Change photo' : 'Add photo'}<input class="hide" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><small>JPG, PNG or WebP, up to 5 MB</small></div></div>`;
const FORMS = {
  team: {
    fresh: () => ({ name: '', job: '', group: 'doctors', photo: '', visible: true }),
    title: 'Add person', edit: 'Edit person', remove: 'Remove from team', flag: 'visible',
    fields: entry => photoField(entry) + field('name', 'Full name', `<input value="${esc(entry.name)}" maxlength="80" required data-empty="Please add a name.">`) + field('job', 'Job title', `<input value="${esc(entry.job)}" maxlength="80" required data-empty="Please add a job title.">`) + field('group', 'Group', `<select>${Object.entries(GROUPS).map(([group, label]) => `<option value="${group}" ${group === entry.group ? 'selected' : ''}>${label}</option>`).join('')}</select>`),
    flagLabel: 'Show on the website',
  },
  services: {
    fresh: () => ({ name: '', summary: '', offers: [''], photo: '', art: 'care', visible: true }),
    title: 'Add service', edit: 'Edit service', remove: 'Delete service', flag: 'visible',
    fields: entry => photoField(entry) + field('name', 'Name', `<input value="${esc(entry.name)}" maxlength="60" required data-empty="Please add a name.">`) + field('summary', 'Short description', `<textarea rows="3" maxlength="160" required data-empty="Please add a short description.">${esc(entry.summary)}</textarea>`) + `<fieldset class="field"><legend>What it offers</legend><ul class="offer-rows">${entry.offers.map(offerRow).join('')}</ul><button class="btn btn-quiet" type="button" data-add-offer ${entry.offers.length >= MAX_OFFERS ? 'disabled' : ''}>${icon('plus')}Add line</button></fieldset>`,
    flagLabel: 'Show on the website',
  },
  accounts: {
    fresh: () => ({ name: '', email: '', role: 'desk', active: true }),
    title: 'Add account', edit: 'Edit account', remove: 'Delete account', flag: 'active',
    fields: entry => field('name', 'Name', `<input value="${esc(entry.name)}" maxlength="80" autocomplete="off" required data-empty="Please add a name.">`) + field('email', 'Email', `<input type="email" value="${esc(entry.email)}" autocomplete="off" required data-empty="Please add an email." data-problem="Please check this email address.">`) + field('role', 'Role', `<select ${entry.me ? 'disabled' : ''}>${Object.entries(ROLES).map(([role, label]) => `<option value="${role}" ${role === entry.role ? 'selected' : ''}>${label}</option>`).join('')}</select>`, entry.me ? 'You can’t change your own role.' : '') + field('password', entry.id ? 'New password' : 'Password', `<input type="password" minlength="12" autocomplete="new-password" ${entry.id ? '' : 'required'} data-empty="Please set a password." data-problem="Please use at least 12 characters.">`, entry.id ? 'Leave empty to keep the current one.' : 'At least 12 characters.'),
    flagLabel: 'Can sign in',
  },
};
function openForm(kind, id) {
  const form = FORMS[kind];
  const entry = id ? state[kind].find(item => String(item.id) === id) : form.fresh();
  openDrawer(`<header class="drawer-title"><h2 id="drawer-title">${id ? form.edit : form.title}</h2>${closeButton}</header>
  <form class="drawer-form" data-kind="${kind}" data-id="${id ?? ''}" novalidate><div class="drawer-body">${form.fields(entry)}
    <label class="switch wide"><em>${form.flagLabel}</em><input type="checkbox" role="switch" name="flag" ${entry[form.flag] ? 'checked' : ''} ${entry.me ? 'disabled' : ''}><span></span></label>
    ${id && !entry.me ? `<button class="text-danger" type="button" data-remove="${kind}" data-id="${esc(id)}">${icon('trash-2')}${form.remove}</button>` : ''}</div>
  <footer class="drawer-foot"><div class="actions"><button class="btn btn-main">${id ? 'Save changes' : form.title}</button><button class="btn btn-quiet" type="button" data-close>Cancel</button></div></footer></form>`);
}
function check(input) {
  const message = input.validity.valueMissing || (input.required && !input.value.trim()) ? input.dataset.empty : input.validity.valid ? input.dataset.taken ?? '' : input.dataset.problem ?? input.validationMessage;
  const box = input.closest('.field');
  $('.bad', box)?.remove();
  input.setAttribute('aria-invalid', Boolean(message));
  input.removeAttribute('aria-describedby');
  if (message) {
    box.append(Object.assign(document.createElement('span'), { className: 'bad', id: `${input.id}-problem`, textContent: message }));
    input.setAttribute('aria-describedby', `${input.id}-problem`);
  }
  return !message;
}
/** Shrinks a chosen photo to what the website shows, which also strips any location data in it. */
async function readPhoto(file) {
  const bitmap = await createImageBitmap(file);
  const scale = Math.min(1, 640 / Math.max(bitmap.width, bitmap.height));
  const canvas = Object.assign(document.createElement('canvas'), { width: Math.round(bitmap.width * scale), height: Math.round(bitmap.height * scale) });
  canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
  return canvas.toDataURL('image/webp', .82);
}
let newPhoto = null;
drawer.addEventListener('submit', event => {
  event.preventDefault();
  const form = event.target;
  const { kind, id } = form.dataset;
  const email = form.elements.email;
  if (email) {
    const taken = state.accounts.some(account => account.email.toLowerCase() === email.value.trim().toLowerCase() && String(account.id) !== id);
    if (taken) email.dataset.taken = 'Another account already uses this email.'; else delete email.dataset.taken;
  }
  const wrong = $$('.field > :is(input, select, textarea)', form).filter(input => !check(input));
  if (wrong.length) return wrong[0].focus();
  const offers = $$('[name=offer]', form).map(input => input.value.trim()).filter(Boolean);
  const lines = $('.offer-rows', form);
  if (lines) {
    $('.bad', lines.parentElement)?.remove();
    if (!offers.length) {
      lines.insertAdjacentHTML('afterend', '<span class="bad" role="alert">Please add at least one line.</span>');
      return $('[name=offer]', form)?.focus();
    }
  }
  const values = Object.fromEntries(['name', 'job', 'group', 'summary', 'email', 'role'].filter(name => form.elements[name] && !form.elements[name].disabled).map(name => [name, form.elements[name].value.trim()]));
  if (lines) values.offers = offers;
  if (newPhoto) values.photo = newPhoto;
  if (!form.elements.flag.disabled) values[FORMS[kind].flag] = form.elements.flag.checked;
  drawer.close();
  change(() => {
    if (id) Object.assign(state[kind].find(item => String(item.id) === id), values);
    else state[kind].push({ ...FORMS[kind].fresh(), ...values, id: kind === 'services' ? `service-${Date.now()}` : Date.now() });
  }, `${values.name} is saved.`);
});

/* Everything clickable */
document.addEventListener('click', event => {
  const hit = selector => event.target.closest(selector);
  let button;
  if ((button = hit('[data-call]'))) {
    event.preventDefault();
    const text = `Sample number. The real page calls ${button.dataset.call} from here.`;
    const note = $('.call-note', drawer);
    if (drawer.open && note) { note.hidden = false; note.textContent = text; } else say(text);
  } else if ((button = hit('[data-set]'))) {
    if (drawer.open) drawer.close();
    setStatus(Number(button.dataset.id), button.dataset.set);
  } else if ((button = hit('[data-open]'))) openVisit(Number(button.dataset.open));
  else if ((button = hit('[data-day-pick]'))) { chosenDay = button.dataset.dayPick; draw(); }
  else if ((button = hit('[data-tab]'))) setFilter({ status: button.dataset.tab });
  else if (hit('[data-clear]')) { $('.find input').value = ''; $('[data-when]').value = ''; setFilter({ status: 'all', find: '', when: '' }); $('[data-tab=all]').focus(); }
  else if (hit('[data-more]')) { shown += PAGE_SIZE; draw(); $$('.list .row-link')[shown - PAGE_SIZE]?.focus(); }
  else if (hit('[data-close]')) leaveDrawer();
  else if (hit('[data-leave]')) drawer.close();
  else if (hit('[data-never]')) { hit('.ask').remove(); $('.close', drawer).focus(); }
  else if ((button = hit('[data-edit]'))) { newPhoto = null; openForm(button.dataset.edit, button.dataset.id); }
  else if (hit('[data-new]')) { newPhoto = null; openForm(page); }
  else if ((button = hit('[data-remove]'))) {
    if (!$('.ask', drawer)) $('.drawer-foot', drawer).insertAdjacentHTML('beforeend', ask('Delete this for good?', 'Delete', 'Keep it', `data-delete="${button.dataset.remove}" data-id="${esc(button.dataset.id)}"`));
    $('.ask .btn-quiet', drawer).focus();
  } else if ((button = hit('[data-delete]'))) {
    const { delete: kind, id } = button.dataset;
    const { name } = state[kind].find(item => String(item.id) === id);
    drawer.close();
    change(() => { state[kind] = state[kind].filter(item => String(item.id) !== id); }, `${name} is deleted.`);
  } else if ((button = hit('[data-shift]'))) {
    const { kind, id, shift } = button.dataset;
    const entry = state[kind].find(item => String(item.id) === id);
    const siblings = state[kind].filter(item => item.group === entry.group);
    const other = siblings[siblings.indexOf(entry) + Number(shift)];
    if (other) change(() => { const [a, b] = [entry, other].map(item => state[kind].indexOf(item)); [state[kind][a], state[kind][b]] = [other, entry]; });
  } else if ((button = hit('[data-arrange]'))) {
    arranging = !arranging;
    button.setAttribute('aria-pressed', arranging);
    $('span', button).textContent = arranging ? 'Done' : 'Arrange';
    draw();
  } else if (hit('[data-add-offer]')) {
    const rows = $('.offer-rows', drawer);
    rows.insertAdjacentHTML('beforeend', offerRow());
    $('li:last-child input', rows).focus();
    hit('[data-add-offer]').disabled = rows.children.length >= MAX_OFFERS;
  } else if ((button = hit('[data-drop-offer]'))) {
    button.closest('li').remove();
    $('[data-add-offer]', drawer).disabled = false;
    $('[data-add-offer]', drawer).focus();
  } else if (hit('[data-reset]')) {
    const before = state;
    state = { madeOn: dayFrom(0), ...makeSample() };
    keep();
    move(draw);
    say('The sample data is back to the start.', () => { state = before; keep(); draw(); });
  }
});
document.addEventListener('change', async event => {
  const input = event.target;
  if (input.dataset.flip) {
    const { flip: kind, field: flag, id } = input.dataset;
    const entry = state[kind].find(item => String(item.id) === id);
    const words = kind === 'accounts' ? ['can sign in again', 'can no longer sign in'] : ['is on the website', 'is hidden from the website'];
    change(() => { entry[flag] = input.checked; }, `${entry.name} ${words[input.checked ? 0 : 1]}.`);
  } else if (input.dataset.agree) {
    const visit = state.visits.find(entry => entry.id === Number(input.dataset.id));
    visit[input.dataset.agree] = input.value;
    keep();
    draw();
    $('.saved', drawer).textContent = `Saved: ${whenInline(visit)}.`;
  } else if (input.matches('[data-when]')) setFilter({ when: input.value });
  else if (input.name === 'photo') {
    const file = input.files[0];
    const help = $('.photo-pick small', drawer);
    if (!file) return;
    help.classList.remove('bad');
    try {
      if (file.size > 5 * 1024 * 1024) throw new RangeError();
      newPhoto = await readPhoto(file);
      $('.photo-pick .frame', drawer).innerHTML = portrait({ photo: newPhoto });
      help.textContent = file.name;
    } catch (problem) {
      input.value = '';
      help.classList.add('bad');
      help.textContent = problem instanceof RangeError ? 'This photo is over 5 MB. Please choose a smaller one.' : 'This file can’t be opened as a photo. Please choose a JPG, PNG or WebP.';
    }
  } else if (drawer.contains(input) && input.matches('.field > :is(input, select, textarea)')) check(input);
});
let typing;
$('.find input')?.addEventListener('input', event => { clearTimeout(typing); typing = setTimeout(() => setFilter({ find: event.target.value }), 180); });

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

function tick() {
  $('[data-day]').textContent = inKampala({ weekday: 'long', day: 'numeric', month: 'long' }).format(new Date());
  $('[data-time]').textContent = `${clinicTime(Date.now())} in Namulanda`;
}
if ($('.find')) { $('.find input').value = filter.find; $('[data-when]').value = filter.when; }
tick();
draw();
$$('.next .art, .empty .art').forEach(play);
setInterval(() => {
  tick();
  if (!drawer.open && ['index', 'requests'].includes(page) && !document.hidden) draw();
}, 30e3);
