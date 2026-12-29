// Writes the five preview pages: node build.mjs <folder with lucide icons>
import { readFileSync, writeFileSync } from 'node:fs';
import { gradients, picture } from './icons.mjs';

const icons = 'arrow-right arrow-up-right check phone clock map-pin mail arrow-up x message-circle navigation pause play send'.split(' ');
const sprite = icons.map(name => {
  const inner = readFileSync(`${process.argv[2]}/${name}.svg`, 'utf8').replace(/^[\s\S]*?<svg[^>]*>/, '').replace('</svg>', '').replace(/\s*\n\s*/g, '');
  return `<symbol id="i-${name}" viewBox="0 0 24 24">${inner}</symbol>`;
}).join('\n');
const icon = (name, extra = '') => `<svg class="icon ${extra}" aria-hidden="true"><use href="#i-${name}"/></svg>`;
const go = `<span class="go">${icon('arrow-right')}</span>`;
// Inlined, not from the sprite, so each stroke can redraw itself on hover.
const line = name => readFileSync(`${process.argv[2]}/${name}.svg`, 'utf8').replace(/<!--[\s\S]*?-->/, '').replace(/<svg[\s\S]*?>/, '<svg class="icon trace" viewBox="0 0 24 24" aria-hidden="true">').replace(/<(path|circle|rect|line) /g, '<$1 pathLength="1" ').replace(/\s*\n\s*/g, '');
const ticks = items => `<ul class="ticks">${items.map(item => `<li>${icon('check')}${item}</li>`).join('')}</ul>`;
const img = (name, alt, width, height, extra = 'loading="lazy"') => `<img src="img/${name}.webp" alt="${alt}" width="${width}" height="${height}" ${extra}>`;
const arcs = `<svg class="arcs" viewBox="0 0 560 420" aria-hidden="true">${[270, 226, 182, 138].map((r, i) => `<path d="M${280 - r} 420V${r + 20 + i * 44}a${r} ${r} 0 0 1 ${2 * r} 0V420" stroke="${i % 2 ? '#6be3a2' : '#8cc4ff'}" stroke-opacity="${.5 - i * .08}"/>`).join('')}</svg>`;

const services = ['General consultation', 'Pediatric care', 'Physician', 'Vaccination', 'Laboratory tests', 'Prenatal care', 'Gynecology', 'Family planning', 'ECG & ECHO', 'Scan'];
const options = `<option value="">Select a service</option>${services.map(name => `<option>${name.replace('&', '&amp;')}</option>`).join('')}`;
const times = '<option value="">Any time</option><option>Morning</option><option>Afternoon</option><option>Evening</option><option>Night</option>';
const field = (id, label, control, extra = '') => `<label class="field ${extra}" for="${id}">${label}${control.replace(/^<(\w+)/, `<$1 id="${id}"`)}</label>`;
const phoneInput = '<input name="phone" type="tel" autocomplete="tel" required pattern="[+0-9 ()\\-]{9,18}" data-problem="Please enter a phone number we can call." data-empty="Please add a phone number, so we can call you.">';

const pages = [['index', 'Home', 'house'], ['about', 'About', 'hospital'], ['services', 'Services', 'stethoscope'], ['doctors', 'Doctors', 'users-round'], ['contact', 'Contact', 'phone-call']];

