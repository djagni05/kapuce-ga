<?php
// ============================================================
// KAPUCE.G — Détail d'une annonce
// ============================================================
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$id = trim($_GET['id'] ?? '');
if (!$id) { header('Location: /listings.php'); exit; }

$db     = getDB();
$user   = currentUser();

$stmt = $db->prepare(
    'SELECT l.*, u.name AS owner_name, u.avatar AS owner_avatar, u.role AS owner_role,
            u.bio AS owner_bio, u.verified AS owner_verified, u.badge_verifie AS owner_badge,
            u.phone AS owner_phone, u.created_at AS owner_since
     FROM listings l LEFT JOIN users u ON u.id = l.owner_id
     WHERE l.id = ?'
);
$stmt->execute([$id]);
$listing = $stmt->fetch();

if (!$listing || $listing['status'] !== 'active') {
    http_response_code(404);
    include __DIR__ . '/404.php'; exit;
}

// Incrémenter vues
$db->prepare('UPDATE listings SET views = views + 1 WHERE id = ?')->execute([$id]);

// Avis
$reviews = $db->prepare(
    'SELECT r.*, u.name AS reviewer_name, u.avatar AS reviewer_avatar
     FROM reviews r JOIN users u ON u.id = r.reviewer_id
     WHERE r.listing_id = ? ORDER BY r.created_at DESC'
);
$reviews->execute([$id]);
$reviews = $reviews->fetchAll();
$avgRating = count($reviews) ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1) : 0;

// Annonces similaires
$similar = $db->prepare(
    'SELECT * FROM listings WHERE type = ? AND id != ? AND status = "active" ORDER BY RAND() LIMIT 4'
);
$similar->execute([$listing['type'], $id]);
$similar = $similar->fetchAll();

// Masquer téléphone
$phoneDisplay = '—';
if ($listing['owner_phone'] && $user) {
    $phoneDisplay = displayPhone($listing['owner_phone'], $user['role'], $listing['owner_role']);
}

$images     = json_decode($listing['images'] ?? '[]', true);
$typeInfo   = LISTING_TYPES[$listing['type']] ?? ['label' => $listing['type'], 'icon' => 'fa-home', 'period' => ''];
$isSaved    = $user ? isListingSaved($id, $user['id']) : false;
$isOwner    = $user && $user['id'] === $listing['owner_id'];

$pageTitle  = e($listing['title']) . ' – KAPUCE.G';
$metaDesc   = mb_substr(strip_tags($listing['description'] ?? ''), 0, 150);
$metaRobots = 'index, follow';

