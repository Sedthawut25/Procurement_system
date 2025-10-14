<?php
// procurement_system/admin/product_types.php

/* ================== Bootstrap (ห้ามมี output ก่อน redirect/header) ================== */
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once __DIR__ . '/../db.php';

/* เช็คสิทธิ์ก่อนมี output */
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header('Location: /procurement_system/login.php');
  exit;
}

/* ---------------- CSRF helpers ---------------- */
if (!isset($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function csrf_token(): string { return $_SESSION['csrf_token']; }
function csrf_verify(string $t): bool {
  return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $t);
}

/* ---------------- Flash helpers ---------------- */
function flash(string $key, ?string $val=null) {
  if ($val === null) {
    $v = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $v;
  }
  $_SESSION['flash'][$key] = $val;
}

/* ================== Actions ================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['_action'] ?? '';
  $token  = $_POST['_token']  ?? '';

  if (!csrf_verify($token)) {
    flash('msg', 'คำขอไม่ถูกต้อง (CSRF)');
    header('Location: /procurement_system/admin/product_types.php');
    exit;
  }

  if ($action === 'create') {
    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
      flash('msg', 'กรุณากรอกชื่อประเภทสินค้า');
    } elseif (mb_strlen($name) > 100) {
      flash('msg', 'ชื่อยาวเกิน 100 อักขระ');
    } else {
      try {
        $chk = $pdo->prepare('SELECT 1 FROM product_types WHERE name = ? LIMIT 1');
        $chk->execute([$name]);
        if ($chk->fetchColumn()) {
          flash('msg', 'มีชื่อประเภทสินค้านี้อยู่แล้ว');
        } else {
          $stmt = $pdo->prepare('INSERT INTO product_types (name) VALUES (?)');
          $stmt->execute([$name]);
          flash('msg', 'เพิ่มประเภทสินค้าเรียบร้อย');
        }
      } catch (Throwable $e) {
        flash('msg', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
      }
    }

    header('Location: /procurement_system/admin/product_types.php');
    exit;
  }

  if ($action === 'update') {
    $id   = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');

    if ($id <= 0) {
      flash('msg', 'ไม่พบรหัสรายการที่ต้องการแก้ไข');
    } elseif ($name === '') {
      flash('msg', 'กรุณากรอกชื่อประเภทสินค้า');
    } elseif (mb_strlen($name) > 100) {
      flash('msg', 'ชื่อยาวเกิน 100 อักขระ');
    } else {
      try {
        // ตรวจซ้ำแต่ยกเว้นตัวเอง
        $chk = $pdo->prepare('SELECT 1 FROM product_types WHERE name = ? AND id <> ? LIMIT 1');
        $chk->execute([$name, $id]);
        if ($chk->fetchColumn()) {
          flash('msg', 'มีชื่อประเภทสินค้านี้อยู่แล้ว');
        } else {
          $upd = $pdo->prepare('UPDATE product_types SET name = ? WHERE id = ?');
          $upd->execute([$name, $id]);
          flash('msg', 'อัปเดตชื่อประเภทสินค้าแล้ว');
        }
      } catch (Throwable $e) {
        flash('msg', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
      }
    }

    header('Location: /procurement_system/admin/product_types.php');
    exit;
  }

  if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    try {
      $stmt = $pdo->prepare('DELETE FROM product_types WHERE id = ?');
      $stmt->execute([$id]);
      flash('msg', 'ลบประเภทสินค้าเรียบร้อย');
    } catch (Throwable $e) {
      flash('msg', 'ไม่สามารถลบได้ (อาจถูกใช้งานอยู่): ' . $e->getMessage());
    }
    header('Location: /procurement_system/admin/product_types.php');
    exit;
  }
}

/* ================== Data ================== */
$types = $pdo->query('SELECT * FROM product_types ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

/* include header หลัง action/data เสร็จ */
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
  <div class="row g-0">

    <!-- Sidebar -->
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
      <h2 class="mb-3">จัดการประเภทสินค้า</h2>

      <?php if ($m = flash('msg')): ?>
        <div class="alert alert-info"><?= htmlspecialchars($m, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <form method="post" class="mb-3 d-flex">
        <input type="hidden" name="_action" value="create">
        <input type="hidden" name="_token"  value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="text" name="name" class="form-control me-2" placeholder="ชื่อประเภทสินค้า" maxlength="100" required>
        <button type="submit" class="btn btn-primary">เพิ่ม</button>
      </form>

      <div class="table-responsive">
        <table class="table table-bordered table-striped">
          <thead class="table-light">
            <tr>
              <th style="width:120px">รหัส</th>
              <th>ชื่อประเภทสินค้า</th>
              <th style="width:220px">จัดการ</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($types as $type): ?>
              <tr>
                <td><?= (int)$type['id'] ?></td>
                <td><?= htmlspecialchars($type['name'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td class="d-flex gap-2">
                  <!-- ปุ่มแก้ไข: เปิด Modal -->
                  <button
                    type="button"
                    class="btn btn-sm btn-warning"
                    data-bs-toggle="modal"
                    data-bs-target="#editTypeModal"
                    data-id="<?= (int)$type['id'] ?>"
                    data-name="<?= htmlspecialchars($type['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <i class="bi bi-pencil-square"></i> แก้ไข
                  </button>

                  <!-- ปุ่มลบ: ฟอร์ม POST -->
                  <form method="post" onsubmit="return confirm('ยืนยันการลบประเภทนี้?')" class="d-inline">
                    <input type="hidden" name="_action" value="delete">
                    <input type="hidden" name="_token"  value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="id"      value="<?= (int)$type['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">
                      <i class="bi bi-trash"></i> ลบ
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($types)): ?>
              <tr><td colspan="3" class="text-center text-muted">ยังไม่มีประเภทสินค้า</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>

  </div>
</div>

<!-- Modal แก้ไขประเภทสินค้า (ใช้ตัวเดียว เติมค่าตอนเปิด) -->
<div class="modal fade" id="editTypeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header">
          <h5 class="modal-title">แก้ไขประเภทสินค้า</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="_action" value="update">
          <input type="hidden" name="_token"  value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="id" id="editTypeId" value="">
          <div class="mb-3">
            <label class="form-label">ชื่อประเภทสินค้า</label>
            <input type="text" class="form-control" name="name" id="editTypeName" maxlength="100" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
          <button type="submit" class="btn btn-primary">บันทึก</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  // เติมค่าลง Modal ตอนกดปุ่มแก้ไข
  const editModal = document.getElementById('editTypeModal');
  editModal.addEventListener('show.bs.modal', function (ev) {
    const btn   = ev.relatedTarget;
    const id    = btn.getAttribute('data-id') || '';
    const name  = btn.getAttribute('data-name') || '';
    document.getElementById('editTypeId').value   = id;
    document.getElementById('editTypeName').value = name;
  });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
