<?php
/**
 * monitor.php
 * LAMP Stack 실습 - 실시간 센서 데이터 모니터링 대시보드
 * sensor_data 테이블의 최근 데이터를 표로 표시하고 2초마다 자동 새로고침
 */

// ── DB 연결 정보 ─────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'lamp_user');
define('DB_PASS', 'lamp_pass');
define('DB_NAME', 'monitoring_db');

// ── DB 연결 ──────────────────────────────────────────────────
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("<p style='color:red'>DB 연결 실패: " . htmlspecialchars($conn->connect_error) . "</p>");
}
$conn->set_charset("utf8mb4");

// ── 최근 50건 조회 ────────────────────────────────────────────
$result = $conn->query(
    "SELECT * FROM sensor_data ORDER BY id DESC LIMIT 50"
);

// ── 요약 통계 ─────────────────────────────────────────────────
$stats = $conn->query(
    "SELECT
        COUNT(*)                    AS total,
        ROUND(AVG(temperature),2)   AS avg_temp,
        ROUND(AVG(humidity),2)      AS avg_hum,
        ROUND(AVG(cpu_usage),2)     AS avg_cpu,
        SUM(status='critical')      AS critical_cnt,
        SUM(status='warning')       AS warning_cnt
     FROM sensor_data
     WHERE timestamp >= NOW() - INTERVAL 5 MINUTE"
)->fetch_assoc();

$conn->close();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta http-equiv="refresh" content="2">          <!-- 2초 자동 새로고침 -->
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>실시간 센서 모니터링</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #0d1117; color: #c9d1d9;
    padding: 20px;
  }
  h1 { color: #58a6ff; margin-bottom: 16px; font-size: 1.6rem; }
  .updated { font-size: .8rem; color: #8b949e; margin-bottom: 20px; }

  /* 요약 카드 */
  .cards { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 24px; }
  .card {
    background: #161b22; border: 1px solid #30363d;
    border-radius: 8px; padding: 14px 20px; min-width: 140px;
  }
  .card .label { font-size: .75rem; color: #8b949e; margin-bottom: 4px; }
  .card .value { font-size: 1.5rem; font-weight: bold; color: #58a6ff; }
  .card.critical .value { color: #f85149; }
  .card.warning  .value { color: #d29922; }

  /* 테이블 */
  table { width: 100%; border-collapse: collapse; font-size: .85rem; }
  th {
    background: #161b22; color: #8b949e;
    padding: 8px 12px; text-align: left;
    border-bottom: 1px solid #30363d;
    position: sticky; top: 0;
  }
  td { padding: 7px 12px; border-bottom: 1px solid #21262d; }
  tr:hover td { background: #161b22; }

  .status-normal   { color: #3fb950; font-weight: bold; }
  .status-warning  { color: #d29922; font-weight: bold; }
  .status-critical { color: #f85149; font-weight: bold; }

  .badge {
    display: inline-block; padding: 2px 8px;
    border-radius: 12px; font-size: .75rem; font-weight: bold;
  }
  .badge-normal   { background:#1a3a22; color:#3fb950; }
  .badge-warning  { background:#3a2a00; color:#d29922; }
  .badge-critical { background:#3a0a0a; color:#f85149; }
</style>
</head>
<body>

<h1>📡 실시간 센서 모니터링 대시보드</h1>
<p class="updated">최종 업데이트: <?= date('Y-m-d H:i:s') ?> &nbsp;|&nbsp; 2초마다 자동 새로고침</p>

<!-- 요약 카드 -->
<div class="cards">
  <div class="card">
    <div class="label">최근 5분 수집 건수</div>
    <div class="value"><?= htmlspecialchars($stats['total'] ?? 0) ?></div>
  </div>
  <div class="card">
    <div class="label">평균 온도 (°C)</div>
    <div class="value"><?= htmlspecialchars($stats['avg_temp'] ?? '-') ?></div>
  </div>
  <div class="card">
    <div class="label">평균 습도 (%)</div>
    <div class="value"><?= htmlspecialchars($stats['avg_hum'] ?? '-') ?></div>
  </div>
  <div class="card">
    <div class="label">평균 CPU (%)</div>
    <div class="value"><?= htmlspecialchars($stats['avg_cpu'] ?? '-') ?></div>
  </div>
  <div class="card critical">
    <div class="label">Critical 건수</div>
    <div class="value"><?= htmlspecialchars($stats['critical_cnt'] ?? 0) ?></div>
  </div>
  <div class="card warning">
    <div class="label">Warning 건수</div>
    <div class="value"><?= htmlspecialchars($stats['warning_cnt'] ?? 0) ?></div>
  </div>
</div>

<!-- 데이터 테이블 -->
<table>
  <thead>
    <tr>
      <th>#ID</th>
      <th>시각</th>
      <th>온도 (°C)</th>
      <th>습도 (%)</th>
      <th>기압 (hPa)</th>
      <th>CPU (%)</th>
      <th>메모리 (%)</th>
      <th>상태</th>
    </tr>
  </thead>
  <tbody>
<?php if ($result && $result->num_rows > 0): ?>
  <?php while ($row = $result->fetch_assoc()): ?>
    <?php $cls = htmlspecialchars($row['status']); ?>
    <tr>
      <td><?= htmlspecialchars($row['id']) ?></td>
      <td><?= htmlspecialchars($row['timestamp']) ?></td>
      <td><?= htmlspecialchars($row['temperature']) ?></td>
      <td><?= htmlspecialchars($row['humidity']) ?></td>
      <td><?= htmlspecialchars($row['pressure']) ?></td>
      <td><?= htmlspecialchars($row['cpu_usage']) ?></td>
      <td><?= htmlspecialchars($row['memory_usage']) ?></td>
      <td><span class="badge badge-<?= $cls ?>"><?= strtoupper($cls) ?></span></td>
    </tr>
  <?php endwhile; ?>
<?php else: ?>
    <tr><td colspan="8" style="text-align:center;color:#8b949e;padding:30px">
      데이터가 없습니다. injector.py를 먼저 실행하세요.
    </td></tr>
<?php endif; ?>
  </tbody>
</table>

</body>
</html>
