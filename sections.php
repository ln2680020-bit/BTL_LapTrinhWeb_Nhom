<?php
session_start();

require_once 'config/database.php';

// Chỉ Admin mới được quản lý lớp học phần
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Tạo mã bảo vệ CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
// Xử lý thêm, sửa, xóa lớp học phần
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Yêu cầu không hợp lệ!');
    }

    $action = $_POST['action'] ?? '';

    try {

        // Thêm lớp học phần
        if ($action === 'add') {
            $courseId = (int)($_POST['course_id'] ?? 0);
            $semesterId = (int)($_POST['semester_id'] ?? 0);
            $lecturerId = (int)($_POST['lecturer_id'] ?? 0);
            $sectionCode = trim($_POST['section_code'] ?? '');
            $capacity = (int)($_POST['capacity'] ?? 0);
$studyDay = (int)($_POST['study_day'] ?? 0);
$startPeriod = (int)($_POST['start_period'] ?? 0);
$endPeriod = (int)($_POST['end_period'] ?? 0);
$room = trim($_POST['room'] ?? '');
            if ($courseId <= 0 || $semesterId <= 0 ||
    $lecturerId <= 0 || $sectionCode === '' ||
    $capacity <= 0 || $studyDay < 2 || $studyDay > 8 ||
    $startPeriod <= 0 || $endPeriod < $startPeriod ||
    $room === '') {
                throw new Exception('Thông tin lớp học phần không hợp lệ!');
            }

            $stmt = $pdo->prepare(
    "INSERT INTO class_sections
    (course_id, semester_id, lecturer_id, section_code,
     capacity, status, study_day, start_period, end_period, room)
    VALUES (?, ?, ?, ?, ?, 'open', ?, ?, ?, ?)"
);

$stmt->execute([
    $courseId,
    $semesterId,
    $lecturerId,
    $sectionCode,
    $capacity,
    $studyDay,
    $startPeriod,
    $endPeriod,
    $room
]);

            $message = 'Thêm lớp học phần thành công!';

        // Sửa lớp học phần
        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $courseId = (int)($_POST['course_id'] ?? 0);
            $semesterId = (int)($_POST['semester_id'] ?? 0);
            $lecturerId = (int)($_POST['lecturer_id'] ?? 0);
            $sectionCode = trim($_POST['section_code'] ?? '');
            $capacity = (int)($_POST['capacity'] ?? 0);
$studyDay = (int)($_POST['study_day'] ?? 0);
$startPeriod = (int)($_POST['start_period'] ?? 0);
$endPeriod = (int)($_POST['end_period'] ?? 0);
$room = trim($_POST['room'] ?? '');
            if (
    $id <= 0 ||
    $courseId <= 0 ||
    $semesterId <= 0 ||
    $lecturerId <= 0 ||
    $sectionCode === '' ||
    $capacity <= 0 ||
    $studyDay < 2 ||
    $studyDay > 8 ||
    $startPeriod <= 0 ||
    $endPeriod < $startPeriod ||
    $room === ''
) {
                throw new Exception('Thông tin lớp học phần không hợp lệ!');
            }

            $stmt = $pdo->prepare(
    "UPDATE class_sections
     SET course_id = ?, semester_id = ?, lecturer_id = ?,
         section_code = ?, capacity = ?, study_day = ?,
         start_period = ?, end_period = ?, room = ?
     WHERE id = ?"
);

$stmt->execute([
    $courseId,
    $semesterId,
    $lecturerId,
    $sectionCode,
    $capacity,
    $studyDay,
    $startPeriod,
    $endPeriod,
    $room,
    $id
]);

            $message = 'Cập nhật lớp học phần thành công!';

        // Xóa lớp học phần
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);

            $stmt = $pdo->prepare(
                "DELETE FROM class_sections WHERE id = ?"
            );

            $stmt->execute([$id]);

            $message = 'Xóa lớp học phần thành công!';

        // Mở hoặc khóa lớp học phần
        } elseif ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);

            $stmt = $pdo->prepare(
                "UPDATE class_sections
                 SET status = CASE
                    WHEN status = 'open' THEN 'locked'
                    ELSE 'open'
                 END
                 WHERE id = ?"
            );

            $stmt->execute([$id]);

            $message = 'Đã thay đổi trạng thái lớp học phần!';
        }

    } catch (PDOException $e) {
        $message = 'Không thể thực hiện thao tác. Có thể lớp học phần đã tồn tại hoặc đang có sinh viên đăng ký.';
    } catch (Exception $e) {
        $message = $e->getMessage();
    }
}
// Lấy danh sách khóa học
$courses = $pdo->query(
    "SELECT * FROM courses ORDER BY course_name ASC"
)->fetchAll();

