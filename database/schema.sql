
-- =====================================================
-- DATABASE: quanly_khoahoc
-- Chuc nang: Quan ly khoa hoc va dang ky hoc phan
-- =====================================================

CREATE TABLE users (
    id INT(11) NOT NULL AUTO_INCREMENT,
    student_code VARCHAR(20) DEFAULT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'student', 'lecturer')
        NOT NULL DEFAULT 'student',
    PRIMARY KEY (id),
    UNIQUE KEY email (email),
    UNIQUE KEY student_code (student_code)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE courses (
    id INT(11) NOT NULL AUTO_INCREMENT,
    course_code VARCHAR(20) NOT NULL,
    course_name VARCHAR(150) NOT NULL,
    credits INT(11) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY course_code (course_code)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE semesters (
    id INT(11) NOT NULL AUTO_INCREMENT,
    semester_name VARCHAR(100) NOT NULL,
    start_date DATE DEFAULT NULL,
    end_date DATE DEFAULT NULL,
    registration_open TINYINT(1) DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE class_sections (
    id INT(11) NOT NULL AUTO_INCREMENT,
    course_id INT(11) NOT NULL,
    semester_id INT(11) NOT NULL,
    lecturer_id INT(11) DEFAULT NULL,
    section_code VARCHAR(30) NOT NULL,
    capacity INT(11) NOT NULL,
    status ENUM('open', 'locked') DEFAULT 'open',
    study_day TINYINT(4) DEFAULT NULL,
    start_period TINYINT(4) DEFAULT NULL,
    end_period TINYINT(4) DEFAULT NULL,
    room VARCHAR(50) DEFAULT NULL,
    PRIMARY KEY (id),
    KEY course_id (course_id),
    KEY semester_id (semester_id),
    KEY lecturer_id (lecturer_id),
    CONSTRAINT class_sections_ibfk_1
        FOREIGN KEY (course_id) REFERENCES courses(id),
    CONSTRAINT class_sections_ibfk_2
        FOREIGN KEY (semester_id) REFERENCES semesters(id),
    CONSTRAINT class_sections_ibfk_3
        FOREIGN KEY (lecturer_id) REFERENCES users(id)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE enrollments (
    id INT(11) NOT NULL AUTO_INCREMENT,
    student_id INT(11) NOT NULL,
    section_id INT(11) NOT NULL,
    registered_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY student_id (student_id, section_id),
    KEY section_id (section_id),
    CONSTRAINT enrollments_ibfk_1
        FOREIGN KEY (student_id) REFERENCES users(id),
    CONSTRAINT enrollments_ibfk_2
        FOREIGN KEY (section_id) REFERENCES class_sections(id)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
