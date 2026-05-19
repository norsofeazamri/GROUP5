<?php
require_once "config.php";
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}
$student_id = $fullname = $email = $phone = $programme = $password = $confirm_password = $role = "";
$student_id_err = $fullname_err = $email_err = $phone_err = $programme_err = $password_err = $confirm_password_err = $role_err = $general_err = "";
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(empty(trim($_POST["student_id"]))){
        $student_id_err = "Student ID is required.";
    } else {
        $student_id = trim($_POST["student_id"]);
        $check_sql = "SELECT userID FROM user WHERE userID = ?";
        if($check_stmt = mysqli_prepare($link, $check_sql)){
            mysqli_stmt_bind_param($check_stmt, "s", $student_id);
            mysqli_stmt_execute($check_stmt);
            mysqli_stmt_store_result($check_stmt);
            if(mysqli_stmt_num_rows($check_stmt) > 0){
                $student_id_err = "This Student ID is already registered.";
            }
            mysqli_stmt_close($check_stmt);
        }
    }
    if(empty(trim($_POST["fullname"]))){
        $fullname_err = "Full name is required.";
    } else {
        $fullname = trim($_POST["fullname"]);
    }
    if(empty(trim($_POST["email"]))){
        $email_err = "Email is required.";
    } else {
        $email = trim($_POST["email"]);
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            $email_err = "Invalid email format.";
        } else {
            $check_email_sql = "SELECT email FROM user WHERE email = ?";
            if($check_email_stmt = mysqli_prepare($link, $check_email_sql)){
                mysqli_stmt_bind_param($check_email_stmt, "s", $email);
                mysqli_stmt_execute($check_email_stmt);
                mysqli_stmt_store_result($check_email_stmt);
                if(mysqli_stmt_num_rows($check_email_stmt) > 0){
                    $email_err = "Email already exists.";
                }
                mysqli_stmt_close($check_email_stmt);
            }
        }
    }
    if(empty(trim($_POST["phone"]))){
        $phone_err = "Phone number is required.";
    } else {
        $phone = trim($_POST["phone"]);
    }
    if(empty(trim($_POST["programme"]))){
        $programme_err = "Programme is required.";
    } else {
        $programme = trim($_POST["programme"]);
    }
    if(empty(trim($_POST["password"]))){
        $password_err = "Password is required.";
    } elseif(strlen(trim($_POST["password"])) < 6){
        $password_err = "Password must have at least 6 characters.";
    } else {
        $password = trim($_POST["password"]);
    }
    if(empty(trim($_POST["confirm_password"]))){
        $confirm_password_err = "Please confirm password.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if(empty($password_err) && ($password != $confirm_password)){
            $confirm_password_err = "Passwords do not match.";
        }
    }
    if(empty($_POST["role"])){
        $role_err = "Please select a role.";
    } else {
        $role = trim($_POST["role"]);
        if($role == "member") $db_role = "Student";
        elseif($role == "committee") $db_role = "Committee";
        elseif($role == "admin") $db_role = "Admin";
        else $db_role = "Student";
    }
    if(empty($student_id_err) && empty($fullname_err) && empty($email_err) && empty($phone_err) && empty($programme_err) && empty($password_err) && empty($confirm_password_err) && empty($role_err)){
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $status = "Active";
        mysqli_begin_transaction($link);
        try {
            $insert_user_sql = "INSERT INTO user (userID, username, email, password, phoneNumber, position, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
            if($insert_user_stmt = mysqli_prepare($link, $insert_user_sql)){
                mysqli_stmt_bind_param($insert_user_stmt, "sssssss", $student_id, $fullname, $email, $hashed_password, $phone, $db_role, $status);
                mysqli_stmt_execute($insert_user_stmt);
                mysqli_stmt_close($insert_user_stmt);
            } else {
                throw new Exception("User insert failed.");
            }
            $insert_student_sql = "INSERT INTO student (userID, studentName, studentEmail, phoneNumber, program, yearOfStudy, totalPoints, recognition) VALUES (?, ?, ?, ?, ?, 1, 0, NULL)";
            if($insert_student_stmt = mysqli_prepare($link, $insert_student_sql)){
                mysqli_stmt_bind_param($insert_student_stmt, "sssss", $student_id, $fullname, $email, $phone, $programme);
                mysqli_stmt_execute($insert_student_stmt);
                mysqli_stmt_close($insert_student_stmt);
            } else {
                throw new Exception("Student insert failed.");
            }
            mysqli_commit($link);
            $general_err = '<div class="bg-green-100 text-green-800 p-3 rounded mb-4">User registered successfully!</div>';
            $student_id = $fullname = $email = $phone = $programme = $password = $confirm_password = $role = "";
        } catch (Exception $e) {
            mysqli_rollback($link);
            $general_err = '<div class="bg-red-100 text-red-700 p-3 rounded mb-4">Registration failed: ' . $e->getMessage() . '</div>';
        }
    } else {
        $general_err = '<div class="bg-red-100 text-red-700 p-3 rounded mb-4">Please fix the errors below.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>User Registration - FK Management</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet"/>
<script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['Manrope', 'sans-serif'] },
          colors: { primary: '#2563eb', surface: { DEFAULT: '#faf8ff', dim: '#d9d9e5', bright: '#faf8ff', container: { lowest: '#ffffff', low: '#f3f3fe' } } },
          borderRadius: { none: '0', sm: '0.125rem', DEFAULT: '4px', md: '0.375rem', lg: '0.5rem', full: '9999px' }
        }
      }
    }
  </script>
