<?php
require_once "config.php";
require_once "auth.php";

$userID = $_SESSION['userID'];
$position = $_SESSION['position'];

$query = "SELECT u.userID, u.username, u.email, u.phoneNumber, u.position, u.status,
                 s.studentName, s.studentEmail, s.program, s.yearOfStudy, s.totalPoints, s.recognition
          FROM user u
          LEFT JOIN student s ON u.userID = s.userID
          WHERE u.userID = ?";
$stmt = mysqli_prepare($link, $query);
mysqli_stmt_bind_param($stmt, "s", $userID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$userData = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if(!$userData){
    die("User data not found.");
}

$clubMembership = "";
if($position == 'Student' || $position == 'Committee'){
    $clubQuery = "SELECT c.clubName FROM membership m JOIN club c ON m.clubID = c.clubID WHERE m.studentID = ? AND m.status = 'Active' LIMIT 1";
    $clubStmt = mysqli_prepare($link, $clubQuery);
    mysqli_stmt_bind_param($clubStmt, "s", $userID);
    mysqli_stmt_execute($clubStmt);
    mysqli_stmt_bind_result($clubStmt, $clubMembership);
    mysqli_stmt_fetch($clubStmt);
    mysqli_stmt_close($clubStmt);
    if(!$clubMembership) $clubMembership = "Not a member of any club";
} else {
    $clubMembership = "Administrator (no club membership)";
}

$displayName = $userData['studentName'] ?? $userData['username'];
$displayMatric = $userData['userID'];
$displayRole = $userData['position'];
$displayEmail = $userData['email'];
$displayPhone = $userData['phoneNumber'];
$displayProgram = $userData['program'] ?? "Not specified";
$displayStatus = $userData['status'];
$displayRoleDesc = "";
if($userData['position'] == 'Student') $displayRoleDesc = "Student Member";
elseif($userData['position'] == 'Committee') $displayRoleDesc = "Club Committee";
else $displayRoleDesc = "Administrator";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>User Profile - FK Student Club &amp; Event Management</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet"/>
<script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['Manrope', 'sans-serif'] },
          colors: { primary: '#2563eb', surface: '#faf8ff' }
        }
      }
    }
  </script>
