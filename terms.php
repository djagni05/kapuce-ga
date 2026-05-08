<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
$pageTitle  = 'CGU & Confidentialité – KAPUCE.G';
$metaDesc   = 'Conditions générales d\'utilisation et politique de confidentialité de KAPUCE.G.';
$metaRobots = 'index, follow';
include __DIR__ . '/includes/header.php';
?>

<section class="hero" style="min-height:35vh">
  <div class="container"><div class="hero-content">
    <h1>CGU & Confidentialité</h1>
    <p>Dernière mise à jour : janvier 2026</p>
  </div></div>
</section>

<section class="section">
  <div class="container" style="max-width:800px">
    <div class="card" style="padding:2.5rem">
      <h2>Conditions Générales d'Utilisation</h2>
      <h3 style="margin:1.5rem 0 .75rem;font-size:1rem">1. Objet</h3>
      <p style="color:var(--muted);line-height:1.8;margin-bottom:1rem">KAPUCE.G est une plateforme de mise en relation entre propriétaires/vendeurs et locataires/acheteurs au Gabon. L'utilisation de la plateforme implique l'acceptation des présentes conditions.</p>
      <h3 style="margin:1.5rem 0 .75rem;font-size:1rem">2. Inscription</h3>
      <p style="color:var(--muted);line-height:1.8;margin-bottom:1rem">L'inscription est gratuite. Certains rôles (propriétaire, agence, étudiant) nécessitent une validation par notre équipe. Vous vous engagez à fournir des informations exactes et à maintenir la confidentialité de votre compte.</p>
      <h3 style="margin:1.5rem 0 .75rem;font-size:1rem">3. Annonces</h3>
      <p style="color:var(--muted);line-height:1.8;margin-bottom:1rem">Les propriétaires et agences s'engagent à publier des annonces véridiques. KAPUCE.G se réserve le droit de supprimer toute annonce frauduleuse ou non conforme aux standards de la plateforme.</p>
      <h3 style="margin:1.5rem 0 .75rem;font-size:1rem">4. Messagerie</h3>
      <p style="color:var(--muted);line-height:1.8;margin-bottom:1rem">La messagerie est sécurisée et filtrée pour prévenir le partage de coordonnées personnelles avant finalisation d'une transaction. Ce filtre protège les deux parties contre la fraude.</p>
      <h3 style="margin:1.5rem 0 .75rem;font-size:1rem">5. Commissions</h3>
      <p style="color:var(--muted);line-height:1.8;margin-bottom:1rem">Des commissions peuvent s'appliquer sur les transactions selon la configuration de la plateforme. Le taux est affiché clairement avant toute transaction.</p>

      <hr style="border-color:var(--border);margin:2rem 0" id="privacy">

      <h2>Politique de Confidentialité</h2>
      <h3 style="margin:1.5rem 0 .75rem;font-size:1rem">Données collectées</h3>
      <p style="color:var(--muted);line-height:1.8;margin-bottom:1rem">Nous collectons : nom, email, numéro de téléphone (chiffré), informations de profil et données d'utilisation. Les numéros de téléphone sont stockés sous forme chiffrée et ne sont visibles que par les utilisateurs autorisés.</p>
      <h3 style="margin:1.5rem 0 .75rem;font-size:1rem">Utilisation des données</h3>
      <p style="color:var(--muted);line-height:1.8;margin-bottom:1rem">Vos données sont utilisées uniquement pour le fonctionnement de la plateforme (authentification, messagerie, annonces). Nous ne vendons pas vos données à des tiers.</p>
      <h3 style="margin:1.5rem 0 .75rem;font-size:1rem">Vos droits</h3>
      <p style="color:var(--muted);line-height:1.8">Vous pouvez demander la suppression de votre compte et de vos données à tout moment via <a href="/contact.php" style="color:var(--blue)">notre formulaire de contact</a>.</p>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
