<?php
require_once "config.php";
require_once "auth.php";

// Get search query
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build WHERE clause
$where = "";
if(!empty($search)){
    $searchEscaped = mysqli_real_escape_string($link, $search);
    $where = " WHERE clubName LIKE '%$searchEscaped%' OR advisor LIKE '%$searchEscaped%'";
}

// Count total clubs
$countQuery = "SELECT COUNT(*) as total FROM club $where";
$countRes = mysqli_query($link, $countQuery);
$totalRows = mysqli_fetch_assoc($countRes)['total'];
$totalPages = ceil($totalRows / $limit);

// Fetch clubs
$query = "SELECT * FROM club $where ORDER BY clubName LIMIT $offset, $limit";
$clubs = mysqli_query($link, $query);

// Stats for cards
$totalClubs = 0;
$activeClubs = 0;
$pendingClubs = 0;
$statsRes = mysqli_query($link, "SELECT status, COUNT(*) as cnt FROM club GROUP BY status");
if($statsRes){
    while($row = mysqli_fetch_assoc($statsRes)){
        if($row['status'] == 'Active') $activeClubs = $row['cnt'];
        elseif($row['status'] == 'Inactive') $inactiveClubs = $row['cnt'];
        elseif($row['status'] == 'Pending') $pendingClubs = $row['cnt'];
        $totalClubs += $row['cnt'];
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Club List - FK Student Club &amp; Event Management</title>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "on-tertiary": "#ffffff",
                        "surface-variant": "#e1e2ed",
                        "on-secondary-container": "#54647a",
                        "on-error": "#ffffff",
                        "on-tertiary-container": "#ffeedd",
                        "on-error-container": "#93000a",
                        "error": "#ba1a1a",
                        "surface-container-high": "#e7e7f3",
                        "surface-bright": "#faf8ff",
                        "on-primary-fixed": "#00174b",
                        "on-primary-container": "#eeefff",
                        "secondary-fixed": "#d3e4fe",
                        "primary-fixed": "#dbe1ff",
                        "primary": "#004ac6",
                        "on-primary-fixed-variant": "#003ea8",
                        "on-secondary-fixed": "#0b1c30",
                        "on-secondary-fixed-variant": "#38485d",
                        "tertiary-fixed-dim": "#ffb95f",
                        "primary-container": "#2563eb",
                        "on-tertiary-fixed": "#2a1700",
                        "tertiary-container": "#996100",
                        "on-primary": "#ffffff",
                        "surface-container-highest": "#e1e2ed",
                        "on-surface": "#191b23",
                        "surface-dim": "#d9d9e5",
                        "primary-fixed-dim": "#b4c5ff",
                        "inverse-on-surface": "#f0f0fb",
                        "secondary": "#505f76",
                        "on-background": "#191b23",
                        "surface": "#faf8ff",
                        "on-surface-variant": "#434655",
                        "surface-container-low": "#f3f3fe",
                        "secondary-fixed-dim": "#b7c8e1",
                        "on-secondary": "#ffffff",
                        "background": "#faf8ff",
                        "outline-variant": "#c3c6d7",
                        "outline": "#737686",
                        "on-tertiary-fixed-variant": "#653e00",
                        "surface-tint": "#0053db",
                        "error-container": "#ffdad6",
                        "inverse-surface": "#2e3039",
                        "tertiary-fixed": "#ffddb8",
                        "surface-container-lowest": "#ffffff",
                        "secondary-container": "#d0e1fb",
                        "inverse-primary": "#b4c5ff",
                        "surface-container": "#ededf9",
                        "tertiary": "#784b00"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.125rem",
                        "lg": "0.25rem",
                        "xl": "0.5rem",
                        "full": "0.75rem"
                    },
                    "spacing": {
                        "header-height": "80px",
                        "container-padding": "2rem",
                        "table-cell-padding": "1rem 1.5rem",
                        "stack-gap": "1.5rem",
                        "sidebar-width": "280px",
                        "inline-gap": "0.75rem"
                    },
                    "fontFamily": {
                        "title-lg": ["Manrope"],
                        "body-md": ["Manrope"],
                        "headline-md": ["Manrope"],
                        "body-sm": ["Manrope"],
                        "headline-lg": ["Manrope"],
                        "label-md": ["Manrope"]
                    },
                    "fontSize": {
                        "title-lg": ["18px", {"lineHeight": "28px", "fontWeight": "600"}],
                        "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                        "headline-md": ["24px", {"lineHeight": "32px", "letterSpacing": "-0.01em", "fontWeight": "600"}],
                        "body-sm": ["14px", {"lineHeight": "20px", "fontWeight": "400"}],
                        "headline-lg": ["30px", {"lineHeight": "40px", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                        "label-md": ["12px", {"lineHeight": "16px", "letterSpacing": "0.05em", "fontWeight": "600"}]
                    }
                },
            },
        }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        body {
            font-family: 'Manrope', sans-serif;
            background-color: #F8FAFC;
        }
        .sidebar-active {
            border-left: 4px solid #004ac6;
            background-color: #d0e1fb;
            color: #004ac6;
            font-weight: 700;
        }
    </style>
