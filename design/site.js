const CLINIC_TIME_ZONE = 'Africa/Kampala';
const PHONE = '256759130250';
const icon = name => `<svg class="icon" aria-hidden="true"><use href="#i-${name}"/></svg>`;
const whatsapp = message => `https://wa.me/${PHONE}?text=${encodeURIComponent(message)}`;

const patients = {
  child: { label: 'My child', symbol: 'baby', photo: 'child', alt: "Dr. Katongole Ben in the children’s consulting room", heading: 'See our paediatrician, Dr. Katongole Ben', points: ['Illness, from newborns to teenagers', 'Immunisation every Wednesday and Saturday', 'Growth, nutrition and feeding advice'], message: 'Hello, I would like to bring my child to the clinic.', services: ["Children’s doctor", 'Immunisation', 'Growth or feeding advice'] },
  adult: { label: 'Me', symbol: 'user-round', photo: 'adult', alt: 'Dr. Christopher Nsereko, physician', heading: 'See a physician', points: ['Diabetes and high blood pressure', 'General check-ups', 'Gynaecology and family planning'], message: 'Hello, I would like to see a doctor.', services: ['Physician', 'General check-up', 'Gynaecology', 'Family planning'] },
  pregnancy: { label: "I’m expecting", symbol: 'heart-handshake', photo: 'maternity', alt: 'A pregnant woman resting her hands on her belly', heading: 'Care through pregnancy and after', points: ['Prenatal visits', 'Childbirth', 'Care for you and your baby afterwards'], message: 'Hello, I am expecting and would like to arrange a visit.', services: ['Prenatal visit', 'Visit after birth'] },
  test: { label: 'A test or scan', symbol: 'flask-conical', photo: 'lab', alt: 'A laboratory technician preparing samples', heading: 'Tests done here, in our own laboratory', points: ['Blood, liver function, urine and stool tests', 'ECG and echo for the heart', 'Scans'], message: 'Hello, I would like to ask about a test or scan.', services: ['Laboratory test', 'ECG or echo', 'Scan'] },
};

const staff = {
  'Doctors': [['nsereko', 'Dr. Christopher Nsereko', 'Physician'], ['katongole', 'Dr. Katongole Ben', 'Paediatrician'], ['nandawula', 'Dr. Kevin Nandawula', 'General doctor'], ['nakibinge', 'Dr. Nakibinge Elvis', 'General doctor']],
  'Nursing and midwifery': [['angella', 'Angella Namuyomba', 'Midwife'], ['amina', 'Amina Sinyooma', 'Nurse'], ['cookey', 'Cookey Jewel Pearl', 'Nurse'], ['tibitondwa', 'Tibitondwa Tabisa', 'Nurse']],
  'Laboratory': [['ayinembabazi', 'Ayinembabazi Catherine', 'Lab technician'], ['najjemba', 'Najjemba Aisha Sasha', 'Lab technician'], ['muhumuza', 'Muhumuza Desire Fred', 'Lab technician']],
  'Front desk and support': [['gloria', 'Gloria Nassuna', 'Receptionist'], ['nabukenya', 'Nabukenya Joanita', 'Accountant'], ['otim', 'Otim Moses', 'Askari']],
};

