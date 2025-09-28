<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/csrf.php';
require_login();
$user = current_user();
if (!is_super_admin_user($user)) { json_response(['success'=>false,'message'=>'Forbidden'], 403); }
require_once __DIR__ . '/../inc/db.php';
header('Content-Type: application/json');

// Ensure audit log table exists
try {
    $pdo->exec('CREATE TABLE IF NOT EXISTS admin_audit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        admin_id INT NOT NULL,
        action VARCHAR(64) NOT NULL,
        target_ids TEXT NOT NULL,
        details TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_admin (admin_id),
        INDEX idx_action (action)
    ) ENGINE=InnoDB');
} catch (Throwable $e) {
    // best-effort
}

function _audit_log(PDO $pdo, array $actor, string $action, array $targetIds, array $details = []): void {
    try {
        $stmt = $pdo->prepare('INSERT INTO admin_audit_logs(admin_id, action, target_ids, details) VALUES(?,?,?,?)');
        $stmt->execute([(int)$actor['id'], $action, implode(',', array_map('intval', $targetIds)), json_encode($details)]);
    } catch (Throwable $e) { /* ignore */ }
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $q = trim($_GET['q'] ?? '');
    $role = strtolower(trim($_GET['role'] ?? 'all'));
    $status = strtolower(trim($_GET['status'] ?? 'all'));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(100, max(5, (int)($_GET['per_page'] ?? 20)));

    $clauses = [];
    $params = [];
    if ($q !== '') {
        $clauses[] = '(name LIKE ? OR email LIKE ?)';
        $like = '%' . $q . '%';
        $params[] = $like; $params[] = $like;
    }
    if ($role === 'super') {
        $clauses[] = 'IFNULL(is_super_admin,0) = 1';
    } elseif ($role === 'admin') {
        $clauses[] = 'is_admin = 1 AND IFNULL(is_super_admin,0) = 0';
    } elseif ($role === 'user') {
        $clauses[] = 'is_admin = 0 AND IFNULL(is_super_admin,0) = 0';
    }
    if ($status === 'active') {
        $clauses[] = 'is_blocked = 0';
    } elseif ($status === 'blocked') {
        $clauses[] = 'is_blocked = 1';
    }
    $where = $clauses ? ('WHERE ' . implode(' AND ', $clauses)) : '';

    // total
    $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM users $where");
    $stmtCnt->execute($params);
    $total = (int)$stmtCnt->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $sql = "SELECT id, name, email, is_admin, IFNULL(is_super_admin,0) AS is_super_admin, is_blocked, profile_image, created_at
            FROM users $where ORDER BY id DESC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    // bind dynamic params first
    $i = 1; foreach ($params as $p) { $stmt->bindValue($i++, $p); }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    if (isset($_GET['format']) && strtolower($_GET['format']) === 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="users_export.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['id','name','email','is_admin','is_super_admin','is_blocked','profile_image','created_at']);
        foreach ($rows as $r) {
            fputcsv($out, [$r['id'],$r['name'],$r['email'],$r['is_admin'],$r['is_super_admin'],$r['is_blocked'],$r['profile_image'],$r['created_at']]);
        }
        fclose($out);
        exit;
    }
    echo json_encode(['success'=>true,'items'=>$rows,'total'=>$total,'page'=>$page,'per_page'=>$perPage]);
    exit;
}

