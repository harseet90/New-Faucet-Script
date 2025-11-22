<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_email'])) {
    die("Error: Login session not found.");
}

if (empty($_POST['token']) || !isset($_SESSION['claim_token']) || $_POST['token'] !== $_SESSION['claim_token']) {
    die("Error: Invalid or expired claim session. Please go back and try again.");
}

unset($_SESSION['claim_token']);

$data = [
    'api_key' => API_KEY,
    'user_email' => $_SESSION['user_email'],
    'reward_amount' => REWARD_AMOUNT,
    'reward_currency' => REWARD_CURRENCY,
];

$ch = curl_init(API_URL_CLAIM);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
$responseJson = curl_exec($ch);
curl_close($ch);

$response = json_decode($responseJson);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Claim Result</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-indigo-50 to-indigo-100 min-h-screen flex items-center justify-center font-sans">

    <div class="bg-white shadow-2xl rounded-2xl p-8 w-full max-w-md text-center border border-gray-100">
        <?php if ($response && isset($response->status) && $response->status == 'ok'): ?>
            
            <!-- Success State -->
            <div class="text-green-600 mb-4 text-5xl">✅</div>
            <h1 class="text-2xl font-bold text-green-700 mb-3">Success!</h1>
            <p class="text-gray-700 mb-6">
                You’ve successfully received 
                <span class="font-semibold text-indigo-700">
                    <?php echo htmlspecialchars($response->amount_paid); ?>
                    <?php echo htmlspecialchars($response->currency); ?>
                </span>
                to your <strong>aoyco.in</strong> wallet.
            </p>

            <a href="index.php" 
                class="inline-block bg-indigo-600 text-white px-6 py-2 rounded-xl hover:bg-indigo-700 transition">
                🔁 Back to Faucet
            </a>

        <?php else: ?>
            
            <!-- Error State -->
            <div class="text-red-600 mb-4 text-5xl">❌</div>
            <h1 class="text-2xl font-bold text-red-600 mb-3">Error</h1>
            <p class="text-gray-700 mb-6">
                <?php 
                if (isset($response->message) && $response->message == 'This faucet has insufficient funds.') {
                    echo 'We’re sorry, this faucet is out of funds. Please try again later.';
                } else {
                    echo 'An error occurred: <span class="font-semibold text-gray-800">'
                        . htmlspecialchars($response->message ?? 'Unknown error')
                        . '</span>';
                }
                ?>
            </p>

            <a href="index.php" 
                class="inline-block bg-gray-500 text-white px-6 py-2 rounded-xl hover:bg-gray-600 transition">
                ⬅️ Back to Faucet
            </a>

        <?php endif; ?>
    </div>

</body>
</html>
