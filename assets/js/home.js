/* Home: one row of work that flows with the wheel, a drag or the arrow keys, and comes to rest on a card.
   The cards are the ordinary links in the page; this only moves them. Phones keep the plain stacked list. */
(() => {
  'use strict';

  const stage = document.querySelector('[data-stage]');
  if (!stage) return;
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const phone = matchMedia('(max-width: 760px)');

  // ---------- Work / List ----------
  const views = [...stage.querySelectorAll('[data-view]')];
  const showView = () => {
    const full = location.hash === '#full';
    stage.dataset.showing = full ? 'full' : 'featured';
    views.forEach(link => link.dataset.view === stage.dataset.showing ? link.setAttribute('aria-current', 'true') : link.removeAttribute('aria-current'));
    scrollTo({ top: 0, behavior: 'instant' });
  };
  stage.classList.add('is-staged');
  views.forEach(link => link.addEventListener('click', event => {
    event.preventDefault();
    if (link.dataset.view === stage.dataset.showing) return;
    history.pushState(null, '', link.dataset.view === 'full' ? '#full' : location.pathname + location.search);
    showView();
  }));
  addEventListener('popstate', showView);
  addEventListener('hashchange', showView);
  showView();

  // ---------- Profile ----------
  const profile = stage.querySelector('[data-profile]');
  stage.querySelector('[data-profile-open]').addEventListener('click', event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || !profile.showModal) return;
    event.preventDefault();
    profile.showModal();
  });

  // ---------- The row ----------
  const row = stage.querySelector('.works');
  const cards = [...row.children].map((item, index) => ({ item, index, link: item.querySelector('[data-work]') }));
  const count = cards.length;
  if (count < 3) return;
  const first = 1;                                   // open with a neighbour on both sides
  let place = calm ? first : first - .6, goal = first, step = 0, reach = 0;
  let frame = 0, before = 0, rest = 0, held = null, dragged = false;

  // Cards beside the middle one are a little smaller; spread() keeps the gaps between them even.
  const SMALLER = .14;
  const spread = away => {
    const u = Math.min(Math.abs(away), 1);
    return Math.sign(away) * (u - SMALLER * (u ** 3 - u ** 4 / 2) + Math.max(0, Math.abs(away) - 1) * (1 - SMALLER));
  };
  const flowing = () => stage.classList.contains('is-flowing');
  const draw = now => {
    const beat = Math.min((now - before) / 16.7 || 1, 3);
    before = now;
    place = calm || Math.abs(goal - place) < .0005 ? goal : place + (goal - place) * (1 - Math.pow(.92, beat));
    cards.forEach(card => {
      // The row has no ends: every card takes the turn closest to the middle.
      const from = card.index - place;
      const away = ((from + count / 2) % count + count) % count - count / 2;
      const near = Math.min(Math.abs(away), 1), soft = near * near * (3 - 2 * near);
      const x = spread(away) * step;
      card.item.style.visibility = Math.abs(x) > reach ? 'hidden' : '';
      card.item.style.transform = `translate3d(${x.toFixed(2)}px, 0, 0) scale(${(1 - SMALLER * soft).toFixed(4)})`;
      card.link.style.setProperty('--far', soft.toFixed(3));
    });
    frame = place !== goal && flowing() ? requestAnimationFrame(draw) : 0;
  };
  const wake = () => { if (!frame && flowing()) { before = performance.now(); frame = requestAnimationFrame(draw); } };
  const settle = wait => {
    clearTimeout(rest);
    rest = setTimeout(() => { if (!held) { goal = Math.round(goal); wake(); } }, wait);
  };
  const turnTo = card => { goal = card.index + Math.round((goal - card.index) / count) * count; wake(); };

  const fit = () => {
    const on = !phone.matches;
    stage.classList.toggle('is-flowing', on);
    if (!on) {
      cards.forEach(({ item, link }) => { item.style.transform = item.style.visibility = ''; link.style.removeProperty('--far'); });
      return;
    }
    cards.forEach(({ link }) => { link.querySelector('img').loading = 'eager'; });
    step = cards[0].item.offsetWidth * 1.045;
    reach = innerWidth / 2 + step;
    wake();
  };

  const usable = () => flowing() && stage.dataset.showing !== 'full' && !profile.open;
  addEventListener('wheel', event => {
    if (!usable() || event.ctrlKey) return;
    event.preventDefault();
    const unit = event.deltaMode === 1 ? 32 : event.deltaMode === 2 ? innerHeight : 1;
    const by = Math.abs(event.deltaX) > Math.abs(event.deltaY) ? event.deltaX : event.deltaY;
    // One notch of a mouse wheel is enough to reach the next card.
    goal += by * unit / 190;
    settle(140);
    wake();
  }, { passive: false });
  addEventListener('keydown', event => {
    const way = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key];
    if (!way || !usable() || event.altKey || event.ctrlKey || event.metaKey) return;
    event.preventDefault();
    goal = Math.round(goal) + way;
    wake();
  });

  row.addEventListener('pointerdown', event => {
    if (event.button || !usable()) return;
    held = { x: event.clientX, goal };
    dragged = false;
  });
  addEventListener('pointermove', event => {
    if (!held) return;
    const moved = event.clientX - held.x;
    if (!dragged && Math.abs(moved) < 6) return;
    dragged = true;
    row.classList.add('is-held');
    goal = held.goal - moved * 1.15 / step;
    wake();
  }, { passive: true });
  const release = () => {
    if (!held) return;
    held = null;
    row.classList.remove('is-held');
    if (dragged) settle(0);
  };
  addEventListener('pointerup', release);
  addEventListener('pointercancel', release);
  // Letting go of a drag over a card must not open it.
  row.addEventListener('click', event => {
    if (dragged) { event.preventDefault(); event.stopPropagation(); }
    dragged = false;
  }, true);

  // The keyboard moves through the links, and the row brings the focused one to the middle.
  cards.forEach(card => card.link.addEventListener('focus', () => {
    if (card.link.matches(':focus-visible')) turnTo(card);
    row.scrollLeft = 0;
  }));

  addEventListener('resize', fit);
  phone.addEventListener('change', fit);
  fit();
})();
