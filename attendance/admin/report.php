<?php
require_once "config.php";
require_once "auth.php";

// Only committee or admin can view reports
if($_SESSION['position'] != 'Committee' && $_SESSION['position'] != 'Admin'){
    header("location: dashboard.php");
    exit;
}

// --- Helper functions ---
function getTotalStudents($link) {
    $res = mysqli_query($link, "SELECT COUNT(*) as total FROM student");
    return $res ? mysqli_fetch_assoc($res)['total'] : 0;
}

function getTotalClubs($link) {
    $res = mysqli_query($link, "SELECT COUNT(*) as total FROM club");
    return $res ? mysqli_fetch_assoc($res)['total'] : 0;
}

function getTotalEvents($link) {
    $res = mysqli_query($link, "SELECT COUNT(*) as total FROM event");
    return $res ? mysqli_fetch_assoc($res)['total'] : 0;
}

function getCompletedEventsPercent($link) {
    $total = getTotalEvents($link);
    if($total == 0) return 0;
    $res = mysqli_query($link, "SELECT COUNT(*) as completed FROM event WHERE eventStatus = 'Completed'");
    $completed = $res ? mysqli_fetch_assoc($res)['completed'] : 0;
    return round(($completed / $total) * 100);
}

// Get top events by attendance rate (registered vs actually attended)
function getEventPopularity($link, $clubFilter = '', $typeFilter = '') {
    $where = "";
    if($clubFilter) $where .= " AND e.clubID = '$clubFilter'";
    // No type filter in schema; ignore for now
    $sql = "SELECT e.eventName, c.clubName,
                   COUNT(DISTINCT er.registrationID) as registered,
                   COUNT(DISTINCT a.attendanceID) as present
            FROM event e
            JOIN club c ON e.clubID = c.clubID
            LEFT JOIN event_registration er ON e.eventID = er.eventID AND er.registrationStatus = 'Registered'
            LEFT JOIN attendance a ON er.registrationID = a.registrationID
            WHERE 1=1 $where
            GROUP BY e.eventID
            HAVING registered > 0
            ORDER BY (present / registered) DESC
            LIMIT 5";
    $result = mysqli_query($link, $sql);
    $data = [];
    while($row = mysqli_fetch_assoc($result)) {
        $rate = ($row['registered'] > 0) ? round(($row['present'] / $row['registered']) * 100) : 0;
        $data[] = ['name' => $row['eventName'], 'rate' => $rate];
    }
    return $data;
}

// Monthly event activity (last 6 months)
function getMonthlyTrend($link) {
    $months = [];
    $data = [];
    for($i = 5; $i >= 0; $i--) {
        $month = date('M', strtotime("-$i months"));
        $yearMonth = date('Y-m', strtotime("-$i months"));
        $res = mysqli_query($link, "SELECT COUNT(*) as cnt FROM event WHERE DATE_FORMAT(eventDate, '%Y-%m') = '$yearMonth'");
        $cnt = $res ? mysqli_fetch_assoc($res)['cnt'] : 0;
        $months[] = $month;
        $data[] = $cnt;
    }
    $max = max($data) ?: 1;
    return ['months' => $months, 'counts' => $data, 'max' => $max];
}

// Club distribution: active vs inactive
function getClubDistribution($link) {
    $res = mysqli_query($link, "SELECT status, COUNT(*) as cnt FROM club GROUP BY status");
    $active = 0;
    $inactive = 0;
    while($row = mysqli_fetch_assoc($res)) {
        if($row['status'] == 'Active') $active = $row['cnt'];
        else $inactive = $row['cnt'];
    }
    return ['active' => $active, 'inactive' => $inactive];
}

