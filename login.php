<?php
session_start();
require_once 'config.php';
require_once 'get_user_ip.php';


if (defined('PROXYCHECK_API_KEY') && PROXYCHECK_API_KEY != '' && PROXYCHECK_API_KEY != 'YOUR_PROXYCHECK_API_KEY_HERE') {
    
    $user_ip = get_user_ip();
    $cache_file = 'ip_cache.json';
    $cache_expiry = 86400;

    $ip_cache = [];
    if (file_exists($cache_file)) {
        $ip_cache = json_decode(file_get_contents($cache_file), true);
    }

    if (isset($ip_cache[$user_ip]) && (time() - $ip_cache[$user_ip]['checked_at'] < $cache_expiry)) {
        
        if ($ip_cache[$user_ip]['status'] == 'bad') {
            $_SESSION['error'] = 'Login failed. VPN/Proxy (Cached) is not allowed.';
            header('Location: index.php');
            exit;
        }

    } else {
        $proxyCheckUrl = "http://proxycheck.io/v2/" . $user_ip . 
                         "?key=" . PROXYCHECK_API_KEY . 
                         "&vpn=" . PROXYCHECK_BLOCK_VPN;

        $ch = curl_init($proxyCheckUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $responseJson = curl_exec($ch);
        curl_close($ch);

        $checkData = json_decode($responseJson);

        if ($checkData && isset($checkData->status) && $checkData->status == 'ok') {
            
            if (isset($checkData->$user_ip->proxy) && $checkData->$user_ip->proxy == 'yes') {
                $ip_cache[$user_ip] = ['status' => 'bad', 'checked_at' => time()];
                
                @file_put_contents($cache_file, json_encode($ip_cache));
                
                $_SESSION['error'] = 'Login failed. VPN/Proxy (Live) is not allowed.';
                header('Location: index.php');
                exit;
            } else {
                $ip_cache[$user_ip] = ['status' => 'good', 'checked_at' => time()];
                
                @file_put_contents($cache_file, json_encode($ip_cache));
                
            }
        } else {
        }
    }
}


if (empty($_POST['email'])) {
    header('Location: index.php');
    exit;
}

$email = $_POST['email'];

$apiUrl = API_URL_CHECK_USER . "?api_key=" . urlencode(API_KEY) . "&email=" . urlencode($email);

$responseJson = @file_get_contents($apiUrl);

if ($responseJson === false) {
    $_SESSION['error'] = 'Error: Cannot connect to verification service.';
    header('Location: index.php');
    exit;
}

$data = json_decode($responseJson);

if ($data === null) {
    $_SESSION['error'] = 'Error: Invalid response from the verification service.';
    header('Location: index.php');
    exit;
}

if (isset($data->status) && $data->status == 'ok' && isset($data->user_exists) && $data->user_exists == true) {
    $_SESSION['user_email'] = $email;
    header('Location: index.php');
    exit;
} else {
    $errorMessage = 'Login failed. Please make sure your email is registered on aoyco.in.';
    if (isset($data->message) && $data->message == 'Invalid API Key') {
        $errorMessage = 'Faucet configuration error. (Invalid API Key)';
    } else if (isset($data->message) && $data->message == 'User not registered on aoyco.in') {
         $errorMessage = 'Your email is not registered on aoyco.in.';
    }
    $_SESSION['error'] = $errorMessage;
    header('Location: index.php');
    exit;
}
?>