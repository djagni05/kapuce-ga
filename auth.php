<?php
// ============================================================
// KAPUCE.G — Page Connexion / Inscription
// ============================================================
require_once __DIR__ . '/includes/auth.php';

// Rediriger si déjà connecté
if (isLoggedIn()) {
    $redirect = $_GET['redirect'] ?? '/dashboard.php';
    header('Location: ' . $redirect);
    exit;
}

$mode     = $_GET['mode'] ?? 'login';
$redirect = $_GET['redirect'] ?? '';

$pageTitle  = 'Connexion / Inscription – KAPUCE.G';
$metaDesc   = 'Connectez-vous ou créez votre compte KAPUCE.G.';
$metaRobots = 'noindex, nofollow';

$extraHead = '<style>
body{background:var(--bg)}
.auth-wrap{min-height:100vh;display:grid;grid-template-columns:1fr 1fr}
.auth-left{background:linear-gradient(145deg,#0F172A 0%,#1E3A8A 50%,#065F46 100%);display:flex;flex-direction:column;justify-content:space-between;padding:3rem;position:relative;overflow:hidden}
.auth-left::before{content:"";position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,.05) 1px,transparent 1px);background-size:26px 26px}
.auth-left::after{content:"";position:absolute;bottom:-120px;right:-120px;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(27,79,216,.3),transparent 70%)}
.al-logo{font-family:"Plus Jakarta Sans",sans-serif;font-size:2.1rem;font-weight:900;color:#fff;letter-spacing:-.04em;position:relative;z-index:1;text-decoration:none}
.al-content{position:relative;z-index:1}
.al-content h2{color:#fff;font-size:1.85rem;margin-bottom:.75rem}
.al-content>p{color:rgba(255,255,255,.65);font-size:.95rem;line-height:1.7;margin-bottom:2rem}
.al-feature{display:flex;align-items:flex-start;gap:.9rem;margin-bottom:1.1rem}
.al-feat-icon{width:42px;height:42px;border-radius:12px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;font-size:1.05rem;flex-shrink:0}
.al-feat-text strong{display:block;color:#fff;font-size:.875rem;margin-bottom:.1rem}
.al-feat-text span{color:rgba(255,255,255,.55);font-size:.78rem}
.al-footer{position:relative;z-index:1;font-size:.78rem;color:rgba(255,255,255,.35)}
.al-testimonial{position:relative;z-index:1;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);border-radius:16px;padding:1.25rem 1.5rem;margin-bottom:2rem;backdrop-filter:blur(10px)}
.al-testimonial p{color:rgba(255,255,255,.85);font-size:.85rem;line-height:1.6;font-style:italic}
.al-testimonial-user{display:flex;align-items:center;gap:.7rem;margin-top:.85rem}
.al-t-avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--blue),var(--green));display:flex;align-items:center;justify-content:center;font-size:.85rem;font-weight:700;color:#fff}
.al-t-name{font-size:.8rem;font-weight:600;color:#fff}
.al-t-role{font-size:.72rem;color:rgba(255,255,255,.5)}
.auth-right{display:flex;align-items:center;justify-content:center;padding:2.5rem 2rem;overflow-y:auto;background:var(--bg)}
.auth-box{width:100%;max-width:460px}
.auth-back{display:inline-flex;align-items:center;gap:.45rem;color:var(--muted);font-size:.8rem;font-weight:500;margin-bottom:1.5rem;transition:color var(--t)}
.auth-back:hover{color:var(--blue)}
.auth-card-box{background:var(--card);border-radius:var(--radius);border:1px solid var(--border);box-shadow:var(--shadow-xl);overflow:hidden}
.auth-tabs{display:flex;border-bottom:1px solid var(--border)}
.auth-tab{flex:1;padding:1rem;font-size:.9rem;font-weight:600;color:var(--muted);background:var(--bg);border-bottom:3px solid transparent;transition:all var(--t);cursor:pointer;text-align:center}
.auth-tab.active{background:var(--card);color:var(--blue);border-bottom-color:var(--blue)}
.auth-body{padding:1.75rem}
.form-group{margin-bottom:1.1rem}
.form-label{display:block;font-size:.82rem;font-weight:600;color:var(--dark);margin-bottom:.45rem}
.form-input{width:100%;padding:.72rem .9rem;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);font-size:.9rem;color:var(--dark);transition:border-color var(--t)}
.form-input:focus{outline:none;border-color:var(--blue)}
.form-error{font-size:.78rem;color:var(--red);margin-top:.35rem;display:none}
.form-error.show{display:block}
.form-hint{font-size:.75rem;color:var(--muted);margin-top:.3rem}
.otp-row{display:flex;gap:.5rem;justify-content:center}
.otp-input{width:52px;height:60px;text-align:center;font-size:1.5rem;font-weight:700;border-radius:10px;border:2px solid var(--border);background:var(--bg);color:var(--dark);transition:border-color var(--t)}
.otp-input:focus{outline:none;border-color:var(--blue)}
.role-grid{display:grid;grid-template-columns:1fr 1fr;gap:.6rem}
.role-card{border:2px solid var(--border);border-radius:var(--radius-sm);padding:.85rem .75rem;cursor:pointer;transition:all var(--t);text-align:center}
.role-card:hover{border-color:var(--blue);background:var(--blue-xl)}
.role-card.selected{border-color:var(--blue);background:var(--blue-xl)}
.role-card i{font-size:1.3rem;margin-bottom:.4rem;display:block}
.role-card strong{display:block;font-size:.82rem;margin-bottom:.15rem}
.role-card span{font-size:.72rem;color:var(--muted)}
@media(max-width:767px){.auth-wrap{grid-template-columns:1fr}.auth-left{display:none}}
</style>';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($metaDesc) ?>">
  <meta name="robots" content="<?= e($metaRobots) ?>">
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <?= $extraHead ?>
</head>
<body>
<div id="kapuce-toast" style="display:none"></div>

