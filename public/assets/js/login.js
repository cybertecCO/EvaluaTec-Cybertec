/**
 * Portada del participante: entrada en secuencia, carrusel de escenas y detalles
 * del formulario.
 *
 * Entrada: el <head> marca <html class="js">, y el CSS mantiene todo oculto hasta que
 * aquí se agrega "is-loaded", cuando la fuente ya está lista (o pasados 1,2 s como
 * máximo). Así no hay salto de tipografía y cada parte entra a su tiempo.
 *
 * Carrusel: mejora progresiva. Sin JS se ve la primera escena quieta y el formulario
 * funciona igual (es un POST normal de Laravel). El tiempo de cada escena lo marca la
 * barra de progreso del punto activo (animación CSS); al terminar (animationend) pasa
 * a la siguiente. Pausar es congelar esa animación al pasar el mouse.
 */
(function () {
  const html = document.documentElement;
  const LEAVE_MS = 800;
  const INTERVAL_MS = 6500;
  const ESPERA_ESCENA_MS = 1350; // la escena aparece cuando la tarjeta ya llegó
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function iniciarCarrusel(root) {
    const carousel = root.querySelector('.carousel') || root;
    const slides = [...root.querySelectorAll('.carousel-slide')];
    const captions = [...root.querySelectorAll('.carousel-caption')];
    const dots = [...root.querySelectorAll('.carousel-dot')];
    let current = -1;

    function show(index) {
      if (index === current) return;

      // Los textos (captions) son opcionales.
      [slides[current], captions[current]].filter(Boolean).forEach((el) => {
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

    // Pausa solo mientras el mouse está sobre las zonas marcadas (o todo el carrusel).
    const zonasPausa = root.querySelectorAll('[data-carousel-pause]');
    (zonasPausa.length ? zonasPausa : [root]).forEach((zona) => {
      zona.addEventListener('pointerenter', () => root.classList.add('is-paused'));
      zona.addEventListener('pointerleave', () => root.classList.remove('is-paused'));
    });

    // La primera escena viene marcada desde el servidor (para el caso sin JS); aquí se
    // desmarca y se arranca de cero cuando le toca entrar.
    slides.forEach((s) => s.classList.remove('is-active'));
    captions.forEach((c) => c.classList.remove('is-active'));
    dots.forEach((d) => d.classList.remove('is-active'));

    return function arrancar() {
      show(0);
      carousel.classList.add('is-ready');
    };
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

  const arranques = [...document.querySelectorAll('[data-carousel]')].map(iniciarCarrusel);
  document.querySelectorAll('[data-login-form]').forEach(iniciarFormulario);

  // Entrada: espera la fuente (máximo 1,2 s) y deja pasar dos cuadros antes de animar,
  // para que el navegador ya tenga todo pintado y la animación arranque fluida.
  const fuenteLista = document.fonts && document.fonts.ready
    ? Promise.race([document.fonts.ready, new Promise((r) => setTimeout(r, 1200))])
    : Promise.resolve();

  fuenteLista.then(() => {
    requestAnimationFrame(() => requestAnimationFrame(() => {
      html.classList.add('is-loaded');
      setTimeout(() => arranques.forEach((arrancar) => arrancar()), reducedMotion ? 0 : ESPERA_ESCENA_MS);
    }));
  });
})();
