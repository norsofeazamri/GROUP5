<?php
require_once "config.php";
require_once "auth.php";

$clubID = isset($_GET['id']) ? trim($_GET['id']) : '';
if(empty($clubID)){
    header("location: club_list.php");
    exit;
}

// Fetch club details
$clubQuery = "SELECT * FROM club WHERE clubID = ?";
$clubStmt = mysqli_prepare($link, $clubQuery);
mysqli_stmt_bind_param($clubStmt, "s", $clubID);
mysqli_stmt_execute($clubStmt);
$clubResult = mysqli_stmt_get_result($clubStmt);
$club = mysqli_fetch_assoc($clubResult);
mysqli_stmt_close($clubStmt);

if(!$club){
    die("<div class='p-8 text-center text-red-600'>Club not found.</div>");
}

// Fetch committee members
$committeeQuery = "SELECT cc.position, cc.assignedDate, s.studentName, s.program 
                   FROM club_committee cc 
                   JOIN student s ON cc.studentID = s.studentID 
                   WHERE cc.clubID = ? 
                   ORDER BY FIELD(cc.position, 'President', 'Vice President', 'Secretary', 'Treasurer'), cc.assignedDate";
$committeeStmt = mysqli_prepare($link, $committeeQuery);
mysqli_stmt_bind_param($committeeStmt, "s", $clubID);
mysqli_stmt_execute($committeeStmt);
$committeeResult = mysqli_stmt_get_result($committeeStmt);
$committeeMembers = [];
while($row = mysqli_fetch_assoc($committeeResult)){
    $committeeMembers[] = $row;
}
mysqli_stmt_close($committeeStmt);

// Fetch upcoming events (eventDate >= CURDATE() and registrationDeadline > NOW())
$eventQuery = "SELECT eventID, eventName, eventDate, eventTime, venueLocation, maxParticipants, registrationDeadline 
               FROM event 
               WHERE clubID = ? AND eventDate >= CURDATE() AND registrationDeadline > NOW() 
               ORDER BY eventDate ASC LIMIT 5";
$eventStmt = mysqli_prepare($link, $eventQuery);
mysqli_stmt_bind_param($eventStmt, "s", $clubID);
mysqli_stmt_execute($eventStmt);
$eventResult = mysqli_stmt_get_result($eventStmt);
$upcomingEvents = [];
while($row = mysqli_fetch_assoc($eventResult)){
    $upcomingEvents[] = $row;
}
mysqli_stmt_close($eventStmt);

// Determine status badge style
$statusClass = '';
$statusText = '';
if($club['status'] == 'Active'){
    $statusClass = 'bg-green-100 text-green-700 border-green-200';
    $statusText = 'ACTIVE';
} elseif($club['status'] == 'Inactive'){
    $statusClass = 'bg-red-100 text-red-700 border-red-200';
    $statusText = 'INACTIVE';
} else {
    $statusClass = 'bg-yellow-100 text-yellow-700 border-yellow-200';
    $statusText = 'PENDING';
}
?>
<!DOCTYPE html>
<html class="h-full bg-[#faf8ff]" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Club Details - FK Student Club &amp; Event Management</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
<script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['Manrope', 'sans-serif'] },
          colors: { primary: '#2563eb', surface: '#faf8ff', 'surface-dim': '#d9d9e5', 'surface-container-low': '#f3f3fe' },
          borderRadius: { 'custom': '4px' }
        }
      }
    }
  </script>
