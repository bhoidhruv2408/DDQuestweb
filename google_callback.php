<?php
require_once 'config.php';

if (isset($_GET['error'])) {
    header('Location: login.html?error=' . urlencode($_GET['error']));
    exit;
}

if (!isset($_GET['code']) || !isset($_GET['state'])) {
    header('Location: login.html?error=invalid_callback');
    exit;
}

$code = $_GET['code'];
$state = $_GET['state'];

// Verify state token
$conn = getDB();
$stmt = $conn->prepare("SELECT * FROM oauth_states WHERE state_token = ? AND expires_at > NOW()");
$stmt->execute([$state]);
$state_record = $stmt->fetch();

if (!$state_record) {
    header('Location: login.html?error=invalid_state_token');
    exit;
}

// Remove used state token
$conn->prepare("DELETE FROM oauth_states WHERE state_token = ?")->execute([$state]);

// Exchange code for token
$token_params = [
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code'
];

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => GOOGLE_TOKEN_URL,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($token_params),
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded']
]);

$response = curl_exec($ch);
curl_close($ch);

$token_data = json_decode($response, true);

if (!isset($token_data['access_token'])) {
    header('Location: login.html?error=token_failed');
    exit;
}

// Get user info from Google
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => GOOGLE_USERINFO_URL . '?access_token=' . $token_data['access_token'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token_data['access_token']]
]);

$userinfo = json_decode(curl_exec($ch), true);
curl_close($ch);

if (!isset($userinfo['email'])) {
    header('Location: login.html?error=userinfo_failed');
    exit;
}

// Process Google user
$google_id = $userinfo['sub'];
$email = $userinfo['email'];
$name = $userinfo['name'] ?? $userinfo['email'];
$picture = $userinfo['picture'] ?? null;

// Check if user exists
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ? OR google_id = ?");
$stmt->execute([$email, $google_id]);
$user = $stmt->fetch();

if ($user) {
    // Update user with Google info
    $stmt = $conn->prepare("UPDATE users SET 
        google_id = ?, 
        email_verified = TRUE,
        last_login = NOW(),
        login_method = 'google'
        WHERE id = ?");
    $stmt->execute([$google_id, $user['id']]);
} else {
    // Create new user (default role: student)
    $stmt = $conn->prepare("INSERT INTO users 
        (username, email, google_id, full_name, profile_pic, email_verified, role, login_method, last_login) 
        VALUES (?, ?, ?, ?, ?, TRUE, 'student', 'google', NOW())");
    
    // Generate username from email
    $username = explode('@', $email)[0];
    $stmt->execute([$username, $email, $google_id, $name, $picture]);
    
    $user_id = $conn->lastInsertId();
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
}

// Set session
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['email'] = $user['email'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['role'] = $user['role'];
$_SESSION['semester'] = $user['semester'];
$_SESSION['login_method'] = 'google';

// Redirect to dashboard
header('Location: dashboard.php');
exit;
?>