const layout = (file, title, body) => `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>${title} | Chanse Physician &amp; Children’s Clinic</title>
<meta name="theme-color" content="#0c2f7e">
<script>
// Runs before the first paint, so a dark-mode visitor never sees a white flash.
(() => {
  let theme = null;
  try { theme = localStorage.getItem('theme'); } catch {}
  document.documentElement.dataset.theme = theme ?? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
})();
</script>
<link rel="icon" href="img/logo.webp">
<link rel="preload" href="fonts/poppins-latin-600-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="tokens.css">
<link rel="stylesheet" href="icons.css">
<link rel="stylesheet" href="style.css">
<script src="theme.js" defer></script>
<script src="main.js" defer></script>
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>${gradients}</defs>${sprite}</svg>
<a class="skip" href="#main">Skip to content</a>
<nav class="nav" aria-label="Main">
  <span class="glass"></span>
  <a class="brand" href="index.html"><img src="img/logo.webp" alt="" width="380" height="303"><span><b>Chanse</b><span>Physician &amp; Children’s Clinic</span></span></a>
  <div class="dock"><span class="glass"></span><ul><li class="lens" aria-hidden="true"></li>${pages.map(([name, label, symbol]) => `<li><a href="${name}.html"${name === file ? ' aria-current="page"' : ''}>${line(symbol)}<span>${label}</span></a></li>`).join('')}</ul></div>
  <button class="theme" type="button" aria-label="Dark mode" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><mask id="moon"><path fill="#fff" d="M0 0h24v24H0z"/><circle class="bite" cx="26" cy="-2" r="7"/></mask><circle class="body" cx="12" cy="12" r="5" mask="url(#moon)"/><path class="rays" d="M12 1.800v2.400M12 19.800v2.400M1.800 12h2.400M19.800 12h2.400M4.800 4.800l1.700 1.700M17.500 17.500l1.700 1.700M4.800 19.200l1.700-1.700M17.500 6.500l1.700-1.700"/></svg></button>
  <button class="btn btn-main" type="button" data-book>Book<span class="wide"> Appointment</span></button>
</nav>
<main id="main">
${body}
</main>
<footer class="dark">
  ${arcs}
  <div class="wrap foot">
    <div><a class="brand" href="index.html"><img src="img/logo.webp" alt="" width="380" height="303" loading="lazy"><span><b>Chanse</b><span>Physician &amp; Children’s Clinic</span></span></a><p>Providing quality healthcare services with compassion and excellence.</p><ul class="foot-contact"><li><a href="tel:+256759130250">${icon('phone')} 0759 130 250</a></li><li><a href="https://maps.app.goo.gl/9ygGopYiGL4zXpTZ7">${icon('map-pin')} Kampala–Entebbe Road, Namulanda</a></li><li>${icon('clock')} Open 24 hours, every day</li></ul></div>
    <div><h2>Quick links</h2><ul>${pages.map(([name, label]) => `<li><a href="${name}.html">${label}</a></li>`).join('')}</ul></div>
    <div><h2>Services</h2><ul>${[['physician', 'Physician'], ['laboratory', 'Laboratory'], ['pediatrics', 'Pediatrics'], ['general', 'General medicine'], ['maternity', 'Maternity']].map(([id, label]) => `<li><a href="services.html#${id}">${label}</a></li>`).join('')}</ul></div>
    <div><h2>Newsletter</h2><p style="margin:0">Subscribe for updates and health tips.</p><form class="news-form"><input id="news-email" type="email" required autocomplete="email" placeholder="Enter your email" aria-label="Your email"><button aria-label="Subscribe">${icon('send')}</button></form><p role="status"></p></div>
  </div>
  <div class="wrap legal"><span>© 2026 Chanse Clinic. All rights reserved.</span><span>Designed &amp; developed by Vortexx</span></div>
  <a class="chat" href="https://wa.me/256759130250" aria-label="Chat on WhatsApp">${icon('message-circle')}</a>
  <a class="to-top" href="#main" aria-label="Back to top"><span class="glass"></span><svg class="ring-progress" viewBox="0 0 60 60" aria-hidden="true"><circle cx="30" cy="30" r="27"/><circle class="done" cx="30" cy="30" r="27" pathLength="1"/></svg>${icon('arrow-up')}<span class="percent" aria-hidden="true">0%</span></a>
</footer>
<dialog id="booking" aria-labelledby="booking-title">
  <header><h2 id="booking-title">Book an <span class="grad">appointment</span></h2><button class="close" type="button" data-close aria-label="Close">${icon('x')}</button></header>
  <form data-sends novalidate>
    <div class="fields">
      ${field('b-name', 'Full name', '<input name="name" autocomplete="name" required data-empty="Please tell us your name.">')}
      ${field('b-phone', 'Phone number', phoneInput)}
      ${field('b-service', 'Service', `<select name="service" required data-empty="Please choose a service.">${options}</select>`, 'full')}
      ${field('b-date', 'Preferred date', '<input name="date" type="date" required data-empty="Please choose a day." data-problem="Please choose today or a later day.">')}
      ${field('b-time', 'Preferred time', `<select name="time">${times}</select>`)}
      ${field('b-notes', 'Notes <small>(optional)</small>', '<textarea name="notes" rows="3"></textarea>', 'full')}
    </div>
    <button class="btn btn-main">Book Appointment ${go}</button>
  </form>
  <div class="sent" hidden><span class="disc">${icon('check')}</span><h3 tabindex="-1">Thank you. We’ll call you to confirm.</h3><p>If it’s urgent, don’t wait. Call <a href="tel:+256759130250">0759 130 250</a> at any hour.</p></div>
</dialog>
</body>
</html>
`;

