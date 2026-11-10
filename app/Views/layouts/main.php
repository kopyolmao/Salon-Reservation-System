<?php
$role = session('role');
$loggedIn = (bool) session('user_id');
$path = trim(uri_string(), '/');
$isStaff = in_array($role, ['superadmin', 'manager', 'receptionist'], true);
$isWorker = $isStaff || $role === 'stylist';
$roleLabel = [
    'superadmin' => 'Owner',
    'manager' => 'Salon Manager',
    'stylist' => 'Stylist',
    'receptionist' => 'Receptionist',
    'customer' => 'Customer',
][$role] ?? 'Guest';
$name = session('user_name') ?? 'Guest';
$initials = '';
foreach (preg_split('/\s+/', trim($name)) as $part) {
    if ($part !== '') {
        $initials .= strtoupper($part[0]);
    }
}
$initials = substr($initials, 0, 2) ?: '?';
$flash = session('error') ?: session('success');
$flashType = session('error') ? 'error' : 'success';
if (session('errors')) {
    $flash = implode(' ', session('errors'));
    $flashType = 'error';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'LUMÉ Beauty Studio') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="app <?= $loggedIn ? '' : 'guest' ?>">

    <?php if ($loggedIn): ?>
        <aside class="sidebar" id="sidebar">
            <div class="brand">
                <div class="brand-mark">L</div>
                <div>
                    <h2>LUMÉ</h2>
                    <span>BEAUTY STUDIO</span>
                </div>
            </div>

            <nav>
                <a class="nav-item <?= $path === 'dashboard' ? 'active' : '' ?>" href="/dashboard"><span>⌂</span> Dashboard</a>
                <?php if ($isWorker || $role === 'customer'): ?>
                    <a class="nav-item <?= str_starts_with($path, 'appointments') ? 'active' : '' ?>" href="/appointments"><span>◷</span> <?= $role === 'customer' ? 'My Bookings' : 'Appointments' ?></a>
                <?php endif ?>
                <?php if ($role === 'customer'): ?>
                    <a class="nav-item <?= str_starts_with($path, 'book') ? 'active' : '' ?>" href="/book"><span>✦</span> Book</a>
                <?php endif ?>
                <?php if ($isWorker): ?>
                    <a class="nav-item <?= str_starts_with($path, 'services') ? 'active' : '' ?>" href="/services"><span>✦</span> Services</a>
                <?php endif ?>
                <?php if ($isStaff): ?>
                    <a class="nav-item <?= str_starts_with($path, 'clients') ? 'active' : '' ?>" href="/clients"><span>♙</span> Clients</a>
                    <a class="nav-item <?= str_starts_with($path, 'staff') ? 'active' : '' ?>" href="/staff"><span>♧</span> Staff</a>
                <?php endif ?>
            </nav>

            <div class="policy-card">
                <div class="policy-icon">20%</div>
                <div>
                    <strong>Deposit Policy</strong>
                    <p>20% deposit required to confirm a booking.</p>
                </div>
            </div>

            <div class="salon-status">
                <span class="status-dot"></span>
                <div>
                    <strong>System Online</strong>
                    <small>Asia/Manila</small>
                </div>
            </div>
        </aside>
    <?php endif ?>

    <main class="main">
        <header class="topbar" style="top: 0; z-index: 50;">
            <div class="mobile-brand">
                <button class="menu-toggle" id="menuToggle" type="button" aria-label="Menu">☰</button>
                <strong>LUMÉ</strong>
            </div>

            <?php if ($loggedIn): ?>
                <form class="top-search" method="get" action="/appointments">
                    <span>⌕</span>
                    <input type="text" name="q" placeholder="Search appointments, clients..." value="<?= esc(service('request')->getGet('q') ?? '') ?>">
                </form>
            <?php else: ?>
                <div class="top-search"></div>
            <?php endif ?>

            <div class="top-actions">
                <?php if ($loggedIn): ?>
                    <div class="profile">
                        <div class="avatar"><?= esc($initials) ?></div>
                        <div>
                            <strong><?= esc($name) ?></strong>
                            <small><?= esc($roleLabel) ?> <a class="logout-link" href="/logout">Logout</a></small>
                        </div>
                    </div>
                <?php else: ?>
                    <a class="nav-item" href="/login">Login</a>
                    <a class="nav-item" href="/register">Register</a>
                <?php endif ?>
            </div>
        </header>

        <div class="page" style="margin-top: 74px;">
            <?= $this->renderSection('content') ?>
        </div>
    </main>
</div>

<?php if ($flash): ?>
    <div id="toast" class="toast show"><?= esc($flash) ?></div>
<?php endif ?>
<script src="/assets/js/app.js"></script>
</body>
</html>