// Lấy danh sách học kỳ
$semesters = $pdo->query(
    "SELECT * FROM semesters ORDER BY id DESC"
)->fetchAll();

// Lấy danh sách giảng viên
$lecturers = $pdo->query(
    "SELECT id, full_name FROM users
     WHERE role = 'lecturer'
     ORDER BY full_name ASC"
)->fetchAll();

// Lấy danh sách lớp học phần
$stmt = $pdo->query(
    "SELECT
        cs.*,
        c.course_code,
        c.course_name,
        s.semester_name,
        u.full_name AS lecturer_name,
        (SELECT COUNT(*) FROM enrollments e
         WHERE e.section_id = cs.id) AS enrolled
     FROM class_sections cs
     JOIN courses c ON cs.course_id = c.id
     JOIN semesters s ON cs.semester_id = s.id
     LEFT JOIN users u ON cs.lecturer_id = u.id
     ORDER BY cs.id DESC"
);

$sections = $stmt->fetchAll();

// Lấy lớp học phần cần chỉnh sửa
$editSection = null;

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];

    $stmt = $pdo->prepare(
        "SELECT * FROM class_sections WHERE id = ?"
    );

    $stmt->execute([$editId]);
    $editSection = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý lớp học phần</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<h1>QUẢN LÝ LỚP HỌC PHẦN</h1>

<p>Xin chào Admin:
    <?= htmlspecialchars($_SESSION['full_name']) ?>
</p>

<p>
    <a href="index.php">Trang chủ</a> |
<a href="semester.php">Quản lý học kỳ</a> |
<a href="courses.php">Quản lý khóa học</a> |
<a href="sections.php">Quản lý lớp học phần</a> |
<a href="users.php">Quản lý người dùng</a> |
<a href="logout.php">Đăng xuất</a>
</p>

<?php if ($message): ?>
    <p><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<?php if ($editSection): ?>

<h2>Chỉnh sửa lớp học phần</h2>

