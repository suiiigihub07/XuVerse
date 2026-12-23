/* Home: the lamp over the opening photograph, the lit statement, the reel, and the essay openings.
   Everything is readable without this file; it only adds movement. */
(() => {
  'use strict';

  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const clamp = (value, low = 0, high = 1) => Math.min(high, Math.max(low, value));

  // ---------- Lamp: true colour follows the pointer across a red print ----------
  const hero = document.querySelector('[data-lamp]');
  const photo = hero?.querySelector('.hero-portrait');
  if (photo) {
    let x = .38, y = .36, toX = x, toY = y, running = 0, held = false, visible = true;
    const place = () => {
      photo.style.setProperty('--x', `${(x * 100).toFixed(2)}%`);
      photo.style.setProperty('--y', `${(y * 100).toFixed(2)}%`);
    };
    const step = time => {
      // Until someone moves it, the lamp sways slowly on its own.
      if (!held) { toX = .4 + Math.sin(time / 2600) * .12; toY = .38 + Math.sin(time / 3700) * .08; }
      x += (toX - x) * .085;
      y += (toY - y) * .085;
      place();
      const settled = Math.abs(toX - x) + Math.abs(toY - y) < .0008;
      running = visible && (!held || !settled) ? requestAnimationFrame(step) : 0;
    };
    const wake = () => { if (!running && visible) running = requestAnimationFrame(step); };
    const aim = event => {
      const box = photo.getBoundingClientRect();
      toX = clamp((event.clientX - box.left) / box.width);
      toY = clamp((event.clientY - box.top) / box.height);
      held = true;
      if (calm) { x = toX; y = toY; place(); } else wake();
    };
    hero.addEventListener('pointermove', aim, { passive: true });
    hero.addEventListener('pointerdown', aim, { passive: true });
    if (!calm) {
      hero.addEventListener('pointerleave', () => { held = false; wake(); });
      new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; wake(); }).observe(hero);
    }
  }

  // ---------- Essay openings: point at a title to read how it begins ----------
  document.querySelectorAll('[data-essays]').forEach(list => {
    const items = [...list.children];
    const open = item => items.forEach(other => other.classList.toggle('is-open', other === item));
    items.forEach(item => {
      item.addEventListener('pointerenter', () => open(item));
      item.addEventListener('focusin', () => open(item));
    });
  });

  // ---------- Reel ----------
  const reel = document.querySelector('[data-reel]');
  const strip = reel?.querySelector('[data-reel-window]');
  const track = strip?.querySelector('.reel-track');
  const frames = track ? [...track.children] : [];
  const roomy = matchMedia('(min-width: 1000px) and (min-height: 560px) and (hover: hover)');
  let driven = false, travel = 0, start = 0, shift = 0;

  const measure = () => {
    if (!track) return;
    driven = roomy.matches && !calm;
    reel.classList.toggle('is-driven', driven);
    travel = driven ? Math.max(0, track.scrollWidth - document.documentElement.clientWidth) : 0;
    reel.style.height = driven ? `${travel + reel.querySelector('.reel-pin').offsetHeight}px` : '';
    if (!driven) { track.style.transform = ''; track.style.removeProperty('--slip'); shift = 0; }
    start = reel.getBoundingClientRect().top + scrollY - parseFloat(getComputedStyle(reel.querySelector('.reel-pin')).top || 0);
  };
  const target = () => clamp(scrollY - start, 0, travel);
  /** Scroll the page to where a frame sits in the middle of the reel. */
  const show = (frame, behavior) => {
    const middle = frame.offsetLeft + frame.offsetWidth / 2 - innerWidth / 2;
    if (driven) scrollTo({ top: start + clamp(middle, 0, travel), behavior });
    else { reel.scrollIntoView({ behavior }); strip.scrollTo({ left: middle, behavior }); }
  };
  frames.forEach(frame => frame.addEventListener('focusin', event => {
    if (event.target.matches(':focus-visible')) show(frame, 'auto');
  }));
  document.querySelectorAll('a[href="#film"]').forEach(link => link.addEventListener('click', event => {
    const film = document.getElementById('film');
    if (!film || !reel) return;
    event.preventDefault();
    show(film, calm ? 'auto' : 'smooth');
  }));

  // ---------- One loop, awake only while something still has to move ----------
  const words = calm ? [] : [...document.querySelectorAll('[data-light] .lit')];
  const statement = words[0]?.closest('[data-light]');
  statement?.classList.add('has-light');
  const footer = calm ? null : document.querySelector('.site-footer');
  let looping = 0;

  const draw = () => {
    if (statement) {
      const box = statement.getBoundingClientRect();
      const lit = clamp((innerHeight * .82 - box.top) / (box.height + innerHeight * .22)) * words.length;
      words.forEach((word, index) => word.classList.toggle('is-lit', index < lit));
    }
    let moving = false;
    if (driven) {
      const goal = target();
      shift += (goal - shift) * .14;
      moving = Math.abs(goal - shift) > .3;
      if (!moving) shift = goal;
      track.style.transform = `translate3d(${-shift.toFixed(2)}px, 0, 0)`;
      track.style.setProperty('--slip', `${(shift * .18).toFixed(1)}px`);
      reel.style.setProperty('--progress', travel ? (shift / travel).toFixed(4) : 0);
    }
    if (!calm) {
      const near = reel?.getBoundingClientRect();
      if (near && near.bottom > 0 && near.top < innerHeight) {
        const offset = driven ? shift : strip.scrollLeft;
        const middle = frame => frame.offsetLeft + frame.offsetWidth / 2;
        // The clear spot starts on the first frame and ends on the last, so both ends of the reel get their turn.
        const length = driven ? travel : strip.scrollWidth - strip.clientWidth;
        const first = middle(frames[0]), last = middle(frames[frames.length - 1]) - length;
        const clear = first + (last - first) * (length ? clamp(offset / length) : 0);
        frames.forEach(frame => {
          const gap = Math.abs(middle(frame) - offset - clear);
          frame.style.setProperty('--far', clamp((gap - innerWidth * .2) / (innerWidth * .38)).toFixed(3));
        });
      }
      if (footer) {
        const seen = clamp((innerHeight - footer.getBoundingClientRect().top) / Math.min(footer.offsetHeight, innerHeight));
        footer.style.setProperty('--flood', `${(seen * seen * 150).toFixed(1)}%`);
      }
    }
    looping = moving ? requestAnimationFrame(draw) : 0;
  };
  const request = () => { if (!looping) looping = requestAnimationFrame(draw); };

  measure();
  draw();
  addEventListener('scroll', request, { passive: true });
  strip?.addEventListener('scroll', request, { passive: true });
  roomy.addEventListener('change', () => { measure(); request(); });
  // Fonts and pictures change the reel's length, so measure again whenever it does.
  if (track) new ResizeObserver(() => { measure(); request(); }).observe(track);
  addEventListener('resize', () => { measure(); request(); });
})();
