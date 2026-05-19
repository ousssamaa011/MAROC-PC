<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="description" content="Maroc PC — La tech au goût du Maroc. PC Gaming, Laptops, Téléphones, Réparations. Casablanca."/>
  <title>MAROC PC — Nexus</title>

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap" rel="stylesheet"/>

  <!-- Styles -->
  <link rel="stylesheet" href="assets/css/style.css"/>
  <link rel="stylesheet" href="assets/css/animations.css"/>
</head>
<body>

<!-- ═══════════════════════════════════════════════════════
     CINEMATIC ENTRANCE LOADER
════════════════════════════════════════════════════════════ -->
<div id="loader" aria-hidden="true">
  <div class="loader-star-wrap">
    <svg class="loader-star" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <linearGradient id="starGrad" x1="0%" y1="0%" x2="100%" y2="100%">
          <stop offset="0%"   stop-color="#FF1744"/>
          <stop offset="50%"  stop-color="#FF6B35"/>
          <stop offset="100%" stop-color="#00E5FF"/>
        </linearGradient>
      </defs>
      <!-- Moroccan 8-pointed star path -->
      <path class="star-path" d="
        M100,10 L117,55 L165,38 L148,83 L195,100
        L148,117 L165,162 L117,145 L100,190
        L83,145 L35,162 L52,117 L5,100
        L52,83 L35,38 L83,55 Z
      " fill="none" stroke="url(#starGrad)" stroke-width="2.5"/>
      <!-- Inner star -->
      <path class="star-path-inner" d="
        M100,35 L111,68 L146,57 L135,90 L168,100
        L135,110 L146,143 L111,132 L100,165
        L89,132 L54,143 L65,110 L32,100
        L65,90 L54,57 L89,68 Z
      " fill="none" stroke="url(#starGrad)" stroke-width="1.5" opacity="0.5"/>
      <!-- Center diamond -->
      <polygon class="star-center" points="100,78 112,100 100,122 88,100" fill="none" stroke="url(#starGrad)" stroke-width="1.5"/>
    </svg>
  </div>
  <div class="loader-brand">MAROC<span>PC</span></div>
  <div class="loader-sub">La Tech au Goût du Maroc</div>
  <div class="loader-progress-track"><div class="loader-progress-fill" id="loaderBar"></div></div>
  <div class="loader-percent" id="loaderPct">0%</div>
</div>

<!-- PAGE TRANSITION OVERLAY -->
<div id="page-transition" aria-hidden="true">
  <div class="pt-panel pt-panel-1"></div>
  <div class="pt-panel pt-panel-2"></div>
</div>

<!-- CUSTOM CURSOR -->
<div id="cursor-dot"></div>
<div id="cursor-ring"></div>

<!-- SCROLL PROGRESS -->
<div id="scroll-progress"></div>

<!-- ═══════════════════════════════════════════════════════
     NAVIGATION
════════════════════════════════════════════════════════════ -->
<nav id="nav">
  <div class="nav-inner">
    <div class="nav-logo" data-nav="home">
      <span class="logo-maroc">MAROC</span><span class="logo-pc">PC</span>
      <span class="logo-dot"></span>
    </div>
    <ul class="nav-links" id="nav-links">
      <li><a data-nav="home"    id="nl-home"    class="active">Accueil</a></li>
      <li><a data-nav="catalog" id="nl-catalog">Catalogue</a></li>
      <li><a data-nav="promos"  id="nl-promos">Promos 🔥</a></li>
      <li><a data-nav="repairs" id="nl-repairs">Réparation</a></li>
      <li><a data-nav="account" id="nl-account" class="nav-hidden">Mon Compte</a></li>
      <li><a href="admin.php" id="nl-admin" class="nav-hidden">Admin ⚡</a></li>
    </ul>
    <div class="nav-right">
      <!-- Lang Toggle -->
      <div class="lang-selector" id="lang-selector">
        <button class="lang-btn" id="lang-btn">
          <span id="lang-flag">🇫🇷</span>
          <span id="lang-code">FR</span>
        </button>
        <div class="lang-dropdown" id="lang-dropdown">
          <div class="lang-option active" data-lang="fr">🇫🇷 Français</div>
          <div class="lang-option" data-lang="en">🇬🇧 English</div>
          <div class="lang-option" data-lang="ar">🇲🇦 العربية</div>
          <div class="lang-option" data-lang="es">🇪🇸 Español</div>
        </div>
      </div>
      <!-- Theme Toggle -->
      <div class="theme-switch" id="theme-toggle" title="Mode clair / sombre">
        <i class="icon-sun">☀️</i>
        <i class="icon-moon">🌙</i>
      </div>
      <button class="nav-cart-btn" id="nav-cart-btn" title="Panier">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/></svg>
        <span class="cart-count" id="cart-count">0</span>
      </button>
      <a href="login.php" class="btn btn-glow" id="nav-auth-btn">Se connecter</a>
      <div class="nav-user" id="nav-user-info" style="display:none">
        <div class="nav-avatar" id="nav-avatar-wrap"></div>
      </div>
      <button class="nav-burger" id="nav-burger" aria-label="Menu">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</nav>

<!-- Mobile Menu -->
<div class="mobile-menu" id="mobile-menu">
  <ul>
    <li><a data-nav="home">Accueil</a></li>
    <li><a data-nav="catalog">Catalogue</a></li>
    <li><a data-nav="promos">Promotions 🔥</a></li>
    <li><a data-nav="repairs">Réparation</a></li>
    <li><a data-nav="account">Mon Compte</a></li>
    <li id="mob-admin-li" style="display:none"><a data-nav="admin">Admin ⚡</a></li>
  </ul>
</div>

<!-- ═══════════════════════════════════════════════════════
     MAIN CONTENT — SPA VIEWS
════════════════════════════════════════════════════════════ -->
<main id="main">

  <!-- ── AMBIENT BACKGROUND ── -->
  <div class="ambient" aria-hidden="true">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
    <svg class="zellige-pattern" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <pattern id="zel" x="0" y="0" width="80" height="80" patternUnits="userSpaceOnUse">
          <path d="M40 0L80 40L40 80L0 40Z" fill="none" stroke="rgba(255,255,255,0.025)" stroke-width="0.5"/>
          <path d="M40 10L70 40L40 70L10 40Z" fill="none" stroke="rgba(255,23,68,0.04)" stroke-width="0.5"/>
          <circle cx="40" cy="40" r="4" fill="none" stroke="rgba(0,229,255,0.03)" stroke-width="0.5"/>
        </pattern>
      </defs>
      <rect width="100%" height="100%" fill="url(#zel)"/>
    </svg>
  </div>

  <!-- ════════════════════════════════════════
       VIEW: HOME / LANDING
  ═════════════════════════════════════════════ -->
  <div class="view active" id="view-home">

    <!-- HERO -->
    <section class="hero" id="hero">
      <div class="hero-content">
        <div class="hero-badge" data-reveal>
          <span class="pulse-dot"></span>
          Livraison gratuite dès 5000 MAD &nbsp;·&nbsp; Casablanca & tout le Maroc
        </div>
        <h1 class="hero-title">
          <span class="hero-line" data-reveal data-delay="0">La Tech</span>
          <span class="hero-line hero-accent" data-reveal data-delay="1">au Goût du Maroc.</span>
        </h1>
        <p class="hero-sub" data-reveal data-delay="2">
          PC Gaming, Laptops, Smartphones & Réparation professionnelle. La sélection ultime avec garantie et service client 7j/7.
        </p>
        <div class="hero-actions" data-reveal data-delay="3">
          <button class="btn btn-primary btn-magnetic" data-nav="catalog">
            Explorer le catalogue
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          </button>
          <button class="btn btn-outline btn-magnetic" data-nav="repairs">Réparer mon appareil</button>
        </div>
        <div class="hero-stats" data-reveal data-delay="4">
          <div class="hstat"><span class="hstat-n" data-count="2500">0</span><span>+ Clients</span></div>
          <div class="hstat-divider"></div>
          <div class="hstat"><span class="hstat-n" data-count="500">0</span><span>+ Produits</span></div>
          <div class="hstat-divider"></div>
          <div class="hstat"><span class="hstat-n" data-count="98">0</span><span>% Satisfaits</span></div>
        </div>
      </div>
      <div class="hero-scroll-hint" aria-hidden="true">
        <div class="scroll-line"></div>
        <span>Scroll</span>
      </div>
    </section>

    <!-- TRUST BAR -->
    <div class="trust-bar">
      <div class="trust-item"><span>🚚</span><span>Livraison 24-48h</span></div>
      <div class="trust-item"><span>🛡️</span><span>Garantie 1-3 ans</span></div>
      <div class="trust-item"><span>🔧</span><span>SAV Professionnel</span></div>
      <div class="trust-item"><span>💳</span><span>Paiement sécurisé</span></div>
      <div class="trust-item"><span>📞</span><span>Support 7j/7</span></div>
    </div>

    <!-- FEATURED PRODUCTS (injected by JS) -->
    <section class="section" id="section-featured">
      <div class="container">
        <div class="section-head" data-reveal>
          <div class="section-label">🔥 Top Ventes</div>
          <h2 class="section-title">Les incontournables<br><span class="text-accent">du moment.</span></h2>
        </div>
        <div class="product-grid" id="featured-grid"></div>
        <div class="section-cta" data-reveal>
          <button class="btn btn-outline btn-magnetic" data-nav="catalog">Voir tout le catalogue →</button>
        </div>
      </div>
    </section>

    <!-- SERVICES BENTO -->
    <section class="section section-dark" id="section-services">
      <div class="container">
        <div class="section-head" data-reveal>
          <div class="section-label">Nos Services</div>
          <h2 class="section-title">Plus qu'une boutique.<br><span class="text-accent">Un écosystème tech.</span></h2>
        </div>
        <div class="bento-grid" id="bento-services">
          <div class="bento-card bento-span2" data-reveal data-action="goto-repairs">
            <div class="bento-glow glow-crimson"></div>
            <div class="bento-icon">🔧</div>
            <h3>Réparation Express</h3>
            <p>PC, Laptop, Smartphone, Tablette, Console — Diagnostic gratuit, devis en 30 min. Techniciens certifiés.</p>
            <div class="bento-tags">
              <span>PC Bureau</span><span>Laptop</span><span>iPhone</span><span>Samsung</span>
            </div>
            <div class="bento-arrow">→</div>
          </div>
          <div class="bento-card" data-reveal data-nav="catalog" data-filter="laptop">
            <div class="bento-glow glow-cyan"></div>
            <div class="bento-icon">💻</div>
            <h3>Laptops Gaming & Pro</h3>
            <p>ASUS ROG, Lenovo Legion, HP Omen et plus encore.</p>
          </div>
          <div class="bento-card" data-reveal data-nav="catalog" data-filter="desktop">
            <div class="bento-glow glow-gold"></div>
            <div class="bento-icon">🖥️</div>
            <h3>PC Gaming Custom</h3>
            <p>Assemblage sur mesure selon ton budget et tes jeux.</p>
          </div>
          <div class="bento-card" data-reveal data-nav="catalog" data-filter="smartphone">
            <div class="bento-glow glow-crimson"></div>
            <div class="bento-icon">📱</div>
            <h3>Smartphones</h3>
            <p>iPhone 16, Samsung S25 Ultra, Pixel 9 Pro. Neufs, scellés, garantis.</p>
          </div>
          <div class="bento-card" data-reveal data-nav="catalog" data-filter="gpu">
            <div class="bento-glow glow-cyan"></div>
            <div class="bento-icon">🎮</div>
            <h3>Cartes Graphiques</h3>
            <p>RTX 4090, 4070 Ti Super, RX 7800 XT — stock réel.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- PROMOS SECTION -->
    <section class="section" id="section-promos">
      <div class="container">
        <div class="section-head" data-reveal>
          <div class="section-label">💸 Promotions</div>
          <h2 class="section-title">Économise jusqu'à<br><span class="text-accent">30% aujourd'hui.</span></h2>
        </div>
        <div class="product-grid" id="promo-grid"></div>
      </div>
    </section>

    <!-- REPAIR CTA BANNER -->
    <section class="section" id="section-repair-cta">
      <div class="container">
        <div class="repair-cta-banner" data-reveal>
          <div class="repair-cta-content">
            <div class="repair-cta-icon">🔧</div>
            <div>
              <h3>Ton appareil a un problème ?</h3>
              <p>Diagnostic gratuit · Devis immédiat · Réparation en 24-48h</p>
            </div>
          </div>
          <button class="btn btn-primary btn-magnetic" data-nav="repairs">Réserver une réparation</button>
        </div>
      </div>
    </section>

    <!-- CONTACT -->
    <section class="section section-dark" id="section-contact">
      <div class="container">
        <div class="contact-card" data-reveal>
          <div class="contact-orb"></div>
          <h2 class="section-title">Une question ?<br><span class="text-accent">On est là.</span></h2>
          <p>Notre équipe te répond en moins de 5 minutes, 7j/7.</p>
          <div class="contact-links">
            <span class="contact-link">📍 Casablanca, Maroc</span>
          </div>
        </div>
      </div>
    </section>

  </div><!-- /view-home -->

  <!-- ════════════════════════════════════════
       VIEW: CATALOG
  ═════════════════════════════════════════════ -->
  <div class="view" id="view-catalog">
    <section class="section page-section">
      <div class="container">
        <div class="page-header" data-reveal>
          <div class="section-label">Catalogue</div>
          <h1 class="section-title">Trouve ton bonheur.</h1>
        </div>
        <div class="catalog-controls">
          <input type="search" id="catalog-search" class="ctrl-input" placeholder="🔍 Rechercher..."/>
          <select id="catalog-cat" class="ctrl-select">
            <option value="">Toutes catégories</option>
            <option value="laptop">💻 Laptops</option>
            <option value="desktop">🖥️ PC Bureau</option>
            <option value="gpu">🎮 Cartes Graphiques</option>
            <option value="monitor">🖥️ Écrans</option>
            <option value="peripheral">⌨️ Périphériques</option>
            <option value="component">💾 Composants</option>
            <option value="smartphone">📱 Smartphones</option>
            <option value="tablet">📱 Tablettes</option>
          </select>
          <select id="catalog-sort" class="ctrl-select">
            <option value="created_at-DESC">Nouveautés</option>
            <option value="price-ASC">Prix croissant</option>
            <option value="price-DESC">Prix décroissant</option>
            <option value="views-DESC">Populaires</option>
          </select>
        </div>
        <div class="product-grid" id="catalog-grid"></div>
        <div class="empty-state" id="catalog-empty" style="display:none">
          <div class="empty-icon">🔍</div>
          <h3>Aucun produit trouvé</h3>
          <p>Essaie une autre recherche ou catégorie.</p>
        </div>
        <div class="load-more-wrap"><button class="btn btn-outline" id="load-more-btn" style="display:none">Charger plus</button></div>
      </div>
    </section>
  </div>

  <!-- ════════════════════════════════════════
       VIEW: REPAIRS
  ═════════════════════════════════════════════ -->
  <div class="view" id="view-repairs">
    <section class="section page-section">
      <div class="container" style="max-width:880px">
        <div class="page-header" data-reveal>
          <div class="section-label">🔧 Réparation</div>
          <h1 class="section-title">Réparer mon appareil.</h1>
          <p class="page-desc">Diagnostic gratuit · Devis immédiat · Techniciens certifiés</p>
        </div>

        <!-- Device selector -->
        <div class="device-grid" id="device-selector" data-reveal>
          <div class="device-card" data-device="pc">🖥️<span>PC Bureau</span></div>
          <div class="device-card" data-device="laptop">💻<span>Laptop</span></div>
          <div class="device-card" data-device="smartphone">📱<span>Smartphone</span></div>
          <div class="device-card" data-device="tablet">📱<span>Tablette</span></div>
          <div class="device-card" data-device="monitor">🖥️<span>Écran</span></div>
          <div class="device-card" data-device="printer">🖨️<span>Imprimante</span></div>
          <div class="device-card" data-device="console">🎮<span>Console</span></div>
          <div class="device-card" data-device="other">🔌<span>Autre</span></div>
        </div>

        <!-- Repair form (revealed after device selection) -->
        <div class="repair-form-wrap" id="repair-form-wrap" style="display:none">
          <div class="glass-card" data-reveal>
            <h3 class="form-section-title">Informations sur la panne</h3>
            <div class="form-grid-2">
              <div class="form-group">
                <label class="form-label">Marque *</label>
                <input type="text" class="form-input" id="rep-brand" placeholder="Apple, Samsung, HP..."/>
              </div>
              <div class="form-group">
                <label class="form-label">Modèle *</label>
                <input type="text" class="form-input" id="rep-model" placeholder="iPhone 15, ThinkPad X1..."/>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Type de panne *</label>
              <div class="issue-grid" id="issue-grid">
                <div class="issue-card" data-issue="hardware">⚙️<span>Hardware</span></div>
                <div class="issue-card" data-issue="software">💿<span>Software</span></div>
                <div class="issue-card" data-issue="screen">📺<span>Écran cassé</span></div>
                <div class="issue-card" data-issue="battery">🔋<span>Batterie</span></div>
                <div class="issue-card" data-issue="keyboard">⌨️<span>Clavier/Port</span></div>
                <div class="issue-card" data-issue="virus">🦠<span>Virus/Malware</span></div>
                <div class="issue-card" data-issue="performance">🐌<span>Lenteur</span></div>
                <div class="issue-card" data-issue="water_damage">💧<span>Dégât eau</span></div>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Description du problème *</label>
              <textarea class="form-input" id="rep-desc" rows="4" placeholder="Décris la panne en détail..."></textarea>
            </div>
            <div class="form-group">
              <label class="form-label">Urgence</label>
              <div class="urgency-group">
                <label class="urgency-radio"><input type="radio" name="urgency" value="normal" checked/><span>Normal (3-5j)</span></label>
                <label class="urgency-radio"><input type="radio" name="urgency" value="urgent"/><span>Urgent (24-48h)</span></label>
                <label class="urgency-radio"><input type="radio" name="urgency" value="express"/><span>Express (jour même)</span></label>
              </div>
            </div>
            <h3 class="form-section-title" style="margin-top:2rem">Vos coordonnées</h3>
            <div class="form-grid-2">
              <div class="form-group">
                <label class="form-label">Nom complet *</label>
                <input type="text" class="form-input" id="rep-name" placeholder="Votre nom"/>
              </div>
              <div class="form-group">
                <label class="form-label">Téléphone *</label>
                <input type="tel"  class="form-input" id="rep-phone" placeholder="+212 6XX XXX XXX"/>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Email</label>
              <input type="email" class="form-input" id="rep-email" placeholder="votre@email.com"/>
            </div>
            <div class="form-group">
              <label class="form-label">Adresse de collecte (optionnel)</label>
              <input type="text" class="form-input" id="rep-address" placeholder="Nous pouvons venir chercher votre appareil"/>
            </div>
            <div class="form-group">
              <label class="form-label">Date souhaitée (optionnel)</label>
              <input type="datetime-local" class="form-input" id="rep-date"/>
            </div>
            <button class="btn btn-primary btn-full btn-magnetic" id="repair-submit-btn">
              Envoyer la demande de réparation 🔧
            </button>
          </div>
        </div>

        <!-- My repairs (logged in) -->
        <div id="my-repairs-section" style="display:none;margin-top:3rem">
          <h3 class="section-title" style="font-size:1.5rem">Mes réparations</h3>
          <div id="my-repairs-list"></div>
        </div>
      </div>
    </section>
  </div>

  <!-- ════════════════════════════════════════
       VIEW: CART
  ═════════════════════════════════════════════ -->
  <div class="view" id="view-cart">
    <section class="section page-section">
      <div class="container" style="max-width:840px">
        <div class="page-header" data-reveal>
          <div class="section-label">Simulation</div>
          <h1 class="section-title">Mon panier.</h1>
        </div>
        <div id="cart-page-content">
          <div id="cart-page-items"></div>
          <div class="cart-summary-card" id="cart-summary-card">
            <div class="cart-summary-row"><span>Sous-total</span><span id="cpage-sub">0 MAD</span></div>
            <div class="cart-summary-row"><span>Livraison</span><span id="cpage-ship">Gratuite</span></div>
            <div class="cart-summary-divider"></div>
            <div class="cart-summary-total"><span>Total</span><span id="cpage-total" class="text-accent">0 MAD</span></div>
            <button class="btn btn-primary btn-full btn-magnetic" id="cart-checkout-btn">Valider la commande 🚀</button>
          </div>
        </div>
        <div class="empty-state" id="cart-empty" style="display:none">
          <div class="empty-icon">🛒</div>
          <h3>Ton panier est vide</h3>
          <p>Ajoute des produits depuis le catalogue.</p>
          <button class="btn btn-primary" data-nav="catalog">Explorer le catalogue</button>
        </div>
      </div>
    </section>
  </div>

  <!-- ════════════════════════════════════════
       VIEW: ACCOUNT
  ═════════════════════════════════════════════ -->
  <div class="view" id="view-account">
    <section class="section page-section">
      <div class="container" style="max-width:960px">
        <div class="page-header" data-reveal>
          <div class="section-label">Espace Client</div>
          <h1 class="section-title" id="account-title">Mon compte.</h1>
        </div>
        <div id="account-guest-msg" style="text-align:center;padding:4rem 0">
          <div class="empty-icon">🔐</div>
          <h3>Connectez-vous pour accéder à votre compte</h3>
          <button class="btn btn-primary" id="account-login-btn" style="margin-top:1.5rem">Se connecter</button>
        </div>
        <div id="account-content" style="display:none">
          <div class="account-tabs">
            <button class="acc-tab active" data-tab="overview">Vue générale</button>
            <button class="acc-tab" data-tab="orders">Mes commandes</button>
            <button class="acc-tab" data-tab="repairs">Mes réparations</button>
            <button class="acc-tab" data-tab="settings">Paramètres</button>
          </div>
          <div id="acc-overview" class="acc-panel active"></div>
          <div id="acc-orders"   class="acc-panel" style="display:none"></div>
          <div id="acc-repairs"  class="acc-panel" style="display:none"></div>
          <div id="acc-settings" class="acc-panel" style="display:none"></div>
        </div>
      </div>
    </section>
  </div>

  <!-- ════════════════════════════════════════
       VIEW: ADMIN DASHBOARD
  ═════════════════════════════════════════════ -->
  <div class="view view-admin" id="view-admin">
    <div class="admin-layout">
      <!-- Sidebar -->
      <aside class="admin-sidebar" id="admin-sidebar">
        <div class="admin-brand">
          <span class="logo-maroc">MAROC</span><span class="logo-pc">PC</span>
          <div class="admin-brand-sub">Panneau Admin</div>
        </div>
        <nav class="admin-nav">
          <a class="admin-link active" data-admin-tab="dashboard" id="al-dashboard">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            Tableau de bord
          </a>
          <a class="admin-link" data-admin-tab="orders" id="al-orders">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7H4a2 2 0 00-2 2v6a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>
            Commandes
          </a>
          <a class="admin-link" data-admin-tab="repairs" id="al-repairs">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
            Réparations
          </a>
          <a class="admin-link" data-admin-tab="products" id="al-products">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/></svg>
            Produits
          </a>
          <a class="admin-link" data-admin-tab="users" id="al-users">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
            Utilisateurs
          </a>
        </nav>
        <div class="admin-sidebar-footer">
          <button class="admin-logout-btn" id="admin-logout">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></svg>
            Déconnexion
          </button>
        </div>
      </aside>

      <!-- Main -->
      <div class="admin-main">
        <div class="admin-topbar">
          <button class="admin-menu-toggle" id="admin-menu-toggle">☰</button>
          <div class="admin-topbar-title" id="admin-page-title">Tableau de bord</div>
          <div class="admin-topbar-right">
            <span id="admin-welcome"></span>
          </div>
        </div>
        <div class="admin-content">
          <!-- Dashboard tab -->
          <div class="admin-tab active" id="admin-tab-dashboard"></div>
          <!-- Orders tab -->
          <div class="admin-tab" id="admin-tab-orders" style="display:none"></div>
          <!-- Repairs tab -->
          <div class="admin-tab" id="admin-tab-repairs" style="display:none"></div>
          <!-- Products tab -->
          <div class="admin-tab" id="admin-tab-products" style="display:none"></div>
          <!-- Users tab -->
          <div class="admin-tab" id="admin-tab-users" style="display:none"></div>
        </div>
      </div>
    </div>
  </div>

</main><!-- /main -->

<!-- ═══════════════════════════════════════════════════════
     CART SIDEBAR DRAWER
════════════════════════════════════════════════════════════ -->
<div class="cart-drawer" id="cart-drawer">
  <div class="cart-drawer-header">
    <h3>Mon Panier</h3>
    <button class="cart-drawer-close" id="cart-close">✕</button>
  </div>
  <div class="cart-drawer-body" id="cart-drawer-body"></div>
  <div class="cart-drawer-footer">
    <div class="cart-total-row"><span>Total</span><span id="cart-drawer-total" class="text-accent">0 MAD</span></div>
    <button class="btn btn-primary btn-full" id="cart-go-checkout">Valider →</button>
  </div>
</div>
<div class="cart-overlay" id="cart-overlay"></div>

<!-- ═══════════════════════════════════════════════════════
     AUTH MODAL
════════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="auth-modal">
  <div class="modal glass-card">
    <button class="modal-close" id="auth-modal-close">✕</button>
    <div id="auth-login-panel">
      <h2 class="modal-title">Connexion</h2>
      <p class="modal-sub">Accède à ton compte Maroc PC</p>
      <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-input" id="login-email" placeholder="ton@email.com"/></div>
      <div class="form-group"><label class="form-label">Mot de passe</label><input type="password" class="form-input" id="login-pwd" placeholder="••••••"/></div>
      <button class="btn btn-primary btn-full" id="login-btn">Se connecter</button>
      <p class="modal-switch">Pas de compte ? <a id="show-register">S'inscrire</a></p>
    </div>
    <div id="auth-register-panel" style="display:none">
      <h2 class="modal-title">Créer un compte</h2>
      <p class="modal-sub">Rejoins la communauté Maroc PC</p>
      <div class="form-group"><label class="form-label">Nom complet</label><input type="text" class="form-input" id="reg-name" placeholder="Youness Alaoui"/></div>
      <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-input" id="reg-email" placeholder="ton@email.com"/></div>
      <div class="form-group"><label class="form-label">Téléphone</label><input type="tel" class="form-input" id="reg-phone" placeholder="+212 6XX XXX XXX"/></div>
      <div class="form-group"><label class="form-label">Mot de passe</label><input type="password" class="form-input" id="reg-pwd" placeholder="Min. 6 caractères"/></div>
      <button class="btn btn-primary btn-full" id="register-btn">Créer mon compte</button>
      <p class="modal-switch">Déjà un compte ? <a id="show-login">Se connecter</a></p>
    </div>
  </div>
</div>

<!-- CHECKOUT MODAL -->
<div class="modal-overlay" id="checkout-modal">
  <div class="modal glass-card">
    <button class="modal-close" id="checkout-modal-close">✕</button>
    <h2 class="modal-title">Finaliser la commande</h2>
    <div class="form-group"><label class="form-label">Adresse de livraison *</label><input type="text" class="form-input" id="co-address" placeholder="N° Rue, Quartier"/></div>
    <div class="form-grid-2">
      <div class="form-group"><label class="form-label">Ville *</label><input type="text" class="form-input" id="co-city" placeholder="Casablanca" value="Casablanca"/></div>
      <div class="form-group"><label class="form-label">Téléphone *</label><input type="tel" class="form-input" id="co-phone" placeholder="+212 6XX XXX XXX"/></div>
    </div>
    <div class="form-group"><label class="form-label">Notes (optionnel)</label><textarea class="form-input" id="co-notes" rows="2" placeholder="Instructions livraison..."></textarea></div>
    <button class="btn btn-primary btn-full btn-magnetic" id="co-submit">Passer la commande 🚀</button>
  </div>
</div>

<!-- PRODUCT DETAIL MODAL -->
<div class="modal-overlay" id="product-modal">
  <div class="modal modal-xl glass-card" id="product-modal-inner"></div>
</div>

<!-- USER PROFILE MODAL (Admin) -->
<div class="modal-overlay" id="user-profile-modal">
  <div class="modal modal-xl glass-card" id="user-profile-inner"></div>
</div>

<!-- ═══════════════════════════════════════════════════════
     AI CHATBOT — ZAK
════════════════════════════════════════════════════════════ -->
<div class="chat-fab" id="chat-fab" title="Parler à Zak IA">
  <div class="chat-fab-inner">🤖</div>
  <div class="chat-fab-ring"></div>
</div>
<div class="chat-widget" id="chat-widget">
  <div class="chat-header">
    <div class="chat-avatar">🤖</div>
    <div><strong>Zak</strong><small>Assistant IA · En ligne</small></div>
    <button class="chat-close" id="chat-close">✕</button>
  </div>
  <div class="chat-body" id="chat-body"></div>
  <div class="chat-input-row">
    <input type="text" class="chat-input" id="chat-input" placeholder="Pose ta question..."/>
    <button class="chat-send" id="chat-send">→</button>
  </div>
</div>

<!-- TOAST CONTAINER -->
<div class="toast-container" id="toast-container"></div>

<!-- FOOTER -->
<footer id="main-footer">
  <div class="footer-inner">
    <div class="footer-col">
      <div class="footer-brand"><span class="logo-maroc">MAROC</span><span class="logo-pc">PC</span></div>
      <p>La tech au goût du Maroc depuis 2020. PC Gaming, Laptops, Smartphones, Réparation — Service client premium 7j/7.</p>
    </div>
    <div class="footer-col">
      <div class="footer-heading">Boutique</div>
      <ul>
        <li><a data-nav="catalog">Catalogue</a></li>
        <li><a data-nav="promos">Promotions</a></li>
        <li><a data-nav="catalog" data-filter="laptop">Laptops</a></li>
        <li><a data-nav="catalog" data-filter="gpu">Cartes Graphiques</a></li>
        <li><a data-nav="catalog" data-filter="smartphone">Smartphones</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <div class="footer-heading">Services</div>
      <ul>
        <li><a data-nav="repairs">Réparation PC</a></li>
        <li><a data-nav="repairs">Réparation Laptop</a></li>
        <li><a data-nav="repairs">Réparation Mobile</a></li>
        <li><a data-nav="account">Suivi Commande</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <div class="footer-heading">Contact</div>
      <ul>
        <li>Casablanca, Maroc</li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <span>© 2026 Maroc PC. Tous droits réservés.</span>
    <span>Maroc PC © 2026</span>
  </div>
</footer>

<!-- GSAP + ScrollTrigger from CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>

<!-- App Scripts (order matters) -->
<script src="assets/js/app.js"></script>
<script src="assets/js/router.js"></script>
<script src="assets/js/auth.js"></script>
<script src="assets/js/cart.js"></script>
<script src="assets/js/catalog.js"></script>
<script src="assets/js/repairs.js"></script>
<script src="assets/js/admin.js"></script>
<script src="assets/js/agent.js"></script>

</body>
</html>