if ($method === 'POST') {
    if (!csrf_verify($_POST['_token'] ?? null)) {
        json_response(['success'=>false,'message'=>'Invalid CSRF token'], 400);
    }
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action !== 'bulk' && !$id) json_response(['success'=>false,'message'=>'Invalid user id'], 400);

    if ($action === 'toggle_admin') {
        $stmt = $pdo->prepare('UPDATE users SET is_admin = 1 - is_admin WHERE id = ?');
        $stmt->execute([$id]);
        _audit_log($pdo, $user, 'toggle_admin', [$id]);
        json_response(['success'=>true,'message'=>'Toggled admin']);
    }

    if ($action === 'toggle_super_admin') {
        if (!is_super_admin_user($user)) {
            json_response(['success'=>false,'message'=>'Only super admins can toggle this role'], 403);
        }
        if ($id === (int)$user['id']) {
            json_response(['success'=>false,'message'=>'You cannot change your own super admin role'], 400);
        }
        $stmt = $pdo->prepare('UPDATE users SET is_super_admin = 1 - IFNULL(is_super_admin,0) WHERE id = ?');
        $stmt->execute([$id]);
        _audit_log($pdo, $user, 'toggle_super_admin', [$id]);
        json_response(['success'=>true,'message'=>'Toggled super admin']);
    }

    if ($action === 'update_name') {
        $name = trim($_POST['name'] ?? '');
        if (!$name) json_response(['success'=>false,'message'=>'Name required'], 400);
        $stmt = $pdo->prepare('UPDATE users SET name = ? WHERE id = ?');
        $stmt->execute([$name, $id]);
        _audit_log($pdo, $user, 'update_name', [$id], ['name'=>$name]);
        json_response(['success'=>true,'message'=>'Name updated']);
    }

    if ($action === 'clear_avatar') {
        $stmt = $pdo->prepare('UPDATE users SET profile_image = NULL WHERE id = ?');
        $stmt->execute([$id]);
        _audit_log($pdo, $user, 'clear_avatar', [$id]);
        json_response(['success'=>true,'message'=>'Avatar cleared']);
    }

    if ($action === 'reset_password') {
        $new = bin2hex(random_bytes(4)); // 8 hex chars
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([$hash, $id]);
        _audit_log($pdo, $user, 'reset_password', [$id]);
        json_response(['success'=>true,'message'=>'Password reset','temp_password'=>$new]);
    }

    if ($action === 'block') {
        $stmt = $pdo->prepare('UPDATE users SET is_blocked = 1 WHERE id = ?');
        $stmt->execute([$id]);
        _audit_log($pdo, $user, 'block', [$id]);
        json_response(['success'=>true,'message'=>'User blocked']);
    }

    if ($action === 'unblock') {
        $stmt = $pdo->prepare('UPDATE users SET is_blocked = 0 WHERE id = ?');
        $stmt->execute([$id]);
        _audit_log($pdo, $user, 'unblock', [$id]);
        json_response(['success'=>true,'message'=>'User unblocked']);
    }

    if ($action === 'update_email') {
        $email = trim($_POST['email'] ?? '');
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) json_response(['success'=>false,'message'=>'Valid email required'], 400);
        // Ensure unique
        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $chk->execute([$email, $id]);
        if ($chk->fetch()) json_response(['success'=>false,'message'=>'Email already in use'], 400);
        $stmt = $pdo->prepare('UPDATE users SET email = ? WHERE id = ?');
        $stmt->execute([$email, $id]);
        _audit_log($pdo, $user, 'update_email', [$id], ['email'=>$email]);
        json_response(['success'=>true,'message'=>'Email updated']);
    }

    if ($action === 'delete') {
        if (!is_super_admin_user($user)) { json_response(['success'=>false,'message'=>'Only super admins can delete users'], 403); }
        if ($id === (int)$user['id']) {
            json_response(['success'=>false,'message'=>'You cannot delete your own account'], 400);
        }
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        _audit_log($pdo, $user, 'delete', [$id]);
        json_response(['success'=>true,'message'=>'User deleted']);
    }

    if ($action === 'bulk') {
        $op = $_POST['op'] ?? '';
        $ids = $_POST['ids'] ?? [];
        if (!is_array($ids) || empty($ids)) json_response(['success'=>false,'message'=>'No users selected'], 400);
        // Prevent self-delete/block logic if needed
        $ids = array_map('intval', $ids);
        if ($op === 'delete') {
            if (!is_super_admin_user($user)) { json_response(['success'=>false,'message'=>'Only super admins can delete users'], 403); }
            $ids = array_filter($ids, function($i) use ($user){ return $i !== (int)$user['id']; });
            if (empty($ids)) json_response(['success'=>false,'message'=>'Cannot delete yourself'], 400);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("DELETE FROM users WHERE id IN ($in)");
            $stmt->execute($ids);
            _audit_log($pdo, $user, 'bulk_delete', $ids);
            json_response(['success'=>true,'message'=>'Deleted selected users']);
        } elseif ($op === 'block' || $op === 'unblock') {
            $val = $op === 'block' ? 1 : 0;
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("UPDATE users SET is_blocked = $val WHERE id IN ($in)");
            $stmt->execute($ids);
            _audit_log($pdo, $user, 'bulk_' . $op, $ids);
            json_response(['success'=>true,'message'=> ucfirst($op) . 'ed selected users']);
        } elseif ($op === 'toggle_admin') {
            // Toggle individually to avoid mistakes
            $stmt = $pdo->prepare('UPDATE users SET is_admin = 1 - is_admin WHERE id = ?');
            foreach ($ids as $i) { $stmt->execute([$i]); }
            _audit_log($pdo, $user, 'bulk_toggle_admin', $ids);
            json_response(['success'=>true,'message'=>'Toggled admin for selected users']);
        } elseif ($op === 'toggle_super_admin') {
            if (!is_super_admin_user($user)) { json_response(['success'=>false,'message'=>'Only super admins can toggle this role'], 403); }
            $ids = array_filter($ids, function($i) use ($user){ return $i !== (int)$user['id']; });
            if (empty($ids)) json_response(['success'=>false,'message'=>'No valid users to toggle'], 400);
            $stmt = $pdo->prepare('UPDATE users SET is_super_admin = 1 - IFNULL(is_super_admin,0) WHERE id = ?');
            foreach ($ids as $i) { $stmt->execute([$i]); }
            _audit_log($pdo, $user, 'bulk_toggle_super_admin', $ids);
            json_response(['success'=>true,'message'=>'Toggled super admin for selected users']);
        } else {
            json_response(['success'=>false,'message'=>'Unknown bulk op'], 400);
        }
    }

    json_response(['success'=>false,'message'=>'Unknown action'], 400);
}

json_response(['success'=>false,'message'=>'Method not allowed'], 405);
