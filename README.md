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

- **Admin:** Tài khoản quản trị được tạo sẵn trong cơ sở dữ liệu.
- **Lecturer:** Tài khoản do Admin tạo và quản lý.
- **Student:** Có thể tự đăng ký tài khoản trên website.
- Người chưa đăng nhập không được truy cập các chức năng nội bộ.

## 5. Công nghệ sử dụng

- **Frontend:** HTML, CSS.
- **Backend:** PHP.
- **Cơ sở dữ liệu:** MySQL.
- **Môi trường chạy:** XAMPP.
- **Công cụ phát triển:** Visual Studio Code, Git và GitHub.
- **Thư viện giao diện bản đồ:** Không áp dụng.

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
├── database/
│   ├── schema.sql
│   └── seed.sql
│
├── docs/
│   ├── ERD.png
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

Nhóm xây dựng các tài liệu nhằm mô tả giao diện, cấu trúc dữ liệu, quy tắc xử lý và cách tổ chức các trang chức năng.

| Tài liệu | Nội dung |
|---|---|
| [ERD](docs/ERD.png) | Sơ đồ thực thể liên kết của cơ sở dữ liệu |
| [Wireframe](docs/wireframe.md) | Thiết kế bố cục các giao diện chính |
| [Validation](docs/validation.md) | Quy tắc kiểm tra dữ liệu đầu vào |
| [Routes](docs/routes.md) | Danh sách trang PHP và chức năng tương ứng |

## 8. Cơ sở dữ liệu

### 8.1. Thông tin chung

Tên cơ sở dữ liệu: `quanly_khoahoc`

Hệ thống sử dụng 5 bảng chính:

| Tên bảng | Chức năng |
|---|---|
| `users` | Lưu thông tin tài khoản Admin, Giảng viên và Sinh viên |
| `courses` | Lưu thông tin khóa học |
| `semesters` | Quản lý học kỳ |
| `class_sections` | Quản lý lớp học phần |
| `enrollments` | Lưu thông tin đăng ký học phần của sinh viên |

### 8.2. Sơ đồ cơ sở dữ liệu (ERD)

![Sơ đồ ERD](docs/ERD.png)

### 8.3. Các mối quan hệ giữa bảng

- `users` – `class_sections`: Một giảng viên có thể phụ trách nhiều lớp học phần.
- `courses` – `class_sections`: Một khóa học có thể được mở thành nhiều lớp học phần.
- `semesters` – `class_sections`: Một học kỳ có thể có nhiều lớp học phần.
- `users` – `enrollments`: Một sinh viên có thể có nhiều lượt đăng ký học phần.
- `class_sections` – `enrollments`: Một lớp học phần có thể có nhiều sinh viên đăng ký.

Bảng `enrollments` đóng vai trò là bảng liên kết giữa sinh viên và lớp học phần, thể hiện quan hệ nhiều - nhiều giữa hai đối tượng.

### 8.4. Khóa và ràng buộc dữ liệu

- Mỗi bảng có khóa chính (`PRIMARY KEY`) để định danh bản ghi.
- Các bảng liên quan sử dụng khóa ngoại (`FOREIGN KEY`) để đảm bảo tính liên kết dữ liệu.
- Các trường email, mã sinh viên và mã khóa học có ràng buộc duy nhất (`UNIQUE`).
- Cặp `student_id` và `section_id` trong bảng `enrollments` có ràng buộc duy nhất để tránh đăng ký trùng lớp học phần.

### 8.5. Các file SQL

Thư mục `database/` chứa hai file:

| File | Chức năng |
|---|---|
| `schema.sql` | Tạo cấu trúc bảng, khóa chính, khóa ngoại và các ràng buộc |
| `seed.sql` | Thêm dữ liệu mẫu phục vụ kiểm thử và trình diễn |

File `database.sql` ở thư mục gốc được giữ lại làm bản SQL trước đó của dự án.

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
4. Chọn mục **Import**.
5. Chọn file `database/schema.sql` và nhấn Import.
6. Tiếp tục Import file `database/seed.sql`.

**Lưu ý:** Cần nhập `schema.sql` trước `seed.sql` vì dữ liệu mẫu phụ thuộc vào cấu trúc bảng và các khóa ngoại đã được tạo.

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

## 10. Tài khoản demo

Các tài khoản mẫu được tạo trong file `database/seed.sql`.

Mật khẩu dùng chung: `Demo@123`

| Vai trò | Email |
|---|---|
| Admin | admin.demo@gmail.com |
| Giảng viên | giangvien1.demo@gmail.com |
| Giảng viên | giangvien2.demo@gmail.com |
| Sinh viên | sinhvien.demo@gmail.com |
| Sinh viên | sinhvien2.demo@gmail.com |
| Sinh viên | sinhvien3.demo@gmail.com |

Đây là tài khoản phục vụ kiểm thử và trình diễn, không sử dụng làm tài khoản thực tế.

## 11. Repository GitHub

Mã nguồn dự án được lưu trữ tại:

https://github.com/ln2680020-bit/BTL_LapTrinhWeb_Nhom

---

**Bài tập lớn môn Lập trình Web**