// Most active club (most events)
function getMostActiveClub($link) {
    $sql = "SELECT c.clubName, COUNT(e.eventID) as eventCount, 
                   ROUND(AVG(CASE WHEN a.attendanceID IS NOT NULL THEN 1 ELSE 0 END) * 100, 1) as participationRate
            FROM club c
            LEFT JOIN event e ON c.clubID = e.clubID
            LEFT JOIN event_registration er ON e.eventID = er.eventID AND er.registrationStatus = 'Registered'
            LEFT JOIN attendance a ON er.registrationID = a.registrationID
            GROUP BY c.clubID
            ORDER BY eventCount DESC
            LIMIT 1";
    $res = mysqli_query($link, $sql);
    if($res && $row = mysqli_fetch_assoc($res)) {
        return $row;
    }
    return ['clubName' => 'N/A', 'eventCount' => 0, 'participationRate' => 0];
}

// Attendance records table
function getAttendanceRecords($link, $clubFilter = '', $typeFilter = '') {
    $where = "";
    if($clubFilter) $where .= " AND c.clubID = '$clubFilter'";
    $sql = "SELECT e.eventName, c.clubName,
                   COUNT(DISTINCT er.registrationID) as registered,
                   COUNT(DISTINCT a.attendanceID) as present,
                   (COUNT(DISTINCT er.registrationID) - COUNT(DISTINCT a.attendanceID)) as absent
            FROM event e
            JOIN club c ON e.clubID = c.clubID
            LEFT JOIN event_registration er ON e.eventID = er.eventID AND er.registrationStatus = 'Registered'
            LEFT JOIN attendance a ON er.registrationID = a.registrationID
            WHERE 1=1 $where
            GROUP BY e.eventID
            ORDER BY e.eventDate DESC
            LIMIT 10";
    $result = mysqli_query($link, $sql);
    $records = [];
    while($row = mysqli_fetch_assoc($result)) {
        $attPercent = ($row['registered'] > 0) ? round(($row['present'] / $row['registered']) * 100) : 0;
        $records[] = [
            'eventName' => $row['eventName'],
            'clubName' => $row['clubName'],
            'registered' => $row['registered'],
            'present' => $row['present'],
            'absent' => $row['absent'],
            'attPercent' => $attPercent
        ];
    }
    return $records;
}

// Fetch clubs for filter dropdown
function getAllClubs($link) {
    $res = mysqli_query($link, "SELECT clubID, clubName FROM club ORDER BY clubName");
    $clubs = [];
    while($row = mysqli_fetch_assoc($res)) $clubs[] = $row;
    return $clubs;
}

// --- GET filters ---
$clubFilter = isset($_GET['club']) ? $_GET['club'] : '';
$typeFilter = isset($_GET['type']) ? $_GET['type'] : '';

