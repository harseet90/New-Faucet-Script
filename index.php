<?php 
session_start();
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Faucet</title>
    <script src="https://js.hcaptcha.com/1/api.js" async defer></script>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-indigo-50 to-indigo-100 min-h-screen flex items-center justify-center font-sans">

    <div class="bg-white shadow-2xl rounded-2xl p-8 w-full max-w-md border border-gray-100">
        
        <?php if (isset($_SESSION['user_email'])): ?>
            <div class="text-center mb-6">
                <h1 class="text-2xl font-bold text-indigo-700">Welcome 👋</h1>
                <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
            </div>

            <div id="user-status-loading" class="text-center text-gray-500 text-sm mb-4">
                <p>Loading your status...</p>
            </div>
            
            <div id="user-status-display" class="hidden mb-4 grid grid-cols-2 gap-2 text-center">
                <div class="bg-gray-100 p-2 rounded-lg">
                    <span class="block text-xs text-gray-500">Claims Left</span>
                    <span id="claims-left" class="text-lg font-bold text-indigo-700">--/--</span>
                </div>
                <div class="bg-gray-100 p-2 rounded-lg">
                    <span class="block text-xs text-gray-500">Cooldown</span>
                    <span id="cooldown-timer" class="text-lg font-bold text-indigo-700">--:--</span>
                </div>
            </div>

            <div class="text-center mb-6 bg-indigo-50 p-4 rounded-xl">
                <p class="text-gray-800 font-medium">
                    💰 Reward: 
                    <span class="text-indigo-600 font-bold">
                        <?php echo REWARD_AMOUNT . ' ' . REWARD_CURRENCY; ?>
                    </span>
                </p>
            </div>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-50 border-l-4 border-red-400 text-red-700 p-3 rounded mb-4">
                    <?php 
                        echo htmlspecialchars($_SESSION['error']); 
                        unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <form action="step2_timer.php" method="POST" id="claim-form" class="space-y-5 hidden">
                <div class="flex justify-center">
                    <div class="h-captcha" data-sitekey="<?php echo HCAPTCHA_SITE_KEY; ?>"></div>
                </div>
                <button type="submit" id="claim-button"
                    class="w-full py-2.5 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-700 transition">
                    ✅ Solve Captcha & Continue
                </button>
            </form>
            
            <div id="cooldown-display" class="hidden text-center">
                <p class="text-lg font-semibold text-gray-700">Please wait...</p>
                <p id="main-cooldown-timer" class="text-4xl font-bold text-indigo-600 my-4">00:00</p>
                <p class="text-sm text-gray-500">Your next claim will be ready soon.</p>
            </div>

            <div class="text-center mt-6">
                <a href="logout.php" class="text-gray-500 hover:text-indigo-600 text-sm transition">
                    🚪 Logout
                </a>
            </div>

        <?php else: ?>
            <div class="text-center mb-6">
                <h1 class="text-2xl font-bold text-indigo-700">Login to Faucet</h1>
                <p class="text-gray-600 mt-1">
                    Please enter your <strong>aoyco.in</strong> email to start.
                </p>
            </div>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-50 border-l-4 border-red-400 text-red-700 p-3 rounded mb-4">
                    <?php 
                        echo htmlspecialchars($_SESSION['error']); 
                        unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="space-y-5">
                <div>
                    <label for="email" class="block text-gray-700 font-medium mb-1">Your Email:</label>
                    <input type="email" id="email" name="email" required
                        class="w-full border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>
                <button type="submit"
                    class="w-full py-2.5 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-700 transition">
                    🚀 Login
                </button>
            </form>
        <?php endif; ?>

        <?php include 'claims_history.php'; ?>
    </div>

