<?php
// ============================================================
// KAPUCE.G — Page d'accueil
// ============================================================
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle  = 'KAPUCE.G – Marketplace Immobilier & Auto au Gabon';
$metaDesc   = 'KAPUCE.G est la première marketplace de confiance au Gabon pour louer ou acheter maisons, terrains et voitures.';
$metaRobots = 'index, follow';

// Récupérer les dernières annonces pour la home
$db = getDB();
$latestListings = $db->query(
    'SELECT l.*, u.name AS owner_name FROM listings l
     LEFT JOIN users u ON u.id = l.owner_id
     WHERE l.status = "active"
     ORDER BY l.featured DESC, l.sponsorise DESC, l.created_at DESC
     LIMIT 8'
)->fetchAll();

$studentListings = $db->query(
    'SELECT l.* FROM listings l
     WHERE l.status = "active" AND l.type IN ("student-room","colocation")
     ORDER BY l.created_at DESC LIMIT 4'
)->fetchAll();

$stats = [
    'listings' => (int)$db->query('SELECT COUNT(*) FROM listings WHERE status = "active"')->fetchColumn(),
    'users'    => (int)$db->query('SELECT COUNT(*) FROM users WHERE status = "active"')->fetchColumn(),
    'cities'   => count(CITIES),
];

$user = currentUser();

