
<?php
session_start();
require_once __DIR__ . '/config/database.php';

// Nếu đã đăng nhập thì chuyển về trang chủ
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

// Lấy thông báo đăng ký thành công
$registerSuccess = $_SESSION['register_success'] ?? '';
unset($_SESSION['register_success']);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $error = 'Yêu cầu không hợp lệ. Vui lòng tải lại trang!';
    } else {
        $sql = "SELECT * FROM users WHERE email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['email' => $email]);

        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            header('Location: index.php');
            exit;
        } else {
            $error = 'Email hoặc mật khẩu không chính xác!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - Cổng thông tin sinh viên</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: #eef3f9;
            display: flex;
            flex-direction: column;
        }

        .header {
            background: #174a7e;
            color: white;
            padding: 22px 8%;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .logo {
            width: 58px;
            height: 58px;
            border: 2px solid white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: bold;
        }

        .school-name h2 {
            font-size: 20px;
            margin-bottom: 6px;
        }

        .school-name p {
            font-size: 13px;
            color: #dce9f6;
        }

        .main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 15px;
        }

        .login-box {
            width: 100%;
            max-width: 440px;
            background: white;
            padding: 35px;
            border-radius: 10px;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
        }

        .login-title {
            text-align: center;
            margin-bottom: 28px;
        }

        .login-title h2 {
            color: #174a7e;
            font-size: 23px;
            margin-bottom: 9px;
        }

        .login-title p {
            color: #777;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 19px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            font-size: 14px;
            color: #333;
        }

        .form-group input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ccd5df;
            border-radius: 5px;
            font-size: 15px;
            outline: none;
        }

        .form-group input:focus {
            border-color: #174a7e;
        }

        .login-button {
            width: 100%;
            padding: 13px;
            background: #174a7e;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .login-button:hover {
            background: #10385f;
        }

        .error {
            background: #ffe8e8;
            color: #c62828;
            padding: 11px;
            border-radius: 5px;
            font-size: 14px;
            margin-bottom: 18px;
            text-align: center;
        }
.success {
    background: #e5f5e9;
    color: #237a3b;
    padding: 11px;
    border-radius: 5px;
    font-size: 14px;
    margin-bottom: 18px;
    text-align: center;
}
        .login-note {
            text-align: center;
            color: #777;
            font-size: 13px;
            margin-top: 22px;
            line-height: 1.6;
        }

        .footer {
            background: #174a7e;
            color: #e0eaf4;
            text-align: center;
            padding: 16px;
            font-size: 13px;
        }

        @media (max-width: 500px) {
            .header {
                padding: 18px;
            }

            .school-name h2 {
                font-size: 16px;
            }

            .login-box {
                padding: 25px 20px;
            }
        }
    </style>
</head>

<body>

    <header class="header">
        <div class="logo">QLKH</div>

        <div class="school-name">
            <h2>TRƯỜNG ĐẠI HỌC THỦ ĐÔ HÀ NỘI</h2>
            <p>HỆ THỐNG QUẢN LÝ KHÓA HỌC VÀ ĐĂNG KÝ HỌC PHẦN</p>
        </div>
    </header>

    <main class="main">
        <div class="login-box">

            <div class="login-title">
                <h2>CỔNG THÔNG TIN SINH VIÊN</h2>
                <p>Vui lòng đăng nhập để sử dụng hệ thống</p>
            </div>

            <?php if ($registerSuccess !== ''): ?>
    <div class="success">
        <?= htmlspecialchars($registerSuccess, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="error">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

            <form method="POST" action="login.php">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="email">Email đăng nhập</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Nhập email của bạn"
                        required
                        autocomplete="username"
                    >
                </div>

                <div class="form-group">
                    <label for="password">Mật khẩu</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Nhập mật khẩu"
                        required
                        autocomplete="current-password"
                    >
                </div>

                <button type="submit" class="login-button">
                    ĐĂNG NHẬP
                </button>

                        </form>

            <p style="text-align:center; margin-top:20px; font-size:14px;">
                Chưa có tài khoản?
                <a href="account_register.php"
                   style="color:#174a7e; font-weight:bold; text-decoration:none;">
                    Đăng ký Sinh viên
                </a>
            </p>

            <div class="login-note">
                Hệ thống quản lý khóa học và đăng ký học phần<br>
                Trường Đại học Thủ đô Hà Nội
            </div>

        </div>
    </main>

    <footer class="footer">
        © 2026 - Hệ thống quản lý khóa học và đăng ký học phần
    </footer>

</body>
</html>
