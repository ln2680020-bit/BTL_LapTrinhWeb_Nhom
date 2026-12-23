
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

// Xử lý thêm, sửa, xóa và mở/khóa lớp học phần
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Yêu cầu không hợp lệ!');
    }

    $action = $_POST['action'] ?? '';

    try {

        // =========================
        // THÊM LỚP HỌC PHẦN
        // =========================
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

            if (
                $courseId <= 0 ||
                $semesterId <= 0 ||
                $lecturerId <= 0 ||
                $sectionCode === '' ||
                $capacity <= 0 ||
                $studyDay < 1 ||
                $studyDay > 7 ||
                $startPeriod <= 0 ||
                $endPeriod < $startPeriod ||
                $endPeriod > 15 ||
                $room === ''
            ) {
                throw new Exception('Thông tin lớp học phần không hợp lệ!');
            }

            // Thêm lớp học phần
            $stmt = $pdo->prepare(
                "INSERT INTO class_sections
                (
                    course_id,
                    semester_id,
                    lecturer_id,
                    section_code,
                    capacity,
                    status,
                    study_day,
                    start_period,
                    end_period,
                    room
                )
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

        // =========================
        // SỬA LỚP HỌC PHẦN
        // =========================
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
                $studyDay < 1 ||
                $studyDay > 7 ||
                $startPeriod <= 0 ||
                $endPeriod < $startPeriod ||
                $endPeriod > 15 ||
                $room === ''
            ) {
                throw new Exception('Thông tin lớp học phần không hợp lệ!');
            }

            // Kiểm tra số sinh viên đã đăng ký
            $checkStmt = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM enrollments
                 WHERE section_id = ?"
            );

            $checkStmt->execute([$id]);
            $enrolledCount = (int)$checkStmt->fetchColumn();

            // Không cho giảm sức chứa thấp hơn số sinh viên hiện tại
            if ($capacity < $enrolledCount) {
                throw new Exception(
                    "Không thể giảm sức chứa xuống $capacity vì lớp đang có $enrolledCount sinh viên đăng ký!"
                );
            }

            // Cập nhật lớp học phần
            $stmt = $pdo->prepare(
                "UPDATE class_sections
                 SET course_id = ?,
                     semester_id = ?,
                     lecturer_id = ?,
                     section_code = ?,
                     capacity = ?,
                     study_day = ?,
                     start_period = ?,
                     end_period = ?,
                     room = ?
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

        // =========================
        // XÓA LỚP HỌC PHẦN
        // =========================
        } elseif ($action === 'delete') {

            $id = (int)($_POST['id'] ?? 0);

            if ($id <= 0) {
                throw new Exception('Mã lớp học phần không hợp lệ!');
            }

            // Kiểm tra số sinh viên đã đăng ký
            $checkStmt = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM enrollments
                 WHERE section_id = ?"
            );

            $checkStmt->execute([$id]);
            $enrolledCount = (int)$checkStmt->fetchColumn();

            if ($enrolledCount > 0) {

                $message = "Không thể xóa lớp học phần vì đang có $enrolledCount sinh viên đăng ký!";

            } else {

                $stmt = $pdo->prepare(
                    "DELETE FROM class_sections WHERE id = ?"
                );

                $stmt->execute([$id]);

                $message = 'Xóa lớp học phần thành công!';
            }

        // =========================
        // MỞ HOẶC KHÓA LỚP
        // =========================
        } elseif ($action === 'toggle') {

            $id = (int)($_POST['id'] ?? 0);

            if ($id <= 0) {
                throw new Exception('Mã lớp học phần không hợp lệ!');
            }

            $stmt = $pdo->prepare(
                "UPDATE class_sections
                 SET status = CASE
                    WHEN status = 'open' THEN 'locked'
                    ELSE 'open'
                 END
                 WHERE id = ?"
            );

            $stmt->execute([$id]);

            if ($stmt->rowCount() > 0) {
                $message = 'Đã thay đổi trạng thái lớp học phần!';
            } else {
                $message = 'Không tìm thấy lớp học phần!';
            }
        }

    } catch (PDOException $e) {

        $message = 'Không thể thực hiện thao tác. Có thể mã lớp học phần đã tồn tại hoặc dữ liệu đang được sử dụng.';

    } catch (Exception $e) {

        $message = $e->getMessage();
    }
}

