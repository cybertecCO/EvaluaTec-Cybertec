/**
 * Portada del participante: carrusel de escenas + detalles del formulario.
 *
 * El carrusel es una mejora progresiva: sin JavaScript se ve la primera escena quieta
 * y el formulario funciona igual (es un POST normal de Laravel).
 *
 * El tiempo de cada escena lo marca la barra de progreso del punto activo (animación
 * CSS); cuando termina (animationend) pasa a la siguiente. Pausar es congelar esa
 * animación al pasar el mouse. Con movimiento reducido no avanza sola.
 */
(function () {
  const LEAVE_MS = 520;
  const INTERVAL_MS = 6500;
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function iniciarCarrusel(root) {
    const slides = [...root.querySelectorAll('.carousel-slide')];
    const captions = [...root.querySelectorAll('.carousel-caption')];
    const dots = [...root.querySelectorAll('.carousel-dot')];
    let current = slides.findIndex((s) => s.classList.contains('is-active'));

    function show(index) {
      if (index === current) return;

      // Los textos (captions) son opcionales: en esta portada viven dentro de cada paso.
      const salientes = [slides[current], captions[current]];
      salientes.forEach((el) => {
        if (!el) return;
        el.classList.remove('is-active');
        el.classList.add('is-leaving');
        el.setAttribute('aria-hidden', 'true');
        setTimeout(() => el.classList.remove('is-leaving'), LEAVE_MS);
      });
      if (dots[current]) {
        dots[current].classList.remove('is-active');
        dots[current].setAttribute('aria-selected', 'false');
      }

      // Se reemplaza el SVG por una copia: así su animación arranca desde cero.
      const svg = slides[index].firstElementChild;
      if (svg) slides[index].replaceChild(svg.cloneNode(true), svg);

      [slides[index], captions[index]].filter(Boolean).forEach((el) => {
        el.classList.remove('is-leaving');
        el.classList.add('is-active');
        el.removeAttribute('aria-hidden');
      });

      const dot = dots[index];
      dot.style.setProperty('--interval', INTERVAL_MS + 'ms');
      // Se quita y se vuelve a poner para reiniciar la barra de progreso.
      dot.classList.remove('is-auto');
      void dot.offsetWidth;
      dot.classList.toggle('is-auto', !reducedMotion);
      dot.classList.add('is-active');
      dot.setAttribute('aria-selected', 'true');
      current = index;
    }

    dots.forEach((dot, index) => {
      dot.addEventListener('click', () => show(index));
      dot.querySelector('.carousel-progress')
        .addEventListener('animationend', () => show((index + 1) % slides.length));
    });

    // Pausa solo mientras el mouse está sobre la escena o los pasos (no sobre el formulario).
    const zonasPausa = root.querySelectorAll('[data-carousel-pause]');
    (zonasPausa.length ? zonasPausa : [root]).forEach((zona) => {
      zona.addEventListener('pointerenter', () => root.classList.add('is-paused'));
      zona.addEventListener('pointerleave', () => root.classList.remove('is-paused'));
    });

    // Arranca la primera escena con su barra de tiempo.
    const primera = current < 0 ? 0 : current;
    current = -1;
    slides.forEach((s) => s.classList.remove('is-active'));
    captions.forEach((c) => c.classList.remove('is-active'));
    show(primera);
  }

  function iniciarFormulario(form) {
    const toggle = form.querySelector('[data-toggle-password]');
    const password = form.querySelector('#password');
    const submit = form.querySelector('button[type="submit"]');

    if (toggle && password) {
      toggle.addEventListener('click', () => {
        const visible = password.type === 'text';
        password.type = visible ? 'password' : 'text';
        toggle.setAttribute('aria-pressed', String(!visible));
        toggle.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
        password.focus();
      });
    }

    form.addEventListener('submit', () => {
      // No se cancela el envío: solo se muestra que se está verificando y se evita el doble clic.
      submit.disabled = true;
      submit.textContent = '';
      const spinner = document.createElement('span');
      spinner.className = 'spinner';
      submit.append(spinner, 'Verificando…');
    });
  }

  document.querySelectorAll('[data-carousel]').forEach(iniciarCarrusel);
  document.querySelectorAll('[data-login-form]').forEach(iniciarFormulario);
})();
