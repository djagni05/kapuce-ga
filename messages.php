<?php
// ============================================================
// KAPUCE.G — Messagerie
// ============================================================
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireAuth();
$user = currentUser();
$db   = getDB();

// Conversations
$stmt = $db->prepare(
    'SELECT c.*,
            cp2.user_id AS other_id,
            u.name AS other_name, u.avatar AS other_avatar, u.role AS other_role,
            l.title AS listing_title,
            (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id != ? AND m.is_read = 0) AS unread
     FROM conversations c
     JOIN conversation_participants cp1 ON cp1.conversation_id = c.id AND cp1.user_id = ?
     JOIN conversation_participants cp2 ON cp2.conversation_id = c.id AND cp2.user_id != ?
     JOIN users u ON u.id = cp2.user_id
     LEFT JOIN listings l ON l.id = c.listing_id
     ORDER BY COALESCE(c.last_at, c.created_at) DESC'
);
$stmt->execute([$user['id'], $user['id'], $user['id']]);
$conversations = $stmt->fetchAll();

// Conversation active
$activeConvId = trim($_GET['conv'] ?? '');
$activeConv   = null;
$messages     = [];

if ($activeConvId) {
    // Vérifier accès
    $access = $db->prepare('SELECT 1 FROM conversation_participants WHERE conversation_id = ? AND user_id = ?');
    $access->execute([$activeConvId, $user['id']]);
    if ($access->fetch()) {
        $convStmt = $db->prepare(
            'SELECT c.*, cp2.user_id AS other_id, u.name AS other_name, u.avatar AS other_avatar, l.title AS listing_title
             FROM conversations c
             JOIN conversation_participants cp2 ON cp2.conversation_id = c.id AND cp2.user_id != ?
             JOIN users u ON u.id = cp2.user_id
             LEFT JOIN listings l ON l.id = c.listing_id
             WHERE c.id = ?'
        );
        $convStmt->execute([$user['id'], $activeConvId]);
        $activeConv = $convStmt->fetch();

        $msgStmt = $db->prepare(
            'SELECT m.*, u.name AS sender_name, u.avatar AS sender_avatar
             FROM messages m JOIN users u ON u.id = m.sender_id
             WHERE m.conversation_id = ? ORDER BY m.created_at ASC'
        );
        $msgStmt->execute([$activeConvId]);
        $messages = $msgStmt->fetchAll();

        // Marquer comme lus
        $db->prepare('UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id != ?')
           ->execute([$activeConvId, $user['id']]);
    }
}

$pageTitle  = 'Messages – KAPUCE.G';
$metaRobots = 'noindex, nofollow';

include __DIR__ . '/includes/header.php';
?>

