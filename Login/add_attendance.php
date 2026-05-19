<?php
require_once "config.php";
require_once "auth.php";

// Only committee/admin allowed
if($_SESSION['position'] != 'Committee' && $_SESSION['position'] != 'Admin'){
    header("location: dashboard.php");
    exit;
}

// Get all events for dropdown
$events = [];
$res = mysqli_query($link, "SELECT eventID, eventName FROM event ORDER BY eventDate DESC");
while($row = mysqli_fetch_assoc($res)) $events[] = $row;

$msg = '';
$error = '';

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $eventID = $_POST['eventID'] ?? '';
    $studentID = trim($_POST['studentID'] ?? '');
    $attendanceStatus = $_POST['attendanceStatus'] ?? '';
    $volunteer = isset($_POST['volunteer']) ? 1 : 0;
    
    if(empty($eventID) || empty($studentID) || empty($attendanceStatus)){
        $error = "All fields are required.";
    } else {
        // Find registration for this event and student
        $regQuery = "SELECT registrationID FROM event_registration WHERE eventID = ? AND studentID = ? AND registrationStatus = 'Registered'";
        $stmt = mysqli_prepare($link, $regQuery);
        mysqli_stmt_bind_param($stmt, "ss", $eventID, $studentID);
        mysqli_stmt_execute($stmt);
        $regResult = mysqli_stmt_get_result($stmt);
        $reg = mysqli_fetch_assoc($regResult);
        mysqli_stmt_close($stmt);
        
        if(!$reg){
            $error = "Student is not registered for this event.";
        } else {
            $registrationID = $reg['registrationID'];
            
            // Check if attendance already recorded
            $check = mysqli_query($link, "SELECT attendanceID FROM attendance WHERE registrationID = '$registrationID'");
            if(mysqli_num_rows($check) > 0){
                $error = "Attendance already recorded for this student.";
            } else {
                // Calculate points
                $points = 0;
                if($attendanceStatus == 'On time') $points = 10;
                elseif($attendanceStatus == 'Late') $points = 5;
                elseif($attendanceStatus == 'Absent') $points = -10;
                if($volunteer) $points += 5;
                
                $attendanceID = 'ATT' . uniqid();
                $insert = "INSERT INTO attendance (attendanceID, registrationID, eventID, studentID, attendanceStatus, volunteer, points, checkInTime) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
                $stmt = mysqli_prepare($link, $insert);
                mysqli_stmt_bind_param($stmt, "sssssii", $attendanceID, $registrationID, $eventID, $studentID, $attendanceStatus, $volunteer, $points);
                if(mysqli_stmt_execute($stmt)){
                    $msg = "Attendance recorded successfully.";
                    // Update student's total points
                    mysqli_query($link, "UPDATE student s SET totalPoints = (SELECT SUM(points) FROM attendance a JOIN event_registration er ON a.registrationID = er.registrationID WHERE er.studentID = s.studentID) WHERE s.studentID = '$studentID'");
                } else {
                    $error = "Failed to record attendance.";
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Record Attendance</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <style>body{font-family:'Manrope',sans-serif;background:#f8fafc;}</style>
</head>
<body class="p-8">
<div class="max-w-md mx-auto bg-white rounded shadow p-6">
    <h1 class="text-xl font-bold mb-4">Record Attendance</h1>
    <?php if($msg): ?><div class="mb-4 p-2 bg-green-100 text-green-700 rounded"><?php echo $msg; ?></div><?php endif; ?>
    <?php if($error): ?><div class="mb-4 p-2 bg-red-100 text-red-700 rounded"><?php echo $error; ?></div><?php endif; ?>
    <form method="post">
        <div class="mb-3">
            <label class="block text-sm font-semibold">Select Event</label>
            <select name="eventID" class="w-full border rounded p-2" required>
                <option value="">-- Choose event --</option>
                <?php foreach($events as $e): ?>
                    <option value="<?php echo $e['eventID']; ?>"><?php echo htmlspecialchars($e['eventName']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="block text-sm font-semibold">Student ID</label>
            <input type="text" name="studentID" class="w-full border rounded p-2" required placeholder="e.g., CB21045">
        </div>
        <div class="mb-3">
            <label class="block text-sm font-semibold">Attendance Status</label>
            <select name="attendanceStatus" class="w-full border rounded p-2" required>
                <option value="On time">On time (+10 pts)</option>
                <option value="Late">Late (+5 pts)</option>
                <option value="Absent">Absent (-10 pts)</option>
            </select>
        </div>
        <div class="mb-4">
            <label class="inline-flex items-center">
                <input type="checkbox" name="volunteer" value="1"> <span class="ml-2 text-sm">Volunteer (+5 pts)</span>
            </label>
        </div>
        <button type="submit" class="bg-primary text-white px-4 py-2 rounded">Add Attendance</button>
        <a href="attendance_management.php" class="ml-2 text-gray-600">Back to Management</a>
    </form>
</div>
</body>
</html>