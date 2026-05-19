/* ═══════════════════════════════════════════════════════════
   MAROC PC — agent.js
   AI Chatbot "Zak" — Smart contextual assistant
═══════════════════════════════════════════════════════════ */

const Agent = {
  open: false,
  products: [],
  history: [],

  init() {
    const fab    = document.getElementById('chat-fab');
    const widget = document.getElementById('chat-widget');
    const close  = document.getElementById('chat-close');
    const send   = document.getElementById('chat-send');
    const input  = document.getElementById('chat-input');

    fab?.addEventListener('click', () => this.toggle());
    close?.addEventListener('click', () => this.close());
    send?.addEventListener('click', () => this.send());
    input?.addEventListener('keydown', e => { if (e.key === 'Enter') this.send(); });

    // Welcome message
    setTimeout(() => {
      this._addMsg('Salam! 👋 Je suis **Zak**, ton assistant Maroc PC. Je peux t\'aider à trouver un produit, vérifier un stock, suivre ta commande, ou réserver une réparation. C\'est quoi ton besoin ?', 'bot', [
        'Chercher un produit',
        'Réparation',
        'Suivre ma commande',
        'Conseils',
      ]);
    }, 500);

    // Load products for context
    API.get('products.php?limit=50').then(d => {
      this.products = d.products || [];
    }).catch(() => {});
  },

  toggle() {
    this.open ? this.close() : this.openChat();
  },

  openChat() {
    this.open = true;
    document.getElementById('chat-widget')?.classList.add('open');
    document.getElementById('chat-input')?.focus();
  },

  close() {
    this.open = false;
    document.getElementById('chat-widget')?.classList.remove('open');
  },

  say(text) {
    document.getElementById('chat-input').value = text;
    this.openChat();
    setTimeout(() => this.send(), 300);
  },

  async send() {
    const input = document.getElementById('chat-input');
    const text  = input?.value.trim();
    if (!text) return;
    input.value = '';

    this._addMsg(text, 'user');
    this.history.push({ role: 'user', text });

    // Typing indicator
    const typingId = this._addTyping();

    await new Promise(r => setTimeout(r, 600 + Math.random() * 400));

    const { response, actions } = this._buildResponse(text.toLowerCase());
    this._removeTyping(typingId);
    this._addMsg(response, 'bot', actions);
    this.history.push({ role: 'bot', text: response });
  },

  _buildResponse(lower) {
    // ── Greetings
    if (/^(salam|bonjour|salut|hello|hi|wesh|cava|ça va|yo)/i.test(lower)) {
      const greet = Auth.user ? `Salam ${Auth.user.name.split(' ')[0]}!` : 'Salam!';
      return { response: `${greet} 👋 Comment puis-je t'aider aujourd'hui?`, actions: ['Chercher un produit','Réparation','Mon compte'] };
    }

    // ── Search product
    if (/cherche|trouve|besoin|acheter|avoir|veux|want|looking/i.test(lower)) {
      const found = this.products.filter(p =>
        p.name.toLowerCase().includes(lower) || p.category.includes(lower) ||
        (lower.includes('pc') && p.category === 'desktop') ||
        (lower.includes('laptop') && p.category === 'laptop') ||
        (lower.includes('téléphone') && p.category === 'smartphone') ||
        (lower.includes('tablette') && p.category === 'tablet') ||
        (lower.includes('écran') && p.category === 'monitor') ||
        (lower.includes('gpu') || lower.includes('carte graphique')) && p.category === 'gpu'
      ).slice(0, 3);

      if (found.length) {
        const list = found.map(p => `• **${p.name}** — ${Fmt.price(p.price)} (Stock: ${p.stock})`).join('\n');
        return { response: `Voici ce que j'ai trouvé 🎯\n${list}`, actions: ['Voir le catalogue complet'] };
      }
      return { response: 'Dis-moi plus précisément ce que tu cherches ! Type d\'appareil ? Budget ?', actions: ['Laptops','PC Gaming','Smartphones','Cartes graphiques'] };
    }

    // ── Budget / Price
    if (/budget|prix|moins de|combien|pas cher|abordable/i.test(lower)) {
      const match = lower.match(/(\d+)/);
      const budget = match ? parseInt(match[1]) : 10000;
      const results = this.products.filter(p => p.price <= budget && p.stock > 0).slice(0, 3);
      if (results.length) {
        const list = results.map(p => `• ${p.image_emoji} **${p.name}** — ${Fmt.price(p.price)}`).join('\n');
        return { response: `Pour un budget de ${Fmt.price(budget)} 💰\n${list}`, actions: ['Voir plus'] };
      }
      return { response: `Hmm, c'est serré pour ${Fmt.price(budget)}. Peux-tu augmenter un peu le budget? 😊`, actions: [] };
    }

    // ── Stock check
    if (/stock|dispo|reste|rupture|disponible/i.test(lower)) {
      const low = this.products.filter(p => p.stock > 0 && p.stock <= 5);
      if (low.length) {
        return { response: `⚠️ Ces produits sont bientôt en rupture:\n${low.map(p=>`• ${p.name}: ${p.stock} restants`).join('\n')}`, actions: [] };
      }
      return { response: '✅ Tous nos produits sont en stock pour le moment!', actions: ['Voir le catalogue'] };
    }

    // ── Repair
    if (/réparer|réparation|cassé|panne|bug|lent|virus|écran|batterie|bloqué|plante/i.test(lower)) {
      return {
        response: '🔧 On répare tout ici! PC, Laptop, Smartphone, Tablette, Console...\n\n✅ Diagnostic gratuit\n⚡ Devis en 30 min\n🚀 Réparation en 24-48h',
        actions: ['Réserver une réparation']
      };
    }

    // ── Order tracking
    if (/commande|suivi|livraison|où est|quand|expédié/i.test(lower)) {
      if (!Auth.user) {
        return { response: '🔐 Connecte-toi pour accéder à tes commandes!', actions: ['Se connecter'] };
      }
      return { response: 'Tu peux voir toutes tes commandes dans **Mon Compte** → Onglet "Mes commandes". Statut en temps réel! 📦', actions: ['Mon compte'] };
    }

    // ── Recommendations
    if (/conseil|recommand|quoi choisir|meilleur pour|gaming|montage|bureautique|streaming/i.test(lower)) {
      if (/gaming/i.test(lower)) {
        const best = this.products.filter(p => ['laptop','desktop','gpu'].includes(p.category)).slice(0,2);
        return { response: `Pour le gaming 🎮:\n${best.map(p=>`• ${p.name} — ${Fmt.price(p.price)}`).join('\n')}\n\nBudget en tête?`, actions: ['< 10 000 MAD','10 000 - 20 000 MAD','> 20 000 MAD'] };
      }
      if (/montage|créatif|video/i.test(lower)) {
        return { response: 'Pour le montage vidéo 🎬, je recommande:\n• Un CPU puissant (i9 ou Ryzen 9)\n• Au moins 32GB RAM\n• GPU RTX 4070+\n• SSD NVMe rapide\n\nBudget?', actions: ['Voir les configs pro'] };
      }
      return { response: 'Dis-moi ton usage:\n• Gaming 🎮\n• Bureautique 💼\n• Montage vidéo 🎬\n• Streaming/contenu 📺', actions: ['Gaming','Bureautique','Montage vidéo'] };
    }

    // ── Quick actions from buttons
    if (/voir le catalogue|catalogue complet/i.test(lower)) {
      setTimeout(() => Router.navigate('catalog'), 300);
      return { response: 'Je t\'emmène au catalogue! 🛍️', actions: [] };
    }
    if (/réserver une réparation/i.test(lower)) {
      setTimeout(() => Router.navigate('repairs'), 300);
      return { response: 'Je t\'emmène à la page de réparation! 🔧', actions: [] };
    }
    if (/se connecter/i.test(lower)) {
      setTimeout(() => AuthModal.open(), 300);
      return { response: 'Ouvre la fenêtre de connexion! 🔐', actions: [] };
    }
    if (/mon compte/i.test(lower)) {
      setTimeout(() => Router.navigate('account'), 300);
      return { response: 'Voilà ton espace client! 👤', actions: [] };
    }

    // ── Laptops category quick
    if (/^laptops?$/i.test(lower.trim())) {
      setTimeout(() => Router.navigate('catalog','laptop'), 300);
      return { response: 'Voici nos laptops! 💻', actions: [] };
    }

    // ── Contact
    if (/contact|appeler|téléphone|email|adresse|où êtes/i.test(lower)) {
      return { response: '📞 +212 522 123 456\n✉️ contact@marocpc.ma\n📍 Boulevard Mohammed VI, Casablanca\n🕐 7j/7 de 9h à 20h', actions: [] };
    }

    // ── Payment
    if (/payer|paiement|virement|cash|carte|livraison contre remboursement|cod/i.test(lower)) {
      return { response: '💳 Modes de paiement:\n• Virement bancaire\n• Cash à la livraison (Casablanca)\n• Paiement à la boutique\n• CIH, Attijariwafa, CPA...', actions: [] };
    }

    // ── Delivery
    if (/livraison|délai|quand recevoir|expédition/i.test(lower)) {
      return { response: '🚚 Livraison:\n• Casablanca: 24-48h\n• Autres villes: 48-72h\n• Gratuite dès 5000 MAD\n• Sous 5000 MAD: 60 MAD', actions: [] };
    }

    // ── Warranty
    if (/garantie|warranty|retour|sav/i.test(lower)) {
      return { response: '🛡️ Garantie constructeur 1-3 ans selon produit. SAV en boutique. Retours acceptés sous 14 jours si produit intact et scellé.', actions: [] };
    }

    // ── Tech support
    if (/blue screen|bsod|écran noir|redémarre|surchauffe/i.test(lower)) {
      if (/blue screen|bsod/i.test(lower)) return { response: '😬 Blue Screen? Étapes:\n1. Redémarre en mode sans échec\n2. Mets à jour les drivers GPU\n3. Vérifie la RAM (Windows Memory Diagnostic)\n4. Si ça persiste → SAV', actions: ['Contacter SAV'] };
      if (/écran noir/i.test(lower)) return { response: '🖥️ Écran noir:\n1. Vérifie le câble HDMI/DP\n2. Teste un autre port\n3. Réinitialise le CMOS\n4. Vérifie le branchement GPU', actions: [] };
      if (/surchauffe/i.test(lower)) return { response: '🌡️ Surchauffe:\n1. Nettoie les ventilateurs\n2. Change la pâte thermique\n3. Vérifie le airflow\n4. Ajuste les courbes dans BIOS', actions: ['Réserver réparation'] };
      return { response: '🔧 Décris ton problème plus précisément et je verrai comment t\'aider!', actions: [] };
    }

    // ── Thanks
    if (/merci|thank|top|parfait|nickel|3aychek|barak/i.test(lower)) {
      return { response: 'Avec plaisir! 🙌 N\'hésite pas si tu as besoin d\'autre chose. Bonne session! 🎮', actions: [] };
    }

    // ── Default
    return {
      response: 'Je n\'ai pas bien saisi 🤔 Je peux t\'aider avec:',
      actions: ['Chercher un produit','Réparation','Suivre ma commande','Contact']
    };
  },

  _addMsg(text, type, quickActions = []) {
    const body = document.getElementById('chat-body');
    if (!body) return null;

    const wrap = document.createElement('div');
    const msg  = document.createElement('div');
    msg.className = `chat-msg ${type}`;
    // Convert **bold** and \n to HTML
    msg.innerHTML = text
      .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
      .replace(/\n/g, '<br>');
    wrap.appendChild(msg);

    if (quickActions.length && type === 'bot') {
      const qa = document.createElement('div');
      qa.className = 'chat-quick';
      qa.innerHTML = quickActions.map(a =>
        `<button class="chat-quick-btn">${a}</button>`
      ).join('');
      qa.querySelectorAll('.chat-quick-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          document.getElementById('chat-input').value = btn.textContent;
          this.send();
        });
      });
      wrap.appendChild(qa);
    }

    body.appendChild(wrap);
    body.scrollTop = body.scrollHeight;
    return wrap;
  },

  _addTyping() {
    const body = document.getElementById('chat-body');
    if (!body) return null;
    const wrap = document.createElement('div');
    wrap.id = 'typing-' + Date.now();
    wrap.innerHTML = `<div class="chat-msg bot"><span class="loading-dots"><span></span><span></span><span></span></span></div>`;
    body.appendChild(wrap);
    body.scrollTop = body.scrollHeight;
    return wrap.id;
  },

  _removeTyping(id) {
    document.getElementById(id)?.remove();
  },
};
