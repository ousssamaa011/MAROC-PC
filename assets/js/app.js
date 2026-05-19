/* ═══════════════════════════════════════════════════════════
   MAROC PC — app.js
   Core: API, UI, Cursor, Loader, Scroll, Reveal, Events
═══════════════════════════════════════════════════════════ */

'use strict';

/* ── API WRAPPER ─────────────────────────────────────────── */
const API = {
  base: 'api',

  async request(endpoint, method = 'GET', body = null) {
    const opts = {
      method,
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
    };
    if (body) opts.body = JSON.stringify(body);
    try {
      const res  = await fetch(`${this.base}/${endpoint}`, opts);
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Erreur serveur');
      return data.data;
    } catch (err) {
      throw err;
    }
  },

  get(endpoint)         { return this.request(endpoint, 'GET'); },
  post(endpoint, body)  { return this.request(endpoint, 'POST', body); },
  put(endpoint, body)   { return this.request(endpoint, 'PUT', body); },
  delete(endpoint)      { return this.request(endpoint, 'DELETE'); },
};

/* ── TOAST ───────────────────────────────────────────────── */
const Toast = {
  container: null,
  init() { this.container = document.getElementById('toast-container'); },
  show(msg, type = 'success', duration = 3800) {
    const t = document.createElement('div');
    t.className = 'toast';
    t.innerHTML = `<div class="toast-dot ${type}"></div><span class="toast-msg">${msg}</span>`;
    this.container.appendChild(t);
    requestAnimationFrame(() => requestAnimationFrame(() => t.classList.add('show')));
    setTimeout(() => {
      t.classList.remove('show');
      setTimeout(() => t.remove(), 500);
    }, duration);
  },
  success(m) { this.show(m, 'success'); },
  error(m)   { this.show(m, 'error'); },
  info(m)    { this.show(m, 'info'); },
  warn(m)    { this.show(m, 'warn'); },
};

/* ── CURSOR ──────────────────────────────────────────────── */
const Cursor = {
  dot: null, ring: null,
  mx: 0, my: 0, rx: 0, ry: 0,
  init() {
    this.dot  = document.getElementById('cursor-dot');
    this.ring = document.getElementById('cursor-ring');
    if (window.matchMedia('(pointer:coarse)').matches) {
      this.dot.style.display = 'none';
      this.ring.style.display = 'none';
      document.body.style.cursor = 'auto';
      return;
    }
    document.addEventListener('mousemove', e => { this.mx = e.clientX; this.my = e.clientY; });
    document.addEventListener('mousedown', () => document.body.classList.add('cursor-click'));
    document.addEventListener('mouseup',   () => document.body.classList.remove('cursor-click'));
    this._bindHover();
    this._loop();
  },
  _bindHover() {
    const HOVER = 'a,button,.product-card,.bento-card,.device-card,.issue-card,.chat-fab,.cart-item,.admin-link,.acc-tab,.action-btn';
    document.addEventListener('mouseover', e => {
      if (e.target.closest(HOVER)) document.body.classList.add('cursor-hover');
    });
    document.addEventListener('mouseout', e => {
      if (e.target.closest(HOVER)) document.body.classList.remove('cursor-hover');
    });
  },
  _loop() {
    this.rx += (this.mx - this.rx) * 0.12;
    this.ry += (this.my - this.ry) * 0.12;
    if (this.dot) {
      this.dot.style.left  = this.mx + 'px';
      this.dot.style.top   = this.my + 'px';
    }
    if (this.ring) {
      this.ring.style.left = this.rx + 'px';
      this.ring.style.top  = this.ry + 'px';
    }
    requestAnimationFrame(() => this._loop());
  },
};

/* ── MAGNETIC BUTTONS ────────────────────────────────────── */
const Magnetic = {
  init() {
    document.addEventListener('mousemove', e => {
      document.querySelectorAll('.btn-magnetic').forEach(btn => {
        const r = btn.getBoundingClientRect();
        const cx = r.left + r.width  / 2;
        const cy = r.top  + r.height / 2;
        const dx = e.clientX - cx;
        const dy = e.clientY - cy;
        const dist = Math.sqrt(dx * dx + dy * dy);
        if (dist < 80) {
          const strength = (80 - dist) / 80;
          btn.style.transform = `translate(${dx * strength * 0.35}px, ${dy * strength * 0.35}px)`;
        } else if (!btn.classList.contains('btn-full')) {
          btn.style.transform = '';
        }
      });
    });
  },
};