<div class="messages-layout">
  <!-- ── Liste conversations ── -->
  <div class="conv-list" id="conv-list">
    <div class="conv-list-header" style="padding:1.25rem;border-bottom:1px solid var(--border)">
      <h3 style="font-size:1rem;font-weight:700">Messages</h3>
    </div>
    <?php if (empty($conversations)): ?>
      <div style="padding:2rem;text-align:center;color:var(--muted)">
        <i class="fa-regular fa-comment-dots" style="font-size:2rem;margin-bottom:.75rem;display:block"></i>
        <p style="font-size:.88rem">Aucune conversation</p>
      </div>
    <?php else: ?>
      <?php foreach ($conversations as $conv): ?>
      <a href="/messages.php?conv=<?= e($conv['id']) ?>" class="conv-item <?= $activeConvId === $conv['id'] ? 'active' : '' ?>" style="display:flex;gap:.85rem;padding:1rem 1.25rem;border-bottom:1px solid var(--border);text-decoration:none;color:inherit;transition:background var(--t);<?= $conv['unread'] ? 'background:var(--blue-xl)' : '' ?>">
        <?php if ($conv['other_avatar']): ?>
          <img src="<?= e($conv['other_avatar']) ?>" style="width:44px;height:44px;border-radius:50%;object-fit:cover;flex-shrink:0" alt="">
        <?php else: ?>
          <div style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--blue),var(--green));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0"><?= e(mb_substr($conv['other_name'], 0, 1)) ?></div>
        <?php endif; ?>
        <div style="min-width:0;flex:1">
          <div style="display:flex;align-items:center;justify-content:space-between">
            <strong style="font-size:.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:140px"><?= e($conv['other_name']) ?></strong>
            <?php if ($conv['unread']): ?><span class="badge badge-blue" style="flex-shrink:0"><?= $conv['unread'] ?></span><?php endif; ?>
          </div>
          <?php if ($conv['listing_title']): ?><p style="font-size:.73rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($conv['listing_title']) ?></p><?php endif; ?>
          <?php if ($conv['last_message']): ?><p style="font-size:.78rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($conv['last_message']) ?></p><?php endif; ?>
        </div>
      </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- ── Zone conversation ── -->
  <div class="conv-main" id="conv-main">
    <?php if ($activeConv): ?>
      <!-- Header conversation -->
      <div class="conv-header" style="display:flex;align-items:center;gap:1rem;padding:1rem 1.5rem;border-bottom:1px solid var(--border);background:var(--card)">
        <a href="/messages.php" class="btn btn-ghost btn-sm" style="display:none" id="back-btn"><i class="fa-solid fa-arrow-left"></i></a>
        <?php if ($activeConv['other_avatar']): ?>
          <img src="<?= e($activeConv['other_avatar']) ?>" style="width:40px;height:40px;border-radius:50%;object-fit:cover" alt="">
        <?php else: ?>
          <div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--blue),var(--green));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700"><?= e(mb_substr($activeConv['other_name'], 0, 1)) ?></div>
        <?php endif; ?>
        <div>
          <strong style="display:block;font-size:.92rem"><?= e($activeConv['other_name']) ?></strong>
          <?php if ($activeConv['listing_title']): ?><span style="font-size:.78rem;color:var(--muted)"><?= e($activeConv['listing_title']) ?></span><?php endif; ?>
        </div>
      </div>

      <!-- Messages -->
      <div class="msg-list" id="msg-list" style="flex:1;overflow-y:auto;padding:1.25rem;display:flex;flex-direction:column;gap:.75rem">
        <?php foreach ($messages as $msg): ?>
        <?php $isMe = $msg['sender_id'] === $user['id']; ?>
        <div style="display:flex;<?= $isMe ? 'justify-content:flex-end' : '' ?>">
          <?php if (!$isMe): ?>
            <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--blue),var(--green));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.75rem;flex-shrink:0;margin-right:.6rem;align-self:flex-end"><?= e(mb_substr($msg['sender_name'], 0, 1)) ?></div>
          <?php endif; ?>
          <div style="max-width:75%">
            <div style="padding:.65rem .9rem;border-radius:<?= $isMe ? '16px 16px 4px 16px' : '16px 16px 16px 4px' ?>;
              background:<?= $isMe ? 'var(--blue)' : 'var(--card)' ?>;
              color:<?= $isMe ? '#fff' : 'var(--dark)' ?>;
              border:<?= $isMe ? 'none' : '1px solid var(--border)' ?>;
              font-size:.88rem;line-height:1.5;word-break:break-word">
              <?= e($msg['content']) ?>
              <?php if ($msg['filtered']): ?><div style="font-size:.7rem;opacity:.7;margin-top:.25rem">⚠️ Message modifié</div><?php endif; ?>
            </div>
            <div style="font-size:.68rem;color:var(--muted);margin-top:.25rem;<?= $isMe ? 'text-align:right' : '' ?>"><?= timeAgo((int)$msg['created_at']) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
        <div id="msg-anchor"></div>
      </div>

      <!-- Barre saisie -->
      <div class="msg-input-bar" style="padding:1rem 1.5rem;border-top:1px solid var(--border);background:var(--card)">
        <div id="filter-warning" style="display:none;background:#FEF3C7;border:1px solid #FBBF24;border-radius:8px;padding:.6rem .9rem;font-size:.8rem;margin-bottom:.75rem;color:#92400E"></div>
        <div style="display:flex;gap:.75rem;align-items:flex-end">
          <textarea id="msg-input" class="form-input" rows="1" placeholder="Écrivez votre message…" style="resize:none;flex:1;line-height:1.5;padding:.7rem .9rem;max-height:120px;overflow-y:auto"></textarea>
          <button onclick="sendMessage()" class="btn btn-primary" id="send-btn" style="flex-shrink:0;height:42px;width:42px;padding:0;display:flex;align-items:center;justify-content:center;border-radius:50%">
            <i class="fa-solid fa-paper-plane"></i>
          </button>
        </div>
        <p style="font-size:.72rem;color:var(--muted);margin-top:.4rem">⚠️ Ne partagez pas vos coordonnées dans les messages — sécurisez votre transaction via KAPUCE.G.</p>
      </div>
    <?php else: ?>
      <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;color:var(--muted)">
        <i class="fa-regular fa-comment-dots" style="font-size:3rem;margin-bottom:1rem"></i>
        <p>Sélectionnez une conversation</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php
