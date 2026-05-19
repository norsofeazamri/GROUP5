<?php
require_once "config.php";
require_once "auth.php";

if($_SESSION['position'] != 'Committee' && $_SESSION['position'] != 'Admin'){
    header("location: dashboard.php");
    exit;
}

$eventID = isset($_GET['id']) ? trim($_GET['id']) : '';
if(empty($eventID)){
    header("location: myevent.php");
    exit;
}

// Check number of registrations
$regCount = 0;
$regStmt = mysqli_prepare($link, "SELECT COUNT(*) FROM event_registration WHERE eventID = ? AND registrationStatus = 'Registered'");
mysqli_stmt_bind_param($regStmt, "s", $eventID);
mysqli_stmt_execute($regStmt);
mysqli_stmt_bind_result($regStmt, $regCount);
mysqli_stmt_fetch($regStmt);
mysqli_stmt_close($regStmt);

if($regCount > 0){
    echo "<!DOCTYPE html><html><head><title>Confirm Delete</title><script src='https://cdn.tailwindcss.com'></script></head><body class='p-8'>";
    echo "<div class='max-w-md mx-auto bg-white rounded-lg shadow-md p-6 text-center'>";
    echo "<h2 class='text-xl font-bold mb-4 text-red-600'>Warning</h2>";
    echo "<p class='mb-4'>This event has <strong>$regCount</strong> registered student(s). Deleting will remove all registrations permanently.</p>";
    echo "<p class='mb-6 text-sm text-gray-500'>Are you sure you want to continue?</p>";
    echo "<div class='flex justify-center gap-4'>";
    echo "<a href='delete_event.php?id=$eventID&confirm=yes' class='bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700'>Yes, Delete Anyway</a>";
    echo "<a href='myevent.php' class='bg-gray-300 px-4 py-2 rounded hover:bg-gray-400'>Cancel</a>";
    echo "</div></div></body></html>";
    exit;
}

if(isset($_GET['confirm']) && $_GET['confirm'] == 'yes'){
    // Delete registrations first (foreign key cascade will handle, but explicit is fine)
    mysqli_query($link, "DELETE FROM event_registration WHERE eventID = '$eventID'");
    // Delete event
    mysqli_query($link, "DELETE FROM event WHERE eventID = '$eventID'");
    header("Location: myevent.php?msg=deleted");
    exit;
} else {
    // No registrations, delete directly
    mysqli_query($link, "DELETE FROM event_registration WHERE eventID = '$eventID'");
    mysqli_query($link, "DELETE FROM event WHERE eventID = '$eventID'");
    header("Location: myevent.php?msg=deleted");
    exit;
}
?>