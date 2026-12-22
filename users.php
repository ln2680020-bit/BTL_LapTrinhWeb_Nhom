
<?php
session_start();

require_once 'config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Chỉ Admin được quản lý tài khoản
if ($_SESSION['role'] !== 'admin') {
    die('Bạn không có quyền truy cập trang này!');
}

// Tạo CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

// Xử lý thông báo sau khi chuyển trang
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

// Xử lý thêm hoặc cập nhật tài khoản
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            throw new Exception('Yêu cầu không hợp lệ. Vui lòng thử lại!');
        }

        $action = $_POST['action'] ?? '';
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $studentCode = trim($_POST['student_code'] ?? '');
        $role = $_POST['role'] ?? 'student';
        $password = $_POST['password'] ?? '';

        if ($fullName === '' || $email === '') {
            throw new Exception('Vui lòng nhập đầy đủ họ tên và email!');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email không hợp lệ!');
        }

        if (!in_array($role, ['student', 'lecturer'], true)) {
            throw new Exception('Vai trò không hợp lệ!');
        }

        $studentCode = ($studentCode === '') ? null : $studentCode;

        if ($action === 'add') {
            if (strlen($password) < 6) {
                throw new Exception('Mật khẩu phải có ít nhất 6 ký tự!');
            }

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO users
                (student_code, full_name, email, password, role)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $studentCode,
                $fullName,
                $email,
                $hashedPassword,
                $role
            ]);

            $_SESSION['message'] = 'Thêm tài khoản thành công!';
            header('Location: users.php');
            exit;
        }

        if ($action === 'update') {
            $userId = (int)($_POST['user_id'] ?? 0);

            if ($userId <= 0) {
                throw new Exception('Tài khoản không hợp lệ!');
            }

            // Không cho phép tự thay đổi quyền Admin của chính mình
            if ($userId === (int)$_SESSION['user_id']) {
                $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $role = $stmt->fetchColumn();

                if (!$role) {
                    throw new Exception('Không tìm thấy tài khoản!');
                }
            }

            if ($password !== '') {
                if (strlen($password) < 6) {
                    throw new Exception('Mật khẩu mới phải có ít nhất 6 ký tự!');
                }

                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    UPDATE users
                    SET student_code = ?, full_name = ?, email = ?,
                        password = ?, role = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $studentCode,
                    $fullName,
                    $email,
                    $hashedPassword,
                    $role,
                    $userId
                ]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET student_code = ?, full_name = ?, email = ?, role = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $studentCode,
                    $fullName,
                    $email,
                    $role,
                    $userId
                ]);
            }

            $_SESSION['message'] = 'Cập nhật tài khoản thành công!';
            header('Location: users.php');
            exit;
        }

        throw new Exception('Thao tác không hợp lệ!');

    } catch (PDOException $e) {
        $error = 'Email hoặc mã sinh viên đã tồn tại!';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Lấy thông tin tài khoản cần sửa
$editUser = null;

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$editId]);
    $editUser = $stmt->fetch();

    if (!$editUser) {
        $error = 'Không tìm thấy tài khoản cần sửa!';
    }
}

// Tìm kiếm tài khoản
$keyword = trim($_GET['keyword'] ?? '');

$sql = "
    SELECT id, student_code, full_name, email, role
    FROM users
    WHERE 1 = 1
";

$params = [];

if ($keyword !== '') {
    $sql .= "
        AND (
            student_code LIKE ?
            OR full_name LIKE ?
            OR email LIKE ?
        )
    ";

    $search = "%$keyword%";
    $params = [$search, $search, $search];
}

