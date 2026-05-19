<?php
require_once "config.php";
require_once "auth.php";

if($_SESSION['position'] != 'Committee' && $_SESSION['position'] != 'Admin'){
    header("location: dashboard.php");
    exit;
}

$committeeID = 0;
$clubID = '';
if($_SESSION['position'] == 'Committee'){
    $stmt = mysqli_prepare($link, "SELECT committeeID, clubID FROM club_committee WHERE userID = ?");
    mysqli_stmt_bind_param($stmt, "s", $_SESSION['userID']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $committeeID, $clubID);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    if(!$committeeID){
        die("You are not assigned to any club.");
    }
} else {
    // Admin: need to select club (you can add a dropdown, but for simplicity use first club)
    $clubRes = mysqli_query($link, "SELECT clubID FROM club LIMIT 1");
    $clubRow = mysqli_fetch_assoc($clubRes);
    $clubID = $clubRow['clubID'];
    $committeeID = 1; // placeholder, admin must have a committee ID? Better to allow admin to choose committee later.
}

$error = '';
$success = '';

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $eventID = 'EVT' . time() . rand(10,99);
    $eventName = trim($_POST['event_name']);
    $eventDesc = trim($_POST['description']);
    $eventDate = $_POST['event_date'];
    $eventTime = $_POST['event_time'];
    $venue = trim($_POST['venue_location']);
    $maxPart = (int)$_POST['max_participants'];
    $regDeadline = $_POST['registration_deadline'];
    
    // Validation
    $errors = [];
    if(empty($eventName)) $errors[] = "Event name is required.";
    if(empty($eventDate)) $errors[] = "Event date is required.";
    if(empty($eventTime)) $errors[] = "Event time is required.";
    if(empty($venue)) $errors[] = "Venue location is required.";
    if($maxPart <= 0) $errors[] = "Max participants must be at least 1.";
    if(empty($regDeadline)) $errors[] = "Registration deadline is required.";
    if(strtotime($eventDate) < strtotime(date('Y-m-d'))) $errors[] = "Event date cannot be in the past.";
    
    $poster_data = NULL;
    $poster_type = NULL;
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
        $sql = "INSERT INTO event (eventID, clubID, committeeID, eventName, eventDescription, eventDate, eventTime, venueLocation, maxParticipants, registrationDeadline, eventStatus, poster_data, poster_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Open', ?, ?)";
        if($stmt = mysqli_prepare($link, $sql)){
            mysqli_stmt_bind_param($stmt, "ssisssssisss", $eventID, $clubID, $committeeID, $eventName, $eventDesc, $eventDate, $eventTime, $venue, $maxPart, $regDeadline, $poster_data, $poster_type);
            if(mysqli_stmt_execute($stmt)){
                header("Location: myevent.php?msg=created");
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
    <title>Create Event</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <style>body { font-family: 'Manrope', sans-serif; }</style>
</head>
<body class="bg-gray-100 p-8">
<div class="max-w-2xl mx-auto bg-white rounded-xl shadow-md p-8">
    <h1 class="text-2xl font-bold mb-6">Create New Event</h1>
    <?php if(!empty($error)): ?><div class="mb-4 p-3 bg-red-100 text-red-700 rounded border border-red-200 text-sm"><?php echo $error; ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <div class="mb-4"><label class="block font-semibold mb-1">Event Name *</label><input type="text" name="event_name" class="w-full border rounded px-3 py-2" required></div>
        <div class="mb-4"><label class="block font-semibold mb-1">Description</label><textarea name="description" class="w-full border rounded px-3 py-2" rows="4"></textarea></div>
        <div class="grid grid-cols-2 gap-4 mb-4"><div><label class="block font-semibold mb-1">Event Date *</label><input type="date" name="event_date" class="w-full border rounded px-3 py-2" required></div><div><label class="block font-semibold mb-1">Event Time *</label><input type="time" name="event_time" class="w-full border rounded px-3 py-2" required></div></div>
        <div class="mb-4"><label class="block font-semibold mb-1">Venue Location *</label><input type="text" name="venue_location" class="w-full border rounded px-3 py-2" required></div>
        <div class="grid grid-cols-2 gap-4 mb-4"><div><label class="block font-semibold mb-1">Max Participants *</label><input type="number" name="max_participants" min="1" class="w-full border rounded px-3 py-2" required></div><div><label class="block font-semibold mb-1">Registration Deadline *</label><input type="datetime-local" name="registration_deadline" class="w-full border rounded px-3 py-2" required></div></div>
        <div class="mb-4"><label class="block font-semibold mb-1">Poster (image)</label><input type="file" name="poster" accept="image/*" class="w-full border rounded px-3 py-2"></div>
        <div class="flex gap-4"><button type="submit" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">Create Event</button><a href="myevent.php" class="bg-gray-300 px-4 py-2 rounded hover:bg-gray-400">Cancel</a></div>
    </form>
</div>
</body>
</html>