// =========================
// LẤY DANH SÁCH KHÓA HỌC
// =========================
$courses = $pdo->query(
    "SELECT * FROM courses ORDER BY course_name ASC"
)->fetchAll();

// =========================
// LẤY DANH SÁCH HỌC KỲ
// =========================
$semesters = $pdo->query(
    "SELECT * FROM semesters ORDER BY id DESC"
)->fetchAll();

// =========================
// LẤY DANH SÁCH GIẢNG VIÊN
// =========================
$lecturers = $pdo->query(
    "SELECT id, full_name
     FROM users
     WHERE role = 'lecturer'
     ORDER BY full_name ASC"
)->fetchAll();

// =========================
// LẤY DANH SÁCH LỚP HỌC PHẦN
// =========================
$stmt = $pdo->query(
    "SELECT
        cs.*,
        c.course_code,
        c.course_name,
        s.semester_name,
        u.full_name AS lecturer_name,
        (
            SELECT COUNT(*)
            FROM enrollments e
            WHERE e.section_id = cs.id
        ) AS enrolled
     FROM class_sections cs
     JOIN courses c ON cs.course_id = c.id
     JOIN semesters s ON cs.semester_id = s.id
     LEFT JOIN users u ON cs.lecturer_id = u.id
     ORDER BY cs.id DESC"
);

$sections = $stmt->fetchAll();

// =========================
// LẤY LỚP HỌC PHẦN CẦN CHỈNH SỬA
// =========================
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

<body class="management-page">