const departments = [
  ['physician', 'Physician', 'Diabetes, blood pressure, long-term illness', 'For adults with a new illness or a condition that needs regular follow-up.', ['Diabetes and hypertension care', 'General health check-ups', 'Advice on preventing illness'], 'adult', 'adult'],
  ['children', "Children’s clinic", 'Illness, growth and immunisation', 'From newborns to teenagers, with a paediatrician on the team.', ['Treatment when a child is sick', 'Immunisation every Wednesday and Saturday', 'Growth, nutrition and feeding'], 'child', 'child'],
  ['laboratory', 'Laboratory', 'Blood, liver, urine and stool tests', 'Samples are taken and tested in the building.', ['Blood tests', 'Liver function tests', 'Urine and stool tests'], 'lab', 'test'],
  ['heart', 'ECG and echo', 'Heart tracing and heart scan', 'An ECG records your heartbeat. An echo shows your heart moving.', ['ECG', 'Echo', 'Follow-up with a physician'], 'ecg', 'test'],
  ['maternity', 'Maternity', 'Pregnancy, birth and after', 'Support through pregnancy, childbirth and the weeks that follow.', ['Prenatal visits', 'Childbirth', 'Care after birth'], 'maternity', 'pregnancy'],
  ['gynaecology', 'Gynaecology', "Women’s health, family planning", "Examinations and treatment for women’s reproductive health.", ['Gynaecological examinations', 'Treatment', 'Family planning'], null, 'adult'],
  ['pharmacy', 'Pharmacy', 'Collect medicine before you leave', 'Your prescription can be filled in the same building.', ['Prescription medicine'], 'pharmacy', null],
  ['procedures', 'Theatre and endoscopy', 'Surgery, endoscopy, colonoscopy', 'Our theatre opened in 2025. Call us first and we will explain how to prepare.', ['Surgical procedures', 'Endoscopy', 'Colonoscopy'], null, null],
];

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const review = { sky: $('#review-time'), theme: $('#review-theme'), failure: $('#review-failure') };

function clinicClock() {
  const now = { day: new Date('2026-01-01T07:24:00Z'), night: new Date('2025-12-31T23:14:00Z') }[review.sky.value] ?? new Date();
  const time = new Intl.DateTimeFormat('en-US', { timeZone: CLINIC_TIME_ZONE, hour: 'numeric', minute: '2-digit' }).format(now).toLowerCase();
  const hour = Number(new Intl.DateTimeFormat('en-GB', { timeZone: CLINIC_TIME_ZONE, hour: '2-digit', hourCycle: 'h23' }).format(now));
  $('#clock').textContent = `It’s ${time.replace(/\s/, '\u00a0')}.`;
  $('.hero').dataset.sky = hour >= 7 && hour < 19 ? 'day' : 'night';
}

const personCard = ([photo, name, role]) => `<li class="person"><figure><img src="img/t-${photo}.webp" alt="" loading="lazy"></figure><h3>${name}</h3><p>${role}</p></li>`;

function showPatient(key, animate = true) {
  const p = patients[key];
  $$('.tab').forEach(tab => {
    const selected = tab.dataset.key === key;
    tab.setAttribute('aria-selected', selected);
    tab.tabIndex = selected ? 0 : -1;
  });
  const panel = $('#patient-panel');
  panel.setAttribute('aria-labelledby', `tab-${key}`);
  panel.innerHTML = `<figure><img src="img/${p.photo}.webp" alt="${p.alt}"></figure><div class="panel-copy"><h3>${p.heading}</h3><ul class="ticks">${p.points.map(point => `<li>${icon('check')}${point}</li>`).join('')}</ul><div class="actions"><a class="btn" href="#book/${key}">Book a visit</a><a class="btn quiet" href="${whatsapp(p.message)}">${icon('message-circle')}Ask on WhatsApp</a></div></div>`;
  panel.classList.remove('enter');
  if (animate) { void panel.offsetWidth; panel.classList.add('enter'); }
}

