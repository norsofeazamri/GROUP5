<?php
require_once "config.php";
require_once "auth.php";

if($_SESSION['position'] != 'Committee' && $_SESSION['position'] != 'Admin'){
    header("location: dashboard.php");
    exit;
}

$clubID = '';
if($_SESSION['position'] == 'Committee'){
    $stmt = mysqli_prepare($link, "SELECT clubID FROM club_committee WHERE userID = ?");
    mysqli_stmt_bind_param($stmt, "s", $_SESSION['userID']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $clubID);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    if(!$clubID){
        die("<div class='container'><p class='error'>You are not assigned to any club. Contact admin.</p></div>");
    }
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 5;
$offset = ($page - 1) * $limit;
$where = " WHERE clubID = '$clubID'";
if($search){
    $where .= " AND eventName LIKE '%" . mysqli_real_escape_string($link, $search) . "%'";
}

$countQuery = "SELECT COUNT(*) as total FROM event $where";
$countRes = mysqli_query($link, $countQuery);
$totalRows = mysqli_fetch_assoc($countRes)['total'];
$totalPages = ceil($totalRows / $limit);

$query = "SELECT * FROM event $where ORDER BY eventDate DESC LIMIT $offset, $limit";
$events = mysqli_query($link, $query);

$activeQuery = "SELECT COUNT(*) as active FROM event WHERE clubID = '$clubID' AND eventStatus = 'Open' AND registrationDeadline > NOW()";
$activeRes = mysqli_query($link, $activeQuery);
$activeEvents = mysqli_fetch_assoc($activeRes)['active'];

$regQuery = "SELECT COUNT(er.registrationID) as total 
             FROM event_registration er 
             JOIN event e ON er.eventID = e.eventID 
             WHERE e.clubID = '$clubID' AND er.registrationStatus = 'Registered'";
$regRes = mysqli_query($link, $regQuery);
$totalRegistrations = mysqli_fetch_assoc($regRes)['total'];

$pointsQuery = "SELECT SUM(a.points) as total 
                FROM attendance a
                JOIN event_registration er ON a.registrationID = er.registrationID
                JOIN event e ON er.eventID = e.eventID
                WHERE e.clubID = '$clubID'";
$pointsRes = mysqli_query($link, $pointsQuery);
$meritPoints = mysqli_fetch_assoc($pointsRes)['total'] ?? 0;

$msg = '';
if(isset($_GET['msg'])){
    if($_GET['msg'] == 'created') $msg = "Event created successfully!";
    elseif($_GET['msg'] == 'updated') $msg = "Event updated successfully!";
    elseif($_GET['msg'] == 'deleted') $msg = "Event deleted successfully!";
    elseif($_GET['msg'] == 'error') $msg = "An error occurred. Please try again.";
}
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>FK Student Club &amp; Event Management - Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { /* keep your existing colors */ },
                    borderRadius: { DEFAULT: "0.125rem", lg: "0.25rem", xl: "0.5rem", full: "0.75rem" },
                    spacing: { "header-height": "80px", "sidebar-width": "280px" },
                    fontFamily: { "body-md": ["Manrope"], "headline-lg": ["Manrope"] },
                    fontSize: { "body-md": ["16px",{"lineHeight":"24px","fontWeight":"400"}], "headline-lg": ["30px",{"lineHeight":"40px","letterSpacing":"-0.02em","fontWeight":"700"}] }
                }
            }
        }
    </script>
<style>
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; vertical-align: middle; }
        body { font-family: 'Manrope', sans-serif; }
    </style>