// Fetch dynamic data
$totalStudents = getTotalStudents($link);
$totalClubs = getTotalClubs($link);
$totalEvents = getTotalEvents($link);
$completionPercent = getCompletedEventsPercent($link);
$popularEvents = getEventPopularity($link, $clubFilter, $typeFilter);
$monthlyTrend = getMonthlyTrend($link);
$clubDist = getClubDistribution($link);
$mostActive = getMostActiveClub($link);
$attendanceRecords = getAttendanceRecords($link, $clubFilter, $typeFilter);
$allClubs = getAllClubs($link);
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Reports - FK Student Club &amp; Event Management</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "surface-tint": "#0053db", "on-error": "#ffffff", "on-tertiary-fixed-variant": "#653e00",
                        "on-secondary-fixed-variant": "#38485d", "on-primary-fixed": "#00174b",
                        "error-container": "#ffdad6", "outline": "#737686", "inverse-primary": "#b4c5ff",
                        "secondary-container": "#d0e1fb", "primary-fixed-dim": "#b4c5ff",
                        "outline-variant": "#c3c6d7", "on-secondary-container": "#54647a", "error": "#ba1a1a",
                        "surface-container-high": "#e7e7f3", "on-primary-container": "#eeefff",
                        "on-primary-fixed-variant": "#003ea8", "surface-container-lowest": "#ffffff",
                        "secondary-fixed": "#d3e4fe", "on-secondary": "#ffffff", "on-secondary-fixed": "#0b1c30",
                        "tertiary-container": "#996100", "on-tertiary": "#ffffff", "tertiary": "#784b00",
                        "surface-container-highest": "#e1e2ed", "secondary": "#505f76", "on-tertiary-fixed": "#2a1700",
                        "surface-bright": "#faf8ff", "on-background": "#191b23", "surface-dim": "#d9d9e5",
                        "surface": "#faf8ff", "secondary-fixed-dim": "#b7c8e1", "on-error-container": "#93000a",
                        "on-surface": "#191b23", "primary": "#004ac6", "on-tertiary-container": "#ffeedd",
                        "on-surface-variant": "#434655", "surface-variant": "#e1e2ed", "inverse-surface": "#2e3039",
                        "inverse-on-surface": "#f0f0fb", "tertiary-fixed": "#ffddb8", "surface-container-low": "#f3f3fe",
                        "primary-container": "#2563eb", "primary-fixed": "#dbe1ff", "surface-container": "#ededf9",
                        "on-primary": "#ffffff", "tertiary-fixed-dim": "#ffb95f", "background": "#faf8ff"
                    },
                    borderRadius: { DEFAULT: "0.125rem", lg: "0.25rem", xl: "0.5rem", full: "0.75rem" },
                    spacing: {
                        "inline-gap": "0.75rem", "sidebar-width": "280px", "table-cell-padding": "1rem 1.5rem",
                        "stack-gap": "1.5rem", "container-padding": "2rem", "header-height": "80px"
                    },
                    fontFamily: {
                        "title-lg": ["Manrope"], "body-md": ["Manrope"], "headline-lg": ["Manrope"],
                        "headline-md": ["Manrope"], "body-sm": ["Manrope"], "label-md": ["Manrope"]
                    },
                    fontSize: {
                        "title-lg": ["18px",{"lineHeight":"28px","fontWeight":"600"}],
                        "body-md": ["16px",{"lineHeight":"24px","fontWeight":"400"}],
                        "headline-lg": ["30px",{"lineHeight":"40px","letterSpacing":"-0.02em","fontWeight":"700"}],
                        "headline-md": ["24px",{"lineHeight":"32px","letterSpacing":"-0.01em","fontWeight":"600"}],
                        "body-sm": ["14px",{"lineHeight":"20px","fontWeight":"400"}],
                        "label-md": ["12px",{"lineHeight":"16px","letterSpacing":"0.05em","fontWeight":"600"}]
                    }
                }
            }
        }
    </script>
