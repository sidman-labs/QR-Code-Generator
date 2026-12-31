<?php
/**
 * QR Code Generator - Admin Login Page (FIXED VERSION)
 */

require_once '../includes/config.php';
require_once '../includes/auth.php';

$error = '';
$success = '';

// Redirect if already logged in
if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        $result = loginAdmin($username, $password);
        if ($result['success']) {
            header('Location: index.php');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - QR Code Generator</title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        html, body {
            height: 100%;
            width: 100%;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
            position: relative;
        }
        
        .login-header {
            background: linear-gradient(135deg, #5D5CDE 0%, #4A49B8 100%);
            color: white;
            padding: 40px 30px 30px;
            text-align: center;
        }
        
        .login-header i {
            font-size: 3.5rem;
            margin-bottom: 20px;
            opacity: 0.95;
        }
        
        .login-header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .login-header p {
            opacity: 0.9;
            font-size: 1rem;
        }
        
        .login-form {
            padding: 40px 30px 30px;
            background: white;
        }
        
        .alert {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        .alert-success {
            background: #dcfce7;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: #374151;
            font-weight: 600;
            font-size: 0.95rem;
        }
        
        .input-container {
            position: relative;
            width: 100%;
        }
        
        .form-control {
            width: 100%;
            padding: 16px 20px 16px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 1rem;
            font-family: 'Inter', sans-serif;
            background: #ffffff;
            color: #1f2937;
            transition: all 0.3s ease;
            display: block;
            outline: none;
        }
        
        .form-control:focus {
            border-color: #5D5CDE;
            box-shadow: 0 0 0 3px rgba(93, 92, 222, 0.1);
        }
        
        .form-control::placeholder {
            color: #9ca3af;
        }
        
        .input-icon {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 1.1rem;
            pointer-events: none;
        }
        
        .btn-login {
            width: 100%;
            background: linear-gradient(135deg, #5D5CDE 0%, #4A49B8 100%);
            color: white;
            border: none;
            padding: 18px 20px;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(93, 92, 222, 0.3);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .btn-login:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        .default-creds {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border: 1px solid #e2e8f0;
            padding: 20px;
            border-radius: 12px;
            margin-top: 25px;
            font-size: 0.85rem;
        }
        
        .default-creds h4 {
            color: #374151;
            margin-bottom: 15px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .cred-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 10px 0;
            padding: 8px 0;
            border-bottom: 1px solid rgba(203, 213, 225, 0.5);
        }
        
        .cred-row:last-child {
            border-bottom: none;
        }
        
        .cred-label {
            color: #64748b;
            font-weight: 500;
        }
        
        .cred-value {
            color: #1e293b;
            font-weight: 700;
            font-family: 'Courier New', monospace;
            background: #e5e7eb;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.8rem;
        }
        
        .login-footer {
            padding: 25px 30px;
            background: #f9fafb;
            text-align: center;
            font-size: 0.85rem;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
        }
        
        .warning-note {
            background: #fef3c7;
            color: #d97706;
            padding: 12px;
            border-radius: 8px;
            margin-top: 12px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        /* Responsive */
        @media (max-width: 480px) {
            .login-container {
                margin: 10px;
                max-width: none;
            }
            
            .login-header {
                padding: 30px 20px 25px;
            }
            
            .login-form {
                padding: 30px 20px 25px;
            }
            
            .login-footer {
                padding: 20px;
            }
        }
        
        /* Force visibility */
        input[type="text"], 
        input[type="password"] {
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            appearance: none !important;
            opacity: 1 !important;
            visibility: visible !important;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Header -->
        <div class="login-header">
            <i class="fas fa-qrcode"></i>
            <h1>Admin Panel</h1>
            <p>QR Code Generator</p>
        </div>
        
        <!-- Login Form -->
        <div class="login-form">
            <!-- Error/Success Messages -->
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>
            
            <!-- Login Form -->
            <form method="POST" action="" id="loginForm">
                <!-- Username Field -->
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <div class="input-container">
                        <input 
                            type="text" 
                            id="username" 
                            name="username" 
                            class="form-control"
                            value="<?php echo htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="Enter your username or email"
                            required
                            autocomplete="username"
                            autofocus>
                        <i class="fas fa-user input-icon"></i>
                    </div>
                </div>
                
                <!-- Password Field -->
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-container">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control"
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password">
                        <i class="fas fa-lock input-icon"></i>
                    </div>
                </div>
                
                <!-- Login Button -->
                <button type="submit" class="btn-login" id="loginBtn">
                    <i class="fas fa-sign-in-alt"></i>
                    <span id="btnText">Login to Dashboard</span>
                </button>
            </form>
            
            <!-- Default Credentials -->
            <div class="default-creds">
                <h4>
                    <i class="fas fa-info-circle"></i>
                    Default Login Credentials
                </h4>
                
                <div class="cred-row">
                    <span class="cred-label">Username:</span>
                    <span class="cred-value">QRCG</span>
                </div>
                
                <div class="cred-row">
                    <span class="cred-label">Password:</span>
                    <span class="cred-value">MasumAhmed@10</span>
                </div>
                
                <div class="cred-row">
                    <span class="cred-label">Email:</span>
                    <span class="cred-value">msa.masum.bd@gmail.com</span>
                </div>
                
                <div class="warning-note">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>Change these credentials after first login!</span>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="login-footer">
            <p>&copy; 2025 QR Code Generator. All rights reserved.</p>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script>
        // Auto-focus username field
        document.addEventListener('DOMContentLoaded', function() {
            const usernameField = document.getElementById('username');
            if (usernameField) {
                usernameField.focus();
            }
        });
        
        // Form submission with loading state
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('loginBtn');
            const btnText = document.getElementById('btnText');
            const btnIcon = btn.querySelector('i');
            
            // Disable button and show loading
            btn.disabled = true;
            btnIcon.className = 'fas fa-spinner fa-spin';
            btnText.textContent = 'Logging in...';
            
            // Re-enable if form validation fails
            setTimeout(() => {
                if (document.getElementById('username')) {
                    btn.disabled = false;
                    btnIcon.className = 'fas fa-sign-in-alt';
                    btnText.textContent = 'Login to Dashboard';
                }
            }, 3000);
        });
        
        // Quick fill for development (Ctrl+Shift+Q)
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.shiftKey && e.key === 'Q') {
                document.getElementById('username').value = 'QRCG';
                document.getElementById('password').value = 'MasumAhmed@10';
                e.preventDefault();
            }
        });
        
        // Debug logging
        console.log('Login page loaded successfully');
        console.log('Username input:', document.getElementById('username'));
        console.log('Password input:', document.getElementById('password'));
        console.log('Login button:', document.getElementById('loginBtn'));
    </script>
</body>
</html>