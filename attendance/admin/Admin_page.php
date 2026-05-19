<?php
require_once "config.php";
require_once "auth.php";

$role = $_SESSION['position'] ?? 'Admin';
$username = $_SESSION['username'] ?? 'John Doe';

$total_clubs = 0;
$active_clubs = 0;
$inactive_clubs = 0;
$res = mysqli_query($link, "SELECT COUNT(*) as total FROM club");
if ($res && $row = mysqli_fetch_assoc($res)) $total_clubs = $row['total'];
$res = mysqli_query($link, "SELECT COUNT(*) as total FROM club WHERE status = 'Active'");
if ($res && $row = mysqli_fetch_assoc($res)) $active_clubs = $row['total'];
$inactive_clubs = $total_clubs - $active_clubs;

$total_students_joined = 0;
$res = mysqli_query($link, "SELECT COUNT(DISTINCT studentID) as total FROM membership");
if ($res && $row = mysqli_fetch_assoc($res)) $total_students_joined = $row['total'];

$club_distribution = [];
$res = mysqli_query($link, "SELECT c.clubName, COUNT(m.studentID) as count FROM club c LEFT JOIN membership m ON c.clubID = m.clubID AND m.status = 'Active' GROUP BY c.clubID ORDER BY count DESC LIMIT 6");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $club_distribution[] = ['name' => $row['clubName'], 'count' => (int)$row['count']];
    }
}
$max_count = 0;
foreach ($club_distribution as $club) if ($club['count'] > $max_count) $max_count = $club['count'];
if ($max_count == 0) $max_count = 1;

$active_percent = $total_clubs > 0 ? round(($active_clubs / $total_clubs) * 100) : 0;
$inactive_percent = 100 - $active_percent;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>FK Student Club &amp; Event Management - Club Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary: '#2563eb',
            surface: '#faf8ff',
            'surface-dim': '#d9d9e5',
            'surface-container-low': '#f3f3fe',
          },
          fontFamily: {
            sans: ['Manrope', 'sans-serif'],
          },
          borderRadius: {
            'none': '0',
            'sm': '0.125rem',
            DEFAULT: '4px',
            'md': '0.375rem',
            'lg': '0.5rem',
            'full': '9999px',
          }
        }
      }
    }
  </script>
<style>
    body {
      font-family: 'Manrope', sans-serif;
      background-color: #faf8ff;
      color: #1e293b;
    }
    .bar {
      width: 48px;
      background-color: #2563eb;
      border-radius: 4px 4px 0 0;
      transition: height 0.3s ease;
    }
    .pie-chart-container {
      position: relative;
      width: 200px;
      height: 200px;
      background: conic-gradient(
        #2563eb 0% <?php echo $active_percent; ?>%,
        #d9d9e5 <?php echo $active_percent; ?>% 100%
      );
      border-radius: 50%;
    }
    .pie-chart-inner {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 100px;
      height: 100px;
      background: white;
      border-radius: 50%;
    }
