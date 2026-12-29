// Writes the admin preview pages: node build-admin.mjs <folder with lucide icons>
import { readFileSync, writeFileSync } from 'node:fs';
import { art, gradients, picture } from './icons.mjs';

const read = name => readFileSync(`${process.argv[2]}/${name}.svg`, 'utf8').replace(/^[\s\S]*?<svg[^>]*>/, '').replace('</svg>', '').replace(/\s*\n\s*/g, '');
const names = 'sun calendar-check users-round stethoscope key-round phone message-circle check x search arrow-right arrow-up arrow-down external-link log-out plus pencil eye eye-off trash-2 undo-2 chevron-right image-up ellipsis rotate-ccw move'.split(' ');
const sprite = names.map(name => `<symbol id="i-${name}" viewBox="0 0 24 24">${read(name)}</symbol>`).join('');
const icon = name => `<svg class="icon" aria-hidden="true"><use href="#i-${name}"/></svg>`;
const arcs = '<svg class="arcs" viewBox="0 0 400 300" aria-hidden="true">' + [190, 158, 126, 94, 62].map((r, i) => `<path d="M${200 - r} 300V${r + 8 + i * 30}a${r} ${r} 0 0 1 ${2 * r} 0V300" stroke="${i % 2 ? '#8cc4ff' : '#6be3a2'}"/>`).join('') + '</svg>';

const pages = [['index', 'Today', 'sun'], ['requests', 'Requests', 'calendar-check'], ['team', 'Team', 'users-round'], ['services', 'Services', 'stethoscope'], ['accounts', 'Accounts', 'key-round']];
const themeButton = '<button class="theme" type="button" aria-label="Dark mode" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><mask id="moon"><path fill="#fff" d="M0 0h24v24H0z"/><circle class="bite" cx="26" cy="-2" r="7"/></mask><circle class="body" cx="12" cy="12" r="5" mask="url(#moon)"/><path class="rays" d="M12 1.800v2.400M12 19.800v2.400M1.800 12h2.400M19.800 12h2.400M4.800 4.800l1.700 1.700M17.500 17.500l1.700 1.700M4.800 19.200l1.700-1.700M17.500 6.500l1.700-1.700"/></svg></button>';

const head = (title, scripts) => `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<title>${title} | Chanse Clinic admin</title>
<meta name="theme-color" content="#0c2f7e">
<script>
(() => {
  let theme = null;
  try { theme = localStorage.getItem('theme'); } catch {}
  document.documentElement.dataset.theme = theme ?? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
})();
</script>
<link rel="icon" href="../img/logo.webp">
<link rel="preload" href="../fonts/poppins-latin-600-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="../tokens.css">
<link rel="stylesheet" href="../icons.css">
<link rel="stylesheet" href="admin.css">
${scripts.map(src => `<script src="${src}" defer></script>`).join('\n')}
</head>`;
const defs = `<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>${gradients}<linearGradient id="sweep" gradientUnits="userSpaceOnUse" x1="30" y1="0" x2="370" y2="0"><stop stop-color="#17a866"/><stop offset=".55" stop-color="#1c86c8"/><stop offset="1" stop-color="#1f5eea"/></linearGradient></defs>${sprite}</svg>`;
const links = file => pages.map(([name, label, symbol]) => `<li><a href="${name}.html"${name === file ? ' aria-current="page"' : ''}>${icon(symbol)}<span>${label}</span>${name === 'requests' ? '<b class="count" data-waiting hidden></b>' : ''}</a></li>`).join('');

const shell = (file, title, body) => `${head(title, ['../theme.js', 'sample.js', 'admin.js'])}
<body data-page="${file}">
${defs}
<template id="pictures">${Object.keys(art).map(name => `<i data-name="${name}">${picture(name)}</i>`).join('')}</template>
<a class="skip" href="#main">Skip to content</a>
<aside class="side">
  ${arcs}
  <a class="brand" href="index.html"><img src="../img/logo.webp" alt="" width="380" height="303"><span><b>Chanse</b><span>Clinic admin</span></span></a>
  <nav aria-label="Admin"><ul>${links(file)}</ul></nav>
  <div class="side-foot">
    <a class="side-link" href="../index.html" target="_blank" rel="noopener">${icon('external-link')}View website</a>
    <div class="me"><span class="face">AN</span><span><b>Administrator</b><span>Preview</span></span><a href="login.html" aria-label="Sign out">${icon('log-out')}</a></div>
  </div>
</aside>
<div class="page">
  <header class="bar">
    <a class="brand small" href="index.html" aria-label="Today"><img src="../img/logo.webp" alt="" width="380" height="303"></a>
    <p class="now"><b data-day></b><span data-time></span></p>
    <button class="sample" type="button" data-reset aria-label="Sample data. Reset">${icon('rotate-ccw')}<span>Sample data. Reset</span></button>
    ${themeButton}
    <a class="round only-small" href="login.html" aria-label="Sign out">${icon('log-out')}</a>
  </header>
  <main id="main" tabindex="-1">
${body}
  </main>
</div>
<nav class="dock" aria-label="Admin sections"><span class="glass"></span><ul>${links(file)}</ul></nav>
<dialog class="drawer" aria-labelledby="drawer-title"></dialog>
<div class="toast" role="status" aria-live="polite"></div>
</body>
</html>
`;

