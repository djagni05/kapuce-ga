<?php
// ============================================================
// KAPUCE.G — Espace Étudiant
// ============================================================
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = currentUser();
$db   = getDB();

// Annonces étudiantes
$studentListings = $db->query(
    'SELECT l.*, u.name AS owner_name FROM listings l
     LEFT JOIN users u ON u.id = l.owner_id
     WHERE l.status = "active" AND l.type IN ("student-room","colocation")
     ORDER BY l.featured DESC, l.created_at DESC
     LIMIT 12'
)->fetchAll();

// Colocations
$colocations = array_filter($studentListings, fn($l) => $l['type'] === 'colocation');
$rooms       = array_filter($studentListings, fn($l) => $l['type'] === 'student-room');

$pageTitle  = 'Espace Étudiant – Logements & Chambres au Gabon – KAPUCE.G';
$metaDesc   = 'Trouvez votre chambre étudiante ou colocation au Gabon avec KAPUCE.G. Tarifs préférentiels pour étudiants.';
$metaRobots = 'index, follow';

include __DIR__ . '/includes/header.php';
?>

<!-- ── Hero étudiant ── -->
<section class="hero" style="background:linear-gradient(145deg,#065F46 0%,#047857 50%,#0F172A 100%);min-height:60vh">
  <div class="hero-deco"></div>
  <div class="container">
    <div class="hero-content">
      <div style="display:inline-flex;align-items:center;gap:.5rem;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);border-radius:var(--radius-full);padding:.4rem 1rem;font-size:.82rem;font-weight:600;color:rgba(255,255,255,.9);margin-bottom:1.25rem;backdrop-filter:blur(8px)">
        <i class="fa-solid fa-graduation-cap"></i> Espace Étudiant KAPUCE.G
      </div>
      <h1>Le logement étudiant<br>au <span style="color:#34D399">Gabon</span></h1>
      <p>Chambres meublées, colocations et studios — vérifiés et accessibles pour tous les étudiants gabonais.</p>
      <div class="hero-search">
        <select id="hs-type" style="min-width:160px">
          <option value="">Tout type</option>
          <option value="student-room">Chambre étudiant</option>
          <option value="colocation">Colocation</option>
        </select>
        <select id="hs-city" style="min-width:140px">
          <option value="">Toutes villes</option>
          <?php foreach (CITIES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-primary" onclick="searchStudent()" style="flex-shrink:0;background:#059669">
          <i class="fa-solid fa-magnifying-glass"></i> Rechercher
        </button>
      </div>
    </div>
  </div>
</section>

<!-- ── Avantages ── -->
<section class="section" style="background:var(--card);border-bottom:1px solid var(--border)">
  <div class="container">
    <div class="grid grid-4" style="text-align:center;gap:2rem">
      <div><div style="font-size:2rem;margin-bottom:.5rem">🏠</div><strong>Logements vérifiés</strong><p style="font-size:.82rem;color:var(--muted);margin-top:.25rem">Chaque annonce est contrôlée par notre équipe</p></div>
      <div><div style="font-size:2rem;margin-bottom:.5rem">💰</div><strong>Tarifs préférentiels</strong><p style="font-size:.82rem;color:var(--muted);margin-top:.25rem">Commission réduite de 50% pour les étudiants</p></div>
      <div><div style="font-size:2rem;margin-bottom:.5rem">🎓</div><strong>Proche des campus</strong><p style="font-size:.82rem;color:var(--muted);margin-top:.25rem">Filtre par université et distance</p></div>
      <div><div style="font-size:2rem;margin-bottom:.5rem">🤝</div><strong>Transactions sécurisées</strong><p style="font-size:.82rem;color:var(--muted);margin-top:.25rem">Paiements et dépôts protégés</p></div>
    </div>
  </div>
</section>

<!-- ── Chambres étudiantes ── -->
<?php if (!empty($rooms)): ?>
<section class="section">
  <div class="container">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:2rem">
      <div>
        <h2>Chambres étudiantes</h2>
        <p><?= count($rooms) ?> chambre<?= count($rooms) > 1 ? 's' : '' ?> disponible<?= count($rooms) > 1 ? 's' : '' ?></p>
      </div>
      <a href="/listings.php?type=student-room" class="btn btn-outline btn-sm">Voir tout →</a>
    </div>
    <div class="listings-grid">
      <?php foreach ($rooms as $l): ?>
        <?= listingCard($l, $user['id'] ?? null) ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ── Colocations ── -->
<?php if (!empty($colocations)): ?>
<section class="section" style="background:var(--card);border-top:1px solid var(--border)">
  <div class="container">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:2rem">
      <div>
        <h2>Colocations</h2>
        <p><?= count($colocations) ?> colocation<?= count($colocations) > 1 ? 's' : '' ?> disponible<?= count($colocations) > 1 ? 's' : '' ?></p>
      </div>
      <a href="/listings.php?type=colocation" class="btn btn-outline btn-sm">Voir tout →</a>
    </div>
    <div class="listings-grid">
      <?php foreach ($colocations as $l): ?>
        <?= listingCard($l, $user['id'] ?? null) ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ── CTA inscription étudiant ── -->
<?php if (!$user): ?>
<section class="section" style="background:linear-gradient(135deg,#065F46,#047857);color:#fff;text-align:center">
  <div class="container">
    <h2 style="color:#fff;margin-bottom:1rem">Vous êtes étudiant ?</h2>
    <p style="color:rgba(255,255,255,.8);margin-bottom:2rem;max-width:480px;margin-left:auto;margin-right:auto">Créez votre compte étudiant et bénéficiez de tarifs réduits et d'annonces vérifiées.</p>
    <a href="/auth.php?mode=register" class="btn btn-lg" style="background:#fff;color:#065F46;font-weight:700">Créer mon compte étudiant</a>
  </div>
</section>
<?php endif; ?>

<?php
$extraScripts = '<script>
function searchStudent() {
  const type = document.getElementById("hs-type").value;
  const city = document.getElementById("hs-city").value;
  let url = "/listings.php?student=1&";
  if (type) url += "type="+encodeURIComponent(type)+"&";
  if (city) url += "city="+encodeURIComponent(city)+"&";
  window.location.href = url;
}
</script>';
include __DIR__ . '/includes/footer.php';
?>
