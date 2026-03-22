# LAMP Stack 실시간 모니터링 프로젝트

> Python으로 가상 센서 데이터를 생성 → MySQL 저장 → PHP 대시보드로 실시간 시각화

---

## 1. 프로젝트 개요

| 항목 | 내용 |
|------|------|
| 목적 | LAMP Stack 환경 구축 및 실시간 데이터 모니터링 실습 |
| OS | Ubuntu 24.04 (VMware 가상머신) |
| Stack | Linux + Apache2 + MySQL 8.0 + PHP 8.3 |
| 언어 | Python 3.12, PHP 8.3, SQL |

---

## 2. 전체 시스템 블록도

```mermaid
flowchart TD
    subgraph VM["🖥️ VMware 가상머신 (Ubuntu 24.04)"]
        subgraph LAMP["LAMP Stack"]
            A["🐍 injector.py\n(Python 3)"]
            B[("🐬 MySQL 8.0\nmonitoring_db\n└ sensor_data")]
            C["🌐 Apache2\nWeb Server\n:80"]
            D["🐘 PHP 8.3\nmonitor.php"]
        end
    end

    USER["👤 사용자 브라우저\nhttp://localhost/monitor.php"]

    A -->|"INSERT 2초마다\n온도·습도·기압\nCPU·메모리·상태"| B
    B -->|"SELECT 최근 50건\n+ 5분 집계 통계"| D
    C -->|"PHP 실행"| D
    D -->|"동적 HTML 응답\n(2초 자동 새로고침)"| USER
    USER -->|"HTTP GET"| C

    style VM   fill:#1a1f2e,stroke:#58a6ff,color:#c9d1d9
    style LAMP fill:#161b22,stroke:#30363d,color:#c9d1d9
    style A    fill:#2d4a1e,stroke:#3fb950,color:#c9d1d9
    style B    fill:#1a3a4a,stroke:#58a6ff,color:#c9d1d9
    style C    fill:#3a2a00,stroke:#d29922,color:#c9d1d9
    style D    fill:#3a1a3a,stroke:#bc8cff,color:#c9d1d9
    style USER fill:#1a1a3a,stroke:#79c0ff,color:#c9d1d9
```

---

## 3. 환경 구축 절차

### 3-1. VMware에 Ubuntu 24.04 설치

1. VMware Workstation Player 다운로드 및 설치
2. Ubuntu 24.04 LTS ISO 다운로드
3. 새 가상머신 생성 (RAM 2GB 이상, 디스크 20GB 이상 권장)
4. Ubuntu 설치 완료 후 업데이트

```bash
sudo apt update && sudo apt upgrade -y
```

### 3-2. LAMP Stack 설치

```bash
# Apache2 설치
sudo apt install -y apache2

# MySQL 8.0 설치
sudo apt install -y mysql-server
sudo mysql_secure_installation

# PHP 및 MySQL 확장 설치
sudo apt install -y php php-mysql libapache2-mod-php

# Python MySQL 드라이버 설치
sudo apt install -y python3-pip
pip3 install mysql-connector-python

# 서비스 시작 및 자동 실행 등록
sudo systemctl enable --now apache2 mysql
```

### 3-3. DB 초기화

```bash
sudo mysql -u root -p < db_setup.sql
```

`db_setup.sql`이 수행하는 작업:
- `monitoring_db` 데이터베이스 생성
- `lamp_user` 계정 생성 및 권한 부여
- `sensor_data` 테이블 생성

#### sensor_data 테이블 스키마

| 컬럼 | 타입 | 설명 |
|------|------|------|
| id | INT AUTO_INCREMENT | 기본키 |
| timestamp | DATETIME | 측정 시각 |
| temperature | DECIMAL(5,2) | 온도 (°C) |
| humidity | DECIMAL(5,2) | 습도 (%) |
| pressure | DECIMAL(7,2) | 기압 (hPa) |
| cpu_usage | DECIMAL(5,2) | CPU 사용률 (%) |
| memory_usage | DECIMAL(5,2) | 메모리 사용률 (%) |
| status | VARCHAR(20) | normal / warning / critical |

### 3-4. PHP 파일 배포

```bash
sudo cp monitor.php /var/www/html/monitor.php
sudo chown www-data:www-data /var/www/html/monitor.php
```

### 3-5. 데이터 인젝터 실행

```bash
python3 injector.py
```

- 2초 간격으로 가상 센서 데이터 생성
- 온도 > 40°C 또는 CPU > 85% → **critical**
- 온도 > 33°C 또는 CPU > 65% → **warning**
- 그 외 → **normal**

### 3-6. 모니터링 대시보드 접속

브라우저에서 `http://localhost/monitor.php` 접속
→ 2초마다 자동 새로고침으로 실시간 확인

---

## 4. 파일 구성

```
python-test/
├── injector.py      # 가상 데이터 생성 및 MySQL 저장 (Python)
├── monitor.php      # 실시간 모니터링 대시보드 (PHP)
├── db_setup.sql     # DB/테이블/사용자 초기화 SQL
├── process.md       # 프로젝트 문서 (이 파일)
├── repo_info.txt    # GitHub 저장소 정보
└── README.md        # 프로젝트 소개
```

---

## 5. 동작 흐름 요약

```mermaid
sequenceDiagram
    participant PY  as injector.py
    participant DB  as MySQL (sensor_data)
    participant AP  as Apache2
    participant PHP as monitor.php
    participant BR  as 브라우저

    loop 매 2초
        PY->>DB: INSERT 가상 센서 데이터
    end

    BR->>AP: GET /monitor.php
    AP->>PHP: PHP 실행
    PHP->>DB: SELECT 최근 50건 + 집계
    DB-->>PHP: 결과 반환
    PHP-->>BR: 동적 HTML 응답
    Note over BR: 2초 후 자동 새로고침 반복
```

---

## 6. 상태 판별 기준

| 상태 | 조건 | 표시 색상 |
|------|------|-----------|
| normal | 온도 ≤ 33°C AND CPU ≤ 65% | 🟢 초록 |
| warning | 온도 > 33°C OR CPU > 65% | 🟡 노랑 |
| critical | 온도 > 40°C OR CPU > 85% | 🔴 빨강 |
