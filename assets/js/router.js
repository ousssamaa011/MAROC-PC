/* ═══════════════════════════════════════════════════════════
   MAROC PC — router.js
   Client-side SPA router with cinematic page transitions
═══════════════════════════════════════════════════════════ */

const Router = {
  current: '',
  transition: null,
  isAnimating: false,

  init() {
    this.transition = document.getElementById('page-transition');

    // Handle browser back/forward
    window.addEventListener('popstate', e => {
      const state = e.state || {};
      this._render(state.path || 'home', state.filter || '', false);
    });

    // Read initial path from URL hash
    const hash   = window.location.hash.replace('#', '') || 'home';
    const [path, filter] = hash.split(':');
    this._render(path, filter || '', false);
  },

  navigate(path, filter = '') {
    if (this.isAnimating) return;
    if (path === this.current && !filter) return;

    // Push to history
    const url = filter ? `#${path}:${filter}` : (path && path !== 'home') ? `#${path}` : '#';
    history.pushState({ path, filter }, '', url);

    this._render(path, filter, true);
  },

  async _render(path, filter, animate) {
    if (animate) {
      await this._transitionIn();
    }

    // Hide all views
    document.querySelectorAll('.view, .view-admin').forEach(v => {
      v.classList.remove('active');
      v.style.display = '';
    });

    // Update nav
    Nav.setActive(path);

    // Show/hide footer
    const footer = document.getElementById('main-footer');
    footer.style.display = path === 'admin' ? 'none' : '';

    this.current = path;

    // Render view
    switch (path) {
      case 'home':
      case '':
        this._show('view-home');
        await Landing.render();
        break;

      case 'catalog':
        this._show('view-catalog');
        await Catalog.render(filter);
        break;

      case 'promos':
        this._show('view-catalog');
        await Catalog.render('', 'promo');
        // Update page header
        const ch = document.querySelector('#view-catalog .page-header h1');
        if (ch) ch.textContent = 'Promotions du moment.';
        break;

      case 'repairs':
        this._show('view-repairs');
        await Repairs.render();
        break;

      case 'cart':
        this._show('view-cart');
        Cart.renderPage();
        break;

      case 'account':
        this._show('view-account');
        Account.render();
        break;

      case 'admin':
        if (!Auth.user || Auth.user.role !== 'admin') {
          Toast.error('Accès réservé aux administrateurs.');
          this._render('home', '', false);
          return;
        }
        document.getElementById('view-admin').classList.add('active');
        document.getElementById('view-admin').style.display = 'flex';
        await Admin.render();
        break;

      default:
        this._show('view-home');
        await Landing.render();
    }

    // Scroll top
    window.scrollTo({ top: 0, behavior: 'instant' });

    // Trigger reveals for new view
    setTimeout(() => {
      Reveal.observe();
      // Trigger visible ones immediately
      document.querySelectorAll('[data-reveal]:not(.revealed)').forEach(el => {
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.9) el.classList.add('revealed');
      });
    }, 80);

    if (animate) {
      await this._transitionOut();
    }
  },

  _show(id) {
    const el = document.getElementById(id);
    if (el) {
      el.classList.add('active');
      el.style.display = '';
    }
  },

  _transitionIn() {
    return new Promise(resolve => {
      this.isAnimating = true;
      this.transition.classList.add('in');
      setTimeout(resolve, 480);
    });
  },

  _transitionOut() {
    return new Promise(resolve => {
      this.transition.classList.remove('in');
      this.transition.classList.add('out');
      setTimeout(() => {
        this.transition.classList.remove('out');
        this.isAnimating = false;
        resolve();
      }, 500);
    });
  },
};

/* ── LANDING PAGE RENDERER ────────────────────────────────── */
const Landing = {
  rendered: false,

  async render() {
    if (this.rendered) return;
    this.rendered = true;

    // Load featured products (hot badge)
    const featGrid  = document.getElementById('featured-grid');
    const promoGrid = document.getElementById('promo-grid');

    renderSkeletons(featGrid, 4);
    renderSkeletons(promoGrid, 4);

    try {
      const [featured, promos] = await Promise.all([
        API.get('products.php?badge=hot&limit=4'),
        API.get('products.php?badge=promo&limit=4'),
      ]);

      featGrid.innerHTML = '';
      (featured.products || []).forEach(p => featGrid.appendChild(buildProductCard(p)));

      promoGrid.innerHTML = '';
      (promos.products || []).forEach(p => promoGrid.appendChild(buildProductCard(p)));
    } catch (err) {
      featGrid.innerHTML  = '<p style="color:var(--text-muted);padding:2rem;text-align:center">Erreur de chargement. Vérifiez votre connexion.</p>';
      promoGrid.innerHTML = '';
    }

    // Bento card clicks
    document.querySelectorAll('[data-action="goto-repairs"]').forEach(el => {
      el.addEventListener('click', () => Router.navigate('repairs'));
    });
  },
};
