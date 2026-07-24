<?php
require_once __DIR__ . '/auth.php';
require_role(['super_admin']);
require_once __DIR__ . '/config.php';

$pdo = get_db();

// Ensure suspended column exists (safe to call repeatedly).
try {
    $pdo->exec('ALTER TABLE users ADD COLUMN suspended TINYINT(1) NOT NULL DEFAULT 0');
} catch (Throwable $e) {
    // Ignore if column already exists or ALTER not supported.
}

function generate_unique_username(PDO $pdo, string $email, string $fullName): string
{
    $emailLocalPart = strtolower(trim((string)strtok($email, '@')));
    $nameFallback = strtolower(trim($fullName));
    $base = $emailLocalPart !== '' ? $emailLocalPart : $nameFallback;
    $base = preg_replace('/[^a-z0-9._-]+/', '.', $base) ?? '';
    $base = trim($base, '.-_');

    if ($base === '') {
        $base = 'user';
    }

    $base = substr($base, 0, 100);
    $candidate = $base;
    $suffix = 1;
    $check = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');

    while (true) {
        $check->execute([$candidate]);
        if (!$check->fetch()) {
            return $candidate;
        }

        $suffixLabel = (string)$suffix;
        $candidate = substr($base, 0, 100 - strlen($suffixLabel) - 1) . '-' . $suffixLabel;
        $suffix++;
    }
}

// Handle suspend / delete actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'create') {
        $fullName = trim($_POST['full_name'] ?? '');
        $contactNumber = trim($_POST['contact_number'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'user';
        if (!in_array($role, ['user', 'admin', 'super_admin'], true)) {
            $role = 'user';
        }

        if ($fullName === '' || $email === '' || $password === '') {
            header('Location: user_management.php?status=invalid');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            header('Location: user_management.php?status=invalid_email');
            exit;
        }

        try {
            $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);
            if ($check->fetch()) {
                header('Location: user_management.php?status=exists');
                exit;
            }

            $username = generate_unique_username($pdo, $email, $fullName);
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (username, full_name, contact_number, email, password_hash, role) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$username, $fullName, $contactNumber ?: null, $email, $hash, $role]);
            log_action($pdo, 'create_user', 'Created user account for ' . $email);
            header('Location: user_management.php?status=created');
            exit;
        } catch (Throwable $e) {
            header('Location: user_management.php?status=error');
            exit;
        }
    }

    if ($id > 0 && in_array($action, ['suspend', 'delete'], true)) {
        if ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ? AND role <> "super_admin"');
            $stmt->execute([$id]);
        } elseif ($action === 'suspend') {
            $stmt = $pdo->prepare('UPDATE users SET suspended = 1 WHERE id = ? AND role <> "super_admin"');
            $stmt->execute([$id]);
        }
        header('Location: user_management.php');
        exit;
    }
}

// Fetch all admin and super_admin users.
$status = $_GET['status'] ?? '';
$statusMessage = null;
$statusClass = 'alert';

if ($status === 'created') {
    $statusMessage = 'User account created successfully.';
    $statusClass = 'alert';
} elseif ($status === 'exists') {
    $statusMessage = 'That email address is already in use.';
    $statusClass = 'alert alert--error';
} elseif ($status === 'invalid') {
    $statusMessage = 'Please complete all required account fields.';
    $statusClass = 'alert alert--error';
} elseif ($status === 'invalid_email') {
    $statusMessage = 'Please enter a valid email address.';
    $statusClass = 'alert alert--error';
} elseif ($status === 'error') {
    $statusMessage = 'The account could not be created. Please try again.';
    $statusClass = 'alert alert--error';
}

$usersStmt = $pdo->query('SELECT id, full_name, contact_number, email, role, created_at, IFNULL(suspended,0) AS suspended FROM users ORDER BY role DESC, full_name ASC');
$users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'User Management';
include __DIR__ . '/includes/header.php';
?>
<div class="layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="main">
        <div class="main__topbar">
            <div>
                <div class="main__title">User Management</div>
            </div>
        </div>

        <section class="card">
            <div class="card__header">
                <div class="card__title">Add Account</div>
                <button type="button" class="btn btn--outline btn--small" data-open-modal="#add-account-modal">
                    Add Account
                </button>
            </div>
            <?php if ($statusMessage): ?>
                <div class="<?php echo htmlspecialchars($statusClass); ?>"><?php echo htmlspecialchars($statusMessage); ?></div>
            <?php endif; ?>
        </section>

        <section class="card" style="margin-top:16px;">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Contact Number</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$users): ?>
                            <tr>
                                <td colspan="7" class="muted">No users found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td><?php echo htmlspecialchars($u['contact_number'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($u['role']); ?></td>
                                    <td>
                                        <?php if ((int)$u['suspended'] === 1): ?>
                                            <span class="badge badge--muted">Suspended</span>
                                        <?php else: ?>
                                            <span class="badge badge--success">Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars(date('M d, Y', strtotime($u['created_at']))); ?></td>
                                    <td class="text-right">
                                        <?php if ($u['role'] !== 'super_admin'): ?>
                                            <form method="post" style="display:inline-block;margin-right:4px;">
                                                <?php echo csrf_input(); ?>
                                                <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                                <input type="hidden" name="action" value="suspend">
                                                <button type="submit" class="btn btn--outline btn--small" data-confirm="Suspend this account?">Suspend</button>
                                            </form>
                                            <form method="post" style="display:inline-block;">
                                                <?php echo csrf_input(); ?>
                                                <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <button type="submit" class="btn btn--danger btn--small" data-confirm="Delete this account?">Delete</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="muted" style="font-size:0.8rem;">Protected</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <div class="modal" id="add-account-modal">
            <div class="modal__content">
                <div class="modal__header">
                    <div class="modal__title">Add Account</div>
                    <button class="btn btn--outline btn--small" data-close-modal>Close</button>
                </div>
                <div class="modal__body">
                    <form method="post" class="form-grid">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="create">
                        <div class="field field--full">
                            <label for="full_name">Full Name</label>
                            <input id="full_name" name="full_name" type="text" data-no-uppercase="1" required>
                        </div>
                        <div class="field field--full">
                            <label for="contact_number">Contact Number</label>
                            <input id="contact_number" name="contact_number" type="text" data-no-uppercase="1" required>
                        </div>
                        <div class="field field--full">
                            <label for="email">Email (Gmail)</label>
                            <input id="email" name="email" type="email" data-no-uppercase="1" required>
                        </div>
                        <div class="field field--full">
                            <label for="password">Password</label>
                            <input id="password" name="password" type="password" required>
                        </div>
                        <div class="field field--full">
                            <label for="role">Role</label>
                            <select id="role" name="role" required>
                                <option value="user">User</option>
                                <option value="admin">Admin</option>
                                <option value="super_admin">Super Admin</option>
                            </select>
                        </div>
                        <div class="modal__footer field--full">
                            <button type="button" class="btn btn--outline btn--small" data-close-modal>Cancel</button>
                            <button type="submit" class="btn btn--small">Create Account</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
