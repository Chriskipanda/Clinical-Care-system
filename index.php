<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clinical Care System - Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #00a8a8 0%, #008080 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 400px;
            padding: 40px;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .login-header h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .login-header p {
            color: #666;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        
        input[type="text"],
        input[type="password"],
        input[type="email"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus,
        input[type="password"]:focus,
        input[type="email"]:focus {
            outline: none;
            border-color: #00a8a8;
        }
        
        /* Password Field Container */
        .password-field-container {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .password-field-container input {
            padding-right: 45px;
        }
        
        .password-toggle {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            color: #999;
            cursor: pointer;
            font-size: 16px;
            padding: 5px 8px;
            transition: color 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .password-toggle:hover {
            color: #00a8a8;
        }
        
        .password-toggle.show-password {
            color: #00a8a8;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .remember-me input {
            margin-right: 8px;
        }
        
        .remember-me label {
            margin: 0;
            font-weight: normal;
            cursor: pointer;
        }
        
        .btn-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #00a8a8 0%, #008080 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
        }
        
        .error-message {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: none;
        }
        
        .success-message {
            background: #efe;
            color: #3c3;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: none;
        }
        
        /* Professional Preloader Styles */
        .preloader-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(4px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        
        .preloader-overlay.active {
            display: flex;
        }
        
        .preloader-content {
            text-align: center;
        }
        
        .spinner {
            border: 5px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top: 5px solid #00d4d4;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .preloader-text {
            color: white;
            font-size: 16px;
            font-weight: 500;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <!-- Preloader Overlay -->
    <div class="preloader-overlay" id="preloader">
        <div class="preloader-content">
            <div class="spinner"></div>
            <p class="preloader-text">Verifying credentials...</p>
        </div>
    </div>
    
    <div class="login-container">
        <div class="login-header">
            <h1><i class="fas fa-hospital-user"></i> Clinical Care</h1>
            <p>Postpartum Care Management System</p>
        </div>
        
        <div class="error-message" id="error-msg"></div>
        <div class="success-message" id="success-msg"></div>
        
        <form id="login-form" method="POST" action="/api/auth/login.php">
            <div class="form-group">
                <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                <input type="email" id="email" name="email" required placeholder="Enter your email address">
            </div>
            
            <div class="form-group">
                <label for="password"><i class="fas fa-lock"></i> Password</label>
                <div class="password-field-container">
                    <input type="password" id="password" name="password" required placeholder="Enter your password">
                    <button type="button" class="password-toggle" id="password-toggle">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            
            <div class="remember-me">
                <input type="checkbox" id="remember" name="remember">
                <label for="remember">Remember me</label>
            </div>
            
            <button type="submit" class="btn-login">Login</button>
        </form>
    </div>
    
    <script>
        // Password Toggle Functionality
        document.getElementById('password-toggle').addEventListener('click', function(e) {
            e.preventDefault();
            const passwordInput = document.getElementById('password');
            const toggleIcon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
                this.classList.add('show-password');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
                this.classList.remove('show-password');
            }
        });
        
        document.getElementById('login-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Show preloader
            document.getElementById('preloader').classList.add('active');
            document.getElementById('error-msg').style.display = 'none';
            
            const formData = new FormData(this);
            const basePath = '/clinical%20care%20system';
            
            fetch(basePath + '/api/auth/login.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Keep preloader visible while redirecting
                    const redirectPath = data.redirect || basePath + '/pages/dashboard.php';
                    setTimeout(() => {
                        window.location.href = redirectPath;
                    }, 500);
                } else {
                    // Hide preloader and show error
                    document.getElementById('preloader').classList.remove('active');
                    document.getElementById('error-msg').textContent = data.message || 'Login failed';
                    document.getElementById('error-msg').style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Hide preloader and show error
                document.getElementById('preloader').classList.remove('active');
                document.getElementById('error-msg').textContent = 'Connection error: ' + error.message + '. Make sure MySQL is running.';
                document.getElementById('error-msg').style.display = 'block';
            });
        });
    </script>
</body>
</html>
