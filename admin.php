<?php
session_start();
require_once __DIR__ . '/config/db.php';
if (
    (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') &&
    (empty($_SESSION['admin_id']) || empty($_SESSION['is_admin']))
) {
    header('Location: login.php'); exit;
}
$db = DB::get();
if (!empty($_SESSION['user_id'])) {
    $user = $db->prepare('SELECT name,email FROM users WHERE id=?');
    $user->execute([$_SESSION['user_id']]);
    $admin = $user->fetch(PDO::FETCH_ASSOC);
} else {
    $admin = [
        'name' => $_SESSION['admin_name'] ?? 'Admin OMNI',
        'email' => 'admin@marocpc.ma'
    ];
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Admin Dashboard — MAROC PC</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="assets/css/style.css"/>
</head>
<body style="cursor:auto">
<div class="view view-admin active" id="view-admin" style="display:flex">
  <div class="admin-layout">
    <aside class="admin-sidebar" id="admin-sidebar" style="transform:none">
      <div class="admin-brand">
        <span class="logo-maroc">MAROC</span><span class="logo-pc">PC</span>
        <div class="admin-brand-sub">Panneau Admin</div>
      </div>
      <nav class="admin-nav">
        <a class="admin-link active" data-admin-tab="dashboard" id="al-dashboard">📊 Tableau de bord</a>
        <a class="admin-link" data-admin-tab="orders" id="al-orders">📦 Commandes</a>
        <a class="admin-link" data-admin-tab="products" id="al-products">🛒 Produits</a>
        <a class="admin-link" data-admin-tab="users" id="al-users">👥 Utilisateurs</a>
        <a class="admin-link" data-admin-tab="repairs" id="al-repairs">🔧 Réparations</a>
      </nav>
      <div class="admin-sidebar-footer">
        <a href="index.php" class="admin-logout-btn">🏠 Retour au site</a>
        <button class="admin-logout-btn" id="admin-logout" onclick="fetch('api/auth.php?action=logout',{method:'POST',headers:{'Content-Type':'application/json'},body:'{}'}).then(()=>location.href='login.php')">🚪 Déconnexion</button>
      </div>
    </aside>
    <div class="admin-main">
      <div class="admin-topbar">
        <button class="admin-menu-toggle" id="admin-menu-toggle">☰</button>
        <div class="admin-topbar-title" id="admin-page-title">Tableau de bord</div>
        <div class="admin-topbar-right"><span id="admin-welcome">👋 <?= htmlspecialchars($admin['name']) ?></span></div>
      </div>
      <div class="admin-content">
        <div class="admin-tab active" id="admin-tab-dashboard"></div>
        <div class="admin-tab" id="admin-tab-orders" style="display:none"></div>
        <div class="admin-tab" id="admin-tab-products" style="display:none"></div>
        <div class="admin-tab" id="admin-tab-users" style="display:none"></div>
        <div class="admin-tab" id="admin-tab-repairs" style="display:none"></div>
      </div>
    </div>
  </div>
</div>
<div class="modal-overlay" id="user-profile-modal"><div class="modal modal-xl glass-card" id="user-profile-inner"></div></div>
<div class="toast-container" id="toast-container"></div>
<script>
// Minimal API/Toast/Fmt stubs for admin.js
const API={base:'api',async request(e,m='GET',b=null){const o={method:m,headers:{'Content-Type':'application/json'},credentials:'same-origin'};if(b)o.body=JSON.stringify(b);const r=await fetch(this.base+'/'+e,o),d=await r.json();if(!d.success)throw new Error(d.error||'Erreur');return d.data},get(e){return this.request(e)},post(e,b){return this.request(e,'POST',b)},put(e,b){return this.request(e,'PUT',b)},delete(e){return this.request(e,'DELETE')}};
const Toast={container:null,init(){this.container=document.getElementById('toast-container')},show(m,t='success',d=3800){const e=document.createElement('div');e.className='toast';e.innerHTML=`<div class="toast-dot ${t}"></div><span class="toast-msg">${m}</span>`;this.container.appendChild(e);requestAnimationFrame(()=>requestAnimationFrame(()=>e.classList.add('show')));setTimeout(()=>{e.classList.remove('show');setTimeout(()=>e.remove(),500)},d)},success(m){this.show(m,'success')},error(m){this.show(m,'error')},info(m){this.show(m,'info')},warn(m){this.show(m,'warn')}};
const Fmt={price(n){return Number(n).toLocaleString('fr-FR')+' MAD'},date(d){return new Date(d).toLocaleDateString('fr-FR',{day:'2-digit',month:'short',year:'numeric'})},status(s){const m={pending:'⏳ En attente',confirmed:'✅ Confirmée',processing:'⚙️ En cours',shipped:'🚚 Expédiée',delivered:'📦 Livrée',cancelled:'❌ Annulée',submitted:'📤 Soumise',diagnosed:'🔍 Diagnostiquée',in_progress:'🔧 En réparation',ready:'✅ Prête',awaiting_approval:'⏸️ Attente approbation',waiting_parts:'📦 Attente pièces'};return m[s]||s},device(d){const m={pc:'🖥️ PC',laptop:'💻 Laptop',smartphone:'📱 Smartphone',tablet:'📱 Tablette',monitor:'🖥️ Écran',printer:'🖨️ Imprimante',console:'🎮 Console',other:'🔌 Autre'};return m[d]||d},category(c){const m={laptop:'💻 Laptop',desktop:'🖥️ PC Bureau',gpu:'🎮 GPU',monitor:'🖥️ Écran',peripheral:'⌨️ Périphérique',component:'💾 Composant',smartphone:'📱 Smartphone',tablet:'📱 Tablette'};return m[c]||c},badge(b){return{new:'badge-new',hot:'badge-hot',promo:'badge-promo',low:'badge-low'}[b]||''},badgeText(b){return{new:'Nouveau',hot:'🔥 HOT',promo:'Promo',low:'Stock faible'}[b]||''}};
const Auth={user:{name:'<?= addslashes($admin['name']) ?>',role:'admin',email:'<?= addslashes($admin['email']) ?>'}};
</script>
<script src="assets/js/admin.js"></script>
<script>
Toast.init();
document.getElementById('admin-menu-toggle')?.addEventListener('click',()=>document.getElementById('admin-sidebar').classList.toggle('open'));
Admin.render();
</script>
</body>
</html>
