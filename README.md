# python-test — LAMP Stack 실시간 모니터링

Python으로 가상 센서 데이터를 생성하여 MySQL에 저장하고, PHP 대시보드로 실시간 시각화하는 LAMP Stack 실습 프로젝트입니다.

## 빠른 시작

```bash
# 1. DB 초기화
sudo mysql -u root -p < db_setup.sql

# 2. PHP 파일 배포
sudo cp monitor.php /var/www/html/

# 3. 데이터 인젝터 실행
pip3 install mysql-connector-python
python3 injector.py

# 4. 브라우저에서 확인
# http://localhost/monitor.php
```

## 파일 구성

| 파일 | 설명 |
|------|------|
| `injector.py` | 가상 센서 데이터 생성 → MySQL 저장 (2초 간격) |
| `monitor.php` | 실시간 모니터링 대시보드 (2초 자동 새로고침) |
| `db_setup.sql` | DB/테이블/사용자 초기화 SQL |
| `process.md` | 작업 과정 문서 + Mermaid 시스템 블록도 |
| `repo_info.txt` | GitHub repo명 및 동작 영상 정보 |

## 상세 내용

→ [process.md](process.md) 참고
