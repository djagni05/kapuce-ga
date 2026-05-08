<?php
// ============================================================
// KAPUCE.G — Panneau d'administration
// ============================================================
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireAdmin();
$user = currentUser();
$db   = getDB();

// KPIs
$usersTotal  = (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$listingsTotal=(int)$db->query('SELECT COUNT(*) FROM listings WHERE status="active"')->fetchColumn();
$pendingUsers= (int)$db->query('SELECT COUNT(*) FROM users WHERE status="pending"')->fetchColumn();
$revenueTotal= (float)($db->query('SELECT COALESCE(SUM(total_kapuce),0) FROM kapuce_transactions WHERE statut="completed"')->fetchColumn());

// Utilisateurs en attente
$pending = $db->query('SELECT * FROM users WHERE status="pending" ORDER BY created_at DESC')->fetchAll();

// Annonces récentes
$recentListings = $db->query(
    'SELECT l.*, u.name AS owner_name FROM listings l JOIN users u ON u.id = l.owner_id ORDER BY l.created_at DESC LIMIT 10'
)->fetchAll();

// Derniers utilisateurs
$recentUsers = $db->query('SELECT * FROM users ORDER BY created_at DESC LIMIT 10')->fetchAll();

$pageTitle  = 'Administration – KAPUCE.G';
$metaRobots = 'noindex, nofollow';

$extraHead = '<style>
.admin-wrap{display:grid;grid-template-columns:260px 1fr;min-height:calc(100vh - 68px)}
.admin-sidebar{background:linear-gradient(180deg,#0F172A 0%,#1E2A5E 100%);padding:0;position:sticky;top:68px;height:calc(100vh - 68px);overflow-y:auto;display:flex;flex-direction:column}
.admin-profile{padding:1.75rem 1.4rem 1.25rem;border-bottom:1px solid rgba(255,255,255,.08)}
.admin-profile-avatar{width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,#1B4FD8,#059669);color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.3rem;font-weight:800;margin-bottom:.85rem}
.admin-profile-name{font-weight:700;font-size:.95rem;color:#fff}
.admin-profile-role{font-size:.7rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:rgba(255,255,255,.4)}
.admin-nav{padding:.75rem 0;flex:1}
.admin-nav-section{padding:.35rem 1.4rem .2rem;font-size:.62rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.28);margin-top:.5rem}
.admin-nav a{display:flex;align-items:center;justify-content:space-between;padding:.72rem 1.4rem;font-size:.85rem;font-weight:500;color:rgba(255,255,255,.55);border-left:3px solid transparent;transition:all .18s ease;cursor:pointer}
.admin-nav a:hover{background:rgba(255,255,255,.06);color:rgba(255,255,255,.9)}
.admin-nav a.active{background:rgba(27,79,216,.35);color:#fff;border-left-color:var(--blue);font-weight:600}
.admin-nav a i{width:18px;margin-right:.6rem;opacity:.8}
.admin-main{background:var(--bg);padding:2rem;overflow-y:auto}
.kpi-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:1rem;margin-bottom:2rem}
.admin-tab-content{display:none}.admin-tab-content.active{display:block}
@media(max-width:1024px){.admin-wrap{grid-template-columns:1fr}.admin-sidebar{display:none}}
</style>';

include __DIR__ . '/includes/header.php';
?>

<div class="admin-wrap">
  <!-- ── Sidebar ── -->
  <aside class="admin-sidebar">
    <div class="admin-profile">
      <div class="admin-profile-avatar"><?= e(mb_substr($user['name'], 0, 1)) ?></div>
      <div class="admin-profile-name"><?= e($user['name']) ?></div>
      <div class="admin-profile-role">Administrateur</div>
    </div>
    <nav class="admin-nav">
      <div class="admin-nav-section">Vue d'ensemble</div>
      <a href="#" onclick="showTab('dashboard')" class="active" id="nav-dashboard"><i class="fa-solid fa-gauge-high"></i> Tableau de bord</a>
      <div class="admin-nav-section">Gestion</div>
      <a href="#" onclick="showTab('users')" id="nav-users"><i class="fa-solid fa-users"></i> Utilisateurs <?php if ($pendingUsers): ?><span class="badge badge-blue"><?= $pendingUsers ?></span><?php endif; ?></a>
      <a href="#" onclick="showTab('listings')" id="nav-listings"><i class="fa-solid fa-list"></i> Annonces</a>
      <a href="#" onclick="showTab('messages')" id="nav-messages"><i class="fa-regular fa-comment-dots"></i> Messages filtrés</a>
      <div class="admin-nav-section">Monétisation</div>
      <a href="#" onclick="showTab('config')" id="nav-config"><i class="fa-solid fa-sliders"></i> Configuration</a>
      <a href="#" onclick="showTab('plans')" id="nav-plans"><i class="fa-solid fa-crown"></i> Plans</a>
      <a href="#" onclick="showTab('badges')" id="nav-badges"><i class="fa-solid fa-certificate"></i> Badges vérifiés</a>
      <a href="#" onclick="showTab('revenue')" id="nav-revenue"><i class="fa-solid fa-chart-line"></i> Revenus</a>
    </nav>
    <div style="padding:1rem 1.4rem;border-top:1px solid rgba(255,255,255,.08)">
      <a href="/index.php" style="display:flex;align-items:center;gap:.55rem;font-size:.83rem;color:rgba(255,255,255,.45);padding:.4rem 0;text-decoration:none"><i class="fa-solid fa-arrow-left"></i> Retour au site</a>
    </div>
  </aside>

  <!-- ── Contenu ── -->
  <main class="admin-main">

    <!-- ── Dashboard ── -->
    <div class="admin-tab-content active" id="tab-dashboard">
      <h2 style="margin-bottom:1.5rem">Vue d'ensemble</h2>
      <div class="kpi-grid">
        <div class="kpi-card" style="--kpi-color:var(--blue);--kpi-bg:var(--blue-xl)">
          <div class="kpi-icon"><i class="fa-solid fa-users"></i></div>
          <div><div style="font-size:1.6rem;font-weight:800"><?= $usersTotal ?></div><div style="font-size:.8rem;color:var(--muted)">Utilisateurs</div></div>
        </div>
        <div class="kpi-card" style="--kpi-color:var(--green);--kpi-bg:#F0FDF4">
          <div class="kpi-icon"><i class="fa-solid fa-list"></i></div>
          <div><div style="font-size:1.6rem;font-weight:800"><?= $listingsTotal ?></div><div style="font-size:.8rem;color:var(--muted)">Annonces actives</div></div>
        </div>
        <div class="kpi-card" style="--kpi-color:var(--yellow);--kpi-bg:#FEF3C7">
          <div class="kpi-icon"><i class="fa-solid fa-clock"></i></div>
          <div><div style="font-size:1.6rem;font-weight:800"><?= $pendingUsers ?></div><div style="font-size:.8rem;color:var(--muted)">En attente</div></div>
        </div>
        <div class="kpi-card" style="--kpi-color:#7C3AED;--kpi-bg:#F5F3FF">
          <div class="kpi-icon"><i class="fa-solid fa-coins"></i></div>
          <div><div style="font-size:1.6rem;font-weight:800"><?= formatPrice($revenueTotal) ?></div><div style="font-size:.8rem;color:var(--muted)">Revenus</div></div>
        </div>
      </div>

      <!-- Comptes en attente -->
      <?php if (!empty($pending)): ?>
      <div class="card" style="padding:1.5rem;margin-bottom:1.5rem">
        <h3 style="margin-bottom:1rem;font-size:1rem">⏳ Comptes en attente de validation (<?= count($pending) ?>)</h3>
        <?php foreach ($pending as $u): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.85rem 0;border-bottom:1px solid var(--border);flex-wrap:wrap">
          <div>
            <strong style="font-size:.9rem"><?= e($u['name']) ?></strong>
            <span style="font-size:.78rem;color:var(--muted);margin-left:.5rem"><?= e($u['email']) ?></span>
            <span class="badge <?= $u['role']==='student'?'badge-student':($u['role']==='agent'?'badge-gold':'badge-blue') ?>" style="margin-left:.5rem"><?= e(ucfirst($u['role'])) ?></span>
          </div>
          <div style="display:flex;gap:.5rem">
            <button onclick="validateUser('<?= e($u['id']) ?>','approve')" class="btn btn-primary btn-sm">✓ Valider</button>
            <button onclick="validateUser('<?= e($u['id']) ?>','reject')" class="btn btn-sm" style="background:#FEE2E2;color:var(--red)">✕ Refuser</button>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- Derniers utilisateurs -->
      <div class="card" style="padding:1.5rem;margin-bottom:1.5rem">
        <h3 style="margin-bottom:1rem;font-size:1rem">Derniers inscrits</h3>
        <div style="overflow-x:auto">
        <table style="width:100%;font-size:.85rem;border-collapse:collapse">
          <thead><tr style="border-bottom:2px solid var(--border)">
            <th style="text-align:left;padding:.5rem">Nom</th><th style="text-align:left;padding:.5rem">Email</th><th style="text-align:left;padding:.5rem">Rôle</th><th style="text-align:left;padding:.5rem">Statut</th><th style="text-align:left;padding:.5rem">Inscription</th><th></th>
          </tr></thead>
          <tbody>
          <?php foreach ($recentUsers as $u): ?>
          <tr style="border-bottom:1px solid var(--border)">
            <td style="padding:.5rem"><?= e($u['name']) ?></td>
            <td style="padding:.5rem;color:var(--muted)"><?= e($u['email']) ?></td>
            <td style="padding:.5rem"><span class="badge badge-blue"><?= e(ucfirst($u['role'])) ?></span></td>
            <td style="padding:.5rem"><span class="badge <?= $u['status']==='active'?'badge-green':($u['status']==='pending'?'badge-gold':'') ?>"><?= e(ucfirst($u['status'])) ?></span></td>
            <td style="padding:.5rem;color:var(--muted)"><?= timeAgo((int)$u['created_at']) ?></td>
            <td style="padding:.5rem">
              <button onclick="toggleUser('<?= e($u['id']) ?>')" class="btn btn-ghost btn-sm" title="<?= $u['active'] ? 'Désactiver' : 'Activer' ?>">
                <i class="fa-solid fa-<?= $u['active'] ? 'toggle-on' : 'toggle-off' ?>"></i>
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      </div>

      <!-- Dernières annonces -->
      <div class="card" style="padding:1.5rem">
        <h3 style="margin-bottom:1rem;font-size:1rem">Dernières annonces</h3>
        <div style="overflow-x:auto">
        <table style="width:100%;font-size:.85rem;border-collapse:collapse">
          <thead><tr style="border-bottom:2px solid var(--border)">
            <th style="text-align:left;padding:.5rem">Titre</th><th style="text-align:left;padding:.5rem">Propriétaire</th><th style="text-align:left;padding:.5rem">Prix</th><th style="text-align:left;padding:.5rem">Ville</th><th style="text-align:left;padding:.5rem">Statut</th><th></th>
          </tr></thead>
          <tbody>
          <?php foreach ($recentListings as $l): ?>
          <tr style="border-bottom:1px solid var(--border)">
            <td style="padding:.5rem"><a href="/listing-detail.php?id=<?= e($l['id']) ?>" style="color:var(--blue)"><?= e(mb_substr($l['title'], 0, 40)) ?><?= mb_strlen($l['title']) > 40 ? '…' : '' ?></a></td>
            <td style="padding:.5rem;color:var(--muted)"><?= e($l['owner_name']) ?></td>
            <td style="padding:.5rem"><?= formatPrice((float)$l['price']) ?></td>
            <td style="padding:.5rem;color:var(--muted)"><?= e($l['city'] ?? '—') ?></td>
            <td style="padding:.5rem"><span class="badge <?= $l['status']==='active'?'badge-green':'' ?>"><?= e(ucfirst($l['status'])) ?></span></td>
            <td style="padding:.5rem;display:flex;gap:.3rem">
              <button onclick="featureListing('<?= e($l['id']) ?>',<?= $l['featured'] ? 0 : 1 ?>)" class="btn btn-ghost btn-sm" title="<?= $l['featured'] ? 'Retirer vedette' : 'Mettre en vedette' ?>"><i class="fa-solid fa-star" style="color:<?= $l['featured']?'var(--yellow)':'var(--muted)' ?>"></i></button>
              <button onclick="deleteListing('<?= e($l['id']) ?>')" class="btn btn-ghost btn-sm" style="color:var(--red)"><i class="fa-solid fa-trash"></i></button>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>

    <!-- ── Config plateforme ── -->
    <div class="admin-tab-content" id="tab-config">
      <h2 style="margin-bottom:1.5rem">Configuration des commissions</h2>
      <div class="card" style="padding:1.75rem;max-width:560px">
        <div id="config-msg" style="display:none;margin-bottom:1rem"></div>
        <div class="form-group">
          <label class="form-label">Commissions actives</label>
          <label style="display:flex;align-items:center;gap:.75rem;cursor:pointer">
            <input type="checkbox" id="cfg-commissions">
            <span>Activer les commissions sur transactions</span>
          </label>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-top:1rem">
          <div class="form-group"><label class="form-label">Taux Utilisateur (%)</label><input type="number" id="cfg-user" class="form-input" step="0.1"></div>
          <div class="form-group"><label class="form-label">Taux Étudiant (%)</label><input type="number" id="cfg-student" class="form-input" step="0.1"></div>
          <div class="form-group"><label class="form-label">Taux Propriétaire (%)</label><input type="number" id="cfg-owner" class="form-input" step="0.1"></div>
          <div class="form-group"><label class="form-label">Taux Agence (%)</label><input type="number" id="cfg-agency" class="form-input" step="0.1"></div>
        </div>
        <button class="btn btn-primary" onclick="saveConfig()">Enregistrer</button>
      </div>
    </div>

    <!-- ── Badges ── -->
    <div class="admin-tab-content" id="tab-badges">
      <h2 style="margin-bottom:1.5rem">Demandes de badge vérifié</h2>
      <div id="badges-list" class="card" style="padding:1.5rem">Chargement…</div>
    </div>

    <!-- ── Revenus ── -->
    <div class="admin-tab-content" id="tab-revenue">
      <h2 style="margin-bottom:1.5rem">Revenus</h2>
      <div id="revenue-stats" class="kpi-grid">Chargement…</div>
    </div>

    <!-- ── Messages filtrés ── -->
    <div class="admin-tab-content" id="tab-messages">
      <h2 style="margin-bottom:1.5rem">Logs de messages filtrés</h2>
      <div id="filter-logs-list" class="card" style="padding:1.5rem">Chargement…</div>
    </div>

    <!-- ── Plans ── -->
    <div class="admin-tab-content" id="tab-plans">
      <h2 style="margin-bottom:1.5rem">Plans d'abonnement</h2>
      <div id="plans-list" class="card" style="padding:1.5rem">Chargement…</div>
    </div>

    <!-- ── Utilisateurs ── -->
    <div class="admin-tab-content" id="tab-users">
      <h2 style="margin-bottom:1.5rem">Gestion utilisateurs</h2>
      <div id="users-table" class="card" style="padding:1.5rem">Chargement…</div>
    </div>

    <!-- ── Annonces ── -->
    <div class="admin-tab-content" id="tab-listings">
      <h2 style="margin-bottom:1.5rem">Gestion annonces</h2>
      <div id="listings-table" class="card" style="padding:1.5rem">Chargement…</div>
    </div>

  </main>
</div>

<?php
$extraScripts = '<script>
function showTab(name) {
  document.querySelectorAll(".admin-tab-content").forEach(t => t.classList.remove("active"));
  document.querySelectorAll(".admin-nav a").forEach(a => a.classList.remove("active"));
  document.getElementById("tab-"+name)?.classList.add("active");
  document.getElementById("nav-"+name)?.classList.add("active");
  // Charger les données dynamiques
  if (name === "config")   loadConfig();
  if (name === "badges")   loadBadges();
  if (name === "revenue")  loadRevenue();
  if (name === "messages") loadFilterLogs();
  if (name === "plans")    loadPlans();
  if (name === "users")    loadUsers();
  if (name === "listings") loadAdminListings();
}

async function validateUser(id, type) {
  const res = await fetch("/api/admin.php?action=validate_user", {
    method:"POST", headers:{"Content-Type":"application/json"},
    body: JSON.stringify({user_id: id, type})
  });
  const d = await res.json();
  if (d.success) { showToast(type==="approve" ? "Compte validé !" : "Compte refusé.", "success"); setTimeout(()=>location.reload(), 1000); }
  else showToast(d.error || "Erreur.", "error");
}

async function toggleUser(id) {
  const res = await fetch("/api/admin.php?action=toggle_user", {
    method:"POST", headers:{"Content-Type":"application/json"}, body: JSON.stringify({user_id:id})
  });
  const d = await res.json();
  if (d.success) { showToast(d.active ? "Compte activé." : "Compte désactivé.", "success"); }
}

async function featureListing(id, val) {
  const res = await fetch("/api/admin.php?action=feature_listing", {
    method:"POST", headers:{"Content-Type":"application/json"}, body: JSON.stringify({id, featured: val})
  });
  const d = await res.json();
  if (d.success) { showToast("Annonce mise à jour.", "success"); setTimeout(()=>location.reload(), 800); }
}

async function deleteListing(id) {
  if (!confirm("Supprimer cette annonce ?")) return;
  const res = await fetch("/api/admin.php?action=delete_listing", {
    method:"POST", headers:{"Content-Type":"application/json"}, body: JSON.stringify({id})
  });
  const d = await res.json();
  if (d.success) { showToast("Annonce supprimée.", "success"); setTimeout(()=>location.reload(), 800); }
}

async function loadConfig() {
  const res = await fetch("/api/admin.php?action=platform_config");
  const d   = await res.json();
  if (!d.success) return;
  const c = d.config;
  document.getElementById("cfg-commissions").checked = !!c.commissions_actives;
  document.getElementById("cfg-user").value    = c.taux_utilisateur;
  document.getElementById("cfg-student").value = c.taux_etudiant;
  document.getElementById("cfg-owner").value   = c.taux_proprietaire;
  document.getElementById("cfg-agency").value  = c.taux_agence;
}

async function saveConfig() {
  const data = {
    commissions_actives: document.getElementById("cfg-commissions").checked ? 1 : 0,
    taux_utilisateur:    parseFloat(document.getElementById("cfg-user").value),
    taux_etudiant:       parseFloat(document.getElementById("cfg-student").value),
    taux_proprietaire:   parseFloat(document.getElementById("cfg-owner").value),
    taux_agence:         parseFloat(document.getElementById("cfg-agency").value),
  };
  const res = await fetch("/api/admin.php?action=platform_config", {
    method:"POST", headers:{"Content-Type":"application/json"}, body:JSON.stringify(data)
  });
  const d = await res.json();
  showToast(d.success ? "Configuration sauvegardée !" : (d.error||"Erreur."), d.success?"success":"error");
}

async function loadBadges() {
  const res = await fetch("/api/admin.php?action=badge_requests");
  const d   = await res.json(); if (!d.success) return;
  const el  = document.getElementById("badges-list");
  if (!d.requests.length) { el.innerHTML="<p style='color:var(--muted)'>Aucune demande.</p>"; return; }
  el.innerHTML = d.requests.map(r=>`
    <div style="display:flex;align-items:center;justify-content:space-between;padding:.85rem 0;border-bottom:1px solid var(--border);flex-wrap:wrap;gap:.5rem">
      <div><strong>${r.name}</strong> <span style="color:var(--muted);font-size:.8rem">${r.email}</span>
        <span class="badge ${r.statut==="approved"?"badge-green":r.statut==="pending"?"badge-gold":""}">${r.statut}</span></div>
      ${r.statut==="pending"?`<button onclick="approveBadge('${r.id}')" class="btn btn-primary btn-sm">✓ Approuver</button>`:""}
    </div>`).join("");
}

async function approveBadge(id) {
  const res = await fetch("/api/admin.php?action=approve_badge", {
    method:"POST", headers:{"Content-Type":"application/json"}, body:JSON.stringify({id})
  });
  const d = await res.json();
  if (d.success) { showToast("Badge accordé !", "success"); loadBadges(); }
}

async function loadRevenue() {
  const res = await fetch("/api/admin.php?action=revenue_stats");
  const d   = await res.json(); if (!d.success) return;
  const s   = d.stats;
  document.getElementById("revenue-stats").innerHTML = `
    <div class="kpi-card" style="--kpi-color:var(--blue);--kpi-bg:var(--blue-xl)"><div class="kpi-icon"><i class="fa-solid fa-coins"></i></div><div><div style="font-size:1.4rem;font-weight:800">${s.commissions.toLocaleString("fr-FR")} FCFA</div><div style="font-size:.8rem;color:var(--muted)">Commissions (${s.txn_count} txns)</div></div></div>
    <div class="kpi-card" style="--kpi-color:var(--green);--kpi-bg:#F0FDF4"><div class="kpi-icon"><i class="fa-solid fa-crown"></i></div><div><div style="font-size:1.4rem;font-weight:800">${s.subscriptions.toLocaleString("fr-FR")} FCFA</div><div style="font-size:.8rem;color:var(--muted)">Abonnements (${s.sub_count})</div></div></div>
    <div class="kpi-card" style="--kpi-color:var(--yellow);--kpi-bg:#FEF3C7"><div class="kpi-icon"><i class="fa-solid fa-star"></i></div><div><div style="font-size:1.4rem;font-weight:800">${s.sponsored.toLocaleString("fr-FR")} FCFA</div><div style="font-size:.8rem;color:var(--muted)">Annonces sponsorisées</div></div></div>
    <div class="kpi-card" style="--kpi-color:#7C3AED;--kpi-bg:#F5F3FF"><div class="kpi-icon"><i class="fa-solid fa-certificate"></i></div><div><div style="font-size:1.4rem;font-weight:800">${s.badges.toLocaleString("fr-FR")} FCFA</div><div style="font-size:.8rem;color:var(--muted)">Badges vérifiés</div></div></div>`;
}

async function loadFilterLogs() {
  const res = await fetch("/api/admin.php?action=filter_logs");
  const d   = await res.json(); if (!d.success) return;
  const el  = document.getElementById("filter-logs-list");
  if (!d.logs.length) { el.innerHTML="<p style='color:var(--muted)'>Aucun log.</p>"; return; }
  el.innerHTML = `<table style="width:100%;font-size:.83rem;border-collapse:collapse"><thead><tr style="border-bottom:2px solid var(--border)"><th style="text-align:left;padding:.5rem">Expéditeur</th><th style="text-align:left;padding:.5rem">Violations</th><th style="text-align:left;padding:.5rem">Date</th></tr></thead><tbody>` +
    d.logs.map(l=>`<tr style="border-bottom:1px solid var(--border)"><td style="padding:.5rem">${l.sender_name||"?"}</td><td style="padding:.5rem;color:var(--muted);font-size:.78rem">${JSON.parse(l.violations||"[]").join(", ")}</td><td style="padding:.5rem;color:var(--muted)">${new Date(l.created_at).toLocaleDateString("fr-FR")}</td></tr>`).join("") +
    "</tbody></table>";
}

async function loadPlans() {
  const res = await fetch("/api/admin.php?action=plans");
  const d   = await res.json(); if (!d.success) return;
  document.getElementById("plans-list").innerHTML = d.plans.map(p=>`
    <div style="display:flex;align-items:center;justify-content:space-between;padding:.85rem 0;border-bottom:1px solid var(--border);gap:.5rem;flex-wrap:wrap">
      <div><strong>${p.nom}</strong> — ${p.prix > 0 ? p.prix.toLocaleString("fr-FR")+" FCFA/mois" : "Gratuit"} — ${p.max_annonces===-1?"Illimité":p.max_annonces+" annonces"}</div>
    </div>`).join("");
}

async function loadUsers() {
  const res = await fetch("/api/admin.php?action=users&page=1");
  const d   = await res.json(); if (!d.success) return;
  document.getElementById("users-table").innerHTML = `<p style="color:var(--muted);font-size:.85rem">${d.pagination.total} utilisateurs au total.</p>` + d.users.map(u=>`
    <div style="display:flex;align-items:center;justify-content:space-between;padding:.7rem 0;border-bottom:1px solid var(--border);gap:.5rem;flex-wrap:wrap">
      <div><strong style="font-size:.88rem">${u.name}</strong> <span style="font-size:.78rem;color:var(--muted)">${u.email}</span>
        <span class="badge badge-blue">${u.role}</span>
        <span class="badge ${u.status==="active"?"badge-green":u.status==="pending"?"badge-gold":""}">${u.status}</span>
      </div>
      <div style="display:flex;gap:.35rem">
        ${u.status==="pending"?`<button onclick="validateUser('${u.id}','approve')" class="btn btn-primary btn-sm">✓</button><button onclick="validateUser('${u.id}','reject')" class="btn btn-sm" style="background:#FEE2E2;color:var(--red)">✕</button>`:""}
        <button onclick="toggleUser('${u.id}')" class="btn btn-ghost btn-sm"><i class="fa-solid fa-toggle-${u.active?"on":"off"}"></i></button>
      </div>
    </div>`).join("");
}

async function loadAdminListings() {
  const res = await fetch("/api/admin.php?action=listings&status=all");
  const d   = await res.json(); if (!d.success) return;
  document.getElementById("listings-table").innerHTML = `<p style="color:var(--muted);font-size:.85rem">${d.pagination.total} annonces au total.</p>` + d.listings.map(l=>`
    <div style="display:flex;align-items:center;justify-content:space-between;padding:.7rem 0;border-bottom:1px solid var(--border);gap:.5rem;flex-wrap:wrap">
      <div><a href="/listing-detail.php?id=${l.id}" style="color:var(--blue);font-size:.88rem;font-weight:600">${l.title.substring(0,50)}</a>
        <span style="font-size:.78rem;color:var(--muted);margin-left:.5rem">${l.owner_name}</span>
        <span class="badge ${l.status==="active"?"badge-green":""}">${l.status}</span>
      </div>
      <div style="display:flex;gap:.35rem">
        <button onclick="featureListing('${l.id}',${l.featured?0:1})" class="btn btn-ghost btn-sm"><i class="fa-solid fa-star" style="color:${l.featured?"var(--yellow)":"var(--muted)"}"></i></button>
        <button onclick="deleteListing('${l.id}')" class="btn btn-ghost btn-sm" style="color:var(--red)"><i class="fa-solid fa-trash"></i></button>
      </div>
    </div>`).join("");
}
</script>';

include __DIR__ . '/includes/footer.php';
?>
