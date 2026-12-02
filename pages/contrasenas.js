document.querySelectorAll('[data-password-toggle]').forEach(button => {
  const password = document.getElementById(button.getAttribute('aria-controls'));
  if (!password) return;

  button.hidden = false;
  button.addEventListener('click', () => {
    const show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    button.textContent = show ? 'Ocultar' : 'Mostrar';
  });
});