</head>
<body class="bg-background text-on-background">
<header class="fixed top-0 left-0 right-0 z-50 bg-surface border-b border-outline-variant flex justify-between items-center h-[80px] px-8 w-full shadow-sm">
    <div class="flex items-center gap-4"><div class="w-10 h-10 bg-primary flex items-center justify-center rounded-lg"><span class="material-symbols-outlined text-white" style="font-variation-settings: 'FILL' 1;">school</span></div><h1 class="text-title-lg font-title-lg font-bold text-on-surface">FK Student Club &amp; Event Management</h1></div>
    <div class="flex items-center gap-6"><div class="hidden md:flex flex-col items-end"><span class="text-label-md font-label-md text-on-surface-variant">Committee</span><span class="text-body-md font-body-md font-bold text-primary"><?php echo htmlspecialchars($_SESSION['username'] ?? 'Committee'); ?></span></div><button class="flex items-center gap-2 px-4 py-2 rounded-full bg-secondary-container text-primary hover:bg-surface-container-high transition-all"><span class="material-symbols-outlined">person</span><span class="text-label-md font-label-md">Profile</span></button></div>
</header>
<aside class="fixed left-0 top-0 h-full w-[280px] bg-surface border-r border-outline-variant flex flex-col pt-[80px] z-40">
    <div class="flex-1 overflow-y-auto py-6 flex flex-col">
        <a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all" href="#"><span class="material-symbols-outlined">dashboard</span><span class="text-body-md font-body-md">Dashboard</span></a>
        <a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all" href="#"><span class="material-symbols-outlined">person</span><span class="text-body-md font-body-md">Profile</span></a>
        <div class="bg-secondary-container text-primary border-l-4 border-primary">
            <a class="px-4 py-3 flex items-center gap-3 font-bold" href="#"><span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">event</span><span class="text-body-md font-body-md">My Events</span></a>
            <div class="flex flex-col ml-4 pb-2">
                <a class="px-4 py-2 flex items-center gap-3 text-secondary hover:text-primary transition-all" href="create_event.php"><span class="material-symbols-outlined text-[18px]">add_circle</span><span class="text-body-sm font-body-sm">Create Event</span></a>
                <a class="px-4 py-2 flex items-center gap-3 text-secondary hover:text-primary transition-all" href="#"><span class="material-symbols-outlined text-[18px]">how_to_reg</span><span class="text-body-sm font-body-sm">Create Attendance</span></a>
                <a class="px-4 py-2 flex items-center gap-3 text-secondary hover:text-primary transition-all" href="#"><span class="material-symbols-outlined text-[18px]">groups</span><span class="text-body-sm font-body-sm">Committees</span></a>
                <a class="px-4 py-2 flex items-center gap-3 text-secondary hover:text-primary transition-all" href="#"><span class="material-symbols-outlined text-[18px]">qr_code</span><span class="text-body-sm font-body-sm">Event QR Code</span></a>
                <a class="px-4 py-2 flex items-center gap-3 text-secondary hover:text-primary transition-all" href="#"><span class="material-symbols-outlined text-[18px]">assessment</span><span class="text-body-sm font-body-sm">Report</span></a>
            </div>
        </div>
        <a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all" href="#"><span class="material-symbols-outlined">card_membership</span><span class="text-body-md font-body-md">Membership</span></a>
        <a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all" href="#"><span class="material-symbols-outlined">star</span><span class="text-body-md font-body-md">Merit</span></a>
        <a class="text-secondary px-4 py-3 flex items-center gap-3 hover:bg-surface-container-low transition-all" href="#"><span class="material-symbols-outlined">history</span><span class="text-body-md font-body-md">History</span></a>
    </div>
    <div class="p-4 border-t border-outline-variant"><a href="logout.php" class="w-full text-error px-4 py-3 flex items-center gap-3 hover:bg-error-container/20 rounded-lg transition-all"><span class="material-symbols-outlined">logout</span><span class="text-body-md font-body-md">Logout</span></a></div>
