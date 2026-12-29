// Blog — o'qishdan muhokamaga: yengil, kutubxonasiz progress/CTA/iqtibos.
// Kommentlarni yuborish mavjud comments.js moduliga tegishli.
const article = document.querySelector('[data-blog-discussion]');
const comments = document.querySelector('#comments[data-comments]');

if (article && comments) {
  const content = article.querySelector('.content-body');
  const progress = document.querySelector('[data-blog-progress]');
  const fab = document.querySelector('[data-blog-fab]');
  const count = document.querySelector('[data-blog-count]');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let ticking = false;

  function compose(quote = '') {
    comments.dispatchEvent(new CustomEvent('comments:compose', { detail: { quote } }));
  }

  // Ushbu son faqat asosiy izoh iplarini bildiradi, javoblarning jami emas.
  comments.addEventListener('comments:count', (event) => {
    if (!count) return;
    const total = Number(event.detail?.total) || 0;
    count.textContent = total > 0 ? '· ' + total + ' mavzu' : '';
  });

  fab?.addEventListener('click', () => compose());

  // O'qish jarayoni va scroll paytidagi muhokama kirish nuqtasi.
  function updateReading() {
    ticking = false;
    const bounds = article.getBoundingClientRect();
    const start = window.scrollY + bounds.top;
    const distance = Math.max(article.offsetHeight - window.innerHeight * 0.55, 1);
    const ratio = Math.max(0, Math.min(1, (window.scrollY - start + window.innerHeight * 0.25) / distance));
    if (progress) progress.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';

    if (fab) {
      const box = comments.getBoundingClientRect();
      // Izohlar ko'ringanda yoki maqola hali boshlanmaganda ekranni to'smaymiz.
      const nearComments = box.top < window.innerHeight - 90;
      fab.hidden = ratio < 0.14 || nearComments || bounds.bottom < 0;
    }
  }
  function scheduleReadingUpdate() {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(updateReading);
  }
  window.addEventListener('scroll', scheduleReadingUpdate, { passive: true });
  window.addEventListener('resize', scheduleReadingUpdate, { passive: true });
  scheduleReadingUpdate();

  // Maqolaning o'rtasida tabiiy suhbatga taklif. Paragraflar 4 tadan kam
  // bo'lsa, ixcham maqolani sun'iy ravishda bo'lmaymiz.
  const paragraphs = content ? [...content.querySelectorAll(':scope > p')] : [];
  if (paragraphs.length >= 4) {
    const prompt = document.createElement('aside');
    prompt.className = 'blog-dialogue-prompt';
    prompt.setAttribute('aria-label', 'Muhokama uchun taklif');
    const eyebrow = document.createElement('span');
    eyebrow.className = 'blog-discussion-eyebrow';
    eyebrow.textContent = 'Bir zum o‘ylab ko‘ring';
    const title = document.createElement('h3');
    title.textContent = 'Sizda bunga qarshi dalil bormi?';
    const description = document.createElement('p');
    description.textContent = 'Muallifning har bir fikriga qo‘shilish shart emas. O‘z nuqtayi nazaringizni yozing.';
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'blog-discussion-link';
    button.textContent = 'O‘z fikrimni yozaman ↗';
    button.addEventListener('click', () => compose());
    prompt.append(eyebrow, title, description, button);
    paragraphs[Math.floor(paragraphs.length * 0.55)].insertAdjacentElement('afterend', prompt);
  }

  // Yengil kirish animatsiyalari faqat ekran oldiga kelganda. Kontent
  // doim ko'rinadi: JS/IntersectionObserver bo'lmasa matn yashirilmaydi.
  if (!reduceMotion && 'IntersectionObserver' in window) {
    const sections = article.querySelectorAll('.content-body > h2, .content-body > h3, .content-body > blockquote, .blog-dialogue-prompt, .blog-discussion-outro');
    const reveal = new IntersectionObserver((entries, observer) => {
      for (const entry of entries) {
        if (!entry.isIntersecting) continue;
        entry.target.classList.add('blog-in-view');
        observer.unobserve(entry.target);
      }
    }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });
    sections.forEach((element) => reveal.observe(element));
  }


}
