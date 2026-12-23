# ROUTES – DANH SÁCH ĐƯỜNG DẪN HỆ THỐNG

## 1. Giới thiệu

Tài liệu mô tả các trang PHP và chức năng tương ứng trong hệ thống quản lý khóa học và đăng ký học phần.

## 2. Danh sách các trang

| File PHP | Chức năng | Đối tượng sử dụng |
|---|---|---|
| `index.php` | Trang chính của hệ thống | Tất cả |
| `login.php` | Đăng nhập | Tất cả |
| `logout.php` | Đăng xuất | Người đã đăng nhập |
| `account_register.php` | Đăng ký tài khoản sinh viên | Khách |
| `about.php` | Giới thiệu hệ thống | Tất cả |
| `users.php` | Quản lý tài khoản người dùng | Admin |
| `courses.php` | Quản lý khóa học | Admin |
| `semester.php` | Quản lý học kỳ | Admin |
| `sections.php` | Quản lý lớp học phần | Admin |
| `register.php` | Đăng ký học phần | Student |
| `history.php` | Xem lịch sử đăng ký và hủy đăng ký | Student |
| `timetable.php` | Xem thời khóa biểu | Student |
| `lecturer_sections.php` | Xem lớp học phần được phân công | Lecturer |
| `lecturer_students.php` | Xem danh sách sinh viên trong lớp | Lecturer |

## 3. Các đường dẫn chính

### 3.1. Nhóm khách

- `login.php`: Đăng nhập vào hệ thống.
- `account_register.php`: Tạo tài khoản sinh viên.
- `about.php`: Xem thông tin giới thiệu.

### 3.2. Nhóm Admin

- `users.php`: Quản lý người dùng.
- `courses.php`: Quản lý khóa học.
- `semester.php`: Quản lý học kỳ.
- `sections.php`: Quản lý lớp học phần.

### 3.3. Nhóm Student

- `register.php`: Đăng ký lớp học phần.
- `history.php`: Theo dõi lịch sử đăng ký.
- `timetable.php`: Xem thời khóa biểu.

### 3.4. Nhóm Lecturer

- `lecturer_sections.php`: Xem các lớp được phân công.
- `lecturer_students.php`: Xem sinh viên đã đăng ký lớp.

## 4. Cấu hình hệ thống

| File | Chức năng |
|---|---|
| `config/database.php` | Kết nối cơ sở dữ liệu MySQL |
| `database.sql` | Tạo cấu trúc và dữ liệu ban đầu cho cơ sở dữ liệu |
| `css/style.css` | Định dạng giao diện website |

## 5. Quy tắc truy cập

- Khách chỉ được truy cập các trang công khai.
- Admin được phép quản lý dữ liệu hệ thống.
- Student được phép sử dụng các chức năng dành cho sinh viên.
- Lecturer được phép xem lớp học phần và danh sách sinh viên được phân công.
- Các trang nội bộ phải kiểm tra đăng nhập và quyền truy cập trước khi xử lý.

## 6. Kết luận

Tài liệu giúp nhóm xác định các trang chức năng, vai trò người sử dụng và cách tổ chức hệ thống PHP.