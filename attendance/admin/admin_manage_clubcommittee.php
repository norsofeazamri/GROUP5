<?php
require_once "config.php";
require_once "auth.php";

if($_SESSION['position'] != 'Admin'){
    header("location: dashboard.php");
    exit;
}

$msg = "";
$error = "";

// Fetch clubs for dropdown
$clubs = [];
$clubRes = mysqli_query($link, "SELECT clubID, clubName FROM club ORDER BY clubName");
if($clubRes){
    while($row = mysqli_fetch_assoc($clubRes)){
        $clubs[] = $row;
    }
}

// Fetch students for dropdown (user with position 'Student' joined with student table)
$students = [];
$studentRes = mysqli_query($link, "SELECT u.userID, u.username, u.email, s.studentName FROM user u JOIN student s ON u.userID = s.userID WHERE u.position = 'Student' AND u.status = 'Active' ORDER BY s.studentName");
if($studentRes){
    while($row = mysqli_fetch_assoc($studentRes)){
        $students[] = $row;
    }
}

// Handle form submission
if($_SERVER["REQUEST_METHOD"] == "POST"){
    $clubID = trim($_POST['club_id']);
    $studentID = trim($_POST['student_id']);
    $position = trim($_POST['position']);
    $assignedDate = trim($_POST['assigned_date']);
    
    if(empty($clubID)){
        $error = "Please select a club.";
    } elseif(empty($studentID)){
        $error = "Please select a student.";
    } elseif(empty($position)){
        $error = "Please select a position.";
    } elseif(empty($assignedDate)){
        $error = "Please select assigned date.";
    } else {
        // Check if student already has a committee role in the same club
        $check = "SELECT committeeID FROM club_committee WHERE studentID = ? AND clubID = ?";
        if($stmt = mysqli_prepare($link, $check)){
            mysqli_stmt_bind_param($stmt, "ss", $studentID, $clubID);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if(mysqli_stmt_num_rows($stmt) > 0){
                $error = "This student is already a committee member of this club.";
            } else {
                // Insert into club_committee
                $userID = $studentID; // userID is same as studentID for students
                $insert = "INSERT INTO club_committee (userID, studentID, clubID, position, assignedDate) VALUES (?, ?, ?, ?, ?)";
                if($stmt2 = mysqli_prepare($link, $insert)){
                    mysqli_stmt_bind_param($stmt2, "sssss", $userID, $studentID, $clubID, $position, $assignedDate);
                    if(mysqli_stmt_execute($stmt2)){
                        $msg = "Committee member assigned successfully!";
                        // Optionally refresh page or clear form
                    } else {
                        $error = "Database error: " . mysqli_error($link);
                    }
                    mysqli_stmt_close($stmt2);
                } else {
                    $error = "Failed to prepare insert statement.";
                }
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Fetch recent assignments (limit 10)
$recentAssignments = [];
$recentSql = "SELECT cc.committeeID, cc.position, cc.assignedDate, 
                     s.studentName, s.userID as studentID, c.clubName 
              FROM club_committee cc
              JOIN student s ON cc.studentID = s.userID
              JOIN club c ON cc.clubID = c.clubID
              ORDER BY cc.assignedDate DESC LIMIT 10";
$recentRes = mysqli_query($link, $recentSql);
if($recentRes){
    while($row = mysqli_fetch_assoc($recentRes)){
        $recentAssignments[] = $row;
    }
}
?>
<!DOCTYPE html>
<html class="h-full bg-slate-50" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>FK Management - Manage Club Committee</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
<script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary: '#2563eb',
            'primary-dark': '#1d4ed8',
          },
          fontFamily: {
            sans: ['Manrope', 'sans-serif'],
          },
        },
      },
    }
  </script>
<style>
    body { font-family: 'Manrope', sans-serif; }
    .sidebar-scroll::-webkit-scrollbar { width: 4px; }
    .sidebar-scroll::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
