<?php
require_once "config.php";
require_once "auth.php";

$role = $_SESSION['position'] ?? 'Admin';
$username = $_SESSION['username'] ?? 'John Doe';

$total_students = 0;
$total_students_query = "SELECT COUNT(*) as total FROM student";
$res = mysqli_query($link, $total_students_query);
if($res && $row = mysqli_fetch_assoc($res)) $total_students = $row['total'];

$active_clubs = 0;
$active_clubs_query = "SELECT COUNT(*) as total FROM club WHERE status = 'Active'";
$res = mysqli_query($link, $active_clubs_query);
if($res && $row = mysqli_fetch_assoc($res)) $active_clubs = $row['total'];

$upcoming_events = 0;
$upcoming_events_query = "SELECT COUNT(*) as total FROM event WHERE eventDate >= CURDATE() AND eventStatus = 'Open'";
$res = mysqli_query($link, $upcoming_events_query);
if($res && $row = mysqli_fetch_assoc($res)) $upcoming_events = $row['total'];

$recent_registrations = 0;
$recent_reg_query = "SELECT COUNT(*) as total FROM user WHERE createdAt >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
$res = mysqli_query($link, $recent_reg_query);
if($res && $row = mysqli_fetch_assoc($res)) $recent_registrations = $row['total'];

$monthly_data = [];
$monthly_query = "SELECT DATE_FORMAT(createdAt, '%b') as month, COUNT(*) as total FROM user WHERE YEAR(createdAt) = YEAR(CURDATE()) GROUP BY MONTH(createdAt) ORDER BY MONTH(createdAt)";
$res = mysqli_query($link, $monthly_query);
$months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$counts = array_fill(0, 12, 0);
if($res){
    while($row = mysqli_fetch_assoc($res)){
        $idx = array_search($row['month'], $months);
        if($idx !== false) $counts[$idx] = (int)$row['total'];
    }
}
?>
<!DOCTYPE html>
<html class="h-full bg-[#faf8ff]" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>FK Student Club &amp; Event Management - Dashboard</title>
<link href="https://fonts.googleapis.com" rel="preconnect"/>
<link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['Manrope', 'sans-serif'] },
          colors: { primary: '#2563eb', surface: '#faf8ff', 'surface-dim': '#d9d9e5', 'surface-container-low': '#f3f3fe' },
          borderRadius: { 'none': '0', 'sm': '0.125rem', DEFAULT: '4px', 'md': '0.375rem', 'lg': '0.5rem', 'full': '9999px' }
        }
      }
    }
  </script>
<style>
    body { font-family: 'Manrope', sans-serif; }
</style>
</head>
<body class="h-full flex flex-col overflow-hidden text-slate-900">
<header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-6 shrink-0 z-20">
<div class="flex items-center gap-4">
<div class="w-12 h-12 bg-primary flex items-center justify-center rounded text-white font-bold text-xs">LOGO FK</div>
<h1 class="text-lg font-bold text-slate-800 tracking-tight">FK Student Club &amp; Event Management</h1>
</div>
<div class="flex items-center gap-6">
<div class="text-right hidden sm:block">
<p class="text-xs font-semibold text-slate-500 uppercase tracking-wider leading-none"><?php echo htmlspecialchars($role); ?></p>
<p class="text-sm font-bold text-slate-800"><?php echo htmlspecialchars($username); ?></p>
</div>
<nav>
<a href="login_profile_manage.php" class="flex items-center gap-2 px-3 py-2 bg-slate-100 hover:bg-slate-200 rounded transition-colors border border-slate-200">
<span class="text-sm font-medium">Profile</span>
<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</a>
</nav>
</div>
</header>
<div class="flex flex-1 overflow-hidden">
<aside class="w-64 bg-white border-r border-slate-200 flex flex-col shrink-0">
<nav class="flex-1 p-4 space-y-1 overflow-y-auto">
<a class="flex items-center px-4 py-2.5 bg-primary text-white rounded font-medium" href="#">Dashboard</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded font-medium" href="#">Members</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded font-medium" href="user_register.php">User Registration</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded font-medium" href="login_profile_manage.php">User Profile</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded font-medium" href="#">Attendance</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded font-medium" href="#">Reports</a>
<div class="my-4 border-t border-slate-100"></div>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded font-medium" href="myevent.php">My Events</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded font-medium" href="#">Membership</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded font-medium" href="#">Merit</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded font-medium" href="#">History</a>
</nav>
<div class="p-4 border-t border-slate-200">
<a href="logout.php" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-red-50 text-red-600 hover:bg-red-100 rounded font-semibold text-sm transition-colors">
<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
Logout
</a>
</div>
</aside>
<main class="flex-1 overflow-y-auto bg-surface p-8">
<div class="max-w-6xl mx-auto">
<div class="mb-8">
<h2 class="text-2xl font-bold text-slate-800">Dashboard</h2>
<p class="text-slate-500 text-sm">Welcome back, here's what's happening today.</p>
</div>
<div class="mb-8">
<div class="bg-white border border-slate-200 rounded p-6 shadow-sm">
<h3 class="text-base font-bold text-slate-800 mb-8">Student Registration (This year)</h3>
<div class="h-64 flex items-end justify-between gap-4 px-4">
<?php
$max_count = max($counts);
if($max_count == 0) $max_count = 1;
for($i = 0; $i < 6; $i++):
    $height_percent = ($counts[$i] / $max_count) * 100;
    $bar_color = ($i == 1) ? 'bg-primary/80 border-primary/20' : 'bg-slate-100 border-slate-200';
?>
<div class="flex-1 flex flex-col items-center gap-2">
<div class="w-full <?php echo $bar_color; ?> border rounded-t" style="height: <?php echo max(5, $height_percent); ?>%; min-height: 8px;"></div>
<span class="text-xs font-medium text-slate-500 uppercase"><?php echo $months[$i]; ?></span>
</div>
<?php endfor; ?>
</div>
</div>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
<div class="bg-white border border-slate-200 rounded p-6 shadow-sm hover:shadow-md transition-shadow">
<div class="flex flex-col"><span class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Total Student</span><div class="flex items-end justify-between"><span class="text-3xl font-bold text-slate-800"><?php echo number_format($total_students); ?></span><span class="text-xs text-green-600 font-medium">+12% ↑</span></div></div>
</div>
<div class="bg-white border border-slate-200 rounded p-6 shadow-sm hover:shadow-md transition-shadow">
<div class="flex flex-col"><span class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Active Clubs</span><div class="flex items-end justify-between"><span class="text-3xl font-bold text-slate-800"><?php echo number_format($active_clubs); ?></span><span class="text-xs text-slate-400 font-medium">No change</span></div></div>
</div>
<div class="bg-white border border-slate-200 rounded p-6 shadow-sm hover:shadow-md transition-shadow">
<div class="flex flex-col"><span class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Upcoming Events</span><div class="flex items-end justify-between"><span class="text-3xl font-bold text-slate-800"><?php echo number_format($upcoming_events); ?></span><span class="text-xs text-blue-600 font-medium">This month</span></div></div>
</div>
<div class="bg-white border border-slate-200 rounded p-6 shadow-sm hover:shadow-md transition-shadow border-l-4 border-l-primary">
<div class="flex flex-col"><span class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Recent Registration</span><div class="flex items-end justify-between"><span class="text-3xl font-bold text-slate-800"><?php echo number_format($recent_registrations); ?></span><span class="text-xs text-slate-500 font-medium">Last 24h</span></div></div>
</div>
</div>
</div>
</main>
</div>
</body>
</html>