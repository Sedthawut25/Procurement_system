<?php
// procurement_system/admin/departments.php

// ---- Bootstrap (ไม่มี output) ----
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once __DIR__ . '/../db.php';

// role check ก่อน output ใด ๆ
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header('Location: /procurement_system/login.php');
  exit;
}

$message = '';
$editing = null;

/* ====== Helpers (ยังคงไว้สำหรับตรวจพนักงานในแผนก) ====== */

/* =============== Actions (ทำก่อนแสดงผล) =============== */
// ลบแผนก
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  $pdo->prepare('DELETE FROM departments WHERE id=?')->execute([$id]);
  header('Location: /procurement_system/admin/departments.php');
  exit;
}

// โหลดเพื่อแก้ไข (เลือกหัวหน้าแผนก)
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $st = $pdo->prepare('SELECT * FROM departments WHERE id=?');
  $st->execute([$id]);
  $editing = $st->fetch(PDO::FETCH_ASSOC);
  if (!$editing) $message = 'ไม่พบแผนกที่ต้องการแก้ไข';
}

/* ---- อัปเดตเฉพาะหัวหน้าแผนก ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_head_only'])) {
  $id      = (int)($_POST['dept_id'] ?? 0);
  $head_id = $_POST['head_id'] !== '' ? (int)$_POST['head_id'] : null;

  if ($id <= 0) {
    $message = 'ไม่พบรหัสแผนก';
  } else {
    // ถ้ามีการเลือกหัวหน้า ตรวจสอบว่าหัวหน้าคนนั้นอยู่ในแผนกนี้จริง
    if ($head_id) {
      $chk = $pdo->prepare('SELECT 1 FROM employees WHERE id=? AND dept_id=?');
      $chk->execute([$head_id, $id]);
      if (!$chk->fetchColumn()) {
        $message = 'หัวหน้าที่เลือกไม่ได้อยู่ในแผนกนี้';
      }
    }
    if ($message === '') {
      $up = $pdo->prepare('UPDATE departments SET head_id=? WHERE id=?');
      $up->execute([$head_id, $id]);
      $message = 'อัปเดตหัวหน้าแผนกเรียบร้อย';
      $editing = null;
    }
  }
}

/* =============== Data =============== */
$sql = 'SELECT d.id, d.name, e.name AS head_name
        FROM departments d
        LEFT JOIN employees e ON e.id = d.head_id
        ORDER BY d.id';
$departments = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$employeesInDept = [];
if ($editing) {
  $q = $pdo->prepare('SELECT id, name FROM employees WHERE dept_id=? ORDER BY name');
  $q->execute([(int)$editing['id']]);
  $employeesInDept = $q->fetchAll(PDO::FETCH_ASSOC);
}

