<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
$pageTitle  = 'À propos – KAPUCE.G';
$metaDesc   = 'Découvrez KAPUCE.G, la première marketplace de confiance au Gabon pour l\'immobilier et les véhicules.';
$metaRobots = 'index, follow';
include __DIR__ . '/includes/header.php';
?>

<section class="hero" style="min-height:50vh">
  <div class="container">
    <div class="hero-content">
      <h1>À propos de KAPUCE.G</h1>
      <p>La première marketplace de confiance au Gabon pour l'immobilier et les véhicules.</p>
    </div>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:800px">
    <div class="card" style="padding:2.5rem;margin-bottom:2rem">
      <h2 style="margin-bottom:1.25rem">Notre mission</h2>
      <p style="line-height:1.85;color:var(--muted)">KAPUCE.G a été créé pour faciliter les transactions immobilières et automobiles au Gabon en apportant sécurité, transparence et accessibilité à tous les Gabonais. Nous croyons que chaque personne mérite d'avoir accès à un logement ou à un véhicule adapté à ses besoins, sans les contraintes de l'informel.</p>
    </div>
    <div class="grid grid-3" style="margin-bottom:2rem;gap:1.25rem">
      <div class="card" style="padding:1.75rem;text-align:center"><div style="font-size:2rem;margin-bottom:.75rem">🛡️</div><h3>Sécurité</h3><p style="font-size:.85rem;color:var(--muted)">Chaque transaction est protégée et chaque annonce vérifiée par notre équipe.</p></div>
      <div class="card" style="padding:1.75rem;text-align:center"><div style="font-size:2rem;margin-bottom:.75rem">🤝</div><h3>Confiance</h3><p style="font-size:.85rem;color:var(--muted)">Badges vérifiés, avis utilisateurs et messagerie sécurisée pour des échanges fiables.</p></div>
      <div class="card" style="padding:1.75rem;text-align:center"><div style="font-size:2rem;margin-bottom:.75rem">🎓</div><h3>Accessibilité</h3><p style="font-size:.85rem;color:var(--muted)">Plan étudiant spécial avec tarifs préférentiels pour faciliter l'accès au logement.</p></div>
    </div>
    <div class="card" style="padding:2rem;text-align:center;background:linear-gradient(135deg,#EFF6FF,#F0FDF4)">
      <h3 style="margin-bottom:1rem">Rejoignez KAPUCE.G</h3>
      <p style="color:var(--muted);margin-bottom:1.5rem">Des milliers de Gabonais nous font déjà confiance. Créez votre compte gratuitement et commencez dès aujourd'hui.</p>
      <a href="/auth.php?mode=register" class="btn btn-primary">Inscription gratuite</a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