const top = (title, text, photo, stats = '') => `<header class="top dark"><div class="wrap"><div><h1>${title}</h1><p>${text}</p>${stats && `<div class="stats">${stats}</div>`}</div><div class="arch">${photo}</div></div></header>`;
const stat = (value, label) => `<div><b>${value}</b>${label}</div>`;

const sos = `<section class="sos dark" id="emergency">
  <svg class="beat" viewBox="0 0 1440 150" preserveAspectRatio="none" aria-hidden="true"><path pathLength="1" vector-effect="non-scaling-stroke" d="M0 80H250l22-24 22 24h34l16 26 30-100 32 134 20-60h40l24-30 26 30H760l22-24 22 24h34l16 26 30-100 32 134 20-60h40l24-30 26 30H1440"/></svg>
  <div class="wrap">
    <div class="sos-text">
      ${picture('ambulance')}<h2>24/7 emergency care</h2>
      <p class="lead">Our emergency team is here through the night, every night, with experienced medical professionals ready to provide immediate care when you need it most.</p>
      <a class="tel" href="tel:+256759130250">0759 130 250</a>
      <div class="actions"><a class="btn btn-white" href="tel:+256759130250">${icon('phone')} Call now</a><a class="btn btn-line" href="contact.html">Get directions</a></div>
    </div>
    <div class="arch">${img('emergency', 'A smiling member of the Chanse team at the desk', 1125, 723)}</div>
  </div>
</section>`;

const sosStrip = `<section class="strip dark" aria-label="Emergency"><div class="wrap">${picture('ambulance')}<div><h2>24/7 emergency care</h2><p>Don’t wait for an appointment. Call us, or come straight in.</p></div><a class="tel" href="tel:+256759130250">0759 130 250</a><a class="btn btn-white" href="tel:+256759130250">${icon('phone')} Call now</a></div></section>`;

const featured = [
  ['physician', 'Physician', 'adult', 'A Chanse physician with a stethoscope', 'Comprehensive medical care for a wide range of health concerns, focusing on diagnosis, treatment and prevention.', ['General health check-ups', 'Hypertension and diabetic care', 'Preventive care and lifestyle advice'], 'Physician'],
  ['laboratory', 'Laboratory', 'lab', 'A lab technician preparing a sample', 'Examination of body fluids, tissues and organs to detect disease and monitor your health.', ['Blood tests', 'Liver function tests', 'Urine and stool tests'], 'Laboratory tests'],
  ['pediatrics', 'Pediatrics', 'child', 'The clinic’s pediatrician', 'Specialized care for children, from newborns to adolescents, focusing on growth and development.', ['Vaccinations', 'Growth and development monitoring', 'Nutrition and feeding guidance'], 'Pediatric care'],
];
const cards = book => `<div class="cards slide" role="group" aria-label="Featured services" tabindex="0">${featured.map(([id, name, photo, alt, text, items, service]) => `<article class="card" id="${id}"><figure>${img(photo, alt, 1000, 1100)}</figure><span class="badge">${picture({ physician: 'stethoscope', laboratory: 'microscope', pediatrics: 'baby' }[id])}</span><h3>${name}</h3><p>${text}</p>${ticks(items)}${book ? `<a class="link" href="contact.html" data-book="${service}">Book this service ${go}</a>` : `<a class="link" href="services.html#${id}">Learn more ${go}</a>`}</article>`).join('')}</div>`;

