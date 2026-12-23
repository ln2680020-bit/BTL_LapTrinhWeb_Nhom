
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

// Hàm kiểm tra ngày hợp lệ
function isValidDate($date)
{
    if ($date === null || $date === '') {
        return true;
    }

    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    return $dateObject && $dateObject->format('Y-m-d') === $date;
}

// Xử lý thêm, sửa, xóa và mở/đóng đăng ký
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Yêu cầu không hợp lệ!');
    }

    $action = $_POST['action'] ?? '';

    try {

        // =========================
        // THÊM HỌC KỲ
        // =========================
        if ($action === 'add') {

            $name = trim($_POST['semester_name'] ?? '');
            $start = trim($_POST['start_date'] ?? '');
            $end = trim($_POST['end_date'] ?? '');

            $start = $start === '' ? null : $start;
            $end = $end === '' ? null : $end;

            if (
                $name === '' ||
                mb_strlen($name) > 100 ||
                !isValidDate($start) ||
                !isValidDate($end) ||
                ($start && $end && $start > $end)
            ) {
                throw new Exception('Thông tin học kỳ không hợp lệ!');
            }

            // Kiểm tra tên học kỳ trùng
            $checkStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM semesters WHERE semester_name = ?"
            );
            $checkStmt->execute([$name]);

            if ((int)$checkStmt->fetchColumn() > 0) {
                throw new Exception('Tên học kỳ đã tồn tại!');
            }

            $stmt = $pdo->prepare(
                "INSERT INTO semesters
                (semester_name, start_date, end_date, registration_open)
                VALUES (?, ?, ?, 0)"
            );

            $stmt->execute([$name, $start, $end]);

            $message = 'Thêm học kỳ thành công!';

        // =========================
        // SỬA HỌC KỲ
        // =========================
        } elseif ($action === 'update') {

            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['semester_name'] ?? '');
            $start = trim($_POST['start_date'] ?? '');
            $end = trim($_POST['end_date'] ?? '');

            $start = $start === '' ? null : $start;
            $end = $end === '' ? null : $end;

            if (
                $id <= 0 ||
                $name === '' ||
                mb_strlen($name) > 100 ||
                !isValidDate($start) ||
                !isValidDate($end) ||
                ($start && $end && $start > $end)
            ) {
                throw new Exception('Thông tin học kỳ không hợp lệ!');
            }

            // Kiểm tra học kỳ có tồn tại
            $checkStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM semesters WHERE id = ?"
            );
            $checkStmt->execute([$id]);

            if ((int)$checkStmt->fetchColumn() === 0) {
                throw new Exception('Không tìm thấy học kỳ!');
            }

            // Kiểm tra tên trùng với học kỳ khác
            $checkStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM semesters
                 WHERE semester_name = ? AND id <> ?"
            );
            $checkStmt->execute([$name, $id]);

            if ((int)$checkStmt->fetchColumn() > 0) {
                throw new Exception('Tên học kỳ đã tồn tại!');
            }

            $stmt = $pdo->prepare(
                "UPDATE semesters
                 SET semester_name = ?,
                     start_date = ?,
                     end_date = ?
                 WHERE id = ?"
            );

            $stmt->execute([$name, $start, $end, $id]);

            $message = 'Cập nhật học kỳ thành công!';

        // =========================
        // XÓA HỌC KỲ
        // =========================
        } elseif ($action === 'delete') {

            $id = (int)($_POST['id'] ?? 0);

            if ($id <= 0) {
                throw new Exception('Mã học kỳ không hợp lệ!');
            }

            // Kiểm tra học kỳ tồn tại
            $checkStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM semesters WHERE id = ?"
            );
            $checkStmt->execute([$id]);

            if ((int)$checkStmt->fetchColumn() === 0) {
                throw new Exception('Không tìm thấy học kỳ!');
            }

            // Kiểm tra lớp học phần đang sử dụng học kỳ
            $checkStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM class_sections WHERE semester_id = ?"
            );
            $checkStmt->execute([$id]);

            $sectionCount = (int)$checkStmt->fetchColumn();

            if ($sectionCount > 0) {

                $message = "Không thể xóa học kỳ vì đang có $sectionCount lớp học phần sử dụng!";

            } else {

                $stmt = $pdo->prepare(
                    "DELETE FROM semesters WHERE id = ?"
                );
                $stmt->execute([$id]);

                $message = 'Xóa học kỳ thành công!';
            }

        // =========================
        // MỞ HOẶC ĐÓNG ĐĂNG KÝ
        // =========================
        } elseif ($action === 'toggle') {

            $id = (int)($_POST['id'] ?? 0);

            if ($id <= 0) {
                throw new Exception('Mã học kỳ không hợp lệ!');
            }

            // Kiểm tra học kỳ tồn tại
            $checkStmt = $pdo->prepare(
                "SELECT registration_open
                 FROM semesters
                 WHERE id = ?"
            );
            $checkStmt->execute([$id]);

            $currentStatus = $checkStmt->fetchColumn();

            if ($currentStatus === false) {
                throw new Exception('Không tìm thấy học kỳ!');
            }

            // Đảo trạng thái đăng ký
            $stmt = $pdo->prepare(
                "UPDATE semesters
                 SET registration_open =
                 CASE
                    WHEN registration_open = 1 THEN 0
                    ELSE 1
                 END
                 WHERE id = ?"
            );

            $stmt->execute([$id]);

            $message = 'Đã thay đổi trạng thái đăng ký!';

        } else {
            throw new Exception('Thao tác không hợp lệ!');
        }

    } catch (PDOException $e) {

        $message = 'Không thể thực hiện thao tác. Hãy kiểm tra dữ liệu liên quan.';

    } catch (Exception $e) {

        $message = $e->getMessage();
    }
}

