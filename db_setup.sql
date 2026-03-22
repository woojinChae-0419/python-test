-- ============================================================
-- db_setup.sql
-- LAMP Stack 모니터링 프로젝트 - DB/사용자 초기 설정
-- MySQL 8.0 / MariaDB 10.x 호환
-- ============================================================

-- 1. 데이터베이스 생성
CREATE DATABASE IF NOT EXISTS monitoring_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- 2. 전용 사용자 생성 및 권한 부여
CREATE USER IF NOT EXISTS 'lamp_user'@'localhost' IDENTIFIED BY 'lamp_pass';
GRANT ALL PRIVILEGES ON monitoring_db.* TO 'lamp_user'@'localhost';
FLUSH PRIVILEGES;

-- 3. sensor_data 테이블 생성
USE monitoring_db;

CREATE TABLE IF NOT EXISTS sensor_data (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    timestamp    DATETIME       NOT NULL,
    temperature  DECIMAL(5, 2)  NOT NULL COMMENT '온도 (°C)',
    humidity     DECIMAL(5, 2)  NOT NULL COMMENT '습도 (%)',
    pressure     DECIMAL(7, 2)  NOT NULL COMMENT '기압 (hPa)',
    cpu_usage    DECIMAL(5, 2)  NOT NULL COMMENT 'CPU 사용률 (%)',
    memory_usage DECIMAL(5, 2)  NOT NULL COMMENT '메모리 사용률 (%)',
    status       VARCHAR(20)    NOT NULL COMMENT 'normal / warning / critical',
    INDEX idx_timestamp (timestamp),
    INDEX idx_status    (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SELECT 'DB 설정 완료!' AS result;