<div class="auth-wrap">
  <!-- ── Panneau gauche ── -->
  <div class="auth-left">
    <a href="/index.php" class="al-logo">KAPUCE.G</a>
    <div class="al-content">
      <div class="al-testimonial">
        <p>« J'ai trouvé ma chambre étudiante à Libreville en 2 jours grâce à KAPUCE.G. Le processus est simple et sécurisé ! »</p>
        <div class="al-testimonial-user">
          <div class="al-t-avatar">E</div>
          <div><div class="al-t-name">Esther Mba</div><div class="al-t-role">Étudiante – UOB Libreville</div></div>
        </div>
      </div>
      <h2>La marketplace de confiance au Gabon</h2>
      <p>Rejoignez des milliers de Gabonais pour louer, acheter et vendre en toute sécurité.</p>
      <div class="al-feature"><div class="al-feat-icon"><i class="fa-solid fa-shield-halved" style="color:#34D399"></i></div><div class="al-feat-text"><strong>Transactions sécurisées</strong><span>Paiements et échanges protégés par KAPUCE.G</span></div></div>
      <div class="al-feature"><div class="al-feat-icon"><i class="fa-solid fa-graduation-cap" style="color:#60A5FA"></i></div><div class="al-feat-text"><strong>Plan étudiant disponible</strong><span>Tarifs préférentiels et chambres vérifiées</span></div></div>
      <div class="al-feature"><div class="al-feat-icon"><i class="fa-solid fa-bolt" style="color:#FBBF24"></i></div><div class="al-feat-text"><strong>Publication rapide</strong><span>Votre annonce en ligne en moins de 5 minutes</span></div></div>
    </div>
    <div class="al-footer">© 2026 KAPUCE.G — Tous droits réservés</div>
  </div>

  <!-- ── Panneau droit ── -->
  <div class="auth-right">
    <div class="auth-box">
      <a href="/index.php" class="auth-back"><i class="fa-solid fa-arrow-left"></i> Retour à l'accueil</a>

      <!-- ── Vue Login/Register ── -->
      <div id="view-auth">
        <div class="auth-card-box">
          <div class="auth-tabs">
            <button class="auth-tab <?= $mode === 'login' ? 'active' : '' ?>" onclick="switchTab('login')" id="tab-login">Connexion</button>
            <button class="auth-tab <?= $mode === 'register' ? 'active' : '' ?>" onclick="switchTab('register')" id="tab-register">Inscription</button>
          </div>

          <!-- ── Formulaire Connexion ── -->
          <div id="panel-login" class="auth-body" style="<?= $mode !== 'login' ? 'display:none' : '' ?>">
            <h3 style="margin-bottom:1.5rem;font-size:1.15rem">Bon retour !</h3>
            <div id="login-error" class="alert alert-error" style="display:none;margin-bottom:1rem"></div>
            <div class="form-group">
              <label class="form-label" for="login-email">Adresse email</label>
              <input type="email" id="login-email" class="form-input" placeholder="votre@email.com" autocomplete="email">
            </div>
            <div class="form-group" style="position:relative">
              <label class="form-label" for="login-password">Mot de passe</label>
              <input type="password" id="login-password" class="form-input" placeholder="••••••••" autocomplete="current-password">
              <button type="button" onclick="togglePwd('login-password',this)" style="position:absolute;right:.75rem;bottom:.72rem;background:none;border:none;color:var(--muted);cursor:pointer"><i class="fa-regular fa-eye"></i></button>
            </div>
            <button class="btn btn-primary" style="width:100%;margin-top:.5rem" onclick="doLogin()" id="login-btn">
              <span>Se connecter</span>
            </button>
            <p style="text-align:center;font-size:.82rem;color:var(--muted);margin-top:1.25rem">
              Pas encore de compte ? <a href="#" onclick="switchTab('register')" style="color:var(--blue);font-weight:600">Créer un compte gratuit</a>
            </p>
          </div>

          <!-- ── Formulaire Inscription ── -->
          <div id="panel-register" class="auth-body" style="<?= $mode !== 'register' ? 'display:none' : '' ?>">
            <h3 style="margin-bottom:1.25rem;font-size:1.1rem">Créer votre compte</h3>
            <div id="reg-error" class="alert alert-error" style="display:none;margin-bottom:1rem"></div>
            <!-- Étape 1 : Rôle -->
            <div id="reg-step-1">
              <p style="font-size:.85rem;color:var(--muted);margin-bottom:1rem">Quel est votre profil ?</p>
              <div class="role-grid">
                <div class="role-card" onclick="selectRole('user')" data-role="user"><i class="fa-solid fa-user" style="color:var(--blue)"></i><strong>Locataire / Acheteur</strong><span>Je recherche un bien</span></div>
                <div class="role-card" onclick="selectRole('owner')" data-role="owner"><i class="fa-solid fa-house-user" style="color:var(--green)"></i><strong>Propriétaire</strong><span>Je loue ou vends</span></div>
                <div class="role-card" onclick="selectRole('agent')" data-role="agent"><i class="fa-solid fa-building" style="color:var(--yellow)"></i><strong>Agence Immobilière</strong><span>Je représente une agence</span></div>
                <div class="role-card" onclick="selectRole('student')" data-role="student"><i class="fa-solid fa-graduation-cap" style="color:#7C3AED"></i><strong>Étudiant</strong><span>Plan étudiant -50%</span></div>
              </div>
              <button class="btn btn-primary" style="width:100%;margin-top:1.25rem" onclick="goRegStep2()">Continuer <i class="fa-solid fa-arrow-right"></i></button>
            </div>
            <!-- Étape 2 : Infos -->
            <div id="reg-step-2" style="display:none">
              <div class="form-group">
                <label class="form-label" for="reg-name">Nom complet</label>
                <input type="text" id="reg-name" class="form-input" placeholder="Jean Dupont">
              </div>
              <div class="form-group">
                <label class="form-label" for="reg-email">Email</label>
                <input type="email" id="reg-email" class="form-input" placeholder="votre@email.com">
              </div>
              <div class="form-group" id="reg-agency-wrap" style="display:none">
                <label class="form-label" for="reg-agency">Nom de l'agence</label>
                <input type="text" id="reg-agency" class="form-input" placeholder="Agence Immobilière Gabon">
              </div>
              <div class="form-group" id="reg-university-wrap" style="display:none">
                <label class="form-label" for="reg-university">Université</label>
                <select id="reg-university" class="form-input">
                  <option value="">Sélectionner votre université</option>
                  <option>Université Omar Bongo (UOB)</option>
                  <option>USTM - Masuku</option>
                  <option>ENSET</option>
                  <option>Institut National des Sciences de Gestion (INSG)</option>
                  <option>École Normale Supérieure (ENS)</option>
                </select>
              </div>
              <div class="form-group" style="position:relative">
                <label class="form-label" for="reg-password">Mot de passe</label>
                <input type="password" id="reg-password" class="form-input" placeholder="Min. 6 caractères" autocomplete="new-password">
                <button type="button" onclick="togglePwd('reg-password',this)" style="position:absolute;right:.75rem;bottom:.72rem;background:none;border:none;color:var(--muted);cursor:pointer"><i class="fa-regular fa-eye"></i></button>
              </div>
              <div class="form-group">
                <label class="form-label" for="reg-referral">Code parrainage (optionnel)</label>
                <input type="text" id="reg-referral" class="form-input" placeholder="KAPUCE-XXX-XXXXX" value="<?= e($_GET['ref'] ?? '') ?>">
              </div>
              <div style="display:flex;gap:.75rem;margin-top:.75rem">
                <button class="btn btn-ghost btn-sm" onclick="document.getElementById('reg-step-1').style.display='';document.getElementById('reg-step-2').style.display='none'"><i class="fa-solid fa-arrow-left"></i> Retour</button>
                <button class="btn btn-primary" style="flex:1" onclick="doRegister()" id="reg-btn">Créer le compte</button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ── Vue OTP ── -->
      <div id="view-otp" style="display:none">
        <div class="auth-card-box">
          <div class="auth-body" style="text-align:center">
            <div style="font-size:2.5rem;margin-bottom:1rem">📱</div>
            <h3 style="margin-bottom:.5rem">Vérification par SMS</h3>
            <p style="font-size:.85rem;color:var(--muted);margin-bottom:1.75rem">Entrez le code à 4 chiffres envoyé au <strong id="otp-phone-display"></strong></p>
            <div id="otp-error" class="alert alert-error" style="display:none;margin-bottom:1rem"></div>
            <div class="otp-row" style="margin-bottom:1.5rem">
              <input type="text" inputmode="numeric" maxlength="1" class="otp-input" id="otp-0">
              <input type="text" inputmode="numeric" maxlength="1" class="otp-input" id="otp-1">
              <input type="text" inputmode="numeric" maxlength="1" class="otp-input" id="otp-2">
              <input type="text" inputmode="numeric" maxlength="1" class="otp-input" id="otp-3">
            </div>
            <button class="btn btn-primary" style="width:100%;margin-bottom:1rem" onclick="verifyOTP()" id="otp-btn">Vérifier le code</button>
            <p style="font-size:.8rem;color:var(--muted)">
              Pas reçu ? <a href="#" onclick="resendOTP()" style="color:var(--blue)">Renvoyer le code</a>
            </p>
          </div>
        </div>
      </div>

      <!-- ── Vue succès ── -->
      <div id="view-success" style="display:none">
        <div class="auth-card-box">
          <div class="auth-body" style="text-align:center;padding:2.5rem">
            <div style="font-size:3rem;margin-bottom:1rem" id="success-icon">✅</div>
            <h3 id="success-title">Compte créé !</h3>
            <p id="success-msg" style="color:var(--muted);margin-bottom:2rem"></p>
            <a href="/index.php" class="btn btn-primary" id="success-btn">Accéder à KAPUCE.G</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// ── État ──
