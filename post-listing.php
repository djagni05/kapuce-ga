<?php
// ============================================================
// KAPUCE.G — Publier / Modifier une annonce
// ============================================================
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requirePublisher();
$user = currentUser();

// Mode édition
$editId  = trim($_GET['edit'] ?? '');
$listing = null;
if ($editId) {
    $db      = getDB();
    $stmt    = $db->prepare('SELECT * FROM listings WHERE id = ? AND owner_id = ?');
    $stmt->execute([$editId, $user['id']]);
    $listing = $stmt->fetch();
    if (!$listing && $user['role'] !== 'admin') { header('Location: /dashboard.php'); exit; }
}

$pageTitle  = ($listing ? 'Modifier' : 'Publier') . ' une annonce – KAPUCE.G';
$metaRobots = 'noindex, nofollow';

include __DIR__ . '/includes/header.php';
?>

<div class="container" style="max-width:780px;padding-top:2.5rem;padding-bottom:3rem">
  <div style="margin-bottom:2rem">
    <h1 style="font-size:1.5rem;margin-bottom:.35rem"><?= $listing ? 'Modifier l\'annonce' : 'Publier une annonce' ?></h1>
    <p style="color:var(--muted);font-size:.9rem"><?= $listing ? 'Mettez à jour les informations de votre annonce.' : 'Remplissez les informations de votre bien à louer ou à vendre.' ?></p>
  </div>

  <div id="form-error" class="alert alert-error" style="display:none;margin-bottom:1.5rem"></div>

  <!-- ── Étape 1 : Type ── -->
  <div id="step-1" class="card" style="padding:1.75rem;margin-bottom:1.5rem">
    <h3 style="margin-bottom:1.25rem;font-size:1rem">Type d'annonce</h3>
    <div class="role-grid" style="grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:.65rem">
      <?php foreach (LISTING_TYPES as $k => $t): ?>
        <div class="role-card" onclick="selectType('<?= e($k) ?>')" data-type="<?= e($k) ?>" <?= $listing && $listing['type'] === $k ? 'class="role-card selected"' : 'class="role-card"' ?>>
          <i class="fa-solid <?= $t['icon'] ?>" style="font-size:1.3rem;margin-bottom:.4rem;display:block"></i>
          <strong style="font-size:.78rem"><?= e($t['label']) ?></strong>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- ── Étape 2 : Infos ── -->
  <div class="card" style="padding:1.75rem;margin-bottom:1.5rem">
    <h3 style="margin-bottom:1.25rem;font-size:1rem">Informations générales</h3>

    <div class="form-group">
      <label class="form-label">Titre de l'annonce *</label>
      <input type="text" id="f-title" class="form-input" placeholder="Ex: Appartement 3 pièces meublé à Libreville" value="<?= e($listing['title'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label class="form-label">Description</label>
      <textarea id="f-desc" class="form-input" rows="5" placeholder="Décrivez votre bien : état, équipements, environnement, conditions…" style="resize:vertical"><?= e($listing['description'] ?? '') ?></textarea>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
      <div class="form-group">
        <label class="form-label">Prix *</label>
        <input type="number" id="f-price" class="form-input" placeholder="Ex: 150000" value="<?= $listing ? (int)$listing['price'] : '' ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Ville *</label>
        <select id="f-city" class="form-input">
          <option value="">Sélectionner</option>
          <?php foreach (CITIES as $c): ?>
            <option value="<?= e($c) ?>" <?= ($listing['city'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
      <div class="form-group">
        <label class="form-label">Quartier</label>
        <input type="text" id="f-district" class="form-input" placeholder="Ex: Batterie IV" value="<?= e($listing['district'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Adresse précise</label>
        <input type="text" id="f-address" class="form-input" placeholder="Ex: Rue du Commerce n°12" value="<?= e($listing['address'] ?? '') ?>">
      </div>
    </div>
  </div>

  <!-- ── Détails logement ── -->
  <div id="housing-details" class="card" style="padding:1.75rem;margin-bottom:1.5rem;display:<?= ($listing && in_array($listing['type'], ['house-rent','house-sale','student-room','colocation','land'])) ? '' : 'none' ?>">
    <h3 style="margin-bottom:1.25rem;font-size:1rem">Détails du logement</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:1rem">
      <div class="form-group">
        <label class="form-label">Chambres</label>
        <input type="number" id="f-bedrooms" class="form-input" min="0" placeholder="0" value="<?= $listing['bedrooms'] ?? '' ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Salles de bain</label>
        <input type="number" id="f-bathrooms" class="form-input" min="0" placeholder="0" value="<?= $listing['bathrooms'] ?? '' ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Surface (m²)</label>
        <input type="number" id="f-area" class="form-input" min="0" placeholder="0" value="<?= $listing['area'] ?? '' ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Année construction</label>
        <input type="number" id="f-year" class="form-input" min="1950" max="2026" placeholder="Ex: 2015" value="<?= $listing['year'] ?? '' ?>">
      </div>
    </div>
    <div style="display:flex;gap:1.5rem;margin-top:.5rem">
      <label class="checkbox-label" style="display:flex;align-items:center;gap:.5rem;cursor:pointer">
        <input type="checkbox" id="f-furnished" <?= !empty($listing['furnished']) ? 'checked' : '' ?>> Meublé
      </label>
      <label class="checkbox-label" style="display:flex;align-items:center;gap:.5rem;cursor:pointer">
        <input type="checkbox" id="f-student-friendly" <?= !empty($listing['student_friendly']) ? 'checked' : '' ?>> Étudiant OK
      </label>
      <label class="checkbox-label" style="display:flex;align-items:center;gap:.5rem;cursor:pointer">
        <input type="checkbox" id="f-student-deal" <?= !empty($listing['student_deal']) ? 'checked' : '' ?>> Deal Étudiant
      </label>
    </div>
  </div>

  <!-- ── Photos ── -->
  <div class="card" style="padding:1.75rem;margin-bottom:1.5rem">
    <h3 style="margin-bottom:1rem;font-size:1rem">Photos (max <?= MAX_IMAGES_PER_LISTING ?>)</h3>
    <div id="upload-zone" style="border:2px dashed var(--border);border-radius:var(--radius-sm);padding:2rem;text-align:center;cursor:pointer;transition:border-color var(--t)" onclick="document.getElementById('file-input').click()" ondragover="event.preventDefault();this.style.borderColor='var(--blue)'" ondragleave="this.style.borderColor='var(--border)'" ondrop="handleDrop(event)">
      <i class="fa-solid fa-cloud-arrow-up" style="font-size:2rem;color:var(--muted);margin-bottom:.75rem;display:block"></i>
      <p style="color:var(--muted);font-size:.88rem">Cliquez ou glissez vos photos ici<br><span style="font-size:.78rem">JPEG, PNG, WebP — max 5 Mo par image</span></p>
    </div>
    <input type="file" id="file-input" multiple accept="image/jpeg,image/png,image/webp" style="display:none" onchange="uploadImages(this.files)">
    <div id="image-preview" style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:1rem"></div>
    <div id="upload-progress" style="display:none;margin-top:.75rem">
      <div style="background:var(--border);border-radius:3px;height:6px;overflow:hidden">
        <div id="progress-bar" style="background:var(--blue);height:100%;width:0%;transition:width .3s"></div>
      </div>
    </div>
  </div>

  <!-- ── Bouton soumettre ── -->
  <div style="display:flex;gap:1rem;justify-content:flex-end">
    <a href="/dashboard.php" class="btn btn-ghost">Annuler</a>
    <button class="btn btn-primary btn-lg" onclick="submitListing()" id="submit-btn">
      <i class="fa-solid fa-<?= $listing ? 'pen-to-square' : 'plus' ?>"></i>
      <?= $listing ? 'Enregistrer les modifications' : 'Publier l\'annonce' ?>
    </button>
  </div>
</div>

<?php
$listingImages = $listing ? json_decode($listing['images'] ?? '[]', true) : [];
$extraScripts = '<script>
let uploadedImages = ' . json_encode($listingImages) . ';
let selectedType   = ' . json_encode($listing ? $listing['type'] : '') . ';

function selectType(type) {
  selectedType = type;
  document.querySelectorAll("[data-type]").forEach(c => c.classList.toggle("selected", c.dataset.type === type));
  const housing = ["house-rent","house-sale","student-room","colocation","land"];
  document.getElementById("housing-details").style.display = housing.includes(type) ? "" : "none";
}

async function uploadImages(files) {
  if (uploadedImages.length + files.length > ' . MAX_IMAGES_PER_LISTING . ') {
    showToast("Maximum ' . MAX_IMAGES_PER_LISTING . ' images autorisées.", "warning"); return;
  }
  document.getElementById("upload-progress").style.display = "";
  for (let i = 0; i < files.length; i++) {
    const fd = new FormData(); fd.append("image", files[i]);
    const res = await fetch("/api/upload.php?action=image", { method: "POST", body: fd });
    const d   = await res.json();
    if (d.success) {
      uploadedImages.push(d.url); renderPreviews();
      document.getElementById("progress-bar").style.width = ((i+1)/files.length*100)+"%";
    } else { showToast(d.error || "Erreur upload.", "error"); }
  }
  setTimeout(() => { document.getElementById("upload-progress").style.display="none"; document.getElementById("progress-bar").style.width="0%"; }, 800);
}

function handleDrop(e) {
  e.preventDefault();
  document.getElementById("upload-zone").style.borderColor = "var(--border)";
  uploadImages(e.dataTransfer.files);
}

function renderPreviews() {
  const wrap = document.getElementById("image-preview");
  wrap.innerHTML = uploadedImages.map((url, i) => `
    <div style="position:relative">
      <img src="${url}" style="width:90px;height:70px;object-fit:cover;border-radius:8px;border:2px solid ${i===0?"var(--blue)":"var(--border)"}">
      ${i===0?"<span style=\"position:absolute;top:2px;left:2px;background:var(--blue);color:#fff;font-size:.6rem;padding:1px 5px;border-radius:3px\">Principale</span>":""}
      <button onclick="removeImage(${i})" style="position:absolute;top:2px;right:2px;background:rgba(0,0,0,.6);border:none;color:#fff;width:18px;height:18px;border-radius:50%;cursor:pointer;font-size:.7rem;line-height:1;padding:0">×</button>
    </div>`).join("");
}
function removeImage(i) { uploadedImages.splice(i, 1); renderPreviews(); }
renderPreviews();

async function submitListing() {
  const errBox = document.getElementById("form-error"); errBox.style.display="none";
  if (!selectedType) { showAlert(errBox, "Sélectionnez un type d\'annonce."); return; }
  const title = document.getElementById("f-title").value.trim();
  const price = parseFloat(document.getElementById("f-price").value);
  const city  = document.getElementById("f-city").value;
  if (!title) { showAlert(errBox, "Le titre est requis."); return; }
  if (!price)  { showAlert(errBox, "Le prix est requis."); return; }
  if (!city)   { showAlert(errBox, "La ville est requise."); return; }
  const payload = {
    type:           selectedType,
    title,
    description:    document.getElementById("f-desc").value.trim(),
    price,
    city,
    district:       document.getElementById("f-district").value.trim(),
    address:        document.getElementById("f-address").value.trim(),
    bedrooms:       document.getElementById("f-bedrooms")?.value || null,
    bathrooms:      document.getElementById("f-bathrooms")?.value || null,
    area:           document.getElementById("f-area")?.value || null,
    year:           document.getElementById("f-year")?.value || null,
    furnished:      document.getElementById("f-furnished")?.checked,
    studentFriendly:document.getElementById("f-student-friendly")?.checked,
    studentDeal:    document.getElementById("f-student-deal")?.checked,
    images:         uploadedImages,
  };
  ' . ($listing ? 'payload.id = ' . json_encode($editId) . ';' : '') . '
  const btn = document.getElementById("submit-btn"); btn.disabled=true;
  const action = ' . json_encode($listing ? 'update' : 'create') . ';
  const res = await fetch("/api/listings.php?action="+action, {
    method:"POST", headers:{"Content-Type":"application/json"}, body:JSON.stringify(payload)
  });
  const d = await res.json();
  btn.disabled=false;
  if (d.success) {
    showToast("Annonce ' . ($listing ? 'modifiée' : 'publiée') . ' !", "success");
    setTimeout(()=>{ window.location.href = "/listing-detail.php?id=" + (d.id || ' . json_encode($editId) . '); }, 1000);
  } else { showAlert(errBox, d.error || "Erreur."); }
}
function showAlert(el, msg){ el.textContent=msg; el.style.display=""; el.scrollIntoView({behavior:"smooth"}); }
</script>';

include __DIR__ . '/includes/footer.php';
?>
