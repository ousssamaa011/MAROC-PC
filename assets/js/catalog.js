/* ═══════════════════════════════════════════════════════════
   MAROC PC — catalog.js
   Product catalog: search, filter, sort, pagination, detail
═══════════════════════════════════════════════════════════ */

const Catalog = {
  PAGE_SIZE: 12,
  offset: 0,
  total: 0,
  loading: false,
  currentFilter: '',
  currentBadge: '',
  debounceTimer: null,

  async render(categoryFilter = '', badgeFilter = '') {
    this.offset = 0;
    this.currentFilter = categoryFilter;
    this.currentBadge  = badgeFilter;

    // Reset UI
    const grid    = document.getElementById('catalog-grid');
    const catSel  = document.getElementById('catalog-cat');
    const loadBtn = document.getElementById('load-more-btn');

    if (catSel && categoryFilter) catSel.value = categoryFilter;
    if (loadBtn) loadBtn.style.display = 'none';

    renderSkeletons(grid, 8);

    // Bind controls
    this._bindControls();

    await this._load(true);
  },

  _bindControls() {
    const search = document.getElementById('catalog-search');
    const cat    = document.getElementById('catalog-cat');
    const sort   = document.getElementById('catalog-sort');
    const loadBtn= document.getElementById('load-more-btn');

    search?.removeEventListener('input', this._handleSearch);
    this._handleSearch = () => {
      clearTimeout(this.debounceTimer);
      this.debounceTimer = setTimeout(() => {
        this.offset = 0;
        this._load(true);
      }, 350);
    };
    search?.addEventListener('input', this._handleSearch);

    cat?.removeEventListener('change', this._handleCat);
    this._handleCat = () => { this.offset = 0; this._load(true); };
    cat?.addEventListener('change', this._handleCat);

    sort?.removeEventListener('change', this._handleSort);
    this._handleSort = () => { this.offset = 0; this._load(true); };
    sort?.addEventListener('change', this._handleSort);

    loadBtn?.removeEventListener('click', this._handleLoadMore);
    this._handleLoadMore = () => this._load(false);
    loadBtn?.addEventListener('click', this._handleLoadMore);
  },

  async _load(replace = true) {
    if (this.loading) return;
    this.loading = true;

    const grid    = document.getElementById('catalog-grid');
    const emptyEl = document.getElementById('catalog-empty');
    const loadBtn = document.getElementById('load-more-btn');

    const searchVal = document.getElementById('catalog-search')?.value.trim() || '';
    const catVal    = document.getElementById('catalog-cat')?.value    || this.currentFilter;
    const sortRaw   = document.getElementById('catalog-sort')?.value   || 'created_at-DESC';
    const [sortKey, sortDir] = sortRaw.split('-');

    const params = new URLSearchParams({
      limit:  this.PAGE_SIZE,
      offset: this.offset,
      sort:   sortKey,
      dir:    sortDir,
    });
    if (searchVal) params.set('search', searchVal);
    if (catVal)    params.set('category', catVal);
    if (this.currentBadge) params.set('badge', this.currentBadge);

    if (replace) renderSkeletons(grid, 8);

    try {
      const data = await API.get('products.php?' + params.toString());
      const products = data.products || [];
      this.total = data.total || 0;

      if (replace) grid.innerHTML = '';

      if (!products.length && replace) {
        emptyEl && (emptyEl.style.display = '');
        loadBtn && (loadBtn.style.display = 'none');
      } else {
        emptyEl && (emptyEl.style.display = 'none');
        products.forEach(p => grid.appendChild(buildProductCard(p)));
        this.offset += products.length;

        const hasMore = this.offset < this.total;
        if (loadBtn) {
          loadBtn.style.display = hasMore ? 'inline-flex' : 'none';
          loadBtn.textContent   = `Charger plus (${this.total - this.offset} restants)`;
        }
      }
    } catch (err) {
      grid.innerHTML = `<p style="color:var(--text-muted);padding:2rem;text-align:center;grid-column:1/-1">Erreur de chargement: ${err.message}</p>`;
    } finally {
      this.loading = false;
    }
  },
};
