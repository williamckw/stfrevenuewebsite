const blockList = document.querySelector('#editor-blocks');

const temporaryPassword = document.querySelector('#temporary-password');
document.querySelector('#generate-password')?.addEventListener('click', () => {
  if (!temporaryPassword) return;
  temporaryPassword.value = Array.from(crypto.getRandomValues(new Uint8Array(18)), byte => byte.toString(16).padStart(2, '0')).join('');
  temporaryPassword.type = 'text';
  const show = document.querySelector('#show-temporary-password');
  if (show) show.checked = true;
  temporaryPassword.focus();
});
document.querySelector('#show-temporary-password')?.addEventListener('change', event => {
  if (temporaryPassword) temporaryPassword.type = event.target.checked ? 'text' : 'password';
});

if (blockList) {
  let nextBlock = 0;
  const expandButton = document.querySelector('#editor-expand');
  const setExpanded = expanded => {
    blockList.classList.toggle('expanded', expanded);
    expandButton?.setAttribute('aria-expanded', String(expanded));
    if (expandButton) {
      expandButton.textContent = expanded ? 'Hide additional content tools' : '+ Add photos, gallery, details or buttons';
      window.stfTranslateAdmin?.(expandButton);
    }
  };
  expandButton?.addEventListener('click', () => setExpanded(!blockList.classList.contains('expanded')));
  document.querySelectorAll('[data-add-block]').forEach(button => {
    button.addEventListener('click', () => {
      setExpanded(true);
      const type = button.dataset.addBlock;
      const template = document.querySelector(`#block-template-${type}`);
      if (!template || blockList.children.length >= 40) return;
      const id = `n${nextBlock++}`;
      blockList.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__ID__', id));
      const newBlock = blockList.lastElementChild;
      window.stfTranslateAdmin?.(newBlock);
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

const categoryEditor = document.querySelector('#category-editor');
const categoryInput = document.querySelector('#category-input');
if (categoryEditor && categoryInput) {
  const addCategory = () => {
    const name = categoryInput.value.trim();
    if (!name) return true;
    const existing = [...categoryEditor.querySelectorAll('.category-chip input')];
    if (existing.some(input => input.value.toLowerCase() === name.toLowerCase())) {
      categoryInput.value = '';
      return true;
    }
    if (existing.length >= 8) {
      categoryInput.setCustomValidity(window.stfAdminT?.('Use up to eight categories.') || 'Use up to eight categories.');
      categoryInput.reportValidity();
      return false;
    }
    const chip = document.createElement('span');
    chip.className = 'category-chip';
    const categoryName = document.createElement('span');
    categoryName.dataset.adminContent = '';
    categoryName.textContent = name;
    chip.append(categoryName);
    const hidden = document.createElement('input');
    hidden.type = 'hidden'; hidden.name = 'categories[]'; hidden.value = name;
    chip.append(hidden);
    const remove = document.createElement('button');
    remove.type = 'button'; remove.dataset.removeCategory = '';
    remove.setAttribute('aria-label', `${window.stfAdminT?.('Remove') || 'Remove'} ${name}`);
    remove.textContent = '×';
    chip.append(remove);
    categoryEditor.insertBefore(chip, categoryInput);
    categoryInput.value = '';
    return true;
  };
  categoryInput.addEventListener('input', () => categoryInput.setCustomValidity(''));
  categoryInput.addEventListener('keydown', event => {
    if (event.key === 'Enter' || event.key === ',') {
      event.preventDefault();
      addCategory();
    }
  });
  categoryEditor.addEventListener('click', event => {
    if (event.target.matches('[data-remove-category]')) event.target.closest('.category-chip').remove();
  });
  categoryEditor.addEventListener('focusout', event => {
    if (event.target === categoryInput) addCategory();
  });
  document.querySelector('#post-editor-form')?.addEventListener('submit', event => {
    if (!addCategory()) event.preventDefault();
  });
}

const cropRoot = document.querySelector('[data-cover-crop]');
const postForm = document.querySelector('#post-editor-form');
if (cropRoot && postForm) {
  const canvas = cropRoot.querySelector('canvas');
  const ctx = canvas.getContext('2d');
  const zoomInput = cropRoot.querySelector('[data-crop-zoom]');
  const cropFile = cropRoot.querySelector('[data-cover-crop-file]');
  const originalFile = postForm.querySelector('[name="cover_file"]');
  let image = null;
  let imageReady = Promise.resolve();
  let zoom = 1, panX = 0, panY = 0, dirty = false, pointer = null;
  const loadImage = src => {
    imageReady = new Promise(resolve => {
      const next = new Image();
      next.onload = () => {
        image = next; zoom = 1;
        const scale = Math.max(1200 / image.naturalWidth, 750 / image.naturalHeight);
        panX = (1200 - image.naturalWidth * scale) / 2;
        panY = (750 - image.naturalHeight * scale) / 2;
        zoomInput.value = '1'; cropRoot.classList.add('has-image');
        draw(); resolve();
      };
      next.onerror = () => resolve();
      next.src = src;
    });
    return imageReady;
  };
  const draw = () => {
    if (!image) return;
    const scale = Math.max(1200 / image.naturalWidth, 750 / image.naturalHeight) * zoom;
    const w = image.naturalWidth * scale, h = image.naturalHeight * scale;
    panX = Math.max(1200 - w, Math.min(0, panX));
    panY = Math.max(750 - h, Math.min(0, panY));
    ctx.clearRect(0, 0, 1200, 750);
    ctx.drawImage(image, panX, panY, w, h);
  };
  if (cropRoot.dataset.source) loadImage(cropRoot.dataset.source);
  let objectUrl = '';
  originalFile.addEventListener('change', () => {
    const file = originalFile.files?.[0];
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    if (file) { dirty = true; objectUrl = URL.createObjectURL(file); loadImage(objectUrl); }
  });
  zoomInput.addEventListener('input', () => {
    if (!image) return;
    const nextZoom = Number(zoomInput.value);
    const ratio = nextZoom / zoom;
    panX = 600 - (600 - panX) * ratio;
    panY = 375 - (375 - panY) * ratio;
    zoom = nextZoom; dirty = true; draw();
  });
  canvas.addEventListener('pointerdown', event => {
    if (!image) return;
    pointer = {x: event.clientX, y: event.clientY, panX, panY};
    canvas.setPointerCapture(event.pointerId);
  });
  canvas.addEventListener('pointermove', event => {
    if (!pointer) return;
    const bounds = canvas.getBoundingClientRect();
    panX = pointer.panX + (event.clientX - pointer.x) * 1200 / bounds.width;
    panY = pointer.panY + (event.clientY - pointer.y) * 750 / bounds.height;
    dirty = true; draw();
  });
  canvas.addEventListener('pointerup', () => { pointer = null; });
  canvas.addEventListener('pointercancel', () => { pointer = null; });
  postForm.addEventListener('submit', async event => {
    if (event.defaultPrevented) return;
    if (!dirty) return;
    event.preventDefault();
    const submitter = event.submitter;
    await imageReady;
    if (!image) { window.alert(window.stfAdminT?.('Please choose a valid cover image.') || 'Please choose a valid cover image.'); return; }
    draw();
    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/webp', 0.82));
    if (!blob) { window.alert(window.stfAdminT?.('Could not prepare the cover image.') || 'Could not prepare the cover image.'); return; }
    const transfer = new DataTransfer();
    transfer.items.add(new File([blob], 'cover-card.webp', {type: 'image/webp'}));
    cropFile.files = transfer.files;
    dirty = false;
    postForm.requestSubmit(submitter);
  });
}
