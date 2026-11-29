/* Drape: cloth physics for the page. Every [data-cloth] element is redrawn as a hanging piece of fabric
   by one WebGL canvas. Verlet integration in 3D (z gives the folds their shading), pins along the top,
   wind, scroll inertia, brushing and grabbing with a mouse, a flick on touch.
   The element keeps its real content underneath for accessibility and as the no-WebGL fallback. */
(() => {
  const RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const canvas = document.createElement('canvas');
  const gl = !RM && (canvas.getContext('webgl', { premultipliedAlpha: false, antialias: true }) || canvas.getContext('experimental-webgl'));
  window.Drape = { enabled: !!gl, cloths: [] };
  if (!gl) return;
  canvas.className = 'drape-canvas';
  canvas.setAttribute('aria-hidden', 'true');
  document.body.prepend(canvas);
  document.documentElement.classList.add('has-drape');

  const VS = `attribute vec2 p; attribute vec2 uv; attribute vec3 n; uniform vec2 res; varying vec2 vUv; varying vec3 vN;
    void main(){ vUv = uv; vN = n; vec2 c = p / res * 2.0 - 1.0; gl_Position = vec4(c.x, -c.y, 0.0, 1.0); }`;
  const FS = `precision mediump float; uniform sampler2D tex; uniform float sheen; varying vec2 vUv; varying vec3 vN;
    void main(){ vec3 N = normalize(vN); vec3 L = normalize(vec3(-0.35, -0.55, 1.0));
      float d = dot(N, L); float light = 0.76 + 0.36 * d;
      vec3 H = normalize(L + vec3(0.0, 0.0, 1.0)); float s = pow(max(dot(N, H), 0.0), 28.0) * sheen;
      vec4 c = texture2D(tex, vUv); gl_FragColor = vec4(min(c.rgb * light + s, vec3(1.0)), 1.0); }`;
  const sh = (type, src) => { const s = gl.createShader(type); gl.shaderSource(s, src); gl.compileShader(s); return s; };
  const prog = gl.createProgram();
  gl.attachShader(prog, sh(gl.VERTEX_SHADER, VS)); gl.attachShader(prog, sh(gl.FRAGMENT_SHADER, FS)); gl.linkProgram(prog); gl.useProgram(prog);
  const loc = { p: gl.getAttribLocation(prog, 'p'), uv: gl.getAttribLocation(prog, 'uv'), n: gl.getAttribLocation(prog, 'n'), res: gl.getUniformLocation(prog, 'res'), sheen: gl.getUniformLocation(prog, 'sheen') };
  gl.enable(gl.BLEND); gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
  const uintOK = !!gl.getExtension('OES_element_index_uint');

  let dpr = 1, W = 0, H = 0;
  function resize() {
    dpr = Math.min(devicePixelRatio || 1, 1.75);
    W = innerWidth; H = innerHeight;
    canvas.width = Math.round(W * dpr); canvas.height = Math.round(H * dpr);
    canvas.style.width = W + 'px'; canvas.style.height = H + 'px';
  }
  resize(); addEventListener('resize', resize);

  class Cloth {
    constructor(el) {
      this.el = el;
      this.kind = el.dataset.cloth;            // sheet | banner | print | scarf
      this.sheen = parseFloat(el.dataset.sheen || '0.08');
      this.tex = gl.createTexture();
      gl.bindTexture(gl.TEXTURE_2D, this.tex);
      gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, new Uint8Array([255, 255, 255, 255]));
      for (const [k, v] of [[gl.TEXTURE_MIN_FILTER, gl.LINEAR], [gl.TEXTURE_MAG_FILTER, gl.LINEAR], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE]]) gl.texParameteri(gl.TEXTURE_2D, k, v);
      this.source = null; this.live = false;
      this.buf = { p: gl.createBuffer(), uv: gl.createBuffer(), n: gl.createBuffer(), i: gl.createBuffer() };
      this.w = 0; this.h = 0; this.grab = -1;
      new ResizeObserver(() => this.build()).observe(el);
      this.build();
    }
    setSource(src, live) { this.source = src; this.live = !!live; this.upload(); }
    upload() {
      const s = this.source; if (!s) return;
      if (s.tagName === 'VIDEO' && s.readyState < 2) return;
      if (s.tagName === 'IMG' && !(s.complete && s.naturalWidth)) return;
      gl.bindTexture(gl.TEXTURE_2D, this.tex);
      gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false);
      try { gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, s); } catch (e) { /* tainted or not ready */ }
    }
    build() {
      const r = this.el.getBoundingClientRect();
      const w = r.width, h = r.height; if (w < 4 || h < 4) return;
      if (Math.abs(w - this.w) < 1 && Math.abs(h - this.h) < 1 && this.pos) return;
      this.w = w; this.h = h;
      const target = this.kind === 'sheet' ? (W < 700 ? 22 : 38) : this.kind === 'banner' ? (W < 700 ? 22 : 40) : 16;
      const cols = Math.max(8, Math.round(target)), rows = Math.max(6, Math.round(cols * h / w));
      const N = cols * rows;
      Object.assign(this, { cols, rows, N, sx: w / (cols - 1), sy: h / (rows - 1) });
      this.pos = new Float32Array(N * 3); this.prev = new Float32Array(N * 3); this.nrm = new Float32Array(N * 3);
      this.screen = new Float32Array(N * 2); this.pin = new Uint8Array(N);
      const uv = new Float32Array(N * 2);
      for (let j = 0; j < rows; j++) for (let i = 0; i < cols; i++) {
        const k = j * cols + i;
        this.pos[k * 3] = this.prev[k * 3] = i * this.sx;
        this.pos[k * 3 + 1] = this.prev[k * 3 + 1] = j * this.sy;
        uv[k * 2] = i / (cols - 1); uv[k * 2 + 1] = j / (rows - 1);
      }
      // where the fabric is held
      const every = this.kind === 'banner' ? Math.max(3, Math.round(cols / 6)) : 0;
      for (let i = 0; i < cols; i++) {
        if (this.kind === 'sheet') this.pin[i] = 1;
        else if (this.kind === 'banner') this.pin[i] = i % every === 0 || i === cols - 1 ? 1 : 0;
        else this.pin[i] = i === 0 || i === cols - 1 ? 1 : 0;
      }
      this.pins = []; for (let i = 0; i < cols; i++) if (this.pin[i]) this.pins.push(i);
      // constraints: structural plus a little shear so it keeps its shape
      const c = [];
      for (let j = 0; j < rows; j++) for (let i = 0; i < cols; i++) {
        const k = j * cols + i;
        if (i < cols - 1) c.push(k, k + 1, this.sx);
        if (j < rows - 1) c.push(k, k + cols, this.sy);
        if (i < cols - 1 && j < rows - 1) c.push(k, k + cols + 1, Math.hypot(this.sx, this.sy));
      }
      this.con = new Float32Array(c);
      const idx = [];
      for (let j = 0; j < rows - 1; j++) for (let i = 0; i < cols - 1; i++) { const k = j * cols + i; idx.push(k, k + 1, k + cols, k + 1, k + cols + 1, k + cols); }
      this.count = idx.length;
      this.idxType = N > 65535 && uintOK ? gl.UNSIGNED_INT : gl.UNSIGNED_SHORT;
      gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, this.buf.i); gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, this.idxType === gl.UNSIGNED_INT ? new Uint32Array(idx) : new Uint16Array(idx), gl.STATIC_DRAW);
      gl.bindBuffer(gl.ARRAY_BUFFER, this.buf.uv); gl.bufferData(gl.ARRAY_BUFFER, uv, gl.STATIC_DRAW);
      gl.bindBuffer(gl.ARRAY_BUFFER, this.buf.p); gl.bufferData(gl.ARRAY_BUFFER, this.screen.byteLength, gl.DYNAMIC_DRAW);
      gl.bindBuffer(gl.ARRAY_BUFFER, this.buf.n); gl.bufferData(gl.ARRAY_BUFFER, this.nrm.byteLength, gl.DYNAMIC_DRAW);
      this.lastTop = null;
    }
    step(dt, t, gust) {
      const { pos, prev, pin, N, cols } = this;
      const g = this.kind === 'sheet' ? 520 : 900;
      const damp = this.kind === 'sheet' ? 0.975 : 0.985;
      const dt2 = dt * dt;
      // scroll inertia: the free fabric lags behind the page
      const top = this.rect.top;
      const lag = this.lastTop == null ? 0 : Math.max(-60, Math.min(60, this.lastTop - top));
      this.lastTop = top;
      const windK = this.kind === 'sheet' ? 140 : 260;
      for (let k = 0; k < N; k++) {
        if (pin[k]) continue;
        const o = k * 3, x = pos[o], y = pos[o + 1], z = pos[o + 2];
        const vx = (x - prev[o]) * damp, vy = (y - prev[o + 1]) * damp, vz = (z - prev[o + 2]) * damp;
        prev[o] = x; prev[o + 1] = y; prev[o + 2] = z;
        const depth = y / this.h;
        const wz = windK * depth * (Math.sin(t * 1.3 + x * 0.012) + 0.6 * Math.sin(t * 0.73 + y * 0.017 + x * 0.004) + gust);
        const wx = windK * 0.25 * depth * Math.sin(t * 0.9 + y * 0.01);
        pos[o] = x + vx + wx * dt2;
        pos[o + 1] = y + vy + g * dt2 + lag * 0.28 * depth;
        pos[o + 2] = z + vz + wz * dt2 - z * 0.02;
      }
      if (this.grab >= 0) { const o = this.grab * 3; pos[o] = this.gx; pos[o + 1] = this.gy; pos[o + 2] = 40; }
      const con = this.con;
      for (let it = 0; it < 4; it++) {
        for (let c = 0; c < con.length; c += 3) {
          const a = con[c] * 3, b = con[c + 1] * 3, rest = con[c + 2];
          const dx = pos[b] - pos[a], dy = pos[b + 1] - pos[a + 1], dz = pos[b + 2] - pos[a + 2];
          const d = Math.sqrt(dx * dx + dy * dy + dz * dz) || 1e-6;
          const diff = (d - rest) / d;
          const pa = pin[con[c]], pb = pin[con[c + 1]];
          const ka = pa ? 0 : pb ? 1 : 0.5, kb = pb ? 0 : pa ? 1 : 0.5;
          pos[a] += dx * diff * ka; pos[a + 1] += dy * diff * ka; pos[a + 2] += dz * diff * ka;
          pos[b] -= dx * diff * kb; pos[b + 1] -= dy * diff * kb; pos[b + 2] -= dz * diff * kb;
        }
        for (let i = 0; i < cols; i++) if (pin[i]) { const o = i * 3; pos[o] = i * this.sx; pos[o + 1] = 0; pos[o + 2] = 0; }
      }
    }
    brush(px, py, vx, vy, strength) {
      const { pos, prev, N } = this; const R = this.kind === 'sheet' ? 140 : 90;
      for (let k = 0; k < N; k++) {
        if (this.pin[k]) continue;
        const o = k * 3, dx = pos[o] - px, dy = pos[o + 1] - py, d = Math.sqrt(dx * dx + dy * dy);
        if (d > R) continue;
        const f = (1 - d / R) * strength;
        prev[o] -= vx * 0.012 * f; prev[o + 1] -= vy * 0.012 * f; prev[o + 2] -= (Math.abs(vx) + Math.abs(vy)) * 0.02 * f;
      }
    }
    nearest(px, py) {
      let best = -1, bd = 90 * 90;
      for (let k = 0; k < this.N; k++) { if (this.pin[k]) continue; const dx = this.pos[k * 3] - px, dy = this.pos[k * 3 + 1] - py, d = dx * dx + dy * dy; if (d < bd) { bd = d; best = k; } }
      return best;
    }
    draw() {
      const { pos, nrm, screen, cols, rows, N, rect } = this;
      const cx = this.w / 2, cy = this.h / 2;
      for (let j = 0; j < rows; j++) for (let i = 0; i < cols; i++) {
        const k = j * cols + i, o = k * 3;
        const kl = j * cols + Math.max(0, i - 1), kr = j * cols + Math.min(cols - 1, i + 1), ku = Math.max(0, j - 1) * cols + i, kd = Math.min(rows - 1, j + 1) * cols + i;
        const ux = pos[kr * 3] - pos[kl * 3], uy = pos[kr * 3 + 1] - pos[kl * 3 + 1], uz = pos[kr * 3 + 2] - pos[kl * 3 + 2];
        const wx = pos[kd * 3] - pos[ku * 3], wy = pos[kd * 3 + 1] - pos[ku * 3 + 1], wz = pos[kd * 3 + 2] - pos[ku * 3 + 2];
        let nx = uy * wz - uz * wy, ny = uz * wx - ux * wz, nz = ux * wy - uy * wx;
        const l = Math.sqrt(nx * nx + ny * ny + nz * nz) || 1; nrm[o] = nx / l; nrm[o + 1] = ny / l; nrm[o + 2] = nz / l;
        const persp = 1 + pos[o + 2] * 0.0007;
        screen[k * 2] = (rect.left + cx + (pos[o] - cx) * persp) * dpr;
        screen[k * 2 + 1] = (rect.top + pos[o + 1] * persp) * dpr;
      }
      if (this.live) this.upload();
      gl.bindBuffer(gl.ARRAY_BUFFER, this.buf.p); gl.bufferSubData(gl.ARRAY_BUFFER, 0, screen);
      gl.vertexAttribPointer(loc.p, 2, gl.FLOAT, false, 0, 0); gl.enableVertexAttribArray(loc.p);
      gl.bindBuffer(gl.ARRAY_BUFFER, this.buf.n); gl.bufferSubData(gl.ARRAY_BUFFER, 0, nrm);
      gl.vertexAttribPointer(loc.n, 3, gl.FLOAT, false, 0, 0); gl.enableVertexAttribArray(loc.n);
      gl.bindBuffer(gl.ARRAY_BUFFER, this.buf.uv); gl.vertexAttribPointer(loc.uv, 2, gl.FLOAT, false, 0, 0); gl.enableVertexAttribArray(loc.uv);
      gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, this.buf.i);
      gl.bindTexture(gl.TEXTURE_2D, this.tex); gl.uniform1f(loc.sheen, this.sheen);
      gl.drawElements(gl.TRIANGLES, this.count, this.idxType, 0);
    }
  }

  const cloths = window.Drape.cloths;
  window.Drape.add = el => { const c = new Cloth(el); cloths.push(c); return c; };

  // pointer: brush with a mouse, hold to grab; a tap on touch sends a ripple
  let lx = 0, ly = 0, lt = 0, grabbed = null, downAt = null;
  const hit = (x, y) => { for (let i = cloths.length - 1; i >= 0; i--) { const c = cloths[i], r = c.rect; if (r && x >= r.left && x <= r.right && y >= r.top && y <= r.top + c.h + 40) return c; } return null; };
  addEventListener('pointermove', e => {
    const now = performance.now(), dt = Math.max(8, now - lt) / 1000;
    const vx = (e.clientX - lx) / dt, vy = (e.clientY - ly) / dt;
    lx = e.clientX; ly = e.clientY; lt = now;
    if (grabbed) { grabbed.gx = e.clientX - grabbed.rect.left; grabbed.gy = e.clientY - grabbed.rect.top; if (downAt && Math.hypot(e.clientX - downAt[0], e.clientY - downAt[1]) > 6) window.Drape.dragged = true; return; }
    if (e.pointerType !== 'mouse') return;
    const c = hit(e.clientX, e.clientY);
    if (c && Math.abs(vx) + Math.abs(vy) < 8000) c.brush(e.clientX - c.rect.left, e.clientY - c.rect.top, vx, vy, 1);
  }, { passive: true });
  addEventListener('pointerdown', e => {
    const c = hit(e.clientX, e.clientY); if (!c) return;
    const px = e.clientX - c.rect.left, py = e.clientY - c.rect.top;
    window.Drape.dragged = false;
    if (e.pointerType === 'touch') { c.brush(px, py, 0, 1600, 1.6); return; }
    const k = c.nearest(px, py); if (k < 0) return;
    grabbed = c; c.grab = k; c.gx = px; c.gy = py; downAt = [e.clientX, e.clientY];
    document.documentElement.classList.add('is-grabbing');
  });
  const release = () => { if (grabbed) { grabbed.grab = -1; grabbed = null; } downAt = null; document.documentElement.classList.remove('is-grabbing'); };
  addEventListener('pointerup', release); addEventListener('pointercancel', release);
  addEventListener('click', e => { if (window.Drape.dragged) { e.preventDefault(); e.stopPropagation(); window.Drape.dragged = false; } }, true);

  // one frame loop for everything
  let last = performance.now(), gust = 0, lastY = scrollY;
  addEventListener('scroll', () => { gust = Math.max(-1.5, Math.min(1.5, gust + (scrollY - lastY) * 0.004)); lastY = scrollY; }, { passive: true });
  function frame(now) {
    const dt = Math.min(1 / 30, (now - last) / 1000); last = now;
    gust *= 0.94;
    gl.viewport(0, 0, canvas.width, canvas.height);
    gl.clearColor(0, 0, 0, 0); gl.clear(gl.COLOR_BUFFER_BIT);
    gl.uniform2f(loc.res, canvas.width, canvas.height);
    const t = now / 1000;
    for (const c of cloths) {
      c.rect = c.el.getBoundingClientRect();
      if (!c.pos || c.rect.bottom < -200 || c.rect.top > H + 200) { c.lastTop = null; continue; }
      c.step(1 / 60, t, gust); if (dt > 1 / 45) c.step(1 / 60, t, gust);
      c.draw();
    }
    requestAnimationFrame(frame);
  }
  requestAnimationFrame(frame);
})();