<script>
    // --- (Utility Function) Convert time to "ago" format ---
    function timeAgo(dateString) {
        const date = new Date(dateString);
        const diff = (new Date() - date) / 1000; // seconds
        if (diff < 60) return Math.floor(diff) + 's ago';
        if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
        if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
        return date.toLocaleDateString();
    }

    // --- (Utility Function) Mask email for privacy ---
    function maskEmail(email) {
        if (!email) return 'Unknown';
        const parts = email.split('@');
        const name = parts[0].substring(0, 4);
        return `${name}***@${parts[1] || '...'}`;
    }

    // --- (Function) Cooldown Timer ---
    let countdownInterval;
    
    function startCooldownTimer(seconds) {
        // Get all required elements
        const timerEl = document.getElementById('cooldown-timer');
        const mainTimerEl = document.getElementById('main-cooldown-timer');
        const claimForm = document.getElementById('claim-form');
        const cooldownDisplay = document.getElementById('cooldown-display');
        
        let remaining = seconds;
        
        if (countdownInterval) clearInterval(countdownInterval);

        function updateTimer() {
            if (remaining <= 0) {
                clearInterval(countdownInterval);
                // When timer ends: hide cooldown box, show captcha form
                timerEl.textContent = 'Ready!';
                cooldownDisplay.classList.add('hidden');
                claimForm.classList.remove('hidden');
                return;
            }
            
            let mins = Math.floor(remaining / 60);
            let secs = remaining % 60;
            let timeString = `${mins}:${secs < 10 ? '0' : ''}${secs}`;
            
            // Update both timer displays
            timerEl.textContent = timeString;
            mainTimerEl.textContent = timeString;
            remaining--;
        }
        
        // (Initial state) Hide captcha form, show main cooldown display
        claimForm.classList.add('hidden');
        cooldownDisplay.classList.remove('hidden');

        // Call immediately and then every second
        updateTimer();
        countdownInterval = setInterval(updateTimer, 1000);
    }
    // --- (End Cooldown Function) ---


    // --- (Function) Fetch User Status from API ---
    async function fetchUserStatus() {
        const loadingEl = document.getElementById('user-status-loading');
        const displayEl = document.getElementById('user-status-display');
        const claimsLeftEl = document.getElementById('claims-left');
        const cooldownTimerEl = document.getElementById('cooldown-timer');
        const claimForm = document.getElementById('claim-form');
        const cooldownDisplay = document.getElementById('cooldown-display');
        
        // Get API URL from PHP (set only if logged in)
        const apiUrl = "<?php 
            if (isset($_SESSION['user_email'])) {
                echo API_URL_USER_STATUS . '?api_key=' . urlencode(API_KEY) . '&user_email=' . urlencode($_SESSION['user_email']);
            } else { echo ''; }
        ?>";
        
        if (!apiUrl) return; // Exit if not logged in

        try {
            const response = await fetch(apiUrl);
            const data = await response.json();
            
            if (data.status !== 'ok') { throw new Error(data.message || 'Failed to load status'); }
            
            const status = data.user_status;
            const rules = data.faucet_rules;

            // Update UI (Claims Left)
            claimsLeftEl.textContent = `${status.claims_remaining}/${rules.daily_claim_limit}`;
            
            if (status.time_left > 0) {
                // User is on cooldown -> Start the timer
                startCooldownTimer(status.time_left);

            } else if (status.claims_remaining <= 0 && rules.daily_claim_limit > 0) {
                // Out of claims
                cooldownTimerEl.textContent = 'Done';
                cooldownDisplay.classList.remove('hidden'); // Show cooldown box
                document.getElementById('main-cooldown-timer').textContent = "Limit Reached";
                document.getElementById('main-cooldown-timer').previousElementSibling.textContent = "You have reached your daily limit.";
                claimForm.classList.add('hidden'); // Hide form

            } else {
                // Ready to claim
                cooldownTimerEl.textContent = 'Ready!';
                cooldownDisplay.classList.add('hidden'); // Hide cooldown box
                claimForm.classList.remove('hidden'); // Show form
            }
            
            // Show status box
            loadingEl.style.display = 'none';
            displayEl.classList.remove('hidden');

        } catch (error) {
            console.error("Fetch user status error:", error);
            loadingEl.textContent = 'Error loading status.';
        }
    }
    // --- (End Fetch Status Function) ---


    // --- (Function) Fetch Recent Claims History ---
    async function fetchRecentClaims() {
        const apiUrl = "<?php echo API_URL_RECENT_CLAIMS . '?api_key=' . urlencode(API_KEY); ?>";
        const container = document.getElementById('claims-list-container');
        if (!container) return; // Exit if history box isn't on the page
        
        try {
            const response = await fetch(apiUrl);
            if (!response.ok) throw new Error('API response error');
            const data = await response.json();

            if (data.status === 'ok' && data.claims.length > 0) {
                let html = '';
                data.claims.forEach(claim => {
                    let amount = parseFloat(claim.amount).toString(); // Trim trailing zeros
                    html += `
                    <div class="bg-gray-50 p-3 rounded-lg flex justify-between items-center text-sm">
                        <div>
                            <span class="font-medium text-indigo-700">${maskEmail(claim.user ? claim.user.email : null)}</span>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <span class="font-bold text-green-600">+${amount} ${claim.currency_symbol}</span>
                            <span class="block text-gray-500 text-xs">${timeAgo(claim.created_at)}</span>
                        </div>
                    </div>
                    `;
                });
                container.innerHTML = html;
            } else if (data.status === 'ok') {
                const loadingEl = document.getElementById('claims-loading');
                if (loadingEl) loadingEl.textContent = 'No claims yet.';
            } else {
                const loadingEl = document.getElementById('claims-loading');
                if (loadingEl) loadingEl.textContent = data.message || 'Could not load history.';
            }

        } catch (error) {
            console.error("Fetch claims error:", error);
            const loadingEl = document.getElementById('claims-loading');
            if (loadingEl) loadingEl.textContent = 'Error loading history.';
        }
    }
    // --- (End Fetch Claims Function) ---


    // --- (Run scripts on page load) ---
    document.addEventListener('DOMContentLoaded', function() {
        // 1. Fetch user status (if logged in)
        <?php if (isset($_SESSION['user_email'])): ?>
            fetchUserStatus();
        <?php endif; ?>

        // 2. Fetch recent claims (if enabled in config.php)
        <?php if (defined('SHOW_RECENT_CLAIMS') && SHOW_RECENT_CLAIMS): ?>
            fetchRecentClaims();
            setInterval(fetchRecentClaims, 30000); // Refresh history every 30 seconds
        <?php endif; ?>
    });

</script>

</body>
</html>