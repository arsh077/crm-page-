<?php
session_start();

$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}
$usersFile = $dataDir . '/users.json';
$leadsFile = $dataDir . '/leads.json';
$sqliteFile = $dataDir . '/crm.sqlite';
$useSqlite = extension_loaded('pdo_sqlite');
$pdo = null;

function readJson(string $file, array $default): array
{
    if (!file_exists($file)) {
        return $default;
    }
    $raw = file_get_contents($file);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $default;
}

function writeJson(string $file, array $data): void
{
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
}

function ensureJsonSeed(string $file, array $data): void
{
    if (!file_exists($file)) {
        writeJson($file, $data);
    }
}

function isPasswordHash(string $value): bool
{
    return str_starts_with($value, '$2y$') || str_starts_with($value, '$argon2');
}

function verifyPassword(string $stored, string $input): bool
{
    if (isPasswordHash($stored)) {
        return password_verify($input, $stored);
    }
    return hash_equals($stored, $input);
}

function hashPassword(string $input): string
{
    return password_hash($input, PASSWORD_DEFAULT);
}

function initSqlite(PDO $pdo, array $seedUsers, array $seedLeads): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id TEXT PRIMARY KEY,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        role TEXT NOT NULL,
        avatar TEXT,
        password_hash TEXT NOT NULL,
        created_at TEXT NOT NULL
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS leads (
        id TEXT PRIMARY KEY,
        name TEXT NOT NULL,
        phone TEXT NOT NULL,
        state TEXT NOT NULL,
        status TEXT NOT NULL,
        assigned_to TEXT,
        assigned_by TEXT,
        created_at TEXT NOT NULL,
        business_name TEXT,
        business_nature TEXT,
        address TEXT,
        employee_count TEXT,
        city TEXT,
        railway_station TEXT,
        pincode TEXT,
        landmark TEXT,
        source TEXT,
        turnover_plan TEXT,
        notes TEXT
    )');

    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount === 0) {
        $stmt = $pdo->prepare('INSERT INTO users (id, name, email, role, avatar, password_hash, created_at) VALUES (:id, :name, :email, :role, :avatar, :password_hash, :created_at)');
        $now = date('c');
        foreach ($seedUsers as $user) {
            $stmt->execute([
                ':id' => $user['id'],
                ':name' => $user['name'],
                ':email' => $user['email'],
                ':role' => $user['role'],
                ':avatar' => $user['avatar'] ?? '',
                ':password_hash' => hashPassword($user['password'] ?? '123'),
                ':created_at' => $now
            ]);
        }
    }

    $leadCount = (int) $pdo->query('SELECT COUNT(*) FROM leads')->fetchColumn();
    if ($leadCount === 0) {
        $stmt = $pdo->prepare('INSERT INTO leads (
            id, name, phone, state, status, assigned_to, assigned_by, created_at,
            business_name, business_nature, address, employee_count, city, railway_station,
            pincode, landmark, source, turnover_plan, notes
        ) VALUES (
            :id, :name, :phone, :state, :status, :assigned_to, :assigned_by, :created_at,
            :business_name, :business_nature, :address, :employee_count, :city, :railway_station,
            :pincode, :landmark, :source, :turnover_plan, :notes
        )');
        foreach ($seedLeads as $lead) {
            $stmt->execute([
                ':id' => $lead['id'],
                ':name' => $lead['name'],
                ':phone' => $lead['phone'],
                ':state' => $lead['state'],
                ':status' => $lead['status'],
                ':assigned_to' => $lead['assignedTo'] ?? '',
                ':assigned_by' => $lead['assignedBy'] ?? '',
                ':created_at' => $lead['createdAt'],
                ':business_name' => $lead['businessName'] ?? '',
                ':business_nature' => $lead['businessNature'] ?? '',
                ':address' => $lead['address'] ?? '',
                ':employee_count' => $lead['employeeCount'] ?? '',
                ':city' => $lead['city'] ?? '',
                ':railway_station' => $lead['railwayStation'] ?? '',
                ':pincode' => $lead['pincode'] ?? '',
                ':landmark' => $lead['landmark'] ?? '',
                ':source' => $lead['source'] ?? '',
                ':turnover_plan' => $lead['turnoverPlan'] ?? '',
                ':notes' => $lead['notes'] ?? ''
            ]);
        }
    }
}