$extraScripts = '<script>
const convId = ' . json_encode($activeConvId) . ';
const myId   = ' . json_encode($user['id']) . ';

// Scroll to bottom
const anchor = document.getElementById("msg-anchor");
anchor?.scrollIntoView();

// Auto-resize textarea
const textarea = document.getElementById("msg-input");
textarea?.addEventListener("input", function() {
  this.style.height = "auto";
  this.style.height = Math.min(this.scrollHeight, 120) + "px";
});
textarea?.addEventListener("keydown", e => {
  if (e.key === "Enter" && !e.shiftKey) { e.preventDefault(); sendMessage(); }
});

async function sendMessage() {
  if (!convId) return;
  const content = textarea.value.trim();
  if (!content) return;
  const btn = document.getElementById("send-btn"); btn.disabled = true;
  const res = await fetch("/api/messages.php?action=send", {
    method:"POST", headers:{"Content-Type":"application/json"},
    body: JSON.stringify({ conv_id: convId, content })
  });
  const d = await res.json();
  btn.disabled = false;
  if (d.success) {
    textarea.value = ""; textarea.style.height = "auto";
    if (d.warning) {
      const w = document.getElementById("filter-warning");
      w.textContent = d.warning; w.style.display = "";
      setTimeout(()=>{ w.style.display="none"; }, 6000);
    }
    // Ajouter le message à la liste sans recharger
    const list = document.getElementById("msg-list");
    const div  = document.createElement("div");
    div.style.display="flex"; div.style.justifyContent="flex-end";
    div.innerHTML = `<div style="max-width:75%"><div style="padding:.65rem .9rem;border-radius:16px 16px 4px 16px;background:var(--blue);color:#fff;font-size:.88rem;line-height:1.5;word-break:break-word">${content.replace(/</g,"&lt;")}</div><div style="font-size:.68rem;color:var(--muted);margin-top:.25rem;text-align:right">À l\'instant</div></div>`;
    document.getElementById("msg-anchor").before(div);
    document.getElementById("msg-anchor").scrollIntoView({behavior:"smooth"});
  } else showToast(d.error || "Erreur envoi.", "error");
}

// Mobile : afficher le bouton retour si nécessaire
if (window.innerWidth < 768 && convId) {
  document.getElementById("back-btn").style.display="";
}

// Polling léger (toutes les 10s) pour nouveaux messages
if (convId) {
  setInterval(async () => {
    const res  = await fetch("/api/messages.php?action=messages&conv_id=" + encodeURIComponent(convId));
    const data = await res.json();
    if (!data.success) return;
    const list = document.getElementById("msg-list");
    const serverCount = data.messages.length;
    const domCount    = list.querySelectorAll("[data-msg]").length;
    // Simple : recharger si nouveaux messages (après que l\'autre envoie)
    // TODO : synchroniser proprement avec timestamp
  }, 10000);
}
</script>';

include __DIR__ . '/includes/footer.php';
?>