</style>
</head>
<body class="h-full overflow-hidden">
<div class="flex h-full">
<aside class="w-64 bg-white border-r border-slate-200 flex flex-col shrink-0">
<div class="p-6 border-b border-slate-100 flex items-center space-x-3">
<div class="w-10 h-10 bg-primary rounded-lg flex items-center justify-center text-white font-bold text-xs">LOGO FK</div>
<div class="text-xs font-bold text-slate-800 leading-tight">FK Student Club &amp;<br/>Event Management</div>
</div>
<nav class="flex-1 overflow-y-auto p-4 space-y-1 sidebar-scroll">
<a class="flex items-center px-4 py-2.5 text-sm font-medium text-slate-600 rounded-lg hover:bg-slate-50" href="dashboard.php">Dashboard</a>
<div>
<button class="w-full flex items-center justify-between px-4 py-2.5 text-sm font-medium text-primary bg-blue-50 rounded-lg">
<span class="flex items-center">Clubs</span>
<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</button>
<div class="mt-1 ml-4 space-y-1">
<a class="block px-4 py-2 text-sm text-slate-600 hover:text-primary" href="manage_clubs.php">Manage Club</a>
<a class="block px-4 py-2 text-sm text-slate-600 hover:text-primary" href="create_club.php">Create Club</a>
<a class="block px-4 py-2 text-sm font-semibold text-primary border-l-2 border-primary pl-3" href="manage_committee.php">Manage Committee</a>
</div>
</div>
<a class="flex items-center px-4 py-2.5 text-sm font-medium text-slate-600 rounded-lg hover:bg-slate-50" href="#">Committee</a>
<a class="flex items-center px-4 py-2.5 text-sm font-medium text-slate-600 rounded-lg hover:bg-slate-50" href="myevent.php">Events</a>
<a class="flex items-center px-4 py-2.5 text-sm font-medium text-slate-600 rounded-lg hover:bg-slate-50" href="#">Attendance</a>
<a class="flex items-center px-4 py-2.5 text-sm font-medium text-slate-600 rounded-lg hover:bg-slate-50" href="#">Reports</a>
</nav>
<div class="p-4 border-t border-slate-100">
<a href="logout.php" class="w-full flex items-center justify-center space-x-2 px-4 py-2.5 text-sm font-medium text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-colors">
<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
<span>Logout</span>
</a>
</div>
</aside>
<main class="flex-1 flex flex-col min-w-0 overflow-hidden">
<header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-8 shrink-0">
<h1 class="text-xl font-bold text-slate-800">Manage Club Committee</h1>
<div class="flex items-center space-x-4">
<div class="text-right">
<p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider leading-none"><?php echo htmlspecialchars($_SESSION['position'] ?? 'Admin'); ?></p>
<p class="text-sm font-semibold text-slate-700"><?php echo htmlspecialchars($_SESSION['username'] ?? 'John Doe'); ?></p>
</div>
<a href="login_profile_manage.php" class="flex items-center space-x-2 px-4 py-2 border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors">
<span class="text-sm font-medium text-slate-700">Profile</span>
<svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</a>
</div>
</header>
<div class="flex-1 overflow-y-auto p-8">
<div class="max-w-3xl mx-auto">
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
<div class="p-6 border-b border-slate-100">
<h2 class="text-lg font-bold text-slate-800">Assign New Committee Member</h2>
<p class="text-sm text-slate-500 mt-1">Fill in the details below to appoint a student to a club position.</p>
</div>
<form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="p-8 space-y-6">
<?php if(!empty($msg)): ?>
<div class="mb-4 p-3 bg-green-100 text-green-700 rounded border border-green-200 text-sm"><?php echo $msg; ?></div>
<?php endif; ?>
<?php if(!empty($error)): ?>
<div class="mb-4 p-3 bg-red-100 text-red-700 rounded border border-red-200 text-sm"><?php echo $error; ?></div>
<?php endif; ?>
<div class="space-y-2">
<label class="block text-sm font-semibold text-slate-700" for="club_id">Club Name</label>
<select class="block w-full rounded-lg border-slate-200 text-slate-600 focus:border-primary focus:ring-primary sm:text-sm h-11" id="club_id" name="club_id" required>
<option value="">Select a club...</option>
<?php foreach($clubs as $club): ?>
<option value="<?php echo htmlspecialchars($club['clubID']); ?>"><?php echo htmlspecialchars($club['clubName']); ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="space-y-2">
<label class="block text-sm font-semibold text-slate-700" for="student_id">Select Student</label>
<select class="block w-full rounded-lg border-slate-200 text-slate-600 focus:border-primary focus:ring-primary sm:text-sm h-11" id="student_id" name="student_id" required>
<option value="">Select a student...</option>
<?php foreach($students as $student): ?>
<option value="<?php echo htmlspecialchars($student['userID']); ?>"><?php echo htmlspecialchars($student['studentName'] . ' (' . $student['userID'] . ')'); ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<div class="space-y-2">
<label class="block text-sm font-semibold text-slate-700" for="position">Position</label>
<select class="block w-full rounded-lg border-slate-200 text-slate-600 focus:border-primary focus:ring-primary sm:text-sm h-11" id="position" name="position" required>
<option value="">Select role...</option>
<option value="President">President</option>
<option value="Vice President">Vice President</option>
<option value="Secretary">Secretary</option>
<option value="Treasurer">Treasurer</option>
<option value="Committee Member">Committee Member</option>
</select>
</div>
<div class="space-y-2">
<label class="block text-sm font-semibold text-slate-700" for="assigned_date">Assigned Date</label>
<input class="block w-full rounded-lg border-slate-200 text-slate-600 focus:border-primary focus:ring-primary sm:text-sm h-11" id="assigned_date" name="assigned_date" type="date" value="<?php echo date('Y-m-d'); ?>" required/>
</div>
</div>
<div class="pt-6 border-t border-slate-100 flex items-center justify-center space-x-4">
<button class="px-8 py-3 bg-primary text-white font-bold rounded-lg hover:bg-primary-dark transition-all shadow-md shadow-blue-100 active:scale-95" type="submit">Assign Committee</button>
<button class="px-8 py-3 border border-slate-200 text-slate-600 font-bold rounded-lg hover:bg-slate-50 transition-all active:scale-95" type="reset">Cancel</button>
</div>
</form>
</div>
<div class="mt-8">
<h3 class="text-sm font-bold text-slate-700 mb-4 uppercase tracking-wider">Recent Assignments</h3>
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
<table class="min-w-full divide-y divide-slate-200">
<thead class="bg-slate-50">
<tr><th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase">Student</th><th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase">Club</th><th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase">Role</th><th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase">Date</th></tr>
</thead>
<tbody class="divide-y divide-slate-100">
<?php if(count($recentAssignments) > 0): ?>
<?php foreach($recentAssignments as $assignment): ?>
<tr>
<td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-700"><?php echo htmlspecialchars($assignment['studentName']); ?></td>
<td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600"><?php echo htmlspecialchars($assignment['clubName']); ?></td>
<td class="px-6 py-4 whitespace-nowrap"><span class="px-2 py-1 text-[10px] font-bold bg-green-100 text-green-700 rounded uppercase"><?php echo htmlspecialchars($assignment['position']); ?></span></td>
<td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500"><?php echo date('M d, Y', strtotime($assignment['assignedDate'])); ?></td>
</tr>
<?php endforeach; ?>
<?php else: ?>
<tr><td colspan="4" class="px-6 py-4 text-center text-slate-500">No committee assignments found.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
</div>
</div>
</main>
</div>
</body>
</html>