<?php
require_once "config.php";
require_once "auth.php";

// Only students can access this page
if($_SESSION['position'] != 'Student'){
    header("location: dashboard.php");
    exit;
}

$studentID = $_SESSION['userID'];
$message = '';
$error = '';

// ---------- Handle Registration Action ----------
if(isset($_GET['register']) && isset($_GET['eventID'])){
    $eventID = trim($_GET['eventID']);
    
    // Check if event exists and is still open for registration
    $eventQuery = "SELECT eventID, eventName, maxParticipants, registrationDeadline, eventStatus 
                   FROM event WHERE eventID = ?";
    $stmt = mysqli_prepare($link, $eventQuery);
    mysqli_stmt_bind_param($stmt, "s", $eventID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $event = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if(!$event){
        $error = "Event not found.";
    } elseif($event['eventStatus'] != 'Open'){
        $error = "Event registration is closed.";
    } elseif(strtotime($event['registrationDeadline']) < time()){
        $error = "Registration deadline has passed.";
    } else {
        // Check if student already registered (any status)
        $checkRegQuery = "SELECT registrationID, registrationStatus FROM event_registration 
                          WHERE eventID = ? AND studentID = ?";
        $stmt = mysqli_prepare($link, $checkRegQuery);
        mysqli_stmt_bind_param($stmt, "ss", $eventID, $studentID);
        mysqli_stmt_execute($stmt);
        $regResult = mysqli_stmt_get_result($stmt);
        $existing = mysqli_fetch_assoc($regResult);
        mysqli_stmt_close($stmt);
        
        if($existing){
            if($existing['registrationStatus'] == 'Registered'){
                $error = "You have already registered for this event.";
            } elseif($existing['registrationStatus'] == 'Waitlisted'){
                $error = "You are already on the waitlist for this event.";
            } else {
                $error = "You have already cancelled your registration.";
            }
        } else {
            // Count currently registered (not cancelled)
            $countQuery = "SELECT COUNT(*) as cnt FROM event_registration 
                           WHERE eventID = ? AND registrationStatus = 'Registered'";
            $stmt = mysqli_prepare($link, $countQuery);
            mysqli_stmt_bind_param($stmt, "s", $eventID);
            mysqli_stmt_execute($stmt);
            $cntResult = mysqli_stmt_get_result($stmt);
            $cntRow = mysqli_fetch_assoc($cntResult);
            $registeredCount = $cntRow['cnt'];
            mysqli_stmt_close($stmt);
            
            if($registeredCount < $event['maxParticipants']){
                // Register directly
                $regID = uniqid('REG');
                $insert = "INSERT INTO event_registration (registrationID, eventID, studentID, registrationDate, registrationStatus, waitlistPosition) 
                           VALUES (?, ?, ?, CURDATE(), 'Registered', 0)";
                $stmt = mysqli_prepare($link, $insert);
                mysqli_stmt_bind_param($stmt, "sss", $regID, $eventID, $studentID);
                if(mysqli_stmt_execute($stmt)){
                    $message = "Successfully registered for the event!";
                } else {
                    $error = "Registration failed. Please try again.";
                }
                mysqli_stmt_close($stmt);
            } else {
                // Add to waitlist
                // Get current max waitlist position
                $waitQuery = "SELECT MAX(waitlistPosition) as maxPos FROM event_registration 
                              WHERE eventID = ? AND registrationStatus = 'Waitlisted'";
                $stmt = mysqli_prepare($link, $waitQuery);
                mysqli_stmt_bind_param($stmt, "s", $eventID);
                mysqli_stmt_execute($stmt);
                $waitResult = mysqli_stmt_get_result($stmt);
                $waitRow = mysqli_fetch_assoc($waitResult);
                $newPos = ($waitRow['maxPos'] ?? 0) + 1;
                mysqli_stmt_close($stmt);
                
                $regID = uniqid('REG');
                $insert = "INSERT INTO event_registration (registrationID, eventID, studentID, registrationDate, registrationStatus, waitlistPosition) 
                           VALUES (?, ?, ?, CURDATE(), 'Waitlisted', ?)";
                $stmt = mysqli_prepare($link, $insert);
                mysqli_stmt_bind_param($stmt, "sssi", $regID, $eventID, $studentID, $newPos);
                if(mysqli_stmt_execute($stmt)){
                    $message = "Event is full. You have been added to the waitlist (position $newPos).";
                } else {
                    $error = "Failed to add to waitlist. Please try again.";
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
    
    // Store message/error in session to show after redirect (to avoid resubmission)
    if($message) $_SESSION['reg_message'] = $message;
    if($error) $_SESSION['reg_error'] = $error;
    header("Location: event_registration.php");
    exit;
}

// Retrieve any flash messages
if(isset($_SESSION['reg_message'])){
    $message = $_SESSION['reg_message'];
    unset($_SESSION['reg_message']);
}
if(isset($_SESSION['reg_error'])){
    $error = $_SESSION['reg_error'];
    unset($_SESSION['reg_error']);
}

// ---------- Search and Pagination ----------
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 5;
$offset = ($page - 1) * $limit;

// Base query for upcoming events
$where = " WHERE eventStatus = 'Open' AND registrationDeadline > NOW() AND eventDate >= CURDATE()";
if(!empty($search)){
    $searchEscaped = mysqli_real_escape_string($link, $search);
    $where .= " AND eventName LIKE '%$searchEscaped%'";
}

$countQuery = "SELECT COUNT(*) as total FROM event $where";
$countRes = mysqli_query($link, $countQuery);
$totalRows = mysqli_fetch_assoc($countRes)['total'];
$totalPages = ceil($totalRows / $limit);

$query = "SELECT eventID, eventName, eventDate, eventTime, venueLocation, maxParticipants, registrationDeadline 
          FROM event $where ORDER BY eventDate ASC LIMIT $offset, $limit";
$events = mysqli_query($link, $query);

// Helper function to get registered count for an event
function getRegisteredCount($link, $eventID){
    $sql = "SELECT COUNT(*) as cnt FROM event_registration WHERE eventID = ? AND registrationStatus = 'Registered'";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "s", $eventID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $row['cnt'];
}

// Helper to check if student already registered (any status)
function isStudentRegistered($link, $eventID, $studentID){
    $sql = "SELECT registrationStatus FROM event_registration WHERE eventID = ? AND studentID = ?";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $eventID, $studentID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $row ? $row['registrationStatus'] : false;
}

// Get total active events count for the stat card
$activeEventsQuery = "SELECT COUNT(*) as active FROM event WHERE eventStatus = 'Open' AND registrationDeadline > NOW() AND eventDate >= CURDATE()";
$activeRes = mysqli_query($link, $activeEventsQuery);
$activeEventsCount = mysqli_fetch_assoc($activeRes)['active'];
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Upcoming Events - FK Student Club &amp; Event Management</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script>
    tailwind.config = {
        darkMode: "class",
        theme: {
            extend: {
                colors: {
                    "primary": "#004ac6",
                    "surface": "#faf8ff",
                    "outline": "#737686",
                    "outline-variant": "#c3c6d7",
                    "surface-container-low": "#f3f3fe",
                    "primary-container": "#2563eb",
                    "error": "#ba1a1a",
                    "tertiary-container": "#996100",
                    "secondary-container": "#d0e1fb",
                    "surface-container-highest": "#e1e2ed",
                    "on-surface": "#191b23",
                    "on-surface-variant": "#434655",
                    "on-primary": "#ffffff",
                    "on-primary-container": "#eeefff",
                    "on-error": "#ffffff",
                    "error-container": "#ffdad6"
                },
                fontFamily: { sans: ['Manrope'] },
                borderRadius: { xl: "0.5rem", full: "0.75rem" }
            }
        }
    }
</script>
<style>
    body { font-family: 'Manrope', sans-serif; background-color: #F8FAFC; }
    .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    .active-sidebar-item { background-color: #d0e1fb; color: #004ac6; border-left: 4px solid #004ac6; font-weight: 700; }
    .sidebar-item-hover:hover { background-color: #f3f3fe; }
    .table-row-hover:hover { background-color: #f1f5f9; }
    .custom-shadow { box-shadow: 0px 4px 12px rgba(0,0,0,0.05); }
</style>
</head>
<body class="text-on-surface">
<!-- TopAppBar -->
<header class="flex justify-between items-center h-[80px] px-8 w-full bg-surface border-b border-outline-variant fixed top-0 left-0 z-50">
    <div class="flex items-center gap-4">
        <div class="w-10 h-10 bg-primary flex items-center justify-center rounded-lg text-white font-bold">FK</div>
        <h1 class="text-title-lg font-title-lg font-bold text-on-surface">FK Student Club &amp; Event Management</h1>
    </div>
    <div class="flex items-center gap-6">
        <div class="text-right hidden md:block">
            <p class="text-label-md font-label-md text-outline">Student</p>
            <p class="text-body-md font-body-md font-bold"><?php echo htmlspecialchars($_SESSION['username'] ?? 'Student'); ?></p>
        </div>
        <div class="flex items-center gap-3 bg-surface-container-low px-4 py-2 rounded-full border border-outline-variant">
            <span class="material-symbols-outlined text-primary">person</span>
            <span class="text-label-md font-label-md font-bold">Profile</span>
        </div>
    </div>
</header>
<div class="flex pt-[80px]">
    <!-- SideNavBar -->
    <aside class="fixed left-0 top-0 h-full w-[280px] border-r border-outline-variant bg-surface flex flex-col pt-[80px] z-40">
        <div class="p-6">
            <div class="flex items-center gap-3 mb-8">
                <span class="material-symbols-outlined text-primary" style="font-size: 32px;">groups</span>
                <div>
                    <h2 class="text-headline-md font-headline-md text-primary">FK Management</h2>
                    <p class="text-body-sm font-body-sm text-secondary">Student Portal</p>
                </div>
            </div>
            <nav class="flex flex-col gap-1">
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="dashboard.php">
                    <span class="material-symbols-outlined">dashboard</span>
                    <span class="text-body-md font-body-md">Dashboard</span>
                </a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="login_profile_manage.php">
                    <span class="material-symbols-outlined">person</span>
                    <span class="text-body-md font-body-md">Profile</span>
                </a>
                <div>
                    <a class="active-sidebar-item px-4 py-3 flex items-center gap-3 rounded-r-lg transition-all" href="event_registration.php">
                        <span class="material-symbols-outlined">event</span>
                        <span class="text-body-md font-body-md">My Events</span>
                    </a>
                    <div class="ml-4 flex flex-col gap-1 border-l border-outline-variant mt-1 mb-2">
                        <a class="pl-6 py-2 text-primary font-bold text-body-sm" href="event_registration.php">Upcoming Event</a>
                        <a class="pl-6 py-2 text-secondary text-body-sm hover:text-primary transition-colors" href="my_registrations.php">My Registration</a>
                    </div>
                </div>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="create_event.php">
                    <span class="material-symbols-outlined">add_circle</span>
                    <span class="text-body-md font-body-md">Create Event</span>
                </a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#">
                    <span class="material-symbols-outlined">how_to_reg</span>
                    <span class="text-body-md font-body-md">Create Attendance</span>
                </a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#">
                    <span class="material-symbols-outlined">groups</span>
                    <span class="text-body-md font-body-md">Committees</span>
                </a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#">
                    <span class="material-symbols-outlined">qr_code</span>
                    <span class="text-body-md font-body-md">Event QR Code</span>
                </a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#">
                    <span class="material-symbols-outlined">assessment</span>
                    <span class="text-body-md font-body-md">Report</span>
                </a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#">
                    <span class="material-symbols-outlined">card_membership</span>
                    <span class="text-body-md font-body-md">Membership</span>
                </a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#">
                    <span class="material-symbols-outlined">star</span>
                    <span class="text-body-md font-body-md">Merit</span>
                </a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#">
                    <span class="material-symbols-outlined">history</span>
                    <span class="text-body-md font-body-md">History</span>
                </a>
            </nav>
        </div>
        <div class="mt-auto p-6 border-t border-outline-variant">
            <a href="logout.php" class="sidebar-item-hover text-error px-4 py-3 flex items-center gap-3 rounded-lg transition-all">
                <span class="material-symbols-outlined">logout</span>
                <span class="text-body-md font-body-md">Logout</span>
            </a>
        </div>
    </aside>
    
    <!-- Main Content -->
    <main class="ml-[280px] flex-1 p-[2rem] bg-background min-h-screen">
        <div class="max-w-7xl mx-auto">
            <!-- Hero Section -->
            <div class="mb-10 relative h-64 rounded-xl overflow-hidden custom-shadow group">
                <div class="absolute inset-0 bg-gradient-to-r from-primary/80 to-transparent flex items-center px-12">
                    <div class="text-white">
                        <h2 class="text-headline-lg font-headline-lg mb-2">Upcoming Events</h2>
                        <p class="text-body-md opacity-90">Discover and register for the latest technology workshops and club activities.</p>
                    </div>
                </div>
            </div>
            
            <!-- Flash Messages -->
            <?php if($message): ?>
                <div class="mb-4 p-3 bg-green-100 text-green-700 rounded border border-green-200 text-sm"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="mb-4 p-3 bg-red-100 text-red-700 rounded border border-red-200 text-sm"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <!-- Search & Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="md:col-span-3 bg-surface border border-outline-variant p-6 rounded-xl custom-shadow flex items-center gap-4">
                    <form method="GET" class="flex-1 relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline">search</span>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="w-full pl-12 pr-4 py-3 border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent outline-none text-body-md" placeholder="Search Events">
                    </form>
                    <a href="event_registration.php" class="bg-primary text-white px-8 py-3 rounded-lg font-bold hover:bg-opacity-90 transition-all flex items-center gap-2">
                        <span class="material-symbols-outlined">refresh</span> Reset
                    </a>
                </div>
                <div class="bg-primary-container text-on-primary-container p-6 rounded-xl custom-shadow flex flex-col justify-center items-center text-center">
                    <p class="text-headline-md font-headline-md"><?php echo $activeEventsCount; ?></p>
                    <p class="text-label-md font-label-md uppercase tracking-wider">Active Events</p>
                </div>
            </div>
            
            <!-- Events Table -->
            <div class="bg-surface border border-outline-variant rounded-xl overflow-hidden custom-shadow">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-surface-container-low">
                                <th class="px-6 py-4 text-label-md font-label-md text-on-surface-variant uppercase tracking-wider border-b border-outline-variant">Event Name</th>
                                <th class="px-6 py-4 text-label-md font-label-md text-on-surface-variant uppercase tracking-wider border-b border-outline-variant">Date &amp; Time</th>
                                <th class="px-6 py-4 text-label-md font-label-md text-on-surface-variant uppercase tracking-wider border-b border-outline-variant">Location</th>
                                <th class="px-6 py-4 text-label-md font-label-md text-on-surface-variant uppercase tracking-wider border-b border-outline-variant text-center">Slots</th>
                                <th class="px-6 py-4 text-label-md font-label-md text-on-surface-variant uppercase tracking-wider border-b border-outline-variant text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant">
                            <?php if(mysqli_num_rows($events) > 0): ?>
                                <?php while($event = mysqli_fetch_assoc($events)):
                                    $registeredCount = getRegisteredCount($link, $event['eventID']);
                                    $remainingSlots = $event['maxParticipants'] - $registeredCount;
                                    $isFull = ($remainingSlots <= 0);
                                    $isDeadlinePassed = (strtotime($event['registrationDeadline']) < time());
                                    $regStatus = isStudentRegistered($link, $event['eventID'], $studentID);
                                    $alreadyRegistered = ($regStatus === 'Registered');
                                    $alreadyWaitlisted = ($regStatus === 'Waitlisted');
                                    $canRegister = (!$isFull && !$isDeadlinePassed && !$alreadyRegistered && !$alreadyWaitlisted);
                                    $showWaitlist = ($isFull && !$isDeadlinePassed && !$alreadyRegistered && !$alreadyWaitlisted);
                                    ?>
                                    <tr class="table-row-hover">
                                        <td class="px-6 py-6">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded bg-tertiary-container flex items-center justify-center text-on-primary-container">
                                                    <span class="material-symbols-outlined">event</span>
                                                </div>
                                                <span class="text-body-md font-bold"><?php echo htmlspecialchars($event['eventName']); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-6">
                                            <div class="text-body-md"><?php echo date('M d, Y', strtotime($event['eventDate'])); ?></div>
                                            <div class="text-body-sm text-outline"><?php echo date('h:i A', strtotime($event['eventTime'])); ?></div>
                                        </td>
                                        <td class="px-6 py-6 text-body-md"><?php echo htmlspecialchars($event['venueLocation']); ?></td>
                                        <td class="px-6 py-6 text-center text-body-md">
                                            <?php echo $remainingSlots; ?> / <?php echo $event['maxParticipants']; ?>
                                        </td>
                                        <td class="px-6 py-6 text-right">
                                            <?php if($isDeadlinePassed): ?>
                                                <span class="text-gray-400 text-sm">Registration Closed</span>
                                            <?php elseif($alreadyRegistered): ?>
                                                <span class="text-green-600 text-sm font-bold">✓ Registered</span>
                                            <?php elseif($alreadyWaitlisted): ?>
                                                <span class="text-yellow-600 text-sm font-bold">Waitlisted</span>
                                            <?php elseif($canRegister): ?>
                                                <a href="event_registration.php?register=1&eventID=<?php echo $event['eventID']; ?>" 
                                                   class="bg-primary-container text-primary font-bold px-5 py-2 rounded-lg text-body-sm hover:bg-primary hover:text-white transition-all custom-shadow"
                                                   onclick="return confirm('Register for this event?')">
                                                    Register
                                                </a>
                                            <?php elseif($showWaitlist): ?>
                                                <a href="event_registration.php?register=1&eventID=<?php echo $event['eventID']; ?>" 
                                                   class="bg-amber-100 text-amber-700 font-bold px-5 py-2 rounded-lg text-body-sm hover:bg-amber-200 transition-all"
                                                   onclick="return confirm('Event is full. Join waitlist?')">
                                                    Join Waitlist
                                                </a>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-sm">Unavailable</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-outline">
                                        No upcoming events found.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if($totalPages > 1): ?>
                <div class="p-6 bg-surface-container-low border-t border-outline-variant flex justify-between items-center">
                    <span class="text-body-sm text-outline">Showing <?php echo ($offset+1); ?> – <?php echo min($offset+$limit, $totalRows); ?> of <?php echo $totalRows; ?> events</span>
                    <div class="flex gap-2">
                        <?php if($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>" class="w-10 h-10 rounded-lg border border-outline-variant flex items-center justify-center hover:bg-surface-container-high transition-all">
                                <span class="material-symbols-outlined">chevron_left</span>
                            </a>
                        <?php else: ?>
                            <button disabled class="w-10 h-10 rounded-lg border border-outline-variant flex items-center justify-center opacity-50">
                                <span class="material-symbols-outlined">chevron_left</span>
                            </button>
                        <?php endif; ?>
                        <?php for($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
                            <?php if($i == $page): ?>
                                <span class="w-10 h-10 rounded-lg bg-primary text-white flex items-center justify-center"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" class="w-10 h-10 rounded-lg border border-outline-variant flex items-center justify-center hover:bg-surface-container-high transition-all"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if($page < $totalPages): ?>
                            <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>" class="w-10 h-10 rounded-lg border border-outline-variant flex items-center justify-center hover:bg-surface-container-high transition-all">
                                <span class="material-symbols-outlined">chevron_right</span>
                            </a>
                        <?php else: ?>
                            <button disabled class="w-10 h-10 rounded-lg border border-outline-variant flex items-center justify-center opacity-50">
                                <span class="material-symbols-outlined">chevron_right</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
</body>
</html>