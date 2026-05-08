<?php
// ============================================================
// KAPUCE.G — Page liste des annonces
// ============================================================
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = currentUser();
$db   = getDB();

// Paramètres filtres depuis GET
$q        = trim($_GET['q']        ?? '');
$type     = $_GET['type']          ?? '';
$cat      = $_GET['cat']           ?? '';
$city     = $_GET['city']          ?? '';
$minPrice = (int)($_GET['min_price'] ?? 0);
$maxPrice = (int)($_GET['max_price'] ?? 0);
$furnished= !empty($_GET['furnished']);
$student  = !empty($_GET['student']);
$sort     = $_GET['sort']          ?? '';
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = LISTINGS_PER_PAGE;

// Construction de la requête
$where  = ['l.status = "active"'];
$params = [];

if ($q) {
    $where[]  = '(l.title LIKE ? OR l.description LIKE ? OR l.city LIKE ? OR l.district LIKE ?)';
    $like     = '%' . $q . '%';
    $params   = [$like, $like, $like, $like];
}
if ($type) { $where[] = 'l.type = ?'; $params[] = $type; }
if ($city) { $where[] = 'l.city = ?'; $params[] = $city; }
if ($minPrice) { $where[] = 'l.price >= ?'; $params[] = $minPrice; }
if ($maxPrice) { $where[] = 'l.price <= ?'; $params[] = $maxPrice; }
if ($furnished) { $where[] = 'l.furnished = 1'; }
if ($student)   { $where[] = '(l.student_friendly = 1 OR l.student_deal = 1 OR l.type IN ("student-room","colocation"))'; }
if ($cat) {
    $catTypes = array_keys(array_filter(LISTING_TYPES, fn($t) => $t['cat'] === $cat));
    if ($catTypes) {
        $placeholders = implode(',', array_fill(0, count($catTypes), '?'));
        $where[]  = "l.type IN ($placeholders)";
        $params   = array_merge($params, $catTypes);
    }
}

$whereClause = 'WHERE ' . implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM listings l $whereClause");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pg    = paginate($total, $page, $perPage);

$orderBy = match ($sort) {
    'price-asc'  => 'l.price ASC',
    'price-desc' => 'l.price DESC',
    'newest'     => 'l.created_at DESC',
    'popular'    => 'l.views DESC',
    default      => 'l.featured DESC, l.sponsorise DESC, l.created_at DESC',
};

$stmt = $db->prepare(
    "SELECT l.*, u.name AS owner_name, u.badge_verifie AS owner_badge
     FROM listings l LEFT JOIN users u ON u.id = l.owner_id
     $whereClause ORDER BY $orderBy LIMIT ? OFFSET ?"
);
$stmt->execute(array_merge($params, [$perPage, $pg['offset']]));
$listings = $stmt->fetchAll();

// Titre dynamique
$titles = ['house-rent' => 'Location maisons', 'house-sale' => 'Vente maisons', 'land' => 'Terrains', 'car-rent' => 'Location voitures', 'car-sale' => 'Vente voitures', 'student-room' => 'Chambres étudiants', 'colocation' => 'Colocations'];
$catTitles = ['housing' => 'Logements', 'vehicle' => 'Véhicules', 'student' => 'Logements étudiants'];
$mainTitle = $type ? ($titles[$type] ?? 'Annonces') : ($cat ? ($catTitles[$cat] ?? 'Annonces') : 'Toutes les annonces');

$pageTitle  = $mainTitle . ' au Gabon – KAPUCE.G';
$metaDesc   = 'Trouvez des ' . strtolower($mainTitle) . ' au Gabon sur KAPUCE.G.';
$metaRobots = 'index, follow';

include __DIR__ . '/includes/header.php';
?>

