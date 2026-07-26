document.querySelectorAll('.toggle-password').forEach((btn) => {
  btn.addEventListener('click', () => {
    const input = document.getElementById(btn.dataset.target);
    if (!input) return;
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.innerHTML = isHidden ? ICONS.eyeOff : ICONS.eye;
  });
});

const passwordInput = document.getElementById('password');
const confirmInput = document.getElementById('confirm_password');
const rulesList = document.getElementById('password-rules');
const confirmHint = document.getElementById('confirm-hint');

if (passwordInput && rulesList) {
  const checkRules = () => {
    const value = passwordInput.value;
    const rules = {
      length: value.length >= 8,
      upper: /[A-Z]/.test(value),
      number: /[0-9]/.test(value),
      symbol: /[^A-Za-z0-9]/.test(value),
    };

    rulesList.querySelectorAll('li').forEach((li) => {
      const rule = li.dataset.rule;
      li.classList.toggle('valid', !!rules[rule]);
    });
  };

  passwordInput.addEventListener('input', checkRules);
  checkRules();
}

if (confirmInput && confirmHint && passwordInput) {
  const checkMatch = () => {
    if (confirmInput.value === '') {
      confirmHint.textContent = '';
      confirmHint.className = 'field-hint';
      return;
    }
    const match = confirmInput.value === passwordInput.value;
    confirmHint.textContent = match ? '✓ Password cocok' : '✕ Password belum sama';
    confirmHint.className = 'field-hint ' + (match ? 'valid' : 'invalid');
  };

  confirmInput.addEventListener('input', checkMatch);
  passwordInput.addEventListener('input', checkMatch);
}