include __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top:2rem;padding-bottom:3rem">
  <div class="listing-detail-layout">

    <!-- ── Colonne principale ── -->
    <div class="listing-detail-main">

      <!-- Galerie photos -->
      <div class="listing-gallery" id="gallery">
        <?php if (!empty($images)): ?>
          <div class="gallery-main" style="position:relative">
            <img src="<?= e($images[0]) ?>" alt="<?= e($listing['title']) ?>" id="gallery-main-img" style="width:100%;border-radius:var(--radius);object-fit:cover;max-height:480px">
            <?php if (count($images) > 1): ?>
              <button class="gallery-prev" onclick="changeImg(-1)" style="position:absolute;left:1rem;top:50%;transform:translateY(-50%);background:rgba(0,0,0,.5);border:none;color:#fff;width:40px;height:40px;border-radius:50%;cursor:pointer;font-size:1.1rem">‹</button>
              <button class="gallery-next" onclick="changeImg(1)"  style="position:absolute;right:1rem;top:50%;transform:translateY(-50%);background:rgba(0,0,0,.5);border:none;color:#fff;width:40px;height:40px;border-radius:50%;cursor:pointer;font-size:1.1rem">›</button>
              <span style="position:absolute;bottom:.75rem;right:.75rem;background:rgba(0,0,0,.6);color:#fff;font-size:.75rem;padding:.25rem .6rem;border-radius:var(--radius-full)" id="gallery-counter">1/<?= count($images) ?></span>
            <?php endif; ?>
          </div>
          <?php if (count($images) > 1): ?>
          <div class="gallery-thumbs" style="display:flex;gap:.5rem;margin-top:.75rem;overflow-x:auto;padding-bottom:.25rem">
            <?php foreach ($images as $i => $img): ?>
              <img src="<?= e($img) ?>" onclick="setImg(<?= $i ?>)" style="width:80px;height:60px;object-fit:cover;border-radius:8px;cursor:pointer;flex-shrink:0;opacity:<?= $i === 0 ? '1' : '.6' ?>;border:2px solid <?= $i === 0 ? 'var(--blue)' : 'transparent' ?>" class="gallery-thumb">
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        <?php else: ?>
          <div class="img-placeholder" style="height:300px;border-radius:var(--radius);background:linear-gradient(135deg,#EFF6FF,#fff);display:flex;align-items:center;justify-content:center">
            <i class="fa-solid <?= $typeInfo['icon'] ?>" style="font-size:4rem;opacity:.25"></i>
          </div>
        <?php endif; ?>
      </div>

      <!-- Titre + prix -->
      <div style="margin-top:1.75rem">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap">
          <div>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.6rem">
              <span class="badge badge-blue"><i class="fa-solid <?= $typeInfo['icon'] ?>"></i> <?= e($typeInfo['label']) ?></span>
              <?php if ($listing['featured']):    ?><span class="badge badge-gold"><i class="fa-solid fa-star"></i> Vedette</span><?php endif; ?>
              <?php if ($listing['badge_verifie']): ?><span class="badge badge-green"><i class="fa-solid fa-circle-check"></i> Vérifié</span><?php endif; ?>
              <?php if ($listing['student_deal']): ?><span class="badge badge-student"><i class="fa-solid fa-graduation-cap"></i> Deal Étudiant</span><?php endif; ?>
            </div>
            <h1 style="font-size:clamp(1.2rem,2.5vw,1.75rem);margin-bottom:.5rem"><?= e($listing['title']) ?></h1>
            <p style="color:var(--muted);font-size:.9rem"><i class="fa-solid fa-location-dot" style="color:var(--coral)"></i>
              <?= $listing['district'] ? e($listing['district']) . ', ' : '' ?><?= e($listing['city'] ?? '') ?><?= $listing['address'] ? ' — ' . e($listing['address']) : '' ?>
            </p>
          </div>
          <div style="text-align:right">
            <div class="price-main" style="font-size:1.6rem"><?= formatPrice((float)$listing['price']) ?></div>
            <?php if ($typeInfo['period']): ?><span class="price-period"><?= $typeInfo['period'] ?></span><?php endif; ?>
          </div>
        </div>

        <!-- Métadonnées -->
        <?php if ($listing['bedrooms'] || $listing['bathrooms'] || $listing['area'] || $listing['year']): ?>
        <div class="card-meta" style="margin-top:1rem;padding:1rem;background:var(--bg);border-radius:var(--radius-sm);border:1px solid var(--border)">
          <?php if ($listing['bedrooms']): ?><span><i class="fa-solid fa-bed"></i> <?= $listing['bedrooms'] ?> chambre<?= $listing['bedrooms'] > 1 ? 's' : '' ?></span><?php endif; ?>
          <?php if ($listing['bathrooms']): ?><span><i class="fa-solid fa-bath"></i> <?= $listing['bathrooms'] ?> salle<?= $listing['bathrooms'] > 1 ? 's' : '' ?> de bain</span><?php endif; ?>
          <?php if ($listing['area']): ?><span><i class="fa-solid fa-ruler-combined"></i> <?= $listing['area'] ?> m²</span><?php endif; ?>
          <?php if ($listing['year']): ?><span><i class="fa-solid fa-calendar-days"></i> <?= $listing['year'] ?></span><?php endif; ?>
          <?php if ($listing['furnished']): ?><span style="color:var(--green)"><i class="fa-solid fa-couch"></i> Meublé</span><?php endif; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Description -->
      <?php if ($listing['description']): ?>
      <div class="card" style="margin-top:1.5rem;padding:1.5rem">
        <h3 style="margin-bottom:1rem">Description</h3>
        <p style="line-height:1.7;white-space:pre-line"><?= e($listing['description']) ?></p>
      </div>
      <?php endif; ?>

      <!-- Avis -->
      <div class="card" style="margin-top:1.5rem;padding:1.5rem">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
          <h3>Avis (<?= count($reviews) ?>)</h3>
          <?php if ($avgRating > 0): ?>
            <span style="font-weight:700;color:var(--yellow)">★ <?= $avgRating ?>/5</span>
          <?php endif; ?>
        </div>
        <?php if (empty($reviews)): ?>
          <p style="color:var(--muted);font-size:.88rem">Aucun avis pour le moment.</p>
        <?php else: ?>
          <?php foreach ($reviews as $r): ?>
          <div style="border-bottom:1px solid var(--border);padding:1rem 0">
            <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.5rem">
              <div class="avatar-sm"><?= e(mb_substr($r['reviewer_name'], 0, 1)) ?></div>
              <div>
                <strong style="font-size:.88rem"><?= e($r['reviewer_name']) ?></strong>
                <div style="color:var(--yellow);font-size:.82rem"><?= str_repeat('★', $r['rating']) . str_repeat('☆', 5 - $r['rating']) ?></div>
              </div>
            </div>
            <?php if ($r['comment']): ?><p style="font-size:.85rem;color:var(--muted)"><?= e($r['comment']) ?></p><?php endif; ?>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($user && !$isOwner): ?>
        <div style="margin-top:1.25rem;padding-top:1.25rem;border-top:1px solid var(--border)">
          <h4 style="margin-bottom:.75rem;font-size:.9rem">Laisser un avis</h4>
          <div style="margin-bottom:.75rem">
            <span style="font-size:.85rem;color:var(--muted);margin-right:.5rem">Note :</span>
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <button onclick="setRating(<?= $i ?>)" class="star-btn" data-v="<?= $i ?>" style="background:none;border:none;font-size:1.3rem;cursor:pointer;color:var(--border)">★</button>
            <?php endfor; ?>
          </div>
          <textarea id="review-comment" class="form-input" rows="3" placeholder="Votre avis…" style="resize:vertical;margin-bottom:.75rem"></textarea>
          <button class="btn btn-primary btn-sm" onclick="submitReview()">Envoyer l'avis</button>
        </div>
        <?php endif; ?>
      </div>

    </div><!-- /main -->

    <!-- ── Colonne latérale ── -->
    <aside class="listing-detail-sidebar">

      <!-- Card actions -->
      <div class="card" style="padding:1.5rem;margin-bottom:1.25rem">
        <?php if ($user && !$isOwner): ?>
          <button class="btn btn-primary" style="width:100%;margin-bottom:.75rem" onclick="contactOwner()">
            <i class="fa-regular fa-comment-dots"></i> Contacter le propriétaire
          </button>
          <button class="btn btn-outline <?= $isSaved ? 'saved' : '' ?>" style="width:100%;margin-bottom:.75rem" id="save-btn" onclick="toggleSave('<?= e($id) ?>')">
            <i class="fa-<?= $isSaved ? 'solid' : 'regular' ?> fa-heart"></i> <?= $isSaved ? 'Sauvegardé' : 'Sauvegarder' ?>
          </button>
        <?php elseif (!$user): ?>
          <a href="/auth.php?mode=login&redirect=<?= urlencode('/listing-detail.php?id=' . $id) ?>" class="btn btn-primary" style="display:block;text-align:center;width:100%;margin-bottom:.75rem">
            <i class="fa-solid fa-right-to-bracket"></i> Connexion pour contacter
          </a>
        <?php elseif ($isOwner): ?>
          <a href="/post-listing.php?edit=<?= e($id) ?>" class="btn btn-outline" style="display:block;text-align:center;width:100%;margin-bottom:.75rem">
            <i class="fa-solid fa-pen-to-square"></i> Modifier l'annonce
          </a>
        <?php endif; ?>

        <div style="display:flex;gap:.5rem">
          <button onclick="navigator.share && navigator.share({title:'<?= e($listing['title']) ?>',url:window.location.href})" class="btn btn-ghost btn-sm" style="flex:1">
            <i class="fa-solid fa-share-nodes"></i> Partager
          </button>
          <span style="color:var(--muted);font-size:.78rem;display:flex;align-items:center;gap:.3rem">
            <i class="fa-regular fa-eye"></i> <?= (int)$listing['views'] + 1 ?> vues
          </span>
        </div>
      </div>

      <!-- Propriétaire -->
      <div class="card" style="padding:1.5rem">
        <h4 style="margin-bottom:1rem">Publié par</h4>
        <div style="display:flex;align-items:center;gap:.85rem;margin-bottom:1rem">
          <?php if ($listing['owner_avatar']): ?>
            <img src="<?= e($listing['owner_avatar']) ?>" class="avatar" style="width:52px;height:52px;object-fit:cover;border-radius:50%" alt="">
          <?php else: ?>
            <div class="avatar" style="width:52px;height:52px;font-size:1.3rem;font-weight:800"><?= e(mb_substr($listing['owner_name'] ?? '?', 0, 1)) ?></div>
          <?php endif; ?>
          <div>
            <strong style="display:block"><?= e($listing['owner_name'] ?? '—') ?></strong>
            <span style="font-size:.78rem;color:var(--muted);text-transform:capitalize"><?= e($listing['owner_role'] ?? '') ?></span>
            <?php if ($listing['owner_badge']): ?><span class="badge badge-green" style="font-size:.68rem">✓ Vérifié</span><?php endif; ?>
          </div>
        </div>
        <?php if ($user): ?>
          <div style="font-size:.85rem;color:var(--muted)">
            <i class="fa-solid fa-phone"></i> <?= e($phoneDisplay) ?>
          </div>
        <?php else: ?>
          <p style="font-size:.8rem;color:var(--muted)"><a href="/auth.php?mode=login" style="color:var(--blue)">Connectez-vous</a> pour voir le contact.</p>
        <?php endif; ?>
      </div>

      <!-- Infos publication -->
      <div style="font-size:.78rem;color:var(--muted);padding:.75rem 0;text-align:center">
        Publiée <?= timeAgo((int)$listing['created_at']) ?>
      </div>
    </aside>
  </div>

  <!-- Annonces similaires -->
  <?php if (!empty($similar)): ?>
  <div style="margin-top:3rem">
    <h3 style="margin-bottom:1.5rem">Annonces similaires</h3>
    <div class="listings-grid">
      <?php foreach ($similar as $s): ?>
        <?= listingCard($s, $user['id'] ?? null) ?>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php
