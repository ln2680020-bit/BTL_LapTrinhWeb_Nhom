
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once __DIR__ . '/config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Chỉ sinh viên được sử dụng chức năng này
if ($_SESSION['role'] !== 'student') {
    die('Bạn không có quyền truy cập trang này!');
}

$student_id = $_SESSION['user_id'];
$message = '';
$messageType = '';

// Tạo mã bảo mật CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Xử lý hủy đăng ký
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $enrollment_id = (int)($_POST['enrollment_id'] ?? 0);

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $message = 'Yêu cầu không hợp lệ!';
        $messageType = 'error';

    } elseif ($enrollment_id <= 0) {
        $message = 'Thông tin học phần không hợp lệ!';
        $messageType = 'error';

    } else {
        try {
            $pdo->beginTransaction();

            // Lấy thông tin đăng ký của sinh viên
            $sql = "
                SELECT e.id, sem.registration_open
                FROM enrollments e
                JOIN class_sections cs ON e.section_id = cs.id
                JOIN semesters sem ON cs.semester_id = sem.id
                WHERE e.id = :enrollment_id
                AND e.student_id = :student_id
                FOR UPDATE
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'enrollment_id' => $enrollment_id,
                'student_id' => $student_id
            ]);

            $enrollment = $stmt->fetch();

            if (!$enrollment) {
                throw new Exception('Không tìm thấy đăng ký này!');

            } elseif ((int)$enrollment['registration_open'] !== 1) {
                throw new Exception('Đã hết thời gian cho phép hủy đăng ký!');

            } else {
                // Chỉ xóa đăng ký của chính sinh viên đang đăng nhập
                $delete = $pdo->prepare("
                    DELETE FROM enrollments
                    WHERE id = :id AND student_id = :student_id
                ");

                $delete->execute([
                    'id' => $enrollment_id,
                    'student_id' => $student_id
                ]);

                $pdo->commit();

                $message = 'Hủy đăng ký học phần thành công!';
                $messageType = 'success';
            }

            if ($pdo->inTransaction()) {
                $pdo->commit();
            }

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Lấy danh sách học phần đã đăng ký
$sql = "
    SELECT
        e.id AS enrollment_id,
        e.registered_at,
        c.course_code,
        c.course_name,
        c.credits,
        cs.section_code,
        sem.semester_name,
        sem.registration_open
    FROM enrollments e
    JOIN class_sections cs ON e.section_id = cs.id
    JOIN courses c ON cs.course_id = c.id
    JOIN semesters sem ON cs.semester_id = sem.id
    WHERE e.student_id = :student_id
    ORDER BY e.registered_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['student_id' => $student_id]);
$enrollments = $stmt->fetchAll();

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử đăng ký học phần</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            background: #f1f4f8;
            color: #333;
        }

        .header {
            background: #174a7e;
            color: white;
            padding: 20px 30px;
        }

        .header h2 {
            margin: 0 0 8px;
            font-size: 20px;
        }

        .header p {
            margin: 0;
            font-size: 13px;
            color: #d8e6f4;
        }

        .container {
            max-width: 1150px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #174a7e;
            text-decoration: none;
        }

        .content {
            background: white;
            padding: 25px;
            border-radius: 7px;
            border: 1px solid #e5eaf0;
        }

        h1 {
            color: #174a7e;
            font-size: 23px;
            margin-top: 0;
        }

        .message {
            padding: 13px;
            margin-bottom: 18px;
            border-radius: 5px;
        }

        .success {
            background: #e5f5e9;
            color: #217a3c;
        }

        .error {
            background: #fdeaea;
            color: #b52b2b;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 13px 10px;
            border-bottom: 1px solid #e5eaf0;
            text-align: left;
            font-size: 14px;
        }

        th {
            background: #eaf2fa;
            color: #174a7e;
        }

        .cancel-button {
            border: none;
            background: #c0392b;
            color: white;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
        }

        .cancel-button:hover {
            background: #962d22;
        }

        .closed {
            color: #888;
            font-size: 13px;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #777;
        }

        .register-link {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 16px;
            background: #174a7e;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        @media (max-width: 600px) {
            .header {
                padding: 18px;
            }

            .content {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<header class="header">
    <h2>HỆ THỐNG QUẢN LÝ KHÓA HỌC</h2>
    <p>Trường Đại học Thủ đô Hà Nội</p>
</header>

<div class="container">

    <a href="index.php" class="back">← Quay lại trang chủ</a>

    <div class="content">

        <h1>Lịch sử đăng ký học phần</h1>

        <?php if ($message !== ''): ?>
            <div class="message <?= h($messageType) ?>">
                <?= h($message) ?>
            </div>
        <?php endif; ?>

        <?php if (count($enrollments) > 0): ?>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Mã học phần</th>
                            <th>Tên học phần</th>
                            <th>Tín chỉ</th>
                            <th>Lớp học phần</th>
                            <th>Học kỳ</th>
                            <th>Ngày đăng ký</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($enrollments as $index => $item): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= h($item['course_code']) ?></td>
                                <td><?= h($item['course_name']) ?></td>
                                <td><?= h($item['credits']) ?></td>
                                <td><?= h($item['section_code']) ?></td>
                                <td><?= h($item['semester_name']) ?></td>
                                <td>
                                    <?= date(
                                        'd/m/Y H:i',
                                        strtotime($item['registered_at'])
                                    ) ?>
                                </td>
                                <td>
                                    <?php if ((int)$item['registration_open'] === 1): ?>

                                        <form method="POST"
                                              onsubmit="return confirm('Bạn có chắc chắn muốn hủy học phần này?');">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= h($_SESSION['csrf_token']) ?>">

                                            <input type="hidden"
                                                   name="enrollment_id"
                                                   value="<?= h($item['enrollment_id']) ?>">

                                            <button type="submit" class="cancel-button">
                                                Hủy đăng ký
                                            </button>
                                        </form>

                                    <?php else: ?>
                                        <span class="closed">Đã hết hạn hủy</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty">
                Bạn chưa đăng ký học phần nào.
                <br>
                <a href="register.php" class="register-link">
                    Đến trang đăng ký học phần
                </a>
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
