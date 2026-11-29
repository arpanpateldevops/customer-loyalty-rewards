document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.querySelector('[data-menu-toggle]');
  const nav = document.querySelector('.nav-links');
  if (toggle && nav) toggle.addEventListener('click', () => {
    const open = nav.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm || 'Are you sure?')) event.preventDefault();
    });
  });

  document.querySelectorAll('[data-copy-target]').forEach((button) => {
    button.addEventListener('click', async () => {
      const target = document.getElementById(button.dataset.copyTarget);
      if (!target) return;
      const text = Array.from(target.querySelectorAll('code')).map((node) => node.textContent.trim()).join('\n');
      try {
        await navigator.clipboard.writeText(text);
        const oldText = button.textContent;
        button.textContent = 'Copied ✓';
        window.setTimeout(() => { button.textContent = oldText; }, 1800);
      } catch (_) {
        window.alert('Clipboard access is unavailable. Please select and copy the codes manually.');
      }
    });
  });

  document.querySelectorAll('input[name="code"]').forEach((input) => {
    input.addEventListener('input', () => { input.value = input.value.toUpperCase().replace(/\s+/g, ''); });
  });
});
