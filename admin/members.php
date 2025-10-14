<?php
// procurement_system/admin/members.php

/* ==================== Bootstrap (ห้ามมี output ก่อน header/redirect) ==================== */
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once __DIR__ . '/../db.php';

/* ตรวจสิทธิ์ก่อนมี output เสมอ */
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header('Location: /procurement_system/login.php');
  exit;
}

/* ==================== Actions (ทำก่อนแสดงผลเสมอ) ==================== */
/* ปิดใช้งาน */
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  $stmt = $pdo->prepare('UPDATE sellers SET status = "Inactive" WHERE id = ?');
  $stmt->execute([$id]);
  header('Location: /procurement_system/admin/members.php');
  exit;
}

/* เปิดใช้งาน (ใหม่) */
if (isset($_GET['activate'])) {
  $id = (int)$_GET['activate'];
  $stmt = $pdo->prepare('UPDATE sellers SET status = "Active" WHERE id = ?');
  $stmt->execute([$id]);
  header('Location: /procurement_system/admin/members.php');
  exit;
}

/* ==================== Data ==================== */
$sellers = $pdo->query('SELECT * FROM sellers ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

/* ตอนนี้ค่อยดึง Topbar (มี output) */
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
  <div class="row g-0">

    <!-- Sidebar (desktop) -->
    <aside class="col-lg-2 d-none d-lg-block sidebar">
      <div class="sidebar-title">เมนูจัดการ</div>
      <nav class="nav flex-column">
        <a class="nav-link <?= nav_active('/admin/index.php') ?>" href="/procurement_system/admin/index.php">
          <i class="bi bi-speedometer2"></i> แดชบอร์ด
        </a>
        <a class="nav-link <?= nav_active('/admin/employees') ?>" href="/procurement_system/admin/employees.php">
          <i class="bi bi-people"></i> จัดการพนักงาน
        </a>
        <a class="nav-link <?= nav_active('/admin/product_types') ?>" href="/procurement_system/admin/product_types.php">
          <i class="bi bi-tags"></i> จัดการประเภทสินค้า
        </a>
        <a class="nav-link <?= nav_active('/admin/departments') ?>" href="/procurement_system/admin/departments.php">
          <i class="bi bi-diagram-3"></i> จัดการแผนก
        </a>
        <a class="nav-link <?= nav_active('/admin/payment_types') ?>" href="/procurement_system/admin/payment_types.php">
          <i class="bi bi-cash-coin"></i> จัดการประเภทการจ่าย
        </a>
        <a class="nav-link <?= nav_active('/admin/members') ?>" href="/procurement_system/admin/members.php">
          <i class="bi bi-truck"></i> ดูสมาชิกผู้ขาย
        </a>
      </nav>
    </aside>

    <!-- Offcanvas (mobile) -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="offcanvasSidebar" aria-labelledby="offcanvasSidebarLabel">
      <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="offcanvasSidebarLabel">
          <i class="bi bi-bag-check-fill me-1"></i> เมนูระบบ
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
      </div>
      <div class="offcanvas-body offcanvas-nav">
        <a class="nav-link <?= nav_active('/admin/index.php') ?>" href="/procurement_system/admin/index.php" data-bs-dismiss="offcanvas">
          <i class="bi bi-speedometer2"></i> แดชบอร์ด
        </a>
        <a class="nav-link <?= nav_active('/admin/employees') ?>" href="/procurement_system/admin/employees.php" data-bs-dismiss="offcanvas">
          <i class="bi bi-people"></i> จัดการพนักงาน
        </a>
        <a class="nav-link <?= nav_active('/admin/product_types') ?>" href="/procurement_system/admin/product_types.php" data-bs-dismiss="offcanvas">
          <i class="bi bi-tags"></i> จัดการประเภทสินค้า
        </a>
        <a class="nav-link <?= nav_active('/admin/departments') ?>" href="/procurement_system/admin/departments.php" data-bs-dismiss="offcanvas">
          <i class="bi bi-diagram-3"></i> จัดการแผนก
        </a>
        <a class="nav-link <?= nav_active('/admin/payment_types') ?>" href="/procurement_system/admin/payment_types.php" data-bs-dismiss="offcanvas">
          <i class="bi bi-cash-coin"></i> จัดการประเภทการจ่าย
        </a>
        <a class="nav-link <?= nav_active('/admin/members') ?>" href="/procurement_system/admin/members.php" data-bs-dismiss="offcanvas">
          <i class="bi bi-truck"></i> ดูสมาชิกผู้ขาย
        </a>
      </div>
    </div>

    <!-- Main content -->
    <main class="col-lg-10 app-content">
      <h2 class="mb-3">สมาชิกผู้ขาย</h2>

      <div class="table-responsive">
        <table class="table table-bordered table-striped">
          <thead class="table-light">
            <tr>
              <th>รหัส</th>
              <th>ชื่อผู้ติดต่อ</th>
              <th>ชื่อบริษัท</th>
              <th>อีเมล</th>
              <th>เบอร์โทร</th>
              <th>สถานะ</th>
              <th>จัดการ</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($sellers as $seller): ?>
              <?php
                $sid    = (int)$seller['id'];
                $status = trim($seller['status'] ?? '');
                if ($status === '') $status = 'Inactive';
              ?>
              <tr>
                <td><?= $sid ?></td>
                <td><?= htmlspecialchars($seller['contact_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($seller['company_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($seller['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($seller['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <div class="d-flex gap-2 flex-wrap">
                    <?php if ($status === 'Active'): ?>
                      <a href="?delete=<?= $sid ?>"
                         class="btn btn-sm btn-danger"
                         onclick="return confirm('ยืนยันการปิดใช้งานผู้ขายคนนี้?')">
                        ปิดใช้งาน
                      </a>
                    <?php else: ?>
                      <a href="?activate=<?= $sid ?>"
                         class="btn btn-sm btn-success"
                         onclick="return confirm('ยืนยันการเปิดใช้งานผู้ขายคนนี้?')">
                        เปิดใช้งาน
                      </a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </main>

  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
