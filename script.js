const slides = [...document.querySelectorAll('.slide')];
const dots = [...document.querySelectorAll('.dots button')];
let currentSlide = 0;
let autoplay;
let userPaused = false;
function showSlide(index) {
  currentSlide = (index + slides.length) % slides.length;
  slides.forEach((slide, i) => {
    slide.classList.toggle('active', i === currentSlide);
    slide.setAttribute('aria-hidden', String(i !== currentSlide));
  });
  dots.forEach((dot, i) => {
    dot.classList.toggle('active', i === currentSlide);
    if (i === currentSlide) dot.setAttribute('aria-current', 'true');
    else dot.removeAttribute('aria-current');
  });
}
showSlide(0);
function pauseAutoplay() { userPaused = true; clearInterval(autoplay); }
document.querySelector('.hero-arrow.prev').addEventListener('click', () => { pauseAutoplay(); showSlide(currentSlide - 1); });
document.querySelector('.hero-arrow.next').addEventListener('click', () => { pauseAutoplay(); showSlide(currentSlide + 1); });
dots.forEach((dot, i) => dot.addEventListener('click', () => { pauseAutoplay(); showSlide(i); }));
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) autoplay = setInterval(() => { if (!userPaused) showSlide(currentSlide + 1); }, 6000);
let touchX = null;
const hero = document.querySelector('.hero');
hero.addEventListener('touchstart', event => { touchX = event.changedTouches[0].screenX; }, { passive: true });
hero.addEventListener('touchend', event => {
  if (touchX === null) return;
  const delta = event.changedTouches[0].screenX - touchX;
  if (Math.abs(delta) > 45) { pauseAutoplay(); showSlide(currentSlide + (delta < 0 ? 1 : -1)); }
  touchX = null;
}, { passive: true });
addEventListener('scroll', () => document.querySelector('.header').classList.toggle('scrolled', scrollY > 30), { passive: true });
document.querySelector('#year').textContent = new Date().getFullYear();
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {
  const targets = document.querySelectorAll('.section-intro, .image-card, .about-photo, .about-copy, .programme-card, .ecosystem-copy, .insight-card, .cta h2, .cta > p');
  targets.forEach((target, index) => {
    target.classList.add('reveal');
    target.style.setProperty('--reveal-delay', index % 4 * 70 + 'ms');
  });
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1, rootMargin: '0px 0px -25px 0px' });
  targets.forEach(target => observer.observe(target));
}
