addEventListener('scroll', () => document.querySelector('.header').classList.toggle('scrolled', scrollY > 30), { passive: true });
document.querySelector('#year').textContent = new Date().getFullYear();
const subpageLanguage = document.documentElement.lang;
const subpageWords = {
  en: { enlarged: 'Enlarged image', close: 'Close enlarged image', closed: 'Closed' },
  ms: { enlarged: 'Imej dibesarkan', close: 'Tutup imej', closed: 'Ditutup' },
  'zh-Hans': { enlarged: '放大的图片', close: '关闭图片', closed: '已关闭' }
}[subpageLanguage] || { enlarged: 'Enlarged image', close: 'Close enlarged image', closed: 'Closed' };

const contactForm = document.querySelector('[data-mailto]');
if (contactForm) {
  contactForm.addEventListener('submit', event => {
    event.preventDefault();
    if (!contactForm.reportValidity()) return;
    const values = Object.fromEntries(new FormData(contactForm).entries());
    if (typeof window.gtag === 'function') window.gtag('event', 'email_draft_open');
    else if (Array.isArray(window.dataLayer)) window.dataLayer.push({ event: 'email_draft_open' });
    const subject = `STF Revenue inquiry: ${values.interest}`;
    const body = `Name: ${values.name}\nEmail: ${values.email}\nPhone: ${values.phone}\nInterested in: ${values.interest}\n\n${values.message}`;
    location.href = `mailto:mm2h@stfgroup.com.my?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
  });
}

if (document.querySelector('.post-image-trigger')) {
  const lightbox = document.createElement('dialog');
  lightbox.className = 'post-lightbox';
  lightbox.setAttribute('aria-label', subpageWords.enlarged);
  lightbox.innerHTML = `<button type="button" aria-label="${subpageWords.close}">${subpageWords.close} ✕</button><img alt=""><p></p>`;
  document.body.append(lightbox);
  const image = lightbox.querySelector('img');
  const caption = lightbox.querySelector('p');
  lightbox.querySelector('button').addEventListener('click', () => lightbox.close());
  lightbox.addEventListener('click', event => { if (event.target === lightbox) lightbox.close(); });
  document.addEventListener('click', event => {
    const trigger = event.target.closest('.post-image-trigger');
    if (!trigger) return;
    image.src = trigger.dataset.lightboxSrc;
    image.alt = trigger.dataset.lightboxAlt || '';
    caption.textContent = image.alt;
    lightbox.showModal();
  });
}

document.querySelectorAll('[data-button-expires]').forEach(button => {
  if (Date.now() < Date.parse(button.dataset.buttonExpires)) return;
  const closed = document.createElement('span');
  closed.className = `${button.className} post-button-expired`;
  closed.setAttribute('aria-disabled', 'true');
  closed.innerHTML = button.innerHTML;
  closed.append(' · ' + subpageWords.closed);
  button.replaceWith(closed);
});
