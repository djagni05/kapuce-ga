<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
http_response_code(404);
$pageTitle  = 'Page introuvable – KAPUCE.G';
$metaRobots = 'noindex';
include __DIR__ . '/includes/header.php';
?>

<div style="min-height:70vh;display:flex;align-items:center;justify-content:center;padding:2rem">
  <div style="text-align:center;max-width:480px">
    <div style="font-size:6rem;font-weight:900;color:var(--blue);line-height:1;margin-bottom:1rem">404</div>
    <h1 style="font-size:1.5rem;margin-bottom:.75rem">Page introuvable</h1>
    <p style="color:var(--muted);margin-bottom:2rem">La page que vous cherchez n'existe pas ou a été déplacée.</p>
    <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
      <a href="/index.php" class="btn btn-primary">Retour à l'accueil</a>
      <a href="/listings.php" class="btn btn-outline">Voir les annonces</a>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