/* ── RIPPLE ──────────────────────────────────────────────── */
const Ripple = {
  init() {
    document.addEventListener('click', e => {
      const btn = e.target.closest('.btn');
      if (!btn) return;
      const r = btn.getBoundingClientRect();
      const el = document.createElement('span');
      el.className = 'ripple-effect';
      el.style.left = (e.clientX - r.left - 30) + 'px';
      el.style.top  = (e.clientY - r.top  - 30) + 'px';
      btn.appendChild(el);
      setTimeout(() => el.remove(), 700);
    });
  },
};

/* ── LOADER ──────────────────────────────────────────────── */
const Loader = {
  el: null, bar: null, pct: null, progress: 0,
  init() {
    this.el  = document.getElementById('loader');
    this.bar = document.getElementById('loaderBar');
    this.pct = document.getElementById('loaderPct');
    this._animate();
  },
  _animate() {
    const steps = [
      { target: 30,  delay: 400 },
      { target: 65,  delay: 800 },
      { target: 90,  delay: 1200 },
      { target: 100, delay: 1700 },
    ];
    steps.forEach(({ target, delay }) => {
      setTimeout(() => {
        this.progress = target;
        if (this.bar) this.bar.style.width = target + '%';
        if (this.pct) this.pct.textContent = target + '%';
        if (target === 100) setTimeout(() => this.done(), 300);
      }, delay);
    });
  },
  done() {
    if (!this.el) return;
    this.el.classList.add('done');
    setTimeout(() => { if (this.el) this.el.remove(); }, 900);
    // Trigger hero reveal
    document.querySelectorAll('[data-reveal]').forEach(el => {
      if (el.closest('#view-home')) setTimeout(() => el.classList.add('revealed'), 200);
    });
    // Start counter animations
    setTimeout(() => CountUp.start(), 600);
  },
};

/* ── COUNT UP ANIMATION ──────────────────────────────────── */
const CountUp = {
  start() {
    document.querySelectorAll('[data-count]').forEach(el => {
      const target = parseInt(el.dataset.count, 10);
      const duration = 1800;
      const start = performance.now();
      const update = (now) => {
        const elapsed = now - start;
        const progress = Math.min(elapsed / duration, 1);
        const ease = 1 - Math.pow(1 - progress, 4); // ease-out quart
        el.textContent = Math.round(ease * target).toLocaleString('fr-FR');
        if (progress < 1) requestAnimationFrame(update);
      };
      requestAnimationFrame(update);
    });
  },
};

/* ── SCROLL PROGRESS ─────────────────────────────────────── */
const ScrollProgress = {
  el: null,
  init() {
    this.el = document.getElementById('scroll-progress');
    window.addEventListener('scroll', () => this._update(), { passive: true });
  },
  _update() {
    const scrolled = window.scrollY;
    const total    = document.documentElement.scrollHeight - window.innerHeight;
    if (!this.el || total <= 0) return;
    this.el.style.width = Math.min((scrolled / total) * 100, 100) + '%';
  },
};

/* ── NAV SCROLL BEHAVIOR ─────────────────────────────────── */
const Nav = {
  el: null,
  init() {
    this.el = document.getElementById('nav');
    window.addEventListener('scroll', () => {
      this.el.classList.toggle('scrolled', window.scrollY > 60);
    }, { passive: true });

    // Nav link clicks
    document.querySelectorAll('[data-nav]').forEach(el => {
      el.addEventListener('click', () => {
        const path   = el.dataset.nav;
        const filter = el.dataset.filter || '';
        Router.navigate(path, filter);
        // Close mobile menu if open
        MobileMenu.close();
      });
    });

    // Auth button
    document.getElementById('nav-auth-btn')?.addEventListener('click', () => AuthModal.open());

    // Cart button
    document.getElementById('nav-cart-btn')?.addEventListener('click', () => CartDrawer.open());

    // Burger
    document.getElementById('nav-burger')?.addEventListener('click', () => MobileMenu.toggle());
  },
  setActive(path) {
    document.querySelectorAll('.nav-links a').forEach(a => {
      a.classList.toggle('active', a.id === `nl-${path}`);
    });
  },
};