// ---- เริ่มแสดงผล (Topbar) ----
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
  <div class="row g-0">

    <!-- Sidebar (desktop) -->
    <aside class="col-lg-2 d-none d-lg-block sidebar">
      <div class="sidebar-title">เมนูจัดการ</div>
      <nav class="nav flex-column">
        <a class="nav-link <?= nav_active('/admin/index.php') ?>" href="/procurement_system/admin/index.php"><i class="bi bi-speedometer2"></i> แดชบอร์ด</a>
        <a class="nav-link <?= nav_active('/admin/employees') ?>" href="/procurement_system/admin/employees.php"><i class="bi bi-people"></i> จัดการพนักงาน</a>
        <a class="nav-link <?= nav_active('/admin/product_types') ?>" href="/procurement_system/admin/product_types.php"><i class="bi bi-tags"></i> จัดการประเภทสินค้า</a>
        <a class="nav-link <?= nav_active('/admin/departments') ?>" href="/procurement_system/admin/departments.php"><i class="bi bi-diagram-3"></i> จัดการแผนก</a>
        <a class="nav-link <?= nav_active('/admin/payment_types') ?>" href="/procurement_system/admin/payment_types.php"><i class="bi bi-cash-coin"></i> จัดการประเภทการจ่าย</a>
        <a class="nav-link <?= nav_active('/admin/members') ?>" href="/procurement_system/admin/members.php"><i class="bi bi-truck"></i> ดูสมาชิกผู้ขาย</a>
      </nav>
    </aside>

    <!-- Offcanvas (mobile) -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="offcanvasSidebar" aria-labelledby="offcanvasSidebarLabel">
      <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="offcanvasSidebarLabel"><i class="bi bi-bag-check-fill me-1"></i> เมนูระบบ</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
      </div>
      <div class="offcanvas-body offcanvas-nav">
        <a class="nav-link <?= nav_active('/admin/index.php') ?>" href="/procurement_system/admin/index.php" data-bs-dismiss="offcanvas"><i class="bi bi-speedometer2"></i> แดชบอร์ด</a>
        <a class="nav-link <?= nav_active('/admin/employees') ?>" href="/procurement_system/admin/employees.php" data-bs-dismiss="offcanvas"><i class="bi bi-people"></i> จัดการพนักงาน</a>
        <a class="nav-link <?= nav_active('/admin/product_types') ?>" href="/procurement_system/admin/product_types.php" data-bs-dismiss="offcanvas"><i class="bi bi-tags"></i> จัดการประเภทสินค้า</a>
        <a class="nav-link <?= nav_active('/admin/departments') ?>" href="/procurement_system/admin/departments.php" data-bs-dismiss="offcanvas"><i class="bi bi-diagram-3"></i> จัดการแผนก</a>
        <a class="nav-link <?= nav_active('/admin/payment_types') ?>" href="/procurement_system/admin/payment_types.php" data-bs-dismiss="offcanvas"><i class="bi bi-cash-coin"></i> จัดการประเภทการจ่าย</a>
        <a class="nav-link <?= nav_active('/admin/members') ?>" href="/procurement_system/admin/members.php" data-bs-dismiss="offcanvas"><i class="bi bi-truck"></i> ดูสมาชิกผู้ขาย</a>
      </div>
    </div>

    <!-- Main -->
    <main class="col-lg-10 app-content">
      <h2 class="mb-3">จัดการแผนก</h2>

      <?php if ($message): ?>
        <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>

      <?php if ($editing): ?>
        <!-- ฟอร์มแก้ไขหัวหน้าแผนกเท่านั้น -->
        <div class="card mb-4 border-primary">
          <div class="card-header bg-primary text-white">
            <strong>กำหนดหัวหน้าแผนก #<?= (int)$editing['id'] ?> — <?= htmlspecialchars($editing['name']) ?></strong>
          </div>
          <div class="card-body">
            <form method="post">
              <input type="hidden" name="update_head_only" value="1">
              <input type="hidden" name="dept_id" value="<?= (int)$editing['id'] ?>">
              <div class="row g-3 align-items-end">
                <div class="col-md-6">
                  <label class="form-label">หัวหน้าแผนก</label>
                  <select class="form-select" name="head_id">
                    <option value="">-- เลือกหัวหน้า (เฉพาะพนักงานในแผนกนี้) --</option>
                    <?php foreach ($employeesInDept as $emp): ?>
                      <option value="<?= (int)$emp['id'] ?>" <?= ((int)($editing['head_id'] ?? 0) === (int)$emp['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($emp['name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <?php if (empty($employeesInDept)): ?>
                    <div class="form-text text-danger">ยังไม่มีพนักงานสังกัดแผนกนี้ กรุณาไปเพิ่มพนักงานให้แผนกก่อน</div>
                  <?php endif; ?>
                </div>
                <div class="col-md-6">
                  <a href="departments.php" class="btn btn-outline-secondary">ยกเลิก</a>
                  <button class="btn btn-success ms-1">บันทึก</button>
                </div>
              </div>
            </form>
          </div>
        </div>
      <?php endif; ?>

      <!-- ตารางแผนก (ลบคอลัมน์ชนิดแผนกออก) -->
      <div class="table-responsive">
        <table class="table table-bordered table-striped">
          <thead class="table-light">
            <tr>
              <th>รหัส</th>
              <th>ชื่อแผนก</th>
              <th>หัวหน้าแผนก</th>
              <th style="width:160px">จัดการ</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($departments as $d): ?>
              <tr>
                <td><?= (int)$d['id'] ?></td>
                <td><?= htmlspecialchars($d['name']) ?></td>
                <td><?= htmlspecialchars($d['head_name'] ?? '—') ?></td>
                <td>
                  <a class="btn btn-sm btn-warning" href="?edit=<?= (int)$d['id'] ?>">แก้ไข</a>
                  <a class="btn btn-sm btn-danger" href="?delete=<?= (int)$d['id'] ?>" onclick="return confirm('ยืนยันการลบแผนกนี้?')">ลบ</a>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($departments)): ?>
              <tr><td colspan="4" class="text-center text-muted">ยังไม่มีแผนก</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
