/* ═══════════════════════════════════════════════════════════
   MAROC PC — cart.js
   Shopping cart: drawer, page, checkout
═══════════════════════════════════════════════════════════ */

const Cart = {
  items: [],   // [{ product, quantity }]
  drawer: null,
  overlay: null,

  init() {
    this.drawer  = document.getElementById('cart-drawer');
    this.overlay = document.getElementById('cart-overlay');

    // Load from sessionStorage (not persistent — real persistence via backend order)
    const saved = sessionStorage.getItem('mpc_cart');
    if (saved) this.items = JSON.parse(saved);

    // Close buttons
    document.getElementById('cart-close')?.addEventListener('click', () => CartDrawer.close());
    this.overlay?.addEventListener('click', () => CartDrawer.close());
    document.getElementById('cart-go-checkout')?.addEventListener('click', () => {
      CartDrawer.close();
      Router.navigate('cart');
    });

    // Cart page checkout button
    document.getElementById('cart-checkout-btn')?.addEventListener('click', () => CheckoutModal.open());

    // Checkout submit
    document.getElementById('co-submit')?.addEventListener('click', () => this.checkout());
    document.getElementById('checkout-modal-close')?.addEventListener('click', () => {
      document.getElementById('checkout-modal').classList.remove('open');
      document.body.style.overflow = '';
    });

    this._updateCount();
    this._renderDrawer();
  },

  _save() {
    sessionStorage.setItem('mpc_cart', JSON.stringify(this.items));
  },

  add(product, qty = 1) {
    const existing = this.items.find(i => i.product.id === product.id);
    if (existing) {
      existing.quantity = Math.min(existing.quantity + qty, product.stock);
    } else {
      this.items.push({ product, quantity: qty });
    }
    this._save();
    this._updateCount();
    this._renderDrawer();
    CartDrawer.open();
    Toast.success(`${product.name} ajouté au panier! 🛒`);
  },

  remove(productId) {
    this.items = this.items.filter(i => i.product.id !== productId);
    this._save();
    this._updateCount();
    this._renderDrawer();
    if (Router.current === 'cart') this.renderPage();
  },

  updateQty(productId, delta) {
    const item = this.items.find(i => i.product.id === productId);
    if (!item) return;
    item.quantity = Math.max(1, Math.min(item.quantity + delta, item.product.stock));
    this._save();
    this._updateCount();
    this._renderDrawer();
    if (Router.current === 'cart') this.renderPage();
  },

  clear() {
    this.items = [];
    this._save();
    this._updateCount();
    this._renderDrawer();
  },

  total() {
    return this.items.reduce((s, i) => s + i.product.price * i.quantity, 0);
  },

  _updateCount() {
    const count = this.items.reduce((s, i) => s + i.quantity, 0);
    const el    = document.getElementById('cart-count');
    if (!el) return;
    el.textContent = count;
    el.classList.toggle('show', count > 0);
  },

  _renderDrawer() {
    const body  = document.getElementById('cart-drawer-body');
    const total = document.getElementById('cart-drawer-total');
    if (!body) return;

    if (!this.items.length) {
      body.innerHTML = `<div class="empty-state"><div class="empty-icon">🛒</div><h3>Panier vide</h3><p>Ajoutez des produits depuis le catalogue.</p></div>`;
    } else {
      body.innerHTML = this.items.map(i => `
        <div class="cart-item">
          <div class="cart-item-emoji">${i.product.image_emoji || '🖥️'}</div>
          <div class="cart-item-info">
            <div class="cart-item-name">${i.product.name}</div>
            <div class="cart-item-price">${Fmt.price(i.product.price * i.quantity)}</div>
            <div class="cart-item-controls">
              <button class="cart-qty-btn" onclick="Cart.updateQty(${i.product.id},-1)">−</button>
              <span class="cart-qty">${i.quantity}</span>
              <button class="cart-qty-btn" onclick="Cart.updateQty(${i.product.id},+1)">+</button>
              <button class="cart-remove" onclick="Cart.remove(${i.product.id})" title="Supprimer">🗑</button>
            </div>
          </div>
        </div>`).join('');
    }

    if (total) total.textContent = Fmt.price(this.total());
  },

  renderPage() {
    const content   = document.getElementById('cart-page-content');
    const emptyEl   = document.getElementById('cart-empty');
    const itemsEl   = document.getElementById('cart-page-items');
    const sub       = document.getElementById('cpage-sub');
    const shipEl    = document.getElementById('cpage-ship');
    const totalEl   = document.getElementById('cpage-total');
    const summaryEl = document.getElementById('cart-summary-card');

    if (!this.items.length) {
      content?.style.setProperty('display', 'none');
      emptyEl && (emptyEl.style.display = '');
      return;
    }

    content?.style.setProperty('display', '');
    emptyEl && (emptyEl.style.display = 'none');

    const subtotal   = this.total();
    const shippingFee= subtotal >= 5000 ? 0 : 60;
    const grandTotal = subtotal + shippingFee;

    if (itemsEl) {
      itemsEl.innerHTML = this.items.map(i => `
        <div class="glass-card" style="display:flex;gap:1.25rem;align-items:center;margin-bottom:1rem">
          <div style="font-size:3rem;width:80px;height:80px;display:flex;align-items:center;justify-content:center;background:var(--elevated);border-radius:var(--radius-md);flex-shrink:0">${i.product.image_emoji||'🖥️'}</div>
          <div style="flex:1;min-width:0">
            <div style="font-weight:700;margin-bottom:0.25rem">${i.product.name}</div>
            <div style="color:var(--text-muted);font-size:0.875rem">${Fmt.price(i.product.price)} / unité</div>
            <div style="display:flex;align-items:center;gap:0.75rem;margin-top:0.75rem">
              <button class="cart-qty-btn" onclick="Cart.updateQty(${i.product.id},-1)">−</button>
              <span class="cart-qty" style="font-size:1rem">${i.quantity}</span>
              <button class="cart-qty-btn" onclick="Cart.updateQty(${i.product.id},+1)">+</button>
            </div>
          </div>
          <div style="text-align:right;flex-shrink:0">
            <div class="product-price" style="font-size:1.1rem">${Fmt.price(i.product.price * i.quantity)}</div>
            <button class="btn btn-sm" style="color:var(--crimson);background:transparent;border:none;margin-top:0.5rem" onclick="Cart.remove(${i.product.id})">Supprimer</button>
          </div>
        </div>`).join('');
    }

    if (sub)    sub.textContent   = Fmt.price(subtotal);
    if (shipEl) shipEl.textContent= shippingFee === 0 ? '🎉 Gratuite' : Fmt.price(shippingFee);
    if (totalEl) totalEl.textContent = Fmt.price(grandTotal);
  },

  async checkout() {
    const address = document.getElementById('co-address')?.value.trim();
    const city    = document.getElementById('co-city')?.value.trim() || 'Casablanca';
    const phone   = document.getElementById('co-phone')?.value.trim();
    const notes   = document.getElementById('co-notes')?.value.trim();

    if (!address) { Toast.error('Adresse requise.'); return; }
    if (!phone)   { Toast.error('Téléphone requis.'); return; }
    if (!this.items.length) { Toast.error('Panier vide.'); return; }

    if (!Auth.user) {
      Toast.info('Connectez-vous pour passer une commande.');
      CheckoutModal.close();
      AuthModal.open();
      return;
    }

    const btn = document.getElementById('co-submit');
    btn.innerHTML = '<span class="loading-dots"><span></span><span></span><span></span></span>';
    btn.disabled  = true;

    try {
      const orderData = {
        items:   this.items.map(i => ({ product_id: i.product.id, quantity: i.quantity })),
        address, city, phone, notes,
      };
      const res = await API.post('orders.php', orderData);
      this.clear();
      CheckoutModal.close();
      document.body.style.overflow = '';
      Toast.success(`Commande #${res.order_number} passée avec succès! 🎉`);
      Router.navigate('account');
    } catch (err) {
      Toast.error(err.message || 'Erreur lors de la commande.');
    } finally {
      btn.innerHTML = 'Passer la commande 🚀';
      btn.disabled  = false;
    }
  },
};

