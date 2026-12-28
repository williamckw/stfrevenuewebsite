(() => {
  const input = document.querySelector('#faq-search');
  const clear = document.querySelector('#faq-search-clear');
  const status = document.querySelector('#faq-search-status');
  const empty = document.querySelector('#faq-search-empty');
  const topics = [...document.querySelectorAll('.faq-topic')];
  if (!input || !clear || !status || !empty || !topics.length) return;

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
      ? `${matches} matching question${matches === 1 ? '' : 's'} for “${input.value.trim()}”`
      : `Browse all ${questions.length} questions by topic, or search above.`;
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
