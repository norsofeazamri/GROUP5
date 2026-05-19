<?php
require_once "config.php";
require_once "auth.php";

// Only committee or admin can edit attendance
if($_SESSION['position'] != 'Committee' && $_SESSION['position'] != 'Admin'){
    header("location: dashboard.php");
    exit;
}

if(!isset($_GET['id']) || empty($_GET['id'])){
    die("Invalid attendance ID.");
}

$attendanceID = trim($_GET['id']);

// Fetch existing attendance record
$query = "SELECT a.attendanceID, a.registrationID, a.eventID, a.studentID, a.attendanceStatus, a.volunteer, a.points,
                 s.studentName, e.eventName
          FROM attendance a
          JOIN event_registration er ON a.registrationID = er.registrationID
          JOIN student s ON a.studentID = s.studentID
          JOIN event e ON a.eventID = e.eventID
          WHERE a.attendanceID = ?";
$stmt = mysqli_prepare($link, $query);
mysqli_stmt_bind_param($stmt, "s", $attendanceID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$attendance = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if(!$attendance){
    die("Attendance record not found.");
}

$msg = '';
$error = '';

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $attendanceStatus = $_POST['attendanceStatus'];
    $volunteer = isset($_POST['volunteer']) ? 1 : 0;
    
    // Calculate points
    $points = 0;
    if($attendanceStatus == 'On time') $points = 10;
    elseif($attendanceStatus == 'Late') $points = 5;
    elseif($attendanceStatus == 'Absent') $points = -10;
    if($volunteer) $points += 5;
    
    $update = "UPDATE attendance SET attendanceStatus = ?, volunteer = ?, points = ?, checkInTime = NOW() WHERE attendanceID = ?";
    $stmt = mysqli_prepare($link, $update);
    mysqli_stmt_bind_param($stmt, "siii", $attendanceStatus, $volunteer, $points, $attendanceID);
    if(mysqli_stmt_execute($stmt)){
        // Recalculate student's total points
        $updatePoints = "UPDATE student s 
                         SET totalPoints = COALESCE((
                             SELECT SUM(a.points) 
                             FROM attendance a 
                             JOIN event_registration er ON a.registrationID = er.registrationID 
                             WHERE er.studentID = s.studentID
                         ), 0) 
                         WHERE s.studentID = ?";
        $stmt2 = mysqli_prepare($link, $updatePoints);
        mysqli_stmt_bind_param($stmt2, "s", $attendance['studentID']);
        mysqli_stmt_execute($stmt2);
        mysqli_stmt_close($stmt2);
        
        $msg = "Attendance updated successfully.";
        // Refresh attendance data
        $attendance['attendanceStatus'] = $attendanceStatus;
        $attendance['volunteer'] = $volunteer;
        $attendance['points'] = $points;
    } else {
        $error = "Update failed: " . mysqli_error($link);
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Attendance - FK Student Club</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['Manrope'] }, colors: { primary: '#2563eb' } } } }</script>
    <style>body { font-family: 'Manrope', sans-serif; background: #f8fafc; }</style>
</head>
<body class="p-8">
<div class="max-w-md mx-auto bg-white rounded-lg shadow p-6">
    <h1 class="text-xl font-bold mb-4">Edit Attendance</h1>
    <p class="text-sm text-gray-600 mb-4">Event: <?php echo htmlspecialchars($attendance['eventName']); ?><br>Student: <?php echo htmlspecialchars($attendance['studentName']); ?></p>
    
    <?php if($msg): ?>
        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded border border-green-200 text-sm"><?php echo $msg; ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded border border-red-200 text-sm"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="mb-3">
            <label class="block text-sm font-semibold mb-1">Attendance Status</label>
            <select name="attendanceStatus" class="w-full border rounded p-2">
                <option value="On time" <?php if($attendance['attendanceStatus'] == 'On time') echo 'selected'; ?>>On time (+10 pts)</option>
                <option value="Late" <?php if($attendance['attendanceStatus'] == 'Late') echo 'selected'; ?>>Late (+5 pts)</option>
                <option value="Absent" <?php if($attendance['attendanceStatus'] == 'Absent') echo 'selected'; ?>>Absent (-10 pts)</option>
            </select>
        </div>
        <div class="mb-4">
            <label class="inline-flex items-center">
                <input type="checkbox" name="volunteer" value="1" <?php if($attendance['volunteer']) echo 'checked'; ?>> 
                <span class="ml-2 text-sm">Volunteer (+5 pts)</span>
            </label>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="bg-primary text-white px-4 py-2 rounded">Update Attendance</button>
            <a href="attendance_management.php" class="bg-gray-300 text-gray-700 px-4 py-2 rounded">Cancel</a>
        </div>
    </form>
</div>
</body>
</html>