$extraScripts = '<script>
const galleryImages = ' . json_encode($images) . ';
let galleryIndex = 0;
function setImg(i) {
  galleryIndex = i;
  document.getElementById("gallery-main-img").src = galleryImages[i];
  document.getElementById("gallery-counter").textContent = (i+1)+"/"+galleryImages.length;
  document.querySelectorAll(".gallery-thumb").forEach((t,j)=>{
    t.style.opacity = j===i ? "1" : ".6";
    t.style.borderColor = j===i ? "var(--blue)" : "transparent";
  });
}
function changeImg(dir) {
  setImg((galleryIndex + dir + galleryImages.length) % galleryImages.length);
}
let selectedRating = 0;
function setRating(v) {
  selectedRating = v;
  document.querySelectorAll(".star-btn").forEach(b => {
    b.style.color = +b.dataset.v <= v ? "var(--yellow)" : "var(--border)";
  });
}
async function submitReview() {
  if (!selectedRating) { showToast("Sélectionnez une note.", "warning"); return; }
  const comment = document.getElementById("review-comment").value.trim();
  const res = await fetch("/api/listings.php?action=add_review", {
    method:"POST", headers:{"Content-Type":"application/json"},
    body: JSON.stringify({ listing_id: ' . json_encode($id) . ', rating: selectedRating, comment })
  });
  const d = await res.json();
  if (d.success) { showToast("Avis envoyé !", "success"); setTimeout(()=>location.reload(), 1200); }
  else showToast(d.error || "Erreur.", "error");
}
async function contactOwner() {
  const res = await fetch("/api/messages.php?action=get_or_create", {
    method:"POST", headers:{"Content-Type":"application/json"},
    body: JSON.stringify({ receiver_id: ' . json_encode($listing['owner_id']) . ', listing_id: ' . json_encode($id) . ' })
  });
  const d = await res.json();
  if (d.success) window.location.href = "/messages.php?conv=" + d.conv_id;
  else showToast(d.error || "Erreur.", "error");
}
// Override save-btn display after toggle
const origToggle = toggleSave;
window.toggleSaveDetail = async function(listingId) {
  const res = await fetch("/api/listings.php?action=toggle_save", {
    method:"POST", headers:{"Content-Type":"application/json"},
    body: JSON.stringify({listing_id: listingId})
  });
  const d = await res.json();
  if (d.success) {
    const btn = document.getElementById("save-btn");
    btn.querySelector("i").className = "fa-" + (d.saved ? "solid" : "regular") + " fa-heart";
    btn.innerHTML = (d.saved ? "<i class=\"fa-solid fa-heart\"></i> Sauvegardé" : "<i class=\"fa-regular fa-heart\"></i> Sauvegarder");
    showToast(d.saved ? "Annonce sauvegardée" : "Retiré des favoris", "success");
  } else showToast(d.error || "Connexion requise.", "warning");
};
document.getElementById("save-btn")?.addEventListener("click", function(e){
  e.preventDefault(); window.toggleSaveDetail(' . json_encode($id) . ');
});
</script>';

include __DIR__ . '/includes/footer.php';
?>