let selectedRole = '';
let pendingPhone = '';
const redirect   = <?= json_encode($redirect ?: '/dashboard.php') ?>;

// ── Onglets ──
function switchTab(mode) {
  ['login','register'].forEach(m => {
    document.getElementById('panel-' + m).style.display = m === mode ? '' : 'none';
    document.getElementById('tab-' + m).classList.toggle('active', m === mode);
  });
}

// ── Connexion ──
async function doLogin() {
  const email    = document.getElementById('login-email').value.trim();
  const password = document.getElementById('login-password').value;
  const btn      = document.getElementById('login-btn');
  const errBox   = document.getElementById('login-error');
  errBox.style.display = 'none';
  if (!email || !password) { showAlert(errBox, 'Veuillez remplir tous les champs.'); return; }
  btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
  try {
    const res = await fetch('/api/auth.php?action=login', {
      method: 'POST', headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ email, password })
    });
    const d = await res.json();
    if (d.success) {
      window.location.href = redirect;
    } else {
      showAlert(errBox, d.error || 'Erreur de connexion.');
      btn.disabled = false; btn.innerHTML = '<span>Se connecter</span>';
    }
  } catch(e) {
    showAlert(errBox, 'Erreur réseau. Veuillez réessayer.');
    btn.disabled = false; btn.innerHTML = '<span>Se connecter</span>';
  }
}