$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý tài khoản</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        .user-container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 20px;
        }

        .user-form, .user-table-box {
            background: white;
            padding: 20px;
            margin-bottom: 25px;
            border-radius: 8px;
        }

        .user-form input, .user-form select,
        .search-form input {
            width: 100%;
            padding: 10px;
            margin: 7px 0 15px;
            box-sizing: border-box;
        }

        .user-form button, .search-form button {
            padding: 10px 18px;
            cursor: pointer;
        }

        .user-table {
            width: 100%;
            border-collapse: collapse;
        }

        .user-table th, .user-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }

        .user-table th {
            background: #eaf2ff;
        }

        .message {
            padding: 12px;
            background: #e4f7e8;
            margin-bottom: 15px;
        }

        .error {
            padding: 12px;
            background: #ffe5e5;
            margin-bottom: 15px;
        }

        .action-link {
            margin-right: 8px;
        }

        @media (max-width: 700px) {
            .user-table-box {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>

<div class="user-container">

    <h2>Quản lý tài khoản</h2>

    <p><a href="index.php">← Quay lại trang chủ</a></p>

    <?php if ($message !== ''): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="user-form">
        <h3>
            <?= $editUser ? 'Chỉnh sửa tài khoản' : 'Thêm tài khoản mới' ?>
        </h3>

        <form method="POST" action="users.php">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="action"
                   value="<?= $editUser ? 'update' : 'add' ?>">

            <?php if ($editUser): ?>
                <input type="hidden" name="user_id"
                       value="<?= (int)$editUser['id'] ?>">
            <?php endif; ?>

            <label>Họ và tên:</label>
            <input type="text" name="full_name" required
                   value="<?= htmlspecialchars($editUser['full_name'] ?? '') ?>">

            <label>Email:</label>
            <input type="email" name="email" required
                   value="<?= htmlspecialchars($editUser['email'] ?? '') ?>">

            <label>Mã sinh viên / giảng viên:</label>
            <input type="text" name="student_code"
                   value="<?= htmlspecialchars($editUser['student_code'] ?? '') ?>">

            <label>Vai trò:</label>
            <select name="role">
                <option value="student"
                    <?= (($editUser['role'] ?? '') === 'student') ? 'selected' : '' ?>>
                    Sinh viên
                </option>

                <option value="lecturer"
                    <?= (($editUser['role'] ?? '') === 'lecturer') ? 'selected' : '' ?>>
                    Giảng viên
                </option>
            </select>

            <label>
                Mật khẩu <?= $editUser ? '(để trống nếu không đổi)' : '' ?>:
            </label>

            <input type="password" name="password"
                   <?= $editUser ? '' : 'required' ?>
                   minlength="6"
                   placeholder="<?= $editUser ? 'Nhập mật khẩu mới nếu muốn đổi' : 'Ít nhất 6 ký tự' ?>">

            <button type="submit">
                <?= $editUser ? 'Lưu thay đổi' : 'Thêm tài khoản' ?>
            </button>

            <?php if ($editUser): ?>
                <a href="users.php">Hủy sửa</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="user-table-box">
        <h3>Danh sách tài khoản</h3>

        <form method="GET" class="search-form">
            <input type="text" name="keyword"
                   placeholder="Tìm theo mã, họ tên hoặc email..."
                   value="<?= htmlspecialchars($keyword) ?>">

            <button type="submit">Tìm kiếm</button>
            <a href="users.php">Hiển thị tất cả</a>
        </form>

        <table class="user-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Mã</th>
                    <th>Họ và tên</th>
                    <th>Email</th>
                    <th>Vai trò</th>
                    <th>Thao tác</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($users) > 0): ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= (int)$user['id'] ?></td>

                            <td>
                                <?= htmlspecialchars($user['student_code'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($user['full_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($user['email']) ?>
                            </td>

                            <td>
                                <?php
                                if ($user['role'] === 'admin') {
                                    echo 'Admin';
                                } elseif ($user['role'] === 'lecturer') {
                                    echo 'Giảng viên';
                                } else {
                                    echo 'Sinh viên';
                                }
                                ?>
                            </td>

                            <td>
                                <?php if ($user['role'] !== 'admin'): ?>
                                    <a class="action-link"
                                       href="users.php?edit=<?= (int)$user['id'] ?>">
                                        Sửa
                                    </a>
                                <?php else: ?>
                                    <span>Admin</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">Không tìm thấy tài khoản nào.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
