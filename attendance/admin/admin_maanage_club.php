<?php
require_once "config.php";
require_once "auth.php";

if ($_SESSION['position'] != 'Admin') {
    header("location: dashboard.php");
    exit;
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$where = "";
if (!empty($search)) {
    $where = " WHERE clubName LIKE '%" . mysqli_real_escape_string($link, $search) . "%' OR advisor LIKE '%" . mysqli_real_escape_string($link, $search) . "%'";
}

$countQuery = "SELECT COUNT(*) as total FROM club $where";
$countRes = mysqli_query($link, $countQuery);
$totalRows = mysqli_fetch_assoc($countRes)['total'];
$totalPages = ceil($totalRows / $limit);

$query = "SELECT * FROM club $where ORDER BY clubName LIMIT $offset, $limit";
$clubs = mysqli_query($link, $query);

if (isset($_GET['delete'])) {
    $clubID = $_GET['delete'];
    $del = mysqli_query($link, "DELETE FROM club WHERE clubID = '$clubID'");
    header("Location: manage_clubs.php?msg=deleted");
    exit;
}
?>
<!DOCTYPE html>
<html class="h-full" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Manage Clubs - FK Student Club &amp; Event Management</title>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary: '#2563eb',
            surface: {
              DEFAULT: '#faf8ff',
              dim: '#d9d9e5',
              bright: '#faf8ff',
              container: {
                lowest: '#ffffff',
                low: '#f3f3fe',
              }
            }
          },
          fontFamily: {
            sans: ['Manrope', 'sans-serif'],
          },
          borderRadius: {
            'four': '4px',
          }
        }
      }
    }
  </script>
<style>
    body {
      font-family: 'Manrope', sans-serif;
      background-color: #faf8ff;
    }
    ::-webkit-scrollbar {
      width: 6px;
    }
    ::-webkit-scrollbar-thumb {
      background: #d9d9e5;
      border-radius: 10px;
    }
