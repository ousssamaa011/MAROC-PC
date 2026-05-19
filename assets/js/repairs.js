/* ═══════════════════════════════════════════════════════════
   MAROC PC — repairs.js
   Repair booking: device selector, form, my repairs list
═══════════════════════════════════════════════════════════ */

const Repairs = {
  selectedDevice: '',
  selectedIssue:  '',

  async render() {
    this._bindDeviceSelector();
    this._bindIssueSelector();
    this._bindSubmit();

    // If logged in, show their repairs
    if (Auth.user) {
      await this._renderMyRepairs();
    }

    // Pre-fill name/phone/email if logged in
    if (Auth.user) {
      const nameEl  = document.getElementById('rep-name');
      const phoneEl = document.getElementById('rep-phone');
      const emailEl = document.getElementById('rep-email');
      if (nameEl  && Auth.user.name)  nameEl.value  = Auth.user.name;
      if (phoneEl && Auth.user.phone) phoneEl.value = Auth.user.phone;
      if (emailEl && Auth.user.email) emailEl.value = Auth.user.email;
    }
  },

  _bindDeviceSelector() {
    document.querySelectorAll('.device-card').forEach(card => {
      card.addEventListener('click', () => {
        this.selectedDevice = card.dataset.device;
        document.querySelectorAll('.device-card').forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');

        const formWrap = document.getElementById('repair-form-wrap');
        if (formWrap) {
          formWrap.style.display = '';
          formWrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        // Filter issue types based on device
        this._updateIssueTypes();
      });
    });
  },

  _updateIssueTypes() {
    // All issue types are shown by default, but we can hide irrelevant ones
    const device = this.selectedDevice;
    const hideForDesktop = ['battery'];

    document.querySelectorAll('.issue-card').forEach(card => {
      const issue = card.dataset.issue;
      if (device === 'pc' && hideForDesktop.includes(issue)) {
        card.style.display = 'none';
      } else {
        card.style.display = '';
      }
    });
  },

  _bindIssueSelector() {
    document.querySelectorAll('.issue-card').forEach(card => {
      card.addEventListener('click', () => {
        this.selectedIssue = card.dataset.issue;
        document.querySelectorAll('.issue-card').forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
      });
    });
  },

  _bindSubmit() {
    const btn = document.getElementById('repair-submit-btn');
    if (!btn) return;
    btn.addEventListener('click', () => this.submit());
  },

  async submit() {
    if (!this.selectedDevice) { Toast.error('Sélectionnez le type d\'appareil.'); return; }
    if (!this.selectedIssue)  { Toast.error('Sélectionnez le type de panne.'); return; }

    const name    = document.getElementById('rep-name')?.value.trim();
    const phone   = document.getElementById('rep-phone')?.value.trim();
    const email   = document.getElementById('rep-email')?.value.trim();
    const brand   = document.getElementById('rep-brand')?.value.trim();
    const model   = document.getElementById('rep-model')?.value.trim();
    const desc    = document.getElementById('rep-desc')?.value.trim();
    const address = document.getElementById('rep-address')?.value.trim();
    const date    = document.getElementById('rep-date')?.value;
    const urgency = document.querySelector('input[name="urgency"]:checked')?.value || 'normal';

    if (!name)  { Toast.error('Votre nom est requis.'); return; }
    if (!phone) { Toast.error('Votre téléphone est requis.'); return; }
    if (!desc)  { Toast.error('Décrivez le problème.'); return; }

    const btn = document.getElementById('repair-submit-btn');
    btn.innerHTML = '<span class="loading-dots"><span></span><span></span><span></span></span>';
    btn.disabled = true;

    try {
      const payload = {
        client_name:       name,
        client_email:      email,
        client_phone:      phone,
        device_type:       this.selectedDevice,
        brand,
        model,
        issue_type:        this.selectedIssue,
        issue_description: desc,
        urgency,
        pickup_address:    address,
        appointment_date:  date || null,
      };

      const res = await API.post('repairs.php', payload);
      Toast.success(`Demande #${res.repair_number} soumise! Notre équipe vous contactera sous 30 min. 🔧`);

      // Reset form
      this.selectedDevice = '';
      this.selectedIssue  = '';
      document.querySelectorAll('.device-card, .issue-card').forEach(c => c.classList.remove('selected'));
      ['rep-name','rep-phone','rep-email','rep-brand','rep-model','rep-desc','rep-address','rep-date'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
      });
      document.querySelector('input[name="urgency"][value="normal"]').checked = true;
      document.getElementById('repair-form-wrap').style.display = 'none';

      // Re-render my repairs if logged in
      if (Auth.user) await this._renderMyRepairs();

    } catch (err) {
      Toast.error(err.message || 'Erreur lors de l\'envoi.');
    } finally {
      btn.innerHTML = 'Envoyer la demande de réparation 🔧';
      btn.disabled  = false;
    }
  },

  async _renderMyRepairs() {
    const section = document.getElementById('my-repairs-section');
    const list    = document.getElementById('my-repairs-list');
    if (!section || !list) return;

    section.style.display = '';
    list.innerHTML = '<div class="spinner" style="margin:1rem auto;display:block"></div>';

    try {
      const repairs = await API.get('repairs.php');
      if (!repairs.length) {
        list.innerHTML = '<p style="color:var(--text-muted)">Aucune réparation pour le moment.</p>';
        return;
      }
      list.innerHTML = repairs.map(r => `
        <div class="repair-card glass-card" style="margin-bottom:1rem">
          <div style="font-size:2rem">${Fmt.device(r.device_type).split(' ')[0]}</div>
          <div style="flex:1">
            <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:0.375rem;flex-wrap:wrap">
              <strong>${Fmt.device(r.device_type)}</strong>
              ${r.brand ? `<span style="color:var(--text-muted)">${r.brand} ${r.model||''}</span>` : ''}
              <span class="repair-status status-${r.status}">${Fmt.status(r.status)}</span>
            </div>
            <p style="color:var(--text-muted);font-size:0.875rem;margin-bottom:0.5rem">${r.issue_description.substring(0,100)}...</p>
            <div style="display:flex;gap:1.5rem;font-size:0.8rem;color:var(--text-dim);flex-wrap:wrap">
              <span>#${r.repair_number}</span>
              <span>${Fmt.date(r.created_at)}</span>
              ${r.estimated_price ? `<span class="text-accent">Devis: ${Fmt.price(r.estimated_price)}</span>` : ''}
              ${r.final_price ? `<span style="color:#22c55e">Final: ${Fmt.price(r.final_price)}</span>` : ''}
            </div>
            ${r.technician_notes ? `<div style="margin-top:0.5rem;padding:0.625rem;background:var(--elevated);border-radius:8px;font-size:0.8rem;color:var(--text-muted)">🔧 ${r.technician_notes}</div>` : ''}
          </div>
        </div>`).join('');
    } catch (err) {
      list.innerHTML = `<p style="color:var(--text-muted)">Erreur: ${err.message}</p>`;
    }
  },
};
