```php
<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Nếu đã đăng nhập thì chuyển về trang chủ
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Tạo CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

$studentCode = '';
$fullName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            throw new Exception('Yêu cầu không hợp lệ. Vui lòng tải lại trang!');
        }

        $studentCode = trim($_POST['student_code'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Kiểm tra dữ liệu bắt buộc
        if (
            $studentCode === '' ||
            $fullName === '' ||
            $email === '' ||
            $password === '' ||
            $confirmPassword === ''
        ) {
            throw new Exception('Vui lòng nhập đầy đủ thông tin!');
        }

        // Kiểm tra độ dài
        if (strlen($studentCode) > 20) {
            throw new Exception('Mã sinh viên không được vượt quá 20 ký tự!');
        }

        if (mb_strlen($fullName, 'UTF-8') > 100) {
            throw new Exception('Họ tên không được vượt quá 100 ký tự!');
        }

        if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email không hợp lệ hoặc quá dài!');
        }

        if (strlen($password) < 6) {
            throw new Exception('Mật khẩu phải có ít nhất 6 ký tự!');
        }

        if ($password !== $confirmPassword) {
            throw new Exception('Mật khẩu xác nhận không khớp!');
        }

        // Kiểm tra mã sinh viên đã tồn tại
        $stmt = $pdo->prepare("
            SELECT id FROM users
            WHERE student_code = ?
        ");
        $stmt->execute([$studentCode]);

        if ($stmt->fetch()) {
            throw new Exception('Mã sinh viên đã được sử dụng!');
        }

        // Kiểm tra email đã tồn tại
        $stmt = $pdo->prepare("
            SELECT id FROM users
            WHERE email = ?
        ");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            throw new Exception('Email đã được sử dụng!');
        }

        // Mã hóa mật khẩu
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Người đăng ký công khai chỉ được tạo tài khoản Sinh viên
        $stmt = $pdo->prepare("
            INSERT INTO users
            (student_code, full_name, email, password, role)
            VALUES (?, ?, ?, ?, 'student')
        ");

        $stmt->execute([
            $studentCode,
            $fullName,
            $email,
            $hashedPassword
        ]);

        // Đổi CSRF token sau khi đăng ký thành công
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $_SESSION['register_success'] = 'Đăng ký tài khoản thành công! Vui lòng đăng nhập.';

        header('Location: login.php');
        exit;

    } catch (PDOException $e) {
        $error = 'Không thể đăng ký tài khoản. Email hoặc mã sinh viên có thể đã tồn tại!';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký tài khoản Sinh viên</title>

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
            padding: 35px 15px;
        }

        .register-box {
            width: 100%;
            max-width: 480px;
            background: white;
            padding: 35px;
            border-radius: 10px;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
        }

        .register-title {
            text-align: center;
            margin-bottom: 25px;
        }

        .register-title h2 {
            color: #174a7e;
            font-size: 23px;
            margin-bottom: 9px;
        }

        .register-title p {
            color: #777;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 17px;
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
            padding: 12px;
            border: 1px solid #ccd5df;
            border-radius: 5px;
            font-size: 14px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #174a7e;
        }

        .register-button {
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

        .register-button:hover {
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

        .login-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }

        .login-link a {
            color: #174a7e;
            font-weight: bold;
            text-decoration: none;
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

            .register-box {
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
    <div class="register-box">

        <div class="register-title">
            <h2>ĐĂNG KÝ TÀI KHOẢN</h2>
            <p>Tạo tài khoản Sinh viên để sử dụng hệ thống</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="account_register.php">

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="student_code">Mã sinh viên</label>
                <input
                    type="text"
                    id="student_code"
                    name="student_code"
                    maxlength="20"
                    value="<?= htmlspecialchars($studentCode, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Nhập mã sinh viên"
                    required
                >
            </div>

            <div class="form-group">
                <label for="full_name">Họ và tên</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    maxlength="100"
                    value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Nhập họ và tên"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="100"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Nhập email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Mật khẩu</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="6"
                    placeholder="Ít nhất 6 ký tự"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="form-group">
                <label for="confirm_password">Xác nhận mật khẩu</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    minlength="6"
                    placeholder="Nhập lại mật khẩu"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button type="submit" class="register-button">
                ĐĂNG KÝ TÀI KHOẢN
            </button>

        </form>

        <div class="login-link">
            Đã có tài khoản?
            <a href="login.php">Đăng nhập</a>
        </div>

    </div>
</main>

<footer class="footer">
    © 2026 - Hệ thống quản lý khóa học và đăng ký học phần
</footer>

</body>
</html>
```