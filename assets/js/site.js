/* Public-site details: Busan clock, safelight glow, media strip, copy feedback, article section list. */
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

  // The chosen project's picture is the one that travels to the next page.
  document.querySelectorAll('[data-morph]').forEach(item => {
    item.addEventListener('click', event => {
      const picture = item.querySelector('.frame img');
      if (!picture || !event.target.closest('a') || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      const hero = document.querySelector('.project-hero');
      if (hero) hero.style.viewTransitionName = 'none';
      picture.style.viewTransitionName = 'project-picture';
    });
  });
  // Coming back restores the page as it was left, so clear the name for the next choice.
  addEventListener('pageshow', event => {
    if (event.persisted) document.querySelectorAll('[data-morph] img, .project-hero').forEach(element => { element.style.viewTransitionName = ''; });
  });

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

  // Long articles: on wide screens the section list stays open beside the text and marks the current section.
  // main.js builds the list on DOMContentLoaded, so this waits for the same moment.
  addEventListener('DOMContentLoaded', () => {
    const contents = document.querySelector('.article-contents');
    if (!contents) return;
    const wide = matchMedia('(min-width: 1180px)');
    const fit = () => { contents.open = wide.matches; };
    wide.addEventListener('change', fit);
    fit();

    const target = link => document.getElementById(decodeURIComponent(link.hash.slice(1)));
    const links = [...contents.querySelectorAll('a')].filter(target);
    const headings = links.map(target);
    let waiting = false;
    const mark = () => {
      waiting = false;
      const line = innerHeight * .3;
      const current = !wide.matches ? -1 : headings.findLastIndex(heading => heading.getBoundingClientRect().top <= line);
      links.forEach((link, index) => {
        if (index === current) link.setAttribute('aria-current', 'true');
        else link.removeAttribute('aria-current');
      });
    };
    addEventListener('scroll', () => { if (!waiting) { waiting = true; requestAnimationFrame(mark); } }, { passive: true });
    wide.addEventListener('change', mark);
    mark();
  });
})();
