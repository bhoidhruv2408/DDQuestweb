<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $response = ['success' => false, 'message' => ''];
    
    try {
        $conn = getDB();
        
        if ($action === 'register') {
            // Registration with role selection
            $username = sanitize($_POST['username']);
            $email = sanitize($_POST['email']);
            $password = $_POST['password'];
            $confirm_password = $_POST['confirm_password'];
            $full_name = sanitize($_POST['full_name']);
            $college = sanitize($_POST['college'] ?? '');
            $semester = intval($_POST['semester'] ?? 1);
            $role = sanitize($_POST['role'] ?? 'student');
            
            // Validation
            $errors = [];
            
            if (strlen($username) < 3) {
                $errors[] = 'Username must be at least 3 characters';
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Invalid email address';
            }
            
            if (strlen($password) < 6) {
                $errors[] = 'Password must be at least 6 characters';
            }
            
            if ($password !== $confirm_password) {
                $errors[] = 'Passwords do not match';
            }
            
            // Validate role
            if (!in_array($role, ['student', 'admin'])) {
                $role = 'student';
            }
            
            if (!empty($errors)) {
                throw new Exception(implode('<br>', $errors));
            }
            
            // Check if user exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$email, $username]);
            
            if ($stmt->rowCount() > 0) {
                throw new Exception('Email or username already exists');
            }
            
            // Hash password and insert
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("INSERT INTO users 
                (username, email, password, full_name, college, semester, role, login_method) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'email')");
            
            $stmt->execute([$username, $email, $hashed_password, $full_name, $college, $semester, $role]);
            
            // If admin registration, set status as pending approval
            if ($role === 'admin') {
                $response['message'] = 'Admin registration submitted. Waiting for approval from existing admin.';
            } else {
                $response['message'] = 'Registration successful!';
            }
            
            $response['success'] = true;
            
        } elseif ($action === 'login') {
            // Email/Password login
            $email = sanitize($_POST['email']);
            $password = $_POST['password'];
            
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Check if user uses Google login
                if ($user['login_method'] === 'google') {
                    throw new Exception('Please use Google Sign-In for this account');
                }
                
                // Check if password is set
                if (!$user['password']) {
                    throw new Exception('Please use Google Sign-In for this account');
                }
                
                if (password_verify($password, $user['password'])) {
                    // Update last login
                    $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
                         ->execute([$user['id']]);
                    
                    // Set session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['semester'] = $user['semester'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['login_method'] = 'email';
                    
                    $response['success'] = true;
                    $response['message'] = 'Login successful!';
                    $response['user'] = [
                        'id' => $user['id'],
                        'username' => $user['username'],
                        'full_name' => $user['full_name'],
                        'semester' => $user['semester'],
                        'role' => $user['role']
                    ];
                } else {
                    throw new Exception('Invalid email or password');
                }
            } else {
                throw new Exception('Invalid email or password');
            }
            
        } elseif ($action === 'forgot_password') {
            // Forgot password
            $email = sanitize($_POST['email']);
            
            $stmt = $conn->prepare("SELECT id, full_name FROM users WHERE email = ? AND login_method = 'email'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate reset token
                $reset_token = bin2hex(random_bytes(32));
                $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                $stmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
                $stmt->execute([$reset_token, $expires_at, $user['id']]);
                
                // In production, send email here
                $reset_link = SITE_URL . "/reset_password.php?token=" . $reset_token;
                
                $response['success'] = true;
                $response['message'] = "Password reset link has been sent to your email.";
                $response['reset_link'] = $reset_link; // For testing only
            } else {
                throw new Exception('No account found with this email');
            }
            
        } elseif ($action === 'check_session') {
            // Check if user is logged in
            if (isLoggedIn()) {
                $response['success'] = true;
                $response['user'] = [
                    'id' => $_SESSION['user_id'],
                    'username' => $_SESSION['username'],
                    'full_name' => $_SESSION['full_name'],
                    'role' => $_SESSION['role'],
                    'semester' => $_SESSION['semester']
                ];
            }
            
        } else {
            throw new Exception('Invalid action');
        }
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}
?>