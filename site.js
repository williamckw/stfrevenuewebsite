const pageKey = document.body.dataset.page || 'home';
const siteNav = document.querySelector('.nav');
if (siteNav) {
  const active = key => pageKey === key ? ' class="active" aria-current="page"' : '';
  siteNav.innerHTML = `
    <a href="index.html"${active('home')}>Home</a>
    <details class="nav-group${['mm2h', 'pvip'].includes(pageKey) ? ' current' : ''}">
      <summary>Residency</summary>
      <div class="nav-submenu">
        <a href="mm2h.html"${active('mm2h')}>Malaysia My Second Home</a>
        <a href="pvip.html"${active('pvip')}>Premium Visa Programme</a>
      </div>
    </details>
    <a href="about.html"${active('about')}>About STF</a>
    <a href="events.html"${active('events')}>Events</a>
    <details class="nav-group${['news', 'why', 'faq'].includes(pageKey) ? ' current' : ''}">
      <summary>Resources</summary>
      <div class="nav-submenu">
        <a href="news.html"${active('news')}>News Update</a>
        <a href="why-malaysia.html"${active('why')}>Why Malaysia?</a>
        <a href="faq.html"${active('faq')}>FAQs</a>
      </div>
    </details>`;
  const groups = [...siteNav.querySelectorAll('.nav-group')];
  const siteMenuButton = document.querySelector('.menu-toggle');
  const desktopMenu = window.matchMedia('(min-width: 921px)');
  const closeMenu = () => {
    siteNav.classList.remove('open');
    siteMenuButton.setAttribute('aria-expanded', 'false');
    siteMenuButton.setAttribute('aria-label', 'Open menu');
    groups.forEach(group => group.open = false);
  };
  groups.forEach(group => group.addEventListener('toggle', () => {
    if (group.open) groups.filter(other => other !== group).forEach(other => other.open = false);
  }));
  groups.forEach(group => {
    group.addEventListener('mouseenter', () => { if (desktopMenu.matches) group.open = true; });
    group.addEventListener('mouseleave', () => {
      if (desktopMenu.matches && !group.matches(':focus-within')) group.open = false;
    });
  });
  siteMenuButton.addEventListener('click', () => {
    const open = siteMenuButton.getAttribute('aria-expanded') !== 'true';
    siteNav.classList.toggle('open', open);
    siteMenuButton.setAttribute('aria-expanded', String(open));
    siteMenuButton.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    if (!open) groups.forEach(group => group.open = false);
  });
  siteNav.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
  desktopMenu.addEventListener('change', closeMenu);
  document.addEventListener('click', event => {
    if (!siteNav.contains(event.target) && !siteMenuButton.contains(event.target)) closeMenu();
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      closeMenu();
      if (!desktopMenu.matches) siteMenuButton.focus();
    }
  });
}
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {
  const motionTargets = document.querySelectorAll(
    '.inner-section .eyebrow, .inner-section h2, .inner-split .prose, .inner-split img, .detail-card, .archive-card, .place-grid > div, .contact-info, .contact-form, .footer-brand, .footer-column, .footer-bottom'
  );
  motionTargets.forEach((target, index) => {
    target.classList.add('reveal');
    target.style.setProperty('--reveal-delay', `${index % 4 * 65}ms`);
  });
  const motionObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        motionObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.08, rootMargin: '0px 0px -20px 0px' });
  motionTargets.forEach(target => motionObserver.observe(target));
}
document.addEventListener('click', event => {
  const link = event.target.closest('a[href]');
  if (!link || typeof window.gtag !== 'function') return;
  const href = link.getAttribute('href');
  let eventName;
  if (href.startsWith('tel:')) eventName = 'phone_click';
  else if (href.startsWith('mailto:')) eventName = 'email_click';
  else if (href.includes('wa.link/')) eventName = 'whatsapp_click';
  else if (href === 'contact.html' || href.startsWith('contact.html#')) eventName = 'contact_page_click';
  if (eventName) window.gtag('event', eventName, { page_path: window.location.pathname });
});
