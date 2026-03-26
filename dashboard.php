<?php
session_start();
include 'db.php';

if(!isset($_SESSION['email'])){
    header("Location: login.php");
    exit();
}

$popup = "";
if(isset($_SESSION['message'])){
    $popup = $_SESSION['message'];
    unset($_SESSION['message']);
}

$email = $_SESSION['email'];

$stmt = $conn->prepare("SELECT plan FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$currentPlan = $data['plan'];
?>

<!DOCTYPE html>
<html>
<head>
<title>Dashboard</title>
<style>
body {
    margin: 0;
    font-family: Arial, Helvetica, sans-serif;
    background-color: #141414;
    color: white;
    text-align: center;
}

h2 { margin-top: 40px; color: #E50914; }

.plan-container {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-top: 40px;
    flex-wrap: nowrap;
    padding: 0 20px;
}

.plan-card {
    background: #1a1a1a;
    border: 1px solid #222;
    border-radius: 10px;
    flex: 1;
    max-width: 260px;
    min-width: 180px;
    padding: 1.4rem 1.2rem;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    transition: transform 0.2s, border-color 0.2s;
    position: relative;
    /* overflow:hidden intentionally removed — was trapping the modal */
    box-shadow: 0 0 10px rgba(255,0,0,0.15);
    text-align: left;
}

.plan-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: #e50914;
    opacity: 0;
    transition: opacity 0.2s;
}

.plan-card:hover { transform: translateY(-5px); border-color: #e50914; }
.plan-card:hover::before { opacity: 1; }
.plan-card.active-card { border-color: #e50914; }
.plan-card.active-card::before { opacity: 1; }

.plan-icon { font-size: 2rem; line-height: 1; }

.plan-card h3 {
    color: #e50914;
    margin: 0.3rem 0 0;
    font-size: 1.1rem;
    letter-spacing: 0.5px;
}

.plan-price {
    font-size: 2rem;
    font-weight: 800;
    color: #fff;
    margin: 0;
}

.plan-price span { font-size: 0.85rem; color: #777; font-weight: 400; }

.plan-desc {
    color: #888;
    font-size: 0.8rem;
    line-height: 1.5;
    border-top: 1px solid #222;
    padding-top: 0.65rem;
    margin: 0;
}

.plan-features {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.plan-features li {
    font-size: 0.8rem;
    color: #bbb;
    display: flex;
    align-items: center;
    gap: 6px;
}

.badge {
    position: absolute;
    top: 12px; right: 12px;
    background: #e50914;
    color: #fff;
    font-size: 0.62rem;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 20px;
    letter-spacing: 0.5px;
}

button {
    background: #e50914;
    border: none;
    padding: 10px;
    color: white;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.85rem;
    font-weight: 700;
    width: 100%;
    margin-top: auto;
    transition: background 0.2s;
}

button:hover { background: #ff1f2e; }

button:disabled {
    background: #2a2a2a;
    color: #777;
    cursor: not-allowed;
}

/* ✅ THE FIX — z-index: 9999 was the missing piece */
.modal {
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.85);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
    animation: fadeIn 0.4s ease-in-out;
}

.modal-content {
    background: #1f1f1f;
    padding: 40px;
    border-radius: 12px;
    text-align: center;
    width: 350px;
    box-shadow: 0 0 25px #e50914;
    transform: scale(0.8);
    animation: zoomIn 0.3s forwards;
    position: relative;
    z-index: 10000;
}

.modal-content h2 { color: #e50914; }
.modal-content button { margin-top: 20px; width: auto; padding: 10px 20px; }

@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes zoomIn { to { transform: scale(1); } }

/* ========== NEW EMOJI FEATURE STYLES ========== */
.pointing-emoji {
    position: fixed;
    bottom: 25px;
    left: 25px;
    font-size: 3rem;
    filter: drop-shadow(0 8px 12px rgba(0, 0, 0, 0.3));
    z-index: 1000;
    cursor: pointer;
    transition: all 0.2s ease;
    animation: gentleFloat 2s infinite ease-in-out;
    background: rgba(0, 0, 0, 0.7);
    padding: 8px 15px;
    border-radius: 60px;
    backdrop-filter: blur(8px);
    white-space: nowrap;
    font-family: 'Segoe UI Emoji', 'Apple Color Emoji', sans-serif;
    letter-spacing: 2px;
    border: 1px solid #e50914;
}

@keyframes gentleFloat {
    0% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-5px) rotate(4deg); }
    100% { transform: translateY(0px) rotate(0deg); }
}

.emoji-tooltip {
    position: fixed;
    bottom: 85px;
    left: 85px;
    background: #e50914;
    color: white;
    padding: 5px 12px;
    border-radius: 30px;
    font-size: 0.7rem;
    font-weight: 500;
    white-space: nowrap;
    opacity: 0;
    transition: opacity 0.2s;
    pointer-events: none;
    z-index: 1001;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
}

.premium-highlight {
    animation: premiumGlow 0.6s ease-in-out 2;
    box-shadow: 0 0 0 3px #e50914, 0 0 0 6px rgba(229, 9, 20, 0.3);
    transition: all 0.1s;
}

@keyframes premiumGlow {
    0% { box-shadow: 0 0 0 0px #e50914, 0 0 0 0px rgba(229, 9, 20, 0.5); }
    100% { box-shadow: 0 0 0 3px #e50914, 0 0 0 6px rgba(229, 9, 20, 0.2); }
}

@media (max-width: 780px) {
    .pointing-emoji {
        font-size: 2.2rem;
        bottom: 15px;
        left: 15px;
        padding: 5px 12px;
    }
    .emoji-tooltip {
        bottom: 70px;
        left: 70px;
    }
}
</style>
</head>
<body>

<h2>Welcome <?php echo htmlspecialchars($_SESSION['user']); ?></h2>
<p>Current Plan: <b><?php echo htmlspecialchars($currentPlan); ?></b></p>

<div class="plan-container">

  <!-- Basic -->
  <div class="plan-card <?php if($currentPlan=='Basic') echo 'active-card'; ?>" data-plan="basic">
    <div class="plan-icon">🪴</div>
    <h3>Basic</h3>
    <p class="plan-price">$50<span>/mo</span></p>
    <p class="plan-desc">Perfect for solo users getting started. All the essentials, zero fluff.</p>
    <ul class="plan-features">
      <li>📁 5 projects</li>
      <li>💾 2 GB storage</li>
      <li>📧 Email support</li>
      <li>🔒 Basic security</li>
    </ul>
    <a href="subscribe.php?plan=Basic" style="text-decoration:none; margin-top:12px;">
      <button <?php if($currentPlan=='Basic') echo 'disabled'; ?>>
        <?php echo ($currentPlan=='Basic') ? '✔ Active Plan' : 'Subscribe →'; ?>
      </button>
    </a>
  </div>

  <!-- Standard -->
  <div class="plan-card <?php if($currentPlan=='Standard') echo 'active-card'; ?>" data-plan="standard">
    <div class="badge">POPULAR</div>
    <div class="plan-icon">🚀</div>
    <h3>Standard</h3>
    <p class="plan-price">$100<span>/mo</span></p>
    <p class="plan-desc">Built for growing teams who need more power and faster support.</p>
    <ul class="plan-features">
      <li>📁 20 projects</li>
      <li>💾 20 GB storage</li>
      <li>⚡ Priority support</li>
      <li>📊 Analytics dashboard</li>
    </ul>
    <a href="subscribe.php?plan=Standard" style="text-decoration:none; margin-top:12px;">
      <button <?php if($currentPlan=='Standard') echo 'disabled'; ?>>
        <?php echo ($currentPlan=='Standard') ? '✔ Active Plan' : 'Subscribe →'; ?>
      </button>
    </a>
  </div>

  <!-- Premium -->
  <div class="plan-card <?php if($currentPlan=='Premium') echo 'active-card'; ?>" data-plan="premium" id="premiumCard">
    <div class="plan-icon">👑</div>
    <h3>Premium</h3>
    <p class="plan-price">$300<span>/mo</span></p>
    <p class="plan-desc">Unlimited power for enterprises. Dedicated everything, zero limits.</p>
    <ul class="plan-features">
      <li>♾️ Unlimited projects</li>
      <li>💾 200 GB storage</li>
      <li>🛡️ 24/7 dedicated support</li>
      <li>🤝 Custom integrations</li>
    </ul>
    <a href="subscribe.php?plan=Premium" style="text-decoration:none; margin-top:12px;">
      <button <?php if($currentPlan=='Premium') echo 'disabled'; ?>>
        <?php echo ($currentPlan=='Premium') ? '✔ Active Plan' : 'Subscribe →'; ?>
      </button>
    </a>
  </div>

</div>

<br><br>
<a href="logout.php"><button style="width:auto; padding:10px 30px;">Logout</button></a>

<!-- ✅ Modal placed directly inside <body>, outside all other containers -->
<?php if($popup != ""): ?>
<div id="premiumModal" class="modal">
  <div class="modal-content">
    <h2>🎉 Success!</h2>
    <p><?php echo htmlspecialchars($popup); ?></p>
    <button onclick="closeModal()">Continue</button>
  </div>
</div>
<?php endif; ?>

<!-- ========== EMOJI POINTER FEATURE ========== -->
<div class="pointing-emoji" id="pointerEmoji">👉👑✨</div>
<div class="emoji-tooltip" id="emojiTooltip">✨ Points to Premium ✨</div>

<script>
function closeModal(){
  document.getElementById("premiumModal").style.display = "none";
}

// ========== EMOJI POINTER FUNCTIONALITY ==========
// When hovering over ANY plan card, the emoji points to Premium plan
(function() {
    const emojiDiv = document.getElementById('pointerEmoji');
    const premiumCard = document.getElementById('premiumCard');
    const allPlanCards = document.querySelectorAll('.plan-card');
    const originalEmojiText = "👉👑✨";

    function startPointingEffect() {
        if (!premiumCard) return;
        
        // Change emoji text to point to premium
        emojiDiv.innerHTML = "👉 💎 POINTS TO PREMIUM 💎 👈";
        
        // Highlight the premium card
        premiumCard.classList.add('premium-highlight');
        
        // Calculate subtle movement towards premium card
        const premiumRect = premiumCard.getBoundingClientRect();
        const emojiRect = emojiDiv.getBoundingClientRect();
        const premiumCenterX = premiumRect.left + premiumRect.width / 2;
        const premiumCenterY = premiumRect.top + premiumRect.height / 2;
        const emojiCenterX = emojiRect.left + emojiRect.width / 2;
        const emojiCenterY = emojiRect.top + emojiRect.height / 2;
        
        let deltaX = premiumCenterX - emojiCenterX;
        let deltaY = premiumCenterY - emojiCenterY;
        
        // Limit movement to 20px max
        let moveX = Math.min(20, Math.max(-20, deltaX * 0.08));
        let moveY = Math.min(20, Math.max(-20, deltaY * 0.08));
        
        emojiDiv.style.transform = `translate(${moveX}px, ${moveY}px) scale(1.15) rotate(8deg)`;
        emojiDiv.style.filter = "drop-shadow(0 0 12px #e50914)";
        emojiDiv.style.transition = "all 0.25s cubic-bezier(0.34, 1.2, 0.64, 1)";
    }

    function endPointingEffect() {
        emojiDiv.innerHTML = originalEmojiText;
        emojiDiv.style.transform = "translate(0px, 0px) scale(1) rotate(0deg)";
        emojiDiv.style.filter = "drop-shadow(0 8px 12px rgba(0, 0, 0, 0.3))";
        
        if (premiumCard) {
            premiumCard.classList.remove('premium-highlight');
        }
        
        emojiDiv.style.removeProperty('transform');
        emojiDiv.style.removeProperty('filter');
    }

    // Attach hover events to all plan cards
    allPlanCards.forEach(card => {
        card.addEventListener('mouseenter', startPointingEffect);
        card.addEventListener('mouseleave', endPointingEffect);
    });

    // Tooltip for emoji
    const tooltipSpan = document.getElementById('emojiTooltip');
    if (emojiDiv && tooltipSpan) {
        emojiDiv.addEventListener('mouseenter', () => {
            tooltipSpan.style.opacity = '1';
        });
        emojiDiv.addEventListener('mouseleave', () => {
            tooltipSpan.style.opacity = '0';
        });
    }
})();
</script>

</body>
</html>