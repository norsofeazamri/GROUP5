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

// Fetch event
$stmt = mysqli_prepare($link, "SELECT * FROM event WHERE eventID = ?");
mysqli_stmt_bind_param($stmt, "s", $eventID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$event = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if(!$event){
    die("Event not found.");
}

// Security check for committee
if($_SESSION['position'] == 'Committee'){
    $clubStmt = mysqli_prepare($link, "SELECT clubID FROM club_committee WHERE userID = ?");
    mysqli_stmt_bind_param($clubStmt, "s", $_SESSION['userID']);
    mysqli_stmt_execute($clubStmt);
    mysqli_stmt_bind_result($clubStmt, $clubID);
    mysqli_stmt_fetch($clubStmt);
    mysqli_stmt_close($clubStmt);
    if($event['clubID'] != $clubID){
        die("You cannot edit events from other clubs.");
    }
}

$error = '';
$success = '';

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $eventName = trim($_POST['event_name']);
    $eventDesc = trim($_POST['description']);
    $eventDate = $_POST['event_date'];
    $eventTime = $_POST['event_time'];
    $venue = trim($_POST['venue_location']);
    $maxPart = (int)$_POST['max_participants'];
    $regDeadline = $_POST['registration_deadline'];
    $eventStatus = $_POST['event_status'];
    
    $errors = [];
    if(empty($eventName)) $errors[] = "Event name is required.";
    if(empty($eventDate)) $errors[] = "Event date is required.";
    if(empty($eventTime)) $errors[] = "Event time is required.";
    if(empty($venue)) $errors[] = "Venue location is required.";
    if($maxPart <= 0) $errors[] = "Max participants must be at least 1.";
    if(empty($regDeadline)) $errors[] = "Registration deadline is required.";
    
    $poster_data = $event['poster_data'];
    $poster_type = $event['poster_type'];
    if(isset($_FILES['poster']) && $_FILES['poster']['error'] == 0){
        $allowed = ['image/jpeg','image/png','image/jpg','image/gif'];
        if(in_array($_FILES['poster']['type'], $allowed)){
            $poster_data = addslashes(file_get_contents($_FILES['poster']['tmp_name']));
            $poster_type = mysqli_real_escape_string($link, $_FILES['poster']['type']);
        } else {
            $errors[] = "Invalid poster format. Only JPEG, PNG, GIF allowed.";
        }
    }
    
    if(empty($errors)){
        $update = "UPDATE event SET eventName=?, eventDescription=?, eventDate=?, eventTime=?, venueLocation=?, maxParticipants=?, registrationDeadline=?, eventStatus=?, poster_data=?, poster_type=? WHERE eventID=?";
        if($stmt = mysqli_prepare($link, $update)){
            mysqli_stmt_bind_param($stmt, "sssssissss", $eventName, $eventDesc, $eventDate, $eventTime, $venue, $maxPart, $regDeadline, $eventStatus, $poster_data, $poster_type, $eventID);
            if(mysqli_stmt_execute($stmt)){
                header("Location: myevent.php?msg=updated");
                exit;
            } else {
                $error = "Database error: " . mysqli_error($link);
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = "Failed to prepare statement.";
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Event</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <style>body { font-family: 'Manrope', sans-serif; }</style>
</head>
<body class="bg-gray-100 p-8">
<div class="max-w-2xl mx-auto bg-white rounded-xl shadow-md p-8">
    <h1 class="text-2xl font-bold mb-6">Edit Event</h1>
    <?php if(!empty($error)): ?><div class="mb-4 p-3 bg-red-100 text-red-700 rounded border border-red-200 text-sm"><?php echo $error; ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <div class="mb-4"><label class="block font-semibold mb-1">Event Name *</label><input type="text" name="event_name" value="<?php echo htmlspecialchars($event['eventName']); ?>" class="w-full border rounded px-3 py-2" required></div>
        <div class="mb-4"><label class="block font-semibold mb-1">Description</label><textarea name="description" class="w-full border rounded px-3 py-2" rows="4"><?php echo htmlspecialchars($event['eventDescription']); ?></textarea></div>
        <div class="grid grid-cols-2 gap-4 mb-4"><div><label class="block font-semibold mb-1">Event Date *</label><input type="date" name="event_date" value="<?php echo $event['eventDate']; ?>" class="w-full border rounded px-3 py-2" required></div><div><label class="block font-semibold mb-1">Event Time *</label><input type="time" name="event_time" value="<?php echo $event['eventTime']; ?>" class="w-full border rounded px-3 py-2" required></div></div>
        <div class="mb-4"><label class="block font-semibold mb-1">Venue Location *</label><input type="text" name="venue_location" value="<?php echo htmlspecialchars($event['venueLocation']); ?>" class="w-full border rounded px-3 py-2" required></div>
        <div class="grid grid-cols-2 gap-4 mb-4"><div><label class="block font-semibold mb-1">Max Participants *</label><input type="number" name="max_participants" min="1" value="<?php echo $event['maxParticipants']; ?>" class="w-full border rounded px-3 py-2" required></div><div><label class="block font-semibold mb-1">Registration Deadline *</label><input type="datetime-local" name="registration_deadline" value="<?php echo date('Y-m-d\TH:i', strtotime($event['registrationDeadline'])); ?>" class="w-full border rounded px-3 py-2" required></div></div>
        <div class="mb-4"><label class="block font-semibold mb-1">Event Status</label><select name="event_status" class="w-full border rounded px-3 py-2"><option value="Open" <?php if($event['eventStatus']=='Open') echo 'selected'; ?>>Open</option><option value="Closed" <?php if($event['eventStatus']=='Closed') echo 'selected'; ?>>Closed</option><option value="Cancelled" <?php if($event['eventStatus']=='Cancelled') echo 'selected'; ?>>Cancelled</option><option value="Completed" <?php if($event['eventStatus']=='Completed') echo 'selected'; ?>>Completed</option></select></div>
        <div class="mb-4"><label class="block font-semibold mb-1">New Poster (optional)</label><input type="file" name="poster" accept="image/*" class="w-full border rounded px-3 py-2"></div>
        <div class="flex gap-4"><button type="submit" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">Save Changes</button><a href="myevent.php" class="bg-gray-300 px-4 py-2 rounded hover:bg-gray-400">Cancel</a></div>
    </form>
</div>
</body>
</html>