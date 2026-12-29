/** Shows one message under a field, or clears it. */
export function showProblem(input, message) {
  const field = input.closest('.field');
  field.querySelector('.bad')?.remove();
  input.setAttribute('aria-invalid', Boolean(message));
  input.removeAttribute('aria-describedby');
  if (!message) return;
  const note = Object.assign(document.createElement('span'), { className: 'bad', id: `${input.id}-problem`, textContent: message });
  field.append(note);
  input.setAttribute('aria-describedby', note.id);
}

export function check(input) {
  const { validity, dataset } = input;
  const missing = validity.valueMissing || (input.required && !input.value.trim());
  const message = missing ? dataset.empty ?? 'Please fill this in.' : validity.valid ? '' : dataset.problem ?? input.validationMessage;
  showProblem(input, message);
  return !message;
}

/** Clears a message while the answer is being corrected. Waiting until the field is left would move the button away from under a click. */
export function clearWhenFixed(input) {
  if (input.getAttribute('aria-invalid') === 'true' && input.validity.valid && input.value.trim()) showProblem(input, '');
}
