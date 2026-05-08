<?php
// ============================================================
// KAPUCE.G — Profil utilisateur
// ============================================================
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireAuth();
$user = currentUser();
$db   = getDB();

$sub = getUserSubscription($user['id']);

$pageTitle  = 'Mon profil – KAPUCE.G';
$metaRobots = 'noindex, nofollow';

include __DIR__ . '/includes/header.php';
?>

<div class="container" style="max-width:760px;padding-top:2rem;padding-bottom:3rem">
  <h1 style="font-size:1.4rem;margin-bottom:2rem">Mon profil</h1>

  <div id="profile-error" class="alert alert-error" style="display:none;margin-bottom:1.5rem"></div>
  <div id="profile-success" class="alert alert-success" style="display:none;margin-bottom:1.5rem"></div>

  <!-- ── Avatar ── -->
  <div class="card" style="padding:1.75rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:1.5rem;flex-wrap:wrap">
    <div style="position:relative">
      <?php if ($user['avatar']): ?>
        <img src="<?= e($user['avatar']) ?>" id="avatar-img" style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--blue)" alt="">
      <?php else: ?>
        <div id="avatar-img" style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--blue),var(--green));color:#fff;display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:800"><?= e(mb_substr($user['name'], 0, 1)) ?></div>
      <?php endif; ?>
      <button onclick="document.getElementById('avatar-input').click()" style="position:absolute;bottom:0;right:0;background:var(--blue);border:2px solid #fff;color:#fff;width:28px;height:28px;border-radius:50%;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:.7rem">
        <i class="fa-solid fa-camera"></i>
      </button>
      <input type="file" id="avatar-input" accept="image/jpeg,image/png,image/webp" style="display:none" onchange="uploadAvatar(this.files[0])">
    </div>
    <div>
      <strong style="display:block;font-size:1.1rem"><?= e($user['name']) ?></strong>
      <span style="color:var(--muted);text-transform:capitalize"><?= e($user['role']) ?></span>
      <?php if ($user['badge_verifie']): ?><div style="margin-top:.35rem"><span class="badge badge-green"><i class="fa-solid fa-circle-check"></i> Badge vérifié</span></div><?php endif; ?>
      <?php if ($sub): ?><div style="margin-top:.35rem;font-size:.8rem;color:var(--blue)"><i class="fa-solid fa-crown"></i> Plan <?= e($sub['nom']) ?></div><?php endif; ?>
    </div>
  </div>

  <!-- ── Informations ── -->
  <div class="card" style="padding:1.75rem;margin-bottom:1.5rem">
    <h3 style="margin-bottom:1.25rem;font-size:1rem">Informations personnelles</h3>
    <div class="form-group">
      <label class="form-label">Nom complet</label>
      <input type="text" id="p-name" class="form-input" value="<?= e($user['name']) ?>">
    </div>
    <div class="form-group">
      <label class="form-label">Email <span style="font-size:.75rem;color:var(--muted)">(non modifiable)</span></label>
      <input type="email" class="form-input" value="<?= e($user['email']) ?>" disabled style="opacity:.6">
    </div>
    <div class="form-group">
      <label class="form-label">Téléphone</label>
      <input type="tel" id="p-phone" class="form-input" placeholder="+241 077 XX XX XX" value="<?= $user['phone'] ? e(decodePhone($user['phone'])) : '' ?>">
    </div>
    <?php if ($user['role'] === 'agent'): ?>
    <div class="form-group">
      <label class="form-label">Nom de l'agence</label>
      <input type="text" id="p-agency" class="form-input" value="<?= e($user['agency_name'] ?? '') ?>">
    </div>
    <?php endif; ?>
    <div class="form-group">
      <label class="form-label">Biographie</label>
      <textarea id="p-bio" class="form-input" rows="3" placeholder="Présentez-vous en quelques mots…" style="resize:vertical"><?= e($user['bio'] ?? '') ?></textarea>
    </div>
    <button class="btn btn-primary" onclick="saveProfile()">Enregistrer les modifications</button>
  </div>

  <!-- ── Changer mot de passe ── -->
  <div class="card" style="padding:1.75rem;margin-bottom:1.5rem">
    <h3 style="margin-bottom:1.25rem;font-size:1rem">Changer le mot de passe</h3>
    <div class="form-group">
      <label class="form-label">Mot de passe actuel</label>
      <input type="password" id="p-old-pwd" class="form-input" placeholder="••••••••">
    </div>
    <div class="form-group">
      <label class="form-label">Nouveau mot de passe</label>
      <input type="password" id="p-new-pwd" class="form-input" placeholder="Min. 6 caractères">
    </div>
    <button class="btn btn-outline" onclick="changePassword()">Changer le mot de passe</button>
  </div>

  <!-- ── Badge vérifié ── -->
  <?php if (!$user['badge_verifie']): ?>
  <div class="card" style="padding:1.75rem;margin-bottom:1.5rem;background:linear-gradient(135deg,#F0FDF4,#fff);border-color:var(--green)">
    <h3 style="margin-bottom:.75rem;font-size:1rem"><i class="fa-solid fa-circle-check" style="color:var(--green)"></i> Obtenir le badge vérifié</h3>
    <p style="color:var(--muted);font-size:.88rem;margin-bottom:1rem">Le badge vérifié renforce la confiance des autres utilisateurs. Prix : <strong>10 000 FCFA</strong></p>
    <button class="btn btn-outline" style="border-color:var(--green);color:var(--green)" onclick="requestBadge()">Demander le badge vérifié</button>
  </div>
  <?php endif; ?>

  <!-- ── Parrainage ── -->
  <div class="card" style="padding:1.75rem">
    <h3 style="margin-bottom:.75rem;font-size:1rem"><i class="fa-solid fa-gift"></i> Programme de parrainage</h3>
    <p style="color:var(--muted);font-size:.88rem;margin-bottom:1rem">Parrainez vos amis et gagnez des points à chaque inscription !</p>
    <div style="display:flex;gap:.5rem;margin-bottom:.75rem">
      <input type="text" value="<?= e($user['referral_code'] ?? '') ?>" readonly class="form-input" style="font-family:monospace" id="ref-code">
      <button onclick="copyRef()" class="btn btn-outline"><i class="fa-solid fa-copy"></i> Copier</button>
    </div>
    <div style="font-size:.82rem;color:var(--muted)"><?= $user['referral_count'] ?? 0 ?> filleul<?= ($user['referral_count'] ?? 0) > 1 ? 's' : '' ?> · <?= $user['reward_points'] ?? 0 ?> points accumulés</div>
  </div>