/* ── LANGUAGE SWITCHER ─────────────────────────────────────── */
const Lang = {
  current: 'fr',
  strings: {
    fr: {
      home: "Accueil", catalog: "Catalogue", promos: "Promos 🔥", repair: "Réparation",
      account: "Mon Compte", admin: "Admin ⚡",
      login: "Se connecter", cart: "Panier", 
      flag: "🇫🇷", code: "FR"
    },
    en: {
      home: "Home", catalog: "Catalog", promos: "Deals 🔥", repair: "Repair",
      account: "My Account", admin: "Admin ⚡",
      login: "Sign In", cart: "Cart",
      flag: "🇬🇧", code: "EN"
    },
    ar: {
      home: "الرئيسية", catalog: "الكتالوج", promos: "عروض 🔥", repair: "إصلاح",
      account: "حسابي", admin: "الإدارة ⚡",
      login: "تسجيل الدخول", cart: "السلة",
      flag: "🇲🇦", code: "AR"
    },
    es: {
      home: "Inicio", catalog: "Catálogo", promos: "Ofertas 🔥", repair: "Reparación",
      account: "Mi Cuenta", admin: "Admin ⚡",
      login: "Iniciar sesión", cart: "Carrito",
      flag: "🇪🇸", code: "ES"
    }
  },
  init() {
    const saved = localStorage.getItem('mpc_lang');
    if (saved && this.strings[saved]) this.current = saved;
    this._apply();

    document.querySelectorAll('.lang-option').forEach(opt => {
      opt.addEventListener('click', (e) => {
        this.current = e.target.dataset.lang;
        localStorage.setItem('mpc_lang', this.current);
        this._apply();
      });
    });
  },
  _apply() {
    const t = this.strings[this.current];
    document.getElementById('nl-home').textContent = t.home;
    document.getElementById('nl-catalog').textContent = t.catalog;
    document.getElementById('nl-promos').textContent = t.promos;
    document.getElementById('nl-repairs').textContent = t.repair;
    document.getElementById('nl-account').textContent = t.account;
    document.getElementById('nl-admin').textContent = t.admin;
    
    const authBtn = document.getElementById('nav-auth-btn');
    if (authBtn && !Auth.user) authBtn.textContent = t.login;

    document.getElementById('lang-flag').textContent = t.flag;
    document.getElementById('lang-code').textContent = t.code;

    document.querySelectorAll('.lang-option').forEach(opt => {
      opt.classList.toggle('active', opt.dataset.lang === this.current);
    });

    document.documentElement.lang = this.current;
    document.body.dir = this.current === 'ar' ? 'rtl' : 'ltr';
  }
};

/* ── THEME TOGGLE ──────────────────────────────────────────── */
const Theme = {
  dark: true,
  init() {
    const saved = localStorage.getItem('mpc_theme');
    if (saved === 'light') { this.dark = false; this._apply(); }
    const toggle = document.getElementById('theme-toggle');
    if (toggle) toggle.addEventListener('click', () => this.toggle());
  },
  toggle() {
    this.dark = !this.dark;
    this._apply();
    localStorage.setItem('mpc_theme', this.dark ? 'dark' : 'light');
    Toast.info(this.dark ? '🌙 Mode sombre activé' : '☀️ Mode clair activé');
  },
  _apply() {
    document.documentElement.setAttribute('data-theme', this.dark ? 'dark' : 'light');
  }
};

/* ── MOBILE MENU ─────────────────────────────────────────── */
const MobileMenu = {
  el: null,
  init() {
    this.el = document.getElementById('mobile-menu');
    document.querySelectorAll('.mobile-menu a').forEach(a => {
      a.addEventListener('click', () => this.close());
    });
  },
  toggle() { this.el.classList.toggle('open'); },
  open()   { this.el.classList.add('open'); },
  close()  { this.el.classList.remove('open'); },
};

