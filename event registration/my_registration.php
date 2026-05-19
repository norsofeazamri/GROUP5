<?php
require_once "config.php";
require_once "auth.php";

if($_SESSION['position'] != 'Student'){
    header("location: dashboard.php");
    exit;
}

$studentID = $_SESSION['userID'];
$message = '';
$error = '';

// ---------- Handle Cancellation ----------
if(isset($_GET['cancel']) && isset($_GET['regID'])){
    $regID = trim($_GET['regID']);
    
    // Get registration details along with event deadline
    $regQuery = "SELECT er.registrationID, er.eventID, er.registrationStatus, e.registrationDeadline 
                 FROM event_registration er 
                 JOIN event e ON er.eventID = e.eventID 
                 WHERE er.registrationID = ? AND er.studentID = ?";
    $stmt = mysqli_prepare($link, $regQuery);
    mysqli_stmt_bind_param($stmt, "ss", $regID, $studentID);
    mysqli_stmt_execute($stmt);
    $regResult = mysqli_stmt_get_result($stmt);
    $reg = mysqli_fetch_assoc($regResult);
    mysqli_stmt_close($stmt);
    
    if(!$reg){
        $error = "Registration not found.";
    } elseif($reg['registrationStatus'] != 'Registered'){
        $error = "Only active registrations can be cancelled.";
    } elseif(strtotime($reg['registrationDeadline']) < time()){
        $error = "Cancellation deadline has passed. You cannot cancel this registration.";
    } else {
        // Update registration to Cancelled
        $update = "UPDATE event_registration SET registrationStatus = 'Cancelled', cancellationDate = NOW() WHERE registrationID = ?";
        $stmt = mysqli_prepare($link, $update);
        mysqli_stmt_bind_param($stmt, "s", $regID);
        if(mysqli_stmt_execute($stmt)){
            $message = "Registration cancelled successfully.";
            
            // Move first waitlisted student to Registered (if any)
            $promoteQuery = "SELECT registrationID FROM event_registration 
                             WHERE eventID = ? AND registrationStatus = 'Waitlisted' 
                             ORDER BY waitlistPosition ASC LIMIT 1";
            $stmt2 = mysqli_prepare($link, $promoteQuery);
            mysqli_stmt_bind_param($stmt2, "s", $reg['eventID']);
            mysqli_stmt_execute($stmt2);
            $promoteResult = mysqli_stmt_get_result($stmt2);
            $waitlisted = mysqli_fetch_assoc($promoteResult);
            mysqli_stmt_close($stmt2);
            
            if($waitlisted){
                $updatePromote = "UPDATE event_registration SET registrationStatus = 'Registered', waitlistPosition = 0 WHERE registrationID = ?";
                $stmt3 = mysqli_prepare($link, $updatePromote);
                mysqli_stmt_bind_param($stmt3, "s", $waitlisted['registrationID']);
                mysqli_stmt_execute($stmt3);
                mysqli_stmt_close($stmt3);
                $message .= " A student from the waitlist has been promoted to registered.";
            }
        } else {
            $error = "Failed to cancel registration. Please try again.";
        }
        mysqli_stmt_close($stmt);
    }
    
    $_SESSION['reg_message'] = $message;
    $_SESSION['reg_error'] = $error;
    header("Location: my_registrations.php");
    exit;
}

// Retrieve flash messages
if(isset($_SESSION['reg_message'])){
    $message = $_SESSION['reg_message'];
    unset($_SESSION['reg_message']);
}
if(isset($_SESSION['reg_error'])){
    $error = $_SESSION['reg_error'];
    unset($_SESSION['reg_error']);
}

// Fetch student's registrations (including past events)
$registrationsQuery = "SELECT er.registrationID, er.registrationDate, er.registrationStatus, er.waitlistPosition,
                              e.eventID, e.eventName, e.eventDate, e.eventTime, e.venueLocation, e.registrationDeadline
                       FROM event_registration er
                       JOIN event e ON er.eventID = e.eventID
                       WHERE er.studentID = ?
                       ORDER BY e.eventDate DESC";