<style>
    ::-webkit-scrollbar { width: 6px; }
    ::-webkit-scrollbar-track { background: #f1f1f1; }
    ::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 10px; }
    ::-webkit-scrollbar-thumb:hover { background: #a1a1a1; }
</style>
</head>
<body class="h-full font-sans text-slate-900 antialiased">
<div class="flex h-full min-h-screen">
<aside class="w-64 bg-white border-r border-slate-200 flex flex-col fixed inset-y-0">
<div class="p-6 border-b border-slate-100 flex items-center gap-3">
<div class="w-10 h-10 bg-primary flex items-center justify-center text-white font-bold rounded-custom">FK</div>
<span class="font-bold text-sm tracking-tight leading-tight">FK Student Club<br/>&amp; Event Management</span>
</div>
<nav class="flex-1 p-4 space-y-2">
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded-custom transition-colors" href="dashboard.php">
<svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg> Dashboard
</a>
<a class="flex items-center px-4 py-2.5 text-primary bg-blue-50 font-semibold rounded-custom" href="club_list.php">
<svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg> Club
</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded-custom transition-colors" href="myevent.php">
<svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg> Events
</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded-custom transition-colors" href="#">
<svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg> My Points
</a>
<a class="flex items-center px-4 py-2.5 text-slate-600 hover:bg-slate-50 rounded-custom transition-colors" href="#">
<svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg> History
</a>
</nav>
<div class="p-4 border-t border-slate-100">
<a href="logout.php" class="flex items-center px-4 py-2.5 text-red-600 hover:bg-red-50 rounded-custom transition-colors">
<svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg> Logout
</a>
</div>
</aside>
<main class="flex-1 ml-64 flex flex-col">
<header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 sticky top-0 z-10">
<h1 class="text-xl font-bold text-slate-800">Club Detail</h1>
<div class="flex items-center gap-4">
<div class="text-right">
<p class="text-sm font-semibold text-slate-900"><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></p>
<p class="text-xs text-slate-500">Student ID: <?php echo htmlspecialchars($_SESSION['userID'] ?? 'N/A'); ?></p>
</div>
<a href="login_profile_manage.php" class="flex items-center justify-center w-10 h-10 rounded-full bg-slate-100 border border-slate-200 text-slate-600 hover:bg-slate-200 transition-colors">
<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</a>
</div>
</header>
<div class="p-8 max-w-6xl mx-auto w-full space-y-8">
<section class="bg-white border border-slate-200 rounded-custom shadow-sm overflow-hidden">
<div class="p-6 border-b border-slate-100 bg-slate-50/50">
<h2 class="text-lg font-bold text-slate-800 uppercase tracking-wide">General Information</h2>
</div>
<div class="p-8 grid grid-cols-1 md:grid-cols-2 gap-8">
<div class="space-y-6">
<div><label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Club Name</label><p class="text-xl font-bold text-primary"><?php echo htmlspecialchars($club['clubName']); ?></p></div>
<div><label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Advisor</label><p class="text-lg font-medium text-slate-800"><?php echo htmlspecialchars($club['advisor']); ?></p></div>
<div><label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Status</label><span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold <?php echo $statusClass; ?>"><span class="w-1.5 h-1.5 rounded-full mr-2"></span><?php echo $statusText; ?></span></div>
</div>
<div><label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Description</label><p class="text-slate-600 leading-relaxed"><?php echo nl2br(htmlspecialchars($club['description'])); ?></p></div>
</div>
</section>
<section class="bg-white border border-slate-200 rounded-custom shadow-sm overflow-hidden">
<div class="p-6 border-b border-slate-100 flex items-center justify-between">
<h2 class="text-lg font-bold text-slate-800 uppercase tracking-wide">Committee Members</h2>
</div>
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead><tr class="bg-slate-50"><th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Name</th><th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Position</th><th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Department</th><th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Join Date</th></tr></thead>
<tbody class="divide-y divide-slate-100">
<?php if(count($committeeMembers) > 0): ?>
<?php foreach($committeeMembers as $member): ?>
<tr class="hover:bg-slate-50/50 transition-colors">
<td class="px-6 py-4 font-medium text-slate-900"><?php echo htmlspecialchars($member['studentName']); ?></td>
<td class="px-6 py-4 text-slate-600"><?php echo htmlspecialchars($member['position']); ?></td>
<td class="px-6 py-4 text-slate-600"><?php echo htmlspecialchars($member['program']); ?></td>
<td class="px-6 py-4 text-slate-500 text-sm text-right"><?php echo date('d M Y', strtotime($member['assignedDate'])); ?></td>
</tr>
<?php endforeach; ?>
<?php else: ?>
<tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">No committee members assigned yet.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</section>
<section class="bg-white border border-slate-200 rounded-custom shadow-sm overflow-hidden">
<div class="p-6 border-b border-slate-100"><h2 class="text-lg font-bold text-slate-800 uppercase tracking-wide">Upcoming Events</h2></div>
<div class="p-6">
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
<?php if(count($upcomingEvents) > 0): ?>
<?php foreach($upcomingEvents as $event): ?>
<?php $eventDate = new DateTime($event['eventDate']); ?>
<div class="flex border border-slate-100 rounded-custom p-4 hover:border-primary/30 hover:shadow-md transition-all group">
<div class="w-16 h-16 bg-blue-50 rounded-custom flex flex-col items-center justify-center text-primary shrink-0">
<span class="text-xs font-bold uppercase"><?php echo $eventDate->format('M'); ?></span>
<span class="text-xl font-black"><?php echo $eventDate->format('d'); ?></span>
</div>
<div class="ml-4 flex-1">
<h3 class="font-bold text-slate-900 group-hover:text-primary transition-colors"><?php echo htmlspecialchars($event['eventName']); ?></h3>
<p class="text-xs text-slate-500 mt-1 flex items-center"><svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path><path d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg><?php echo htmlspecialchars($event['venueLocation']); ?></p>
<p class="text-xs text-slate-500 flex items-center"><svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg><?php echo date('h:i A', strtotime($event['eventTime'])); ?></p>
</div>
<div class="flex items-center">
<a href="event_registration.php?register=1&eventID=<?php echo $event['eventID']; ?>" class="px-3 py-1.5 text-xs font-bold border border-primary text-primary rounded-custom hover:bg-primary hover:text-white transition-colors">Join</a>
</div>
</div>
<?php endforeach; ?>
<?php else: ?>
<div class="col-span-2 text-center text-slate-500 py-8">No upcoming events at the moment.</div>
<?php endif; ?>
</div>
</div>
</section>
</div>
<footer class="mt-auto p-8 text-center text-slate-400 text-xs border-t border-slate-100">© 2025 FK Student Club &amp; Event Management System. All rights reserved.</footer>
</main>
</div>
</body>
</html>