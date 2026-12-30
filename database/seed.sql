
-- =====================================================
-- DU LIEU MAU: QUAN LY KHOA HOC
-- Mat khau tat ca tai khoan demo: Demo@123
-- =====================================================

-- 1. Tai khoan
INSERT INTO users
(id, student_code, full_name, email, password, role)
VALUES
(1, NULL, 'Quan tri vien Demo',
 'admin.demo@gmail.com',
 '$2y$12$2pOAPagScKoR/qTqdMm/ge2ld3k4QZOTBNMDanyYiavrPX4L2ElVO',
 'admin'),

(2, NULL, 'Giang vien Demo 1',
 'giangvien1.demo@gmail.com',
 '$2y$12$2pOAPagScKoR/qTqdMm/ge2ld3k4QZOTBNMDanyYiavrPX4L2ElVO',
 'lecturer'),

(3, NULL, 'Giang vien Demo 2',
 'giangvien2.demo@gmail.com',
 '$2y$12$2pOAPagScKoR/qTqdMm/ge2ld3k4QZOTBNMDanyYiavrPX4L2ElVO',
 'lecturer'),

(4, 'SV2026001', 'Nguyen Van Demo',
 'sinhvien.demo@gmail.com',
'$2y$12$2pOAPagScKoR/qTqdMm/ge2ld3k4QZOTBNMDanyYiavrPX4L2ElVO'
 'student'),

(5, 'SV2026002', 'Tran Thi Demo',
 'sinhvien2.demo@gmail.com',
 '$2y$12$2pOAPagScKoR/qTqdMm/ge2ld3k4QZOTBNMDanyYiavrPX4L2ElVO',
 'student'),

(6, 'SV2026003', 'Le Van Demo',
 'sinhvien3.demo@gmail.com',
 '$2y$12$2pOAPagScKoR/qTqdMm/ge2ld3k4QZOTBNMDanyYiavrPX4L2ElVO',
 'student');

-- 2. Mon hoc
INSERT INTO courses
(id, course_code, course_name, credits)
VALUES
(1, 'WEB101', 'Lap trinh Web', 3),
(2, 'JAVA101', 'Lap trinh Java', 3),
(3, 'DB101', 'Co so du lieu', 3);

-- 3. Hoc ky
INSERT INTO semesters
(id, semester_name, start_date, end_date, registration_open)
VALUES
(1, 'Hoc ky 1 nam hoc 2026-2027',
 '2026-09-01', '2027-01-31', 1),
(2, 'Hoc ky 2 nam hoc 2026-2027',
 '2027-02-15', '2027-06-30', 0);

-- 4. Lop hoc phan
INSERT INTO class_sections
(id, course_id, semester_id, lecturer_id,
 section_code, capacity, status,
 study_day, start_period, end_period, room)
VALUES
(1, 1, 1, 2, 'WEB101-A', 40, 'open', 2, 1, 3, '208'),
(2, 2, 1, 3, 'JAVA101-A', 35, 'open', 3, 1, 3, '209'),
(3, 3, 1, 2, 'DB101-A', 40, 'open', 5, 4, 6, '210'),
(4, 1, 2, 3, 'WEB101-B', 40, 'open', 4, 1, 3, '211');

-- 5. Dang ky hoc phan
INSERT INTO enrollments
(id, student_id, section_id)
VALUES
(1, 4, 1),
(2, 4, 2),
(3, 4, 3),
(4, 5, 1),
(5, 5, 3),
(6, 6, 2);
