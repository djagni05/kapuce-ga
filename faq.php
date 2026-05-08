<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
$pageTitle  = 'FAQ – Questions fréquentes – KAPUCE.G';
$metaDesc   = 'Trouvez les réponses aux questions les plus fréquentes sur KAPUCE.G.';
$metaRobots = 'index, follow';

$faqs = [
  ['q' => 'Comment créer un compte ?', 'a' => 'Cliquez sur "Inscription gratuite" en haut de la page. Choisissez votre profil (locataire, propriétaire, agence ou étudiant) et remplissez le formulaire. L\'inscription est rapide et gratuite.'],
  ['q' => 'Pourquoi mon compte est en attente de validation ?', 'a' => 'Pour les comptes propriétaire, agence et étudiant, une validation manuelle par notre équipe est requise pour garantir la sécurité de la plateforme. Le délai est de 24 à 48 heures.'],
  ['q' => 'Comment publier une annonce ?', 'a' => 'Une fois connecté avec un compte propriétaire ou agence, cliquez sur "Publier" dans la barre de navigation. Remplissez les informations de votre bien et ajoutez des photos.'],
  ['q' => 'Le plan étudiant, c\'est quoi ?', 'a' => 'Le plan étudiant offre des commissions réduites de 50% sur les transactions. Il est réservé aux étudiants inscrits dans une université gabonaise reconnue.'],
  ['q' => 'Comment contacter un propriétaire ?', 'a' => 'Sur la page d\'une annonce, cliquez sur "Contacter le propriétaire". Une conversation sécurisée s\'ouvre dans notre système de messagerie interne.'],
  ['q' => 'Pourquoi mes coordonnées sont masquées dans les messages ?', 'a' => 'Pour votre sécurité, notre filtre anti-fraude empêche le partage de numéros de téléphone, emails et liens dans les messages. Finalisez votre transaction via KAPUCE.G avant d\'échanger vos coordonnées.'],
  ['q' => 'Qu\'est-ce que le badge vérifié ?', 'a' => 'Le badge vérifié est accordé après vérification de votre identité par notre équipe. Il renforce la confiance des autres utilisateurs. Prix : 10 000 FCFA.'],
  ['q' => 'Comment sponsoriser mon annonce ?', 'a' => 'Depuis votre tableau de bord, dans "Mes annonces", cliquez sur sponsoriser. Choisissez la durée (3, 7 ou 14 jours). Votre annonce apparaîtra en tête des résultats.'],
  ['q' => 'Les paiements sont-ils sécurisés ?', 'a' => 'Oui. KAPUCE.G utilise un système de séquestre (escrow) pour protéger les transactions. Les fonds ne sont libérés qu\'après confirmation de la transaction par les deux parties.'],
];
include __DIR__ . '/includes/header.php';
?>

<section class="hero" style="min-height:40vh">
  <div class="container"><div class="hero-content">
    <h1>Questions fréquentes</h1>
    <p>Tout ce que vous devez savoir sur KAPUCE.G</p>
  </div></div>
</section>

<section class="section">
  <div class="container" style="max-width:760px">
    <?php foreach ($faqs as $i => $faq): ?>
    <div class="card" style="padding:0;margin-bottom:.75rem;overflow:hidden">
      <button onclick="toggleFaq(<?= $i ?>)" style="width:100%;text-align:left;padding:1.25rem 1.5rem;background:none;border:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:1rem;font-size:.95rem;font-weight:600;color:var(--dark)">
        <?= e($faq['q']) ?>
        <i class="fa-solid fa-chevron-down" id="faq-icon-<?= $i ?>" style="flex-shrink:0;transition:transform .2s;color:var(--muted)"></i>
      </button>
      <div id="faq-body-<?= $i ?>" style="display:none;padding:.25rem 1.5rem 1.25rem;color:var(--muted);font-size:.9rem;line-height:1.7">
        <?= e($faq['a']) ?>
      </div>
    </div>
    <?php endforeach; ?>

    <div class="card" style="padding:1.75rem;margin-top:2rem;text-align:center;background:var(--bg)">
      <p style="color:var(--muted);margin-bottom:1rem">Vous n'avez pas trouvé votre réponse ?</p>
      <a href="/contact.php" class="btn btn-primary">Nous contacter</a>
    </div>
  </div>
</section>

<?php
$extraScripts = '<script>
function toggleFaq(i) {
  const body = document.getElementById("faq-body-"+i);
  const icon = document.getElementById("faq-icon-"+i);
  const open = body.style.display !== "none";
  body.style.display = open ? "none" : "";
  icon.style.transform = open ? "" : "rotate(180deg)";
}
</script>';
include __DIR__ . '/includes/footer.php';
?>