// Doorways into the clinic. The open one is wide and says what happens there.
const rooms = [
  ['storefront', 1400, 1050, 'The front of Chanse Clinic', '52% 50%', 'pin', 'The clinic', 'On Kampala–Entebbe Road in Namulanda. The door is open day and night.'],
  ['reception-wide', 1900, 1268, 'A team member at the reception desk', '48% 50%', 'phone', 'Reception', 'Your first stop. We take your details and guide you to the right person.'],
  ['sample', 900, 1260, 'A blood sample being prepared for testing', '40% 62%', 'microscope', 'Laboratory', 'Samples are taken and tested here, in the same building.'],
  ['hero-care', 1900, 1268, 'A nurse caring for a patient in bed', '74% 50%', 'care', 'Patient care', 'Our nurses stay close by, through your treatment and after it.'],
  ['pharmacy', 1000, 1100, 'A team member in the pharmacy', '50% 24%', 'capsule', 'Pharmacy', 'Collect your medicine before you go home.'],
];
const doorways = `<section class="section wrap inside" aria-labelledby="inside"><div class="head split"><h2 id="inside">Take a look <span class="grad">inside</span></h2><p class="lead">Five doors, one building. See where you’ll go when you visit us.</p></div>
<ul class="doors slide" tabindex="0" aria-label="Rooms in the clinic">${rooms.map(([photo, w, h, alt, position, art, name, text], i) => `<li${i === 1 ? ' class="open"' : ''}><figure>${img(photo, alt, w, h, `style="object-position:${position}" loading="lazy"`)}</figure><div class="door-text"><span class="door-icon">${picture(art)}</span><div><h3>${name}</h3><p>${text}</p></div></div><button type="button" aria-label="Open ${name.replace('The', 'the')}" aria-pressed="${i === 1}"></button></li>`).join('')}</ul></section>`;

const quotes = [
  ['Ronny Adams', 'The care I received at Chanse Clinic was exceptional. The doctors and staff were professional, caring, and made me feel like family throughout my treatment journey.'],
  ['Kamugisha Collin', 'The personalized care approach exceeded my expectations, and I’m grateful for the comprehensive support throughout my journey.'],
  ['Mukasa Godfrey', 'They made my children feel comfortable and explained everything clearly. Their gentle approach and medical expertise give me complete confidence in their care.'],
  ['David Okello', 'When I needed emergency care, Chanse Clinic was there immediately. The response time and quality of care were outstanding.'],
  ['Lisa Marinya', 'My maternity experience at Chanse Clinic was beautiful. The staff was supportive, caring, and made my pregnancy journey memorable and safe.'],
  ['Robert Mugabe', 'I appreciate their attention to detail and follow-up care. They truly understand the importance of preventive healthcare.'],
];

const slides = [
  ['hero-waiting', 1900, 1357, 'Two smiling women in the waiting area, one in Chanse uniform', '50% 40%', 'Your <span class="grad">neighborhood</span> health partner', 'Friendly and professional medical services, dedicated to our local community, day and night.'],
  ['hero-team', 1700, 1333, 'Five members of the Chanse team at reception', '45% 50%', 'Expert <span class="grad">medical</span> professionals', 'Experienced doctors, nurses and lab staff, dedicated to your well-being.'],
  ['hero-care', 1900, 1268, 'A Chanse nurse caring for a patient in bed', '72% 50%', 'Nurturing your <span class="grad">well-being</span>', 'Supporting your health journey with preventive care and personal attention.'],
];

