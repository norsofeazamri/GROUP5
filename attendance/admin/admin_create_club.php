<?php
require_once "config.php";
require_once "auth.php";

// Only admin can create clubs
if($_SESSION['position'] != 'Admin'){
    header("location: dashboard.php");
    exit;
}

$msg = "";
$error = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $clubName = trim($_POST['club_name']);
    $description = trim($_POST['description']);
    $advisor = trim($_POST['advisor_name']);
    $email = trim($_POST['email']);
    $status = trim($_POST['club_status']);
    
    if(empty($clubName)){
        $error = "Club name is required.";
    } elseif(empty($advisor)){
        $error = "Advisor name is required.";
    } elseif(empty($email)){
        $error = "Email address is required.";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error = "Invalid email format.";
    } else {
        // Generate unique clubID (e.g., CLUB001)
        $prefix = "CLUB";
        $num = 1;
        $clubID = $prefix . str_pad($num, 3, "0", STR_PAD_LEFT);
        while(mysqli_num_rows(mysqli_query($link, "SELECT 1 FROM club WHERE clubID = '$clubID'")) > 0){
            $num++;
            $clubID = $prefix . str_pad($num, 3, "0", STR_PAD_LEFT);
        }
        
        $status_db = ($status == 'active') ? 'Active' : (($status == 'inactive') ? 'Inactive' : 'Pending');
        
        $sql = "INSERT INTO club (clubID, clubName, description, email, status, advisor) VALUES (?, ?, ?, ?, ?, ?)";
        if($stmt = mysqli_prepare($link, $sql)){
            mysqli_stmt_bind_param($stmt, "ssssss", $clubID, $clubName, $description, $email, $status_db, $advisor);
            if(mysqli_stmt_execute($stmt)){
                $msg = "Club created successfully! Club ID: " . $clubID;
                // Clear form? not necessary, but we can redirect after a short delay
                echo '<meta http-equiv="refresh" content="2;url=manage_clubs.php">';
            } else {
                $error = "Database error: " . mysqli_error($link);
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = "Failed to prepare statement.";
        }
    }
}
?>
<!DOCTYPE html>
<html class="h-full bg-[#faf8ff]" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>FK Management - Create Club</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
<script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary: '#2563eb',
            surface: '#faf8ff',
            'surface-container': '#ffffff',
          },
          fontFamily: {
            sans: ['Manrope', 'sans-serif'],
          },
          borderRadius: {
            'custom': '4px',
          }
        }
      }
    }
  </script>
