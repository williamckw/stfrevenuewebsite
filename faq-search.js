(() => {
  const input = document.querySelector('#faq-search');
  const clear = document.querySelector('#faq-search-clear');
  const status = document.querySelector('#faq-search-status');
  const empty = document.querySelector('#faq-search-empty');
  const topics = [...document.querySelectorAll('.faq-topic')];
  if (!input || !clear || !status || !empty || !topics.length) return;
  const lang = document.documentElement.lang;
  const messages = {
    en: { match: (n, q) => `${n} matching question${n === 1 ? '' : 's'} for “${q}”`, all: n => `Browse all ${n} questions by topic, or search above.` },
    ms: { match: (n, q) => `${n} soalan sepadan untuk “${q}”`, all: n => `Lihat semua ${n} soalan mengikut topik atau cari di atas.` },
    'zh-Hans': { match: (n, q) => `“${q}”有 ${n} 个相关问题`, all: n => `按主题浏览全部 ${n} 个问题，或在上方搜索。` }
  }[lang] || { match: (n, q) => `${n} matching questions for “${q}”`, all: n => `Browse all ${n} questions by topic, or search above.` };

  const questions = topics.flatMap(topic =>
    [...topic.querySelectorAll('.faq-list details')].map(item => ({
      topic,
      item,
      text: item.textContent.toLocaleLowerCase(),
      wasOpen: item.open
    }))
  );

  function filterQuestions() {
    const query = input.value.trim().toLocaleLowerCase();
    const words = query.split(/\s+/).filter(Boolean);
    let matches = 0;

    for (const question of questions) {
      const found = !words.length || words.every(word => question.text.includes(word));
      question.item.hidden = !found;
      question.item.open = words.length ? found : question.wasOpen;
      if (found) matches++;
    }
    for (const topic of topics) {
      topic.hidden = !!words.length && !topic.querySelector('.faq-list details:not([hidden])');
    }

    empty.hidden = !words.length || matches > 0;
    clear.disabled = !words.length;
    status.textContent = words.length
      ? messages.match(matches, input.value.trim())
      : messages.all(questions.length);
  }

  input.addEventListener('input', filterQuestions);
  input.addEventListener('search', filterQuestions);
  clear.addEventListener('click', () => {
    input.value = '';
    filterQuestions();
    input.focus();
  });
  document.querySelectorAll('.faq-nav a').forEach(link => {
    link.addEventListener('click', () => {
      if (input.value) {
        input.value = '';
        filterQuestions();
      }
    });
  });
  filterQuestions();
})();