const home = `<section class="hero dark" data-rotator aria-label="Welcome"><div class="wrap">
  <div class="hero-text">
    <div class="stack">${slides.map(([, , , , , title, text], i) => { const tag = i ? 'h2' : 'h1'; return `<div${i ? '' : ' class="on"'}><${tag}>${title}</${tag}><p>${text}</p></div>`; }).join('')}</div>
    <div class="actions"><button class="btn btn-white" type="button" data-book>Book Appointment ${go}</button><a class="btn btn-line" href="services.html">Our services</a></div>
    <div class="dots">${slides.map((_, i) => `<button type="button" data-go aria-label="Slide ${i + 1}" aria-current="${!i}"></button>`).join('')}<button type="button" data-pause aria-label="Pause slides">${icon('pause')}</button></div>
  </div>
  <div class="arch"><i class="halo" aria-hidden="true"></i><div class="chip chip-open"><span class="glass"></span>${picture('clock')}<span><b>Open now</b><span data-clock>24 hours a day</span></span></div><div class="chip chip-care"><span class="glass"></span>${picture('cardio')}<span><b>24/7</b>Emergency care</span></div><div class="stack">${slides.map(([name, w, h, alt, position], i) => img(name, alt, w, h, `style="object-position:${position}" ${i ? 'loading="lazy"' : 'class="on" fetchpriority="high"'}`)).join('')}</div></div>
</div></section>
<form class="quick wrap" aria-label="Quick booking">
  <label>What do you need?<select id="q-service" name="service">${options}</select></label>
  <label>Which day?<input id="q-date" name="date" type="date"></label>
  <label>What time?<select id="q-time" name="time">${times}</select></label>
  <button class="btn btn-main">Continue ${go}</button>
</form>
<section class="section wrap welcome">
  <div>
    <h2>Most trusted partner for <span class="grad">your health</span></h2>
    <p class="lead">Experience healthcare with expert medical professionals who know you by name. We bring comprehensive services, modern equipment and compassionate care together under one roof in Namulanda.</p>
    <div class="actions"><button class="btn btn-main" type="button" data-book>Book Appointment ${go}</button><a class="btn btn-line" href="about.html">About the clinic</a></div>
    <div class="stats">${stat('24/7', 'Emergency care')}${stat('5+', 'Expert doctors')}${stat('1k+', 'Happy patients')}</div>
  </div>
  <div class="arch">${img('doctor-desk', 'Dr. Kevin Nandawula working at a laptop', 1100, 1247)}<div class="float">${picture('stethoscope')}<span><b>Expert doctors</b>Available 24/7</span></div></div>
</section>
<section class="section plus"><div class="wrap bento">
  <div class="bento-head"><h2>Excellence in <span class="grad">healthcare</span></h2><p class="lead">We are committed to the highest quality of care, with a focus on your comfort from the moment you walk in.</p></div>
  <figure>${img('analyser', 'A Chanse lab technician working with an analyser', 900, 1260)}<figcaption class="chip"><span class="glass"></span>${picture('microscope')}<span><b>On-site laboratory</b>Tests done here</span></figcaption></figure>
  ${[['shield', 'Trusted facility', 'Care delivered with skill, honesty and integrity.'], ['baby', 'Pediatrics', 'Compassionate care from newborns to adolescents: growth, development and wellness.'], ['cardio', 'Advanced technology', 'Modern medical equipment and a fully equipped laboratory on site.'], ['care', 'Patient-centered care', 'Personal treatment plans, explained clearly and kindly.']].map(([name, title, text]) => `<article class="tile">${picture(name)}<h3>${title}</h3><p>${text}</p></article>`).join('')}
</div></section>
<section class="section wrap" id="services">
  <div class="head split"><h2>Comprehensive <span class="grad">healthcare</span> solutions</h2><p class="lead">A wide range of medical services, so you and your family receive the best possible care in one place.</p></div>
  ${cards(false)}
  <div class="more">${[['maternity', 'Maternity', 'pram'], ['immunization', 'Immunization', 'syringe'], ['gynecology', 'Gynecology', 'bloom'], ['ecg', 'ECG &amp; ECHO', 'cardio']].map(([id, name, art]) => `<a href="services.html#${id}">${picture(art)}<span>${name}</span>${icon('arrow-up-right')}</a>`).join('')}</div>
</section>
${doorways}
<section class="section voices" data-rotator aria-label="Patient stories"><div class="wrap">
  <div class="arch">${img('nurses', 'Three smiling Chanse nurses in uniform', 1080, 771)}</div>
  <div class="quote"><h2>What our <span class="grad">patients say</span></h2><div class="stack">${quotes.map(([, text], i) => `<blockquote${i ? '' : ' class="on"'}>“${text}”</blockquote>`).join('')}</div></div>
  <ul>${quotes.map(([name], i) => `<li><button type="button" data-go aria-current="${!i}">${name}</button></li>`).join('')}</ul>
</div></section>
${sos}
<section class="section wrap">
  <div class="head split"><h2>Chanse <span class="grad">updates</span></h2><p class="lead">The latest from the clinic: new services, new equipment and health programs for your family.</p></div>
  <div class="news">
    <article><figure>${img('ecg', 'The clinic’s ECG machine', 1200, 900)}</figure><div><time datetime="2025-04-05">April 5, 2025</time><h3>Cardiology services at Chanse Clinic</h3><p>Expert heart care, including ECG, ECHO, hypertension management and personalized treatment plans.</p></div></article>
    <div>
      <article><figure>${img('immunisation', 'A patient receiving a vaccination', 1100, 733)}</figure><div><time datetime="2025-04-10">April 10, 2025</time><h3>Children’s immunization</h3><p>The latest on our immunization program and safety protocols.</p></div></article>
      <article><figure>${img('room', 'An examination room at the clinic', 1100, 1100)}</figure><div><time datetime="2025-04-15">April 15, 2025</time><h3>New care unit opening</h3><p>We’re expanding our cardiac care facilities with new equipment and staff.</p></div></article>
    </div>
  </div>
</section>`;

