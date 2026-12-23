# QUY TẮC VALIDATION – HỆ THỐNG QUẢN LÝ KHÓA HỌC VÀ ĐĂNG KÝ HỌC PHẦN

## 1. Mục đích

Tài liệu mô tả các quy tắc kiểm tra dữ liệu (Validation) được áp dụng trong hệ thống nhằm đảm bảo dữ liệu nhập vào hợp lệ, hạn chế sai sót và bảo vệ các thao tác của người dùng.

## 2. Quy tắc validation theo chức năng

### 2.1. Đăng ký tài khoản sinh viên

| Trường dữ liệu | Quy tắc kiểm tra |
|---|---|
| Mã sinh viên | Bắt buộc nhập, tối đa 20 ký tự, không được trùng |
| Họ và tên | Bắt buộc nhập, tối đa 100 ký tự |
| Email | Bắt buộc nhập, đúng định dạng email, tối đa 100 ký tự, không được trùng |
| Mật khẩu | Bắt buộc nhập, tối thiểu 6 ký tự |
| Xác nhận mật khẩu | Phải trùng với mật khẩu đã nhập |

Tài khoản đăng ký công khai được gán quyền Student. Người dùng không thể tự đăng ký tài khoản Admin hoặc Lecturer.

### 2.2. Đăng nhập

- Tài khoản và mật khẩu không được để trống.
- Kiểm tra mật khẩu bằng `password_verify()`.
- Chỉ cho phép truy cập khi thông tin đăng nhập hợp lệ.
- Phân quyền truy cập theo vai trò người dùng.

### 2.3. Quản lý khóa học

| Trường dữ liệu | Quy tắc kiểm tra |
|---|---|
| Mã khóa học | Bắt buộc nhập, tối đa 20 ký tự, không trùng |
| Tên khóa học | Bắt buộc nhập, tối đa 150 ký tự |
| Số tín chỉ | Phải là số nguyên dương |

### 2.4. Quản lý học kỳ

- Tên học kỳ bắt buộc nhập và tối đa 100 ký tự.
- Ngày bắt đầu và ngày kết thúc phải đúng định dạng ngày.
- Ngày bắt đầu không được sau ngày kết thúc.
- Không cho phép tạo học kỳ trùng tên.
- Không cho phép xóa học kỳ đang được sử dụng bởi lớp học phần.

### 2.5. Quản lý lớp học phần

| Trường dữ liệu | Quy tắc kiểm tra |
|---|---|
| Khóa học | Phải chọn khóa học hợp lệ |
| Học kỳ | Phải chọn học kỳ hợp lệ |
| Giảng viên | Phải chọn giảng viên hợp lệ |
| Mã lớp học phần | Bắt buộc nhập |
| Sức chứa | Phải lớn hơn 0 |
| Thứ học | Từ 1 đến 7 |
| Tiết bắt đầu | Từ 1 trở lên |
| Tiết kết thúc | Không nhỏ hơn tiết bắt đầu và không vượt quá 15 |
| Phòng học | Không được để trống |

Các quy tắc nghiệp vụ bổ sung:

- Không cho giảm sức chứa xuống thấp hơn số sinh viên đã đăng ký.
- Không cho xóa lớp học phần đã có sinh viên đăng ký.

### 2.6. Đăng ký học phần

Sinh viên chỉ được đăng ký khi đáp ứng các điều kiện:

- Đã đăng nhập bằng tài khoản Student.
- Lớp học phần tồn tại và đang mở đăng ký.
- Học kỳ đang cho phép đăng ký.
- Sinh viên chưa đăng ký lớp học phần đó.
- Lớp học phần chưa đạt sức chứa tối đa.
- Không bị trùng lịch học với lớp đã đăng ký trong cùng học kỳ.

### 2.7. Hủy đăng ký học phần

- Sinh viên chỉ được hủy đăng ký của chính mình.
- Chỉ cho phép hủy khi học kỳ còn mở đăng ký.
- Thao tác được kiểm tra trước khi cập nhật cơ sở dữ liệu.

### 2.8. Quản lý tài khoản người dùng

- Họ tên và email phải hợp lệ.
- Email không được trùng với tài khoản khác.
- Mật khẩu khi tạo tài khoản phải đáp ứng độ dài tối thiểu.
- Không cho phép sửa hoặc xóa tài khoản Admin thông qua chức năng quản lý thông thường.
- Không cho phép Admin tự xóa tài khoản đang đăng nhập.
- Không cho xóa tài khoản đang có dữ liệu liên quan đến lớp học phần hoặc đăng ký học phần.

## 3. Biện pháp bảo mật dữ liệu

- Sử dụng CSRF token để kiểm tra các yêu cầu gửi biểu mẫu.
- Sử dụng `hash_equals()` để so sánh CSRF token.
- Sử dụng `password_hash()` để lưu mật khẩu dưới dạng mã băm.
- Sử dụng `password_verify()` để xác thực mật khẩu.
- Sử dụng Prepared Statements khi truy vấn cơ sở dữ liệu.
- Kiểm tra quyền truy cập theo vai trò Admin, Lecturer và Student.
- Sử dụng `htmlspecialchars()` khi hiển thị dữ liệu do người dùng nhập.

## 4. Kết luận

Các quy tắc validation giúp hệ thống kiểm soát dữ liệu đầu vào, hạn chế lỗi nghiệp vụ và tăng cường bảo mật trong quá trình quản lý khóa học và đăng ký học phần.