
<?php
session_start();

require_once __DIR__ . '/config/database.php';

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

// Lấy thông báo sau khi chuyển trang
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

// Hàm kiểm tra độ dài chuỗi UTF-8
function textLength($value) {
    return mb_strlen($value, 'UTF-8');
}

// XỬ LÝ THÊM, SỬA, XÓA
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Kiểm tra CSRF
        $token = $_POST['csrf_token'] ?? '';

        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            throw new Exception('Yêu cầu không hợp lệ. Vui lòng thử lại!');
        }

        $action = $_POST['action'] ?? '';

        // =========================
        // XÓA TÀI KHOẢN
        // =========================
        if ($action === 'delete') {
            $userId = (int)($_POST['user_id'] ?? 0);

            if ($userId <= 0) {
                throw new Exception('Tài khoản không hợp lệ!');
            }

            if ($userId === (int)$_SESSION['user_id']) {
                throw new Exception('Không thể xóa tài khoản đang đăng nhập!');
            }

            // Kiểm tra tài khoản tồn tại
            $stmt = $pdo->prepare(
                "SELECT role FROM users WHERE id = ?"
            );
            $stmt->execute([$userId]);
            $targetUser = $stmt->fetch();

            if (!$targetUser) {
                throw new Exception('Không tìm thấy tài khoản!');
            }

            if ($targetUser['role'] === 'admin') {
                throw new Exception('Không thể xóa tài khoản Admin!');
            }

            // Kiểm tra lớp học phần được phân công
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM class_sections WHERE lecturer_id = ?"
            );
            $stmt->execute([$userId]);
            $sectionCount = (int)$stmt->fetchColumn();

            // Kiểm tra đăng ký học phần
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM enrollments WHERE student_id = ?"
            );
            $stmt->execute([$userId]);
            $enrollmentCount = (int)$stmt->fetchColumn();

            if ($sectionCount > 0 || $enrollmentCount > 0) {
                throw new Exception(
                    'Không thể xóa tài khoản vì vẫn còn dữ liệu lớp học phần hoặc đăng ký học phần liên quan!'
                );
            }

            // Xóa tài khoản
            $stmt = $pdo->prepare(
                "DELETE FROM users WHERE id = ?"
            );
            $stmt->execute([$userId]);

            $_SESSION['message'] = 'Xóa tài khoản thành công!';
            header('Location: users.php');
            exit;
        }

        // Chỉ chấp nhận thêm hoặc sửa
        if (!in_array($action, ['add', 'update'], true)) {
            throw new Exception('Thao tác không hợp lệ!');
        }

        // Lấy dữ liệu biểu mẫu
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $studentCode = trim($_POST['student_code'] ?? '');
        $role = $_POST['role'] ?? '';
        $password = $_POST['password'] ?? '';

        // Kiểm tra họ tên và email
        if ($fullName === '' || $email === '') {
            throw new Exception('Vui lòng nhập đầy đủ họ tên và email!');
        }

        if (textLength($fullName) > 100) {
            throw new Exception('Họ tên không được vượt quá 100 ký tự!');
        }

        if (
            textLength($email) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            throw new Exception('Email không hợp lệ hoặc vượt quá 100 ký tự!');
        }

        if (!in_array($role, ['student', 'lecturer'], true)) {
            throw new Exception('Vai trò không hợp lệ!');
        }

        // Kiểm tra mã sinh viên / giảng viên
        if ($studentCode !== '' && textLength($studentCode) > 20) {
            throw new Exception('Mã không được vượt quá 20 ký tự!');
        }

        $studentCode = ($studentCode === '') ? null : $studentCode;

        // =========================
        // THÊM TÀI KHOẢN
        // =========================
        if ($action === 'add') {
            if (strlen($password) < 6) {
                throw new Exception('Mật khẩu phải có ít nhất 6 ký tự!');
            }

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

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

        // =========================
        // CẬP NHẬT TÀI KHOẢN
        // =========================
        if ($action === 'update') {
            $userId = (int)($_POST['user_id'] ?? 0);

            if ($userId <= 0) {
                throw new Exception('Tài khoản không hợp lệ!');
            }

            // Kiểm tra tài khoản cần sửa
            $stmt = $pdo->prepare(
                "SELECT id, role FROM users WHERE id = ?"
            );
            $stmt->execute([$userId]);
            $targetUser = $stmt->fetch();

            if (!$targetUser) {
                throw new Exception('Không tìm thấy tài khoản!');
            }

            // Không cho phép chỉnh sửa tài khoản Admin
            if ($targetUser['role'] === 'admin') {
                throw new Exception('Không được phép chỉnh sửa tài khoản Admin!');
            }

            // Cập nhật mật khẩu nếu có nhập
            if ($password !== '') {
                if (strlen($password) < 6) {
                    throw new Exception(
                        'Mật khẩu mới phải có ít nhất 6 ký tự!'
                    );
                }

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare("
                    UPDATE users
                    SET student_code = ?,
                        full_name = ?,
                        email = ?,
                        password = ?,
                        role = ?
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
                // Giữ nguyên mật khẩu cũ
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET student_code = ?,
                        full_name = ?,
                        email = ?,
                        role = ?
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

    } catch (PDOException $e) {
        // Phân biệt lỗi trùng dữ liệu với lỗi database khác
        if ($e->getCode() === '23000') {
            $error = 'Email hoặc mã sinh viên đã tồn tại!';
        } else {
            error_log('Users database error: ' . $e->getMessage());
            $error = 'Có lỗi xảy ra khi xử lý dữ liệu. Vui lòng thử lại!';
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// =========================
// LẤY TÀI KHOẢN CẦN SỬA
// =========================
$editUser = null;

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];

    if ($editId <= 0) {
        $error = 'Tài khoản không hợp lệ!';
    } else {
        $stmt = $pdo->prepare(
            "SELECT * FROM users WHERE id = ?"
        );
        $stmt->execute([$editId]);
        $editUser = $stmt->fetch();

        if (!$editUser) {
            $error = 'Không tìm thấy tài khoản cần sửa!';
        } elseif ($editUser['role'] === 'admin') {
            $editUser = null;
            $error = 'Không được phép chỉnh sửa tài khoản Admin!';
        }
    }
}

// =========================
// TÌM KIẾM TÀI KHOẢN
// =========================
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
        .message {
            padding: 12px;
            background: #e4f7e8;
            color: #19734b;
            margin-bottom: 15px;
            border-radius: 7px;
        }

        .error {
            padding: 12px;
            background: #ffe5e5;
            color: #b42318;
            margin-bottom: 15px;
            border-radius: 7px;
        }

        .action-link {
            margin-right: 8px;
        }

        .management-card input,
        .management-card select {
            max-width: 100%;
        }
    </style>
</head>

<body class="management-page">

<div class="management-content">

    <h1 class="management-title">QUẢN LÝ NGƯỜI DÙNG</h1>

    <p class="management-welcome">
        Xin chào Admin:
        <?= htmlspecialchars($_SESSION['full_name'], ENT_QUOTES, 'UTF-8') ?>
    </p>

    <div class="management-nav">
        <a href="index.php">Trang chủ</a>
        <a href="semester.php">Quản lý học kỳ</a>
        <a href="courses.php">Quản lý khóa học</a>
        <a href="sections.php">Quản lý lớp học phần</a>
        <a href="users.php">Quản lý người dùng</a>
        <a href="logout.php">Đăng xuất</a>
    </div>

    <?php if ($message !== ''): ?>
        <div class="message">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- FORM THÊM / SỬA -->
    <div class="management-card">

        <h2>
            <?= $editUser ? 'Chỉnh sửa tài khoản' : 'Thêm tài khoản mới' ?>
        </h2>

        <form method="POST" action="users.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <input
                type="hidden"
                name="action"
                value="<?= $editUser ? 'update' : 'add' ?>"
            >

            <?php if ($editUser): ?>
                <input
                    type="hidden"
                    name="user_id"
                    value="<?= (int)$editUser['id'] ?>"
                >
            <?php endif; ?>

            <label>Họ và tên:</label>
            <input
                type="text"
                name="full_name"
                maxlength="100"
                required
                value="<?= htmlspecialchars($editUser['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >

            <label>Email:</label>
            <input
                type="email"
                name="email"
                maxlength="100"
                required
                value="<?= htmlspecialchars($editUser['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >

            <label>Mã sinh viên / giảng viên:</label>
            <input
                type="text"
                name="student_code"
                maxlength="20"
                value="<?= htmlspecialchars($editUser['student_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >

            <label>Vai trò:</label>
            <select name="role" required>

                <option
                    value="student"
                    <?= (($editUser['role'] ?? '') === 'student') ? 'selected' : '' ?>
                >
                    Sinh viên
                </option>

                <option
                    value="lecturer"
                    <?= (($editUser['role'] ?? '') === 'lecturer') ? 'selected' : '' ?>
                >
                    Giảng viên
                </option>

            </select>

            <label>
                Mật khẩu
                <?= $editUser ? '(để trống nếu không đổi)' : '' ?>:
            </label>

            <input
                type="password"
                name="password"
                <?= $editUser ? '' : 'required' ?>
                minlength="6"
                placeholder="<?= $editUser ? 'Nhập mật khẩu mới nếu muốn đổi' : 'Ít nhất 6 ký tự' ?>"
            >

            <button type="submit">
                <?= $editUser ? 'Lưu thay đổi' : 'Thêm tài khoản' ?>
            </button>

            <?php if ($editUser): ?>
                <a href="users.php">Hủy sửa</a>
            <?php endif; ?>

        </form>
    </div>

    <!-- DANH SÁCH TÀI KHOẢN -->
    <div class="management-card">

        <h2>Danh sách tài khoản</h2>

        <form method="GET" class="search-form">

            <input
                type="text"
                name="keyword"
                placeholder="Tìm theo mã, họ tên hoặc email..."
                value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"
            >

            <button type="submit">Tìm kiếm</button>

            <a href="users.php">Hiển thị tất cả</a>

        </form>

        <div class="management-table">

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

                                <td>
                                    <?= (int)$user['id'] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user['student_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>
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

                                        <a
                                            class="action-link"
                                            href="users.php?edit=<?= (int)$user['id'] ?>"
                                        >
                                            Sửa
                                        </a>

                                        <form
                                            method="POST"
                                            action="users.php"
                                            style="display:inline;"
                                            onsubmit="return confirm('Bạn có chắc chắn muốn xóa tài khoản này không?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value="<?= (int)$user['id'] ?>"
                                            >

                                            <button type="submit">Xóa</button>

                                        </form>

                                    <?php else: ?>

                                        <span>Admin</span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6">
                                Không tìm thấy tài khoản nào.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
