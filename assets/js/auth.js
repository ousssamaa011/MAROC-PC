/* ═══════════════════════════════════════════════════════════
   MAROC PC — auth.js
   Authentication: login, register, logout, session, account
═══════════════════════════════════════════════════════════ */

const Auth = {
  user: null,

  async init() {
    try {
      this.user = await API.get('auth.php?action=me');
    } catch {
      this.user = null;
    }
    this._updateNav();
    this._bindModal();
  },

  _updateNav() {
    const authBtn   = document.getElementById('nav-auth-btn');
    const userInfo  = document.getElementById('nav-user-info');
    const avatarWrap= document.getElementById('nav-avatar-wrap');
    const nlAccount = document.getElementById('nl-account');
    const nlAdmin   = document.getElementById('nl-admin');
    const mobAdmin  = document.getElementById('mob-admin-li');

    if (this.user) {
      authBtn?.style.setProperty('display', 'none');
      userInfo && (userInfo.style.display = 'flex');
      const initials = this.user.name.split(' ').map(w => w[0]).join('').toUpperCase().slice(0, 2);
      if (avatarWrap) avatarWrap.innerHTML = `<div class="nav-avatar" title="${this.user.name}">${initials}</div>`;
      nlAccount?.classList.remove('nav-hidden');
      if (this.user.role === 'admin') {
        nlAdmin?.classList.remove('nav-hidden');
        mobAdmin && (mobAdmin.style.display = '');
      }
      // Click on avatar → account
      avatarWrap?.addEventListener('click', () => Router.navigate('account'));
    } else {
      authBtn && (authBtn.style.display = '');
      userInfo && (userInfo.style.display = 'none');
      nlAccount?.classList.add('nav-hidden');
      nlAdmin?.classList.add('nav-hidden');
      mobAdmin && (mobAdmin.style.display = 'none');
    }
  },

  _bindModal() {
    // Login form
    document.getElementById('login-btn')?.addEventListener('click', () => this.login());
    document.getElementById('login-email')?.addEventListener('keydown', e => { if (e.key === 'Enter') this.login(); });
    document.getElementById('login-pwd')?.addEventListener('keydown', e => { if (e.key === 'Enter') this.login(); });

    // Register form
    document.getElementById('register-btn')?.addEventListener('click', () => this.register());

    // Switch panels
    document.getElementById('show-register')?.addEventListener('click', () => {
      document.getElementById('auth-login-panel').style.display    = 'none';
      document.getElementById('auth-register-panel').style.display = '';
    });
    document.getElementById('show-login')?.addEventListener('click', () => {
      document.getElementById('auth-register-panel').style.display = 'none';
      document.getElementById('auth-login-panel').style.display    = '';
    });

    // Close
    document.getElementById('auth-modal-close')?.addEventListener('click', () => AuthModal.close());
    document.getElementById('account-login-btn')?.addEventListener('click', () => AuthModal.open());
  },

  async login() {
    const email = document.getElementById('login-email')?.value.trim();
    const pwd   = document.getElementById('login-pwd')?.value;
    if (!email || !pwd) { Toast.error('Email et mot de passe requis.'); return; }

    const btn = document.getElementById('login-btn');
    btn.innerHTML = '<span class="loading-dots"><span></span><span></span><span></span></span>';
    btn.disabled = true;

    try {
      const res  = await API.post('auth.php?action=login', { email, password: pwd });
      this.user  = res.user;
      Toast.success(`Bienvenue, ${this.user.name}! 👋`);
      AuthModal.close();
      this._updateNav();
      // Refresh current view
      if (Router.current === 'account') Account.render();
      if (Router.current === 'admin' && this.user.role === 'admin') Admin.render();
    } catch (err) {
      Toast.error(err.message || 'Connexion échouée.');
    } finally {
      btn.innerHTML = 'Se connecter';
      btn.disabled  = false;
    }
  },

  async register() {
    const name  = document.getElementById('reg-name')?.value.trim();
    const email = document.getElementById('reg-email')?.value.trim();
    const phone = document.getElementById('reg-phone')?.value.trim();
    const pwd   = document.getElementById('reg-pwd')?.value;

    if (!name || !email || !pwd) { Toast.error('Nom, email et mot de passe requis.'); return; }

    const btn = document.getElementById('register-btn');
    btn.innerHTML = '<span class="loading-dots"><span></span><span></span><span></span></span>';
    btn.disabled  = true;

    try {
      const res  = await API.post('auth.php?action=register', { name, email, phone, password: pwd });
      this.user  = res.user;
      Toast.success(`Compte créé ! Bienvenue, ${this.user.name}! 🎉`);
      AuthModal.close();
      this._updateNav();
      Router.navigate('account');
    } catch (err) {
      Toast.error(err.message || 'Inscription échouée.');
    } finally {
      btn.innerHTML = 'Créer mon compte';
      btn.disabled  = false;
    }
  },

  async logout() {
    try {
      await API.post('auth.php?action=logout', {});
    } catch {}
    this.user = null;
    this._updateNav();
    Toast.info('Déconnecté.');
    Router.navigate('home');
  },
};

