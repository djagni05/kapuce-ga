<?php
// ============================================================
// KAPUCE.G — Script d'initialisation (à supprimer après usage)
// Accès : http://votre-domaine.com/setup.php
// ============================================================

// Bloquer l'accès si la DB est déjà initialisée
define('SETUP_KEY', 'kapuce-setup-2026');
if (isset($_GET['key']) && $_GET['key'] !== SETUP_KEY) {
    http_response_code(403);
    die('Accès refusé.');
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';

$errors  = [];
$success = [];
$step    = $_POST['step'] ?? 'check';

// ── Étape 1 : vérification config ────────────────────────────
function checkConfig(): array {
    $checks = [];
    $checks[] = ['label' => 'PHP version ≥ 8.1', 'ok' => version_compare(PHP_VERSION, '8.1.0', '>='), 'val' => PHP_VERSION];
    $checks[] = ['label' => 'Extension PDO',       'ok' => extension_loaded('pdo'),       'val' => ''];
    $checks[] = ['label' => 'Extension pdo_mysql',  'ok' => extension_loaded('pdo_mysql'),  'val' => ''];
    $checks[] = ['label' => 'Extension GD',         'ok' => extension_loaded('gd'),         'val' => ''];
    $checks[] = ['label' => 'Extension fileinfo',   'ok' => extension_loaded('fileinfo'),   'val' => ''];
    $checks[] = ['label' => 'Extension mbstring',   'ok' => extension_loaded('mbstring'),   'val' => ''];
    $checks[] = ['label' => 'Dossier uploads/',     'ok' => is_dir(__DIR__ . '/uploads') && is_writable(__DIR__ . '/uploads'), 'val' => ''];
    return $checks;
}

// ── Étape 2 : test connexion DB ───────────────────────────────
function testDB(): array {
    try {
        $db = getDB();
        $db->query('SELECT 1');
        return ['ok' => true, 'msg' => 'Connexion à ' . DB_NAME . ' réussie.'];
    } catch (PDOException $e) {
        return ['ok' => false, 'msg' => $e->getMessage()];
    }
}

// ── Étape 3 : import schéma ───────────────────────────────────
function importSchema(): array {
    $sql = file_get_contents(__DIR__ . '/sql/schema.sql');
    if (!$sql) return ['ok' => false, 'msg' => 'Fichier sql/schema.sql introuvable.'];

    try {
        $db = getDB();
        // Exécuter chaque statement séparément
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            fn($s) => $s !== '' && !preg_match('/^--/', $s)
        );
        $count = 0;
        foreach ($statements as $stmt) {
            if (trim($stmt)) {
                $db->exec($stmt);
                $count++;
            }
        }
        return ['ok' => true, 'msg' => "$count statements exécutés."];
    } catch (PDOException $e) {
        return ['ok' => false, 'msg' => $e->getMessage()];
    }
}

// ── Étape 4 : créer compte admin ─────────────────────────────
function createAdmin(string $name, string $email, string $password): array {
    if (strlen($password) < 8) {
        return ['ok' => false, 'msg' => 'Mot de passe trop court (min 8 caractères).'];
    }
    try {
        $db   = getDB();
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $id   = 'admin-' . bin2hex(random_bytes(8));
        $ref  = 'KAPUCE-ADM-' . strtoupper(bin2hex(random_bytes(4)));
        $now  = (int)(microtime(true) * 1000);

        $existing = $db->prepare('SELECT id FROM users WHERE email = ?');
        $existing->execute([$email]);
        if ($existing->fetch()) {
            // Mettre à jour si existe déjà
            $stmt = $db->prepare('UPDATE users SET name=?, password=?, role="admin", active=1, status="active" WHERE email=?');
            $stmt->execute([$name, $hash, $email]);
            return ['ok' => true, 'msg' => "Compte admin mis à jour pour $email."];
        }

        $stmt = $db->prepare('
            INSERT INTO users (id, name, email, password, role, active, status, referral_code, created_at)
            VALUES (?, ?, ?, ?, "admin", 1, "active", ?, ?)
        ');
        $stmt->execute([$id, $name, $email, $hash, $ref, $now]);
        return ['ok' => true, 'msg' => "Compte admin créé : $email"];
    } catch (PDOException $e) {
        return ['ok' => false, 'msg' => $e->getMessage()];
    }
}

// ── Créer dossiers uploads ────────────────────────────────────
function createDirs(): array {
    $dirs = [
        __DIR__ . '/uploads',
        __DIR__ . '/uploads/listings',
        __DIR__ . '/uploads/avatars',
    ];
    $msgs = [];
    foreach ($dirs as $d) {
        if (!is_dir($d)) {
            if (mkdir($d, 0755, true)) {
                $msgs[] = "Créé : $d";
            } else {
                return ['ok' => false, 'msg' => "Impossible de créer : $d"];
            }
        } else {
            $msgs[] = "Existe : $d";
        }
    }
    // Créer .htaccess dans uploads pour bloquer l'exécution PHP
    $htaccess = __DIR__ . '/uploads/.htaccess';
    if (!file_exists($htaccess)) {
        file_put_contents($htaccess, "php_flag engine off\nOptions -ExecCGI\n");
    }
    return ['ok' => true, 'msg' => implode('<br>', $msgs)];
}

// ── Traitement du formulaire ──────────────────────────────────
$results = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $results['dirs']   = createDirs();
    $results['db']     = testDB();
    $results['schema'] = ['ok' => false, 'msg' => 'Non exécuté'];

    if ($results['db']['ok']) {
        $results['schema'] = importSchema();
    }

    if ($results['schema']['ok'] && !empty($_POST['admin_email']) && !empty($_POST['admin_password'])) {
        $results['admin'] = createAdmin(
            trim($_POST['admin_name'] ?? 'Administrateur'),
            trim($_POST['admin_email']),
            $_POST['admin_password']
        );
    }
}

