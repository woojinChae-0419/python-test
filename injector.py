"""
injector.py - 가상 센서 데이터를 생성하여 MySQL에 주기적으로 저장하는 스크립트
LAMP Stack 실습 프로젝트
"""

import random
import time
import datetime
import mysql.connector
from mysql.connector import Error

# ─── DB 연결 설정 ───────────────────────────────────────────────────────────────
DB_CONFIG = {
    "host": "localhost",
    "user": "lamp_user",
    "password": "lamp_pass",
    "database": "monitoring_db",
}

# ─── 데이터 삽입 간격 (초) ───────────────────────────────────────────────────────
INSERT_INTERVAL = 2


def get_connection():
    """MySQL 연결 반환"""
    return mysql.connector.connect(**DB_CONFIG)


def create_table_if_not_exists(conn):
    """sensor_data 테이블이 없으면 생성"""
    sql = """
    CREATE TABLE IF NOT EXISTS sensor_data (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        timestamp   DATETIME        NOT NULL,
        temperature DECIMAL(5, 2)   NOT NULL COMMENT '온도 (°C)',
        humidity    DECIMAL(5, 2)   NOT NULL COMMENT '습도 (%)',
        pressure    DECIMAL(7, 2)   NOT NULL COMMENT '기압 (hPa)',
        cpu_usage   DECIMAL(5, 2)   NOT NULL COMMENT 'CPU 사용률 (%)',
        memory_usage DECIMAL(5, 2)  NOT NULL COMMENT '메모리 사용률 (%)',
        status      VARCHAR(20)     NOT NULL COMMENT 'normal / warning / critical'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    """
    cursor = conn.cursor()
    cursor.execute(sql)
    conn.commit()
    cursor.close()
    print("[DB] sensor_data 테이블 준비 완료")


def generate_sensor_data():
    """가상 센서 데이터 생성"""
    temperature  = round(random.uniform(20.0, 45.0), 2)
    humidity     = round(random.uniform(30.0, 90.0), 2)
    pressure     = round(random.uniform(990.0, 1030.0), 2)
    cpu_usage    = round(random.uniform(5.0, 95.0), 2)
    memory_usage = round(random.uniform(20.0, 85.0), 2)

    # 상태 분류
    if temperature > 40 or cpu_usage > 85:
        status = "critical"
    elif temperature > 33 or cpu_usage > 65:
        status = "warning"
    else:
        status = "normal"

    return {
        "timestamp":    datetime.datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        "temperature":  temperature,
        "humidity":     humidity,
        "pressure":     pressure,
        "cpu_usage":    cpu_usage,
        "memory_usage": memory_usage,
        "status":       status,
    }


def insert_data(conn, data):
    """데이터 1행 삽입"""
    sql = """
    INSERT INTO sensor_data
        (timestamp, temperature, humidity, pressure, cpu_usage, memory_usage, status)
    VALUES
        (%(timestamp)s, %(temperature)s, %(humidity)s,
         %(pressure)s, %(cpu_usage)s, %(memory_usage)s, %(status)s)
    """
    cursor = conn.cursor()
    cursor.execute(sql, data)
    conn.commit()
    cursor.close()


def main():
    print("=" * 55)
    print("  LAMP Stack 모니터링 데이터 인젝터 시작")
    print("=" * 55)

    try:
        conn = get_connection()
        print("[DB] MySQL 연결 성공")
        create_table_if_not_exists(conn)

        count = 0
        while True:
            data = generate_sensor_data()
            insert_data(conn, data)
            count += 1
            print(
                f"[{count:05d}] {data['timestamp']} | "
                f"Temp={data['temperature']:5.1f}°C | "
                f"Hum={data['humidity']:5.1f}% | "
                f"CPU={data['cpu_usage']:5.1f}% | "
                f"Status={data['status']}"
            )
            time.sleep(INSERT_INTERVAL)

    except KeyboardInterrupt:
        print("\n[종료] 사용자가 중지했습니다.")
    except Error as e:
        print(f"[ERROR] DB 오류: {e}")
    finally:
        if "conn" in locals() and conn.is_connected():
            conn.close()
            print("[DB] 연결 종료")


if __name__ == "__main__":
    main()