/* ── AUTH MODAL ──────────────────────────────────────────── */
const AuthModal = {
  el: null,
  init() { this.el = document.getElementById('auth-modal'); },
  open() {
    if (!this.el) this.el = document.getElementById('auth-modal');
    // Reset to login panel
    document.getElementById('auth-login-panel').style.display    = '';
    document.getElementById('auth-register-panel').style.display = 'none';
    this.el.classList.add('open');
    document.body.style.overflow = 'hidden';
  },
  close() {
    this.el?.classList.remove('open');
    document.body.style.overflow = '';
  },
};

/* ── ACCOUNT VIEW ────────────────────────────────────────── */
const Account = {
  async render() {
    const guestMsg = document.getElementById('account-guest-msg');
    const content  = document.getElementById('account-content');
    const title    = document.getElementById('account-title');

    if (!Auth.user) {
      guestMsg.style.display = '';
      content.style.display  = 'none';
      return;
    }

    guestMsg.style.display = 'none';
    content.style.display  = '';
    if (title) title.textContent = `Bonjour, ${Auth.user.name.split(' ')[0]} 👋`;

    // Bind tabs
    document.querySelectorAll('.acc-tab').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.acc-tab').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.acc-panel').forEach(p => { p.classList.remove('active'); p.style.display = 'none'; });
        btn.classList.add('active');
        const panel = document.getElementById('acc-' + btn.dataset.tab);
        if (panel) { panel.style.display = ''; panel.classList.add('active'); }
      });
    });

    // Load data
    await this._renderOverview();
    await this._renderOrders();
    await this._renderRepairs();
    this._renderSettings();
  },

  async _renderOverview() {
    const el = document.getElementById('acc-overview');
    const u  = Auth.user;
    const initials = u.name.split(' ').map(w => w[0]).join('').toUpperCase().slice(0, 2);
    el.innerHTML = `
      <div class="glass-card" style="display:flex;align-items:center;gap:1.5rem;margin-bottom:1.5rem;flex-wrap:wrap">
        <div style="width:72px;height:72px;border-radius:50%;background:var(--grad-primary);display:flex;align-items:center;justify-content:center;font-size:1.75rem;font-weight:800;flex-shrink:0">${initials}</div>
        <div>
          <h3 style="font-size:1.25rem;font-weight:700">${u.name}</h3>
          <p style="color:var(--text-muted)">${u.email}</p>
          <p style="color:var(--text-dim);font-size:0.8rem">Membre depuis ${Fmt.date(u.created_at || new Date())}</p>
        </div>
        <div style="margin-left:auto">
          <span class="section-label">${u.role === 'admin' ? '⚡ Admin' : '👤 Client'}</span>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:1rem" id="acc-stats-row">
        <div class="stat-card crimson"><div class="stat-label">Commandes</div><div class="stat-value" id="acc-order-count">—</div></div>
        <div class="stat-card cyan"><div class="stat-label">Total dépensé</div><div class="stat-value" id="acc-spent">—</div></div>
        <div class="stat-card gold"><div class="stat-label">Réparations</div><div class="stat-value" id="acc-repair-count">—</div></div>
      </div>`;

    // Load stats
    try {
      const orders  = await API.get('orders.php');
      const repairs = await API.get('repairs.php');
      const spent   = orders.reduce((sum, o) => sum + (o.status !== 'cancelled' ? Number(o.total) : 0), 0);
      document.getElementById('acc-order-count').textContent  = orders.length;
      document.getElementById('acc-spent').textContent        = Fmt.price(spent);
      document.getElementById('acc-repair-count').textContent = repairs.length;
    } catch {}
  },

  async _renderOrders() {
    const el = document.getElementById('acc-orders');
    el.innerHTML = '<div class="spinner spinner-lg" style="margin:2rem auto;display:block"></div>';
    try {
      const orders = await API.get('orders.php');
      if (!orders.length) {
        el.innerHTML = '<div class="empty-state"><div class="empty-icon">📦</div><h3>Aucune commande</h3><p>Vous n\'avez pas encore passé de commande.</p><button class="btn btn-primary" onclick="Router.navigate(\'catalog\')">Explorer le catalogue</button></div>';
        return;
      }
      el.innerHTML = orders.map(o => `
        <div class="glass-card" style="margin-bottom:1rem">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1rem">
            <div>
              <strong style="font-family:\'Syne\',sans-serif">#${o.order_number}</strong>
              <span style="color:var(--text-muted);font-size:0.8rem;margin-left:0.75rem">${Fmt.date(o.created_at)}</span>
            </div>
            <div style="display:flex;align-items:center;gap:1rem">
              <span class="repair-status status-${o.status}">${Fmt.status(o.status)}</span>
              <strong class="text-accent">${Fmt.price(o.total)}</strong>
            </div>
          </div>
          <div style="color:var(--text-muted);font-size:0.875rem">
            📍 ${o.address}, ${o.city}<br>
            ${(o.items||[]).map(i=>`${i.quantity}× ${i.product_name}`).join(' · ')}
          </div>
        </div>`).join('');
    } catch {
      el.innerHTML = '<p style="color:var(--text-muted);padding:2rem;text-align:center">Erreur de chargement.</p>';
    }
  },

  async _renderRepairs() {
    const el = document.getElementById('acc-repairs');
    el.innerHTML = '<div class="spinner spinner-lg" style="margin:2rem auto;display:block"></div>';
    try {
      const repairs = await API.get('repairs.php');
      if (!repairs.length) {
        el.innerHTML = '<div class="empty-state"><div class="empty-icon">🔧</div><h3>Aucune réparation</h3><p>Vous n\'avez pas encore soumis de demande de réparation.</p><button class="btn btn-primary" onclick="Router.navigate(\'repairs\')">Réparer un appareil</button></div>';
        return;
      }
      el.innerHTML = repairs.map(r => `
        <div class="repair-card">
          <div style="font-size:2rem">${Fmt.device(r.device_type).split(' ')[0]}</div>
          <div style="flex:1">
            <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:0.375rem;flex-wrap:wrap">
              <strong>${Fmt.device(r.device_type)}</strong>
              ${r.brand ? `<span style="color:var(--text-muted)">${r.brand} ${r.model||''}</span>` : ''}
              <span class="repair-status status-${r.status}">${Fmt.status(r.status)}</span>
            </div>
            <p style="color:var(--text-muted);font-size:0.875rem">${r.issue_description.substring(0, 120)}${r.issue_description.length > 120 ? '...' : ''}</p>
            <div style="display:flex;gap:1.5rem;margin-top:0.5rem;font-size:0.8rem;color:var(--text-dim)">
              <span>📋 #${r.repair_number}</span>
              <span>📅 ${Fmt.date(r.created_at)}</span>
              ${r.estimated_price ? `<span class="text-accent">Devis: ${Fmt.price(r.estimated_price)}</span>` : ''}
              ${r.final_price ? `<span style="color:#22c55e">Final: ${Fmt.price(r.final_price)}</span>` : ''}
            </div>
            ${r.technician_notes ? `<div style="margin-top:0.5rem;padding:0.625rem;background:var(--elevated);border-radius:var(--radius-sm);font-size:0.8rem;color:var(--text-muted)">🔧 ${r.technician_notes}</div>` : ''}
          </div>
        </div>`).join('');
    } catch {
      el.innerHTML = '<p style="color:var(--text-muted);padding:2rem;text-align:center">Erreur de chargement.</p>';
    }
  },

  _renderSettings() {
    const el = document.getElementById('acc-settings');
    const u  = Auth.user;
    el.innerHTML = `
      <div class="glass-card">
        <h3 class="form-section-title">Informations personnelles</h3>
        <div class="form-grid-2">
          <div class="form-group"><label class="form-label">Nom complet</label><input type="text" class="form-input" id="set-name" value="${u.name}"/></div>
          <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-input" value="${u.email}" disabled/></div>
          <div class="form-group"><label class="form-label">Téléphone</label><input type="tel" class="form-input" id="set-phone" value="${u.phone||''}"/></div>
          <div class="form-group"><label class="form-label">Ville</label><input type="text" class="form-input" id="set-city" value="${u.city||'Casablanca'}"/></div>
        </div>
        <div class="form-group"><label class="form-label">Adresse</label><input type="text" class="form-input" id="set-address" value="${u.address||''}"/></div>
        <h3 class="form-section-title" style="margin-top:1.5rem">Changer le mot de passe</h3>
        <div class="form-grid-2">
          <div class="form-group"><label class="form-label">Nouveau mot de passe</label><input type="password" class="form-input" id="set-pwd" placeholder="Laisser vide pour ne pas changer"/></div>
        </div>
        <div style="display:flex;gap:1rem;margin-top:0.5rem">
          <button class="btn btn-primary" id="save-settings-btn">Sauvegarder</button>
          <button class="btn btn-outline" id="logout-btn">Se déconnecter</button>
        </div>
      </div>`;

    document.getElementById('save-settings-btn')?.addEventListener('click', async () => {
      const body = {
        name:    document.getElementById('set-name').value,
        phone:   document.getElementById('set-phone').value,
        city:    document.getElementById('set-city').value,
        address: document.getElementById('set-address').value,
      };
      const pwd = document.getElementById('set-pwd').value;
      if (pwd) body.new_password = pwd;
      try {
        await API.put('auth.php?action=update', body);
        Toast.success('Profil mis à jour!');
        await Auth.init();
      } catch (err) { Toast.error(err.message); }
    });
    document.getElementById('logout-btn')?.addEventListener('click', () => Auth.logout());
  },
};

// Wire auth modal init
document.addEventListener('DOMContentLoaded', () => AuthModal.init());