<style>
    ::-webkit-scrollbar { width: 6px; }
    ::-webkit-scrollbar-track { background: #f1f1f1; }
    ::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 10px; }
    ::-webkit-scrollbar-thumb:hover { background: #9ca3af; }
    body { background-color: #faf8ff; color: #1f2937; }
    .sidebar-active { background-color: #eff6ff; color: #2563eb; border-right: 4px solid #2563eb; }
    .error-border { border-color: #dc2626; background-color: #fef2f2; }
    .error-text { color: #dc2626; font-size: 0.75rem; margin-top: 0.25rem; }
  </style>
</head>
<body class="font-sans antialiased">
<div class="flex min-h-screen">
<aside class="w-64 bg-white border-r border-gray-200 flex flex-col fixed h-full">
<div class="p-6 flex items-center gap-3">
<div class="w-10 h-10 bg-primary rounded flex items-center justify-center text-white">
<svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 14l9-5-9-5-9 5 9 5z"></path><path d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path><path d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg>
</div>
<h1 class="text-sm font-bold leading-tight">FK Student Club &amp; Event Management</h1>
</div>
<nav class="flex-1 px-2 space-y-1 mt-4">
<a class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded transition-colors" href="myevent.php"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg><span class="text-sm font-medium">Dashboard</span></a>
<a class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded transition-colors" href="login_profile_manage.php"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg><span class="text-sm font-medium">Profile</span></a>
<a class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded transition-colors" href="myevent.php"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg><span class="text-sm font-medium">My Events</span></a>
<div class="pt-4 pb-2 px-4"><span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">User Profiles</span></div>
<a class="flex items-center gap-3 px-4 py-3 sidebar-active transition-colors" href="user_register.php"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg><span class="text-sm font-semibold">User Registration</span></a>
<a class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded transition-colors" href="#"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg><span class="text-sm font-medium">Membership</span></a>
<a class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded transition-colors" href="#"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg><span class="text-sm font-medium">Merit</span></a>
<a class="flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 rounded transition-colors" href="#"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg><span class="text-sm font-medium">History</span></a>
</nav>
<div class="p-4 mt-auto border-t border-gray-100">
<a href="logout.php" class="flex items-center gap-3 px-4 py-3 text-red-500 hover:bg-red-50 w-full rounded transition-colors"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path></svg><span class="text-sm font-medium">Logout</span></a>
</div>
</aside>
<main class="flex-1 ml-64 flex flex-col">
<header class="h-16 bg-white border-b border-gray-200 px-8 flex items-center justify-between sticky top-0 z-10">
<div></div>
<div class="flex items-center gap-6">
<div class="text-right"><p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider"><?php echo htmlspecialchars($_SESSION['position'] ?? 'Committee'); ?></p><p class="text-sm font-bold text-primary"><?php echo htmlspecialchars($_SESSION['username'] ?? 'Technical Committee'); ?></p></div>
<a href="login_profile_manage.php" class="flex items-center gap-2 bg-blue-50 text-primary px-4 py-2 rounded font-semibold text-sm hover:bg-blue-100"><svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"></path></svg> Profile</a>
</div>
</header>
<div class="p-8 max-w-6xl w-full mx-auto">
<div class="flex items-center justify-between mb-8">
<div><h2 class="text-2xl font-extrabold text-gray-900 tracking-tight">User Registration</h2><p class="text-gray-500 text-sm mt-1">Register a new user account within the system</p></div>
<div class="flex gap-3"><button class="px-6 py-2 border border-gray-300 text-gray-700 rounded font-semibold text-sm hover:bg-gray-50" form="registration-form" type="reset">Reset</button><button class="px-6 py-2 bg-primary text-white rounded font-semibold text-sm hover:bg-blue-700 shadow-sm" form="registration-form" type="submit">Register</button></div>
</div>
<div class="bg-white rounded-lg border border-gray-200 shadow-sm p-8">
<?php if(!empty($general_err)) echo $general_err; ?>
<form class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6" id="registration-form" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
<div class="space-y-1.5"><label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block" for="student_id">Student ID</label><input class="w-full border-gray-200 rounded p-2.5 text-sm focus:ring-primary focus:border-primary <?php echo (!empty($student_id_err)) ? 'error-border' : ''; ?>" id="student_id" name="student_id" placeholder="e.g. CB21045" value="<?php echo htmlspecialchars($student_id); ?>"/><?php if(!empty($student_id_err)) echo '<div class="error-text">' . $student_id_err . '</div>'; ?></div>
<div class="space-y-1.5"><label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block" for="phone">Phone Number</label><input class="w-full border-gray-200 rounded p-2.5 text-sm focus:ring-primary focus:border-primary <?php echo (!empty($phone_err)) ? 'error-border' : ''; ?>" id="phone" name="phone" placeholder="+60 12-345 6789" value="<?php echo htmlspecialchars($phone); ?>"/><?php if(!empty($phone_err)) echo '<div class="error-text">' . $phone_err . '</div>'; ?></div>
<div class="space-y-1.5"><label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block" for="fullname">Full Name</label><input class="w-full border-gray-200 rounded p-2.5 text-sm focus:ring-primary focus:border-primary <?php echo (!empty($fullname_err)) ? 'error-border' : ''; ?>" id="fullname" name="fullname" placeholder="Enter full name" value="<?php echo htmlspecialchars($fullname); ?>"/><?php if(!empty($fullname_err)) echo '<div class="error-text">' . $fullname_err . '</div>'; ?></div>
<div class="space-y-1.5"><label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block" for="programme">Programme</label><input class="w-full border-gray-200 rounded p-2.5 text-sm focus:ring-primary focus:border-primary <?php echo (!empty($programme_err)) ? 'error-border' : ''; ?>" id="programme" name="programme" placeholder="e.g. Bachelor of Computer Science" value="<?php echo htmlspecialchars($programme); ?>"/><?php if(!empty($programme_err)) echo '<div class="error-text">' . $programme_err . '</div>'; ?></div>
<div class="space-y-1.5"><label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block" for="email">Email Address</label><input class="w-full border-gray-200 rounded p-2.5 text-sm focus:ring-primary focus:border-primary <?php echo (!empty($email_err)) ? 'error-border' : ''; ?>" id="email" name="email" placeholder="example@student.edu.my" value="<?php echo htmlspecialchars($email); ?>"/><?php if(!empty($email_err)) echo '<div class="error-text">' . $email_err . '</div>'; ?></div>
<div class="space-y-1.5"><label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block" for="password">Password</label><input class="w-full border-gray-200 rounded p-2.5 text-sm focus:ring-primary focus:border-primary <?php echo (!empty($password_err)) ? 'error-border' : ''; ?>" id="password" name="password" placeholder="••••••••" type="password"/><?php if(!empty($password_err)) echo '<div class="error-text">' . $password_err . '</div>'; ?></div>
<div class="space-y-1.5"><label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block" for="role">Role</label><select class="w-full border-gray-200 rounded p-2.5 text-sm focus:ring-primary focus:border-primary bg-white <?php echo (!empty($role_err)) ? 'error-border' : ''; ?>" id="role" name="role"><option disabled selected value="">Select user role</option><option value="member" <?php if($role == "member") echo 'selected'; ?>>Ordinary Member</option><option value="committee" <?php if($role == "committee") echo 'selected'; ?>>Committee Member</option><option value="admin" <?php if($role == "admin") echo 'selected'; ?>>System Admin</option></select><?php if(!empty($role_err)) echo '<div class="error-text">' . $role_err . '</div>'; ?></div>
<div class="space-y-1.5"><label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block" for="confirm_password">Confirm Password</label><input class="w-full border-gray-200 rounded p-2.5 text-sm focus:ring-primary focus:border-primary <?php echo (!empty($confirm_password_err)) ? 'error-border' : ''; ?>" id="confirm_password" name="confirm_password" placeholder="••••••••" type="password"/><?php if(!empty($confirm_password_err)) echo '<div class="error-text">' . $confirm_password_err . '</div>'; ?></div>
<div class="md:col-span-2 pt-6 flex justify-end"><button class="w-full md:w-auto px-10 py-3 bg-primary text-white rounded font-bold text-sm hover:bg-blue-700 shadow-md transform active:scale-95 transition-all" type="submit">Register Account</button></div>
</form>
</div>
<div class="mt-8 text-center"><p class="text-xs text-gray-400">© 2024 FK Student Club &amp; Event Management. All rights reserved. <br/> Ensuring administrative precision in every registration.</p></div>
</div>
</main>
</div>
</body>
</html>