const today = `<h1 data-greeting>Today</h1>
<div class="today">
  <section class="calls" aria-label="Patients waiting for a call"></section>
  <section class="panel day" aria-label="Visits"></section>
</div>`;

const requests = `<div class="title"><h1>Visit <span class="grad">requests</span></h1></div>
<div class="tools">
  <div class="tabs" role="group" aria-label="Status"></div>
  <label class="find">${icon('search')}<input type="search" placeholder="Name or phone" aria-label="Search by name or phone number"></label>
  <label class="pick"><span class="hide">Visit day</span><select data-when><option value="">Any day</option><option value="today">Today</option><option value="week">Next 7 days</option><option value="past">Past days</option></select></label>
</div>
<section class="panel list" aria-label="Requests"></section>`;

const arrange = `<button class="btn btn-quiet" type="button" data-arrange aria-pressed="false">${icon('move')}<span>Arrange</span></button>`;
const team = `<div class="title"><h1>The <span class="grad">team</span></h1><div class="actions">${arrange}<button class="btn btn-main" type="button" data-new>${icon('plus')}Add person</button></div></div>
<div class="groups"></div>`;
const services = `<div class="title"><h1>Clinic <span class="grad">services</span></h1><div class="actions">${arrange}<button class="btn btn-main" type="button" data-new>${icon('plus')}Add service</button></div></div>
<div class="offers"></div>`;
const accounts = `<div class="title"><h1>Staff <span class="grad">accounts</span></h1><div class="actions"><button class="btn btn-main" type="button" data-new>${icon('plus')}Add account</button></div></div>
<div class="panel people"></div>
<div class="roles"><div>${picture('stethoscope')}<div><h2>Front desk</h2><p>Calls patients, confirms visits, and keeps the team and services up to date.</p></div></div><div>${picture('shield')}<div><h2>Administrator</h2><p>Everything the front desk can do, plus accounts and deleting records for good.</p></div></div></div>`;

const login = `${head('Sign in', ['../theme.js', 'login.js'])}
<body class="login">
${defs}
<main>
  <div class="login-top"><a class="brand" href="../index.html"><img src="../img/logo.webp" alt="" width="380" height="303"><span><b>Chanse</b><span>Physician &amp; Children’s Clinic</span></span></a>${themeButton}</div>
  <form novalidate>
    <h1>Welcome <span class="grad">back</span></h1>
    <p>Sign in to see who is waiting for a call.</p>
    <label class="field" for="email">Email<input id="email" name="email" type="email" autocomplete="username" required data-empty="Please enter your email." data-problem="Please check this email address."></label>
    <div class="field"><label for="password">Password</label><div class="secret"><input id="password" name="password" type="password" autocomplete="current-password" required data-empty="Please enter your password."><button type="button" aria-label="Show password" aria-pressed="false">${icon('eye')}</button></div></div>
    <label class="tick"><input type="checkbox" name="remember"><span>Keep me signed in on this computer</span></label>
    <button class="btn btn-main">Sign in ${icon('arrow-right')}</button>
    <p class="hint">Forgot your password? Ask an administrator to set a new one.</p>
    <p class="hint">This is a design preview. Any email and password will open it.</p>
  </form>
</main>
<div class="scene" aria-hidden="true">
  ${arcs}
  <div class="doorways"><span class="door tint">${picture('cardio')}</span><span class="door tall"><img src="../img/reception.webp" alt="" width="1100" height="1400"></span><span class="door"><img src="../img/hero-care.webp" alt="" width="1900" height="1268"></span></div>
</div>
</body>
</html>
`;

for (const [file, title, body] of [['index', 'Today', today], ['requests', 'Visit requests', requests], ['team', 'Team', team], ['services', 'Services', services], ['accounts', 'Accounts', accounts]]) {
  writeFileSync(new URL(`admin/${file}.html`, import.meta.url), shell(file, title, body));
}
writeFileSync(new URL('admin/login.html', import.meta.url), login);