</style>
</head>
<body class="flex min-h-screen">
<aside class="w-64 bg-white border-r border-gray-200 flex flex-col fixed h-full">
<div class="p-6 flex items-center gap-3 border-b border-gray-100">
<div class="w-10 h-10 bg-primary flex items-center justify-center rounded text-white font-bold text-xs text-center leading-tight">LOGO<br/>FK</div>
<h1 class="text-sm font-bold leading-tight">FK Student Club &amp; Event Management</h1>
</div>
<nav class="flex-1 p-4 space-y-1 overflow-y-auto">
<a class="flex items-center px-4 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-50" href="dashboard.php">Dashboard</a>
<a class="flex items-center px-4 py-2 text-sm font-bold rounded-md bg-primary text-white" href="club_dashboard.php">Club Dashboard</a>
<a class="flex items-center px-4 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-50" href="#">Committee</a>
<a class="flex items-center px-4 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-50" href="#">Clubs</a>
<a class="flex items-center px-4 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-50" href="myevent.php">Events</a>
<a class="flex items-center px-4 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-50" href="#">Attendance</a>
<a class="flex items-center px-4 py-2 text-sm font-medium rounded-md text-gray-600 hover:bg-gray-50" href="#">Reports</a>
</nav>
<div class="p-4 border-t border-gray-100">
<a href="logout.php" class="w-full flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold text-red-600 bg-red-50 rounded-md hover:bg-red-100 transition-colors">
<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
Logout
</a>
</div>
</aside>
<main class="ml-64 flex-1 flex flex-col min-h-screen">
<header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-10">
<div><h2 class="text-xl font-bold text-gray-800">Club Dashboard</h2></div>
<div class="flex items-center gap-6">
<div class="text-right">
<p class="text-[10px] uppercase tracking-wider text-gray-400 font-bold"><?php echo htmlspecialchars($role); ?></p>
<p class="text-sm font-semibold text-gray-700"><?php echo htmlspecialchars($username); ?></p>
</div>
<a href="login_profile_manage.php" class="flex items-center gap-2 px-4 py-2 border border-gray-200 rounded text-sm font-medium hover:bg-gray-50">
Profile
<svg class="h-4 w-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</a>
</div>
</header>
<div class="p-8 space-y-8">
<section class="grid grid-cols-1 md:grid-cols-3 gap-6">
<div class="bg-white p-6 rounded border border-gray-200 shadow-sm">
<p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Total Clubs</p>
<div class="flex items-end justify-between">
<h3 class="text-4xl font-bold text-gray-800"><?php echo number_format($total_clubs); ?></h3>
<span class="text-xs font-semibold text-green-600 bg-green-50 px-2 py-1 rounded">+2 this month</span>
</div>
</div>
<div class="bg-white p-6 rounded border border-gray-200 shadow-sm">
<p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Active Clubs</p>
<div class="flex items-end justify-between">
<h3 class="text-4xl font-bold text-gray-800"><?php echo number_format($active_clubs); ?></h3>
<span class="text-xs font-semibold text-gray-500 bg-gray-50 px-2 py-1 rounded">No change</span>
</div>
</div>
<div class="bg-white p-6 rounded border border-gray-200 shadow-sm">
<p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Total Students Joined</p>
<div class="flex items-end justify-between">
<h3 class="text-4xl font-bold text-gray-800"><?php echo number_format($total_students_joined); ?></h3>
<span class="text-xs font-semibold text-green-600 bg-green-50 px-2 py-1 rounded">+12% ↑</span>
</div>
</div>
</section>
<section class="grid grid-cols-1 lg:grid-cols-2 gap-8">
<div class="bg-white p-8 rounded border border-gray-200 shadow-sm">
<h4 class="text-lg font-bold text-gray-800 mb-8 text-center">Student Distribution by Club</h4>
<div class="flex justify-center items-end h-[300px] gap-8 border-b-2 border-gray-100 pb-2">
<?php foreach ($club_distribution as $club): 
    $height = ($club['count'] / $max_count) * 250;
    $height = max(8, $height);
?>
<div class="flex flex-col items-center gap-3">
<span class="text-xs font-bold text-gray-400"><?php echo $club['count']; ?></span>
<div class="bar" style="height: <?php echo $height; ?>px;"></div>
<span class="text-[10px] font-bold text-gray-500 uppercase tracking-tight"><?php echo htmlspecialchars(substr($club['name'], 0, 10)); ?></span>
</div>
<?php endforeach; ?>
</div>
</div>
<div class="bg-white p-8 rounded border border-gray-200 shadow-sm flex flex-col items-center">
<h4 class="text-lg font-bold text-gray-800 mb-8 text-center">Active vs Inactive Clubs</h4>
<div class="pie-chart-container mb-8"><div class="pie-chart-inner"></div></div>
<div class="flex gap-8">
<div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-primary"></div><span class="text-sm font-semibold text-gray-600">Active (<?php echo $active_percent; ?>%)</span></div>
<div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-surface-dim"></div><span class="text-sm font-semibold text-gray-600">Inactive (<?php echo $inactive_percent; ?>%)</span></div>
</div>
</div>
</section>
</div>
</main>
</body>
</html>