/* ── SCROLL REVEAL ───────────────────────────────────────── */
const Reveal = {
  observer: null,
  init() {
    this.observer = new IntersectionObserver(
      entries => entries.forEach(e => {
        if (e.isIntersecting) {
          e.target.classList.add('revealed');
          this.observer.unobserve(e.target);
        }
      }),
      { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
    );
    this.observe();
  },
  observe() {
    document.querySelectorAll('[data-reveal]:not(.revealed)').forEach(el => {
      this.observer.observe(el);
    });
  },
};

/* ── UTILITY FUNCTIONS ───────────────────────────────────── */
const Fmt = {
  price(n)  { return Number(n).toLocaleString('fr-FR') + ' MAD'; },
  date(d)   { return new Date(d).toLocaleDateString('fr-FR', { day:'2-digit', month:'short', year:'numeric' }); },
  datetime(d){ return new Date(d).toLocaleDateString('fr-FR', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' }); },
  status(s) {
    const map = {
      pending:           '⏳ En attente',
      confirmed:         '✅ Confirmée',
      processing:        '⚙️ En cours',
      shipped:           '🚚 Expédiée',
      delivered:         '📦 Livrée',
      cancelled:         '❌ Annulée',
      submitted:         '📤 Soumise',
      diagnosed:         '🔍 Diagnostiquée',
      awaiting_approval: '⏸️ En attente approbation',
      in_progress:       '🔧 En réparation',
      waiting_parts:     '📦 Attente pièces',
      ready:             '✅ Prête',
    };
    return map[s] || s;
  },
  device(d) {
    const map = { pc:'🖥️ PC Bureau', laptop:'💻 Laptop', smartphone:'📱 Smartphone', tablet:'📱 Tablette', monitor:'🖥️ Écran', printer:'🖨️ Imprimante', console:'🎮 Console', other:'🔌 Autre' };
    return map[d] || d;
  },
  category(c) {
    const map = { laptop:'💻 Laptop', desktop:'🖥️ PC Bureau', gpu:'🎮 Carte Graphique', monitor:'🖥️ Écran', peripheral:'⌨️ Périphérique', component:'💾 Composant', smartphone:'📱 Smartphone', tablet:'📱 Tablette' };
    return map[c] || c;
  },
  badge(b) {
    const map = { new:'badge-new', hot:'badge-hot', promo:'badge-promo', low:'badge-low' };
    return map[b] || '';
  },
  badgeText(b) {
    const map = { new:'Nouveau', hot:'🔥 HOT', promo:'Promo', low:'Stock faible' };
    return map[b] || '';
  },
};

/* ── PRODUCT CARD BUILDER ────────────────────────────────── */
function buildProductCard(p) {
  const hasPromo = p.original_price && p.original_price > p.price;
  const stockClass = p.stock === 0 ? 'out' : p.stock <= 5 ? 'low' : '';
  const stockText  = p.stock === 0 ? '❌ Rupture de stock' : p.stock <= 5 ? `⚠️ ${p.stock} restants` : `✓ En stock`;

  const card = document.createElement('div');
  card.className = 'product-card';
  card.dataset.id = p.id;
  card.innerHTML = `
    <div class="product-img">
      ${p.badge ? `<div class="product-badge ${Fmt.badge(p.badge)}">${Fmt.badgeText(p.badge)}</div>` : ''}
      ${p.image_emoji || '🖥️'}
    </div>
    <div class="product-body">
      <div class="product-name">${p.name}</div>
      <div class="product-desc">${p.description || ''}</div>
      <div class="product-footer">
        <div>
          <div class="product-price">${Fmt.price(p.price)}</div>
          ${hasPromo ? `<div class="product-price-old">${Fmt.price(p.original_price)}</div>` : ''}
          <div class="product-stock ${stockClass}">${stockText}</div>
        </div>
        <button class="product-add-btn" title="Ajouter au panier" ${p.stock===0?'disabled':''}>+</button>
      </div>
    </div>`;

  card.addEventListener('click', e => {
    if (e.target.classList.contains('product-add-btn')) {
      e.stopPropagation();
      if (p.stock > 0) Cart.add(p);
    } else {
      ProductModal.open(p);
    }
  });
  return card;
}

/* ── PRODUCT DETAIL MODAL ────────────────────────────────── */
const ProductModal = {
  overlay: null, inner: null,
  init() {
    this.overlay = document.getElementById('product-modal');
    this.inner   = document.getElementById('product-modal-inner');
    this.overlay.addEventListener('click', e => {
      if (e.target === this.overlay) this.close();
    });
  },
  open(p) {
    const hasPromo = p.original_price && p.original_price > p.price;
    const discount = hasPromo ? Math.round((1 - p.price / p.original_price) * 100) : 0;
    this.inner.innerHTML = `
      <button class="modal-close" id="prod-modal-close">✕</button>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem">
        <div style="background:var(--elevated);border-radius:var(--radius-lg);display:flex;align-items:center;justify-content:center;font-size:6rem;min-height:280px;position:relative">
          ${p.badge ? `<div class="product-badge ${Fmt.badge(p.badge)}" style="position:absolute;top:12px;left:12px">${Fmt.badgeText(p.badge)}</div>` : ''}
          ${p.image_emoji || '🖥️'}
        </div>
        <div style="display:flex;flex-direction:column;gap:1rem">
          <div class="section-label" style="align-self:flex-start">${Fmt.category(p.category)}</div>
          <h2 style="font-size:1.5rem;font-weight:800;line-height:1.2">${p.name}</h2>
          <p style="color:var(--text-muted);font-size:0.9375rem;line-height:1.7">${p.description || ''}</p>
          <div style="display:flex;align-items:flex-end;gap:1rem;flex-wrap:wrap">
            <div class="product-price" style="font-size:1.75rem">${Fmt.price(p.price)}</div>
            ${hasPromo ? `<div class="product-price-old" style="font-size:1rem">${Fmt.price(p.original_price)}</div><span class="product-badge badge-promo">-${discount}%</span>` : ''}
          </div>
          <div class="product-stock ${p.stock===0?'out':p.stock<=5?'low':''}" style="font-size:0.875rem">
            ${p.stock===0?'❌ Rupture de stock':p.stock<=5?`⚠️ Plus que ${p.stock} en stock`:`✓ ${p.stock} en stock`}
          </div>
          ${p.specs ? `<div style="background:var(--elevated);border-radius:var(--radius-md);padding:1rem;font-size:0.8125rem;color:var(--text-muted)"><strong style="color:var(--text)">Specs:</strong><br>${typeof p.specs==='string'?p.specs:JSON.stringify(p.specs)}</div>` : ''}
          <button class="btn btn-primary btn-full btn-magnetic" id="prod-add-btn" ${p.stock===0?'disabled':''}>
            ${p.stock===0 ? '❌ Rupture de stock' : 'Ajouter au panier'}
          </button>
        </div>
      </div>`;
    this.overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
    document.getElementById('prod-modal-close')?.addEventListener('click', () => this.close());
    document.getElementById('prod-add-btn')?.addEventListener('click', () => {
      Cart.add(p);
      this.close();
    });
  },
  close() {
    this.overlay.classList.remove('open');
    document.body.style.overflow = '';
  },
};

/* ── MODAL OVERLAY CLOSE ON CLICK ────────────────────────── */
function initModalClose(id) {
  const el = document.getElementById(id);
  if (!el) return;
  el.addEventListener('click', e => { if (e.target === el) el.classList.remove('open'); });
}

/* ── HELPER: render skeleton cards ──────────────────────── */
function renderSkeletons(grid, count = 4) {
  grid.innerHTML = '';
  for (let i = 0; i < count; i++) {
    const div = document.createElement('div');
    div.innerHTML = `
      <div class="product-card">
        <div class="skeleton" style="height:200px;border-radius:var(--radius-lg) var(--radius-lg) 0 0"></div>
        <div class="product-body">
          <div class="skeleton" style="height:16px;margin-bottom:8px;border-radius:4px"></div>
          <div class="skeleton" style="height:12px;width:70%;border-radius:4px;margin-bottom:1rem"></div>
          <div style="display:flex;justify-content:space-between;align-items:center">
            <div class="skeleton" style="height:20px;width:30%;border-radius:4px"></div>
            <div class="skeleton" style="height:38px;width:38px;border-radius:50%"></div>
          </div>
        </div>
      </div>`;
    grid.appendChild(div.firstElementChild);
  }
}

/* ── GLOBAL INITIALISATION ───────────────────────────────── */
document.addEventListener('DOMContentLoaded', async () => {
  Toast.init();
  Theme.init();
  Lang.init();
  Cursor.init();
  Magnetic.init();
  Ripple.init();
  Loader.init();
  ScrollProgress.init();
  Nav.init();
  MobileMenu.init();
  Reveal.init();
  ProductModal.init();

  // Close modals on overlay click
  ['auth-modal', 'checkout-modal', 'product-modal', 'user-profile-modal'].forEach(initModalClose);

  // Init auth first (needs session info)
  await Auth.init();

  // Init cart
  Cart.init();

  // Init router (render correct view)
  Router.init();

  // Init chatbot
  Agent.init();
});
