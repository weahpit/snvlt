// Module à raccorder au point d'entrée JavaScript approuvé de votre déploiement.
// Aucun mot de passe n'est stocké, journalisé ou envoyé par ce module.
export function passwordScore(password) {
  if (Array.from(password).length < 8) return 0;
  let score = 1;
  if (Array.from(password).length >= 12) score++;
  if (/[A-Z]/.test(password) && /[a-z]/.test(password)) score++;
  if (/\d/.test(password) && /[^a-zA-Z0-9]/.test(password)) score++;
  return score;
}
export function attachPasswordStrength(root) {
  root.querySelectorAll('input[data-password-strength]').forEach(input => {
    if (input.dataset.strengthBound) return;
    input.dataset.strengthBound = '1';
    const parent = input.closest('label') || input.parentElement;
    const scope = input.closest('form') || parent;
    const meter = parent.querySelector('meter') || scope.querySelector('meter');
    const message = parent.querySelector('.password-strength-message') || scope.querySelector('.password-strength-message');
    const update = () => {
      const score = passwordScore(input.value);
      if (meter) { meter.value = score; meter.setAttribute('aria-valuenow', String(score)); }
      if (message) message.textContent = ['Trop court (8 caractères minimum)', 'Faible', 'Moyen', 'Bon', 'Fort'][score];
    };
    input.addEventListener('input', update);
    update();
  });
}
