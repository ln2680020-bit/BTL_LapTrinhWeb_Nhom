
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giới thiệu nhóm</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f4f8;
            color: #333;
            padding: 35px 15px;
        }

        .container {
            max-width: 950px;
            margin: auto;
        }

        .header {
            background: #174a7e;
            color: white;
            padding: 35px 25px;
            text-align: center;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .header h1 {
            font-size: 27px;
            margin-bottom: 12px;
        }

        .header p {
            font-size: 14px;
            color: #dce8f5;
            line-height: 1.6;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #e2e8f0;
        }

        .card h2 {
            color: #174a7e;
            font-size: 19px;
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 2px solid #eaf0f6;
        }

        .card p {
            font-size: 14px;
            line-height: 1.8;
            color: #555;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th {
            background: #174a7e;
            color: white;
            padding: 13px;
            text-align: left;
        }

        td {
            padding: 13px;
            border-bottom: 1px solid #e5eaf0;
        }

        tr:nth-child(even) {
            background: #f7f9fc;
        }

        .student-id {
            color: #174a7e;
            font-weight: bold;
        }

        .function-list {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .function-item {
            background: #f5f8fc;
            padding: 15px;
            border-left: 4px solid #174a7e;
            border-radius: 5px;
            font-size: 14px;
            line-height: 1.6;
        }

        .back-button {
            display: inline-block;
            background: #174a7e;
            color: white;
            text-decoration: none;
            padding: 12px 22px;
            border-radius: 5px;
            font-size: 14px;
            margin-top: 5px;
        }

        .back-button:hover {
            background: #10375d;
        }

        .footer {
            text-align: center;
            color: #888;
            font-size: 12px;
            margin-top: 25px;
        }

        @media (max-width: 600px) {
            .header h1 {
                font-size: 21px;
            }

            .function-list {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>GIỚI THIỆU NHÓM</h1>
        <p>HỆ THỐNG QUẢN LÝ KHÓA HỌC VÀ ĐĂNG KÝ HỌC PHẦN</p>
        <p>Trường Đại học Thủ đô Hà Nội</p>
    </div>

    <div class="card">
        <h2>1. Thông tin đề tài</h2>
        <p>
            Đề tài: Hệ thống quản lý khóa học và đăng ký học phần.
        </p>
        <p>
            Mục tiêu: Xây dựng website hỗ trợ quản lý khóa học,
            học kỳ, lớp học phần và đăng ký học phần cho sinh viên.
            Hệ thống cũng hỗ trợ giảng viên theo dõi lớp học được phân công.
        </p>
    </div>

    <div class="card">
        <h2>2. Danh sách thành viên</h2>

        <div class="table-wrapper">
            <table>
                <tr>
                    <th style="width: 25%;">Mã sinh viên</th>
                    <th>Họ và tên</th>
                </tr>

                <tr>
                    <td class="student-id">225002006</td>
                    <td>Nguyễn Đăng Lâm</td>
                </tr>

                <tr>
                    <td class="student-id">225002033</td>
                    <td>Đặng Minh Sơn</td>
                </tr>

                <tr>
                    <td class="student-id">225002053</td>
                    <td>Nguyễn Đắc Tùng</td>
                </tr>

                <tr>
                    <td class="student-id">225001982</td>
                    <td>Lê Tùng Dương</td>
                </tr>

                <tr>
                    <td class="student-id">225002025</td>
                    <td>Khuất Hằng Phương</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>3. Chức năng của hệ thống</h2>

        <div class="function-list">
            <div class="function-item">Quản lý tài khoản người dùng.</div>
            <div class="function-item">Quản lý thông tin khóa học.</div>
            <div class="function-item">Quản lý học kỳ.</div>
            <div class="function-item">Quản lý lớp học phần.</div>
            <div class="function-item">Phân công giảng viên.</div>
            <div class="function-item">Đăng ký và hủy học phần.</div>
            <div class="function-item">Xem lịch sử đăng ký.</div>
            <div class="function-item">Xem thời khóa biểu.</div>
            <div class="function-item">Theo dõi danh sách sinh viên theo lớp.</div>
        </div>
    </div>

    <a href="index.php" class="back-button">
        ← Quay lại trang chủ
    </a>

    <div class="footer">
        © 2026 - Hệ thống quản lý khóa học và đăng ký học phần
    </div>

</div>

</body>
</html>
