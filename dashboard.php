<?php
// ============================================================
// KAPUCE.G — Tableau de bord utilisateur
// ============================================================
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireAuth();
$user = currentUser();
$db   = getDB();

// Notifications
$notifs = $db->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 30');
$notifs->execute([$user['id']]);
$notifs = $notifs->fetchAll();

// Marquer tout lu
$db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$user['id']]);

// Mes annonces
$myListings = $db->prepare('SELECT * FROM listings WHERE owner_id = ? ORDER BY created_at DESC LIMIT 10');
$myListings->execute([$user['id']]);
$myListings = $myListings->fetchAll();

// Stats
$totalListings = count($myListings);
$savedCount = (int)$db->prepare('SELECT COUNT(*) FROM listing_saves WHERE user_id = ?')->execute([$user['id']]) ? 0 : 0;
$cntStmt = $db->prepare('SELECT COUNT(*) FROM listing_saves WHERE user_id = ?'); $cntStmt->execute([$user['id']]); $savedCount = (int)$cntStmt->fetchColumn();
$msgCount = countUnreadMessages($user['id']);
$sub      = getUserSubscription($user['id']);

$pageTitle  = 'Tableau de bord – KAPUCE.G';
$metaRobots = 'noindex, nofollow';

include __DIR__ . '/includes/header.php';
?>