// ── Sélection rôle ──
function selectRole(role) {
  selectedRole = role;
  document.querySelectorAll('.role-card').forEach(c => c.classList.toggle('selected', c.dataset.role === role));
  document.getElementById('reg-agency-wrap').style.display    = role === 'agent'   ? '' : 'none';
  document.getElementById('reg-university-wrap').style.display= role === 'student' ? '' : 'none';
}

function goRegStep2() {
  if (!selectedRole) { showToast('Sélectionnez votre profil.', 'warning'); return; }
  document.getElementById('reg-step-1').style.display = 'none';
  document.getElementById('reg-step-2').style.display = '';
}

// ── Inscription ──
async function doRegister() {
  const errBox = document.getElementById('reg-error');
  errBox.style.display = 'none';
  const data = {
    role:         selectedRole,
    name:         document.getElementById('reg-name').value.trim(),
    email:        document.getElementById('reg-email').value.trim(),
    password:     document.getElementById('reg-password').value,
    agencyName:   document.getElementById('reg-agency')?.value.trim(),
    university:   document.getElementById('reg-university')?.value,
    referralCode: document.getElementById('reg-referral').value.trim(),
  };
  if (!data.name || !data.email || !data.password) { showAlert(errBox, 'Veuillez remplir tous les champs obligatoires.'); return; }
  const btn = document.getElementById('reg-btn');
  btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
  try {
    const res = await fetch('/api/auth.php?action=register', {
      method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(data)
    });
    const d = await res.json();
    if (d.success) {
      if (d.pending) {
        showSuccess('⏳', 'Compte en attente', 'Votre compte est en cours de validation. Vous serez notifié sous 24–48h.', '/index.php');
      } else {
        window.location.href = redirect;
      }
    } else {
      showAlert(errBox, d.error || 'Erreur lors de la création du compte.');
      btn.disabled = false; btn.innerHTML = 'Créer le compte';
    }
  } catch(e) {
    showAlert(errBox, 'Erreur réseau. Veuillez réessayer.');
    btn.disabled = false; btn.innerHTML = 'Créer le compte';
  }
}

