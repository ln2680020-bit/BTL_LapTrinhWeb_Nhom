# HỆ THỐNG QUẢN LÝ KHÓA HỌC VÀ ĐĂNG KÝ HỌC PHẦN

## 1. Giới thiệu đề tài

Đây là bài tập lớn môn Lập trình Web với đề tài:

**CHỦ ĐỀ 1: HỆ THỐNG QUẢN LÝ KHÓA HỌC VÀ ĐĂNG KÝ HỌC PHẦN**

Website hỗ trợ nhà trường quản lý khóa học, học kỳ, lớp học phần, tài khoản người dùng và quá trình đăng ký học phần của sinh viên.

## 2. Thành viên nhóm

| STT | Mã sinh viên | Họ và tên |
|---|---|---|
| 1 | 225002006 | Nguyễn Đăng Lâm |
| 2 | 225002033 | Đặng Minh Sơn |
| 3 | 225002053 | Nguyễn Đắc Tùng |
| 4 | 225001982 | Lê Tùng Dương |
| 5 | 225002025 | Khuất Hằng Phương |

## 3. Chức năng của hệ thống

### 3.1. Quản trị viên (Admin)

- Đăng nhập hệ thống.
- Quản lý tài khoản người dùng.
- Quản lý danh sách khóa học.
- Quản lý học kỳ.
- Mở hoặc đóng thời gian đăng ký học phần.
- Quản lý lớp học phần.
- Theo dõi và quản lý thông tin đăng ký học phần.

### 3.2. Giảng viên (Lecturer)

- Đăng nhập hệ thống.
- Xem danh sách lớp học phần được phân công.
- Xem thông tin lớp học phần.
- Xem danh sách sinh viên đăng ký lớp học phần.

### 3.3. Sinh viên (Student)

- Tự đăng ký tài khoản sinh viên.
- Đăng nhập hệ thống.
- Xem danh sách khóa học.
- Xem danh sách lớp học phần đang mở đăng ký.
- Đăng ký lớp học phần.
- Xem lịch học và thời khóa biểu.
- Xem lịch sử đăng ký học phần.
- Hủy đăng ký học phần khi học kỳ còn mở đăng ký.

## 4. Quyền sử dụng hệ thống

- Admin: Tài khoản quản trị được tạo sẵn trong cơ sở dữ liệu.
- Lecturer: Tài khoản do Admin tạo và quản lý.
- Student: Có thể tự đăng ký tài khoản trên website.
- Người chưa đăng nhập không được truy cập các chức năng nội bộ.

## 5. Công nghệ sử dụng

- **Frontend:** HTML, CSS.
- **Backend:** PHP.
- **Cơ sở dữ liệu:** MySQL.
- **Môi trường chạy:** XAMPP.
- **Công cụ phát triển:** Visual Studio Code, Git và GitHub.

## 6. Cấu trúc thư mục

```text
BTL_LapTrinhWeb_Nhom/
│
├── config/
│   └── database.php
│
├── css/
│   └── style.css
│
├── docs/
│   ├── validation.md
│   ├── wireframe.md
│   └── routes.md
│
├── images/
│   └── .gitkeep
│
├── .gitignore
├── README.md
├── about.php
├── account_register.php
├── courses.php
├── database.sql
├── history.php
├── index.php
├── lecturer_sections.php
├── lecturer_students.php
├── login.php
├── logout.php
├── register.php
├── sections.php
├── semester.php
├── timetable.php
└── users.php
```

## 7. Tài liệu thiết kế và phân tích hệ thống

Nhóm xây dựng các tài liệu nhằm mô tả giao diện, quy tắc xử lý dữ liệu và cách tổ chức các trang chức năng.

| Tài liệu | Nội dung |
|---|---|
| [Wireframe](docs/wireframe.md) | Thiết kế bố cục các giao diện chính |
| [Validation](docs/validation.md) | Quy tắc kiểm tra dữ liệu đầu vào |
| [Routes](docs/routes.md) | Danh sách trang PHP và chức năng tương ứng |
## 8. Cơ sở dữ liệu

Tên cơ sở dữ liệu: `quanly_khoahoc`

Hệ thống sử dụng 5 bảng chính:

| Tên bảng | Chức năng |
|---|---|
| users | Lưu thông tin tài khoản người dùng |
| courses | Lưu thông tin khóa học |
| semesters | Quản lý học kỳ |
| class_sections | Quản lý lớp học phần |
| enrollments | Lưu thông tin đăng ký học phần |

File tạo cơ sở dữ liệu và dữ liệu mẫu được đặt tại `database.sql`.

## 9. Hướng dẫn cài đặt và chạy chương trình

### Bước 1: Chuẩn bị môi trường

- Cài đặt XAMPP.
- Khởi động Apache và MySQL.
- Cài đặt Git nếu muốn tải dự án bằng Git.

### Bước 2: Tải mã nguồn

Mở PowerShell và chạy:

```bash
cd C:\xampp\htdocs
git clone https://github.com/ln2680020-bit/BTL_LapTrinhWeb_Nhom.git
```

### Bước 3: Tạo cơ sở dữ liệu

1. Truy cập `http://localhost/phpmyadmin`.
2. Tạo cơ sở dữ liệu có tên `quanly_khoahoc`.
3. Chọn cơ sở dữ liệu vừa tạo.
4. Chọn mục Import.
5. Chọn file `database.sql` trong thư mục dự án.
6. Nhấn Import để nhập dữ liệu.

### Bước 4: Kiểm tra kết nối cơ sở dữ liệu

Mở file `config/database.php` và kiểm tra thông tin kết nối phù hợp với XAMPP:

```php
$host = 'localhost';
$dbname = 'quanly_khoahoc';
$username = 'root';
$password = '';
```

Nếu máy sử dụng thông tin MySQL khác, cần điều chỉnh cho phù hợp.

### Bước 5: Chạy website

Mở trình duyệt và truy cập:

```text
http://localhost/BTL_LapTrinhWeb_Nhom/
```

## 10. Repository GitHub

Mã nguồn dự án được lưu trữ tại:

https://github.com/ln2680020-bit/BTL_LapTrinhWeb_Nhom

---

**Bài tập lớn môn Lập trình Web**




