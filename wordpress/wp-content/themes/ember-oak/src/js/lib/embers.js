// Glowing ember particles on a small canvas (plain 2D canvas, a few KB).
// Paused when off screen or when the tab is hidden; never started under reduced motion.
export function startEmbers(canvas) {
  const ctx = canvas.getContext('2d');
  if (!ctx) return () => {};
  const dpr = Math.min(window.devicePixelRatio || 1, 1.5);
  const count = window.innerWidth < 700 ? 28 : 60;
  let w = 0;
  let h = 0;
  let raf = 0;
  let running = false;
  let visible = true;
  let last = 0;
  const parts = [];

  const resize = () => {
    w = canvas.clientWidth;
    h = canvas.clientHeight;
    canvas.width = Math.round(w * dpr);
    canvas.height = Math.round(h * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  };
  const spawn = (p = {}, initial = false) => {
    p.x = Math.random() * w;
    p.y = initial ? Math.random() * h : h + 10;
    p.r = 0.6 + Math.random() * 2.2;
    p.vy = 18 + Math.random() * 45;
    p.vx = -8 + Math.random() * 16;
    p.life = 0;
    p.max = 3 + Math.random() * 5;
    p.hue = 18 + Math.random() * 22;
    p.wobble = Math.random() * Math.PI * 2;
    return p;
  };

  resize();
  for (let i = 0; i < count; i++) parts.push(spawn({}, true));

  const frame = (t) => {
    const dt = Math.min(0.05, (t - (last || t)) / 1000);
    last = t;
    ctx.clearRect(0, 0, w, h);
    ctx.globalCompositeOperation = 'lighter';
    for (const p of parts) {
      p.life += dt;
      p.wobble += dt * 2;
      p.y -= p.vy * dt;
      p.x += (p.vx + Math.sin(p.wobble) * 10) * dt;
      const k = 1 - p.life / p.max;
      if (k <= 0 || p.y < -10) { spawn(p); continue; }
      const glow = p.r * 5;
      const g = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, glow);
      g.addColorStop(0, `hsla(${p.hue}, 100%, 70%, ${0.9 * k})`);
      g.addColorStop(0.3, `hsla(${p.hue}, 95%, 55%, ${0.45 * k})`);
      g.addColorStop(1, 'hsla(20, 90%, 40%, 0)');
      ctx.fillStyle = g;
      ctx.beginPath();
      ctx.arc(p.x, p.y, glow, 0, Math.PI * 2);
      ctx.fill();
    }
    raf = requestAnimationFrame(frame);
  };
  const play = () => { if (!running && visible && !document.hidden) { running = true; last = 0; raf = requestAnimationFrame(frame); } };
  const pause = () => { running = false; cancelAnimationFrame(raf); };

  const io = new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; visible ? play() : pause(); });
  io.observe(canvas);
  const onVis = () => (document.hidden ? pause() : play());
  document.addEventListener('visibilitychange', onVis);
  window.addEventListener('resize', resize, { passive: true });
  canvas.dataset.embersRunning = '1';
  play();

  return () => {
    pause();
    io.disconnect();
    document.removeEventListener('visibilitychange', onVis);
    window.removeEventListener('resize', resize);
    ctx.clearRect(0, 0, w, h);
    delete canvas.dataset.embersRunning;
  };
}
