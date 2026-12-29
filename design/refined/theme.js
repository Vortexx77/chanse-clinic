document.documentElement.classList.add('js');

const themeSwitch = document.querySelector('.theme');
const deviceTheme = matchMedia('(prefers-color-scheme: dark)');
const savedTheme = () => { try { return localStorage.getItem('theme'); } catch { return null; } };

function setTheme(theme) {
  document.documentElement.dataset.theme = theme;
  themeSwitch.setAttribute('aria-pressed', theme === 'dark');
  document.querySelector('meta[name=theme-color]').content = theme === 'dark' ? '#071126' : '#0c2f7e';
  document.dispatchEvent(new Event('themechange'));
}
setTheme(document.documentElement.dataset.theme);

themeSwitch.addEventListener('click', () => {
  const root = document.documentElement;
  const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
  // Private browsing can refuse storage. The switch still works for this page.
  try { localStorage.setItem('theme', theme); } catch {}
  if (!document.startViewTransition || matchMedia('(prefers-reduced-motion: reduce)').matches) return setTheme(theme);
  const { left, top, width, height } = themeSwitch.getBoundingClientRect();
  root.style.setProperty('--at', `${left + width / 2}px ${top + height / 2}px`);
  root.classList.add('switching');
  document.startViewTransition(() => setTheme(theme)).finished.finally(() => root.classList.remove('switching'));
});
deviceTheme.addEventListener('change', () => savedTheme() ?? setTheme(deviceTheme.matches ? 'dark' : 'light'));
addEventListener('storage', event => { if (event.key === 'theme' && event.newValue) setTheme(event.newValue); });