function loadUsers(bool $useSqlite, ?PDO $pdo, array $seedUsers, string $usersFile): array
{
    if ($useSqlite && $pdo) {
        $stmt = $pdo->query('SELECT id, name, email, role, avatar, password_hash AS password FROM users ORDER BY created_at ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    ensureJsonSeed($usersFile, $seedUsers);
    return readJson($usersFile, $seedUsers);
}

function loadLeads(bool $useSqlite, ?PDO $pdo, array $seedLeads, string $leadsFile): array
{
    if ($useSqlite && $pdo) {
        $stmt = $pdo->query('SELECT
            id, name, phone, state, status, assigned_to AS assignedTo, assigned_by AS assignedBy,
            created_at AS createdAt, business_name AS businessName, business_nature AS businessNature,
            address, employee_count AS employeeCount, city, railway_station AS railwayStation,
            pincode, landmark, source, turnover_plan AS turnoverPlan, notes
            FROM leads ORDER BY created_at DESC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    ensureJsonSeed($leadsFile, $seedLeads);
    return readJson($leadsFile, $seedLeads);
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatDate(string $iso): string
{
    $ts = strtotime($iso);
    return $ts ? date('d M Y', $ts) : '';
}

function findUser(array $users, string $id): ?array
{
    foreach ($users as $user) {
        if ($user['id'] === $id) {
            return $user;
        }
    }
    return null;
}

function currentUser(array $users): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    return findUser($users, $_SESSION['user_id']);
}

function roleIn(?array $user, array $roles): bool
{
    return $user && in_array($user['role'], $roles, true);
}

function leadsToCsv(array $leads, array $users): string
{
    $headers = [
        'ID', 'Name', 'Phone', 'State', 'Status', 'Assigned To', 'Date',
        'Business Name', 'Business Nature', 'Address', 'Pincode', 'City',
        'Employees', 'Turnover Plan', 'Source', 'Notes'
    ];
    $rows = [];
    foreach ($leads as $lead) {
        $assignedUser = $lead['assignedTo'] ? findUser($users, $lead['assignedTo']) : null;
        $rows[] = [
            $lead['id'],
            $lead['name'],
            $lead['phone'],
            $lead['state'],
            $lead['status'],
            $assignedUser ? $assignedUser['name'] : 'Unassigned',
            $lead['createdAt'],
            $lead['businessName'] ?? '',
            $lead['businessNature'] ?? '',
            $lead['address'] ?? '',
            $lead['pincode'] ?? '',
            $lead['city'] ?? '',
            $lead['employeeCount'] ?? '',
            $lead['turnoverPlan'] ?? '',
            $lead['source'] ?? '',
            $lead['notes'] ?? ''
        ];
    }
    $csv = implode(',', $headers) . "\n";
    foreach ($rows as $row) {
        $escaped = array_map(function ($value) {
            $value = (string) $value;
            if (str_contains($value, '"') || str_contains($value, ',') || str_contains($value, "\n")) {
                $value = '"' . str_replace('"', '""', $value) . '"';
            }
            return $value;
        }, $row);
        $csv .= implode(',', $escaped) . "\n";
    }
    return $csv;
}

function leadsToHtml(array $leads, array $users): string
{
    $userRows = '';
    foreach ($users as $user) {
        $userRows .= '<tr>';
        $userRows .= '<td>' . h($user['id']) . '</td>';
        $userRows .= '<td>' . h($user['name']) . '</td>';
        $userRows .= '<td>' . h($user['email']) . '</td>';
        $userRows .= '<td>' . h($user['role']) . '</td>';
        $userRows .= '</tr>';
    }
    if ($userRows === '') {
        $userRows = '<tr><td colspan="4">No users available</td></tr>';
    }

    $leadRows = '';
    foreach ($leads as $lead) {
        $assignedUser = $lead['assignedTo'] ? findUser($users, $lead['assignedTo']) : null;
        $leadRows .= '<tr>';
        $leadRows .= '<td>' . h($lead['id']) . '</td>';
        $leadRows .= '<td>' . h($lead['name']) . '</td>';
        $leadRows .= '<td>' . h($lead['phone']) . '</td>';
        $leadRows .= '<td>' . h($lead['state']) . '</td>';
        $leadRows .= '<td>' . h($lead['status']) . '</td>';
        $leadRows .= '<td>' . h($assignedUser ? $assignedUser['name'] : 'Unassigned') . '</td>';
        $leadRows .= '<td>' . h(formatDate($lead['createdAt'])) . '</td>';
        $leadRows .= '<td>' . h($lead['businessName'] ?? '') . '</td>';
        $leadRows .= '<td>' . h($lead['businessNature'] ?? '') . '</td>';
        $leadRows .= '<td>' . h($lead['address'] ?? '') . '</td>';
        $leadRows .= '<td>' . h($lead['pincode'] ?? '') . '</td>';
        $leadRows .= '<td>' . h($lead['city'] ?? '') . '</td>';
        $leadRows .= '<td>' . h($lead['employeeCount'] ?? '') . '</td>';
        $leadRows .= '<td>' . h($lead['turnoverPlan'] ?? '') . '</td>';
        $leadRows .= '<td>' . h($lead['source'] ?? '') . '</td>';
        $leadRows .= '<td>' . h($lead['notes'] ?? '') . '</td>';
        $leadRows .= '</tr>';
    }
    if ($leadRows === '') {
        $leadRows = '<tr><td colspan="16">No leads available</td></tr>';
    }

    $generatedOn = h(date('d M Y, h:i A'));
    return '<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>FSSAI CRM Export</title>
    <style>
      body { font-family: Arial, sans-serif; color: #111827; margin: 24px; }
      h1 { font-size: 24px; margin-bottom: 4px; }
      h2 { font-size: 18px; margin-top: 24px; }
      p { color: #6b7280; margin: 4px 0 16px; }
      table { width: 100%; border-collapse: collapse; margin-top: 8px; }
      th, td { border: 1px solid #e5e7eb; padding: 8px; font-size: 12px; text-align: left; }
      th { background: #f9fafb; }
      tbody tr:nth-child(even) { background: #f8fafc; }
    </style>
  </head>
  <body>
    <h1>FSSAI CRM Export</h1>
    <p>Generated on ' . $generatedOn . '</p>
    <h2>Users</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
        </tr>
      </thead>
      <tbody>
        ' . $userRows . '
      </tbody>
    </table>
    <h2>Leads</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Phone</th>
          <th>State</th>
          <th>Status</th>
          <th>Assigned To</th>
          <th>Date</th>
          <th>Business Name</th>
          <th>Business Nature</th>
          <th>Address</th>
          <th>Pincode</th>
          <th>City</th>
          <th>Employees</th>
          <th>Turnover Plan</th>
          <th>Source</th>
          <th>Notes</th>
        </tr>
      </thead>
      <tbody>
        ' . $leadRows . '
      </tbody>
    </table>
  </body>
</html>';
}

$seedUsers = [
    [
        'id' => 'u1',
        'name' => 'Admin User',
        'email' => 'admin@fssai.com',
        'role' => 'admin',
        'avatar' => 'https://picsum.photos/id/1005/100/100',
        'password' => '123'
    ],
    [
        'id' => 'u2',
        'name' => 'Rahul Manager',
        'email' => 'manager@fssai.com',
        'role' => 'manager',
        'avatar' => 'https://picsum.photos/id/1012/100/100',
        'password' => '123'
    ],
    [
        'id' => 'u3',
        'name' => 'Amit Employee',
        'email' => 'amit@fssai.com',
        'role' => 'employee',
        'avatar' => 'https://picsum.photos/id/1025/100/100',
        'password' => '123'
    ],
    [
        'id' => 'u4',
        'name' => 'Priya Employee',
        'email' => 'priya@fssai.com',
        'role' => 'employee',
        'avatar' => 'https://picsum.photos/id/1027/100/100',
        'password' => '123'
    ]
];

$seedLeads = [
    [
        'id' => 'l1',
        'name' => 'Ramesh Gupta',
        'phone' => '9876543210',
        'state' => 'Delhi',
        'status' => 'new',
        'createdAt' => '2023-10-01T10:00:00Z',
        'businessName' => 'Ramesh Traders',
        'businessNature' => 'Retail',
        'turnoverPlan' => 'Basic (1 Year) - < 12 Lakh',
        'pincode' => '110001'
    ],
    [
        'id' => 'l2',
        'name' => 'Suresh Patil',
        'phone' => '9123456789',
        'state' => 'Maharashtra',
        'status' => 'assigned',
        'assignedTo' => 'u3',
        'assignedBy' => 'u1',
        'createdAt' => '2023-10-02T14:30:00Z',
        'businessName' => 'Mumbai Spices',
        'businessNature' => 'Manufacturer',
        'turnoverPlan' => 'State - 12 Lakhs to 20 Crores',
        'pincode' => '400001'
    ],
    [
        'id' => 'l3',
        'name' => 'Amit Roy',
        'phone' => '8899776655',
        'state' => 'West Bengal',
        'status' => 'converted',
        'assignedTo' => 'u4',
        'assignedBy' => 'u2',
        'createdAt' => '2023-09-15T09:00:00Z',
        'businessName' => 'Kolkata Sweets',
        'businessNature' => 'Restaurant',
        'turnoverPlan' => 'Basic (5 Years) - < 12 Lakh',
        'pincode' => '700001'
    ],
    [
        'id' => 'l4',
        'name' => 'Velu Naik',
        'phone' => '7766554433',
        'state' => 'Tamil Nadu',
        'status' => 'contacted',
        'assignedTo' => 'u3',
        'assignedBy' => 'u2',
        'createdAt' => '2023-10-05T11:20:00Z',
        'businessName' => 'Chennai Bakes',
        'businessNature' => 'Retail',
        'turnoverPlan' => 'Basic (3 Years) - < 12 Lakh',
        'pincode' => '600001'
    ],
    [
        'id' => 'l5',
        'name' => 'Harpreet Singh',
        'phone' => '9988776655',
        'state' => 'Punjab',
        'status' => 'new',
        'createdAt' => '2023-10-06T16:45:00Z',
        'businessName' => 'Punjab Dairy',
        'businessNature' => 'Dairy',
        'turnoverPlan' => 'Central - > 20 Crores',
        'pincode' => '141001'
    ]
];

if ($useSqlite) {
    try {
        $pdo = new PDO('sqlite:' . $sqliteFile);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        initSqlite($pdo, $seedUsers, $seedLeads);
    } catch (Throwable $e) {
        $useSqlite = false;
        $pdo = null;
    }
}

$users = loadUsers($useSqlite, $pdo, $seedUsers, $usersFile);
$leads = loadLeads($useSqlite, $pdo, $seedLeads, $leadsFile);
$user = currentUser($users);

$action = $_POST['action'] ?? $_GET['action'] ?? null;
$page = $_GET['page'] ?? 'dashboard';

if ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $found = null;
    foreach ($users as $u) {
        if (strcasecmp($u['email'], $email) === 0) {
            $found = $u;
            break;
        }
    }
    if ($found) {
        $storedPassword = $found['password'] ?? '';
        if ($storedPassword !== '' && verifyPassword($storedPassword, $password)) {
            if (!$useSqlite && !isPasswordHash($storedPassword)) {
                foreach ($users as &$userRow) {
                    if ($userRow['id'] === $found['id']) {
                        $userRow['password'] = hashPassword($password);
                        break;
                    }
                }
                unset($userRow);
                writeJson($usersFile, $users);
            }
            $_SESSION['user_id'] = $found['id'];
            header('Location: ?page=dashboard');
            exit;
        }
    }
    $_SESSION['login_error'] = 'Invalid credentials. Default demo password: 123';
    header('Location: ?page=login');
    exit;
}

if ($action === 'logout') {
    session_destroy();
    header('Location: ?page=login');
    exit;
}

if (!$user && $page !== 'login') {
    header('Location: ?page=login');
    exit;
}

if ($action === 'add_lead' && $user) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $state = trim($_POST['state'] ?? '');
    if ($name !== '' && $phone !== '' && $state !== '') {
        $leadId = 'l' . time();
        $createdAt = date('c');
        $newLead = [
            'id' => $leadId,
            'name' => $name,
            'phone' => $phone,
            'state' => $state,
            'businessName' => trim($_POST['businessName'] ?? ''),
            'businessNature' => trim($_POST['businessNature'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'employeeCount' => trim($_POST['employeeCount'] ?? ''),
            'city' => trim($_POST['city'] ?? ''),
            'railwayStation' => trim($_POST['railwayStation'] ?? ''),
            'pincode' => trim($_POST['pincode'] ?? ''),
            'landmark' => trim($_POST['landmark'] ?? ''),
            'source' => trim($_POST['source'] ?? ''),
            'turnoverPlan' => trim($_POST['turnoverPlan'] ?? ''),
            'status' => 'new',
            'assignedTo' => '',
            'assignedBy' => '',
            'createdAt' => $createdAt,
            'notes' => trim($_POST['notes'] ?? '')
        ];
        if ($useSqlite && $pdo) {
            $stmt = $pdo->prepare('INSERT INTO leads (
                id, name, phone, state, status, assigned_to, assigned_by, created_at,
                business_name, business_nature, address, employee_count, city, railway_station,
                pincode, landmark, source, turnover_plan, notes
            ) VALUES (
                :id, :name, :phone, :state, :status, :assigned_to, :assigned_by, :created_at,
                :business_name, :business_nature, :address, :employee_count, :city, :railway_station,
                :pincode, :landmark, :source, :turnover_plan, :notes
            )');
            $stmt->execute([
                ':id' => $leadId,
                ':name' => $name,
                ':phone' => $phone,
                ':state' => $state,
                ':status' => 'new',
                ':assigned_to' => '',
                ':assigned_by' => '',
                ':created_at' => $createdAt,
                ':business_name' => $newLead['businessName'],
                ':business_nature' => $newLead['businessNature'],
                ':address' => $newLead['address'],
                ':employee_count' => $newLead['employeeCount'],
                ':city' => $newLead['city'],
                ':railway_station' => $newLead['railwayStation'],
                ':pincode' => $newLead['pincode'],
                ':landmark' => $newLead['landmark'],
                ':source' => $newLead['source'],
                ':turnover_plan' => $newLead['turnoverPlan'],
                ':notes' => $newLead['notes']
            ]);
        } else {
            array_unshift($leads, $newLead);
            writeJson($leadsFile, $leads);
        }
    }
    header('Location: ?page=leads');
    exit;
}

if ($action === 'assign_lead' && roleIn($user, ['admin', 'manager'])) {
    $leadId = $_POST['lead_id'] ?? '';
    $assigneeId = $_POST['assignee_id'] ?? '';
    if ($useSqlite && $pdo) {
        $stmt = $pdo->prepare('UPDATE leads SET assigned_to = :assigned_to, assigned_by = :assigned_by, status = :status WHERE id = :id');
        $stmt->execute([
            ':assigned_to' => $assigneeId,
            ':assigned_by' => $user['id'],
            ':status' => 'assigned',
            ':id' => $leadId
        ]);
    } else {
        foreach ($leads as &$lead) {
            if ($lead['id'] === $leadId) {
                $lead['assignedTo'] = $assigneeId;
                $lead['assignedBy'] = $user['id'];
                $lead['status'] = 'assigned';
                break;
            }
        }
        unset($lead);
        writeJson($leadsFile, $leads);
    }
    header('Location: ?page=leads');
    exit;
}

if ($action === 'update_status' && roleIn($user, ['employee'])) {
    $leadId = $_POST['lead_id'] ?? '';
    $status = $_POST['status'] ?? '';
    $allowed = ['new', 'contacted', 'converted', 'rejected'];
    if (in_array($status, $allowed, true)) {
        if ($useSqlite && $pdo) {
            $stmt = $pdo->prepare('UPDATE leads SET status = :status WHERE id = :id AND assigned_to = :assigned_to');
            $stmt->execute([
                ':status' => $status,
                ':id' => $leadId,
                ':assigned_to' => $user['id']
            ]);
        } else {
            foreach ($leads as &$lead) {
                if ($lead['id'] === $leadId && $lead['assignedTo'] === $user['id']) {
                    $lead['status'] = $status;
                    break;
                }
            }
            unset($lead);
            writeJson($leadsFile, $leads);
        }
    }
    header('Location: ?page=leads');
    exit;
}

if ($action === 'add_user' && roleIn($user, ['admin', 'manager'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'employee';
    $password = trim($_POST['password'] ?? '');
    if ($name !== '' && $email !== '' && $password !== '') {
        $userId = 'u' . time();
        $avatar = 'https://picsum.photos/seed/' . time() . '/100/100';
        $passwordHash = hashPassword($password);
        if ($useSqlite && $pdo) {
            $stmt = $pdo->prepare('INSERT INTO users (id, name, email, role, avatar, password_hash, created_at) VALUES (:id, :name, :email, :role, :avatar, :password_hash, :created_at)');
            $stmt->execute([
                ':id' => $userId,
                ':name' => $name,
                ':email' => $email,
                ':role' => $role,
                ':avatar' => $avatar,
                ':password_hash' => $passwordHash,
                ':created_at' => date('c')
            ]);
        } else {
            $users[] = [
                'id' => $userId,
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'avatar' => $avatar,
                'password' => $passwordHash
            ];
            writeJson($usersFile, $users);
        }
    }
    header('Location: ?page=team');
    exit;
}

if ($action === 'download_csv' && $user) {
    $users = loadUsers($useSqlite, $pdo, $seedUsers, $usersFile);
    $leads = loadLeads($useSqlite, $pdo, $seedLeads, $leadsFile);
    $csv = leadsToCsv($leads, $users);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="fssai_leads_' . date('Y-m-d') . '.csv"');
    echo $csv;
    exit;
}

if ($action === 'download_html' && $user) {
    $users = loadUsers($useSqlite, $pdo, $seedUsers, $usersFile);
    $leads = loadLeads($useSqlite, $pdo, $seedLeads, $leadsFile);
    $html = leadsToHtml($leads, $users);
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="fssai_crm_export_' . date('Y-m-d') . '.html"');
    echo $html;
    exit;
}

if ($action === 'archive_and_download' && roleIn($user, ['admin'])) {
    $users = loadUsers($useSqlite, $pdo, $seedUsers, $usersFile);
    $leads = loadLeads($useSqlite, $pdo, $seedLeads, $leadsFile);
    $csv = leadsToCsv($leads, $users);
    $threeMonthsAgo = new DateTime();
    $threeMonthsAgo->modify('-3 months');
    if ($useSqlite && $pdo) {
        $cutoff = $threeMonthsAgo->format('c');
        $stmt = $pdo->prepare('DELETE FROM leads WHERE created_at <= :cutoff');
        $stmt->execute([':cutoff' => $cutoff]);
    } else {
        $leads = array_values(array_filter($leads, function ($lead) use ($threeMonthsAgo) {
            $created = new DateTime($lead['createdAt']);
            return $created > $threeMonthsAgo;
        }));
        writeJson($leadsFile, $leads);
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="fssai_leads_archive_' . date('Y-m-d') . '.csv"');
    echo $csv;
    exit;
}

$loginError = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);

$menuItems = [
    ['id' => 'dashboard', 'label' => 'Dashboard', 'roles' => ['admin', 'manager', 'employee']],
    ['id' => 'leads', 'label' => 'All Leads', 'roles' => ['admin', 'manager', 'employee']],
    ['id' => 'team', 'label' => 'Manage Team', 'roles' => ['admin', 'manager']],
    ['id' => 'reports', 'label' => 'Archive & Reports', 'roles' => ['admin']]
];

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>FSSAI CRM Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
  </head>
  <body class="bg-gray-50 text-gray-900">
    <?php if ($page === 'login') : ?>
      <div class="min-h-screen flex items-center justify-center p-6 bg-slate-900">
        <div class="w-full max-w-md bg-white rounded-xl shadow-lg p-8">
          <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">FSSAI CRM Login</h1>
            <p class="text-sm text-gray-500">Sign in to continue</p>
          </div>
          <?php if ($loginError) : ?>
            <div class="mb-4 rounded-lg bg-red-50 text-red-700 px-4 py-2 text-sm">
              <?php echo h($loginError); ?>
            </div>
          <?php endif; ?>
          <form method="post" class="space-y-4">
            <input type="hidden" name="action" value="login" />
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
              <input type="email" name="email" required class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" placeholder="admin@fssai.com" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
              <input type="password" name="password" required class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" placeholder="Default: 123" />
            </div>
            <button type="submit" class="w-full bg-blue-600 text-white rounded-lg py-2 hover:bg-blue-700">Sign in</button>
          </form>
          <div class="mt-6 text-center text-xs text-gray-500 bg-gray-50 p-3 rounded-lg border">
            <div>Demo Accounts</div>
            <div>Admin: admin@fssai.com (123)</div>
            <div>Emp: amit@fssai.com (123)</div>
          </div>
        </div>
      </div>
    <?php else : ?>
      <div class="flex min-h-screen">
        <aside class="w-64 bg-slate-900 text-white hidden lg:flex flex-col">
          <div class="h-16 flex items-center justify-center bg-slate-800 border-b border-slate-700">
            <span class="text-xl font-bold tracking-wider">FSSAI CRM</span>
          </div>
          <nav class="px-4 py-6 space-y-2">
            <?php foreach ($menuItems as $item) : ?>
              <?php if (roleIn($user, $item['roles'])) : ?>
                <a href="?page=<?php echo h($item['id']); ?>" class="block px-4 py-2 rounded-lg <?php echo $page === $item['id'] ? 'bg-slate-700' : 'hover:bg-slate-800'; ?>">
                  <?php echo h($item['label']); ?>
                </a>
              <?php endif; ?>
            <?php endforeach; ?>
          </nav>
          <div class="mt-auto px-4 pb-6">
            <form method="post">
              <input type="hidden" name="action" value="logout" />
              <button class="w-full bg-slate-800 hover:bg-slate-700 text-white px-4 py-2 rounded-lg">Logout</button>
            </form>
          </div>
        </aside>

        <div class="flex-1 flex flex-col">
          <header class="h-16 bg-white border-b border-gray-200 px-6 flex items-center justify-between">
            <span class="font-semibold">Welcome, <?php echo h($user['name']); ?></span>
            <span class="text-sm text-gray-500"><?php echo h(ucfirst($user['role'])); ?></span>
          </header>

          <main class="flex-1 p-6">
            <?php if ($page === 'dashboard') : ?>
              <?php
                $relevantLeads = $leads;
                if ($user['role'] === 'employee') {
                    $relevantLeads = array_values(array_filter($leads, function ($lead) use ($user) {
                        return $lead['assignedTo'] === $user['id'];
                    }));
                }
                $stats = [
                    'total' => count($relevantLeads),
                    'new' => count(array_filter($relevantLeads, fn($l) => $l['status'] === 'new')),
                    'assigned' => count(array_filter($relevantLeads, fn($l) => $l['status'] === 'assigned')),
                    'converted' => count(array_filter($relevantLeads, fn($l) => $l['status'] === 'converted'))
                ];
                $statusData = [
                    ['label' => 'New', 'value' => $stats['new'], 'color' => '#3b82f6'],
                    ['label' => 'Assigned', 'value' => $stats['assigned'], 'color' => '#f59e0b'],
                    ['label' => 'Converted', 'value' => $stats['converted'], 'color' => '#10b981'],
                    ['label' => 'Others', 'value' => max(0, $stats['total'] - ($stats['new'] + $stats['assigned'] + $stats['converted'])), 'color' => '#6b7280']
                ];
              ?>
              <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold">Dashboard</h1>
                <span class="text-sm text-gray-500">Overview for <?php echo h($user['name']); ?></span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                <div class="bg-white rounded-xl border p-4">
                  <div class="text-sm text-gray-500">Total Leads</div>
                  <div class="text-2xl font-bold"><?php echo h($stats['total']); ?></div>
                </div>
                <div class="bg-white rounded-xl border p-4">
                  <div class="text-sm text-gray-500">Pending / New</div>
                  <div class="text-2xl font-bold"><?php echo h($stats['new']); ?></div>
                </div>
                <div class="bg-white rounded-xl border p-4">
                  <div class="text-sm text-gray-500">Assigned</div>
                  <div class="text-2xl font-bold"><?php echo h($stats['assigned']); ?></div>
                </div>
                <div class="bg-white rounded-xl border p-4">
                  <div class="text-sm text-gray-500">Converted</div>
                  <div class="text-2xl font-bold"><?php echo h($stats['converted']); ?></div>
                </div>
              </div>
              <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl border p-4">
                  <div class="font-semibold mb-4">Lead Status Distribution</div>
                  <canvas id="statusChart" height="200"></canvas>
                </div>
                <div class="bg-white rounded-xl border p-4">
                  <div class="font-semibold mb-4">Quick Summary</div>
                  <ul class="space-y-2 text-sm text-gray-600">
                    <li>Total Leads: <?php echo h($stats['total']); ?></li>
                    <li>New Leads: <?php echo h($stats['new']); ?></li>
                    <li>Assigned Leads: <?php echo h($stats['assigned']); ?></li>
                    <li>Converted Leads: <?php echo h($stats['converted']); ?></li>
                  </ul>
                </div>
              </div>
              <script>
                const statusData = <?php echo json_encode($statusData); ?>;
                const ctx = document.getElementById('statusChart');
                if (ctx) {
                  new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                      labels: statusData.map(item => item.label),
                      datasets: [{
                        data: statusData.map(item => item.value),
                        backgroundColor: statusData.map(item => item.color)
                      }]
                    },
                    options: {
                      plugins: {
                        legend: { position: 'bottom' }
                      }
                    }
                  });
                }
              </script>
            <?php elseif ($page === 'leads') : ?>
              <?php
                $searchTerm = trim($_GET['q'] ?? '');
                $statusFilter = $_GET['status'] ?? 'all';
                $filteredLeads = array_values(array_filter($leads, function ($lead) use ($user, $searchTerm, $statusFilter) {
                    if ($user['role'] === 'employee' && $lead['assignedTo'] !== $user['id']) {
                        return false;
                    }
                    $matchesSearch = true;
                    if ($searchTerm !== '') {
                        $haystack = strtolower(
                            ($lead['name'] ?? '') . ' ' .
                            ($lead['phone'] ?? '') . ' ' .
                            ($lead['businessName'] ?? '') . ' ' .
                            ($lead['state'] ?? '')
                        );
                        $matchesSearch = str_contains($haystack, strtolower($searchTerm));
                    }
                    $matchesStatus = $statusFilter === 'all' || $lead['status'] === $statusFilter;
                    return $matchesSearch && $matchesStatus;
                }));
                $viewLeadId = $_GET['view'] ?? '';
                $viewLead = null;
                foreach ($leads as $lead) {
                    if ($lead['id'] === $viewLeadId) {
                        $viewLead = $lead;
                        break;
                    }
                }
                $employees = array_values(array_filter($users, fn($u) => $u['role'] !== 'admin'));
              ?>
              <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                <h1 class="text-2xl font-bold">Leads Management</h1>
              </div>
              <details class="bg-white rounded-xl border p-4 mb-6">
                <summary class="font-semibold cursor-pointer">Add New Lead</summary>
                <form method="post" class="mt-4 space-y-4">
                  <input type="hidden" name="action" value="add_lead" />
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                      <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                      <input required name="name" type="text" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" />
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">Phone *</label>
                      <input required name="phone" type="text" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" />
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">State *</label>
                      <input required name="state" type="text" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" />
                    </div>
                    <div class="md:col-span-2">
                      <label class="block text-sm font-medium text-gray-700 mb-1">Business Name</label>
                      <input name="businessName" type="text" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" />
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">Business Nature</label>
                      <input name="businessNature" type="text" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" />
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">Employees</label>
                      <input name="employeeCount" type="text" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" />
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                      <input name="address" type="text" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" />
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">City/Village</label>
                      <input name="city" type="text" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" />
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">Pincode</label>
                      <input name="pincode" type="text" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" />
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">Landmark</label>
                      <input name="landmark" type="text" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" />
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">Source</label>
                      <input name="source" type="text" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" />
                    </div>
                    <div class="md:col-span-2">
                      <label class="block text-sm font-medium text-gray-700 mb-1">Selected Plan</label>
                      <select name="turnoverPlan" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                        <option value="">-- Select Plan --</option>
                        <option value="Basic (1 Year) - < 12 Lakh">Basic (1 Year) - Less than 12 Lakh</option>
                        <option value="Basic (3 Years) - < 12 Lakh">Basic (3 Years) - Less than 12 Lakh</option>
                        <option value="Basic (5 Years) - < 12 Lakh">Basic (5 Years) - Less than 12 Lakh</option>
                        <option value="State - 12L to 20Cr">State - 12 Lakhs to 20 Crores</option>
                        <option value="Central - > 20Cr">Central - Above 20 Crores</option>
                      </select>
                    </div>
                  </div>
                  <div class="flex justify-end pt-4">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Save Lead</button>
                  </div>
                </form>
              </details>
              <form method="get" class="bg-white p-4 rounded-xl shadow-sm border mb-6 flex flex-col md:flex-row gap-4 items-center">
                <input type="hidden" name="page" value="leads" />
                <input type="text" name="q" value="<?php echo h($searchTerm); ?>" placeholder="Search by name, business, phone, or state..." class="w-full md:flex-1 border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none" />
                <select name="status" class="w-full md:w-48 border rounded-lg p-2 bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                  <?php
                    $options = ['all' => 'All Status', 'new' => 'New', 'assigned' => 'Assigned', 'contacted' => 'Contacted', 'converted' => 'Converted', 'rejected' => 'Rejected'];
                    foreach ($options as $value => $label) {
                        $selected = $statusFilter === $value ? 'selected' : '';
                        echo '<option value="' . h($value) . '" ' . $selected . '>' . h($label) . '</option>';
                    }
                  ?>
                </select>
                <button class="px-4 py-2 bg-gray-800 text-white rounded-lg">Apply</button>
              </form>

              <?php if ($viewLead) : ?>
                <div class="bg-white rounded-xl border p-6 mb-6">
                  <div class="flex justify-between items-center mb-4">
                    <div>
                      <h2 class="text-xl font-bold">Application Details</h2>
                      <p class="text-sm text-gray-500">Lead ID: <?php echo h($viewLead['id']); ?></p>
                    </div>
                    <a class="text-sm text-blue-600" href="?page=leads">Close</a>
                  </div>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                    <div>
                      <div class="font-semibold mb-2">Contact Information</div>
                      <div class="grid grid-cols-2 gap-2">
                        <span class="text-gray-500">Name:</span><span class="font-medium"><?php echo h($viewLead['name']); ?></span>
                        <span class="text-gray-500">Phone:</span><span class="font-medium"><?php echo h($viewLead['phone']); ?></span>
                        <span class="text-gray-500">State:</span><span class="font-medium"><?php echo h($viewLead['state']); ?></span>
                      </div>
                    </div>
                    <div>
                      <div class="font-semibold mb-2">Business Details</div>
                      <div class="grid grid-cols-2 gap-2">
                        <span class="text-gray-500">Name:</span><span class="font-medium"><?php echo h($viewLead['businessName'] ?? '-'); ?></span>
                        <span class="text-gray-500">Nature:</span><span class="font-medium"><?php echo h($viewLead['businessNature'] ?? '-'); ?></span>
                        <span class="text-gray-500">Employees:</span><span class="font-medium"><?php echo h($viewLead['employeeCount'] ?? '-'); ?></span>
                      </div>
                    </div>
                    <div class="md:col-span-2">
                      <div class="font-semibold mb-2">Location & Address</div>
                      <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                        <div><span class="text-gray-500">Address:</span> <span class="font-medium"><?php echo h($viewLead['address'] ?? '-'); ?></span></div>
                        <div><span class="text-gray-500">City/Village:</span> <span class="font-medium"><?php echo h($viewLead['city'] ?? '-'); ?></span></div>
                        <div><span class="text-gray-500">Pincode:</span> <span class="font-medium"><?php echo h($viewLead['pincode'] ?? '-'); ?></span></div>
                        <div><span class="text-gray-500">Landmark:</span> <span class="font-medium"><?php echo h($viewLead['landmark'] ?? '-'); ?></span></div>
                      </div>
                    </div>
                    <div class="md:col-span-2">
                      <div class="font-semibold mb-2">License Plan Selection</div>
                      <div class="bg-blue-50 p-3 rounded-lg border border-blue-100">
                        <?php echo h($viewLead['turnoverPlan'] ?? 'No plan selected'); ?>
                      </div>
                      <div class="mt-2"><span class="text-gray-500">Source:</span> <span class="font-medium"><?php echo h($viewLead['source'] ?? 'Website'); ?></span></div>
                    </div>
                  </div>
                </div>
              <?php endif; ?>

              <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                <div class="overflow-x-auto">
                  <table class="w-full text-left border-collapse">
                    <thead>
                      <tr class="bg-gray-50 border-b text-xs font-semibold text-gray-600 uppercase tracking-wider">
                        <th class="px-6 py-4">Lead Name</th>
                        <th class="px-6 py-4">Business</th>
                        <th class="px-6 py-4">State</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Assigned To</th>
                        <th class="px-6 py-4">Date</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y">
                      <?php if (count($filteredLeads) === 0) : ?>
                        <tr><td colspan="7" class="px-6 py-8 text-center text-gray-500">No leads found matching your criteria.</td></tr>
                      <?php endif; ?>
                      <?php foreach ($filteredLeads as $lead) : ?>
                        <?php $assignedUser = $lead['assignedTo'] ? findUser($users, $lead['assignedTo']) : null; ?>
                        <tr class="hover:bg-gray-50">
                          <td class="px-6 py-4">
                            <div class="font-medium"><?php echo h($lead['name']); ?></div>
                            <div class="text-xs text-gray-500"><?php echo h($lead['phone']); ?></div>
                          </td>
                          <td class="px-6 py-4">
                            <div class="text-sm font-medium"><?php echo h($lead['businessName'] ?? 'N/A'); ?></div>
                            <div class="text-xs text-gray-500"><?php echo h($lead['businessNature'] ?? ''); ?></div>
                          </td>
                          <td class="px-6 py-4 text-sm text-gray-600"><?php echo h($lead['state']); ?></td>
                          <td class="px-6 py-4 text-sm">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $lead['status'] === 'new' ? 'bg-blue-100 text-blue-700' : ($lead['status'] === 'assigned' ? 'bg-yellow-100 text-yellow-700' : ($lead['status'] === 'contacted' ? 'bg-purple-100 text-purple-700' : ($lead['status'] === 'converted' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'))); ?>">
                              <?php echo h(ucfirst($lead['status'])); ?>
                            </span>
                          </td>
                          <td class="px-6 py-4 text-sm">
                            <?php if ($assignedUser) : ?>
                              <?php echo h($assignedUser['name']); ?>
                            <?php else : ?>
                              <span class="text-xs text-gray-400 italic">Unassigned</span>
                            <?php endif; ?>
                          </td>
                          <td class="px-6 py-4 text-sm text-gray-500"><?php echo h(formatDate($lead['createdAt'])); ?></td>
                          <td class="px-6 py-4 text-right space-y-2">
                            <a href="?page=leads&view=<?php echo h($lead['id']); ?>" class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded inline-block">View</a>
                            <?php if (roleIn($user, ['admin', 'manager'])) : ?>
                              <form method="post" class="flex items-center justify-end gap-2">
                                <input type="hidden" name="action" value="assign_lead" />
                                <input type="hidden" name="lead_id" value="<?php echo h($lead['id']); ?>" />
                                <select name="assignee_id" class="text-xs border rounded p-1 bg-white">
                                  <?php foreach ($employees as $employee) : ?>
                                    <option value="<?php echo h($employee['id']); ?>" <?php echo $lead['assignedTo'] === $employee['id'] ? 'selected' : ''; ?>>
                                      <?php echo h($employee['name']); ?>
                                    </option>
                                  <?php endforeach; ?>
                                </select>
                                <button class="text-xs bg-indigo-50 text-indigo-600 px-2 py-1 rounded">Assign</button>
                              </form>
                            <?php endif; ?>
                            <?php if ($user['role'] === 'employee' && $lead['assignedTo'] === $user['id']) : ?>
                              <form method="post" class="flex items-center justify-end gap-2">
                                <input type="hidden" name="action" value="update_status" />
                                <input type="hidden" name="lead_id" value="<?php echo h($lead['id']); ?>" />
                                <select name="status" class="text-xs border rounded p-1 bg-white">
                                  <?php foreach (['new', 'contacted', 'converted', 'rejected'] as $statusOption) : ?>
                                    <option value="<?php echo h($statusOption); ?>" <?php echo $lead['status'] === $statusOption ? 'selected' : ''; ?>>
                                      <?php echo h(ucfirst($statusOption)); ?>
                                    </option>
                                  <?php endforeach; ?>
                                </select>
                                <button class="text-xs bg-emerald-50 text-emerald-700 px-2 py-1 rounded">Update</button>
                              </form>
                            <?php endif; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            <?php elseif ($page === 'team') : ?>
              <?php if (!roleIn($user, ['admin', 'manager'])) : ?>
                <div class="p-6 bg-white rounded-xl border">Access Denied</div>
              <?php else : ?>
                <div class="flex justify-between items-center mb-6">
                  <h1 class="text-2xl font-bold">Team Management</h1>
                </div>
                <details class="bg-white rounded-xl border p-4 mb-6">
                  <summary class="font-semibold cursor-pointer">Add Employee</summary>
                  <form method="post" class="mt-4 space-y-4">
                    <input type="hidden" name="action" value="add_user" />
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                      <input required name="name" type="text" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-green-500 outline-none" />
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">Email ID</label>
                      <input required name="email" type="email" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-green-500 outline-none" />
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">Assign Password</label>
                      <input required name="password" type="text" class="w-full border rounded-lg p-2 focus:ring-2 focus:ring-green-500 outline-none" />
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                      <select name="role" class="w-full border rounded-lg p-2 bg-white focus:ring-2 focus:ring-green-500 outline-none">
                        <option value="employee">Employee</option>
                        <option value="manager">Manager</option>
                      </select>
                    </div>
                    <div class="flex justify-end">
                      <button class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">Create Employee</button>
                    </div>
                  </form>
                </details>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                  <?php foreach ($users as $member) : ?>
                    <div class="bg-white rounded-xl shadow-sm border p-6 text-center">
                      <img src="<?php echo h($member['avatar'] ?? ''); ?>" class="w-20 h-20 rounded-full mx-auto mb-4 border-4 border-gray-50" alt="" />
                      <h3 class="font-bold text-lg"><?php echo h($member['name']); ?></h3>
                      <div class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-4"><?php echo h($member['role']); ?></div>
                      <div class="text-sm text-gray-600"><?php echo h($member['email']); ?></div>
                      <?php if (!empty($member['password'])) : ?>
                        <div class="mt-2 text-xs text-green-600 bg-green-50 py-1 rounded">Password: Set</div>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            <?php elseif ($page === 'reports') : ?>
              <?php if (!roleIn($user, ['admin'])) : ?>
                <div class="p-6 bg-white rounded-xl border">Access Denied</div>
              <?php else : ?>
                <div class="max-w-4xl">
                  <h1 class="text-2xl font-bold text-gray-800 mb-6">Data Archiving & Reports</h1>
                  <div class="bg-white rounded-xl shadow-sm border p-8">
                    <h3 class="text-lg font-bold text-gray-800 mb-2">Monthly CSV Archive</h3>
                    <p class="text-gray-600 mb-4">Download all lead data to a CSV file compatible with Excel.</p>
                    <div class="flex flex-wrap gap-3">
                      <a href="?action=download_csv" class="bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg">Download CSV Only</a>
                      <a href="?action=download_html" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">Download HTML Report</a>
                    </div>
                  </div>
                  <div class="mt-8 bg-red-50 rounded-xl border p-8">
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Archive & Cleanup Old Data</h3>
                    <p class="text-gray-700 mb-4">This action will download a CSV backup and delete leads older than 3 months.</p>
                    <form method="post" onsubmit="return confirm('This will download all current leads as CSV and then delete leads older than 3 months. Continue?');">
                      <input type="hidden" name="action" value="archive_and_download" />
                      <button class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">Archive & Delete Old Data</button>
                    </form>
                  </div>
                </div>
              <?php endif; ?>
            <?php else : ?>
              <div class="p-6 bg-white rounded-xl border">Page not found</div>
            <?php endif; ?>
          </main>
        </div>
      </div>
    <?php endif; ?>
  </body>
</html>