<style>
    body { font-family: 'Manrope', sans-serif; }
    input, textarea, select, button { border-radius: 4px !important; }
    .sidebar-link-active { background-color: #f3f3fe; color: #2563eb; font-weight: 600; }
</style>
</head>
<body class="h-full">
<div class="flex h-full">
<aside class="w-64 bg-white border-r border-gray-200 flex flex-col shrink-0">
<div class="p-6 flex items-center space-x-3 border-b border-gray-100">
<div class="w-10 h-10 bg-primary rounded-custom flex items-center justify-center text-white font-bold text-xs">LOGO FK</div>
<div class="text-xs font-bold leading-tight">FK Student Club &amp;<br/>Event Management</div>
</div>
<nav class="flex-1 px-4 py-6 space-y-1">
<a class="flex items-center px-4 py-3 text-sm text-gray-600 hover:bg-gray-50 rounded-custom" href="dashboard.php">Dashboard</a>
<div class="space-y-1">
<button class="w-full flex items-center justify-between px-4 py-3 text-sm text-primary font-semibold bg-blue-50 rounded-custom">
<span>Clubs</span>
<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</button>
<div class="pl-8 space-y-1 mt-1">
<a class="block px-4 py-2 text-sm text-gray-600 hover:text-primary" href="manage_clubs.php">Manage Club</a>
<a class="block px-4 py-2 text-sm text-primary font-bold" href="create_club.php">Create Club</a>
</div>
</div>
<a class="flex items-center px-4 py-3 text-sm text-gray-600 hover:bg-gray-50 rounded-custom" href="#">Committee</a>
<a class="flex items-center px-4 py-3 text-sm text-gray-600 hover:bg-gray-50 rounded-custom" href="myevent.php">Events</a>
<a class="flex items-center px-4 py-3 text-sm text-gray-600 hover:bg-gray-50 rounded-custom" href="#">Attendance</a>
<a class="flex items-center px-4 py-3 text-sm text-gray-600 hover:bg-gray-50 rounded-custom" href="#">Reports</a>
</nav>
<div class="p-4 border-t border-gray-100">
<a href="logout.php" class="w-full flex items-center justify-center px-4 py-3 text-sm font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-custom transition-colors">
<svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
Logout
</a>
</div>
</aside>
<main class="flex-1 flex flex-col min-w-0 overflow-hidden">
<header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 shrink-0">
<h1 class="text-xl font-bold text-gray-800">Create Club</h1>
<div class="flex items-center space-x-6">
<div class="text-right">
<p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider"><?php echo htmlspecialchars($_SESSION['position'] ?? 'Admin'); ?></p>
<p class="text-sm font-semibold text-gray-700"><?php echo htmlspecialchars($_SESSION['username'] ?? 'John Doe'); ?></p>
</div>
<a href="login_profile_manage.php" class="flex items-center px-4 py-2 border border-gray-200 text-sm font-medium text-gray-600 hover:bg-gray-50 rounded-custom">
Profile
<svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</a>
</div>
</header>
<div class="flex-1 overflow-y-auto p-8">
<div class="max-w-3xl mx-auto bg-white rounded-custom shadow-sm border border-gray-200">
<div class="p-8">
<h2 class="text-lg font-bold text-gray-900 mb-6 border-b pb-4">Club Information</h2>
<?php if(!empty($msg)): ?>
<div class="mb-4 p-3 bg-green-100 text-green-700 rounded border border-green-200 text-sm"><?php echo $msg; ?></div>
<?php endif; ?>
<?php if(!empty($error)): ?>
<div class="mb-4 p-3 bg-red-100 text-red-700 rounded border border-red-200 text-sm"><?php echo $error; ?></div>
<?php endif; ?>
<form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="space-y-6">
<div class="space-y-1">
<label class="block text-sm font-semibold text-gray-700" for="club-name">Club Name</label>
<input class="w-full border-gray-300 focus:ring-primary focus:border-primary block w-full sm:text-sm" id="club-name" name="club_name" placeholder="e.g. Chess Club" type="text" required>
</div>
<div class="space-y-1">
<label class="block text-sm font-semibold text-gray-700" for="description">Description</label>
<textarea class="w-full border-gray-300 focus:ring-primary focus:border-primary block w-full sm:text-sm" id="description" name="description" placeholder="Enter a brief description of the club's activities and goals..." rows="4"></textarea>
</div>
<div class="space-y-1">
<label class="block text-sm font-semibold text-gray-700" for="advisor-name">Advisor Name</label>
<input class="w-full border-gray-300 focus:ring-primary focus:border-primary block w-full sm:text-sm" id="advisor-name" name="advisor_name" placeholder="Prof. Alexander Wright" type="text" required>
</div>
<div class="space-y-1">
<label class="block text-sm font-semibold text-gray-700" for="email">Email Address</label>
<input class="w-full border-gray-300 focus:ring-primary focus:border-primary block w-full sm:text-sm" id="email" name="email" placeholder="club@example.com" type="email" required>
</div>
<div class="space-y-1">
<label class="block text-sm font-semibold text-gray-700" for="club-status">Club Status</label>
<select class="w-full border-gray-300 focus:ring-primary focus:border-primary block w-full sm:text-sm" id="club-status" name="club_status">
<option value="active">Active</option>
<option value="pending">Pending</option>
<option value="inactive">Inactive</option>
</select>
</div>
<div class="flex items-center justify-center space-x-4 pt-6 border-t border-gray-100">
<button class="px-8 py-2.5 bg-primary text-white text-sm font-bold rounded-custom hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition-colors" type="submit">Save</button>
<a href="manage_clubs.php" class="px-8 py-2.5 bg-white border border-gray-300 text-gray-700 text-sm font-bold rounded-custom hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 transition-colors">Cancel</a>
</div>
</form>
</div>
</div>
</div>
</main>
</div>
</body>
</html>