</div>

<?php
$extraScripts = '<script>
async function saveProfile() {
  const errBox = document.getElementById("profile-error");
  const okBox  = document.getElementById("profile-success");
  errBox.style.display = okBox.style.display = "none";
  const data = {
    name:       document.getElementById("p-name").value.trim(),
    phone:      document.getElementById("p-phone").value.trim(),
    bio:        document.getElementById("p-bio").value.trim(),
    agencyName: document.getElementById("p-agency")?.value.trim(),
  };
  const res = await fetch("/api/users.php?action=update_profile", {
    method:"POST", headers:{"Content-Type":"application/json"}, body:JSON.stringify(data)
  });
  const d = await res.json();
  if (d.success) { okBox.textContent="Profil mis à jour !"; okBox.style.display=""; }
  else { errBox.textContent = d.error || "Erreur."; errBox.style.display=""; }
}

async function changePassword() {
  const oldPwd = document.getElementById("p-old-pwd").value;
  const newPwd = document.getElementById("p-new-pwd").value;
  if (!oldPwd || !newPwd) { showToast("Remplissez les deux champs.", "warning"); return; }
  const res = await fetch("/api/users.php?action=change_password", {
    method:"POST", headers:{"Content-Type":"application/json"},
    body: JSON.stringify({ old_password: oldPwd, new_password: newPwd })
  });
  const d = await res.json();
  if (d.success) { showToast("Mot de passe modifié !", "success"); document.getElementById("p-old-pwd").value=""; document.getElementById("p-new-pwd").value=""; }
  else showToast(d.error || "Erreur.", "error");
}

async function uploadAvatar(file) {
  if (!file) return;
  const fd = new FormData(); fd.append("avatar", file);
  const res = await fetch("/api/upload.php?action=avatar", { method:"POST", body: fd });
  const d   = await res.json();
  if (d.success) {
    const img = document.getElementById("avatar-img");
    if (img.tagName === "IMG") img.src = d.url + "?" + Date.now();
    else { img.outerHTML = `<img id="avatar-img" src="${d.url}" style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--blue)">`; }
    showToast("Photo mise à jour !", "success");
  } else showToast(d.error || "Erreur upload.", "error");
}

async function requestBadge() {
  const res = await fetch("/api/users.php?action=request_badge", { method:"POST" });
  const d   = await res.json();
  showToast(d.success ? "Demande envoyée ! L\'équipe KAPUCE.G va vérifier votre profil." : (d.error || "Erreur."), d.success ? "success" : "error");
}

function copyRef() {
  const el = document.getElementById("ref-code");
  navigator.clipboard?.writeText(el.value).then(()=>showToast("Code copié !", "success"));
}
</script>';
include __DIR__ . '/includes/footer.php';
?>