$stmt = mysqli_prepare($link, $registrationsQuery);
mysqli_stmt_bind_param($stmt, "s", $studentID);
mysqli_stmt_execute($stmt);
$registrations = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>My Registrations - FK Student Club</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script>
    tailwind.config = {
        darkMode: "class",
        theme: {
            extend: {
                colors: {
                    "primary": "#004ac6", "surface": "#faf8ff", "outline": "#737686", "outline-variant": "#c3c6d7",
                    "surface-container-low": "#f3f3fe", "primary-container": "#2563eb", "error": "#ba1a1a",
                    "tertiary-container": "#996100", "secondary-container": "#d0e1fb", "surface-container-highest": "#e1e2ed",
                    "on-surface": "#191b23", "on-surface-variant": "#434655", "on-primary": "#ffffff"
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
<!-- Same TopAppBar as event_registration.php -->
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
    <!-- Same Sidebar as before (active link for My Registration) -->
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
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="dashboard.php"><span class="material-symbols-outlined">dashboard</span><span class="text-body-md font-body-md">Dashboard</span></a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="login_profile_manage.php"><span class="material-symbols-outlined">person</span><span class="text-body-md font-body-md">Profile</span></a>
                <div>
                    <a class="active-sidebar-item px-4 py-3 flex items-center gap-3 rounded-r-lg transition-all" href="event_registration.php">
                        <span class="material-symbols-outlined">event</span><span class="text-body-md font-body-md">My Events</span>
                    </a>
                    <div class="ml-4 flex flex-col gap-1 border-l border-outline-variant mt-1 mb-2">
                        <a class="pl-6 py-2 text-secondary text-body-sm hover:text-primary transition-colors" href="event_registration.php">Upcoming Event</a>
                        <a class="pl-6 py-2 text-primary font-bold text-body-sm" href="my_registrations.php">My Registration</a>
                    </div>
                </div>
                <!-- other links same as before -->
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="create_event.php"><span class="material-symbols-outlined">add_circle</span><span class="text-body-md font-body-md">Create Event</span></a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#"><span class="material-symbols-outlined">how_to_reg</span><span class="text-body-md font-body-md">Create Attendance</span></a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#"><span class="material-symbols-outlined">groups</span><span class="text-body-md font-body-md">Committees</span></a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#"><span class="material-symbols-outlined">qr_code</span><span class="text-body-md font-body-md">Event QR Code</span></a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#"><span class="material-symbols-outlined">assessment</span><span class="text-body-md font-body-md">Report</span></a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#"><span class="material-symbols-outlined">card_membership</span><span class="text-body-md font-body-md">Membership</span></a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#"><span class="material-symbols-outlined">star</span><span class="text-body-md font-body-md">Merit</span></a>
                <a class="sidebar-item-hover text-secondary px-4 py-3 flex items-center gap-3 rounded-lg transition-all" href="#"><span class="material-symbols-outlined">history</span><span class="text-body-md font-body-md">History</span></a>
            </nav>
        </div>
        <div class="mt-auto p-6 border-t border-outline-variant">
            <a href="logout.php" class="sidebar-item-hover text-error px-4 py-3 flex items-center gap-3 rounded-lg transition-all"><span class="material-symbols-outlined">logout</span><span class="text-body-md font-body-md">Logout</span></a>
        </div>
    </aside>
    
    <main class="ml-[280px] flex-1 p-[2rem] bg-background min-h-screen">
        <div class="max-w-7xl mx-auto">
            <!-- Page Header -->
            <div class="mb-8">
                <h2 class="text-headline-lg font-headline-lg text-on-surface">My Registrations</h2>
                <p class="text-body-md text-outline">View and manage your event registrations.</p>
            </div>
            
            <?php if($message): ?>
                <div class="mb-4 p-3 bg-green-100 text-green-700 rounded border border-green-200 text-sm"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="mb-4 p-3 bg-red-100 text-red-700 rounded border border-red-200 text-sm"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="bg-surface border border-outline-variant rounded-xl overflow-hidden custom-shadow">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-surface-container-low">
                                <th class="px-6 py-4 text-label-md font-label-md text-on-surface-variant uppercase tracking-wider">Event Name</th>
                                <th class="px-6 py-4 text-label-md font-label-md text-on-surface-variant uppercase tracking-wider">Date &amp; Time</th>
                                <th class="px-6 py-4 text-label-md font-label-md text-on-surface-variant uppercase tracking-wider">Location</th>
                                <th class="px-6 py-4 text-label-md font-label-md text-on-surface-variant uppercase tracking-wider">Status</th>
                                <th class="px-6 py-4 text-label-md font-label-md text-on-surface-variant uppercase tracking-wider text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant">
                            <?php if(mysqli_num_rows($registrations) > 0): ?>
                                <?php while($reg = mysqli_fetch_assoc($registrations)): 
                                    $canCancel = ($reg['registrationStatus'] == 'Registered' && strtotime($reg['registrationDeadline']) > time());
                                    ?>
                                    <tr class="table-row-hover">
                                        <td class="px-6 py-6">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded bg-tertiary-container flex items-center justify-center text-on-primary-container">
                                                    <span class="material-symbols-outlined">event</span>
                                                </div>
                                                <span class="text-body-md font-bold"><?php echo htmlspecialchars($reg['eventName']); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-6">
                                            <div class="text-body-md"><?php echo date('M d, Y', strtotime($reg['eventDate'])); ?></div>
                                            <div class="text-body-sm text-outline"><?php echo date('h:i A', strtotime($reg['eventTime'])); ?></div>
                                        </td>
                                        <td class="px-6 py-6 text-body-md"><?php echo htmlspecialchars($reg['venueLocation']); ?></td>
                                        <td class="px-6 py-6">
                                            <?php if($reg['registrationStatus'] == 'Registered'): ?>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-label-md font-bold bg-green-100 text-green-700">
                                                    <span class="w-2 h-2 rounded-full bg-green-500"></span> Registered
                                                </span>
                                            <?php elseif($reg['registrationStatus'] == 'Waitlisted'): ?>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-label-md font-bold bg-yellow-100 text-yellow-700">
                                                    <span class="w-2 h-2 rounded-full bg-yellow-500"></span> Waitlisted (Pos <?php echo $reg['waitlistPosition']; ?>)
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-label-md font-bold bg-gray-100 text-gray-600">
                                                    Cancelled
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-6 text-right">
                                            <?php if($canCancel): ?>
                                                <a href="my_registrations.php?cancel=1&regID=<?php echo $reg['registrationID']; ?>" 
                                                   class="bg-error-container text-error font-bold px-5 py-2 rounded-lg text-body-sm hover:bg-red-600 hover:text-white transition-all"
                                                   onclick="return confirm('Are you sure you want to cancel your registration?')">
                                                    Cancel
                                                </a>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-sm">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-outline">
                                        You have not registered for any events yet.
                                        <a href="event_registration.php" class="text-primary hover:underline">View upcoming events</a>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>