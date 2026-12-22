/* Public-site details: Busan local time and index-row image previews. */
(() => {
  'use strict';

  const clocks = document.querySelectorAll('[data-clock]');
  if (clocks.length) {
    const format = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Seoul', hour: '2-digit', minute: '2-digit', hour12: false });
    const tick = () => {
      const now = new Date();
      clocks.forEach(clock => { clock.textContent = format.format(now); clock.dateTime = now.toISOString(); });
    };
    tick();
    setInterval(tick, 15000);
  }

  // Hover previews follow the pointer on precise pointers only; touch layouts show inline images instead.
  const lists = document.querySelectorAll('[data-preview-list]');
  if (!lists.length || !matchMedia('(hover: hover) and (pointer: fine)').matches) return;
  // Built on first hover so the page never carries an empty image.
  let box = null, image = null;
  const ensureBox = () => {
    if (box) return;
    box = document.createElement('div');
    box.className = 'cursor-preview';
    box.setAttribute('aria-hidden', 'true');
    image = document.createElement('img');
    image.alt = '';
    image.decoding = 'async';
    box.append(image);
    document.body.append(box);
  };
  let x = 0, y = 0, frame = 0;
  const place = () => {
    frame = 0;
    if (!box) return;
    const width = box.offsetWidth || 280, height = box.offsetHeight || 175;
    const left = Math.min(x + 28, innerWidth - width - 16);
    const top = Math.max(16, Math.min(y - height / 2, innerHeight - height - 16));
    box.style.transform = `translate(${left}px, ${top}px)`;
  };
  lists.forEach(list => {
    list.addEventListener('pointermove', event => {
      x = event.clientX; y = event.clientY;
      if (!frame) frame = requestAnimationFrame(place);
    });
    list.querySelectorAll('[data-preview]').forEach(row => {
      row.addEventListener('pointerenter', () => {
        ensureBox();
        if (image.getAttribute('src') !== row.dataset.preview) image.src = row.dataset.preview;
        box.classList.add('is-on');
      });
      row.addEventListener('pointerleave', () => box?.classList.remove('is-on'));
    });
  });
})();
