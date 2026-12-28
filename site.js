const pageKey = document.body.dataset.page || 'home';
const navPrefix = /\/(?:news|events)\/[^/]+\.html$/.test(window.location.pathname) || /^\/(?:post-admin|admin)\//.test(window.location.pathname) ? '../' : '';
const pageLanguage = document.documentElement.lang;
const siteWords = {
  en: ['Home', 'About Us', 'News & Events', 'Why Malaysia', 'FAQs', 'Open menu', 'Close menu', 'Previous', 'Next', 'posts', 'news posts', 'events', 'No matching posts', 'Showing'],
  ms: ['Laman Utama', 'Tentang Kami', 'Berita & Acara', 'Mengapa Malaysia', 'Soalan Lazim', 'Buka menu', 'Tutup menu', 'Sebelumnya', 'Seterusnya', 'siaran', 'berita', 'acara', 'Tiada siaran yang sepadan', 'Menunjukkan'],
  'zh-Hans': ['首页', '关于我们', '新闻与活动', '为什么选择马来西亚', '常见问题', '打开菜单', '关闭菜单', '上一页', '下一页', '篇内容', '篇新闻', '场活动', '没有符合条件的内容', '显示']
}[pageLanguage] || ['Home', 'About Us', 'News & Events', 'Why Malaysia', 'FAQs', 'Open menu', 'Close menu', 'Previous', 'Next', 'posts', 'news posts', 'events', 'No matching posts', 'Showing'];
const siteNav = document.querySelector('.nav');
if (siteNav) {
  const mobileLanguageLinks = siteNav.querySelector('.mobile-language-links');
  const active = key => pageKey === key ? ' class="active" aria-current="page"' : '';
  siteNav.innerHTML = `
    <a href="${navPrefix}index.html"${active('home')}>${siteWords[0]}</a>
    <a href="${navPrefix}about.html"${active('about')}>${siteWords[1]}</a>
    <a href="${navPrefix}mm2h.html"${active('mm2h')}>MM2H</a>
    <a href="${navPrefix}pvip.html"${active('pvip')}>PVIP</a>
    <a href="${navPrefix}updates.html"${active('updates')}>${siteWords[2]}</a>
    <a href="${navPrefix}why-malaysia.html"${active('why')}>${siteWords[3]}</a>
    <a href="${navPrefix}faq.html"${active('faq')}>${siteWords[4]}</a>`;
  if (mobileLanguageLinks) siteNav.append(mobileLanguageLinks);
  const siteMenuButton = document.querySelector('.menu-toggle');
  const desktopMenu = window.matchMedia('(min-width: 1251px)');
  const closeMenu = () => {
    siteNav.classList.remove('open');
    siteMenuButton.setAttribute('aria-expanded', 'false');
    siteMenuButton.setAttribute('aria-label', siteWords[5]);
  };
  siteMenuButton.addEventListener('click', () => {
    const open = siteMenuButton.getAttribute('aria-expanded') !== 'true';
    siteNav.classList.toggle('open', open);
    siteMenuButton.setAttribute('aria-expanded', String(open));
    siteMenuButton.setAttribute('aria-label', open ? siteWords[6] : siteWords[5]);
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
const languagePicker = document.querySelector('.language-picker');
if (languagePicker) {
  document.addEventListener('click', event => {
    if (!languagePicker.contains(event.target)) languagePicker.open = false;
  });
  languagePicker.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      languagePicker.open = false;
      languagePicker.querySelector('summary').focus();
    }
  });
}
const contentTabs = document.querySelector('.content-tabs');
if (contentTabs) {
  const buttons = [...contentTabs.querySelectorAll('button[data-filter]')];
  const archive = document.querySelector('.combined-archive');
  const cards = [...archive.querySelectorAll('[data-content-type]')];
  const status = document.querySelector('#filter-status');
  const empty = document.querySelector('#archive-empty');
  const pagination = document.querySelector('#archive-pagination');
  const search = document.querySelector('#post-search');
  const sort = document.querySelector('#post-sort');
  const collator = new Intl.Collator(pageLanguage || undefined, { sensitivity: 'base' });
  const pageSize = 12;
  let currentPage = 1;
  let filter = 'all';
  const validFilters = ['all', 'news', 'events'];
  const validSorts = ['newest', 'oldest', 'az', 'za'];
  const readUrl = () => {
    const params = new URLSearchParams(window.location.search);
    filter = validFilters.includes(params.get('type')) ? params.get('type') : 'all';
    sort.value = validSorts.includes(params.get('sort')) ? params.get('sort') : 'newest';
    search.value = params.get('q') || '';
    currentPage = Math.max(1, Number.parseInt(params.get('page') || '1', 10) || 1);
  };
  const writeUrl = () => {
    const url = new URL(window.location.href);
    if (filter === 'all') url.searchParams.delete('type');
    else url.searchParams.set('type', filter);
    if (sort.value === 'newest') url.searchParams.delete('sort');
    else url.searchParams.set('sort', sort.value);
    if (!search.value.trim()) url.searchParams.delete('q');
    else url.searchParams.set('q', search.value.trim());
    if (currentPage === 1) url.searchParams.delete('page');
    else url.searchParams.set('page', String(currentPage));
    window.history.replaceState(null, '', url);
  };
  const pageButton = (label, page, current = false, disabled = false) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = label;
    button.disabled = disabled;
    if (current) button.setAttribute('aria-current', 'page');
    button.addEventListener('click', () => { currentPage = page; show(true); });
    pagination.append(button);
  };
  const show = (updateUrl = false) => {
    buttons.forEach(button => {
      const active = button.dataset.filter === filter;
      button.classList.toggle('active', active);
      button.setAttribute('aria-pressed', String(active));
    });
    const term = search.value.trim().toLocaleLowerCase();
    const matches = cards.filter(card => {
      const correctType = filter === 'all' || card.dataset.contentType === filter;
      return correctType && (!term || card.textContent.toLocaleLowerCase().includes(term));
    });
    matches.sort((a, b) => {
      if (sort.value === 'az' || sort.value === 'za') {
        const comparison = collator.compare(a.querySelector('h3').textContent, b.querySelector('h3').textContent);
        return sort.value === 'az' ? comparison : -comparison;
      }
      const comparison = a.dataset.date.localeCompare(b.dataset.date);
      return sort.value === 'oldest' ? comparison : -comparison;
    });
    archive.append(...matches);
    const pages = Math.max(1, Math.ceil(matches.length / pageSize));
    currentPage = Math.min(currentPage, pages);
    const start = (currentPage - 1) * pageSize;
    cards.forEach(card => { card.hidden = true; });
    matches.slice(start, start + pageSize).forEach(card => { card.hidden = false; });
    if (status) {
      status.textContent = matches.length
        ? `${siteWords[13]} ${start + 1}–${Math.min(start + pageSize, matches.length)} / ${matches.length} ${filter === 'all' ? siteWords[9] : filter === 'news' ? siteWords[10] : siteWords[11]}`
        : siteWords[12];
    }
    empty.hidden = matches.length > 0;
    pagination.hidden = pages < 2;
    pagination.replaceChildren();
    if (pages > 1) {
      pageButton(siteWords[7], currentPage - 1, false, currentPage === 1);
      for (let page = 1; page <= pages; page++) pageButton(String(page), page, page === currentPage);
      pageButton(siteWords[8], currentPage + 1, false, currentPage === pages);
    }
    if (updateUrl) writeUrl();
  };
  buttons.forEach(button => button.addEventListener('click', () => { filter = button.dataset.filter; currentPage = 1; show(true); }));
  search.addEventListener('input', () => { currentPage = 1; show(true); });
  sort.addEventListener('change', () => { currentPage = 1; show(true); });
  window.addEventListener('popstate', () => { readUrl(); show(); });
  readUrl();
  show();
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
  if (!link) return;
  const href = link.getAttribute('href');
  let eventName;
  if (href.startsWith('tel:')) eventName = 'phone_click';
  else if (href.startsWith('mailto:')) eventName = 'email_click';
  else if (href.includes('wa.link/')) eventName = 'whatsapp_click';
  else if (href === `${navPrefix}contact.html` || href.startsWith(`${navPrefix}contact.html#`)) eventName = 'contact_page_click';
  if (eventName && typeof window.gtag === 'function') window.gtag('event', eventName, { page_path: window.location.pathname });
  else if (eventName && Array.isArray(window.dataLayer)) window.dataLayer.push({ event: eventName, page_path: window.location.pathname });
});
