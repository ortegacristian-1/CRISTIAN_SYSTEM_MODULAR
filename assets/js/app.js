// Punto de entrada para futuras interacciones JavaScript del sistema.
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (event) => {
      if (!window.confirm(el.dataset.confirm || '¿Confirmar operación?')) event.preventDefault();
    });
  });
});