<div class="management-content">

    <h1 class="management-title">QUẢN LÝ LỚP HỌC PHẦN</h1>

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

    <?php if ($editSection): ?>

    <!-- FORM CHỈNH SỬA LỚP HỌC PHẦN -->
    <div class="management-card">

        <h2>Chỉnh sửa lớp học phần</h2>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="action" value="update">

            <input type="hidden" name="id"
                   value="<?= (int)$editSection['id'] ?>">

            <p>Khóa học:
                <select name="course_id" required>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?= (int)$course['id'] ?>"
                            <?= $course['id'] == $editSection['course_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>Học kỳ:
                <select name="semester_id" required>
                    <?php foreach ($semesters as $semester): ?>
                        <option value="<?= (int)$semester['id'] ?>"
                            <?= $semester['id'] == $editSection['semester_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($semester['semester_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>Giảng viên:
                <select name="lecturer_id" required>
                    <?php foreach ($lecturers as $lecturer): ?>
                        <option value="<?= (int)$lecturer['id'] ?>"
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
                       value="<?= (int)$editSection['capacity'] ?>"
                       required>
            </p>

            <p>Thứ học:
                <select name="study_day" required>
                    <?php
                    $days = [
                        1 => 'Chủ nhật',
                        2 => 'Thứ 2',
                        3 => 'Thứ 3',
                        4 => 'Thứ 4',
                        5 => 'Thứ 5',
                        6 => 'Thứ 6',
                        7 => 'Thứ 7'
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
                       value="<?= (int)$editSection['start_period'] ?>"
                       required>
            </p>

            <p>Tiết kết thúc:
                <input type="number" name="end_period"
                       min="1" max="15"
                       value="<?= (int)$editSection['end_period'] ?>"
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

    </div>

    <hr>

    <?php else: ?>

    <!-- FORM THÊM LỚP HỌC PHẦN -->
    <div class="management-card">

        <h2>Thêm lớp học phần mới</h2>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="action" value="add">

            <p>Khóa học:
                <select name="course_id" required>
                    <option value="">-- Chọn khóa học --</option>

                    <?php foreach ($courses as $course): ?>
                        <option value="<?= (int)$course['id'] ?>">
                            <?= htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>Học kỳ:
                <select name="semester_id" required>
                    <option value="">-- Chọn học kỳ --</option>

                    <?php foreach ($semesters as $semester): ?>
                        <option value="<?= (int)$semester['id'] ?>">
                            <?= htmlspecialchars($semester['semester_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>Giảng viên:
                <select name="lecturer_id" required>
                    <option value="">-- Chọn giảng viên --</option>

                    <?php foreach ($lecturers as $lecturer): ?>
                        <option value="<?= (int)$lecturer['id'] ?>">
                            <?= htmlspecialchars($lecturer['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>Mã lớp học phần:
                <input type="text" name="section_code"
                       placeholder="Ví dụ: WEB101-01"
                       required>
            </p>

            <p>Sức chứa:
                <input type="number" name="capacity"
                       min="1" required>
            </p>

            <p>Thứ học:
                <select name="study_day" required>
                    <option value="">-- Chọn thứ --</option>
                    <option value="1">Chủ nhật</option>
                    <option value="2">Thứ 2</option>
                    <option value="3">Thứ 3</option>
                    <option value="4">Thứ 4</option>
                    <option value="5">Thứ 5</option>
                    <option value="6">Thứ 6</option>
                    <option value="7">Thứ 7</option>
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
                       placeholder="Ví dụ: A203"
                       required>
            </p>

            <button type="submit">Thêm lớp học phần</button>

        </form>

    </div>

    <?php endif; ?>

    <!-- DANH SÁCH LỚP HỌC PHẦN -->
    <div class="management-card">

        <h2>Danh sách lớp học phần</h2>

        <div class="management-table">

            <table>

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

                    <td><?= (int)$section['id'] ?></td>

                    <td>
                        <?= htmlspecialchars($section['section_code']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($section['course_code'] . ' - ' . $section['course_name']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($section['semester_name']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($section['lecturer_name'] ?? 'Chưa phân công') ?>
                    </td>

                    <td>
                        <?= (int)$section['capacity'] ?>
                    </td>

                    <td>
                        <?php
                        $days = [
                            1 => 'Chủ nhật',
                            2 => 'Thứ 2',
                            3 => 'Thứ 3',
                            4 => 'Thứ 4',
                            5 => 'Thứ 5',
                            6 => 'Thứ 6',
                            7 => 'Thứ 7'
                        ];

                        echo $days[$section['study_day']] ?? 'Chưa xếp lịch';
                        ?>
                    </td>

                    <td>
                        Tiết <?= (int)$section['start_period'] ?> -
                        <?= (int)$section['end_period'] ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($section['room'] ?? '') ?>
                    </td>

                    <td>
                        <?= (int)$section['enrolled'] ?>
                    </td>

                    <td>
                        <?= max(0, (int)$section['capacity'] - (int)$section['enrolled']) ?>
                    </td>

                    <td>
                        <?= $section['status'] === 'open' ? 'Đang mở' : 'Đã khóa' ?>
                    </td>

                    <td>

                        <a href="sections.php?edit=<?= (int)$section['id'] ?>">
                            Sửa
                        </a>

                        <form method="POST" style="display:inline;">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="action" value="toggle">

                            <input type="hidden" name="id"
                                   value="<?= (int)$section['id'] ?>">

                            <button type="submit">
                                <?= $section['status'] === 'open' ? 'Khóa lớp' : 'Mở lớp' ?>
                            </button>

                        </form>

                        <form method="POST"
                              style="display:inline;"
                              onsubmit="return confirm('Bạn có chắc muốn xóa lớp học phần này?');">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="action" value="delete">

                            <input type="hidden" name="id"
                                   value="<?= (int)$section['id'] ?>">

                            <button type="submit">Xóa</button>

                        </form>

                    </td>

                </tr>

                <?php endforeach; ?>

                <?php if (empty($sections)): ?>
                    <tr>
                        <td colspan="13">
                            Chưa có lớp học phần nào.
                        </td>
                    </tr>
                <?php endif; ?>

            </table>

        </div>

    </div>

</div>

</body>
</html>
