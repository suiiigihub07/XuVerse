/* Public-site details: Busan clock, safelight glow, row previews, media strip, copy feedback. */
(() => {
  'use strict';

  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = matchMedia('(hover: hover) and (pointer: fine)').matches;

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

  // Shared pointer position, eased toward on each frame so nothing snaps.
  let px = innerWidth * .7, py = innerHeight * .25;
  addEventListener('pointermove', event => { px = event.clientX; py = event.clientY; }, { passive: true });

  // Safelight: a soft red glow that drifts after the pointer, like a darkroom lamp.
  if (finePointer && !calm) {
    const light = document.createElement('div');
    light.className = 'safelight';
    light.setAttribute('aria-hidden', 'true');
    document.body.append(light);
    let lx = px, ly = py, drifting = 0;
    // Runs only while the glow is catching up, then sleeps until the pointer moves again.
    const drift = () => {
      lx += (px - lx) * .06;
      ly += (py - ly) * .06;
      light.style.transform = `translate3d(${lx.toFixed(1)}px, ${ly.toFixed(1)}px, 0)`;
      drifting = Math.abs(px - lx) + Math.abs(py - ly) > .4 ? requestAnimationFrame(drift) : 0;
    };
    addEventListener('pointermove', () => {
      light.classList.add('is-on');
      if (!drifting) drifting = requestAnimationFrame(drift);
    }, { passive: true });
    drift();
  }

  // Row previews follow the pointer on precise pointers only; phones show inline thumbnails instead.
  const lists = document.querySelectorAll('[data-preview-list]');
  if (lists.length && finePointer) {
    // Built on first hover so the page never carries an empty image.
    let box = null, image = null, frame = 0, bx = px, by = py;
    const ensureBox = () => {
      if (box) return;
      box = document.createElement('div');
      box.className = 'cursor-preview frame';
      box.setAttribute('aria-hidden', 'true');
      image = document.createElement('img');
      image.alt = '';
      image.decoding = 'async';
      box.append(image);
      document.body.append(box);
    };
    const place = () => {
      frame = 0;
      if (!box) return;
      bx += (px - bx) * (calm ? 1 : .18);
      by += (py - by) * (calm ? 1 : .18);
      const width = box.offsetWidth || 320, height = box.offsetHeight || 220;
      const left = Math.min(bx + 32, innerWidth - width - 16);
      const top = Math.max(16, Math.min(by - height / 2, innerHeight - height - 16));
      box.style.transform = `translate3d(${left}px, ${top}px, 0)`;
      if (Math.abs(px - bx) > .5 || Math.abs(py - by) > .5) frame = requestAnimationFrame(place);
    };
    lists.forEach(list => {
      list.addEventListener('pointermove', () => { if (!frame) frame = requestAnimationFrame(place); });
      list.querySelectorAll('[data-preview]').forEach(row => {
        row.addEventListener('pointerenter', () => {
          ensureBox();
          if (image.getAttribute('src') !== row.dataset.preview) image.src = row.dataset.preview;
          box.classList.add('is-on');
          if (!frame) frame = requestAnimationFrame(place);
        });
        row.addEventListener('pointerleave', () => box?.classList.remove('is-on'));
      });
    });
  }

  // Media strip: step one frame at a time; buttons only appear when there is more to see.
  document.querySelectorAll('[data-sheet]').forEach(sheet => {
    const controls = sheet.closest('section')?.querySelector('[data-sheet-controls]');
    if (!controls) return;
    const [back, forward] = controls.querySelectorAll('[data-sheet-step]');
    const sync = () => {
      const max = sheet.scrollWidth - sheet.clientWidth;
      controls.hidden = max < 4;
      back.disabled = sheet.scrollLeft < 4;
      forward.disabled = sheet.scrollLeft > max - 4;
    };
    [back, forward].forEach(button => {
      button.addEventListener('click', () => {
        const step = sheet.firstElementChild?.getBoundingClientRect().width || sheet.clientWidth * .8;
        sheet.scrollBy({ left: Number(button.dataset.sheetStep) * (step + 24), behavior: calm ? 'auto' : 'smooth' });
      });
    });
    sheet.addEventListener('scroll', () => requestAnimationFrame(sync), { passive: true });
    addEventListener('resize', sync);
    sync();
  });

  // The copy button says what happened, then goes back to its label.
  document.querySelectorAll('.footer-copy[data-copy-email]').forEach(button => {
    const label = button.textContent;
    button.addEventListener('click', () => {
      setTimeout(() => {
        button.textContent = 'Copied';
        setTimeout(() => { button.textContent = label; }, 2200);
      }, 60);
    });
  });
})();
