<?php
session_start();
require_once 'config.php';

// 1. Check if logged in
if (!isset($_SESSION['user_email'])) {
    header('Location: index.php');
    exit;
}

// 2. Check if Captcha response exists
if (empty($_POST['h-captcha-response'])) {
    $_SESSION['error'] = 'Please solve the Captcha.';
    header('Location: index.php');
    exit;
}

// 3. Verify Captcha (Server-side)
$data = [
    'secret' => HCAPTCHA_SECRET_KEY,
    'response' => $_POST['h-captcha-response']
];
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://hcaptcha.com/siteverify");
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);
$captcha_data = json_decode($response);

if ($captcha_data->success == false) {
    // If Captcha fails
    $_SESSION['error'] = 'Captcha verification failed. Please try again.';
    header('Location: index.php');
    exit;
}

// --- Captcha Passed ---
$claim_token = bin2hex(random_bytes(32));
$_SESSION['claim_token'] = $claim_token;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Please Wait...</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://aoyco.in/js/ad-server.js" async defer></script>
</head>
<body class="bg-gradient-to-br from-indigo-50 to-indigo-100 min-h-screen flex items-center justify-center font-sans">

    <div class="bg-white shadow-2xl rounded-2xl p-8 w-full max-w-3xl text-center border border-gray-100">
        <h1 class="text-2xl font-bold text-indigo-700 mb-4">⏳ Please wait...</h1>

        <div id="ad-container"> 
            <p id="ad-text" class="text-lg font-semibold text-red-600 mb-2 animate-pulse">
                Please click the ad below to start the timer!
            </p>
            
            <div id="ad-box" class="w-[728px] h-[90px] bg-gray-300 inline-flex items-center justify-center text-gray-500 rounded-lg">
                <div data-website-id="f407d0c7-588a-4569-8d09-e7721c9b01d4" data-ad-size="728x90"></div>
            </div>
        </div>

        <div id="timer-container" class="hidden"> 
            <p class="text-gray-600 mb-6 mt-6">
                Your reward will be ready in 
                <span id="timer" class="text-indigo-600 font-semibold">
                    <?php echo TIMER_SECONDS; ?>
                </span> seconds.
            </p>
            <div id="progressWrapper" class="w-full bg-gray-200 rounded-full h-3 mb-6">
                <div id="progressBar" class="bg-indigo-600 h-3 rounded-full transition-all duration-1000 ease-linear" style="width: 0%;"></div>
            </div>
            <p id="waitingText" class="text-gray-500 text-sm">Don’t close or switch tabs — timer pauses if you leave 👀</p>
        </div>
        
        <form action="claim.php" method="POST" id="claim_form" class="hidden mt-6">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($claim_token); ?>">
            <button type="submit"
                class="w-full py-2.5 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-700 transition">
                🎉 Claim Your Reward
            </button>
        </form>

    </div>

    <script>
        // --- 1. Get Settings from PHP ---
        const REQUIRE_AD_CLICK = <?php echo defined('REQUIRE_AD_CLICK') && REQUIRE_AD_CLICK ? 'true' : 'false'; ?>;
        const AD_WAIT_DURATION = <?php echo defined('adWaitDuration') ? adWaitDuration : 10; ?>; // (Use 10s as default)
        let seconds = <?php echo TIMER_SECONDS; ?>;
        const total = seconds;

        // --- 2. Get DOM Elements ---
        const timerDisplay = document.getElementById('timer');
        const claimForm = document.getElementById('claim_form');
        const progressBar = document.getElementById('progressBar');
        const adContainer = document.getElementById('ad-container');
        const timerContainer = document.getElementById('timer-container');
        const adText = document.getElementById('ad-text');
        
        // --- 3. State Variables ---
        let timerStarted = false;  
        let adClicked = false;     
        let adReturnTime = 0;      
        let mainCountdown; 
        let adVerificationInterval;

        // --- 4. Timer Functions ---

        // (This function runs the main claim timer)
        function runMainTimer() {
            if (!document.hidden) { 
                seconds--;
                timerDisplay.textContent = seconds;
                document.title = seconds + " seconds left..."; 
                
                let percent = ((total - seconds) / total) * 100;
                progressBar.style.width = percent + '%';

                if (seconds <= 0) {
                    clearInterval(mainCountdown);
                    timerContainer.innerHTML = "<p class='text-gray-600 mb-6 mt-6'><strong class='text-green-600 text-lg'>Your reward is ready! 🎁</strong></p>";
                    claimForm.classList.remove('hidden');
                    document.title = "✅ Reward Ready!";
                }
            }
        }

        // (This function starts the main timer AFTER verification or immediately)
        function startFinalTimer() {
            if (timerStarted) return; 
            timerStarted = true;
            adContainer.style.display = 'none'; 
            timerContainer.classList.remove('hidden'); 
            mainCountdown = setInterval(runMainTimer, 1000); 
            
            // Clean up ad listeners
            window.removeEventListener('blur', onPageBlur);
            window.removeEventListener('focus', onPageFocus);
        }

        // (This function updates the "Verifying..." text and title)
        function updateAdVerificationTimer() {
            if (adClicked && !timerStarted) {
                let timeGone = (Date.now() - adReturnTime) / 1000;
                let timeLeft = Math.max(0, AD_WAIT_DURATION - timeGone);
                let timeLeftInt = Math.ceil(timeLeft);

                adText.textContent = "Verifying ad click... Please wait " + timeLeftInt + "s and return.";
                document.title = "Verifying... " + timeLeftInt + "s";

                if (timeLeft <= 0) {
                    adText.textContent = "You can return now to start the timer.";
                    document.title = "Please return...";
                }
            }
        }

        // --- 5. Event Handlers (for Ad Click verification) ---

        // (Called when user clicks ad and leaves tab)
        function onPageBlur() {
            if (!timerStarted && !adClicked) {
                adClicked = true;
                adReturnTime = Date.now();
                adText.classList.remove('animate-pulse');
                adVerificationInterval = setInterval(updateAdVerificationTimer, 500);
            }
        }

        // (Called when user returns to tab)
        function onPageFocus() {
            if (adClicked && !timerStarted) {
                clearInterval(adVerificationInterval);
                const timeGone = (Date.now() - adReturnTime) / 1000;
                
                if (timeGone >= AD_WAIT_DURATION) {
                    // Passed verification! Start main timer.
                    startFinalTimer();
                } else {
                    // Returned too fast! Reset.
                    adClicked = false; 
                    adText.textContent = "You returned too fast! Please click the ad again and wait.";
                    adText.classList.add('animate-pulse');
                    document.title = "Please Wait...";
                }
            }
        }

        // --- 6. Initial Logic (The "Switch") ---
        if (REQUIRE_AD_CLICK) {
            // (A) We must wait for ad click (blur/focus)
            window.addEventListener('blur', onPageBlur);
            window.addEventListener('focus', onPageFocus);
        } else {
            // (B) Ad click is NOT required. Start the main timer immediately.
            // We just hide the ad text.
            adText.textContent = "Your timer is starting...";
            adText.classList.remove('animate-pulse');
            startFinalTimer();
        }

    </script>
</body>
</html>