function renderContent() {
  $('.tabs').innerHTML = Object.entries(patients).map(([key, p]) => `<button class="tab" role="tab" id="tab-${key}" data-key="${key}" aria-controls="patient-panel">${icon(p.symbol)}${p.label}</button>`).join('');
  showPatient('child', false);
  $('#home-doctors').innerHTML = staff.Doctors.map(personCard).join('');
  $('#all-staff').innerHTML = Object.entries(staff).map(([group, people]) => `<section class="team-group"><h2>${group}</h2><ul class="${group === 'Doctors' ? 'doctors' : 'staff'}">${people.map(personCard).join('')}</ul></section>`).join('');
  $('#directory').innerHTML = departments.map(([id, name, summary]) => `<li><a href="#services/${id}"><strong>${name}</strong><span>${summary}</span>${icon('arrow-right')}</a></li>`).join('');
  $('#service-list').innerHTML = departments.map(([id, name, , intro, offers, photo, patient]) => `<section class="service" id="service-${id}"><div><h2>${name}</h2>${patient ? `<a class="textlink" href="#book/${patient}">Book a visit ${icon('arrow-right')}</a>` : `<a class="textlink" href="tel:+${PHONE}">${icon('phone')}Call to ask</a>`}</div><div><p>${intro}</p><ul class="ticks">${offers.map(offer => `<li>${icon('check')}${offer}</li>`).join('')}</ul></div>${photo ? `<figure><img src="img/${photo}.webp" alt="" loading="lazy"></figure>` : ''}</section>`).join('');
  $('#who').innerHTML = Object.entries(patients).map(([key, p]) => `<div class="pick"><input type="radio" name="who" id="who-${key}" value="${key}"><span>${icon(p.symbol)}<label for="who-${key}">${p.label}</label></span></div>`).join('');
  const isoDay = new Intl.DateTimeFormat('en-CA', { timeZone: CLINIC_TIME_ZONE });
  $('#days').innerHTML = Array.from({ length: 7 }, (_, offset) => {
    const date = new Date(Date.now() + offset * 864e5);
    const part = options => new Intl.DateTimeFormat('en-GB', { timeZone: CLINIC_TIME_ZONE, ...options }).format(date);
    return `<div class="pick"><input type="radio" name="day" id="day-${offset}" value="${isoDay.format(date)}" data-label="${part({ weekday: 'long', day: 'numeric', month: 'long' })}"><span><small>${offset ? part({ weekday: 'short' }) : 'Today'}</small><label for="day-${offset}">${part({ day: 'numeric', month: 'short' })}</label></span></div>`;
  }).join('');
}

const form = $('#visit');
let step = 1;

function goToStep(next, moveFocus = true) {
  step = next;
  $$('.step', form).forEach(section => { section.hidden = Number(section.dataset.step) !== step; });
  $$('.steps li').forEach((li, index) => {
    li.toggleAttribute('data-on', index < step);
    index + 1 === step ? li.setAttribute('aria-current', 'step') : li.removeAttribute('aria-current');
  });
  if (moveFocus) $(`.step[data-step="${step}"] h2`).focus();
}

function fillServices() {
  const who = form.who.value;
  $('#service-field').hidden = !who;
  if (who) form.service.innerHTML = [...patients[who].services, 'Not sure'].map(name => `<option>${name}</option>`).join('');
}

function closePastTimes() {
  const today = $('input[name="day"]', form);
  const hour = Number(new Intl.DateTimeFormat('en-GB', { timeZone: CLINIC_TIME_ZONE, hour: '2-digit', hourCycle: 'h23' }).format(new Date()));
  const closingHours = { Morning: 12, Afternoon: 17, Evening: 22 };
  $$('input[name="time"]', form).forEach(slot => {
    slot.disabled = today.checked && hour >= closingHours[slot.value];
    if (slot.disabled) slot.checked = false;
  });
}

function recap() {
  const day = $('input[name="day"]:checked', form)?.dataset.label;
  const lines = [['For', patients[form.who.value]?.label], ['Visit', form.who.value && form.service.value], ['Day', day], ['Time', form.time.value], ['Name', form.fullname.value.trim()], ['Phone', form.phone.value.trim()]].filter(([, answer]) => answer);
  $('#recap').replaceChildren(...lines.map(([term, answer]) => {
    const row = document.createElement('div');
    row.append(Object.assign(document.createElement('dt'), { textContent: term }), Object.assign(document.createElement('dd'), { textContent: answer }));
    return row;
  }));
  $('#recap-empty').hidden = lines.length > 0;
}

function report(id, message) {
  const note = $(`#${id}-problem`);
  note.hidden = !message;
  $('span', note).textContent = message ?? '';
  const control = form.elements[id];
  if (control instanceof Element) control.setAttribute('aria-invalid', Boolean(message));
  return !message;
}

const phoneIsValid = phone => /^((\+?256|0)[2-7]\d{8}|\+\d{9,15})$/.test(phone.replace(/[\s()-]/g, ''));
const checks = {
  who: () => report('who', form.who.value ? null : 'Choose who the visit is for.'),
  day: () => report('day', form.day.value ? null : 'Choose a day.'),
  time: () => report('time', form.time.value ? null : 'Choose a time of day.'),
  fullname: () => report('fullname', form.fullname.value.trim().length > 1 ? null : 'Enter your name.'),
  phone: () => report('phone', phoneIsValid(form.phone.value) ? null : 'Enter a phone number we can call, such as 0759 130 250.'),
};
const stepChecks = { 1: ['who'], 2: ['day', 'time'], 3: ['fullname', 'phone'] };

