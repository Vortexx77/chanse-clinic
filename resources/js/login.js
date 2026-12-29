import './theme.js';
import { check, clearWhenFixed } from './fields.js';

const form = document.querySelector('form');
const { email, password } = form.elements;
const reveal = form.querySelector('.secret button');

form.noValidate = true;
reveal.addEventListener('click', () => {
  const shown = password.type === 'password';
  password.type = shown ? 'text' : 'password';
  reveal.setAttribute('aria-pressed', shown);
  reveal.querySelector('use').setAttribute('href', shown ? '#i-eye-off' : '#i-eye');
});

for (const input of [email, password]) {
  input.addEventListener('input', () => clearWhenFixed(input));
  input.addEventListener('change', () => check(input));
}
form.addEventListener('submit', event => {
  const wrong = [email, password].filter(input => !check(input));
  if (!wrong.length) return;
  event.preventDefault();
  wrong[0].focus();
});