// =========================
// LẤY DANH SÁCH HỌC KỲ
// =========================
$stmt = $pdo->query(
    "SELECT * FROM semesters ORDER BY id DESC"
);

$semesters = $stmt->fetchAll();

// =========================
// LẤY HỌC KỲ CẦN CHỈNH SỬA
// =========================
$editSemester = null;

if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    if ($editId > 0) {

        $stmt = $pdo->prepare(
            "SELECT * FROM semesters WHERE id = ?"
        );

        $stmt->execute([$editId]);
        $editSemester = $stmt->fetch();
    }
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
        <?= htmlspecialchars($_SESSION['full_name'] ?? '') ?>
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

        <!-- FORM CHỈNH SỬA HỌC KỲ -->
        <div class="management-card">

            <h2>Chỉnh sửa học kỳ</h2>

            <form method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="action" value="update">

                <input type="hidden" name="id"
                       value="<?= (int)$editSemester['id'] ?>">

                <p>
                    Tên học kỳ:
                    <input type="text" name="semester_name"
                           maxlength="100"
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

    <?php else: ?>

        <!-- FORM THÊM HỌC KỲ -->
        <div class="management-card">

            <h2>Thêm học kỳ mới</h2>

            <form method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="action" value="add">

                <p>
                    Tên học kỳ:
                    <input type="text" name="semester_name"
                           maxlength="100"
                           placeholder="Ví dụ: Học kỳ 1 năm 2026"
                           required>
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

    <?php endif; ?>

    <!-- DANH SÁCH HỌC KỲ -->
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

                        <td>
                            <?= (int)$semester['id'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($semester['semester_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($semester['start_date'] ?? '') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($semester['end_date'] ?? '') ?>
                        </td>

                        <td>
                            <?= (int)$semester['registration_open'] === 1
                                ? 'Đang mở'
                                : 'Đang đóng' ?>
                        </td>

                        <td>

                            <div class="management-actions">

                                <!-- MỞ / ĐÓNG ĐĂNG KÝ -->
                                <form method="POST">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <input type="hidden" name="action" value="toggle">

                                    <input type="hidden" name="id"
                                           value="<?= (int)$semester['id'] ?>">

                                    <button type="submit">
                                        <?= (int)$semester['registration_open'] === 1
                                            ? 'Đóng đăng ký'
                                            : 'Mở đăng ký' ?>
                                    </button>

                                </form>

                                <!-- XÓA HỌC KỲ -->
                                <form method="POST"
                                      onsubmit="return confirm('Bạn có chắc muốn xóa học kỳ này?');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <input type="hidden" name="action" value="delete">

                                    <input type="hidden" name="id"
                                           value="<?= (int)$semester['id'] ?>">

                                    <button type="submit" class="btn-danger">
                                        Xóa
                                    </button>

                                </form>

                                <!-- SỬA HỌC KỲ -->
                                <a href="semester.php?edit=<?= (int)$semester['id'] ?>">
                                    Sửa
                                </a>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (empty($semesters)): ?>

                    <tr>
                        <td colspan="6">
                            Chưa có học kỳ nào.
                        </td>
                    </tr>

                <?php endif; ?>

            </table>

        </div>

    </div>

</div>

</body>
</html>