</head>
<body class="bg-background text-on-surface">
<header class="fixed top-0 left-0 right-0 z-50 bg-surface border-b border-outline-variant flex justify-between items-center h-[80px] px-8 w-full">
<div class="flex items-center gap-4"><span class="text-title-lg font-title-lg font-bold text-on-surface">FK Student Club &amp; Event Management</span></div>
<div class="flex items-center gap-6"><div class="flex items-center gap-2"><span class="text-label-md font-label-md text-on-surface-variant"><?php echo htmlspecialchars($_SESSION['position'] ?? 'Guest'); ?></span></div><div class="flex items-center gap-3 bg-surface-container-low px-3 py-2 rounded-xl"><span class="text-label-md font-label-md text-primary">Profile</span><img alt="User profile" class="w-8 h-8 rounded-full border border-outline-variant" src="https://ui-avatars.com/api/?background=2563eb&color=fff&name=<?php echo urlencode($_SESSION['username'] ?? 'User'); ?>"/></div></div>
</header>
<div class="flex">
<aside class="fixed left-0 top-0 h-full w-[280px] border-r border-outline-variant bg-surface flex flex-col pt-[80px] z-40">
<div class="p-6 flex flex-col gap-1">
<div class="flex items-center gap-3 mb-6"><div class="w-10 h-10 bg-primary-container rounded-lg flex items-center justify-center text-on-primary-container"><span class="material-symbols-outlined">school</span></div><div><h2 class="text-headline-md font-headline-md text-primary leading-tight">FK Management</h2><p class="text-body-sm font-body-sm text-secondary">Student Portal</p></div></div>
<nav class="flex flex-col gap-1 overflow-y-auto">
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low rounded-lg transition-all" href="dashboard.php"><span class="material-symbols-outlined">dashboard</span><span class="text-body-md font-body-md">Dashboard</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low rounded-lg transition-all" href="login_profile_manage.php"><span class="material-symbols-outlined">person</span><span class="text-body-md font-body-md">Profile</span></a>
<a class="sidebar-active px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="club_list.php"><span class="material-symbols-outlined">groups</span><span class="text-body-md font-body-md">Committees</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low rounded-lg transition-all" href="myevent.php"><span class="material-symbols-outlined">event</span><span class="text-body-md font-body-md">My Events</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low rounded-lg transition-all" href="create_event.php"><span class="material-symbols-outlined">add_circle</span><span class="text-body-md font-body-md">Create Event</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low rounded-lg transition-all" href="#"><span class="material-symbols-outlined">how_to_reg</span><span class="text-body-md font-body-md">Create Attendance</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low rounded-lg transition-all" href="#"><span class="material-symbols-outlined">qr_code</span><span class="text-body-md font-body-md">Event QR Code</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low rounded-lg transition-all" href="event_reports.php"><span class="material-symbols-outlined">assessment</span><span class="text-body-md font-body-md">Report</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low rounded-lg transition-all" href="#"><span class="material-symbols-outlined">card_membership</span><span class="text-body-md font-body-md">Membership</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low rounded-lg transition-all" href="#"><span class="material-symbols-outlined">star</span><span class="text-body-md font-body-md">Merit</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low rounded-lg transition-all" href="#"><span class="material-symbols-outlined">history</span><span class="text-body-md font-body-md">History</span></a>
</nav>
</div>
<div class="mt-auto p-6 border-t border-outline-variant">
<a href="logout.php" class="w-full text-error px-4 py-3 flex items-center gap-3 hover:bg-error-container hover:text-on-error-container rounded-lg transition-all"><span class="material-symbols-outlined">logout</span><span class="text-body-md font-body-md">Logout</span></a>
</div>
</aside>
<main class="ml-[280px] mt-[80px] flex-1 p-8 bg-[#F8FAFC] min-h-screen">
<div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-8">
<div><h1 class="text-headline-lg font-headline-lg text-on-surface">Club List</h1><p class="text-body-md font-body-md text-secondary">Manage and view all registered student organizations.</p></div>
<form method="GET" class="relative w-full max-w-md"><span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline">search</span><input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="w-full pl-12 pr-4 py-3 bg-surface border border-outline-variant rounded-xl focus:ring-2 focus:ring-primary focus:border-primary transition-all text-body-md outline-none" placeholder="Search Clubs"/></form>
</div>
<div class="bg-surface border border-outline-variant rounded-xl overflow-hidden shadow-[0px_4px_12px_rgba(0,0,0,0.02)]">
<div class="p-6 flex items-center justify-between border-b border-outline-variant bg-surface-container-lowest">
<div class="flex items-center gap-4">
<a href="?search=<?php echo urlencode($search); ?>" class="flex items-center gap-2 px-4 py-2 border border-outline-variant rounded-lg text-body-sm font-body-md hover:bg-surface-container-low transition-all"><span class="material-symbols-outlined text-[18px]">filter_list</span>Filter</a>
</div>
<span class="text-label-md font-label-md text-secondary">SHOWING <?php echo mysqli_num_rows($clubs); ?> CLUBS</span>
</div>
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead><tr class="bg-surface-container-low"><th class="px-6 py-4 text-label-md font-label-md text-on-surface-variant uppercase tracking-wider">Club Name</th><th class="px-6 py-4 text-label-md font-label-md text-on-surface-variant uppercase tracking-wider">Status</th><th class="px-6 py-4 text-label-md font-label-md text-on-surface-variant uppercase tracking-wider text-right">Action</th></tr></thead>
<tbody class="divide-y divide-outline-variant">
<?php if(mysqli_num_rows($clubs) > 0): ?>
<?php while($club = mysqli_fetch_assoc($clubs)): ?>
<?php $initial = strtoupper(substr($club['clubName'], 0, 1)); ?>
<tr class="hover:bg-surface-container-low transition-colors">
<td class="px-6 py-5"><div class="flex items-center gap-4"><div class="w-10 h-10 rounded-full bg-primary-container flex items-center justify-center text-white font-bold"><?php echo htmlspecialchars($initial); ?></div><span class="text-body-md font-body-md font-semibold text-on-surface"><?php echo htmlspecialchars($club['clubName']); ?></span></div></td>
<td class="px-6 py-5"><?php if($club['status'] == 'Active'): ?><span class="inline-flex items-center px-3 py-1 rounded-full text-label-md font-label-md bg-green-100 text-green-700"><span class="w-1.5 h-1.5 rounded-full bg-green-500 mr-2"></span>Active</span><?php elseif($club['status'] == 'Pending'): ?><span class="inline-flex items-center px-3 py-1 rounded-full text-label-md font-label-md bg-yellow-100 text-yellow-700"><span class="w-1.5 h-1.5 rounded-full bg-yellow-500 mr-2"></span>Pending</span><?php else: ?><span class="inline-flex items-center px-3 py-1 rounded-full text-label-md font-label-md bg-gray-100 text-gray-700"><span class="w-1.5 h-1.5 rounded-full bg-gray-500 mr-2"></span>Inactive</span><?php endif; ?></td>
<td class="px-6 py-5 text-right"><a href="club_details.php?id=<?php echo $club['clubID']; ?>" class="bg-primary text-white px-4 py-2 rounded-lg text-body-sm font-body-md hover:bg-primary-container transition-all shadow-sm inline-block">View Details</a></td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="3" class="px-6 py-10 text-center text-secondary">No clubs found.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
<div class="p-6 flex items-center justify-between border-t border-outline-variant bg-surface-container-lowest">
<span class="text-body-sm font-body-sm text-secondary">Page <?php echo $page; ?> of <?php echo $totalPages ?: 1; ?></span>
<div class="flex gap-2">
<?php if($page > 1): ?><a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>" class="p-2 border border-outline-variant rounded-lg text-secondary hover:bg-surface-container-low transition-all"><span class="material-symbols-outlined">chevron_left</span></a><?php else: ?><button class="p-2 border border-outline-variant rounded-lg text-secondary opacity-50 cursor-not-allowed" disabled><span class="material-symbols-outlined">chevron_left</span></button><?php endif; ?>
<?php if($page < $totalPages): ?><a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>" class="p-2 border border-outline-variant rounded-lg text-secondary hover:bg-surface-container-low transition-all"><span class="material-symbols-outlined">chevron_right</span></a><?php else: ?><button class="p-2 border border-outline-variant rounded-lg text-secondary opacity-50 cursor-not-allowed" disabled><span class="material-symbols-outlined">chevron_right</span></button><?php endif; ?>
</div>
</div>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-8">
<div class="p-6 bg-white border border-outline-variant rounded-xl flex items-center gap-4"><div class="p-4 bg-primary-container/10 rounded-full text-primary"><span class="material-symbols-outlined text-[32px]">groups</span></div><div><p class="text-label-md font-label-md text-secondary uppercase">Total Clubs</p><p class="text-headline-md font-headline-md"><?php echo $totalClubs; ?></p></div></div>
<div class="p-6 bg-white border border-outline-variant rounded-xl flex items-center gap-4"><div class="p-4 bg-green-100 rounded-full text-green-700"><span class="material-symbols-outlined text-[32px]">check_circle</span></div><div><p class="text-label-md font-label-md text-secondary uppercase">Active Status</p><p class="text-headline-md font-headline-md"><?php echo $activeClubs; ?></p></div></div>
<div class="p-6 bg-white border border-outline-variant rounded-xl flex items-center gap-4"><div class="p-4 bg-yellow-100 rounded-full text-yellow-700"><span class="material-symbols-outlined text-[32px]">hourglass_empty</span></div><div><p class="text-label-md font-label-md text-secondary uppercase">Pending Approval</p><p class="text-headline-md font-headline-md"><?php echo $pendingClubs; ?></p></div></div>
</div>
<div class="mt-8 rounded-xl overflow-hidden relative group h-[300px] border border-outline-variant shadow-lg">
<img alt="Student collaboration space" class="w-full h-full object-cover" src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?w=1200&h=400&fit=crop"/>
<div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent flex flex-col justify-end p-8">
<span class="text-label-md font-label-md text-primary-fixed bg-primary px-3 py-1 rounded-full w-fit mb-2">FEATURED CLUB</span>
<h3 class="text-headline-lg font-headline-lg text-white mb-2">Global Tech Innovators</h3>
<p class="text-body-md font-body-md text-white/80 max-w-xl">Join the most active tech community on campus. From hackathons to expert seminars, drive your future in technology.</p>
</div>
</div>
</main>
</div>
</body>
</html>