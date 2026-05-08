<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$sent    = false;
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name']    ?? '');
    $email   = trim($_POST['email']   ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if (!$name || !$email || !$message) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (!validateEmail($email)) {
        $error = 'Adresse email invalide.';
    } else {
        // En production : envoyer un email avec mail() ou une API SMTP
        // mail('support@kapuce.g', 'Contact: '.$subject, $message, ['From' => $email]);
        $sent = true;
    }
}

$pageTitle  = 'Contact – KAPUCE.G';
$metaDesc   = 'Contactez l\'équipe KAPUCE.G pour toute question ou assistance.';
$metaRobots = 'index, follow';
include __DIR__ . '/includes/header.php';
?>

<section class="hero" style="min-height:40vh">
  <div class="container"><div class="hero-content">
    <h1>Nous contacter</h1>
    <p>Notre équipe est disponible pour répondre à toutes vos questions.</p>
  </div></div>
</section>

<section class="section">
  <div class="container" style="max-width:700px">
    <?php if ($sent): ?>
    <div class="alert alert-success" style="margin-bottom:2rem">
      ✅ Votre message a été envoyé ! Nous vous répondrons sous 24–48h.
    </div>
    <?php else: ?>
    <?php if ($error): ?><div class="alert alert-error" style="margin-bottom:1.5rem"><?= e($error) ?></div><?php endif; ?>
    <div class="card" style="padding:2rem">
      <h2 style="margin-bottom:1.5rem;font-size:1.2rem">Formulaire de contact</h2>
      <form method="POST">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
          <div class="form-group"><label class="form-label">Nom *</label><input type="text" name="name" class="form-input" value="<?= e($_POST['name'] ?? ($user['name'] ?? '')) ?>" required></div>
          <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-input" value="<?= e($_POST['email'] ?? ($user['email'] ?? '')) ?>" required></div>
        </div>
        <div class="form-group"><label class="form-label">Sujet</label>
          <select name="subject" class="form-input">
            <option>Question générale</option>
            <option>Problème technique</option>
            <option>Signaler une annonce</option>
            <option>Partenariat</option>
            <option>Autre</option>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Message *</label><textarea name="message" class="form-input" rows="5" style="resize:vertical" required><?= e($_POST['message'] ?? '') ?></textarea></div>
        <button type="submit" class="btn btn-primary">Envoyer le message <i class="fa-solid fa-paper-plane"></i></button>
      </form>
    </div>
    <?php endif; ?>

    <div class="card" style="padding:1.75rem;margin-top:1.5rem;background:var(--bg)">
      <h3 style="margin-bottom:1rem;font-size:.95rem">Autres moyens de contact</h3>
      <div style="display:flex;flex-direction:column;gap:.75rem">
        <div><i class="fa-regular fa-envelope" style="color:var(--blue);width:20px"></i> support@kapuce.g</div>
        <div><i class="fa-brands fa-whatsapp" style="color:var(--green);width:20px"></i> WhatsApp : +241 07X XX XX XX</div>
        <div><i class="fa-solid fa-clock" style="color:var(--muted);width:20px"></i> Lundi – Vendredi : 8h – 18h (heure de Libreville)</div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
