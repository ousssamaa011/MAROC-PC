/* ═══════════════════════════════════════════════════════════
   MAROC PC — admin.js
   Admin dashboard: stats, orders, repairs, products, users
═══════════════════════════════════════════════════════════ */

const Admin = {
  currentTab: 'dashboard',
  stats: null,

  async render() {
    const welcome = document.getElementById('admin-welcome');
    if (welcome && Auth.user) welcome.textContent = `👋 ${Auth.user.name}`;

    // Bind nav tabs
    document.querySelectorAll('.admin-link').forEach(link => {
      link.addEventListener('click', () => this.switchTab(link.dataset.adminTab));
    });

    // Logout
    document.getElementById('admin-logout')?.addEventListener('click', () => Auth.logout());

    // Mobile sidebar toggle
    document.getElementById('admin-menu-toggle')?.addEventListener('click', () => {
      document.getElementById('admin-sidebar').classList.toggle('open');
    });

    await this.switchTab('dashboard');
  },

  async switchTab(tab) {
    this.currentTab = tab;

    // Update links
    document.querySelectorAll('.admin-link').forEach(l => l.classList.remove('active'));
    document.getElementById(`al-${tab}`)?.classList.add('active');

    // Update title
    const titles = { dashboard:'Tableau de bord', orders:'Commandes', repairs:'Réparations', products:'Produits', users:'Utilisateurs' };
    document.getElementById('admin-page-title').textContent = titles[tab] || tab;

    // Show tab panel
    document.querySelectorAll('.admin-tab').forEach(t => { t.classList.remove('active'); t.style.display = 'none'; });
    const panel = document.getElementById(`admin-tab-${tab}`);
    if (panel) { panel.style.display = ''; panel.classList.add('active'); }

    // Render tab content
    switch (tab) {
      case 'dashboard': await this.renderDashboard(); break;
      case 'orders':    await this.renderOrders();    break;
      case 'repairs':   await this.renderRepairs();   break;
      case 'products':  await this.renderProducts();  break;
      case 'users':     await this.renderUsers();     break;
    }

    // Close mobile sidebar
    document.getElementById('admin-sidebar').classList.remove('open');
  },

  // ─── DASHBOARD ─────────────────────────────────────────
  async renderDashboard() {
    const el = document.getElementById('admin-tab-dashboard');
    el.innerHTML = '<div class="spinner spinner-lg" style="margin:3rem auto;display:block"></div>';

    try {
      const d = await API.get('dashboard.php');
      this.stats = d;

      el.innerHTML = `
        <!-- KPI Cards -->
        <div class="admin-stats">
          <div class="stat-card crimson">
            <div class="stat-label">Chiffre d'affaires total</div>
            <div class="stat-value">${Fmt.price(d.revenue.total)}</div>
            <div class="stat-sub">Ce mois: ${Fmt.price(d.revenue.month)}</div>
          </div>
          <div class="stat-card cyan">
            <div class="stat-label">Revenus réparations</div>
            <div class="stat-value">${Fmt.price(d.revenue.repairs)}</div>
            <div class="stat-sub">Réparations livrées</div>
          </div>
          <div class="stat-card gold">
            <div class="stat-label">Commandes totales</div>
            <div class="stat-value">${d.orders.total}</div>
            <div class="stat-sub">En attente: ${d.orders.pending} | Expédiées: ${d.orders.shipped}</div>
          </div>
          <div class="stat-card green">
            <div class="stat-label">Clients inscrits</div>
            <div class="stat-value">${d.users.total}</div>
            <div class="stat-sub">+${d.users.new} cette semaine</div>
          </div>
          <div class="stat-card crimson">
            <div class="stat-label">Réparations actives</div>
            <div class="stat-value">${d.repairs.active}</div>
            <div class="stat-sub">En attente: ${d.repairs.pending}</div>
          </div>
          <div class="stat-card cyan">
            <div class="stat-label">Ruptures de stock</div>
            <div class="stat-value" style="color:${d.products.out_stock > 0 ? 'var(--crimson)' : 'inherit'}">${d.products.out_stock}</div>
            <div class="stat-sub">Stock faible: ${d.products.low_stock} produits</div>
          </div>
          <div class="stat-card gold">
            <div class="stat-label">Ventes aujourd'hui</div>
            <div class="stat-value">${Fmt.price(d.revenue.today)}</div>
            <div class="stat-sub">Cette semaine: ${Fmt.price(d.revenue.week)}</div>
          </div>
        </div>

        <!-- Revenue Chart -->
        <div class="revenue-chart">
          <h3 style="font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;margin-bottom:1rem">Revenus mensuels (6 derniers mois)</h3>
          ${this._buildRevenueChart(d.monthly_revenue)}
        </div>

        <!-- Two columns: Recent Orders + Alerts -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-top:1.5rem">
          <!-- Recent Orders -->
          <div>
            <h3 style="font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;margin-bottom:1rem">Dernières commandes</h3>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead><tr><th>N°</th><th>Client</th><th>Total</th><th>Statut</th></tr></thead>
                <tbody>
                  ${(d.recent_orders||[]).map(o => `
                    <tr>
                      <td><strong>${o.order_number}</strong></td>
                      <td>${o.client_name || 'Invité'}</td>
                      <td class="text-accent">${Fmt.price(o.total)}</td>
                      <td><span class="repair-status status-${o.status}">${Fmt.status(o.status)}</span></td>
                    </tr>`).join('')}
                </tbody>
              </table>
            </div>
          </div>

          <!-- Low Stock Alerts -->
          <div>
            <h3 style="font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;margin-bottom:1rem">⚠️ Alertes stock</h3>
            ${d.low_stock_alerts.length ? `
              <div class="admin-table-wrap">
                <table class="admin-table">
                  <thead><tr><th>Produit</th><th>Stock</th></tr></thead>
                  <tbody>
                    ${d.low_stock_alerts.map(p => `
                      <tr>
                        <td>${p.name}</td>
                        <td style="color:${p.stock===0?'var(--crimson)':'#ea580c'};font-weight:700">${p.stock===0?'RUPTURE':p.stock+' restants'}</td>
                      </tr>`).join('')}
                  </tbody>
                </table>
              </div>` : '<p style="color:var(--text-muted)">✅ Tous les stocks sont corrects.</p>'}

            <!-- Top Products -->
            <h3 style="font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;margin:1.5rem 0 1rem">🏆 Top produits</h3>
            ${(d.top_products||[]).map((p,i) => `
              <div style="display:flex;align-items:center;gap:0.75rem;padding:0.625rem 0;border-bottom:1px solid var(--border)">
                <span style="color:var(--crimson);font-weight:800;width:20px">${i+1}</span>
                <div style="flex:1">
                  <div style="font-size:0.875rem;font-weight:600">${p.name}</div>
                  <div style="font-size:0.75rem;color:var(--text-dim)">${p.total_qty} unités vendues</div>
                </div>
              </div>`).join('')}
          </div>
        </div>`;
    } catch (err) {
      el.innerHTML = `<div class="empty-state"><div class="empty-icon">⚠️</div><h3>Erreur de chargement</h3><p>${err.message}</p><button class="btn btn-primary" onclick="Admin.renderDashboard()">Réessayer</button></div>`;
    }
  },

  _buildRevenueChart(monthly) {
    if (!monthly || !monthly.length) return '<p style="color:var(--text-muted);text-align:center">Aucune donnée.</p>';
    const maxRev = Math.max(...monthly.map(m => parseFloat(m.revenue)), 1);
    const bars   = monthly.map((m, i) => {
      const pct = Math.max((parseFloat(m.revenue) / maxRev) * 100, 2);
      const monthLabel = m.month.split('-')[1] + '/' + m.month.split('-')[0].slice(2);
      return `
        <div class="chart-bar-wrap">
          <div class="chart-rev">${Fmt.price(m.revenue).replace(' MAD','')}</div>
          <div class="chart-bar" style="height:${pct}%;animation-delay:${i*0.1}s" title="${Fmt.price(m.revenue)}"></div>
          <div class="chart-month">${monthLabel}</div>
        </div>`;
    });
    return `<div class="chart-bars">${bars.join('')}</div>`;
  },

  // ─── ORDERS ────────────────────────────────────────────
  async renderOrders() {
    const el = document.getElementById('admin-tab-orders');
    el.innerHTML = '<div class="spinner spinner-lg" style="margin:3rem auto;display:block"></div>';
    try {
      const orders = await API.get('orders.php');
      el.innerHTML = `
        <div class="admin-section-flex">
          <h2 class="admin-section-title">Commandes clients (${orders.length})</h2>
          <select id="admin-order-filter" class="ctrl-select" style="max-width:180px">
            <option value="">Tous statuts</option>
            <option value="pending">En attente</option>
            <option value="confirmed">Confirmées</option>
            <option value="processing">En cours</option>
            <option value="shipped">Expédiées</option>
            <option value="delivered">Livrées</option>
            <option value="cancelled">Annulées</option>
          </select>
        </div>
        <div class="admin-table-wrap">
          <table class="admin-table" id="orders-table">
            <thead><tr><th>N° Commande</th><th>Client</th><th>Date</th><th>Produits</th><th>Total</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody id="orders-tbody">${this._buildOrderRows(orders)}</tbody>
          </table>
        </div>`;

      document.getElementById('admin-order-filter')?.addEventListener('change', async (e) => {
        const filtered = e.target.value
          ? await API.get(`orders.php?status=${e.target.value}`)
          : await API.get('orders.php');
        document.getElementById('orders-tbody').innerHTML = this._buildOrderRows(filtered);
      });
    } catch (err) {
      el.innerHTML = `<p style="color:var(--text-muted)">Erreur: ${err.message}</p>`;
    }
  },

  _buildOrderRows(orders) {
    if (!orders.length) return '<tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:2rem">Aucune commande.</td></tr>';
    return orders.map(o => `
      <tr>
        <td><strong>${o.order_number}</strong></td>
        <td>${o.user_name || o.guest_name || 'Invité'}<br><small style="color:var(--text-dim)">${o.user_email || o.guest_email || ''}</small></td>
        <td>${Fmt.date(o.created_at)}</td>
        <td style="max-width:200px;white-space:normal;font-size:0.8rem;color:var(--text-muted)">${(o.items||[]).map(i=>`${i.quantity}× ${i.product_name}`).join(', ')}</td>
        <td class="text-accent"><strong>${Fmt.price(o.total)}</strong></td>
        <td><span class="repair-status status-${o.status}">${Fmt.status(o.status)}</span></td>
        <td>
          <div class="action-btns">
            ${o.status === 'pending'    ? `<button class="action-btn action-btn-confirm" onclick="Admin.updateOrder(${o.id},'confirmed')">✅ Confirmer</button>` : ''}
            ${o.status === 'confirmed'  ? `<button class="action-btn action-btn-confirm" onclick="Admin.updateOrder(${o.id},'shipped')">🚚 Expédier</button>` : ''}
            ${o.status === 'shipped'    ? `<button class="action-btn action-btn-confirm" onclick="Admin.updateOrder(${o.id},'delivered')">📦 Livré</button>` : ''}
            ${!['cancelled','delivered'].includes(o.status) ? `<button class="action-btn action-btn-cancel" onclick="Admin.updateOrder(${o.id},'cancelled')">❌ Annuler</button>` : ''}
          </div>
        </td>
      </tr>`).join('');
  },

  async updateOrder(id, status) {
    const labels = { confirmed:'Confirmer', shipped:'Marquer comme expédiée', delivered:'Marquer comme livrée', cancelled:'Annuler' };
    if (!confirm(`${labels[status] || 'Mettre à jour'} la commande ?`)) return;
    try {
      await API.put(`orders.php?id=${id}`, { status });
      Toast.success('Commande mise à jour!');
      await this.renderOrders();
    } catch (err) { Toast.error(err.message); }
  },

  // ─── REPAIRS ───────────────────────────────────────────
  async renderRepairs() {
    const el = document.getElementById('admin-tab-repairs');
    el.innerHTML = '<div class="spinner spinner-lg" style="margin:3rem auto;display:block"></div>';
    try {
      const repairs = await API.get('repairs.php');
      el.innerHTML = `
        <div class="admin-section-flex">
          <h2 class="admin-section-title">Réparations (${repairs.length})</h2>
        </div>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead><tr><th>N°</th><th>Client</th><th>Appareil</th><th>Panne</th><th>Urgence</th><th>Date</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>${this._buildRepairRows(repairs)}</tbody>
          </table>
        </div>`;
    } catch (err) {
      el.innerHTML = `<p style="color:var(--text-muted)">Erreur: ${err.message}</p>`;
    }
  },

  _buildRepairRows(repairs) {
    if (!repairs.length) return '<tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:2rem">Aucune réparation.</td></tr>';
    const urgencyBadge = { normal:'normal','urgent':'⚡ Urgent','express':'🔴 Express' };
    return repairs.map(r => `
      <tr>
        <td><strong>${r.repair_number}</strong></td>
        <td>${r.client_name}<br><small style="color:var(--text-dim)">${r.client_phone}</small></td>
        <td>${Fmt.device(r.device_type)}<br><small style="color:var(--text-dim)">${r.brand||''} ${r.model||''}</small></td>
        <td style="max-width:160px;white-space:normal;font-size:0.8rem;color:var(--text-muted)">${r.issue_description.substring(0,60)}...</td>
        <td><span style="font-size:0.8rem;font-weight:700;color:${r.urgency==='express'?'var(--crimson)':r.urgency==='urgent'?'var(--gold)':'var(--text-muted)'}">${urgencyBadge[r.urgency]||r.urgency}</span></td>
        <td>${Fmt.date(r.created_at)}</td>
        <td><span class="repair-status status-${r.status}">${Fmt.status(r.status)}</span></td>
        <td>
          <div class="action-btns">
            <button class="action-btn action-btn-view" onclick="Admin.editRepair(${r.id})">✏️ Gérer</button>
            ${!['delivered','cancelled'].includes(r.status) ? `<button class="action-btn action-btn-cancel" onclick="Admin.cancelRepair(${r.id})">❌ Annuler</button>` : ''}
          </div>
        </td>
      </tr>`).join('');
  },

  async editRepair(id) {
    const modal = document.getElementById('user-profile-modal');
    const inner = document.getElementById('user-profile-inner');
    const statuses = ['submitted','diagnosed','awaiting_approval','in_progress','waiting_parts','ready','delivered','cancelled'];

    let repair;
    try { repair = await API.get(`repairs.php?id=${id}`); } catch (err) { Toast.error(err.message); return; }

    inner.innerHTML = `
      <button class="modal-close" onclick="document.getElementById('user-profile-modal').classList.remove('open');document.body.style.overflow=''">✕</button>
      <h2 class="modal-title">Réparation #${repair.repair_number}</h2>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;margin-bottom:1.5rem">
        <div><label class="form-label">Client</label><p>${repair.client_name} · ${repair.client_phone}</p></div>
        <div><label class="form-label">Appareil</label><p>${Fmt.device(repair.device_type)} — ${repair.brand||''} ${repair.model||''}</p></div>
        <div style="grid-column:span 2"><label class="form-label">Description</label><p style="color:var(--text-muted)">${repair.issue_description}</p></div>
      </div>
      <div class="form-grid-2" style="margin-bottom:1.25rem">
        <div class="form-group">
          <label class="form-label">Statut</label>
          <select class="form-input" id="rep-edit-status">
            ${statuses.map(s => `<option value="${s}" ${repair.status===s?'selected':''}>${Fmt.status(s)}</option>`).join('')}
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Devis estimé (MAD)</label>
          <input type="number" class="form-input" id="rep-edit-est" value="${repair.estimated_price||''}" placeholder="0"/>
        </div>
        <div class="form-group">
          <label class="form-label">Prix final (MAD)</label>
          <input type="number" class="form-input" id="rep-edit-final" value="${repair.final_price||''}" placeholder="0"/>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Notes technicien</label>
        <textarea class="form-input" id="rep-edit-notes" rows="3">${repair.technician_notes||''}</textarea>
      </div>
      <button class="btn btn-primary btn-full" id="rep-edit-save">Sauvegarder</button>`;

    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
    modal.addEventListener('click', e => { if (e.target === modal) { modal.classList.remove('open'); document.body.style.overflow = ''; } });

    document.getElementById('rep-edit-save')?.addEventListener('click', async () => {
      try {
        await API.put(`repairs.php?id=${id}`, {
          status:           document.getElementById('rep-edit-status').value,
          estimated_price:  document.getElementById('rep-edit-est').value || null,
          final_price:      document.getElementById('rep-edit-final').value || null,
          technician_notes: document.getElementById('rep-edit-notes').value,
        });
        Toast.success('Réparation mise à jour!');
        modal.classList.remove('open');
        document.body.style.overflow = '';
        await this.renderRepairs();
      } catch (err) { Toast.error(err.message); }
    });
  },

  async cancelRepair(id) {
    if (!confirm('Annuler cette réparation?')) return;
    try {
      await API.delete(`repairs.php?id=${id}`);
      Toast.success('Réparation annulée.');
      await this.renderRepairs();
    } catch (err) { Toast.error(err.message); }
  },

  // ─── PRODUCTS ──────────────────────────────────────────
  async renderProducts() {
    const el = document.getElementById('admin-tab-products');
    el.innerHTML = '<div class="spinner spinner-lg" style="margin:3rem auto;display:block"></div>';
    try {
      const data = await API.get('products.php?limit=100&dir=DESC');
      const products = data.products || [];
      el.innerHTML = `
        <div class="admin-section-flex">
          <h2 class="admin-section-title">Produits (${products.length})</h2>
          <button class="btn btn-primary" onclick="Admin.showProductForm()">+ Ajouter un produit</button>
        </div>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead><tr><th>Produit</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Badge</th><th>Actions</th></tr></thead>
            <tbody>
              ${products.map(p => `
                <tr>
                  <td><span style="font-size:1.25rem">${p.image_emoji||'🖥️'}</span> <strong>${p.name}</strong></td>
                  <td>${Fmt.category(p.category)}</td>
                  <td class="text-accent">${Fmt.price(p.price)}</td>
                  <td style="color:${p.stock===0?'var(--crimson)':p.stock<=5?'#ea580c':'inherit'};font-weight:600">${p.stock===0?'RUPTURE':p.stock}</td>
                  <td>${p.badge ? `<span class="product-badge ${Fmt.badge(p.badge)}" style="position:relative;top:auto;left:auto;display:inline-block">${Fmt.badgeText(p.badge)}</span>` : '—'}</td>
                  <td>
                    <div class="action-btns">
                      <button class="action-btn action-btn-view" onclick="Admin.showProductForm(${p.id})">✏️ Modifier</button>
                      <button class="action-btn action-btn-delete" onclick="Admin.deleteProduct(${p.id})">🗑 Supprimer</button>
                    </div>
                  </td>
                </tr>`).join('')}
            </tbody>
          </table>
        </div>`;
    } catch (err) {
      el.innerHTML = `<p style="color:var(--text-muted)">Erreur: ${err.message}</p>`;
    }
  },

  async showProductForm(id = null) {
    const modal = document.getElementById('user-profile-modal');
    const inner = document.getElementById('user-profile-inner');
    let prod = { name:'', category:'laptop', price:'', original_price:'', stock:'0', description:'', image_emoji:'🖥️', badge:'' };
    if (id) { try { prod = await API.get(`products.php?id=${id}`); } catch {} }

    inner.innerHTML = `
      <button class="modal-close" onclick="document.getElementById('user-profile-modal').classList.remove('open');document.body.style.overflow=''">✕</button>
      <h2 class="modal-title">${id ? 'Modifier produit' : 'Ajouter un produit'}</h2>
      <div class="form-grid-2">
        <div class="form-group" style="grid-column:span 2"><label class="form-label">Nom *</label><input type="text" class="form-input" id="pf-name" value="${prod.name||''}"/></div>
        <div class="form-group">
          <label class="form-label">Catégorie *</label>
          <select class="form-input" id="pf-cat">
            ${['laptop','desktop','gpu','monitor','peripheral','component','smartphone','tablet'].map(c => `<option value="${c}" ${prod.category===c?'selected':''}>${Fmt.category(c)}</option>`).join('')}
          </select>
        </div>
        <div class="form-group"><label class="form-label">Emoji</label><input type="text" class="form-input" id="pf-emoji" value="${prod.image_emoji||'🖥️'}" maxlength="4"/></div>
        <div class="form-group"><label class="form-label">Prix (MAD) *</label><input type="number" class="form-input" id="pf-price" value="${prod.price||''}"/></div>
        <div class="form-group"><label class="form-label">Prix barré (MAD)</label><input type="number" class="form-input" id="pf-oldprice" value="${prod.original_price||''}"/></div>
        <div class="form-group"><label class="form-label">Stock *</label><input type="number" class="form-input" id="pf-stock" value="${prod.stock||'0'}" min="0"/></div>
        <div class="form-group">
          <label class="form-label">Badge</label>
          <select class="form-input" id="pf-badge">
            <option value="" ${!prod.badge?'selected':''}>Aucun</option>
            <option value="new"   ${prod.badge==='new'  ?'selected':''}>Nouveau</option>
            <option value="hot"   ${prod.badge==='hot'  ?'selected':''}>🔥 HOT</option>
            <option value="promo" ${prod.badge==='promo'?'selected':''}>Promo</option>
            <option value="low"   ${prod.badge==='low'  ?'selected':''}>Stock faible</option>
          </select>
        </div>
        <div class="form-group" style="grid-column:span 2"><label class="form-label">Description</label><textarea class="form-input" id="pf-desc" rows="3">${prod.description||''}</textarea></div>
      </div>
      <button class="btn btn-primary btn-full" id="pf-save">${id ? 'Sauvegarder' : 'Créer le produit'}</button>`;

    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
    modal.addEventListener('click', e => { if (e.target === modal) { modal.classList.remove('open'); document.body.style.overflow = ''; } });

    document.getElementById('pf-save')?.addEventListener('click', async () => {
      const body = {
        name:           document.getElementById('pf-name').value,
        category:       document.getElementById('pf-cat').value,
        price:          document.getElementById('pf-price').value,
        original_price: document.getElementById('pf-oldprice').value || null,
        stock:          document.getElementById('pf-stock').value,
        badge:          document.getElementById('pf-badge').value || null,
        description:    document.getElementById('pf-desc').value,
        image_emoji:    document.getElementById('pf-emoji').value,
      };
      try {
        if (id) { await API.put(`products.php?id=${id}`, body); Toast.success('Produit mis à jour!'); }
        else    { await API.post('products.php', body);          Toast.success('Produit créé!'); }
        modal.classList.remove('open');
        document.body.style.overflow = '';
        await this.renderProducts();
      } catch (err) { Toast.error(err.message); }
    });
  },

  async deleteProduct(id) {
    if (!confirm('Supprimer ce produit? (Désactivation, pas de suppression définitive)')) return;
    try {
      await API.delete(`products.php?id=${id}`);
      Toast.success('Produit supprimé.');
      await this.renderProducts();
    } catch (err) { Toast.error(err.message); }
  },

  // ─── USERS ─────────────────────────────────────────────
  async renderUsers() {
    const el = document.getElementById('admin-tab-users');
    el.innerHTML = '<div class="spinner spinner-lg" style="margin:3rem auto;display:block"></div>';
    try {
      const users = await API.get('users.php');
      el.innerHTML = `
        <div class="admin-section-flex">
          <h2 class="admin-section-title">Utilisateurs (${users.length})</h2>
          <input type="search" class="ctrl-input" id="user-search" placeholder="🔍 Rechercher..." style="max-width:280px"/>
        </div>
        <div class="admin-table-wrap">
          <table class="admin-table" id="users-table">
            <thead><tr><th>Nom</th><th>Email</th><th>Téléphone</th><th>Ville</th><th>Commandes</th><th>Total dépensé</th><th>Inscription</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody id="users-tbody">${this._buildUserRows(users)}</tbody>
          </table>
        </div>`;

      document.getElementById('user-search')?.addEventListener('input', async (e) => {
        const q = e.target.value.trim();
        const filtered = q ? await API.get(`users.php?search=${encodeURIComponent(q)}`) : await API.get('users.php');
        document.getElementById('users-tbody').innerHTML = this._buildUserRows(filtered);
      });
    } catch (err) {
      el.innerHTML = `<p style="color:var(--text-muted)">Erreur: ${err.message}</p>`;
    }
  },

  _buildUserRows(users) {
    if (!users.length) return '<tr><td colspan="9" style="text-align:center;color:var(--text-muted);padding:2rem">Aucun utilisateur.</td></tr>';
    return users.map(u => `
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:0.625rem">
            <div style="width:32px;height:32px;border-radius:50%;background:var(--grad-primary);display:flex;align-items:center;justify-content:center;font-size:0.75rem;font-weight:700;flex-shrink:0">
              ${u.name.split(' ').map(w=>w[0]).join('').toUpperCase().slice(0,2)}
            </div>
            <strong>${u.name}</strong>
          </div>
        </td>
        <td style="color:var(--text-muted)">${u.email}</td>
        <td style="color:var(--text-muted)">${u.phone||'—'}</td>
        <td style="color:var(--text-muted)">${u.city||'—'}</td>
        <td style="text-align:center;font-weight:700">${u.order_count}</td>
        <td class="text-accent">${Fmt.price(u.total_spent||0)}</td>
        <td style="color:var(--text-dim);font-size:0.8rem">${Fmt.date(u.created_at)}</td>
        <td><span class="repair-status ${u.is_active?'status-confirmed':'status-cancelled'}">${u.is_active?'✅ Actif':'❌ Bloqué'}</span></td>
        <td>
          <div class="action-btns">
            <button class="action-btn action-btn-view" onclick="Admin.viewUser(${u.id})">👤 Profil</button>
            <button class="action-btn ${u.is_active?'action-btn-cancel':'action-btn-confirm'}" onclick="Admin.toggleUser(${u.id},${u.is_active?0:1})">
              ${u.is_active?'🔒 Bloquer':'🔓 Activer'}
            </button>
            <button class="action-btn action-btn-delete" onclick="Admin.deleteUser(${u.id})">🗑</button>
          </div>
        </td>
      </tr>`).join('');
  },

  async viewUser(id) {
    const modal = document.getElementById('user-profile-modal');
    const inner = document.getElementById('user-profile-inner');
    inner.innerHTML = '<div class="spinner spinner-lg" style="margin:3rem auto;display:block"></div>';
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
    modal.addEventListener('click', e => { if (e.target === modal) { modal.classList.remove('open'); document.body.style.overflow = ''; } });

    try {
      const d = await API.get(`users.php?id=${id}`);
      const u = d.user;
      const initials = u.name.split(' ').map(w=>w[0]).join('').toUpperCase().slice(0,2);

      inner.innerHTML = `
        <button class="modal-close" onclick="document.getElementById('user-profile-modal').classList.remove('open');document.body.style.overflow=''">✕</button>
        <div style="display:flex;align-items:center;gap:1.25rem;margin-bottom:2rem">
          <div style="width:64px;height:64px;border-radius:50%;background:var(--grad-primary);display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:800">${initials}</div>
          <div>
            <h2 class="modal-title" style="margin-bottom:0.25rem">${u.name}</h2>
            <p style="color:var(--text-muted)">${u.email} · ${u.phone||'—'}</p>
            <p style="color:var(--text-dim);font-size:0.8rem">Membre depuis ${Fmt.date(u.created_at)} · ${u.city||'—'}</p>
          </div>
          <div style="margin-left:auto;display:flex;flex-direction:column;gap:0.5rem;text-align:right">
            <span class="section-label">${d.stats.order_count} commandes</span>
            <span class="text-accent" style="font-weight:800">${Fmt.price(d.stats.total_spent)}</span>
          </div>
        </div>

        <h3 style="font-family:'Syne',sans-serif;font-size:1rem;margin-bottom:1rem;border-bottom:1px solid var(--border);padding-bottom:0.75rem">📦 Historique commandes</h3>
        ${!d.orders.length ? '<p style="color:var(--text-muted);margin-bottom:1.5rem">Aucune commande.</p>' :
          d.orders.map(o => `
            <div style="display:flex;align-items:center;justify-content:space-between;padding:0.75rem 0;border-bottom:1px solid var(--border);flex-wrap:wrap;gap:0.5rem">
              <div><strong>#${o.order_number}</strong> <small style="color:var(--text-dim)">${Fmt.date(o.created_at)}</small></div>
              <div style="display:flex;align-items:center;gap:1rem">
                <span class="repair-status status-${o.status}">${Fmt.status(o.status)}</span>
                <strong class="text-accent">${Fmt.price(o.total)}</strong>
              </div>
            </div>`).join('')}

        <h3 style="font-family:'Syne',sans-serif;font-size:1rem;margin:1.5rem 0 1rem;border-bottom:1px solid var(--border);padding-bottom:0.75rem">🔧 Historique réparations</h3>
        ${!d.repairs.length ? '<p style="color:var(--text-muted)">Aucune réparation.</p>' :
          d.repairs.map(r => `
            <div style="display:flex;align-items:center;justify-content:space-between;padding:0.75rem 0;border-bottom:1px solid var(--border);flex-wrap:wrap;gap:0.5rem">
              <div><strong>#${r.repair_number}</strong> — ${Fmt.device(r.device_type)} <small style="color:var(--text-dim)">${Fmt.date(r.created_at)}</small></div>
              <span class="repair-status status-${r.status}">${Fmt.status(r.status)}</span>
            </div>`).join('')}`;
    } catch (err) {
      inner.innerHTML = `<p style="color:var(--text-muted);padding:2rem">Erreur: ${err.message}</p>`;
    }
  },

  async toggleUser(id, active) {
    if (!confirm(`${active ? 'Activer' : 'Bloquer'} cet utilisateur?`)) return;
    try {
      await API.put(`users.php?id=${id}`, { is_active: active });
      Toast.success(`Utilisateur ${active ? 'activé' : 'bloqué'}.`);
      await this.renderUsers();
    } catch (err) { Toast.error(err.message); }
  },

  async deleteUser(id) {
    if (!confirm('Supprimer définitivement cet utilisateur? Cette action est irréversible.')) return;
    try {
      await API.delete(`users.php?id=${id}`);
      Toast.success('Utilisateur supprimé.');
      await this.renderUsers();
    } catch (err) { Toast.error(err.message); }
  },
};
