const blockList = document.querySelector('#editor-blocks');

if (blockList) {
  let nextBlock = 0;
  document.querySelectorAll('[data-add-block]').forEach(button => {
    button.addEventListener('click', () => {
      const type = button.dataset.addBlock;
      const template = document.querySelector(`#block-template-${type}`);
      if (!template || blockList.children.length >= 40) return;
      const id = `n${nextBlock++}`;
      blockList.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__ID__', id));
      const newBlock = blockList.lastElementChild;
      newBlock.scrollIntoView({behavior: 'smooth', block: 'center'});
      newBlock.querySelector('textarea, input:not([type="hidden"]), select')?.focus({preventScroll: true});
    });
  });

  blockList.addEventListener('click', event => {
    const button = event.target.closest('button');
    const block = button?.closest('.editor-block');
    if (!block || !button) return;
    if (button.hasAttribute('data-remove-block')) {
      block.remove();
    } else if (button.dataset.move === 'up' && block.previousElementSibling) {
      blockList.insertBefore(block, block.previousElementSibling);
      button.focus();
    } else if (button.dataset.move === 'down' && block.nextElementSibling) {
      blockList.insertBefore(block.nextElementSibling, block);
      button.focus();
    }
  });
}
