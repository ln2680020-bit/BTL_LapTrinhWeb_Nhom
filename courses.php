```php
<?php
session_start();

require_once 'config/database.php';

// Chỉ Admin mới được quản lý khóa học
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Tạo mã bảo vệ CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

// Xử lý thêm, sửa, xóa khóa học
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Yêu cầu không hợp lệ!');
    }

    $action = $_POST['action'] ?? '';

    try {

        // Thêm khóa học
        if ($action === 'add') {
            $code = trim($_POST['course_code'] ?? '');
            $name = trim($_POST['course_name'] ?? '');
            $credits = filter_var($_POST['credits'] ?? null, FILTER_VALIDATE_INT);

            if (
                $code === '' ||
                $name === '' ||
                strlen($code) > 20 ||
                mb_strlen($name, 'UTF-8') > 150 ||
                $credits === false ||
                $credits === null ||
                $credits <= 0
            ) {
                throw new Exception('Thông tin khóa học không hợp lệ!');
            }

            $stmt = $pdo->prepare(
                "INSERT INTO courses (course_code, course_name, credits)
                 VALUES (?, ?, ?)"
            );

            $stmt->execute([$code, $name, $credits]);

            $message = 'Thêm khóa học thành công!';

        // Sửa khóa học
        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $code = trim($_POST['course_code'] ?? '');
            $name = trim($_POST['course_name'] ?? '');
            $credits = filter_var($_POST['credits'] ?? null, FILTER_VALIDATE_INT);

            if (
                $id <= 0 ||
                $code === '' ||
                $name === '' ||
                strlen($code) > 20 ||
                mb_strlen($name, 'UTF-8') > 150 ||
                $credits === false ||
                $credits === null ||
                $credits <= 0
            ) {
                throw new Exception('Thông tin khóa học không hợp lệ!');
            }

            $checkStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM courses WHERE id = ?"
            );
            $checkStmt->execute([$id]);

            if ((int)$checkStmt->fetchColumn() === 0) {
                throw new Exception('Khóa học không tồn tại!');
            }

            $stmt = $pdo->prepare(
                "UPDATE courses
                 SET course_code = ?, course_name = ?, credits = ?
                 WHERE id = ?"
            );

            $stmt->execute([$code, $name, $credits, $id]);

            $message = 'Cập nhật khóa học thành công!';

        // Xóa khóa học
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);

            if ($id <= 0) {
                throw new Exception('Mã khóa học không hợp lệ!');
            }

            $checkCourse = $pdo->prepare(
                "SELECT COUNT(*) FROM courses WHERE id = ?"
            );
            $checkCourse->execute([$id]);

            if ((int)$checkCourse->fetchColumn() === 0) {
                throw new Exception('Khóa học không tồn tại!');
            }

            $checkStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM class_sections WHERE course_id = ?"
            );
            $checkStmt->execute([$id]);
            $sectionCount = (int)$checkStmt->fetchColumn();

            if ($sectionCount > 0) {
                $message = "Không thể xóa khóa học vì đang có $sectionCount lớp học phần sử dụng!";
            } else {
                $stmt = $pdo->prepare(
                    "DELETE FROM courses WHERE id = ?"
                );
                $stmt->execute([$id]);

                $message = 'Xóa khóa học thành công!';
            }

        } else {
            throw new Exception('Thao tác không hợp lệ!');
        }

    } catch (PDOException $e) {
        $message = 'Không thể thực hiện thao tác! Mã khóa học có thể đã tồn tại hoặc đang được sử dụng.';
    } catch (Exception $e) {
        $message = $e->getMessage();
    }
}

// Tìm kiếm khóa học
$keyword = trim($_GET['keyword'] ?? '');

if ($keyword !== '') {
    $stmt = $pdo->prepare(
        "SELECT * FROM courses
         WHERE course_code LIKE ? OR course_name LIKE ?
         ORDER BY id DESC"
    );

    $search = "%$keyword%";
    $stmt->execute([$search, $search]);
} else {
    $stmt = $pdo->query(
        "SELECT * FROM courses ORDER BY id DESC"
    );
}

$courses = $stmt->fetchAll();

// Lấy thông tin khóa học cần sửa
$editCourse = null;

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];

    if ($editId > 0) {
        $stmt = $pdo->prepare(
            "SELECT * FROM courses WHERE id = ?"
        );

        $stmt->execute([$editId]);
        $editCourse = $stmt->fetch();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý khóa học</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="management-page">

<div class="management-content">

    <h1 class="management-title">QUẢN LÝ KHÓA HỌC</h1>

    <p class="management-welcome">
        Xin chào Admin:
        <?= htmlspecialchars($_SESSION['full_name']) ?>
    </p>

    <div class="management-nav">
        <a href="index.php">Trang chủ</a>
        <a href="semester.php">Quản lý học kỳ</a>
        <a href="courses.php">Quản lý khóa học</a>
        <a href="sections.php">Quản lý lớp học phần</a>
        <a href="users.php">Quản lý người dùng</a>
        <a href="logout.php">Đăng xuất</a>
    </div>

    <?php if ($message): ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if ($editCourse): ?>

    <div class="management-card">

        <h2>Chỉnh sửa khóa học</h2>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="action" value="update">

            <input type="hidden" name="id"
                   value="<?= $editCourse['id'] ?>">

            <p>
                Mã khóa học:
                <input type="text" name="course_code"
                       maxlength="20"
                       value="<?= htmlspecialchars($editCourse['course_code']) ?>"
                       required>
            </p>

            <p>
                Tên khóa học:
                <input type="text" name="course_name"
                       maxlength="150"
                       value="<?= htmlspecialchars($editCourse['course_name']) ?>"
                       required>
            </p>

            <p>
                Số tín chỉ:
                <input type="number" name="credits" min="1"
                       value="<?= $editCourse['credits'] ?>" required>
            </p>

            <button type="submit">Lưu thay đổi</button>
            <a href="courses.php">Hủy</a>
        </form>

    </div>

    <?php else: ?>

    <div class="management-card">

        <h2>Thêm khóa học mới</h2>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="action" value="add">

            <p>
                Mã khóa học:
                <input type="text" name="course_code"
                       maxlength="20"
                       placeholder="Ví dụ: WEB101" required>
            </p>

            <p>
                Tên khóa học:
                <input type="text" name="course_name"
                       maxlength="150"
                       placeholder="Ví dụ: Lập trình Web" required>
            </p>

            <p>
                Số tín chỉ:
                <input type="number" name="credits" min="1" required>
            </p>

            <button type="submit">Thêm khóa học</button>
        </form>

    </div>

    <?php endif; ?>

    <div class="management-card">

        <h2>Danh sách khóa học</h2>

        <form method="GET">
            <input type="text" name="keyword"
                   placeholder="Nhập mã hoặc tên khóa học..."
                   value="<?= htmlspecialchars($keyword) ?>">

            <button type="submit">Tìm kiếm</button>
            <a href="courses.php">Hiển thị tất cả</a>
        </form>

        <br>

        <div class="management-table">

            <table>
                <tr>
                    <th>ID</th>
                    <th>Mã khóa học</th>
                    <th>Tên khóa học</th>
                    <th>Số tín chỉ</th>
                    <th>Thao tác</th>
                </tr>

                <?php foreach ($courses as $course): ?>
                <tr>
                    <td><?= $course['id'] ?></td>

                    <td><?= htmlspecialchars($course['course_code']) ?></td>

                    <td><?= htmlspecialchars($course['course_name']) ?></td>

                    <td><?= $course['credits'] ?></td>

                    <td>
                        <a href="courses.php?edit=<?= $course['id'] ?>">Sửa</a>

                        <form method="POST" style="display:inline;"
                              onsubmit="return confirm('Bạn có chắc muốn xóa khóa học này?');">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="action" value="delete">

                            <input type="hidden" name="id"
                                   value="<?= $course['id'] ?>">

                            <button type="submit">Xóa</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php if (empty($courses)): ?>
                    <tr>
                        <td colspan="5">Không tìm thấy khóa học nào.</td>
                    </tr>
                <?php endif; ?>
            </table>

        </div>

    </div>

</div>

</body>
</html>
```