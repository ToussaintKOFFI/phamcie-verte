(() => {
  const inputs = Array.from(document.querySelectorAll('[data-otp-digit]'));
  if (inputs.length !== 6) return;

  const focusInput = (index) => inputs[Math.max(0, Math.min(inputs.length - 1, index))]?.focus();

  inputs.forEach((input, index) => {
    input.addEventListener('input', () => {
      const chiffres = input.value.replace(/\D/g, '');
      if (chiffres.length > 1) {
        chiffres.slice(0, inputs.length - index).split('').forEach((chiffre, decalage) => {
          inputs[index + decalage].value = chiffre;
        });
        focusInput(Math.min(index + chiffres.length, inputs.length - 1));
        return;
      }
      input.value = chiffres;
      if (chiffres) focusInput(index + 1);
    });

    input.addEventListener('keydown', (event) => {
      if (event.key === 'Backspace' && input.value === '' && index > 0) focusInput(index - 1);
      if (event.key === 'ArrowLeft') focusInput(index - 1);
      if (event.key === 'ArrowRight') focusInput(index + 1);
    });

    input.addEventListener('paste', (event) => {
      const chiffres = event.clipboardData?.getData('text').replace(/\D/g, '').slice(0, 6) ?? '';
      if (!chiffres) return;
      event.preventDefault();
      chiffres.split('').forEach((chiffre, chiffreIndex) => {
        if (inputs[chiffreIndex]) inputs[chiffreIndex].value = chiffre;
      });
      focusInput(Math.min(chiffres.length, inputs.length - 1));
    });
  });
})();