$configChecks = checkConfig();
$dbTest       = testDB();

function badge(bool $ok): string {
    return $ok
        ? '<span style="color:#16a34a;font-weight:700">✓ OK</span>'
        : '<span style="color:#dc2626;font-weight:700">✕ ERREUR</span>';
}
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>KAPUCE.G — Installation</title>
<style>
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:system-ui,sans-serif;background:#f1f5f9;min-height:100vh;padding:2rem}
  .wrap{max-width:700px;margin:0 auto}
  h1{font-size:1.75rem;font-weight:900;color:#1e3a5f;margin-bottom:.25rem}
  .sub{color:#64748b;margin-bottom:2rem;font-size:.95rem}
  .card{background:#fff;border-radius:12px;padding:1.75rem;margin-bottom:1.5rem;box-shadow:0 1px 3px rgba(0,0,0,.08)}
  h2{font-size:1.1rem;font-weight:700;margin-bottom:1rem;color:#1e3a5f}
  table{width:100%;border-collapse:collapse;font-size:.9rem}
  td{padding:.5rem .75rem;border-bottom:1px solid #f1f5f9}
  td:first-child{color:#334155;width:55%}
  .alert{padding:.85rem 1.1rem;border-radius:8px;font-size:.9rem;margin-bottom:.75rem}
  .alert-ok{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
  .alert-err{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
  label{display:block;font-size:.85rem;font-weight:600;color:#334155;margin-bottom:.35rem}
  input[type=text],input[type=email],input[type=password]{width:100%;padding:.65rem .9rem;border:1px solid #cbd5e1;border-radius:8px;font-size:.9rem;margin-bottom:1rem}
  input:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.15)}
  .btn{background:#2563eb;color:#fff;border:none;padding:.8rem 1.75rem;border-radius:8px;font-size:.95rem;font-weight:700;cursor:pointer;width:100%;margin-top:.5rem}
  .btn:hover{background:#1d4ed8}
  .warn{background:#fef3c7;border:1px solid #fde68a;color:#92400e;padding:1rem 1.25rem;border-radius:8px;font-size:.85rem;margin-top:1.5rem}
</style>
</head>
<body>
<div class="wrap">
  <h1>KAPUCE.G — Installation</h1>
  <p class="sub">Configurez la base de données et le compte administrateur.</p>

  <!-- Vérifications système -->
  <div class="card">
    <h2>Vérifications système</h2>
    <table>
      <?php foreach ($configChecks as $c): ?>
      <tr>
        <td><?= htmlspecialchars($c['label']) ?></td>
        <td><?= badge($c['ok']) ?><?= $c['val'] ? ' — ' . htmlspecialchars($c['val']) : '' ?></td>
      </tr>
      <?php endforeach; ?>
      <tr>
        <td>Connexion MySQL (<?= DB_HOST ?>/<?= DB_NAME ?>)</td>
        <td><?= badge($dbTest['ok']) ?> — <?= htmlspecialchars($dbTest['msg']) ?></td>
      </tr>
    </table>
  </div>

  <!-- Résultats si formulaire soumis -->
  <?php if (!empty($results)): ?>
  <div class="card">
    <h2>Résultats de l'installation</h2>
    <?php foreach ($results as $key => $r): ?>
    <div class="alert <?= $r['ok'] ? 'alert-ok' : 'alert-err' ?>">
      <strong><?= htmlspecialchars(ucfirst($key)) ?> :</strong> <?= $r['msg'] ?>
    </div>
    <?php endforeach; ?>
    <?php if (isset($results['admin']) && $results['admin']['ok']): ?>
    <div class="alert alert-ok" style="margin-top:.5rem">
      <strong>Installation terminée !</strong><br>
      Connectez-vous avec l'email et le mot de passe choisis.<br>
      <strong style="color:#991b1b">⚠ Supprimez ce fichier setup.php du serveur maintenant.</strong>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- Formulaire d'installation -->
  <div class="card">
    <h2>Initialiser la base de données & compte admin</h2>
    <form method="POST">
      <label>Nom de l'administrateur</label>
      <input type="text" name="admin_name" value="Administrateur" required>

      <label>Email administrateur</label>
      <input type="email" name="admin_email" placeholder="admin@kapuce.g" required>

      <label>Mot de passe administrateur (min 8 caractères)</label>
      <input type="password" name="admin_password" placeholder="Choisissez un mot de passe fort" required minlength="8">

      <button type="submit" class="btn">Lancer l'installation</button>
    </form>
  </div>

  <div class="warn">
    <strong>⚠ Sécurité :</strong> Supprimez <code>setup.php</code> immédiatement après installation.
    Ce fichier ne doit pas rester accessible sur le serveur en production.
  </div>
</div>
</body>
</html>