<div class="listings-page-wrap">
  <!-- ── Sidebar filtres ── -->
  <aside class="filters-sidebar" id="filters-sidebar">
    <div class="filters-header" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
      <h3 style="font-size:1rem;font-weight:700">Filtres</h3>
      <a href="/listings.php" class="btn btn-ghost btn-sm" style="font-size:.78rem">Réinitialiser</a>
    </div>

    <form method="GET" action="/listings.php" id="filter-form">
      <?php if ($q): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>

      <div class="filter-group">
        <label class="filter-label">Type d'annonce</label>
        <select name="type" class="form-input" onchange="this.form.submit()">
          <option value="">Tous les types</option>
          <?php foreach (LISTING_TYPES as $k => $t): ?>
            <option value="<?= e($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($t['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-group">
        <label class="filter-label">Ville</label>
        <select name="city" class="form-input" onchange="this.form.submit()">
          <option value="">Toutes les villes</option>
          <?php foreach (CITIES as $c): ?>
            <option value="<?= e($c) ?>" <?= $city === $c ? 'selected' : '' ?>><?= e($c) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-group">
        <label class="filter-label">Prix</label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem">
          <input type="number" name="min_price" class="form-input" placeholder="Min" value="<?= $minPrice ?: '' ?>">
          <input type="number" name="max_price" class="form-input" placeholder="Max" value="<?= $maxPrice ?: '' ?>">
        </div>
      </div>

      <div class="filter-group">
        <label class="filter-label">Options</label>
        <label class="checkbox-label" style="display:flex;align-items:center;gap:.5rem;margin-bottom:.5rem;cursor:pointer">
          <input type="checkbox" name="furnished" value="1" <?= $furnished ? 'checked' : '' ?>> Meublé
        </label>
        <label class="checkbox-label" style="display:flex;align-items:center;gap:.5rem;cursor:pointer">
          <input type="checkbox" name="student" value="1" <?= $student ? 'checked' : '' ?>> Étudiant OK
        </label>
      </div>

      <button class="btn btn-primary" style="width:100%" type="submit">Appliquer les filtres</button>
    </form>
  </aside>

  <!-- ── Contenu principal ── -->
  <main class="listings-main">
    <!-- Barre de recherche + tri -->
    <div class="listings-topbar" style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:1.5rem">
      <div style="flex:1;min-width:200px">
        <form method="GET" action="/listings.php" style="display:flex;gap:.5rem">
          <?php if ($type): ?><input type="hidden" name="type" value="<?= e($type) ?>"><?php endif; ?>
          <?php if ($city):  ?><input type="hidden" name="city"  value="<?= e($city) ?>"><?php endif; ?>
          <?php if ($cat):   ?><input type="hidden" name="cat"   value="<?= e($cat) ?>"><?php endif; ?>
          <input type="text" name="q" class="form-input" placeholder="Rechercher…" value="<?= e($q) ?>">
          <button class="btn btn-primary btn-sm" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
      </div>
      <div style="display:flex;align-items:center;gap:.5rem;flex-shrink:0">
        <span style="font-size:.82rem;color:var(--muted)"><?= $total ?> résultat<?= $total > 1 ? 's' : '' ?></span>
        <select class="form-input" style="font-size:.82rem;padding:.45rem .7rem" onchange="applySort(this.value)">
          <option value="" <?= !$sort ? 'selected' : '' ?>>Pertinence</option>
          <option value="newest"     <?= $sort==='newest'     ? 'selected' : '' ?>>Plus récentes</option>
          <option value="price-asc"  <?= $sort==='price-asc'  ? 'selected' : '' ?>>Prix croissant</option>
          <option value="price-desc" <?= $sort==='price-desc' ? 'selected' : '' ?>>Prix décroissant</option>
          <option value="popular"    <?= $sort==='popular'    ? 'selected' : '' ?>>Populaires</option>
        </select>
      </div>
    </div>

    <!-- Filtres actifs (chips) -->
    <?php if ($type || $city || $q || $minPrice || $maxPrice || $furnished || $student): ?>
    <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1.25rem">
      <?php if ($type): ?><span class="chip chip-blue"><?= e(LISTING_TYPES[$type]['label'] ?? $type) ?> <a href="<?= e(http_build_query(array_diff_key($_GET, ['type' => '']))) ?>" class="chip-remove">×</a></span><?php endif; ?>
      <?php if ($city): ?><span class="chip chip-blue"><i class="fa-solid fa-location-dot"></i> <?= e($city) ?> <a href="?<?= e(http_build_query(array_diff_key($_GET, ['city' => '']))) ?>" class="chip-remove">×</a></span><?php endif; ?>
      <?php if ($q):    ?><span class="chip chip-blue">"<?= e($q) ?>" <a href="?<?= e(http_build_query(array_diff_key($_GET, ['q' => '']))) ?>" class="chip-remove">×</a></span><?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Grille annonces -->
    <div class="listings-grid">
      <?php if (empty($listings)): ?>
        <div class="empty-state" style="grid-column:1/-1">
          <div class="empty-icon"><i class="fa-solid fa-magnifying-glass"></i></div>
          <h3>Aucune annonce trouvée</h3>
          <p>Modifiez vos filtres ou essayez une recherche différente.</p>
          <a href="/listings.php" class="btn btn-outline btn-sm">Voir toutes les annonces</a>
        </div>
      <?php else: ?>
        <?php foreach ($listings as $l): ?>
          <?= listingCard($l, $user['id'] ?? null) ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($pg['total_pages'] > 1): ?>
    <div class="pagination" style="display:flex;justify-content:center;gap:.5rem;margin-top:2rem;flex-wrap:wrap">
      <?php if ($pg['has_prev']): ?>
        <a href="?<?= e(http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>" class="btn btn-outline btn-sm">← Précédent</a>
      <?php endif; ?>
      <?php for ($i = max(1, $page - 2); $i <= min($pg['total_pages'], $page + 2); $i++): ?>
        <a href="?<?= e(http_build_query(array_merge($_GET, ['page' => $i]))) ?>"
           class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-outline' ?>"><?= $i ?></a>
      <?php endfor; ?>
      <?php if ($pg['has_next']): ?>
        <a href="?<?= e(http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>" class="btn btn-outline btn-sm">Suivant →</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </main>
</div>

<?php
$extraScripts = '<script>
function applySort(sort) {
  const url = new URL(window.location.href);
  if (sort) url.searchParams.set("sort", sort);
  else url.searchParams.delete("sort");
  url.searchParams.set("page", "1");
  window.location.href = url.toString();
}
</script>';
include __DIR__ . '/includes/footer.php';
?>
