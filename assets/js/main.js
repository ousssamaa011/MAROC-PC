/**
 * MAROC PC – OMNI – Global JavaScript Utilities
 * Shared across all pages
 */

'use strict';

/* ═══════════════════════════════════════════════════════
   OMNI NAMESPACE
═══════════════════════════════════════════════════════ */
window.OMNI = {

  // ── Config ────────────────────────────────────────
  config: {
    apiBase:     '/api',
    storageKey:  'mpc_',
  },

  // ── State ─────────────────────────────────────────
  state: {
    isLoggedIn:  false,
    isPremium:   false,
    isAdmin:     false,
    cartCount:   0,
    lang:        'fr',
    theme:       'dark',
  },

  /* ─── Init ─────────────────────────────────────── */
  init() {
    // Merge PHP-injected state
    if (window.MPC) Object.assign(this.state, window.MPC);

    this._restoreTheme();
    this._restoreLang();
    this._initScrollReveal();
    this._initHeader();
    this._initCursor();
    this._initParticles();
    this._updateCartBadge(this.state.cartCount);

    // Keyboard shortcuts
    document.addEventListener('keydown', e => {
      if ((e.ctrlKey || e.metaKey) && e.key === 'k') { e.preventDefault(); this.focusSearch(); }
      if (e.key === 'Escape') this.closeAllModals();
    });

    // Click outside to close dropdowns
    document.addEventListener('click', e => {
      if (!e.target.closest('.lang-selector'))     document.getElementById('lang-dropdown')?.classList.remove('show');
      if (!e.target.closest('.header-search'))     document.getElementById('search-dropdown')?.classList.remove('show');
    });
  },

  /* ─── Theme ────────────────────────────────────── */
  _restoreTheme() {
    const saved = localStorage.getItem(this.config.storageKey + 'theme');
    if (saved) {
      document.documentElement.setAttribute('data-theme', saved);
      this.state.theme = saved;
      const icon = document.getElementById('theme-icon');
      if (icon) icon.className = saved === 'light' ? 'fas fa-sun' : 'fas fa-moon';
    }
  },

  toggleTheme() {
    const isDark = document.documentElement.getAttribute('data-theme') !== 'light';
    const next = isDark ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    this.state.theme = next;
    localStorage.setItem(this.config.storageKey + 'theme', next);
    const icon = document.getElementById('theme-icon');
    if (icon) icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
  },

  /* ─── Language ─────────────────────────────────── */
  _restoreLang() {
    const saved = localStorage.getItem(this.config.storageKey + 'lang');
    if (saved) this._applyLang(saved);
  },

  setLang(lang, flag) {
    this._applyLang(lang, flag);
    localStorage.setItem(this.config.storageKey + 'lang', lang);
    document.cookie = `mpc_lang=${lang}; path=/; max-age=${30*86400}; SameSite=Strict`;
    this.toast(`🌐 Langue : ${lang.toUpperCase()}`, 'info');
  },

  _applyLang(lang, flag) {
    const flags = { fr:'🇫🇷', en:'🇬🇧', ar:'🇲🇦', es:'🇪🇸' };
    document.documentElement.setAttribute('lang', lang);
    document.documentElement.setAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');
    const flagEl  = document.getElementById('lang-flag');
    const codeEl  = document.getElementById('lang-code');
    const dropEl  = document.getElementById('lang-dropdown');
    if (flagEl) flagEl.textContent = flag || flags[lang] || '🌐';
    if (codeEl) codeEl.textContent = lang.toUpperCase();
    if (dropEl) dropEl.classList.remove('show');
    this.state.lang = lang;
    this._translatePage(lang);
  },

  _translatePage(lang) {
    const T = window.OMNI_STRINGS?.[lang] || {};
    document.querySelectorAll('[data-i18n]').forEach(el => {
      const key = el.getAttribute('data-i18n');
      if (T[key]) el.textContent = T[key];
    });
    document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
      const key = el.getAttribute('data-i18n-placeholder');
      if (T[key]) el.placeholder = T[key];
    });
  },

  /* ─── Scroll Reveal ────────────────────────────── */
  _initScrollReveal() {
    const observer = new IntersectionObserver(entries => {
      entries.forEach((entry, i) => {
        if (entry.isIntersecting) {
          const delay = parseFloat(entry.target.getAttribute('data-delay') || 0);
          setTimeout(() => {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
          }, delay * 1000);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

    document.querySelectorAll('[data-reveal]').forEach((el, i) => {
      if (!el.style.transitionDelay) el.style.transitionDelay = (i * 0.04) + 's';
      observer.observe(el);
    });
  },

  /* ─── Header ───────────────────────────────────── */
  _initHeader() {
    const header = document.getElementById('site-header');
    if (!header) return;
    window.addEventListener('scroll', () => {
      header.classList.toggle('scrolled', window.scrollY > 20);
    }, { passive: true });
  },

  /* ─── Custom Cursor ────────────────────────────── */
  _initCursor() {
    const dot  = document.getElementById('cursor-dot');
    const ring = document.getElementById('cursor-ring');
    if (!dot || !ring || window.innerWidth < 768) return;

    let mx = 0, my = 0, rx = 0, ry = 0;
    document.addEventListener('mousemove', e => {
      mx = e.clientX; my = e.clientY;
      dot.style.left = mx + 'px'; dot.style.top = my + 'px';
    });
    const animRing = () => {
      rx += (mx - rx) * 0.12; ry += (my - ry) * 0.12;
      ring.style.left = rx + 'px'; ring.style.top = ry + 'px';
      requestAnimationFrame(animRing);
    };
    animRing();
  },

  /* ─── Particles ─────────────────────────────────── */
  _initParticles() {
    const canvas = document.getElementById('particles-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    let W, H, pts = [];

    const resize = () => { W = canvas.width = innerWidth; H = canvas.height = innerHeight; };
    resize(); window.addEventListener('resize', resize);

    for (let i = 0; i < 60; i++) pts.push({
      x: Math.random() * 2000, y: Math.random() * 1000,
      vx: (Math.random() - 0.5) * 0.3, vy: (Math.random() - 0.5) * 0.3,
      r: Math.random() * 1.5 + 0.4, alpha: Math.random() * 0.4 + 0.15
    });

    const draw = () => {
      ctx.clearRect(0, 0, W, H);
      for (const p of pts) {
        p.x += p.vx; p.y += p.vy;
        if (p.x < 0) p.x = W; if (p.x > W) p.x = 0;
        if (p.y < 0) p.y = H; if (p.y > H) p.y = 0;
        ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
        ctx.fillStyle = `rgba(0,229,255,${p.alpha})`; ctx.fill();
      }
      for (let i = 0; i < pts.length; i++) {
        for (let j = i + 1; j < pts.length; j++) {
          const dx = pts[i].x - pts[j].x, dy = pts[i].y - pts[j].y;
          const d = Math.sqrt(dx*dx + dy*dy);
          if (d < 120) {
            ctx.beginPath(); ctx.moveTo(pts[i].x, pts[i].y); ctx.lineTo(pts[j].x, pts[j].y);
            ctx.strokeStyle = `rgba(0,229,255,${(1 - d/120) * 0.1})`; ctx.lineWidth = 0.5; ctx.stroke();
          }
        }
      }
      requestAnimationFrame(draw);
    };
    draw();
  },

  /* ─── Cart ──────────────────────────────────────── */
  _updateCartBadge(n) {
    const badge = document.getElementById('cart-badge');
    if (!badge) return;
    badge.style.display = n > 0 ? 'flex' : 'none';
    badge.textContent = n > 9 ? '9+' : n;
  },

  async addToCart(service, itemId, qty = 1, price = 0, options = {}) {
    try {
      const res = await fetch(`${this.config.apiBase}/cart.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'add', service, item_id: itemId, qty, price, ...options })
      });
      const data = await res.json();
      if (data.success) {
        this._updateCartBadge(data.cart_count);
        this.toast('✅ Article ajouté au panier', 'success');
      } else {
        this.toast(data.message || 'Connexion requise', 'error');
      }
      return data;
    } catch {
      this.toast('Erreur réseau', 'error');
      return { success: false };
    }
  },

  async getCartCount() {
    try {
      const res = await fetch(`${this.config.apiBase}/cart_count.php`);
      const data = await res.json();
      this._updateCartBadge(data.count || 0);
    } catch { /* silent */ }
  },

  /* ─── Auth ──────────────────────────────────────── */
  openAuth()     { document.getElementById('auth-modal')?.classList.add('open'); },
  closeAuth()    { document.getElementById('auth-modal')?.classList.remove('open'); },

  openRegister() {
    this.openAuth();
    document.getElementById('panel-login')?.style.setProperty('display', 'none');
    document.getElementById('panel-register')?.style.setProperty('display', '');
  },

  async logout() {
    try {
      await fetch(`${this.config.apiBase}/auth.php`, {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'logout' })
      });
    } catch { /* silent */ }
    window.location.href = '/';
  },

  /* ─── Modal ─────────────────────────────────────── */
  closeAllModals() {
    document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
    document.body.style.overflow = '';
  },

  /* ─── Toast ─────────────────────────────────────── */
  toast(message, type = 'info', duration = 3500) {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      container.className = 'toast-container';
      document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    const icons = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `<span>${icons[type] || 'ℹ️'}</span><span>${message}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
      toast.style.animation = 'slide-up 0.3s reverse both';
      setTimeout(() => toast.remove(), 300);
    }, duration);
  },

  /* ─── Confirm Dialog ────────────────────────────── */
  confirm(message) {
    return new Promise(resolve => {
      const overlay = document.createElement('div');
      overlay.className = 'modal-overlay open';
      overlay.style.zIndex = '9998';
      overlay.innerHTML = `
        <div class="modal-box" style="max-width:380px;text-align:center">
          <p style="font-size:0.95rem;margin-bottom:24px;line-height:1.6">${message}</p>
          <div style="display:flex;gap:10px;justify-content:center">
            <button class="btn btn-secondary" id="confirm-no">Annuler</button>
            <button class="btn btn-primary" id="confirm-yes">Confirmer</button>
          </div>
        </div>`;
      document.body.appendChild(overlay);
      overlay.querySelector('#confirm-yes').onclick = () => { overlay.remove(); resolve(true); };
      overlay.querySelector('#confirm-no').onclick  = () => { overlay.remove(); resolve(false); };
    });
  },

  /* ─── Search ────────────────────────────────────── */
  focusSearch() {
    const s = document.getElementById('global-search');
    if (s) { s.focus(); s.select(); }
  },

  /* ─── Utilities ─────────────────────────────────── */
  formatPrice(amount) {
    return Number(amount).toLocaleString('fr-MA') + ' DH';
  },

  formatDate(dateStr) {
    return new Date(dateStr).toLocaleDateString('fr-MA', { day: '2-digit', month: '2-digit', year: 'numeric' });
  },

  debounce(fn, delay = 300) {
    let timer;
    return (...args) => { clearTimeout(timer); timer = setTimeout(() => fn(...args), delay); };
  },

  copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => this.toast('📋 Copié !', 'success'));
  },

  scrollTo(id) {
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  },

  /* ─── Counter Animation ─────────────────────────── */
  animateCounter(el, target, duration = 1800) {
    let start = null;
    const step = ts => {
      if (!start) start = ts;
      const p = Math.min((ts - start) / duration, 1);
      const eased = 1 - Math.pow(1 - p, 4);
      el.textContent = Math.floor(eased * target);
      if (p < 1) requestAnimationFrame(step);
      else el.textContent = target >= 1000 ? target.toLocaleString('fr-FR') + '+' : target + '+';
    };
    requestAnimationFrame(step);
  },

  /* ─── Star Rating Renderer ──────────────────────── */
  renderStars(rating, maxStars = 5) {
    return Array.from({ length: maxStars }, (_, i) => {
      if (rating >= i + 1) return '<i class="fas fa-star"></i>';
      if (rating > i) return '<i class="fas fa-star-half-alt"></i>';
      return '<i class="far fa-star"></i>';
    }).join('');
  },

  /* ─── API Helper ────────────────────────────────── */
  async api(endpoint, method = 'GET', body = null) {
    const options = {
      method,
      headers: { 'Content-Type': 'application/json' },
    };
    if (body) options.body = JSON.stringify(body);

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    if (csrfToken) options.headers['X-CSRF-Token'] = csrfToken;

    const res = await fetch(`${this.config.apiBase}/${endpoint}`, options);
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    return res.json();
  },
};

/* ═══════════════════════════════════════════════════════
   DOM READY
═══════════════════════════════════════════════════════ */
document.addEventListener('DOMContentLoaded', () => {
  OMNI.init();

  // Page load fade-in
  document.body.style.opacity = '0';
  document.body.style.transition = 'opacity 0.4s ease';
  requestAnimationFrame(() => requestAnimationFrame(() => { document.body.style.opacity = '1'; }));

  // Lazy init counters when hero stats visible
  const statsEl = document.querySelector('.hero-stats');
  if (statsEl) {
    const statsObs = new IntersectionObserver(entries => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          document.querySelectorAll('[data-count]').forEach(el => {
            OMNI.animateCounter(el, +el.dataset.count);
          });
          statsObs.disconnect();
        }
      });
    }, { threshold: 0.5 });
    statsObs.observe(statsEl);
  }
});

/* ═══════════════════════════════════════════════════════
   GLOBAL SHORTCUTS
═══════════════════════════════════════════════════════ */
window.toggleTheme   = () => OMNI.toggleTheme();
window.setLang       = (l, f) => OMNI.setLang(l, f);
window.openAuth      = () => OMNI.openAuth();
window.closeAuth     = () => OMNI.closeAuth();
window.openRegister  = () => OMNI.openRegister();
window.toggleCart    = () => window.location.href = '/panier.html';
window.omniToast     = (m, t) => OMNI.toast(m, t);