const about = `${top('About <span class="grad">Chanse Clinic</span>', 'We are a Christ-centered clinic providing physician consultations, gynecology and children’s care with compassion and integrity since 2019.', img('hero-team', 'Five members of the Chanse team at reception', 1700, 1333, ''), stat('2019', 'Year founded') + stat('5+', 'Expert doctors') + stat('1k+', 'Happy patients'))}
<section class="section wrap story"><div><h2>Our <span class="grad">story</span></h2><p>Founded in 2019, Chanse Physician &amp; Children’s Clinic began with a vision to provide accessible, affordable and high-quality healthcare to our community. What started as a small medical facility has grown into a specialized clinic serving thousands of patients annually.</p><p>Today, we continue to expand our services and facilities while maintaining our commitment to excellence in patient care, integrity and research.</p></div>
<figure>${img('storefront', 'The front of Chanse Clinic in Namulanda', 1400, 1050, '')}<div class="float">${picture('clock')}<span><b>Open 24 hours</b>Monday to Sunday</span></div></figure></section>
<section class="section plus"><div class="wrap values">
  <div class="mission"><h2>Our <span class="grad">mission</span></h2><p>To provide timely and high-quality medical services at an affordable cost, to contribute to overall well-being and a reduction of morbidity and mortality in Uganda.</p></div>
  <div><h3>${picture('vision')} Vision</h3><p>To be a leading provider of accessible, high-quality healthcare in Uganda, recognized for significantly improving community well-being.</p></div>
  <div><h3>${picture('shield')} Integrity</h3><p>We uphold the highest standards of integrity and ethical practice in all our interactions.</p></div>
</div></section>
<section class="section wrap"><div class="head"><h2>Our <span class="grad">journey</span></h2></div>
<div class="journey"><svg viewBox="0 0 1240 190" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="path"><stop stop-color="#0f9d58"/><stop offset="1" stop-color="#1f5eea"/></linearGradient></defs><path d="M10 114C160 66 250 50 330 50S560 26 650 50 860 86 970 114 1160 160 1240 180" stroke="url(#path)" stroke-opacity=".45" vector-effect="non-scaling-stroke"/></svg>
<ol>${[['2019', 'Foundation', 'The clinic was established with a vision to provide quality healthcare.'], ['2022', 'Expansion', 'New departments and medical equipment to serve more patients.'], ['2024', 'Digital transformation', 'Digital healthcare systems for better patient care.'], ['2025', 'Theatre', 'A theatre established for advanced surgical procedures.']].map(([year, title, text]) => `<li><b>${year}</b><h3>${title}</h3><p>${text}</p></li>`).join('')}</ol></div></section>
${sosStrip}`;

