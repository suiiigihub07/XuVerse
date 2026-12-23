/* Home: the work on a curved strip that turns with the wheel, a drag or the arrow keys. The links in the page are the
   content; this file draws them. It has nothing to do on phones or without WebGL 2, where the links show their own pictures. */
(() => {
  'use strict';

  const stage = document.querySelector('[data-stage]');
  if (!stage) return;
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const phone = matchMedia('(max-width: 760px)');

  // ---------- Featured / Full ----------
  const views = [...stage.querySelectorAll('[data-view]')];
  const showView = () => {
    const full = location.hash === '#full';
    stage.dataset.showing = full ? 'full' : 'featured';
    views.forEach(link => link.dataset.view === stage.dataset.showing ? link.setAttribute('aria-current', 'true') : link.removeAttribute('aria-current'));
    scrollTo({ top: 0, behavior: 'instant' });
    endLines();
  };
  // The dots go between titles, not after the last one on a line.
  const names = [...stage.querySelectorAll('.view-full li')];
  const endLines = () => names.forEach((name, i) => name.classList.toggle('ends-line', !names[i + 1] || names[i + 1].offsetTop > name.offsetTop));
  addEventListener('resize', endLines);
  document.fonts.ready.then(endLines);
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
  const closeProfile = event => {
    event.preventDefault();
    if (profile.classList.contains('is-closing')) return;
    profile.classList.add('is-closing');
    setTimeout(() => { profile.classList.remove('is-closing'); profile.close(); }, calm ? 0 : 560);
  };
  profile.addEventListener('cancel', closeProfile);
  profile.querySelector('form').addEventListener('submit', closeProfile);

  // ---------- The strip ----------
  const canvas = stage.querySelector('.stage-canvas');
  const links = [...stage.querySelectorAll('[data-work]')];
  const count = links.length;
  let gl = null;

  const start = () => {
    if (gl || phone.matches || !count) return;
    gl = canvas.getContext('webgl2', { antialias: true, alpha: false });
    if (!gl) return;
    canvas.hidden = false;
    stage.classList.add('has-canvas');
    run();
  };

  const run = () => {
    const TAU = Math.PI * 2, RATIO = 1.4, COLS = 56, ROWS = 40;

    // Positions are in CSS pixels from the middle of the window; depth() is how far the strip swings away at a point along it.
    const depthSource = `
      uniform vec2 size; uniform float focal, swing, near;
      float depth(float s) { return focal * (.24 - swing * cos((s - near) * ${TAU.toFixed(5)} / (size.x * 1.5))); }`;

    const program = (vertex, fragment) => {
      const made = gl.createProgram();
      [[gl.VERTEX_SHADER, vertex], [gl.FRAGMENT_SHADER, fragment]].forEach(([type, source]) => {
        const shader = gl.createShader(type);
        gl.shaderSource(shader, '#version 300 es\nprecision highp float;\n' + source);
        gl.compileShader(shader);
        if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) console.error(gl.getShaderInfoLog(shader));
        gl.attachShader(made, shader);
      });
      gl.linkProgram(made);
      const at = {};
      for (let i = 0; i < gl.getProgramParameter(made, gl.ACTIVE_UNIFORMS); i++) {
        const { name } = gl.getActiveUniform(made, i);
        at[name] = gl.getUniformLocation(made, name);
      }
      return { made, at };
    };

    const card = program(`
      in vec2 spot; out vec2 uv; out float away;
      ${depthSource}
      uniform vec2 card, pointer; uniform float along, lens, grow;
      void main() {
        uv = spot;
        float s = along + (spot.x - .5) * card.x * (1. + grow * .25);
        float z = depth(s) * (1. - grow);
        away = smoothstep(.12, .62, z / focal);
        float w = 1. + z / focal;
        vec2 p = vec2(s, (spot.y - .5) * card.y * (1. + grow * .25) - card.y * .06) / w;
        // Under the pointer the surface swells towards the reader, like a drop of water.
        vec2 d = p - pointer;
        p += d * lens * exp(-dot(d, d) / (size.y * size.y * .022));
        gl_Position = vec4(p.x / size.x * 2. * w, -p.y / size.y * 2. * w, 0., w);
      }`, `
      in vec2 uv; in float away; out vec4 color;
      uniform sampler2D picture; uniform vec2 card; uniform float lit, shown, speed, ring;
      void main() {
        vec2 q = abs((uv - .5) * card) - card * .5 + 22.;
        float edge = length(max(q, 0.)) + min(max(q.x, q.y), 0.) - 22.;
        float inside = 1. - smoothstep(-1.2, .4, edge);
        vec3 c = texture(picture, uv).rgb;
        c.r = texture(picture, uv + vec2(speed, 0.)).r;
        float dark = away * (1. - lit * .75);
        float grey = dot(c, vec3(.3, .59, .11));
        c = mix(c, grey * vec3(.95, .17, .1), dark * .92) * (1. - dark * .38);
        c = mix(c, vec3(1., .42, .3), ring * smoothstep(-5., -3.5, edge));
        color = vec4(c, inside * shown);
      }`);

    const floor = program(`
      in vec2 spot; out vec2 at; uniform vec2 size;
      void main() { at = (spot - .5) * size; gl_Position = vec4(spot.x * 2. - 1., 1. - spot.y * 2., 0., 1.); }`, `
      in vec2 at; out vec4 color; uniform vec2 size; uniform float ground, shift, shown;
      float line(float v) { float w = fwidth(v); return 1. - smoothstep(0., 1.5, abs(fract(v - .5) - .5) / max(w, 1e-5)); }
      void main() {
        vec3 c = vec3(.02, .012, .012);
        // A low red glow behind the strip.
        vec2 g = vec2(at.x / size.x * .9, (at.y - size.y * .06) / size.y * 1.35);
        c += vec3(.34, .035, .018) * exp(-dot(g, g) * 9.) * .62;
        if (at.y > 1.) {
          float deep = ground / at.y;
          float across = (at.x + size.x * .14) * deep + shift;
          float grid = max(line(across / 150.), line(deep * 5.2));
          c += vec3(.72, .12, .07) * grid * smoothstep(4.6, 1.1, deep) * .3;
        }
        color = vec4(c * shown, 1.);
      }`);

    const grid = new Float32Array((COLS + 1) * (ROWS + 1) * 2);
    for (let y = 0, i = 0; y <= ROWS; y++) for (let x = 0; x <= COLS; x++) { grid[i++] = x / COLS; grid[i++] = y / ROWS; }
    const order = [];
    for (let y = 0; y < ROWS; y++) for (let x = 0; x < COLS; x++) {
      const a = y * (COLS + 1) + x, b = a + COLS + 1;
      order.push(a, b, a + 1, a + 1, b, b + 1);
    }
    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, grid, gl.STATIC_DRAW);
    gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(order), gl.STATIC_DRAW);
    [card, floor].forEach(({ made }) => {
      const spot = gl.getAttribLocation(made, 'spot');
      gl.enableVertexAttribArray(spot);
      gl.vertexAttribPointer(spot, 2, gl.FLOAT, false, 0, 0);
    });
    gl.enable(gl.BLEND);
    gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);

    // ---------- Each card is painted once: picture, shade, title, arrow ----------
    const smooth = gl.getExtension('EXT_texture_filter_anisotropic');
    const cards = links.map((link, index) => ({ link, index, lit: 0, shown: 0, ready: false, texture: gl.createTexture() }));
    const paint = item => {
      const image = item.link.querySelector('img');
      const sheet = document.createElement('canvas');
      const wide = sheet.width = 1260, high = sheet.height = 900, unit = wide / 560;
      const pen = sheet.getContext('2d');
      const scale = Math.max(wide / image.naturalWidth, high / image.naturalHeight);
      const w = image.naturalWidth * scale, h = image.naturalHeight * scale;
      pen.drawImage(image, 'fromLeft' in item.link.dataset ? 0 : (wide - w) / 2, (high - h) * Number(item.link.dataset.focus) / 100, w, h);
      const shade = pen.createLinearGradient(0, high, 0, high * .45);
      shade.addColorStop(0, 'rgba(8,3,2,.94)'); shade.addColorStop(.42, 'rgba(8,3,2,.6)'); shade.addColorStop(1, 'rgba(8,3,2,0)');
      pen.fillStyle = shade; pen.fillRect(0, 0, wide, high);

      const room = wide - 110 * unit;
      const title = item.link.querySelector('.work-title').textContent;
      let type = 27 * unit;
      do { pen.font = `500 ${type}px Manrope, sans-serif`; pen.letterSpacing = `${-.04 * type}px`; type *= .96; } while (pen.measureText(title).width > room && type > 14 * unit);
      pen.fillStyle = '#fff'; pen.fillText(title, 26 * unit, high - 49 * unit);
      pen.font = `500 ${14.5 * unit}px Manrope, sans-serif`; pen.letterSpacing = '0px';
      pen.fillStyle = '#e0cfc7'; pen.fillText(item.link.querySelector('.work-kind').textContent, 27 * unit, high - 25 * unit);

      const x = wide - 42 * unit, y = high - 42 * unit;
      pen.fillStyle = '#cf3522'; pen.beginPath(); pen.arc(x, y, 17 * unit, 0, TAU); pen.fill();
      pen.strokeStyle = '#fff'; pen.lineWidth = 1.8 * unit; pen.lineCap = pen.lineJoin = 'round';
      pen.beginPath(); pen.moveTo(x - 6 * unit, y); pen.lineTo(x + 6 * unit, y); pen.moveTo(x + 1.5 * unit, y - 4.5 * unit); pen.lineTo(x + 6 * unit, y); pen.lineTo(x + 1.5 * unit, y + 4.5 * unit); pen.stroke();

      gl.bindTexture(gl.TEXTURE_2D, item.texture);
      gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, sheet);
      gl.generateMipmap(gl.TEXTURE_2D);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
      if (smooth) gl.texParameterf(gl.TEXTURE_2D, smooth.TEXTURE_MAX_ANISOTROPY_EXT, 8);
      item.ready = true;
      wake();
    };
    const type = Promise.all([document.fonts.load('500 27px Manrope'), document.fonts.ready]).catch(() => {});
    cards.forEach(item => {
      const image = item.link.querySelector('img');
      image.loading = 'eager';
      Promise.all([image.decode(), type]).then(() => paint(item), () => { item.link.hidden = true; });
    });

    // ---------- State ----------
    let wide = 0, high = 0, cardW = 0, cardH = 0, step = 0;
    const first = count > 2 ? 1 : 0;                       // open with a neighbour on both sides
    let place = calm ? first : first - 1.15, goal = first, speed = 0;   // position along the strip, in cards
    let pointer = { x: 0, y: 0, in: false }, eye = { x: 0, y: 0 }, lens = 0;
    let over = null, held = null, focused = null, chosen = null, grow = 0, shown = 0;
    let frame = 0, before = 0;

    const focal = () => wide * .95;
    const swing = () => .34;
    const near = () => wide * (-.17 + eye.x / wide * .1);
    const depth = s => focal() * (.24 - swing() * Math.cos((s - near()) * TAU / (wide * 1.5)));
    const resize = () => {
      const dpr = Math.min(devicePixelRatio || 1, 2);
      wide = innerWidth; high = innerHeight;
      canvas.width = Math.round(wide * dpr); canvas.height = Math.round(high * dpr);
      cardH = Math.min(high * .56, wide * .34); cardW = cardH * RATIO; step = cardW * 1.035;
      wake();
    };
    // Where a card sits: the strip has no ends, so every card takes the turn closest to the middle.
    const alongOf = item => {
      const from = item.index - place, half = count / 2;
      return (((from + half) % count + count) % count - half) * step - wide * .02;
    };
    const cardAt = (x, y) => cards.find(item => {
      if (!item.ready) return false;
      // Find the point of the strip under x, then compare heights there.
      const middle = alongOf(item), left = middle - cardW / 2, right = middle + cardW / 2;
      const project = s => s / (1 + depth(s) / focal());
      if (x < project(left) || x > project(right)) return false;
      let a = left, b = right;
      for (let i = 0; i < 14; i++) { const m = (a + b) / 2; project(m) < x ? a = m : b = m; }
      const w = 1 + depth(a) / focal();
      return y > (-.56 * cardH) / w && y < (.44 * cardH) / w;
    }) || null;

    const draw = now => {
      const beat = Math.min((now - before) / 16.7 || 1, 3); before = now;
      const ease = (value, to, rate) => calm ? to : value + (to - value) * (1 - Math.pow(1 - rate, beat));
      const was = place;
      place = ease(place, goal, .075);
      speed = ease(speed, (place - was) / beat, .3);
      shown = ease(shown, 1, .05);
      eye.x = ease(eye.x, pointer.in ? pointer.x : 0, .06);
      eye.y = ease(eye.y, pointer.in ? pointer.y : 0, .1);
      lens = ease(lens, pointer.in && over && !held && !calm ? .3 : 0, .07);
      over = pointer.in && !held && !chosen ? cardAt(pointer.x, pointer.y) : over;
      canvas.classList.toggle('is-over', Boolean(over) && !held);
      if (chosen) grow = ease(grow, 1, .11);

      gl.viewport(0, 0, canvas.width, canvas.height);
      gl.useProgram(floor.made);
      gl.uniform2f(floor.at.size, wide, high);
      gl.uniform1f(floor.at.ground, high * .5);
      gl.uniform1f(floor.at.shift, place * step);
      gl.uniform1f(floor.at.shown, shown * (1 - grow));
      gl.drawElements(gl.TRIANGLES, order.length, gl.UNSIGNED_SHORT, 0);

      gl.useProgram(card.made);
      gl.uniform2f(card.at.size, wide, high);
      gl.uniform2f(card.at.card, cardW, cardH);
      gl.uniform2f(card.at.pointer, eye.x, eye.y);
      gl.uniform1f(card.at.focal, focal());
      gl.uniform1f(card.at.swing, swing());
      gl.uniform1f(card.at.near, near());
      gl.uniform1f(card.at.lens, lens);
      gl.uniform1f(card.at.speed, Math.max(-.02, Math.min(.02, speed * .12)));
      let moving = Math.abs(goal - place) > .0004 || Math.abs(lens - (over && pointer.in && !calm ? .3 : 0)) > .002 || shown < .995 || chosen
        || Math.abs(eye.x - (pointer.in ? pointer.x : 0)) + Math.abs(eye.y - (pointer.in ? pointer.y : 0)) > .5;
      cards.forEach(item => {
        if (!item.ready) return;
        const lit = item === over || item === focused || item === chosen ? 1 : 0;
        item.lit = ease(item.lit, lit, .09);
        item.shown = ease(item.shown, 1, .045);
        moving ||= Math.abs(item.lit - lit) > .004 || item.shown < .995;
        const along = alongOf(item), mine = item === chosen ? grow : 0;
        if (Math.abs(along) > wide * 1.6) return;
        gl.uniform1f(card.at.along, along * (1 - mine));
        gl.uniform1f(card.at.grow, mine);
        gl.uniform1f(card.at.lit, item.lit);
        gl.uniform1f(card.at.shown, item.shown * (chosen && item !== chosen ? 1 - grow : 1));
        gl.uniform1f(card.at.ring, item === focused ? 1 : 0);
        gl.bindTexture(gl.TEXTURE_2D, item.texture);
        gl.drawElements(gl.TRIANGLES, order.length, gl.UNSIGNED_SHORT, 0);
      });
      frame = moving && !document.hidden && !phone.matches ? requestAnimationFrame(draw) : 0;
    };
    const wake = () => { if (!frame && wide) { before = performance.now(); frame = requestAnimationFrame(draw); } };

    // ---------- Turning it ----------
    const usable = () => stage.dataset.showing !== 'full' && !phone.matches && !profile.open && !chosen;
    addEventListener('wheel', event => {
      if (!usable() || event.ctrlKey) return;
      event.preventDefault();
      const lines = event.deltaMode === 1 ? 32 : event.deltaMode === 2 ? high : 1;
      const by = Math.abs(event.deltaX) > Math.abs(event.deltaY) ? event.deltaX : event.deltaY;
      goal += by * lines / step * .85;
      wake();
    }, { passive: false });
    addEventListener('keydown', event => {
      const way = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key];
      if (!way || !usable() || event.altKey || event.ctrlKey || event.metaKey) return;
      event.preventDefault();
      goal = Math.round(goal) + way;
      wake();
    });
    const at = event => { pointer = { x: event.clientX - wide / 2, y: event.clientY - high / 2, in: event.pointerType !== 'touch' }; };
    addEventListener('pointermove', event => {
      at(event);
      if (held) {
        const moved = event.clientX - held.x;
        if (Math.abs(moved) > 5) held.dragged = true;
        if (held.dragged) goal = held.goal - moved * 1.25 / step;
      }
      wake();
    }, { passive: true });
    document.documentElement.addEventListener('pointerleave', () => { pointer.in = false; over = null; wake(); });
    canvas.addEventListener('pointerdown', event => {
      if (event.button || !usable()) return;
      at(event);
      held = { x: event.clientX, goal, dragged: false, card: cardAt(pointer.x, pointer.y) };
      canvas.setPointerCapture(event.pointerId);
      canvas.classList.add('is-held');
      wake();
    });
    const release = event => {
      if (!held) return;
      const { dragged, card: pressed } = held;
      held = null;
      canvas.classList.remove('is-held');
      if (event.type === 'pointerup' && !dragged && pressed) open(pressed, event.ctrlKey || event.metaKey);
      wake();
    };
    canvas.addEventListener('pointerup', release);
    canvas.addEventListener('pointercancel', release);
    canvas.addEventListener('auxclick', event => {
      at(event);
      const pressed = event.button === 1 && cardAt(pointer.x, pointer.y);
      if (pressed) open(pressed, true);
    });
    const open = (item, apart) => {
      if (apart) { window.open(item.link.href, '_blank', 'noopener'); return; }
      chosen = item;
      wake();
      setTimeout(() => { location.href = item.link.href; }, calm ? 0 : 480);
    };

    // The keyboard goes through the real links, and the strip brings the focused one to the middle.
    cards.forEach(item => {
      item.link.addEventListener('focus', () => {
        if (!item.link.matches(':focus-visible')) return;
        focused = item;
        goal = item.index + Math.round((goal - item.index) / count) * count;
        wake();
      });
      item.link.addEventListener('blur', () => { focused = null; wake(); });
    });

    addEventListener('resize', resize);
    addEventListener('pageshow', () => { chosen = null; grow = 0; wake(); });
    document.addEventListener('visibilitychange', wake);
    canvas.addEventListener('webglcontextlost', () => { stage.classList.remove('has-canvas'); canvas.hidden = true; });
    resize();
  };

  const suit = () => { start(); if (gl) { canvas.hidden = phone.matches; stage.classList.toggle('has-canvas', !phone.matches); } };
  phone.addEventListener('change', suit);
  suit();
})();