/* ── CART DRAWER CONTROLLER ──────────────────────────────── */
const CartDrawer = {
  open() {
    document.getElementById('cart-drawer')?.classList.add('open');
    document.getElementById('cart-overlay')?.classList.add('show');
    document.body.style.overflow = 'hidden';
  },
  close() {
    document.getElementById('cart-drawer')?.classList.remove('open');
    document.getElementById('cart-overlay')?.classList.remove('show');
    document.body.style.overflow = '';
  },
};

/* ── CHECKOUT MODAL CONTROLLER ───────────────────────────── */
const CheckoutModal = {
  open() {
    if (!Cart.items.length) { Toast.warn('Votre panier est vide.'); return; }
    // Pre-fill if user is logged in
    if (Auth.user) {
      const phoneEl   = document.getElementById('co-phone');
      const addressEl = document.getElementById('co-address');
      const cityEl    = document.getElementById('co-city');
      if (phoneEl   && Auth.user.phone)   phoneEl.value   = Auth.user.phone;
      if (addressEl && Auth.user.address) addressEl.value = Auth.user.address;
      if (cityEl    && Auth.user.city)    cityEl.value    = Auth.user.city;
    }
    document.getElementById('checkout-modal')?.classList.add('open');
    document.body.style.overflow = 'hidden';
  },
  close() {
    document.getElementById('checkout-modal')?.classList.remove('open');
    document.body.style.overflow = '';
  },
};