const rows = [
  ['general', 'General medicine', 'pharmacy', 'A Chanse team member in the pharmacy', 1000, 1100, 'Everyday medical care, including the diagnosis and treatment of various conditions.', ['Consultation', 'Diagnosis', 'Treatment'], 'General consultation'],
  ['maternity', 'Maternity', 'maternity', 'A pregnant woman in a bright patterned dress', 1200, 1100, 'Specialized care for pregnant women and their babies.', ['Pregnancy', 'Childbirth', 'Postpartum care'], 'Prenatal care'],
  ['immunization', 'Immunization', 'immunisation', 'A patient receiving a vaccination', 1100, 733, 'Vaccination services to protect your family against infectious diseases.', ['Newborns', 'Children', 'Adults'], 'Vaccination'],
  ['gynecology', 'Gynecology', 'gynaecology', 'A doctor holding an anatomical model', 1100, 733, 'Specialized care for women’s reproductive health.', ['Gynecological exams', 'Treatment', 'Family planning'], 'Gynecology'],
  ['ecg', 'ECG &amp; ECHO', 'ecg', 'The clinic’s ECG machine', 1200, 900, 'Heart care with modern equipment, and a plan that fits you.', ['ECG', 'ECHO', 'Hypertension management'], 'ECG &amp; ECHO'],
];
const servicesPage = `${top('Our <span class="grad">medical services</span>', 'Comprehensive healthcare services delivered with expertise and compassion.', img('hero-care', 'A Chanse nurse caring for a patient in bed', 1900, 1268, 'style="object-position:72% 50%"'))}
<section class="section wrap"><div class="head split"><h2>Our <span class="grad">featured services</span></h2><p class="lead">Discover a comprehensive range of medical services designed to meet your healthcare needs.</p></div>${cards(true)}</section>
<section class="section wrap" style="padding-top:0"><div class="head"><h2>More <span class="grad">services</span></h2></div><div class="rows">${rows.map(([id, name, photo, alt, w, h, text, items, service]) => `<article id="${id}">${img(photo, alt, w, h)}<div>${picture({ general: 'capsule', maternity: 'pram', immunization: 'syringe', gynecology: 'bloom', ecg: 'cardio' }[id])}<h3>${name}</h3><p>${text}</p></div>${ticks(items)}<a class="link" href="contact.html" data-book="${service}" aria-label="Book ${name}">Book ${go}</a></article>`).join('')}</div></section>
${sosStrip}`;

const people = [['nakibinge', 'Dr. Nakibinge Elvis', 'General doctor', 640, 760], ['angella', 'Angella Namuyomba', 'Midwife'], ['amina', 'Amina Sinyooma', 'Nurse'], ['cookey', 'Cookey Jewel Pearl', 'Nurse'], ['tibitondwa', 'Tibitondwa Tabisa', 'Nurse'], ['ayinembabazi', 'Ayinembabazi Catherine', 'Lab technician'], ['najjemba', 'Najjemba Aisha Sasha', 'Lab technician'], ['muhumuza', 'Muhumuza Desire Fred', 'Lab technician'], ['gloria', 'Gloria Nassuna', 'Receptionist'], ['nabukenya', 'Nabukenya Joanita', 'Accountant'], ['otim', 'Otim Moses', 'Askari']];
const doctors = `${top('Meet our <span class="grad">doctors</span>', 'Our team of experienced medical professionals is dedicated to providing the best healthcare for you and your family.', `<div class="trio">${img('t-angella', 'Angella, a midwife', 480, 520, '')}${img('doctor-desk', 'Dr. Kevin Nandawula at work', 1100, 1247, '')}${img('t-muhumuza', 'Desire, a lab technician, at a microscope', 480, 520, '')}</div>`)}
<section class="section wrap"><div class="head"><h2>Our <span class="grad">specialists</span></h2></div><div class="leads slide" role="group" aria-label="Specialists" tabindex="0">${[['nsereko', 'Dr. Christopher Nsereko', 'Physician'], ['nandawula', 'Dr. Kevin Nandawula', 'General doctor'], ['katongole', 'Dr. Katongole Ben', 'Pediatrician']].map(([photo, name, role]) => `<article><div class="arch">${img(`t-${photo}`, name, 640, 760, '')}</div><h3>${name}</h3><p>${role}</p></article>`).join('')}</div></section>
<section class="section" style="background:var(--mist)"><div class="wrap"><div class="head"><h2>More <span class="grad">staff members</span></h2></div><div class="people">${people.map(([photo, name, role, w = 480, h = 520]) => `<article>${img(`t-${photo}`, name, w, h)}<h3>${name}</h3><p>${role}</p></article>`).join('')}<article class="invite">${picture('care')}<h3>Not sure who to see?</h3><p>Tell us what’s wrong and we’ll guide you.</p><button class="btn btn-main" type="button" data-book>Book a visit</button></article></div></div></section>
${sosStrip}`;

