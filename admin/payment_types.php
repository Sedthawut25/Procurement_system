<?php
// procurement_system/admin/payment_types.php

/* ================== Bootstrap (ห้ามมี output ก่อน redirect/header) ================== */
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once __DIR__ . '/../db.php';

/* ตรวจสิทธิ์ก่อนมี output เสมอ */
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header('Location: /procurement_system/login.php');
  exit;
}

/* ================== Actions (ทำก่อนแสดงผลเสมอ) ================== */
// ลบ
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  $stmt = $pdo->prepare('DELETE FROM payment_types WHERE id = ?');
  $stmt->execute([$id]);
  header('Location: /procurement_system/admin/payment_types.php');
  exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // อัปเดตชื่อ
  if (isset($_POST['update_id'])) {
    $id   = (int)($_POST['update_id'] ?? 0);
    $name = trim($_POST['update_name'] ?? '');
    if ($id <= 0) {
      $message = 'ไม่พบรหัสรายการที่ต้องการแก้ไข';
    } elseif ($name === '') {
      $message = 'กรุณากรอกชื่อประเภทการจ่าย';
    } else {
      $upd = $pdo->prepare('UPDATE payment_types SET name = ? WHERE id = ?');
      $upd->execute([$name, $id]);
      $message = 'อัปเดตประเภทการจ่ายเรียบร้อย';
    }
  }
  // เพิ่มรายการใหม่ (โค้ดเดิม)
  else {
    $name = trim($_POST['name'] ?? '');
    if ($name !== '') {
      $stmt = $pdo->prepare('INSERT INTO payment_types (name) VALUES (?)');
      $stmt->execute([$name]);
      $message = 'เพิ่มประเภทการจ่ายเรียบร้อย';
    } else {
      $message = 'กรุณากรอกชื่อประเภทการจ่าย';
    }
  }
}

/* ================== Data ================== */
$types = $pdo->query('SELECT * FROM payment_types ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

/* include header หลัง action/data เสร็จ */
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
      <h2 class="mb-3">จัดการประเภทการจ่าย</h2>

      <?php if ($message): ?>
        <div class="alert alert-info"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <!-- เพิ่มรายการใหม่ -->
      <form method="post" class="mb-3 d-flex">
        <input type="text" name="name" class="form-control me-2" placeholder="ชื่อประเภทการจ่าย" required>
        <button type="submit" class="btn btn-primary">เพิ่ม</button>
      </form>

      <div class="table-responsive">
        <table class="table table-bordered table-striped">
          <thead class="table-light">
            <tr>
              <th style="width:120px">รหัส</th>
              <th>ชื่อประเภทการจ่าย</th>
              <th style="width:380px">จัดการ</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($types as $type): ?>
              <tr>
                <td><?= (int)$type['id'] ?></td>
                <td><?= htmlspecialchars($type['name'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <!-- กล่องรวมปุ่มให้เรียงในแถวเดียวกัน -->
                  <div class="d-flex align-items-center gap-2 flex-wrap">

                    <!-- ฟอร์มแก้ไข (inline) -->
                    <form method="post" class="d-flex align-items-center gap-2">
                      <input type="hidden" name="update_id" value="<?= (int)$type['id'] ?>">
                      <input
                        type="text"
                        name="update_name"
                        class="form-control form-control-sm"
                        value="<?= htmlspecialchars($type['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="ชื่อประเภทการจ่าย"
                        required
                        style="width:200px"
                      >
                      <button type="submit" class="btn btn-sm btn-warning">
                        <i class="bi bi-pencil-square"></i> แก้ไข
                      </button>
                    </form>

                    <!-- ปุ่มลบ (อยู่ชิดกับปุ่มแก้ไข) -->
                    <a href="?delete=<?= (int)$type['id'] ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('ยืนยันการลบประเภทนี้?')">
                      <i class="bi bi-trash"></i> ลบ
                    </a>

                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($types)): ?>
              <tr><td colspan="3" class="text-center text-muted">ยังไม่มีประเภทการจ่าย</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>

  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