<div class="dashboard-layout container" style="padding-top:2rem;padding-bottom:3rem">
  <!-- ── Bienvenue ── -->
  <div style="margin-bottom:2rem">
    <h1 style="font-size:1.4rem">Bonjour, <?= e(explode(' ', $user['name'])[0]) ?> 👋</h1>
    <p style="color:var(--muted);font-size:.9rem">Voici un aperçu de votre activité sur KAPUCE.G.</p>
  </div>

  <!-- ── KPIs ── -->
  <div class="kpi-grid" style="grid-template-columns:repeat(auto-fill,minmax(160px,1fr));margin-bottom:2rem">
    <div class="kpi-card" style="--kpi-color:var(--blue);--kpi-bg:var(--blue-xl)">
      <div class="kpi-icon"><i class="fa-solid fa-list"></i></div>
      <div><div style="font-size:1.5rem;font-weight:800"><?= $totalListings ?></div><div style="font-size:.8rem;color:var(--muted)">Mes annonces</div></div>
    </div>
    <div class="kpi-card" style="--kpi-color:var(--green);--kpi-bg:#F0FDF4">
      <div class="kpi-icon"><i class="fa-regular fa-heart"></i></div>
      <div><div style="font-size:1.5rem;font-weight:800"><?= $savedCount ?></div><div style="font-size:.8rem;color:var(--muted)">Favoris</div></div>
    </div>
    <div class="kpi-card" style="--kpi-color:var(--yellow);--kpi-bg:#FEF3C7">
      <div class="kpi-icon"><i class="fa-regular fa-comment-dots"></i></div>
      <div><div style="font-size:1.5rem;font-weight:800"><?= $msgCount ?></div><div style="font-size:.8rem;color:var(--muted)">Messages non lus</div></div>
    </div>
    <div class="kpi-card" style="--kpi-color:#7C3AED;--kpi-bg:#F5F3FF">
      <div class="kpi-icon"><i class="fa-solid fa-star"></i></div>
      <div><div style="font-size:1.5rem;font-weight:800"><?= $user['reward_points'] ?? 0 ?></div><div style="font-size:.8rem;color:var(--muted)">Points parrainage</div></div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 360px;gap:1.5rem" class="dash-grid">
    <!-- ── Notifications ── -->
    <div>
      <div class="card" style="padding:1.5rem;margin-bottom:1.5rem">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
          <h3 style="font-size:1rem">Notifications</h3>
          <span style="font-size:.78rem;color:var(--muted)"><?= count($notifs) ?> au total</span>
        </div>
        <?php if (empty($notifs)): ?>
          <div class="empty-state" style="padding:2rem 0">
            <div class="empty-icon"><i class="fa-regular fa-bell"></i></div>
            <p>Aucune notification pour le moment.</p>
          </div>
        <?php else: ?>
          <?php foreach ($notifs as $n): ?>
          <div style="display:flex;gap:.85rem;padding:.85rem 0;border-bottom:1px solid var(--border);<?= !$n['is_read'] ? 'background:var(--blue-xl);margin:0 -1.5rem;padding:0.85rem 1.5rem;' : '' ?>">
            <div style="width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.9rem;
              background:<?= $n['type']==='success'?'#D1FAE5':($n['type']==='error'?'#FEE2E2':($n['type']==='warning'?'#FEF3C7':'var(--blue-xl)')) ?>;
              color:<?= $n['type']==='success'?'var(--green)':($n['type']==='error'?'var(--red)':($n['type']==='warning'?'var(--yellow)':'var(--blue)')) ?>">
              <?= $n['type']==='success'?'✓':($n['type']==='error'?'✕':($n['type']==='warning'?'⚠':'ℹ')) ?>
            </div>
            <div style="min-width:0">
              <strong style="font-size:.88rem;display:block"><?= e($n['title']) ?></strong>
              <?php if ($n['message']): ?><p style="font-size:.8rem;color:var(--muted);margin-top:.15rem"><?= e($n['message']) ?></p><?php endif; ?>
              <span style="font-size:.72rem;color:var(--muted)"><?= timeAgo((int)$n['created_at']) ?></span>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Mes annonces -->
      <?php if (!empty($myListings)): ?>
      <div class="card" style="padding:1.5rem">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
          <h3 style="font-size:1rem">Mes annonces</h3>
          <?php if (canPublish()): ?>
            <a href="/post-listing.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Nouvelle</a>
          <?php endif; ?>
        </div>
        <?php foreach ($myListings as $l): ?>
        <div style="display:flex;gap:1rem;align-items:center;padding:.85rem 0;border-bottom:1px solid var(--border)">
          <?php $imgs = json_decode($l['images'] ?? '[]', true); ?>
          <?php if (!empty($imgs)): ?>
            <img src="<?= e($imgs[0]) ?>" style="width:60px;height:48px;object-fit:cover;border-radius:8px;flex-shrink:0" alt="">
          <?php else: ?>
            <div style="width:60px;height:48px;background:var(--bg);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0"><i class="fa-solid fa-house" style="color:var(--muted)"></i></div>
          <?php endif; ?>
          <div style="min-width:0;flex:1">
            <a href="/listing-detail.php?id=<?= e($l['id']) ?>" style="font-size:.88rem;font-weight:600;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($l['title']) ?></a>
            <span style="font-size:.78rem;color:var(--muted)"><?= formatPrice((float)$l['price']) ?> · <?= (int)$l['views'] ?> vues</span>
          </div>
          <div style="display:flex;gap:.4rem;flex-shrink:0">
            <a href="/post-listing.php?edit=<?= e($l['id']) ?>" class="btn btn-ghost btn-sm" title="Modifier"><i class="fa-solid fa-pen-to-square"></i></a>
            <button onclick="deleteListing('<?= e($l['id']) ?>')" class="btn btn-ghost btn-sm" style="color:var(--red)" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- ── Sidebar droit ── -->
    <div>
      <!-- Profil rapide -->
      <div class="card" style="padding:1.5rem;margin-bottom:1.25rem;text-align:center">
        <?php if ($user['avatar']): ?>
          <img src="<?= e($user['avatar']) ?>" style="width:72px;height:72px;border-radius:50%;object-fit:cover;margin:0 auto .75rem;display:block;border:3px solid var(--blue)" alt="">
        <?php else: ?>
          <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--blue),var(--green));color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.8rem;font-weight:800;margin:0 auto .75rem"><?= e(mb_substr($user['name'], 0, 1)) ?></div>
        <?php endif; ?>
        <strong style="display:block"><?= e($user['name']) ?></strong>
        <span style="font-size:.78rem;color:var(--muted);text-transform:capitalize"><?= e($user['role']) ?></span>
        <?php if ($user['badge_verifie']): ?><div style="margin-top:.4rem"><span class="badge badge-green"><i class="fa-solid fa-circle-check"></i> Badge vérifié</span></div><?php endif; ?>
        <div style="margin-top:1rem;display:flex;gap:.5rem;justify-content:center">
          <a href="/profile.php" class="btn btn-outline btn-sm">Mon profil</a>
          <a href="/messages.php" class="btn btn-outline btn-sm">Messages <?= $msgCount > 0 ? "<span class='badge badge-blue'>$msgCount</span>" : '' ?></a>
        </div>
      </div>

      <!-- Plan abonnement -->
      <div class="card" style="padding:1.5rem;margin-bottom:1.25rem">
        <h4 style="margin-bottom:1rem;font-size:.9rem">Mon abonnement</h4>
        <?php if ($sub): ?>
          <div style="font-weight:700;color:var(--blue)"><?= e($sub['nom']) ?></div>
          <div style="font-size:.82rem;color:var(--muted);margin-top:.25rem"><?= $sub['max_annonces'] === -1 ? 'Annonces illimitées' : $sub['max_annonces'] . ' annonces max' ?></div>
        <?php else: ?>
          <div style="font-weight:700">Plan Gratuit</div>
          <div style="font-size:.82rem;color:var(--muted);margin-top:.25rem">2 annonces actives max</div>
          <a href="/hh.php" class="btn btn-primary btn-sm" style="margin-top:.85rem;display:block;text-align:center">Passer au plan Pro</a>
        <?php endif; ?>
      </div>

      <!-- Parrainage -->
      <div class="card" style="padding:1.5rem">
        <h4 style="margin-bottom:.75rem;font-size:.9rem"><i class="fa-solid fa-gift"></i> Parrainage</h4>
        <p style="font-size:.82rem;color:var(--muted);margin-bottom:.75rem">Partagez votre code et gagnez des points !</p>
        <div style="display:flex;gap:.5rem">
          <input type="text" value="<?= e($user['referral_code'] ?? '') ?>" readonly class="form-input" style="font-size:.8rem;font-family:monospace" id="ref-code">
          <button onclick="copyRef()" class="btn btn-outline btn-sm" title="Copier"><i class="fa-solid fa-copy"></i></button>
        </div>
        <div style="font-size:.78rem;color:var(--muted);margin-top:.5rem"><?= $user['referral_count'] ?? 0 ?> filleul<?= ($user['referral_count'] ?? 0) > 1 ? 's' : '' ?> · <?= $user['reward_points'] ?? 0 ?> points</div>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = '<script>
function copyRef() {
  const el = document.getElementById("ref-code");
  navigator.clipboard?.writeText(el.value).then(()=>showToast("Code copié !", "success"));
}
async function deleteListing(id) {
  if (!confirm("Supprimer cette annonce ?")) return;
  const res = await fetch("/api/listings.php?action=delete", {
    method:"POST", headers:{"Content-Type":"application/json"},
    body: JSON.stringify({id})
  });
  const d = await res.json();
  if (d.success) { showToast("Annonce supprimée.", "success"); setTimeout(()=>location.reload(), 1000); }
  else showToast(d.error || "Erreur.", "error");
}
</script>';
include __DIR__ . '/includes/footer.php';
?>
