
<?php
session_start();

require_once 'config/database.php';

// Chỉ Admin mới được quản lý học kỳ
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Tạo mã bảo vệ CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

// Xử lý thêm, sửa, xóa học kỳ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Yêu cầu không hợp lệ!');
    }

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $name = trim($_POST['semester_name'] ?? '');
            $start = $_POST['start_date'] ?: null;
            $end = $_POST['end_date'] ?: null;

            if ($name === '' || ($start && $end && $start > $end)) {
                throw new Exception('Thông tin học kỳ không hợp lệ!');
            }

            $stmt = $pdo->prepare(
                "INSERT INTO semesters
                (semester_name, start_date, end_date, registration_open)
                VALUES (?, ?, ?, 0)"
            );
            $stmt->execute([$name, $start, $end]);

            $message = 'Thêm học kỳ thành công!';

        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['semester_name'] ?? '');
            $start = $_POST['start_date'] ?: null;
            $end = $_POST['end_date'] ?: null;

            if ($id <= 0 || $name === '' ||
                ($start && $end && $start > $end)) {
                throw new Exception('Thông tin học kỳ không hợp lệ!');
            }

            $stmt = $pdo->prepare(
                "UPDATE semesters
                 SET semester_name = ?, start_date = ?, end_date = ?
                 WHERE id = ?"
            );
            $stmt->execute([$name, $start, $end, $id]);

            $message = 'Cập nhật học kỳ thành công!';

        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);

            $stmt = $pdo->prepare(
                "DELETE FROM semesters WHERE id = ?"
            );
            $stmt->execute([$id]);

            $message = 'Xóa học kỳ thành công!';

        } elseif ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);

            $stmt = $pdo->prepare(
                "UPDATE semesters
                 SET registration_open =
                 CASE WHEN registration_open = 1 THEN 0 ELSE 1 END
                 WHERE id = ?"
            );
            $stmt->execute([$id]);

            $message = 'Đã thay đổi trạng thái đăng ký!';
        }

    } catch (PDOException $e) {
        $message = 'Không thể thực hiện thao tác. Hãy kiểm tra dữ liệu liên quan.';
    } catch (Exception $e) {
        $message = $e->getMessage();
    }
}

// Lấy danh sách học kỳ
$stmt = $pdo->query("SELECT * FROM semesters ORDER BY id DESC");
$semesters = $stmt->fetchAll();
// Lấy thông tin học kỳ cần sửa
$editSemester = null;

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];

    $stmt = $pdo->prepare("SELECT * FROM semesters WHERE id = ?");
    $stmt->execute([$editId]);

    $editSemester = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý học kỳ</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="management-page">

<div class="management-content">

    <h1 class="management-title">QUẢN LÝ HỌC KỲ</h1>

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
        <div class="management-message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($editSemester): ?>

        <div class="management-card">
            <h2>Chỉnh sửa học kỳ</h2>

            <form method="POST">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="action" value="update">

                <input type="hidden" name="id"
                       value="<?= $editSemester['id'] ?>">

                <p>
                    Tên học kỳ:
                    <input type="text" name="semester_name"
                           value="<?= htmlspecialchars($editSemester['semester_name']) ?>"
                           required>
                </p>

                <p>
                    Ngày bắt đầu:
                    <input type="date" name="start_date"
                           value="<?= htmlspecialchars($editSemester['start_date'] ?? '') ?>">
                </p>

                <p>
                    Ngày kết thúc:
                    <input type="date" name="end_date"
                           value="<?= htmlspecialchars($editSemester['end_date'] ?? '') ?>">
                </p>

                <button type="submit">Lưu thay đổi</button>
                <a href="semester.php" class="btn">Hủy</a>
            </form>
        </div>

    <?php endif; ?>

    <div class="management-card">
        <h2>Thêm học kỳ mới</h2>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="action" value="add">

            <p>
                Tên học kỳ:
                <input type="text" name="semester_name"
                       placeholder="Ví dụ: Học kỳ 1 năm 2026" required>
            </p>

            <p>
                Ngày bắt đầu:
                <input type="date" name="start_date">
            </p>

            <p>
                Ngày kết thúc:
                <input type="date" name="end_date">
            </p>

            <button type="submit">Thêm học kỳ</button>
        </form>
    </div>

    <div class="management-card">
        <h2>Danh sách học kỳ</h2>

        <div class="management-table">
            <table>
                <tr>
                    <th>ID</th>
                    <th>Tên học kỳ</th>
                    <th>Ngày bắt đầu</th>
                    <th>Ngày kết thúc</th>
                    <th>Đăng ký</th>
                    <th>Thao tác</th>
                </tr>

                <?php foreach ($semesters as $semester): ?>
                <tr>
                    <td><?= $semester['id'] ?></td>
                    <td><?= htmlspecialchars($semester['semester_name']) ?></td>
                    <td><?= htmlspecialchars($semester['start_date'] ?? '') ?></td>
                    <td><?= htmlspecialchars($semester['end_date'] ?? '') ?></td>

                    <td>
                        <?= $semester['registration_open'] ? 'Đang mở' : 'Đang đóng' ?>
                    </td>

                    <td>
                        <div class="management-actions">

                            <form method="POST">
                                <input type="hidden" name="csrf_token"
                                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= $semester['id'] ?>">

                                <button type="submit">
                                    <?= $semester['registration_open'] ? 'Đóng đăng ký' : 'Mở đăng ký' ?>
                                </button>
                            </form>

                            <form method="POST"
                                  onsubmit="return confirm('Bạn có chắc muốn xóa học kỳ này?');">
                                <input type="hidden" name="csrf_token"
                                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $semester['id'] ?>">

                                <button type="submit" class="btn-danger">Xóa</button>
                            </form>

                            <a href="semester.php?edit=<?= $semester['id'] ?>">Sửa</a>

                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php if (empty($semesters)): ?>
                    <tr>
                        <td colspan="6">Chưa có học kỳ nào.</td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

</div>

</body>
</html>