<form method="POST">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="id"
           value="<?= $editSection['id'] ?>">

    <p>Khóa học:
        <select name="course_id" required>
            <?php foreach ($courses as $course): ?>
                <option value="<?= $course['id'] ?>"
                    <?= $course['id'] == $editSection['course_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>Học kỳ:
        <select name="semester_id" required>
            <?php foreach ($semesters as $semester): ?>
                <option value="<?= $semester['id'] ?>"
                    <?= $semester['id'] == $editSection['semester_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($semester['semester_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>Giảng viên:
        <select name="lecturer_id" required>
            <?php foreach ($lecturers as $lecturer): ?>
                <option value="<?= $lecturer['id'] ?>"
                    <?= $lecturer['id'] == $editSection['lecturer_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($lecturer['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>Mã lớp học phần:
        <input type="text" name="section_code"
               value="<?= htmlspecialchars($editSection['section_code']) ?>"
               required>
    </p>

    <p>Sức chứa:
        <input type="number" name="capacity" min="1"
               value="<?= $editSection['capacity'] ?>" required>
    </p>
<p>Thứ học:
    <select name="study_day" required>
        <?php
        $days = [
            2 => 'Thứ 2',
            3 => 'Thứ 3',
            4 => 'Thứ 4',
            5 => 'Thứ 5',
            6 => 'Thứ 6',
            7 => 'Thứ 7',
            8 => 'Chủ nhật'
        ];
        ?>

        <?php foreach ($days as $value => $label): ?>
            <option value="<?= $value ?>"
                <?= $editSection['study_day'] == $value ? 'selected' : '' ?>>
                <?= $label ?>
            </option>
        <?php endforeach; ?>
    </select>
</p>

<p>Tiết bắt đầu:
    <input type="number" name="start_period"
           min="1" max="15"
           value="<?= $editSection['start_period'] ?>"
           required>
</p>

<p>Tiết kết thúc:
    <input type="number" name="end_period"
           min="1" max="15"
           value="<?= $editSection['end_period'] ?>"
           required>
</p>

<p>Phòng học:
    <input type="text" name="room"
           value="<?= htmlspecialchars($editSection['room'] ?? '') ?>"
           required>
</p>
    <button type="submit">Lưu thay đổi</button>
    <a href="sections.php">Hủy</a>
</form>

<hr>

<?php else: ?>

<h2>Thêm lớp học phần mới</h2>

<form method="POST">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="action" value="add">

    <p>Khóa học:
        <select name="course_id" required>
            <option value="">-- Chọn khóa học --</option>
            <?php foreach ($courses as $course): ?>
                <option value="<?= $course['id'] ?>">
                    <?= htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>Học kỳ:
        <select name="semester_id" required>
            <option value="">-- Chọn học kỳ --</option>
            <?php foreach ($semesters as $semester): ?>
                <option value="<?= $semester['id'] ?>">
                    <?= htmlspecialchars($semester['semester_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>Giảng viên:
        <select name="lecturer_id" required>
            <option value="">-- Chọn giảng viên --</option>
            <?php foreach ($lecturers as $lecturer): ?>
                <option value="<?= $lecturer['id'] ?>">
                    <?= htmlspecialchars($lecturer['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>Mã lớp học phần:
        <input type="text" name="section_code"
               placeholder="Ví dụ: WEB101-01" required>
    </p>

    <p>Sức chứa:
        <input type="number" name="capacity" min="1" required>
    </p>
<p>Thứ học:
    <select name="study_day" required>
        <option value="">-- Chọn thứ --</option>
        <option value="2">Thứ 2</option>
        <option value="3">Thứ 3</option>
        <option value="4">Thứ 4</option>
        <option value="5">Thứ 5</option>
        <option value="6">Thứ 6</option>
        <option value="7">Thứ 7</option>
        <option value="8">Chủ nhật</option>
    </select>
</p>

<p>Tiết bắt đầu:
    <input type="number" name="start_period"
           min="1" max="15" required>
</p>

<p>Tiết kết thúc:
    <input type="number" name="end_period"
           min="1" max="15" required>
</p>

<p>Phòng học:
    <input type="text" name="room"
           placeholder="Ví dụ: A203" required>
</p>
    <button type="submit">Thêm lớp học phần</button>
</form>

<?php endif; ?>
<h2>Danh sách lớp học phần</h2>

<table border="1" cellpadding="10" cellspacing="0">
    <tr>
        <th>ID</th>
        <th>Mã lớp</th>
        <th>Khóa học</th>
        <th>Học kỳ</th>
        <th>Giảng viên</th>
        <th>Sức chứa</th>
<th>Thứ học</th>
<th>Tiết học</th>
<th>Phòng học</th>
<th>Đã đăng ký</th>
        <th>Còn trống</th>
        <th>Trạng thái</th>
        <th>Thao tác</th>
    </tr>

    <?php foreach ($sections as $section): ?>
    <tr>
        <td><?= $section['id'] ?></td>

        <td><?= htmlspecialchars($section['section_code']) ?></td>

        <td>
            <?= htmlspecialchars($section['course_code'] . ' - ' . $section['course_name']) ?>
        </td>

        <td><?= htmlspecialchars($section['semester_name']) ?></td>

        <td><?= htmlspecialchars($section['lecturer_name'] ?? 'Chưa phân công') ?></td>

        <td><?= $section['capacity'] ?></td>

<td>
    <?php
    $days = [
        2 => 'Thứ 2',
        3 => 'Thứ 3',
        4 => 'Thứ 4',
        5 => 'Thứ 5',
        6 => 'Thứ 6',
        7 => 'Thứ 7',
        8 => 'Chủ nhật'
    ];
    echo $days[$section['study_day']] ?? 'Chưa xếp lịch';
    ?>
</td>

<td>
    Tiết <?= $section['start_period'] ?> -
    <?= $section['end_period'] ?>
</td>

<td><?= htmlspecialchars($section['room'] ?? '') ?></td>

<td><?= $section['enrolled'] ?></td>

        <td><?= max(0, $section['capacity'] - $section['enrolled']) ?></td>

        <td>
            <?= $section['status'] === 'open' ? 'Đang mở' : 'Đã khóa' ?>
        </td>

        <td>
            <a href="sections.php?edit=<?= $section['id'] ?>">Sửa</a>

            <form method="POST" style="display:inline;">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= $section['id'] ?>">

                <button type="submit">
                    <?= $section['status'] === 'open' ? 'Khóa lớp' : 'Mở lớp' ?>
                </button>
            </form>

            <form method="POST" style="display:inline;"
                  onsubmit="return confirm('Bạn có chắc muốn xóa lớp học phần này?');">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $section['id'] ?>">

                <button type="submit">Xóa</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>

    <?php if (empty($sections)): ?>
        <tr>
            <td colspan="13">Chưa có lớp học phần nào.</td>
        </tr>
    <?php endif; ?>
</table>

</body>
</html> 