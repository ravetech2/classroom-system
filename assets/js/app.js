// Small interface enhancements (no framework required).
document.addEventListener('click', function (event) {
  const toggle = event.target.closest('[data-toggle-password]');
  if (!toggle) return;
  const field = document.getElementById(toggle.dataset.togglePassword);
  if (!field) return;
  const visible = field.type === 'password';
  field.type = visible ? 'text' : 'password';
  toggle.textContent = visible ? 'Hide' : 'Show';
});
