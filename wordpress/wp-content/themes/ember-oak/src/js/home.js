// Home page effects. Each one switches off under prefers-reduced-motion; nothing plays sound.
import { reducedMotion, onReducedMotionChange, saveData } from './lib/env.js';
import { openDialog, closeDialog } from './lib/dialog.js';

const idle = (fn, timeout = 2000) => ('requestIdleCallback' in window ? requestIdleCallback(fn, { timeout }) : setTimeout(fn, 300));
const afterLoad = (fn) => (document.readyState === 'complete' ? fn() : window.addEventListener('load', fn, { once: true }));

// ---------- 1. Hero video: poster first; video only with motion allowed and a decent connection ----------
const hero = document.querySelector('[data-hero]');
const video = document.querySelector('[data-hero-video]');
const toggle = document.querySelector('[data-video-toggle]');
let stopEmbers = null;

function startVideo() {
  if (!video || reducedMotion() || saveData()) return;
  const src = window.innerWidth >= 1000 && (window.devicePixelRatio || 1) <= 2 ? video.dataset.videoHd : video.dataset.videoSd;
  video.src = src;
  video.muted = true;
  video.addEventListener('playing', () => video.classList.add('is-playing'), { once: true });
  video.play().catch(() => {});
  toggle.hidden = false;
  // Pause when the hero scrolls away.
  new IntersectionObserver(([e]) => {
    if (toggle.getAttribute('aria-pressed') === 'true') return;
    e.isIntersecting ? video.play().catch(() => {}) : video.pause();
  }).observe(hero);
}

toggle?.addEventListener('click', () => {
  const paused = toggle.getAttribute('aria-pressed') === 'true';
  toggle.setAttribute('aria-pressed', paused ? 'false' : 'true');
  toggle.querySelector('[data-video-toggle-label]').textContent = paused ? 'Pause background video' : 'Play background video';
  if (paused) {
    video.play().catch(() => {});
    if (!stopEmbers) startParticles();
  } else {
    video.pause();
    stopEmbers?.();
    stopEmbers = null;
  }
});

// ---------- 2. Ember particles (lazy chunk, deferred to idle) ----------
function startParticles() {
  const canvas = document.querySelector('[data-embers]');
  if (!canvas) return;
  if (reducedMotion()) { canvas.remove(); return; }
  import('./lib/embers.js').then(({ startEmbers }) => { stopEmbers = startEmbers(canvas); });
}

afterLoad(() => idle(() => { startVideo(); startParticles(); }));

onReducedMotionChange((reduced) => {
  if (!reduced) return;
  video?.pause();
  video?.removeAttribute('src');
  video?.load();
  stopEmbers?.();
  stopEmbers = null;
});

// ---------- 3. Pinned story: GSAP ScrollTrigger + Lenis, loaded when the section approaches ----------
const story = document.querySelector('[data-story]');
async function enhanceStory() {
  if (!story || reducedMotion()) return;
  const [{ gsap }, { ScrollTrigger }, { default: Lenis }] = await Promise.all([
    import('gsap'),
    import('gsap/ScrollTrigger'),
    import('lenis'),
  ]);
  gsap.registerPlugin(ScrollTrigger);

  const lenis = new Lenis({ lerp: 0.12 });
  lenis.on('scroll', ScrollTrigger.update);
  gsap.ticker.add((time) => lenis.raf(time * 1000));
  gsap.ticker.lagSmoothing(0);

  story.classList.add('story--pinned');
  const steps = [...story.querySelectorAll('[data-story-step]')];
  const frames = [...story.querySelectorAll('[data-story-frame]')];
  const bar = story.querySelector('[data-story-progress]');
  let current = -1;
  const show = (i) => {
    if (i === current) return;
    current = i;
    steps.forEach((s, n) => s.classList.toggle('is-active', n === i));
    frames.forEach((f, n) => f.classList.toggle('is-active', n === i));
  };
  show(0);
  ScrollTrigger.create({
    trigger: story,
    start: 'top top',
    end: () => `+=${window.innerHeight * steps.length * 0.8}`,
    pin: true,
    scrub: true,
    onUpdate: (self) => {
      bar.style.transform = `scaleX(${self.progress})`;
      show(Math.min(steps.length - 1, Math.floor(self.progress * steps.length)));
    },
  });

  onReducedMotionChange((reduced) => {
    if (!reduced) return;
    ScrollTrigger.getAll().forEach((t) => t.kill(true));
    lenis.destroy();
    story.classList.remove('story--pinned');
  });
}
if (story && !reducedMotion()) {
  let started = false;
  const go = () => { if (!started) { started = true; enhanceStory(); } };
  new IntersectionObserver(([e], obs) => { if (e.isIntersecting) { obs.disconnect(); go(); } }, { rootMargin: '150% 0px' }).observe(story);
  afterLoad(() => setTimeout(() => idle(go), 3500));
}

// ---------- 4. Highlights carousel: swipe (native scroll-snap), buttons and arrow keys ----------
document.querySelectorAll('[data-carousel]').forEach((region) => {
  const track = region.querySelector('[data-carousel-track]');
  const section = region.closest('section');
  const prev = section.querySelector('[data-carousel-prev]');
  const next = section.querySelector('[data-carousel-next]');
  const step = () => (track.querySelector('.carousel__item')?.getBoundingClientRect().width || 300) + 24;
  const go = (dir) => track.scrollBy({ left: dir * step(), behavior: reducedMotion() ? 'auto' : 'smooth' });
  const update = () => {
    prev.disabled = track.scrollLeft <= 4;
    next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
  };
  prev.addEventListener('click', () => go(-1));
  next.addEventListener('click', () => go(1));
  region.addEventListener('keydown', (e) => {
    if (e.target.closest('input, select, textarea')) return;
    if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
    if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
  });
  track.addEventListener('scroll', () => requestAnimationFrame(update), { passive: true });
  update();
});

// ---------- 5. Gallery lightbox ----------
const lightbox = document.querySelector('[data-lightbox]');
if (lightbox) {
  const items = [...document.querySelectorAll('[data-lightbox-item]')];
  const img = lightbox.querySelector('[data-lightbox-img]');
  const cap = lightbox.querySelector('[data-lightbox-caption]');
  let index = 0;
  const show = (i) => {
    index = (i + items.length) % items.length;
    img.src = items[index].dataset.full;
    img.alt = items[index].dataset.caption;
    cap.textContent = `${items[index].dataset.caption} (${index + 1} of ${items.length})`;
  };
  items.forEach((item, i) => item.addEventListener('click', () => { show(i); openDialog(lightbox, { opener: item, focus: lightbox.querySelector('[data-lightbox-next]') }); }));
  lightbox.querySelector('[data-lightbox-prev]').addEventListener('click', () => show(index - 1));
  lightbox.querySelector('[data-lightbox-next]').addEventListener('click', () => show(index + 1));
  lightbox.querySelector('[data-lightbox-close]').addEventListener('click', () => closeDialog(lightbox));
  lightbox.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowRight') show(index + 1);
    if (e.key === 'ArrowLeft') show(index - 1);
  });
}
