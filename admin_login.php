<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    if ($_SESSION['role'] == 'admin') redirect('admin/dashboard.php');
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Standard security check for admin
    $sql = "SELECT * FROM users WHERE email = ? AND role = 'admin' AND status = 'active'";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        die("Error preparing statement: " . $conn->error);
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];
            setFlashMessage('success', 'Welcome Administrator!');
            redirect('admin/dashboard.php');
        } else {
            $error = 'Invalid Credentials.';
        }
    } else {
        $error = 'Access Denied: Admin privileges required.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Area - WheelMasters</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: url('https://images.unsplash.com/photo-1598585474619-33d3d6ddca05?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80') no-repeat center center fixed; /* Dark high-performance engine/car/bike vibe */
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 20px;
            position: relative;
        }
        /* Darker overlay for admin */
        body::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.75);
            z-index: 1;
        }
        .auth-wrapper {
            position: relative;
            z-index: 2;
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 24px;
            padding: 45px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 30px 60px -15px rgba(0, 0, 0, 0.8), 0 0 40px rgba(239, 68, 68, 0.1);
            color: #f8fafc;
            animation: fadeIn 0.8s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .auth-wrapper h2 {
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #fff;
            margin-bottom: 5px;
        }
        .form-control {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }
        .form-control:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: #ef4444;
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.15);
            color: #fff;
        }
        .form-control::placeholder {
            color: #64748b;
        }
        .form-label {
            color: #cbd5e1;
            font-weight: 500;
            font-size: 0.9rem;
            margin-bottom: 8px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
            border: none;
            padding: 14px;
            font-weight: 700;
            border-radius: 12px;
            font-size: 1rem;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            text-transform: uppercase;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -10px rgba(239, 68, 68, 0.8);
            background: linear-gradient(135deg, #f87171 0%, #dc2626 100%);
        }
        .text-muted-custom {
            color: #94a3b8;
        }
        .back-home {
            position: absolute;
            top: 30px;
            left: 30px;
            color: #fff;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            background: rgba(0, 0, 0, 0.4);
            padding: 10px 20px;
            border-radius: 30px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
            transition: all 0.3s;
            z-index: 3;
        }
        .back-home:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
            transform: translateY(-2px);
        }
        .input-group-text {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-right: none;
            color: #94a3b8;
        }
        .form-control-icon {
            border-left: none;
        }
        .glow-icon {
            color: #ef4444;
            text-shadow: 0 0 15px rgba(239, 68, 68, 0.5);
        }
    </style>
</head>
<body>

<a href="index.php" class="back-home">
    <i class="fas fa-arrow-left"></i> Home
</a>

<div class="auth-wrapper">
    <div class="text-center mb-4">
        <i class="fas fa-user-shield fa-3x mb-3 glow-icon"></i>
        <h2>Admin Console</h2>
        <p class="text-muted-custom">Management Access Only</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger" style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); color: #fca5a5;">
            <i class="fas fa-times-circle me-2"></i><?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-4">
            <label class="form-label">Admin Username</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-user-cog"></i></span>
                <input type="text" name="username" class="form-control form-control-icon" placeholder="Enter username" required>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Secure Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-key"></i></span>
                <input type="password" name="password" class="form-control form-control-icon" placeholder="Enter password" required>
            </div>
        </div>
        <div class="text-end mb-4">
            <a href="forgot_password.php" class="small" style="color: #94a3b8; text-decoration: none; transition: color 0.3s;">Forgot Password?</a>
        </div>
        <div class="d-grid mb-2">
            <button type="submit" class="btn btn-primary">
                Authenticate <i class="fas fa-shield-alt ms-2"></i>
            </button>
        </div>
    </form>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
