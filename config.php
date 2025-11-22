<?php
// Faucet Script Configuration

// === 1. AOYCO.IN API CONNECTION ===
// Do not change these API URLs
define('API_URL_CHECK_USER', 'https://aoyco.in/api/check-user-email');
define('API_URL_CLAIM', 'https://aoyco.in/api/faucet/claim');
define('API_URL_RECENT_CLAIMS', 'https://aoyco.in/api/faucet/recent-claims');
define('API_URL_USER_STATUS', 'https://aoyco.in/api/faucet/user-status');
define('API_KEY', 'YOUR_FAUCET_OWNER_API_KEY_GOES_HERE');


// === 2. FAUCET SETTINGS ===
define('REWARD_AMOUNT', 0.00000001);
define('REWARD_CURRENCY', 'BTC');


// === 3. CAPTCHA & ANTI-FRAUD ===
define('HCAPTCHA_SITE_KEY', 'YOUR_HCAPTCHA_SITE_KEY_HERE');
define('HCAPTCHA_SECRET_KEY', 'YOUR_HCAPTCHA_SECRET_KEY_HERE');
define('PROXYCHECK_API_KEY', 'YOUR_PROXYCHECK_API_KEY_HERE'); 
define('PROXYCHECK_BLOCK_VPN', 1);


// === 4. UI & TIMER SETTINGS ===
// The time (in seconds) the user must wait on the ad/timer page
define('TIMER_SECONDS', 10); 

// Set to true to force users to click the ad (wait for blur/focus).
// Set to false to start the timer immediately without clicking the ad.
define('REQUIRE_AD_CLICK', false); // # true \ false

// Recent Claims History
define('SHOW_RECENT_CLAIMS', true); // # true \ false
define('CLAIMS_CACHE_DURATION', 300);
?>