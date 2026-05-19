<?php
require_once "config.php";
require_once "auth.php";

// Only committee or admin can delete attendance records
if($_SESSION['position'] != 'Committee' && $_SESSION['position'] != 'Admin'){
    header("location: dashboard.php");
    exit;
}

if(!isset($_GET['id']) || empty($_GET['id'])){
    die("Invalid attendance ID.");
}

$attendanceID = trim($_GET['id']);

// Get registrationID and studentID before deletion (to update points)
$query = "SELECT registrationID, studentID FROM attendance WHERE attendanceID = ?";
$stmt = mysqli_prepare($link, $query);
mysqli_stmt_bind_param($stmt, "s", $attendanceID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$att = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if(!$att){
    die("Attendance record not found.");
}

$registrationID = $att['registrationID'];
$studentID = $att['studentID'];

// Delete the attendance record
$delete = "DELETE FROM attendance WHERE attendanceID = ?";
$stmt = mysqli_prepare($link, $delete);
mysqli_stmt_bind_param($stmt, "s", $attendanceID);
$success = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if($success){
    // Recalculate student's total points
    $updatePoints = "UPDATE student s 
                     SET totalPoints = COALESCE((
                         SELECT SUM(a.points) 
                         FROM attendance a 
                         JOIN event_registration er ON a.registrationID = er.registrationID 
                         WHERE er.studentID = s.studentID
                     ), 0) 
                     WHERE s.studentID = ?";
    $stmt = mysqli_prepare($link, $updatePoints);
    mysqli_stmt_bind_param($stmt, "s", $studentID);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    header("Location: attendance_management.php?msg=deleted");
    exit;
} else {
    echo "Delete failed: " . mysqli_error($link);
}
?>