const contact = `${top('Get in <span class="grad">touch</span>', 'We’re here to help. Contact us with any questions, or to schedule an appointment.', img('reception', 'A smiling receptionist at the Chanse Clinic desk', 1100, 1400, 'style="object-position:50% 18%"'))}
<section class="section wrap reach"><div><h2>Talk to us, <span class="grad">any hour</span></h2><dl>
  <div><dt>${picture('phone')}Phone</dt><dd><a href="tel:+256759130250">0759 130 250</a><br><a href="tel:+256703768955">0703 768 955</a></dd></div>
  <div><dt>${picture('pin')}Address</dt><dd>Kampala–Entebbe Road, Namulanda, next to Kisubi Schools</dd></div>
  <div><dt>${picture('clock')}Working hours</dt><dd>Monday to Sunday, 24 hours</dd></div>
  <div><dt>${picture('mail')}Email</dt><dd><a href="mailto:chansehospitals@gmail.com">chansehospitals@gmail.com</a></dd></div>
</dl></div>
<div class="panel"><form data-sends novalidate><h3 style="margin-bottom:24px;font-size:1.75rem">Send us a message</h3><div class="fields">
  ${field('c-first', 'First name', '<input name="first" autocomplete="given-name" required data-empty="Please add your first name.">')}${field('c-last', 'Last name', '<input name="last" autocomplete="family-name" required data-empty="Please add your last name.">')}
  ${field('c-email', 'Email address <small>(optional)</small>', '<input name="email" type="email" autocomplete="email" data-problem="Please check this email address.">')}${field('c-phone', 'Phone number', phoneInput)}
  ${field('c-message', 'Message', '<textarea name="message" rows="5" required data-empty="Please write your message."></textarea>', 'full')}</div><button class="btn btn-main">Send message ${go}</button></form>
  <div class="sent" hidden><span class="disc">${icon('check')}</span><h3 tabindex="-1">Thank you for your message.</h3><p>We’ll get back to you as soon as we can.</p></div></div></section>
<section class="map" aria-label="Map" style="margin-bottom:12px"><iframe title="Map to Chanse Clinic" loading="lazy" referrerpolicy="no-referrer" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3989.8037829358536!2d32.54382857507038!3d0.15466949984382872!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xa402688c78fa48cf%3A0x8208d3af97c16221!2sCHANSE%20PHYSICIAN%20AND%20CHILDREN&#39;S%20CLINIC!5e0!3m2!1sen!2sug!4v1750792611951!5m2!1sen!2sug"></iframe>
<div class="panel"><h2 style="font-size:1.75rem">Find us on the map</h2><p>On the main road in Namulanda, with ample parking for our patients.</p><a class="btn btn-main" href="https://maps.app.goo.gl/9ygGopYiGL4zXpTZ7">${icon('navigation')} Get directions</a></div></section>`;

for (const [file, title, body] of [['index', 'Most trusted partner for your health', home], ['about', 'About us', about], ['services', 'Medical services', servicesPage], ['doctors', 'Our doctors', doctors], ['contact', 'Contact', contact]]) {
  writeFileSync(new URL(`${file}.html`, import.meta.url), layout(file, title, body));
}
