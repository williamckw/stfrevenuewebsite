addEventListener('scroll', () => document.querySelector('.header').classList.toggle('scrolled', scrollY > 30), { passive: true });
document.querySelector('#year').textContent = new Date().getFullYear();

const contactForm = document.querySelector('[data-mailto]');
if (contactForm) {
  contactForm.addEventListener('submit', event => {
    event.preventDefault();
    if (!contactForm.reportValidity()) return;
    const values = Object.fromEntries(new FormData(contactForm).entries());
    if (typeof window.gtag === 'function') window.gtag('event', 'email_draft_open');
    const subject = `STF Revenue inquiry: ${values.interest}`;
    const body = `Name: ${values.name}\nEmail: ${values.email}\nPhone: ${values.phone}\nInterested in: ${values.interest}\n\n${values.message}`;
    location.href = `mailto:mm2h@stfgroup.com.my?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
  });
}
