# WIREFRAME – HỆ THỐNG QUẢN LÝ KHÓA HỌC VÀ ĐĂNG KÝ HỌC PHẦN

## 1. Giới thiệu

Tài liệu mô tả bố cục các giao diện chính của hệ thống quản lý khóa học và đăng ký học phần. Giao diện được thiết kế đơn giản, dễ sử dụng và phù hợp với từng nhóm người dùng.

Hệ thống có 3 nhóm người dùng chính: Admin, Lecturer và Student.

## 2. Giao diện đăng nhập

**Mục đích:** Cho phép người dùng đăng nhập vào hệ thống.

**Các thành phần:**
- Tiêu đề hệ thống.
- Ô nhập tên đăng nhập.
- Ô nhập mật khẩu.
- Nút Đăng nhập.
- Liên kết đăng ký tài khoản sinh viên.

**Bố cục dự kiến:**

```text
+--------------------------------------+
|       QUẢN LÝ KHÓA HỌC                |
|                                      |
|       Tên đăng nhập: [__________]    |
|       Mật khẩu:      [__________]    |
|                                      |
|            [ Đăng nhập ]             |
|                                      |
|       Đăng ký tài khoản sinh viên    |
+--------------------------------------+
```

## 3. Giao diện quản trị Admin

**Mục đích:** Quản lý dữ liệu và hoạt động của hệ thống.

**Các thành phần chính:**
- Menu quản lý.
- Quản lý tài khoản người dùng.
- Quản lý khóa học.
- Quản lý học kỳ.
- Quản lý lớp học phần.
- Quản lý đăng ký học phần.

**Bố cục dự kiến:**

```text
+------------------------------------------------+
|       HỆ THỐNG QUẢN LÝ KHÓA HỌC                |
+------------------------------------------------+
| Menu: Người dùng | Khóa học | Học kỳ | Lớp HP  |
+------------------------------------------------+
|                                                |
|              NỘI DUNG QUẢN LÝ                  |
|                                                |
|  [Thông tin cần nhập hoặc chỉnh sửa]           |
|                                                |
|  [Thêm] [Cập nhật] [Xóa]                       |
|                                                |
|  Danh sách dữ liệu                             |
|  ------------------------------------------    |
|  | Mã | Tên | Thông tin | Thao tác |           |
|  ------------------------------------------    |
+------------------------------------------------+
```

## 4. Giao diện sinh viên Student

**Mục đích:** Cho phép sinh viên tìm kiếm, đăng ký và theo dõi học phần.

**Các thành phần chính:**
- Danh sách khóa học.
- Danh sách lớp học phần đang mở đăng ký.
- Chức năng đăng ký học phần.
- Thời khóa biểu.
- Lịch sử đăng ký học phần.

**Bố cục dự kiến:**

```text
+------------------------------------------------+
|              TRANG SINH VIÊN                   |
+------------------------------------------------+
| Khóa học | Đăng ký học phần | Thời khóa biểu   |
| Lịch sử đăng ký                                |
+------------------------------------------------+
|                                                |
|              DANH SÁCH LỚP HỌC PHẦN            |
|                                                |
|  Mã lớp | Tên khóa học | Học kỳ | Sức chứa     |
|  ------------------------------------------    |
|  Lớp học phần 1                 [Đăng ký]       |
|  Lớp học phần 2                 [Đăng ký]       |
+------------------------------------------------+
```

## 5. Giao diện giảng viên Lecturer

**Mục đích:** Cho phép giảng viên theo dõi lớp học phần được phân công.

**Các thành phần chính:**
- Danh sách lớp học phần được phân công.
- Thông tin chi tiết lớp học phần.
- Danh sách sinh viên đã đăng ký.

**Bố cục dự kiến:**

```text
+------------------------------------------------+
|              TRANG GIẢNG VIÊN                  |
+------------------------------------------------+
| Danh sách lớp học phần | Danh sách sinh viên   |
+------------------------------------------------+
|                                                |
|          CÁC LỚP HỌC PHẦN ĐƯỢC PHÂN CÔNG       |
|                                                |
|  Mã lớp | Tên khóa học | Học kỳ                |
|  ------------------------------------------    |
|  Lớp học phần 1                 [Xem]           |
|  Lớp học phần 2                 [Xem]           |
+------------------------------------------------+
```

## 6. Giao diện đăng ký tài khoản sinh viên

**Mục đích:** Cho phép sinh viên tự tạo tài khoản để sử dụng hệ thống.

**Các thành phần:**
- Mã sinh viên.
- Họ và tên.
- Email.
- Mật khẩu.
- Xác nhận mật khẩu.
- Nút đăng ký tài khoản.

## 7. Kết luận

Các wireframe trên thể hiện bố cục cơ bản của những giao diện quan trọng trong hệ thống. Đây là cơ sở để xây dựng và kiểm tra giao diện khi triển khai website.