</style>
</head>
<body class="h-full flex overflow-hidden">
<aside class="w-64 bg-white border-r border-slate-200 flex flex-col flex-shrink-0">
<div class="p-6 flex items-center gap-3">
<div class="w-10 h-10 bg-primary rounded-lg flex items-center justify-center text-white font-bold text-xs text-center leading-tight">LOGO<br/>FK</div>
<h1 class="text-slate-800 font-bold text-sm leading-tight">FK Student Club &amp;<br/>Event Management</h1>
</div>
<nav class="flex-1 px-4 py-4 space-y-1 overflow-y-auto">
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded-four transition-colors font-medium text-sm" href="dashboard.php">Dashboard</a>
<div class="space-y-1">
<button class="w-full flex items-center justify-between px-4 py-2.5 text-primary bg-blue-50 rounded-four font-medium text-sm">
<span>Clubs</span>
<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</button>
<div class="pl-8 space-y-1">
<a class="block px-4 py-2 text-primary font-semibold text-sm" href="manage_clubs.php">Manage Club</a>
<a class="block px-4 py-2 text-slate-500 hover:text-primary text-sm" href="create_club.php">Create Club</a>
</div>
</div>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded-four transition-colors font-medium text-sm" href="#">Committee</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded-four transition-colors font-medium text-sm" href="myevent.php">Events</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded-four transition-colors font-medium text-sm" href="#">Attendance</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded-four transition-colors font-medium text-sm" href="#">Reports</a>
</nav>
<div class="p-4 border-t border-slate-100">
<a href="logout.php" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-red-600 bg-red-50 hover:bg-red-100 rounded-four transition-colors font-semibold text-sm">
<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
Logout
</a>
</div>
</aside>
<div class="flex-1 flex flex-col min-w-0 overflow-hidden bg-slate-50">
<header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-8 z-10">
<h2 class="text-lg font-bold text-slate-800">Manage Clubs</h2>
<div class="flex items-center gap-6">
<div class="text-right">
<p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider leading-none"><?php echo htmlspecialchars($_SESSION['position'] ?? 'Admin'); ?></p>
<p class="text-sm font-semibold text-slate-700"><?php echo htmlspecialchars($_SESSION['username'] ?? 'John Doe'); ?></p>
</div>
<a href="login_profile_manage.php" class="flex items-center gap-2 border border-slate-200 px-4 py-1.5 rounded-four hover:bg-slate-50 transition-colors text-slate-600 text-sm font-medium">
Profile
<svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</a>
</div>
</header>
<main class="flex-1 overflow-y-auto p-8">
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
<form method="GET" class="relative w-full max-w-md">
<span class="absolute inset-y-0 left-0 flex items-center pl-3">
<svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</span>
<input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-four focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none text-sm transition-all shadow-sm" placeholder="Search clubs by name or advisor..."/>
</form>
<a href="create_club.php" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-primary text-white font-semibold rounded-four hover:bg-blue-700 transition-colors shadow-sm text-sm">
<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 4v16m8-8H4" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
Add New Club
</a>
</div>
<?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
<div class="mb-4 p-3 bg-green-100 text-green-700 rounded border border-green-200 text-sm">Club deleted successfully.</div>
<?php endif; ?>
<div class="bg-white border border-slate-200 rounded-four shadow-sm overflow-hidden">
<table class="w-full text-left border-collapse">
<thead class="bg-slate-50 border-b border-slate-200">
<tr>
<th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Club Name</th>
<th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Advisor</th>
<th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Status</th>
<th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Action</th>
</tr>
</thead>
<tbody class="divide-y divide-slate-100">
<?php if (mysqli_num_rows($clubs) > 0): ?>
<?php while ($club = mysqli_fetch_assoc($clubs)): ?>
<?php
$initials = strtoupper(substr($club['clubName'], 0, 2));
$colorClasses = ['bg-blue-100 text-primary', 'bg-orange-100 text-orange-600', 'bg-purple-100 text-purple-600', 'bg-green-100 text-green-600'];
$colorIndex = abs(crc32($club['clubID'])) % 4;
$statusColor = $club['status'] == 'Active' ? 'green' : ($club['status'] == 'Inactive' ? 'red' : 'yellow');
$statusText = $club['status'] == 'Active' ? 'Active' : ($club['status'] == 'Inactive' ? 'Inactive' : 'Pending');
?>
<tr class="hover:bg-slate-50/50 transition-colors">
<td class="px-6 py-4">
<div class="flex items-center gap-3">
<div class="w-8 h-8 <?php echo $colorClasses[$colorIndex]; ?> flex items-center justify-center rounded text-xs font-bold"><?php echo htmlspecialchars($initials); ?></div>
<span class="font-semibold text-slate-700"><?php echo htmlspecialchars($club['clubName']); ?></span>
</div>
</td>
<td class="px-6 py-4 text-sm text-slate-600"><?php echo htmlspecialchars($club['advisor']); ?></td>
<td class="px-6 py-4">
<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-<?php echo $statusColor; ?>-100 text-<?php echo $statusColor; ?>-700">
<span class="w-1.5 h-1.5 mr-1.5 rounded-full bg-<?php echo $statusColor; ?>-500"></span>
<?php echo $statusText; ?>
</span>
</td>
<td class="px-6 py-4 text-right">
<div class="flex justify-end gap-2">
<a href="edit_club.php?id=<?php echo $club['clubID']; ?>" class="p-2 text-slate-400 hover:text-primary transition-colors hover:bg-blue-50 rounded-four" title="Edit">
<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</a>
<a href="manage_clubs.php?delete=<?php echo $club['clubID']; ?>" onclick="return confirm('Delete this club? This action cannot be undone.');" class="p-2 text-slate-400 hover:text-red-600 transition-colors hover:bg-red-50 rounded-four" title="Delete">
<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</a>
</div>
</td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">No clubs found.</td></tr>
<?php endif; ?>
</tbody>
</table>
<div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs font-semibold text-slate-500 uppercase tracking-wider">
<span>Showing <?php echo mysqli_num_rows($clubs); ?> of <?php echo $totalRows; ?> clubs</span>
<div class="flex gap-4">
<?php if ($page > 1): ?>
<a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>" class="hover:text-primary">Previous</a>
<?php else: ?>
<button class="disabled:opacity-30" disabled>Previous</button>
<?php endif; ?>
<?php if ($page < $totalPages): ?>
<a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>" class="hover:text-primary">Next</a>
<?php else: ?>
<button class="disabled:opacity-30" disabled>Next</button>
<?php endif; ?>
</div>
</div>
</div>
</main>
</div>
</body>
</html>