$extraHead = '<style>
.trust-bar{background:var(--card);border-bottom:1px solid var(--border);padding:.6rem 0;font-size:.8rem;color:var(--muted)}
.trust-bar .container{display:flex;align-items:center;justify-content:center;gap:2rem;flex-wrap:wrap}
.trust-item{display:flex;align-items:center;gap:.4rem;font-weight:500}
.trust-item i{color:var(--green)}
.cat-section{background:var(--card);border-top:1px solid var(--border);border-bottom:1px solid var(--border)}
.section-white{background:var(--card)}
.hero-search select,.hero-search input{background:#fff}
.feature-pill{display:inline-flex;align-items:center;gap:.4rem;padding:.35rem .85rem;border-radius:var(--radius-full);background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);font-size:.78rem;font-weight:600;color:rgba(255,255,255,.92);backdrop-filter:blur(8px)}
.hero-pills-row{display:flex;flex-wrap:wrap;align-items:center}
.hero-popular{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;margin-top:1rem}
.hero-popular-label{font-size:.78rem;color:rgba(255,255,255,.55);flex-shrink:0}
.hero-popular-btn{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);border-radius:var(--radius-full);padding:.3rem .8rem;font-size:.78rem;color:rgba(255,255,255,.85);cursor:pointer;transition:all var(--t);white-space:nowrap}
.hero-popular-btn:hover{background:rgba(255,255,255,.2)}
.cta-section{background:linear-gradient(135deg,#0F172A 0%,#1E3A8A 50%,#065F46 100%);color:#fff;padding:5rem 0;position:relative;overflow:hidden}
.cta-section::before{content:"";position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,.05) 1px,transparent 1px);background-size:24px 24px}
.cta-section h2{color:#fff}.cta-section p{color:rgba(255,255,255,.75)}
@media(max-width:767px){.trust-bar{display:none}.hero-pills-row{flex-wrap:nowrap;overflow-x:auto;-webkit-overflow-scrolling:touch;scrollbar-width:none;padding-bottom:.2rem}.hero-pills-row::-webkit-scrollbar{display:none}.feature-pill{flex-shrink:0;white-space:nowrap}.cta-section{padding:3rem 0}}
</style>';

include __DIR__ . '/includes/header.php';
?>

<!-- TRUST BAR -->
<div class="trust-bar">
  <div class="container">
    <div class="trust-item"><i class="fa-solid fa-shield-halved"></i> 100% sécurisé</div>
    <div class="trust-item"><i class="fa-solid fa-bolt"></i> Publication rapide</div>
    <div class="trust-item"><i class="fa-solid fa-graduation-cap"></i> Plan étudiant -50%</div>
    <div class="trust-item"><i class="fa-solid fa-headset"></i> Support 7j/7</div>
  </div>
</div>

<!-- ═══════ HERO ═══════ -->
<section class="hero">
  <div class="hero-deco"></div>
  <div class="container">
    <div class="hero-content">
      <div class="hero-pills-row" style="gap:.6rem;margin-bottom:1.4rem">
        <span class="feature-pill"><i class="fa-solid fa-shield-halved"></i> Transactions sécurisées</span>
        <span class="feature-pill"><i class="fa-solid fa-star"></i> +<?= $stats['listings'] ?> annonces vérifiées</span>
      </div>
      <h1>Trouvez votre prochain<br>bien au <span>Gabon</span></h1>
      <p>Logements, terrains, voitures — achetez, vendez ou louez en toute confiance. Plan étudiant avec avantages exclusifs disponible.</p>

      <div class="hero-search">
        <select id="hs-type" style="min-width:160px">
          <option value="">Tout type</option>
          <?php foreach (LISTING_TYPES as $key => $t): ?>
            <option value="<?= e($key) ?>"><?= e($t['label']) ?></option>
          <?php endforeach; ?>
        </select>
        <select id="hs-city" style="min-width:140px">
          <option value="">Toutes villes</option>
          <?php foreach (CITIES as $city): ?>
            <option><?= e($city) ?></option>
          <?php endforeach; ?>
        </select>
        <input type="text" id="hs-query" placeholder="Quartier, mots-clés…" style="min-width:180px">
        <button class="btn btn-primary" onclick="heroSearch()" style="flex-shrink:0">
          <i class="fa-solid fa-magnifying-glass"></i> Rechercher
        </button>
      </div>

      <div class="hero-popular">
        <span class="hero-popular-label">Populaires :</span>
        <button class="hero-popular-btn" onclick="quickSearch('house-rent','Libreville')">Maisons Libreville</button>
        <button class="hero-popular-btn" onclick="quickSearch('student-room','')">Chambres étudiant</button>
        <button class="hero-popular-btn" onclick="quickSearch('car-rent','')">Location voiture</button>
        <button class="hero-popular-btn" onclick="quickSearch('colocation','')">Colocation</button>
        <button class="hero-popular-btn" onclick="quickSearch('land','')">Terrains</button>
      </div>
    </div>
  </div>
</section>

<!-- ═══════ CATÉGORIES ═══════ -->
<section class="section cat-section">
  <div class="container">
    <div class="section-header" style="text-align:center;margin-bottom:2rem">
      <h2>Explorer par catégorie</h2>
      <p>Trouvez exactement ce que vous cherchez</p>
    </div>
    <div class="cat-grid">
      <a href="/listings.php?type=house-rent"   class="cat-card"><div class="cat-icon"><i class="fa-solid fa-house"></i></div><h4>Location Maison</h4><p>Louer une maison</p></a>
      <a href="/listings.php?type=house-sale"   class="cat-card"><div class="cat-icon"><i class="fa-solid fa-house-chimney"></i></div><h4>Vente Maison</h4><p>Acheter un bien</p></a>
      <a href="/listings.php?type=land"         class="cat-card"><div class="cat-icon"><i class="fa-solid fa-mountain-sun"></i></div><h4>Terrains</h4><p>Investir dans du foncier</p></a>
      <a href="/listings.php?type=car-rent"     class="cat-card"><div class="cat-icon"><i class="fa-solid fa-car"></i></div><h4>Location Voiture</h4><p>Se déplacer</p></a>
      <a href="/listings.php?type=car-sale"     class="cat-card"><div class="cat-icon"><i class="fa-solid fa-car-side"></i></div><h4>Vente Voiture</h4><p>Acheter ou vendre</p></a>
      <a href="/listings.php?type=student-room" class="cat-card cat-student"><div class="cat-icon"><i class="fa-solid fa-graduation-cap"></i></div><h4>Chambre Étudiant</h4><p>Logement étudiant</p></a>
      <a href="/listings.php?type=colocation"   class="cat-card cat-student"><div class="cat-icon"><i class="fa-solid fa-people-roof"></i></div><h4>Colocation</h4><p>Partager un logement</p></a>
    </div>
  </div>
</section>

<!-- ═══════ DERNIÈRES ANNONCES ═══════ -->
<section class="section">
  <div class="container">
    <div class="section-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:2rem">
      <div>
        <h2>Annonces récentes</h2>
        <p><?= $stats['listings'] ?> annonces disponibles</p>
      </div>
      <a href="/listings.php" class="btn btn-outline btn-sm">Voir tout <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="listings-grid" id="home-listings">
      <?php if (empty($latestListings)): ?>
        <div class="empty-state" style="grid-column:1/-1">
          <div class="empty-icon"><i class="fa-solid fa-house-chimney"></i></div>
          <h3>Aucune annonce pour le moment</h3>
          <p>Soyez le premier à publier !</p>
          <a href="/post-listing.php" class="btn btn-primary">Publier une annonce</a>
        </div>
      <?php else: ?>
        <?php foreach ($latestListings as $l): ?>
          <?= listingCard($l, $user['id'] ?? null) ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ═══════ ESPACE ÉTUDIANT ═══════ -->
<?php if (!empty($studentListings)): ?>
<section class="section section-white" style="border-top:1px solid var(--border)">
  <div class="container">
    <div class="section-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:2rem">
      <div>
        <div style="display:inline-flex;align-items:center;gap:.5rem;background:linear-gradient(90deg,#065F46,#047857);color:#fff;padding:.3rem .9rem;border-radius:var(--radius-full);font-size:.78rem;font-weight:700;margin-bottom:.5rem">
          <i class="fa-solid fa-graduation-cap"></i> Espace Étudiant
        </div>
        <h2>Logements pour étudiants</h2>
        <p>Chambres et colocations accessibles avec tarifs préférentiels</p>
      </div>
      <a href="/student.php" class="btn btn-outline btn-sm">Voir l'espace étudiant <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="listings-grid">
      <?php foreach ($studentListings as $l): ?>
        <?= listingCard($l, $user['id'] ?? null) ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════ COMMENT ÇA MARCHE ═══════ -->
<section class="section">
  <div class="container">
    <div class="section-header" style="text-align:center;margin-bottom:2.5rem">
      <h2>Comment ça marche ?</h2>
      <p>Louer ou vendre n'a jamais été aussi simple au Gabon</p>
    </div>
    <div class="steps-row grid grid-3">
      <div class="step-item card" style="text-align:center;padding:2rem 1.5rem">
        <div class="step-num" style="width:52px;height:52px;border-radius:50%;background:var(--blue-xl);color:var(--blue);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:1.2rem;margin:0 auto 1rem">1</div>
        <div class="step-body"><h4>Créez votre compte</h4><p>Inscription gratuite en 2 minutes. Choisissez votre profil : locataire, étudiant, propriétaire ou agence.</p></div>
      </div>
      <div class="step-item card" style="text-align:center;padding:2rem 1.5rem">
        <div class="step-num" style="width:52px;height:52px;border-radius:50%;background:#F0FDF4;color:var(--green);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:1.2rem;margin:0 auto 1rem">2</div>
        <div class="step-body"><h4>Publiez ou recherchez</h4><p>Déposez votre annonce en quelques clics ou utilisez nos filtres pour trouver le bien idéal.</p></div>
      </div>
      <div class="step-item card" style="text-align:center;padding:2rem 1.5rem">
        <div class="step-num" style="width:52px;height:52px;border-radius:50%;background:#FEF3C7;color:var(--yellow);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:1.2rem;margin:0 auto 1rem">3</div>
        <div class="step-body"><h4>Contactez et concluez</h4><p>Échangez en toute sécurité via notre messagerie. La transaction est protégée par KAPUCE.G.</p></div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════ STATS ═══════ -->
<section class="section section-white" style="border-top:1px solid var(--border)">
  <div class="container">
    <div class="grid grid-4" style="text-align:center;gap:2rem">
      <div><div style="font-size:2rem;font-weight:900;color:var(--blue)"><?= $stats['listings'] ?>+</div><div style="color:var(--muted);font-size:.9rem">Annonces actives</div></div>
      <div><div style="font-size:2rem;font-weight:900;color:var(--green)"><?= $stats['users'] ?>+</div><div style="color:var(--muted);font-size:.9rem">Utilisateurs inscrits</div></div>
      <div><div style="font-size:2rem;font-weight:900;color:var(--yellow)"><?= $stats['cities'] ?></div><div style="color:var(--muted);font-size:.9rem">Villes couvertes</div></div>
      <div><div style="font-size:2rem;font-weight:900;color:#7C3AED">100%</div><div style="color:var(--muted);font-size:.9rem">Transactions sécurisées</div></div>
    </div>
  </div>
</section>

<!-- ═══════ CTA INSCRIPTION ═══════ -->
<section class="cta-section">
  <div class="container" style="text-align:center;position:relative;z-index:1">
    <h2 style="font-size:clamp(1.5rem,3vw,2.2rem);margin-bottom:1rem">Prêt à commencer ?</h2>
    <p style="max-width:480px;margin:0 auto 2rem">Rejoignez des milliers de Gabonais qui font confiance à KAPUCE.G pour leurs transactions immobilières et automobiles.</p>
    <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
      <?php if (!$user): ?>
        <a href="/auth.php?mode=register" class="btn btn-lg" style="background:#fff;color:#0F172A;font-weight:700">Inscription gratuite</a>
        <a href="/listings.php" class="btn btn-lg btn-ghost" style="border-color:rgba(255,255,255,.4);color:#fff">Explorer les annonces</a>
      <?php else: ?>
        <?php if (canPublish()): ?>
          <a href="/post-listing.php" class="btn btn-lg" style="background:#fff;color:#0F172A;font-weight:700"><i class="fa-solid fa-plus"></i> Publier une annonce</a>
        <?php endif; ?>
        <a href="/listings.php" class="btn btn-lg btn-ghost" style="border-color:rgba(255,255,255,.4);color:#fff">Explorer les annonces</a>
      <?php endif; ?>
    </div>
    <p style="font-size:.8rem;color:rgba(255,255,255,.45);margin-top:1.25rem">Inscription gratuite · Aucune carte bancaire requise</p>
  </div>
</section>

<?php
$extraScripts = '<script>
function heroSearch() {
  const type = document.getElementById("hs-type").value;
  const city = document.getElementById("hs-city").value;
  const q    = document.getElementById("hs-query").value.trim();
  let url    = "/listings.php?";
  if (type) url += "type=" + encodeURIComponent(type) + "&";
  if (city) url += "city=" + encodeURIComponent(city) + "&";
  if (q)    url += "q="    + encodeURIComponent(q)    + "&";
  window.location.href = url;
}
function quickSearch(type, city) {
  let url = "/listings.php?";
  if (type) url += "type=" + encodeURIComponent(type) + "&";
  if (city) url += "city=" + encodeURIComponent(city) + "&";
  window.location.href = url;
}
document.getElementById("hs-query")?.addEventListener("keydown", e => { if (e.key === "Enter") heroSearch(); });
</script>';

include __DIR__ . '/includes/footer.php';
?>