<style>
        body { font-family: 'Manrope', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .sidebar-active { border-left-width: 4px; }
    </style>
</head>
<body class="bg-background text-on-background">
<!-- TopAppBar (same as before, dynamic username) -->
<header class="flex justify-between items-center h-[80px] px-8 w-full bg-surface dark:bg-inverse-surface border-b border-outline-variant dark:border-outline fixed top-0 left-0 z-50">
<div class="flex items-center gap-4">
<div class="text-title-lg font-title-lg font-bold text-on-surface dark:text-inverse-on-surface">
                FK Student Club &amp; Event Management
            </div>
</div>
<div class="flex items-center gap-6">
<div class="flex flex-col text-right">
<span class="text-label-md font-label-md text-on-surface-variant"><?php echo htmlspecialchars($_SESSION['position']); ?></span>
<span class="text-title-lg font-title-lg text-primary dark:text-inverse-primary"><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></span>
</div>
<div class="w-12 h-12 rounded-full overflow-hidden border border-outline-variant">
<img alt="User profile" class="w-full h-full object-cover" src="https://ui-avatars.com/api/?background=2563eb&color=fff&name=<?php echo urlencode($_SESSION['username'] ?? 'User'); ?>"/>
</div>
</div>
</header>
<!-- SideNavBar (static links) -->
<aside class="fixed left-0 top-0 h-full w-[280px] bg-surface dark:bg-inverse-surface border-r border-outline-variant dark:border-outline flex flex-col h-screen pt-[80px] z-40 overflow-y-auto">
<div class="p-6 flex flex-col items-center gap-2">
<div class="w-16 h-16 bg-primary-container rounded-xl flex items-center justify-center text-primary">
<span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1;">groups</span>
</div>
<div class="text-center">
<div class="text-headline-md font-headline-md text-primary">FK Management</div>
<div class="text-body-sm font-body-sm text-secondary">Student Portal</div>
</div>
</div>
<nav class="flex-1 px-4 space-y-1 mt-4">
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all rounded-lg" href="dashboard.php"><span class="material-symbols-outlined">dashboard</span><span class="text-body-md font-body-md">Dashboard</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all rounded-lg" href="login_profile_manage.php"><span class="material-symbols-outlined">person</span><span class="text-body-md font-body-md">Profile</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all rounded-lg" href="myevent.php"><span class="material-symbols-outlined">event</span><span class="text-body-md font-body-md">My Events</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all rounded-lg" href="create_event.php"><span class="material-symbols-outlined">add_circle</span><span class="text-body-md font-body-md">Create Event</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all rounded-lg" href="attendance_management.php"><span class="material-symbols-outlined">how_to_reg</span><span class="text-body-md font-body-md">Create Attendance</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all rounded-lg" href="#"><span class="material-symbols-outlined">groups</span><span class="text-body-md font-body-md">Committees</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all rounded-lg" href="#"><span class="material-symbols-outlined">qr_code</span><span class="text-body-md font-body-md">Event QR Code</span></a>
<a class="bg-secondary-container text-primary border-l-4 border-primary font-bold px-4 py-3 flex items-center gap-3 rounded-r-lg" href="reports.php"><span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">assessment</span><span class="text-body-md font-body-md">Report</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all rounded-lg" href="#"><span class="material-symbols-outlined">card_membership</span><span class="text-body-md font-body-md">Membership</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all rounded-lg" href="#"><span class="material-symbols-outlined">star</span><span class="text-body-md font-body-md">Merit</span></a>
<a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all rounded-lg" href="#"><span class="material-symbols-outlined">history</span><span class="text-body-md font-body-md">History</span></a>
</nav>
<div class="px-4 pb-8">
<a href="logout.php" class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-error-container hover:text-error transition-all rounded-lg"><span class="material-symbols-outlined">logout</span><span class="text-body-md font-body-md">Logout</span></a>
</div>
</aside>
<!-- Main Content -->
<main class="ml-[280px] mt-[80px] p-container-padding min-h-screen">
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-surface border border-outline-variant rounded-xl p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start"><div><p class="text-label-md font-label-md text-secondary uppercase tracking-wider">Total Students</p><h3 class="text-headline-md font-headline-md text-on-surface mt-1"><?php echo number_format($totalStudents); ?></h3></div><div class="bg-primary-container/20 p-2 rounded-lg text-primary"><span class="material-symbols-outlined">school</span></div></div>
            <div class="mt-4 flex items-center text-body-sm text-green-600"><span class="material-symbols-outlined text-sm">trending_up</span><span class="ml-1 font-semibold">+12%</span><span class="text-secondary ml-2">from last month</span></div>
        </div>
        <div class="bg-surface border border-outline-variant rounded-xl p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start"><div><p class="text-label-md font-label-md text-secondary uppercase tracking-wider">Total Clubs</p><h3 class="text-headline-md font-headline-md text-on-surface mt-1"><?php echo number_format($totalClubs); ?></h3></div><div class="bg-secondary-container/30 p-2 rounded-lg text-secondary"><span class="material-symbols-outlined">groups</span></div></div>
            <div class="mt-4 flex items-center text-body-sm text-green-600"><span class="material-symbols-outlined text-sm">trending_up</span><span class="ml-1 font-semibold">+3</span><span class="text-secondary ml-2">new registrations</span></div>
        </div>
        <div class="bg-surface border border-outline-variant rounded-xl p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start"><div><p class="text-label-md font-label-md text-secondary uppercase tracking-wider">Total Events</p><h3 class="text-headline-md font-headline-md text-on-surface mt-1"><?php echo number_format($totalEvents); ?></h3></div><div class="bg-tertiary-fixed/20 p-2 rounded-lg text-tertiary"><span class="material-symbols-outlined">event_available</span></div></div>
            <div class="mt-4 flex items-center text-body-sm text-amber-600"><span class="material-symbols-outlined text-sm">event</span><span class="ml-1 font-semibold">12</span><span class="text-secondary ml-2">upcoming this week</span></div>
        </div>
        <div class="bg-surface border border-outline-variant rounded-xl p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start"><div><p class="text-label-md font-label-md text-secondary uppercase tracking-wider">Event Completion</p><h3 class="text-headline-md font-headline-md text-on-surface mt-1"><?php echo $completionPercent; ?>%</h3></div><div class="bg-error-container/20 p-2 rounded-lg text-error"><span class="material-symbols-outlined">check_circle</span></div></div>
            <div class="mt-4 flex items-center text-body-sm text-primary"><span class="material-symbols-outlined text-sm">update</span><span class="ml-1 font-semibold"><?php echo number_format($totalEvents); ?></span><span class="text-secondary ml-2">successfully completed</span></div>
        </div>
    </div>

    <!-- Reports Heading & Filters -->
    <div class="bg-surface border border-outline-variant rounded-xl p-8 mb-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-10">
            <div><h1 class="text-headline-lg font-headline-lg text-on-surface">Reports &amp; Analytics</h1><p class="text-body-md font-body-md text-on-surface-variant">Comprehensive overview of student engagement and club performance.</p></div>
            <div class="flex flex-wrap items-center gap-4">
                <form method="GET" class="flex flex-wrap gap-4">
                    <div class="flex flex-col gap-1"><label class="text-label-md font-label-md text-secondary">Filter by Club</label>
                        <select name="club" class="bg-surface border border-outline-variant rounded-lg px-4 py-2 text-body-md focus:ring-2 focus:ring-primary focus:border-primary outline-none min-w-[180px]">
                            <option value="">All Clubs</option>
                            <?php foreach($allClubs as $club): ?>
                                <option value="<?php echo $club['clubID']; ?>" <?php if($clubFilter == $club['clubID']) echo 'selected'; ?>><?php echo htmlspecialchars($club['clubName']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flex flex-col gap-1"><label class="text-label-md font-label-md text-secondary">Filter by Event Type</label>
                        <select name="type" class="bg-surface border border-outline-variant rounded-lg px-4 py-2 text-body-md focus:ring-2 focus:ring-primary focus:border-primary outline-none min-w-[180px]">
                            <option value="">All Events</option>
                            <option value="Workshop" <?php if($typeFilter == 'Workshop') echo 'selected'; ?>>Workshop</option>
                            <option value="Competition" <?php if($typeFilter == 'Competition') echo 'selected'; ?>>Competition</option>
                            <option value="Seminar" <?php if($typeFilter == 'Seminar') echo 'selected'; ?>>Seminar</option>
                        </select>
                    </div>
                    <button type="submit" class="bg-primary text-on-primary px-6 py-2.5 rounded-lg flex items-center gap-2 mt-5 hover:bg-surface-tint transition-all font-semibold"><span class="material-symbols-outlined text-lg">filter_alt</span> Apply Filters</button>
                    <a href="reports.php" class="bg-gray-200 text-gray-700 px-6 py-2.5 rounded-lg flex items-center gap-2 mt-5 hover:bg-gray-300 transition-all font-semibold">Reset</a>
                </form>
                <button onclick="window.print()" class="bg-primary text-on-primary px-6 py-2.5 rounded-lg flex items-center gap-2 mt-5 hover:bg-surface-tint transition-all font-semibold"><span class="material-symbols-outlined text-lg">download</span> Export PDF (Print)</button>
            </div>
        </div>

        <!-- Analytics Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Event Popularity -->
            <div class="lg:col-span-2 space-y-8">
                <div class="bg-surface-container-low border border-outline-variant rounded-xl p-6">
                    <div class="flex items-center justify-between mb-6"><h3 class="text-title-lg font-title-lg text-on-surface">Event Popularity (Attendance Rate)</h3><span class="material-symbols-outlined text-secondary">info</span></div>
                    <div class="space-y-6">
                        <?php if(empty($popularEvents)): ?>
                            <div class="text-center text-secondary py-4">No event data available.</div>
                        <?php else: foreach($popularEvents as $ev): ?>
                            <div class="space-y-2"><div class="flex justify-between text-body-md font-semibold"><span><?php echo htmlspecialchars($ev['name']); ?></span><span class="text-primary"><?php echo $ev['rate']; ?>%</span></div><div class="h-3 w-full bg-surface-container-highest rounded-full overflow-hidden"><div class="h-full bg-primary rounded-full" style="width: <?php echo $ev['rate']; ?>%"></div></div></div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
                <!-- Monthly Event Activity Trend -->
                <div class="bg-surface-container-low border border-outline-variant rounded-xl p-6">
                    <h3 class="text-title-lg font-title-lg text-on-surface mb-6">Monthly Event Activity Trend</h3>
                    <div class="flex items-end justify-between h-[180px] gap-2 px-4">
                        <?php for($i = 0; $i < count($monthlyTrend['months']); $i++):
                            $height = ($monthlyTrend['max'] > 0) ? ($monthlyTrend['counts'][$i] / $monthlyTrend['max']) * 100 : 0;
                            $height = max(5, $height);
                            $barClass = ($i == 2) ? 'bg-primary-container' : 'bg-secondary-container';
                        ?>
                        <div class="flex flex-col items-center flex-1">
                            <div class="w-full <?php echo $barClass; ?> rounded-t-lg" style="height: <?php echo $height; ?>%"></div>
                            <span class="text-label-md font-label-md mt-2"><?php echo $monthlyTrend['months'][$i]; ?></span>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="space-y-8">
                <!-- Club Distribution -->
                <div class="bg-surface-container-low border border-outline-variant rounded-xl p-6 h-fit">
                    <h3 class="text-title-lg font-title-lg text-on-surface mb-6">Club Distribution</h3>
                    <?php $totalClubsDist = $clubDist['active'] + $clubDist['inactive']; ?>
                    <?php if($totalClubsDist > 0):
                        $activePercent = round(($clubDist['active'] / $totalClubsDist) * 100);
                        $inactivePercent = 100 - $activePercent;
                    ?>
                    <div class="relative w-48 h-48 mx-auto mb-6">
                        <div class="absolute inset-0 rounded-full border-[24px] border-primary" style="clip-path: polygon(50% 50%, 100% 0, 100% 100%, 0 100%);"></div>
                        <div class="absolute inset-0 rounded-full border-[24px] border-secondary" style="clip-path: polygon(50% 50%, 0 0, 100% 0, 100% 50%);"></div>
                        <div class="absolute inset-[24px] bg-surface-container-low rounded-full flex items-center justify-center">
                            <div class="text-center"><div class="text-headline-md font-headline-md text-on-surface"><?php echo $totalClubsDist; ?></div><div class="text-label-md font-label-md text-secondary">Clubs</div></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-primary"></div><span class="text-body-sm">Active (<?php echo $activePercent; ?>%)</span></div>
                        <div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-secondary"></div><span class="text-body-sm">Inactive (<?php echo $inactivePercent; ?>%)</span></div>
                    </div>
                    <?php else: ?>
                        <div class="text-center text-secondary py-4">No club data.</div>
                    <?php endif; ?>
                </div>

                <!-- Most Active Club -->
                <div class="bg-primary text-on-primary rounded-xl p-8 relative overflow-hidden shadow-lg">
                    <div class="relative z-10">
                        <div class="flex items-center gap-2 mb-4"><span class="material-symbols-outlined text-tertiary-fixed">military_tech</span><span class="text-label-md font-label-md uppercase tracking-widest text-primary-fixed">Performance Spotlight</span></div>
                        <h4 class="text-label-md font-label-md opacity-80 mb-1">Most Active Club</h4>
                        <h2 class="text-headline-md font-headline-md mb-6"><?php echo htmlspecialchars($mostActive['clubName']); ?></h2>
                        <div class="flex items-center justify-between border-t border-on-primary/20 pt-4">
                            <div><div class="text-title-lg font-title-lg"><?php echo $mostActive['eventCount']; ?></div><div class="text-body-sm opacity-70">Events Hosted</div></div>
                            <div class="text-right"><div class="text-title-lg font-title-lg"><?php echo $mostActive['participationRate']; ?>%</div><div class="text-body-sm opacity-70">Participation</div></div>
                        </div>
                    </div>
                    <div class="absolute -right-8 -bottom-8 w-32 h-32 bg-white/10 rounded-full blur-2xl"></div>
                    <div class="absolute -left-4 -top-4 w-24 h-24 bg-white/5 rounded-full blur-xl"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Attendance Table -->
    <div class="bg-surface border border-outline-variant rounded-xl overflow-hidden mb-8">
        <div class="px-8 py-6 border-b border-outline-variant flex justify-between items-center">
            <h3 class="text-headline-md font-headline-md text-on-surface">Attendance Records</h3>
            <div class="relative"><span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-secondary">search</span><input type="text" class="pl-10 pr-4 py-2 bg-surface-container-low border border-outline-variant rounded-lg text-body-sm focus:outline-none focus:ring-1 focus:ring-primary w-64" placeholder="Search events..." id="searchTable" onkeyup="filterTable()"/></div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left" id="attendanceTable">
                <thead class="bg-surface-container-low text-label-md font-label-md text-secondary uppercase tracking-wider">
                    <tr><th class="px-8 py-4">Event Name</th><th class="px-8 py-4">Host Club</th><th class="px-8 py-4">Registered</th><th class="px-8 py-4">Present</th><th class="px-8 py-4">Absent</th><th class="px-8 py-4">Attendance (%)</th><th class="px-8 py-4 text-center">Action</th></tr>
                </thead>
                <tbody class="text-body-sm divide-y divide-outline-variant">
                    <?php if(empty($attendanceRecords)): ?>
                        <tr><td colspan="7" class="px-8 py-10 text-center text-secondary">No attendance records found.</td></tr>
                    <?php else: foreach($attendanceRecords as $rec): ?>
                        <tr class="hover:bg-surface-container-low transition-colors group">
                            <td class="px-8 py-5 font-semibold text-on-surface"><?php echo htmlspecialchars($rec['eventName']); ?></td>
                            <td class="px-8 py-5 text-on-surface-variant"><?php echo htmlspecialchars($rec['clubName']); ?></td>
                            <td class="px-8 py-5"><?php echo $rec['registered']; ?></td>
                            <td class="px-8 py-5 text-green-600 font-medium"><?php echo $rec['present']; ?></td>
                            <td class="px-8 py-5 text-error"><?php echo $rec['absent']; ?></td>
                            <td class="px-8 py-5"><div class="flex items-center gap-3"><span class="font-bold"><?php echo $rec['attPercent']; ?>%</span><div class="flex-1 min-w-[60px] h-1.5 bg-surface-container-highest rounded-full overflow-hidden"><div class="h-full bg-green-500" style="width: <?php echo $rec['attPercent']; ?>%"></div></div></div></td>
                            <td class="px-8 py-5 text-center"><a href="attendance_management.php?eventID=<?php echo urlencode($rec['eventName']); ?>" class="text-primary hover:bg-primary-container p-2 rounded-lg transition-colors"><span class="material-symbols-outlined">visibility</span></a></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <div class="px-8 py-4 bg-surface-container-low border-t border-outline-variant flex justify-between items-center text-body-sm text-secondary">
            <span>Showing <?php echo count($attendanceRecords); ?> records</span>
        </div>
    </div>
</main>
<script>
    function filterTable() {
        let input = document.getElementById('searchTable');
        let filter = input.value.toUpperCase();
        let table = document.getElementById('attendanceTable');
        let tr = table.getElementsByTagName('tr');
        for (let i = 1; i < tr.length; i++) {
            let tds = tr[i].getElementsByTagName('td');
            let found = false;
            for (let j = 0; j < tds.length - 1; j++) {
                if (tds[j] && tds[j].innerText.toUpperCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
            tr[i].style.display = found ? '' : 'none';
        }
    }
</script>
</body>
</html>