</aside>
<main class="ml-[280px] mt-[80px] p-8 min-h-[calc(100vh-80px)]">
    <div class="max-w-7xl mx-auto">
        <div class="mb-8 p-8 bg-surface-container-low rounded-xl border border-outline-variant relative overflow-hidden">
            <div class="relative z-10"><h2 class="text-headline-lg font-headline-lg text-primary mb-2">My Events</h2><p class="text-body-md text-on-surface-variant max-w-2xl">Manage and track all student-led events under your club. Oversee registrations, track attendance, and generate performance reports efficiently.</p></div>
            <div class="absolute right-[-50px] top-[-20px] opacity-10"><span class="material-symbols-outlined text-[200px]">event</span></div>
        </div>
        <?php if(!empty($msg)): ?>
            <div class="mb-4 p-3 bg-green-100 text-green-700 rounded border border-green-200 text-sm"><?php echo $msg; ?></div>
        <?php endif; ?>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-surface p-6 rounded-xl border border-outline-variant flex items-center gap-4"><div class="w-12 h-12 rounded-full bg-primary-container flex items-center justify-center text-on-primary-container"><span class="material-symbols-outlined">event_available</span></div><div><p class="text-label-md font-label-md text-on-surface-variant uppercase tracking-wider">Active Events</p><p class="text-headline-md font-headline-md text-on-surface"><?php echo $activeEvents; ?></p></div></div>
            <div class="bg-surface p-6 rounded-xl border border-outline-variant flex items-center gap-4"><div class="w-12 h-12 rounded-full bg-secondary-container flex items-center justify-center text-on-secondary-container"><span class="material-symbols-outlined">groups</span></div><div><p class="text-label-md font-label-md text-on-surface-variant uppercase tracking-wider">Total Registrations</p><p class="text-headline-md font-headline-md text-on-surface"><?php echo number_format($totalRegistrations); ?></p></div></div>
            <div class="bg-surface p-6 rounded-xl border border-outline-variant flex items-center gap-4"><div class="w-12 h-12 rounded-full bg-tertiary-fixed flex items-center justify-center text-on-tertiary-fixed"><span class="material-symbols-outlined">emoji_events</span></div><div><p class="text-label-md font-label-md text-on-surface-variant uppercase tracking-wider">Merit Points Issued</p><p class="text-headline-md font-headline-md text-on-surface"><?php echo number_format($meritPoints); ?></p></div></div>
        </div>
        <section class="bg-surface rounded-xl border border-outline-variant shadow-sm overflow-hidden">
            <div class="px-8 py-6 border-b border-outline-variant flex justify-between items-center bg-surface-container-lowest">
                <h3 class="text-title-lg font-title-lg text-on-surface">List Of Events Created</h3>
                <div class="flex gap-3">
                    <form method="GET" class="relative"><span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline">search</span><input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="pl-10 pr-4 py-2 border border-outline-variant rounded-full text-body-sm focus:ring-primary focus:border-primary bg-background w-64" placeholder="Search events..."></form>
                    <a href="create_event.php" class="flex items-center gap-2 px-4 py-2 bg-primary text-on-primary rounded-full hover:shadow-md transition-all"><span class="material-symbols-outlined text-[18px]">add</span><span class="text-label-md font-label-md">New Event</span></a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead><tr class="bg-surface-container text-on-surface-variant border-b border-outline-variant"><th class="px-8 py-4 text-label-md font-label-md uppercase tracking-wider">eventID</th><th class="px-8 py-4 text-label-md font-label-md uppercase tracking-wider">eventName</th><th class="px-8 py-4 text-label-md font-label-md uppercase tracking-wider text-center">Status</th><th class="px-8 py-4 text-label-md font-label-md uppercase tracking-wider text-center">Action</th></tr></thead>
                    <tbody class="divide-y divide-outline-variant">
                        <?php if(mysqli_num_rows($events) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($events)): ?>
                            <tr class="hover:bg-surface-container-low transition-colors group">
                                <td class="px-8 py-5 text-body-md font-body-md text-primary font-bold">#<?php echo htmlspecialchars($row['eventID']); ?></td>
                                <td class="px-8 py-5"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg overflow-hidden bg-surface-container-highest"><?php if(!empty($row['poster_data'])): ?><img class="w-full h-full object-cover" src="data:<?php echo $row['poster_type']; ?>;base64,<?php echo base64_encode($row['poster_data']); ?>" alt="Poster"><?php else: ?><div class="w-full h-full bg-gray-200 flex items-center justify-center text-xs text-gray-500">No img</div><?php endif; ?></div><div><span class="text-body-md font-body-md block text-on-surface font-semibold"><?php echo htmlspecialchars($row['eventName']); ?></span><span class="text-label-md font-label-md text-on-surface-variant"><?php echo date('d M Y', strtotime($row['eventDate'])); ?> • <?php echo htmlspecialchars($row['venueLocation']); ?></span></div></div></td>
                                <td class="px-8 py-5 text-center"><?php $statusClass = ''; if($row['eventStatus'] == 'Open'){ $statusClass = 'bg-green-100 text-green-700 border-green-200'; $statusText = 'Active'; } elseif($row['eventStatus'] == 'Closed'){ $statusClass = 'bg-yellow-100 text-yellow-700 border-yellow-200'; $statusText = 'Closed'; } elseif($row['eventStatus'] == 'Cancelled'){ $statusClass = 'bg-red-100 text-red-700 border-red-200'; $statusText = 'Cancelled'; } else { $statusClass = 'bg-gray-100 text-gray-700 border-gray-200'; $statusText = $row['eventStatus']; } ?><span class="px-3 py-1 rounded-full <?php echo $statusClass; ?> text-label-md font-label-md border"><?php echo $statusText; ?></span></td>
                                <td class="px-8 py-5"><div class="flex items-center justify-center gap-2"><a href="edit_event.php?id=<?php echo $row['eventID']; ?>" class="w-8 h-8 flex items-center justify-center rounded bg-blue-500 text-white hover:bg-blue-600 shadow-sm transition-all" onclick="return confirm('Are you sure you want to edit this event?');"><span class="material-symbols-outlined text-[18px]">edit</span></a><a href="view_event.php?id=<?php echo $row['eventID']; ?>" class="w-8 h-8 flex items-center justify-center rounded bg-amber-500 text-white hover:bg-amber-600 shadow-sm transition-all"><span class="material-symbols-outlined text-[18px]">visibility</span></a><a href="delete_event.php?id=<?php echo $row['eventID']; ?>" class="w-8 h-8 flex items-center justify-center rounded bg-error text-white hover:bg-red-700 shadow-sm transition-all" onclick="return confirm('Are you sure you want to delete this event? This action cannot be undone.');"><span class="material-symbols-outlined text-[18px]">delete</span></a></div></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="px-8 py-10 text-center text-on-surface-variant">No events found. Click "New Event" to create one.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if($totalPages > 1): ?>
            <div class="px-8 py-4 bg-surface-container-lowest border-t border-outline-variant flex justify-between items-center"><span class="text-body-sm font-body-sm text-on-surface-variant">Showing <?php echo ($offset+1); ?> – <?php echo min($offset+$limit, $totalRows); ?> of <?php echo $totalRows; ?> events</span><div class="flex gap-2"><?php if($page > 1): ?><a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>" class="px-4 py-2 rounded border border-outline-variant text-body-sm hover:bg-surface-container-low transition-all">Previous</a><?php else: ?><button disabled class="px-4 py-2 rounded border border-outline-variant text-body-sm opacity-50 cursor-not-allowed">Previous</button><?php endif; ?><?php for($i = 1; $i <= $totalPages; $i++): ?><?php if($i == $page): ?><span class="px-4 py-2 rounded bg-primary text-on-primary text-body-sm"><?php echo $i; ?></span><?php else: ?><a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" class="px-4 py-2 rounded border border-outline-variant text-body-sm hover:bg-surface-container-low transition-all"><?php echo $i; ?></a><?php endif; ?><?php endfor; ?><?php if($page < $totalPages): ?><a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>" class="px-4 py-2 rounded border border-outline-variant text-body-sm hover:bg-surface-container-low transition-all">Next</a><?php else: ?><button disabled class="px-4 py-2 rounded border border-outline-variant text-body-sm opacity-50 cursor-not-allowed">Next</button><?php endif; ?></div></div>
            <?php endif; ?>
        </section>
    </div>
</main>
<a href="create_event.php" class="fixed bottom-8 right-8 w-14 h-14 bg-primary text-on-primary rounded-full shadow-lg hover:shadow-xl hover:scale-110 transition-all flex items-center justify-center z-50"><span class="material-symbols-outlined text-[28px]" style="font-variation-settings: 'wght' 600;">add</span></a>
</body>
</html>