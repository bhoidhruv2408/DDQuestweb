<?php
require_once 'config.php';

// Generate random state token for security
$state_token = bin2hex(random_bytes(16));

// Store state token in database with expiry (5 minutes)
$conn = getDB();
$expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));
$stmt = $conn->prepare("INSERT INTO oauth_states (state_token, expires_at) VALUES (?, ?)");
$stmt->execute([$state_token, $expires_at]);

// Redirect to Google OAuth
$auth_url = getGoogleAuthUrl($state_token);
header('Location: ' . $auth_url);
exit;
?>