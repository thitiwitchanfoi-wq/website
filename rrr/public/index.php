<?php
require_once __DIR__ . '/../src/db.php';

$pdo = get_db_pdo();

function h($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

// Base page and base path for form actions/redirects (path without query)
$page = $_GET['page'] ?? 'home';
$basePath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

// Handle POST actions: add, update, delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  $action = $_POST['action'];
  if ($action === 'add_sale') {
    $sale_date = $_POST['sale_date'] ?? date('Y-m-d');
    $item = trim($_POST['item'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $profit = floatval($_POST['profit'] ?? 0);
      if ($item !== '' && $amount > 0) {
      $stmt = $pdo->prepare('INSERT INTO sales (sale_date, item, amount, profit, created_at) VALUES (?, ?, ?, ?, ? )');
      $stmt->execute([$sale_date, $item, $amount, $profit, date('c')]);
      header('Location: ' . $basePath . '?page=home');
      exit;
    } else {
      $error = 'กรุณากรอกชื่อสินค้าและยอดที่ถูกต้อง';
    }
  } elseif ($action === 'update_sale' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $sale_date = $_POST['sale_date'] ?? date('Y-m-d');
    $item = trim($_POST['item'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $profit = floatval($_POST['profit'] ?? 0);
      if ($item !== '' && $amount > 0) {
      $stmt = $pdo->prepare('UPDATE sales SET sale_date = ?, item = ?, amount = ?, profit = ? WHERE id = ?');
      $stmt->execute([$sale_date, $item, $amount, $profit, $id]);
      header('Location: ' . $basePath . '?page=home');
      exit;
    } else {
      $error = 'กรุณากรอกชื่อสินค้าและยอดที่ถูกต้อง';
    }
  } elseif ($action === 'delete_sale' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $stmt = $pdo->prepare('DELETE FROM sales WHERE id = ?');
    $stmt->execute([$id]);
    header('Location: ' . $basePath . '?page=home');
    exit;
  }
}

// Fetch latest sales
$stmt = $pdo->query('SELECT * FROM sales ORDER BY id DESC LIMIT 100');
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Daily summary (sum sales and profit)
// Recent daily summary (latest 30 days, descending)
$dailyStmt = $pdo->query("SELECT sale_date, SUM(amount) as total_sales, SUM(profit) as total_profit FROM sales GROUP BY sale_date ORDER BY sale_date DESC LIMIT 30");
$daily = $dailyStmt->fetchAll(PDO::FETCH_ASSOC);

// If user requests overview, we'll fetch ALL days aggregated and ordered ascending
$dailyOverview = null;
if (isset($_GET['overview']) && $_GET['overview'] === '1' && ($_GET['page'] ?? '') === 'day') {
  $ovStmt = $pdo->query("SELECT sale_date, SUM(amount) as total_sales, SUM(profit) as total_profit FROM sales GROUP BY sale_date ORDER BY sale_date ASC");
  $dailyOverview = $ovStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Monthly summary (YYYY-MM) (sum sales and profit)
$monthlyStmt = $pdo->query("SELECT substr(sale_date,1,7) as month, SUM(amount) as total_sales, SUM(profit) as total_profit FROM sales GROUP BY month ORDER BY month DESC LIMIT 24");
$monthly = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);

// Details view for a selected day or month
// IMPORTANT: only show details when the corresponding GET param is provided and non-empty.
$detailSales = null;
$detailTitle = null;
if ($page === 'day') {
  if (isset($_GET['date']) && trim($_GET['date']) !== '') {
    $rawDate = trim($_GET['date']);
    // Normalize date: accept YYYY-MM-DD or DD/MM/YYYY from user input
    $selectedDateIso = null;
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
      $selectedDateIso = $rawDate;
    } elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $rawDate)) {
      $dt = DateTime::createFromFormat('d/m/Y', $rawDate);
      if ($dt) {
        $selectedDateIso = $dt->format('Y-m-d');
      }
    } else {
      // try to parse loosely
      $dt = date_create($rawDate);
      if ($dt) $selectedDateIso = $dt->format('Y-m-d');
    }

    if ($selectedDateIso) {
      $dstmt = $pdo->prepare('SELECT * FROM sales WHERE sale_date = ? ORDER BY id DESC');
      $dstmt->execute([$selectedDateIso]);
      $detailSales = $dstmt->fetchAll(PDO::FETCH_ASSOC);
      if (count($detailSales) > 0) {
        $detailTitle = 'รายละเอียดวันที่ ' . htmlspecialchars($selectedDateIso, ENT_QUOTES, 'UTF-8');
      } else {
        // no rows -> treat as no detail to display
        $detailSales = null;
        $detailTitle = null;
      }
    } else {
      // invalid date format -> do not fetch
      $detailSales = null;
      $detailTitle = null;
    }
  } else {
    // no date provided -> do not fetch details (show nothing)
    $detailSales = null;
    $detailTitle = null;
  }
} elseif ($page === 'month') {
  if (isset($_GET['month']) && trim($_GET['month']) !== '') {
    $m = $_GET['month'];
    $mstmt = $pdo->prepare("SELECT * FROM sales WHERE substr(sale_date,1,7) = ? ORDER BY sale_date DESC");
    $mstmt->execute([$m]);
      $detailSales = $mstmt->fetchAll(PDO::FETCH_ASSOC);
      if (count($detailSales) > 0) {
        $detailTitle = 'รายละเอียดเดือน ' . htmlspecialchars($m, ENT_QUOTES, 'UTF-8');
      } else {
        $detailSales = null;
        $detailTitle = null;
      }
  } else {
    // no month provided -> do not fetch details
    $detailSales = null;
    $detailTitle = null;
  }
}

// If editing, fetch the record
$editSale = null;
if ($page === 'edit' && isset($_GET['id'])) {
  $eid = intval($_GET['id']);
  $sstmt = $pdo->prepare('SELECT * FROM sales WHERE id = ? LIMIT 1');
  $sstmt->execute([$eid]);
  $editSale = $sstmt->fetch(PDO::FETCH_ASSOC) ?: null;
  if (!$editSale) {
    $page = 'home';
  }
}

?><!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>บันทึกการขาย</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <link href="/assets/css/custom.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg" id="mainNav">
  <div class="container-fluid">
    <a class="navbar-brand text-success" href="<?php echo h($basePath); ?>?page=home">ระบบบันทึกการขาย</a>
    <div class="d-flex">
      <button id="darkToggle" class="btn btn-outline-dark me-2">Dark</button>
    </div>
  </div>
</nav>

<div class="container py-4">
  <div class="row">
    <div class="col-lg-6">
      <?php if ($detailSales !== null): ?>
      <div class="card mb-3">
        <div class="card-header"><?php echo h($detailTitle); ?></div>
        <div class="card-body">
          <?php
            // show totals for detail view
            $sumSales = 0.0; $sumProfit = 0.0;
            foreach ($detailSales as $r) {
              $sumSales += floatval($r['amount'] ?? 0);
              $sumProfit += floatval($r['profit'] ?? 0);
            }
            $sumCost = $sumSales - $sumProfit;
          ?>
          <div class="mb-2">
            <strong>รวม <?php echo number_format($sumSales,2); ?></strong>
            <div class="small text-muted">กำไร <?php echo number_format($sumProfit,2); ?> &nbsp; เฉพาะทุน <?php echo number_format($sumCost,2); ?></div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm">
              <thead>
                <tr><th>#</th><th>วันที่</th><th>รายการ</th><th class="text-end">ยอด</th><th class="text-end">กำไร</th></tr>
              </thead>
              <tbody>
                <?php foreach($detailSales as $ds): ?>
                <tr>
                  <td><?php echo h($ds['id']);?></td>
                  <td><?php echo h($ds['sale_date']);?></td>
                  <td><?php echo h($ds['item']);?></td>
                  <td class="text-end"><?php echo number_format($ds['amount'],2);?></td>
                  <td class="text-end"><?php echo number_format($ds['profit'] ?? 0,2);?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <a href="<?php echo h($basePath); ?>?page=home" class="btn btn-sm btn-secondary mt-2">กลับ</a>
        </div>
      </div>
      <?php endif; ?>
      <div class="card mb-3">
        <div class="card-header bg-success text-white"><?php echo $editSale ? 'แก้ไขบันทึกการขาย' : 'เพิ่มบันทึกการขาย'; ?></div>
        <div class="card-body">
          <?php if (!empty($error)): ?><div class="alert alert-danger"><?php echo h($error);?></div><?php endif; ?>
          <?php if ($editSale): ?>
          <form method="post" action="<?php echo h($basePath); ?>">
            <input type="hidden" name="action" value="update_sale">
            <input type="hidden" name="id" value="<?php echo h($editSale['id']); ?>">
            <div class="mb-2">
              <label class="form-label">วันที่</label>
              <input type="date" name="sale_date" class="form-control" value="<?php echo h($editSale['sale_date']); ?>">
            </div>
            <div class="mb-2">
              <label class="form-label">สินค้า / รายการ</label>
              <input type="text" name="item" class="form-control" value="<?php echo h($editSale['item']); ?>">
            </div>
            <div class="mb-2">
              <label class="form-label">ยอดกำไร (บาท)</label>
              <input type="number" step="0.01" name="profit" class="form-control" value="<?php echo h($editSale['profit']); ?>">
            </div>
            <div class="mb-2">
              <label class="form-label">จำนวนเงิน (บาท)</label>
              <input type="number" step="0.01" name="amount" class="form-control" value="<?php echo h($editSale['amount']); ?>">
            </div>
            <button class="btn btn-primary">บันทึกการแก้ไข</button>
            <a href="<?php echo h($basePath); ?>?page=home" class="btn btn-secondary ms-2">ยกเลิก</a>
          </form>
          <?php else: ?>
          <form method="post" action="<?php echo h($basePath); ?>">
            <input type="hidden" name="action" value="add_sale">
            <div class="mb-2">
              <label class="form-label">วันที่</label>
              <input type="date" name="sale_date" class="form-control" value="<?php echo h(date('Y-m-d')); ?>">
            </div>
            <div class="mb-2">
              <label class="form-label">สินค้า / รายการ</label>
              <input type="text" name="item" class="form-control" placeholder="ชื่อสินค้า">
            </div>
              <div class="mb-2">
              <label class="form-label">จำนวนเงิน (บาท)</label>
              <input type="number" step="0.01" name="amount" class="form-control" placeholder="0.00">
            </div>
            <div class="mb-2">
              <label class="form-label">ยอดกำไร (บาท)</label>
              <input type="number" step="0.01" name="profit" class="form-control" placeholder="0.00">
            </div>
          
            <button class="btn btn-success">บันทึก</button>
          </form>
          <?php endif; ?>
        </div>
      </div>

      <div class="card latest-sales-card">
        <div class="card-header">รายการขายล่าสุด</div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-sm mb-0 latest-sales">
              <thead class="table-light">
                <tr><th>#</th><th>วันที่</th><th>รายการ</th><th class="text-end">ยอด</th><th class="text-end">กำไร</th><th class="text-center">จัดการ</th></tr>
                </thead>
                <tbody>
                  <?php foreach($sales as $s): ?>
                  <tr>
                    <td><?php echo h($s['id']);?></td>
                    <td><?php echo h($s['sale_date']);?></td>
                    <td><?php echo h($s['item']);?></td>
                    <td class="text-end"><?php echo number_format($s['amount'],2);?></td>
                    <td class="text-end text-muted"><?php echo number_format($s['profit'] ?? 0,2);?></td>
                    <td class="text-center">
                      <button type="button" class="btn btn-sm btn-outline-primary me-1 edit-btn"
                        data-id="<?php echo h($s['id']); ?>"
                        data-sale_date="<?php echo h($s['sale_date']); ?>"
                        data-item="<?php echo h($s['item']); ?>"
                        data-amount="<?php echo h($s['amount']); ?>"
                        data-profit="<?php echo h($s['profit'] ?? 0); ?>"
                      >แก้ไข</button>
                      <button type="button" class="btn btn-sm btn-outline-danger delete-btn" data-id="<?php echo h($s['id']); ?>" data-item="<?php echo h($s['item']); ?>">ลบ</button>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card mb-3">
        <div class="card-header">สรุปยอดต่อวัน (ล่าสุด)</div>
        <div class="card-body p-0">
          <div class="p-3 d-flex gap-2 align-items-center">
            <form method="get" action="<?php echo h($basePath); ?>" class="d-flex gap-2 mb-0">
              <input type="hidden" name="page" value="day">
              <input type="date" name="date" class="form-control form-control-sm" value="<?php echo h($_GET['date'] ?? ''); ?>">
              <button class="btn btn-sm btn-primary">ดู</button>
            </form>
            <a href="<?php echo h($basePath); ?>?page=day&overview=1" class="btn btn-sm btn-outline-secondary">ดูภาพรวม</a>
            <?php if (isset($_GET['overview']) && $_GET['overview'] === '1'): ?>
              <a href="<?php echo h($basePath); ?>?page=day" class="btn btn-sm btn-outline-primary">ยกเลิกภาพรวม</a>
            <?php endif; ?>
          </div>
          <ul class="list-group list-group-flush">
            <?php
              // If a date filter is provided (from ?page=day&date=...), normalize it and show only that day
              $filterDateIso = null;
              if ($page === 'day' && isset($_GET['date']) && trim($_GET['date']) !== '') {
                $rawDate = trim($_GET['date']);
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
                  $filterDateIso = $rawDate;
                } elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $rawDate)) {
                  $dt = DateTime::createFromFormat('d/m/Y', $rawDate);
                  if ($dt) $filterDateIso = $dt->format('Y-m-d');
                } else {
                  $dt = date_create($rawDate);
                  if ($dt) $filterDateIso = $dt->format('Y-m-d');
                }
              }
            ?>
            <?php
              // choose list: overview if available, otherwise recent daily
              $dailyList = $dailyOverview !== null ? $dailyOverview : $daily;
            ?>
            <?php foreach($dailyList as $d): ?>
              <?php $iso = $d['sale_date']; if ($filterDateIso !== null && $iso !== $filterDateIso) continue; $human = date('d/m/Y', strtotime($iso)); ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <div class="me-auto">
                  <a href="<?php echo h($basePath); ?>?page=day&date=<?php echo h($iso); ?>" class="text-decoration-none fw-semibold text-dark"><?php echo h($human); ?></a>
                  <div class="small text-muted"><?php echo h($iso); ?></div>
                </div>
                <div class="text-end">
                  <?php $ts = floatval($d['total_sales'] ?? 0); $tp = floatval($d['total_profit'] ?? 0); $cost = $ts - $tp; ?>
                  <div>รวม <?php echo number_format($ts,2); ?></div>
                  <div class="small text-muted">กำไร <?php echo number_format($tp,2); ?></div>
                  <div class="small text-muted">เฉพาะทุน <?php echo number_format($cost,2); ?></div>
                </div>
              </li>
              <?php
                // If user filtered by a specific date and we have detail rows, show them under this list item
                if ($filterDateIso !== null && $filterDateIso === $iso && !empty($detailSales)):
              ?>
              <li class="list-group-item">
                <div class="table-responsive">
                  <table class="table table-sm mb-0">
                    <thead>
                      <tr><th>#</th><th>รายการ</th><th class="text-end">ยอด</th><th class="text-end">กำไร</th></tr>
                    </thead>
                    <tbody>
                      <?php foreach ($detailSales as $rs): ?>
                        <tr>
                          <td><?php echo h($rs['id']); ?></td>
                          <td><?php echo h($rs['item']); ?></td>
                          <td class="text-end"><?php echo number_format($rs['amount'],2); ?></td>
                          <td class="text-end"><?php echo number_format($rs['profit'] ?? 0,2); ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>

      <div class="card">
        <div class="card-header">สรุปยอดต่อเดือน</div>
        <div class="card-body p-0">
          <div class="p-3">
            <form method="get" action="<?php echo h($basePath); ?>" class="d-flex gap-2 mb-2">
              <input type="hidden" name="page" value="month">
              <input type="month" name="month" class="form-control form-control-sm" value="<?php echo h($_GET['month'] ?? date('Y-m')); ?>">
              <button class="btn btn-sm btn-primary">ดู</button>
            </form>
          </div>
          <ul class="list-group list-group-flush">
            <?php
              // If a month filter is provided (from ?page=month&month=...), normalize it and show only that month
              $filterMonthIso = null;
              if ($page === 'month' && isset($_GET['month']) && trim($_GET['month']) !== '') {
                $rawMonth = trim($_GET['month']);
                // accept YYYY-MM or try to parse loosely
                if (preg_match('/^\d{4}-\d{2}$/', $rawMonth)) {
                  $filterMonthIso = $rawMonth;
                } else {
                  $dt = date_create($rawMonth);
                  if ($dt) $filterMonthIso = $dt->format('Y-m');
                }
              }
            ?>
            <?php foreach($monthly as $m): ?>
            <?php $isoMonth = $m['month']; if ($filterMonthIso !== null && $isoMonth !== $filterMonthIso) continue; $humanMonth = date('F Y', strtotime($isoMonth.'-01')); ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <div class="me-auto">
                <a href="<?php echo h($basePath); ?>?page=month&month=<?php echo h($isoMonth); ?>" class="text-decoration-none fw-semibold text-dark"><?php echo h($humanMonth); ?></a>
                <div class="small text-muted"><?php echo h($isoMonth); ?></div>
              </div>
              <div class="text-end">
                <?php $mts = floatval($m['total_sales'] ?? 0); $mtp = floatval($m['total_profit'] ?? 0); $mcost = $mts - $mtp; ?>
                <div>รวม <?php echo number_format($mts,2); ?></div>
                <div class="small text-muted">กำไร <?php echo number_format($mtp,2); ?></div>
                <div class="small text-muted">เฉพาะทุน <?php echo number_format($mcost,2); ?></div>
              </div>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="<?php echo h($basePath); ?>">
        <input type="hidden" name="action" value="update_sale">
        <input type="hidden" name="id" value="">
        <div class="modal-header">
          <h5 class="modal-title">แก้ไขรายการขาย</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label">วันที่</label>
            <input type="date" name="sale_date" class="form-control" value="">
          </div>
          <div class="mb-2">
            <label class="form-label">สินค้า / รายการ</label>
            <input type="text" name="item" class="form-control" value="">
          </div>
          <div class="mb-2">
            <label class="form-label">ยอดกำไร (บาท)</label>
            <input type="number" step="0.01" name="profit" class="form-control" value="">
          </div>
          <div class="mb-2">
            <label class="form-label">จำนวนเงิน (บาท)</label>
            <input type="number" step="0.01" name="amount" class="form-control" value="">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
          <button type="submit" class="btn btn-primary">บันทึกการแก้ไข</button>
        </div>
      </form>
    </div>
  </div>
</div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form method="post" action="<?php echo h($basePath); ?>">
            <input type="hidden" name="action" value="delete_sale">
            <input type="hidden" name="id" value="" id="delete-id-input">
            <div class="modal-header">
              <h5 class="modal-title">ยืนยันการลบ</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <p id="delete-modal-body">คุณแน่ใจที่จะลบรายการนี้หรือไม่?</p>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
              <button type="submit" class="btn btn-danger">ตกลง ลบ</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    </body>
</html>
