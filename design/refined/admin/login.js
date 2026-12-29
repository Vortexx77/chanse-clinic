const form = document.querySelector('form');
const secret = form.elements.password;
const reveal = form.querySelector('.secret button');
const fields = [form.elements.email, secret];

reveal.addEventListener('click', () => {
  const shown = secret.type === 'password';
  secret.type = shown ? 'text' : 'password';
  reveal.setAttribute('aria-pressed', shown);
  reveal.querySelector('use').setAttribute('href', shown ? '#i-eye-off' : '#i-eye');
});

function check(input) {
  const message = input.validity.valueMissing ? input.dataset.empty : input.validity.valid ? '' : input.dataset.problem;
  const field = input.closest('.field');
  field.querySelector('.bad')?.remove();
  input.setAttribute('aria-invalid', Boolean(message));
  input.removeAttribute('aria-describedby');
  if (message) {
    field.append(Object.assign(document.createElement('span'), { className: 'bad', id: `${input.id}-problem`, textContent: message }));
    input.setAttribute('aria-describedby', `${input.id}-problem`);
  }
  return !message;
}
fields.forEach(input => input.addEventListener('change', () => check(input)));
form.addEventListener('submit', event => {
  event.preventDefault();
  const wrong = fields.filter(input => !check(input));
  if (wrong.length) return wrong[0].focus();
  location.href = 'index.html';
});