function stepIsValid() {
  const invalid = stepChecks[step].filter(name => !checks[name]());
  if (invalid.length) $(`[name="${invalid[0]}"]`, form).focus();
  return !invalid.length;
}

function sendVisit() {
  const button = $('#send');
  if (button.getAttribute('aria-disabled') === 'true') return;
  button.setAttribute('aria-disabled', 'true');
  button.innerHTML = `<svg class="icon spin" aria-hidden="true"><use href="#i-loader-circle"/></svg>Sending`;
  $('#send-failed').hidden = true;
  setTimeout(() => {
    button.removeAttribute('aria-disabled');
    button.textContent = 'Request this visit';
    if (review.failure.checked) {
      $('#send-failed').hidden = false;
      const answers = $$('#recap > div').map(row => `${$('dt', row).textContent}: ${$('dd', row).textContent}`).join('\n');
      $('#failed-whatsapp').href = whatsapp(`Hello, I would like to book a visit.\n${answers}`);
      return;
    }
    $('#sent-phone').textContent = form.phone.value.trim();
    goToStep(4);
  }, 1100);
}

function route() {
  const [page = 'home', detail] = location.hash.slice(1).split('/');
  const target = $(`[data-page="${CSS.escape(page || 'home')}"]`) ?? $('[data-page="home"]');
  $$('[data-page]').forEach(section => { section.hidden = section !== target; });
  $$('.nav a').forEach(link => link.hash === `#${target.dataset.page}` ? link.setAttribute('aria-current', 'page') : link.removeAttribute('aria-current'));
  $('.nav').classList.remove('open');
  $('.menu-btn').setAttribute('aria-expanded', 'false');
  document.title = `${target.dataset.title} | Chanse Clinic`;
  if (target.dataset.page === 'book') {
    if (step === 4) { form.reset(); fillServices(); }
    goToStep(1, false);
    if (patients[detail]) { form.who.value = detail; fillServices(); report('who', null); }
    recap();
  }
  const anchor = target.dataset.page === 'services' && detail && document.getElementById(`service-${detail}`);
  anchor ? anchor.scrollIntoView() : window.scrollTo({ top: 0, behavior: 'instant' });
}

renderContent();
$('.tabs').addEventListener('click', event => { const tab = event.target.closest('.tab'); if (tab) showPatient(tab.dataset.key); });
$('.tabs').addEventListener('keydown', event => {
  const tabs = $$('.tab');
  const move = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
  if (!move) return;
  const next = tabs[(tabs.indexOf(document.activeElement) + move + tabs.length) % tabs.length];
  showPatient(next.dataset.key);
  next.focus();
});
$('.menu-btn').addEventListener('click', event => event.currentTarget.setAttribute('aria-expanded', $('.nav').classList.toggle('open')));
form.addEventListener('change', event => {
  if (event.target.name === 'who') fillServices();
  if (event.target.name === 'day') closePastTimes();
  if (checks[event.target.name]) checks[event.target.name]();
  recap();
});
form.addEventListener('click', event => {
  if (event.target.closest('[data-next]') && stepIsValid()) goToStep(step + 1);
  if (event.target.closest('[data-back]')) goToStep(step - 1);
});
form.addEventListener('submit', event => {
  event.preventDefault();
  if (!stepIsValid()) return;
  step < 3 ? goToStep(step + 1) : sendVisit();
});
review.sky.addEventListener('change', clinicClock);
review.theme.addEventListener('change', () => { document.documentElement.dataset.theme = review.theme.value; });
if (matchMedia('(prefers-color-scheme: dark)').matches) review.theme.value = 'dark';
const presets = new URLSearchParams(location.search);
if (presets.has('time')) review.sky.value = presets.get('time');
if (presets.has('theme')) review.theme.value = presets.get('theme');
document.documentElement.dataset.theme = review.theme.value;
clinicClock();
setInterval(clinicClock, 10_000);
addEventListener('hashchange', route);
route();