// ── OTP ──
document.querySelectorAll('.otp-input').forEach((inp, i) => {
  inp.addEventListener('input', () => {
    if (inp.value && i < 3) document.getElementById('otp-' + (i+1))?.focus();
  });
  inp.addEventListener('keydown', e => {
    if (e.key === 'Backspace' && !inp.value && i > 0) document.getElementById('otp-' + (i-1))?.focus();
  });
});

async function verifyOTP() {
  const code = [0,1,2,3].map(i => document.getElementById('otp-' + i).value).join('');
  if (code.length < 4) { showToast('Entrez le code complet.', 'warning'); return; }
  const btn = document.getElementById('otp-btn'); btn.disabled = true;
  const res = await fetch('/api/auth.php?action=verify_otp', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ phone: pendingPhone, code })
  });
  const d = await res.json();
  btn.disabled = false;
  if (d.success) { window.location.href = redirect; }
  else {
    const errBox = document.getElementById('otp-error');
    showAlert(errBox, 'Code incorrect. Vérifiez le SMS reçu et réessayez.');
  }
}

async function resendOTP() {
  const res = await fetch('/api/auth.php?action=send_otp', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ phone: pendingPhone })
  });
  showToast('Code renvoyé par SMS.', 'success');
}

// ── Helpers ──
function showAlert(el, msg) {
  el.textContent = msg; el.style.display = '';
}
function showSuccess(icon, title, msg, href) {
  document.getElementById('view-auth').style.display = 'none';
  document.getElementById('view-otp').style.display  = 'none';
  document.getElementById('view-success').style.display = '';
  document.getElementById('success-icon').textContent = icon;
  document.getElementById('success-title').textContent = title;
  document.getElementById('success-msg').textContent   = msg;
  document.getElementById('success-btn').href = href;
}
function togglePwd(id, btn) {
  const inp = document.getElementById(id);
  inp.type = inp.type === 'password' ? 'text' : 'password';
  btn.querySelector('i').className = inp.type === 'text' ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
}
function showToast(msg, type='info') {
  const t = document.getElementById('kapuce-toast');
  const icons = {success:'✓',error:'✕',warning:'⚠',info:'ℹ'};
  t.className = `toast toast-${type} show`;
  t.innerHTML = `<span class="toast-icon">${icons[type]||'ℹ'}</span><span>${msg}</span>`;
  t.style.display = 'flex';
  setTimeout(()=>{t.classList.remove('show');setTimeout(()=>{t.style.display='none'},300)},3500);
}
// Enter to submit
document.getElementById('login-password')?.addEventListener('keydown', e => { if (e.key==='Enter') doLogin(); });
</script>
</body>
</html>