</head>
<body class="bg-surface text-slate-800 font-sans min-h-screen flex flex-col">
<header class="h-16 border-b border-gray-200 bg-white flex items-center justify-between px-6 sticky top-0 z-50">
<div class="flex items-center gap-4">
<div class="w-10 h-10 bg-primary flex items-center justify-center rounded">
<svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 14l9-5-9-5-9 5 9 5z"></path><path d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path><path d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</div>
<h1 class="text-xl font-bold text-slate-700">FK Student Club &amp; Event Management</h1>
</div>
<div class="flex items-center gap-6">
<div class="text-right">
<p class="text-xs text-slate-500 uppercase tracking-wider font-semibold"><?php echo htmlspecialchars($displayRole); ?></p>
<p class="text-sm font-bold text-primary"><?php echo htmlspecialchars($displayName); ?></p>
</div>
<a href="login_profile_manage.php" class="flex items-center gap-2 bg-blue-50 text-primary border border-blue-100 px-4 py-2 rounded-md hover:bg-blue-100">
<svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path clip-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" fill-rule="evenodd"></path></svg>
<span class="font-semibold">Profile</span>
</a>
</div>
</header>
<div class="flex flex-1">
<aside class="w-64 border-r border-gray-200 bg-white flex flex-col justify-between py-6">
<nav class="space-y-1">
<a class="flex items-center gap-3 px-6 py-3 text-slate-500 hover:text-primary hover:bg-blue-50" href="myevent.php">
<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
<span class="font-medium">Dashboard</span>
</a>
<a class="flex items-center gap-3 px-6 py-3 text-primary bg-blue-50 border-r-4 border-primary" href="login_profile_manage.php">
<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
<span class="font-medium">Profile</span>
</a>
<a class="flex items-center gap-3 px-6 py-3 text-slate-500 hover:text-primary hover:bg-blue-50" href="myevent.php">
<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
<span class="font-medium">My Events</span>
</a>
<div class="px-6 py-2"><p class="text-[10px] font-bold text-slate-400 uppercase">User Profiles</p></div>
<a class="flex items-center gap-3 px-6 py-3 text-primary bg-blue-50 font-semibold" href="login_profile_manage.php">
<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
<span class="font-medium">View Profile</span>
</a>
<a class="flex items-center gap-3 px-6 py-3 text-slate-500 hover:text-primary hover:bg-blue-50" href="#"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg><span class="font-medium">Membership</span></a>
<a class="flex items-center gap-3 px-6 py-3 text-slate-500 hover:text-primary hover:bg-blue-50" href="#"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg><span class="font-medium">Merit</span></a>
<a class="flex items-center gap-3 px-6 py-3 text-slate-500 hover:text-primary hover:bg-blue-50" href="#"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg><span class="font-medium">History</span></a>
</nav>
<div class="px-6 border-t border-gray-100 pt-4">
<a href="logout.php" class="flex items-center gap-3 py-3 text-red-500 hover:bg-red-50 rounded px-2">
<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
<span class="font-medium">Logout</span>
</a>
</div>
</aside>
<main class="flex-1 p-8 overflow-y-auto">
<div class="max-w-6xl mx-auto">
<div class="flex items-center justify-between mb-8">
<h2 class="text-2xl font-extrabold text-slate-800">User Profile Details</h2>
<div class="flex gap-3">
<a href="edit_profile.php" class="px-6 py-2 bg-white border border-slate-200 text-slate-700 font-semibold rounded-md hover:bg-slate-50 shadow-sm flex items-center gap-2">
<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg> Edit
</a>
<a href="delete_account.php" class="px-6 py-2 bg-white border border-red-200 text-red-600 font-semibold rounded-md hover:bg-red-50 shadow-sm flex items-center gap-2" onclick="return confirm('Delete your account? This cannot be undone.');">
<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg> Delete
</a>
</div>
</div>
<div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
<div class="md:col-span-4 lg:col-span-3">
<div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm text-center">
<div class="w-32 h-32 bg-slate-100 rounded-full mx-auto mb-6 flex items-center justify-center border-4 border-slate-50 overflow-hidden">
<img class="w-full h-full object-cover" src="https://ui-avatars.com/api/?background=2563eb&color=fff&name=<?php echo urlencode($displayName); ?>" alt="Avatar">
</div>
<div class="space-y-1 mb-6">
<p class="text-xl font-bold text-slate-800"><?php echo htmlspecialchars($displayName); ?></p>
<p class="text-sm font-medium text-slate-500"><?php echo htmlspecialchars($displayMatric); ?></p>
<p class="text-xs font-semibold text-primary uppercase tracking-wider"><?php echo htmlspecialchars($displayRole); ?></p>
</div>
<a href="upload_profile_pic.php" class="w-full py-2.5 bg-white border border-slate-200 text-slate-700 font-semibold rounded-lg hover:border-primary hover:text-primary transition-all text-sm block text-center">Change Profile</a>
</div>
</div>
<div class="md:col-span-8 lg:col-span-9">
<div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
<div class="p-8">
<div class="grid grid-cols-1 gap-y-6 sm:grid-cols-2 sm:gap-x-8">
<div><span class="text-xs font-bold text-slate-400 uppercase">Student ID</span><div class="flex gap-2"><span class="text-slate-400">:</span><p class="font-medium text-slate-700"><?php echo htmlspecialchars($displayMatric); ?></p></div></div>
<div><span class="text-xs font-bold text-slate-400 uppercase">Full Name</span><div class="flex gap-2"><span class="text-slate-400">:</span><p class="font-medium text-slate-700"><?php echo htmlspecialchars($displayName); ?></p></div></div>
<div><span class="text-xs font-bold text-slate-400 uppercase">Email Address</span><div class="flex gap-2"><span class="text-slate-400">:</span><p class="font-medium text-slate-700"><?php echo htmlspecialchars($displayEmail); ?></p></div></div>
<div><span class="text-xs font-bold text-slate-400 uppercase">Phone Number</span><div class="flex gap-2"><span class="text-slate-400">:</span><p class="font-medium text-slate-700"><?php echo htmlspecialchars($displayPhone); ?></p></div></div>
<div><span class="text-xs font-bold text-slate-400 uppercase">Programme</span><div class="flex gap-2"><span class="text-slate-400">:</span><p class="font-medium text-slate-700"><?php echo htmlspecialchars($displayProgram); ?></p></div></div>
<div><span class="text-xs font-bold text-slate-400 uppercase">Role</span><div class="flex gap-2"><span class="text-slate-400">:</span><p class="font-medium text-slate-700"><?php echo htmlspecialchars($displayRoleDesc); ?></p></div></div>
<div><span class="text-xs font-bold text-slate-400 uppercase">Status</span><div class="flex gap-2 items-center"><span class="text-slate-400">:</span><span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo ($displayStatus == 'Active') ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>"><?php echo htmlspecialchars($displayStatus); ?></span></div></div>
<div><span class="text-xs font-bold text-slate-400 uppercase">Member of Club</span><div class="flex gap-2"><span class="text-slate-400">:</span><p class="font-medium text-slate-700"><?php echo htmlspecialchars($clubMembership); ?></p></div></div>
</div>
</div>
</div>
</div>
</div>
</div>
</main>
</div>
</body>
</html>