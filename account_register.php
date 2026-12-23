```php
<?php
session_start();

require_once 'config/database.php';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Kiểm tra CSRF
        $token = $_POST['csrf_token'] ?? '';

        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            throw new Exception('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
        }

        // Lấy dữ liệu biểu mẫu
        $studentCode = trim($_POST['student_code'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Kiểm tra dữ liệu
        if (
            $studentCode === '' ||
            $fullName === '' ||
            $email === '' ||
            $password === '' ||
            $confirmPassword === ''
        ) {
            throw new Exception('Vui lòng nhập đầy đủ thông tin.');
        }

        if (strlen($studentCode) > 20) {
            throw new Exception('Mã sinh viên không được vượt quá 20 ký tự.');
        }

        if (mb_strlen($fullName, 'UTF-8') > 100) {
            throw new Exception('Họ tên không được vượt quá 100 ký tự.');
        }

        if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email không hợp lệ.');
        }

        if (strlen($password) < 6) {
            throw new Exception('Mật khẩu phải có ít nhất 6 ký tự.');
        }

        if ($password !== $confirmPassword) {
            throw new Exception('Mật khẩu xác nhận không khớp.');
        }

        // Kiểm tra mã sinh viên hoặc email đã tồn tại
        $check = $pdo->prepare(
            "SELECT id FROM users
             WHERE student_code = :student_code OR email = :email"
        );

        $check->execute([
            ':student_code' => $studentCode,
            ':email' => $email
        ]);

        if ($check->fetch()) {
            throw new Exception('Mã sinh viên hoặc email đã được sử dụng.');
        }

        // Mã hóa mật khẩu
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Chỉ cho phép đăng ký tài khoản Sinh viên
        $stmt = $pdo->prepare(
            "INSERT INTO users
            (student_code, full_name, email, password, role)
            VALUES
            (:student_code, :full_name, :email, :password, 'student')"
        );

        $stmt->execute([
            ':student_code' => $studentCode,
            ':full_name' => $fullName,
            ':email' => $email,
            ':password' => $hashedPassword
        ]);

        // Thông báo đăng ký thành công
        $_SESSION['register_success'] = 'Đăng ký tài khoản thành công! Vui lòng đăng nhập.';

        // Đổi CSRF token
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        header('Location: login.php');
        exit;

    } catch (PDOException $e) {
        $error = 'Không thể đăng ký. Vui lòng kiểm tra lại thông tin.';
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
        }

        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #333;
        }

        .register-box {
            width: 100%;
            max-width: 460px;
            margin: 20px auto;
            padding: 30px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
        }

        h2 {
            margin-top: 0;
            margin-bottom: 10px;
            color: #174a7e;
            text-align: center;
        }

        .description {
            margin-bottom: 25px;
            text-align: center;
            color: #666;
            font-size: 14px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 11px;
            margin-bottom: 16px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #174a7e;
        }

        button {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 5px;
            background: #174a7e;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #10365d;
        }

        .error {
            padding: 10px;
            margin-bottom: 18px;
            color: #842029;
            background: #f8d7da;
            border: 1px solid #f5c2c7;
            border-radius: 5px;
            font-size: 14px;
        }

        .login-link {
            margin-top: 20px;
            text-align: center;
            font-size: 14px;
        }

        a {
            color: #174a7e;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>

<body>

<div class="register-box">

    <h2>Đăng ký Sinh viên</h2>

    <p class="description">
        Tạo tài khoản để sử dụng hệ thống quản lý khóa học.
    </p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="student_code">Mã sinh viên</label>
        <input
            type="text"
            id="student_code"
            name="student_code"
            maxlength="20"
            required
            value="<?= htmlspecialchars($_POST['student_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="full_name">Họ và tên</label>
        <input
            type="text"
            id="full_name"
            name="full_name"
            maxlength="100"
            required
            value="<?= htmlspecialchars($_POST['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            name="email"
            maxlength="100"
            required
            value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="password">Mật khẩu</label>
        <input
            type="password"
            id="password"
            name="password"
            minlength="6"
            required
        >

        <label for="confirm_password">Xác nhận mật khẩu</label>
        <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            minlength="6"
            required
        >

        <button type="submit">Đăng ký tài khoản</button>

    </form>

    <div class="login-link">
        Đã có tài khoản?
        <a href="login.php">Đăng nhập</a>
    </div>

</div>

</body>
</html>
```