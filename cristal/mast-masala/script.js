/* MAST! Masala — interactions */

(() => {
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  // Year
  const yr = $('#yr'); if (yr) yr.textContent = new Date().getFullYear();

  // Sticky nav state
  const nav = $('#nav');
  const onScroll = () => {
    if (!nav) return;
    nav.classList.toggle('is-scrolled', window.scrollY > 40);
  };
  document.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Mobile nav toggle
  const toggle = $('#navToggle');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = nav.classList.toggle('is-open');
      toggle.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    $$('.nav__menu a').forEach(a => a.addEventListener('click', () => {
      nav.classList.remove('is-open');
      toggle.classList.remove('is-open');
      toggle.setAttribute('aria-expanded', 'false');
    }));
  }

  // Reveal on scroll
  const reveals = $$('.reveal');
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          e.target.classList.add('is-visible');
          io.unobserve(e.target);
        }
      });
    }, { threshold: 0.15, rootMargin: '0px 0px -8% 0px' });
    reveals.forEach(el => io.observe(el));
  } else {
    reveals.forEach(el => el.classList.add('is-visible'));
  }

  // Counter animation (story badge)
  const counter = $('.story__badge-num');
  if (counter && 'IntersectionObserver' in window) {
    const target = parseInt(counter.dataset.count || '0', 10);
    const cio = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          let n = 0;
          const dur = 1400, start = performance.now();
          const tick = (t) => {
            const p = Math.min((t - start) / dur, 1);
            const eased = 1 - Math.pow(1 - p, 3);
            counter.textContent = Math.round(target * eased);
            if (p < 1) requestAnimationFrame(tick);
          };
          requestAnimationFrame(tick);
          cio.unobserve(counter);
        }
      });
    }, { threshold: 0.4 });
    cio.observe(counter);
  }

  // Flip cards — tap-to-flip on touch
  $$('.flipcard').forEach(card => {
    card.addEventListener('click', () => card.classList.toggle('is-flipped'));
    card.addEventListener('keypress', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        card.classList.toggle('is-flipped');
      }
    });
  });

  // Festive parallax
  const bg = $('.festive__bg');
  if (bg && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const onMove = () => {
      const r = bg.parentElement.getBoundingClientRect();
      const vh = window.innerHeight;
      const progress = (vh - r.top) / (vh + r.height);
      const offset = (progress - 0.5) * 60;
      bg.style.transform = `translateY(${offset}px) scale(1.08)`;
    };
    document.addEventListener('scroll', onMove, { passive: true });
    onMove();
  }

  // Hero pack subtle tilt on mouse move (desktop)
  const pack = $('.hero__pack');
  if (pack && window.matchMedia('(pointer:fine)').matches) {
    const hero = $('.hero');
    hero?.addEventListener('mousemove', (e) => {
      const r = hero.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width - 0.5;
      const y = (e.clientY - r.top) / r.height - 0.5;
      pack.style.transform = `translate(${x * -16}px, ${y * -10}px)`;
    });
    hero?.addEventListener('mouseleave', () => { pack.style.transform = ''; });
  }
})();
