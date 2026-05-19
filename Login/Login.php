<?php
session_start();
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: myevent.php");
    exit;
}
require_once "config.php";
$username = $password = $role = "";
$login_err = "";
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(empty(trim($_POST["username"]))){
        $login_err = "Please enter username/email.";
    } elseif(empty(trim($_POST["password"]))){
        $login_err = "Please enter your password.";
    } elseif(empty(trim($_POST["role"]))){
        $login_err = "Please select your role.";
    } else {
        $username = trim($_POST["username"]);
        $password = trim($_POST["password"]);
        $role = trim($_POST["role"]);
        $roleMap = ['admin' => 'Admin', 'club_lead' => 'Committee', 'member' => 'Student'];
        $dbRole = isset($roleMap[$role]) ? $roleMap[$role] : '';
        $sql = "SELECT userID, username, email, password, position, first_login FROM user WHERE (email = ? OR username = ?) AND position = ?";
        if($stmt = mysqli_prepare($link, $sql)){
            mysqli_stmt_bind_param($stmt, "sss", $param_username, $param_username, $param_role);
            $param_username = $username;
            $param_role = $dbRole;
            if(mysqli_stmt_execute($stmt)){
                mysqli_stmt_store_result($stmt);
                if(mysqli_stmt_num_rows($stmt) == 1){
                    mysqli_stmt_bind_result($stmt, $userID, $dbUsername, $dbEmail, $hashed_password, $dbPosition, $first_login);
                    if(mysqli_stmt_fetch($stmt)){
                        if($password == $hashed_password){
                            $_SESSION["loggedin"] = true;
                            $_SESSION["userID"] = $userID;
                            $_SESSION["username"] = $dbUsername;
                            $_SESSION["position"] = $dbPosition;
                            if($first_login == 1){
                                header("location: first_login.php");
                            } else {
                                header("location: myevent.php");
                            }
                            exit;
                        } else {
                            $login_err = "Invalid password.";
                        }
                    }
                } else {
                    $login_err = "No account found with that username/email and role.";
                }
            } else {
                $login_err = "Oops! Something went wrong. Please try again later.";
            }
            mysqli_stmt_close($stmt);
        }
    }
    mysqli_close($link);
}
?>
<!DOCTYPE html>
<html class="h-full bg-[#faf8ff]" lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Login - FK Student Club &amp; Event Management</title>
<link href="https://fonts.googleapis.com" rel="preconnect"/>
<link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['Manrope', 'sans-serif'] },
          colors: { primary: '#2563eb', surface: '#faf8ff' },
          borderRadius: { 'custom': '4px' }
        }
      }
    }
  </script>
<style>body { font-family: 'Manrope', sans-serif; } .sidebar-item-active { background-color: #2563eb; color: white; }</style>
</head>
<body class="h-full text-slate-800">
<div class="flex h-full min-h-screen">
<aside class="w-64 bg-white border-r border-slate-200 flex flex-col justify-between">
<div><nav class="p-4 space-y-2 mt-4"><button class="w-full text-left px-4 py-2 text-sm font-medium rounded-custom hover:bg-slate-100">Dashboard</button><button class="w-full text-left px-4 py-2 text-sm font-medium rounded-custom hover:bg-slate-100">Members</button><button class="w-full text-left px-4 py-2 text-sm font-medium rounded-custom hover:bg-slate-100">User Registration</button><button class="w-full text-left px-4 py-2 text-sm font-medium rounded-custom sidebar-item-active">Login</button><button class="w-full text-left px-4 py-2 text-sm font-medium rounded-custom hover:bg-slate-100">Reports</button></nav></div>
<div class="p-4 border-t border-slate-100"><button class="w-full text-left px-4 py-2 text-sm font-medium text-red-600 rounded-custom hover:bg-red-50">Logout</button></div>
</aside>
<main class="flex-1 flex flex-col">
<header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-8"><div class="flex items-center gap-4"><div class="w-12 h-12 border-2 border-slate-200 flex items-center justify-center font-bold text-xs text-slate-400">LOGO FK</div><h1 class="text-xl font-bold tracking-tight text-slate-900">FK Student Club &amp; Event Management</h1></div><div class="flex items-center gap-6"><div class="text-right"><p class="text-xs text-slate-500 font-medium">Guest,</p><p class="text-sm font-bold text-slate-900">not logged in</p></div><button class="px-4 py-1.5 border border-slate-300 rounded-custom text-sm font-semibold hover:bg-slate-50">profile</button></div></header>
<section class="flex-1 flex items-center justify-center p-6"><div class="w-full max-w-md"><h2 class="text-2xl font-bold mb-6 text-center uppercase tracking-widest text-slate-700">LOGIN</h2><div class="bg-white p-8 rounded-custom shadow-sm border border-slate-200">
<?php if(!empty($login_err)) echo '<div class="mb-4 p-3 rounded bg-red-100 text-red-700 border border-red-200 text-sm">' . $login_err . '</div>'; ?>
<form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="space-y-6">
<div class="space-y-1"><label class="block text-sm font-semibold text-slate-600" for="username">Username or Email</label><input class="w-full px-3 py-2 border border-slate-300 rounded-custom focus:ring-2 focus:ring-primary focus:border-primary outline-none" id="username" name="username" placeholder="Enter your username" type="text" value="<?php echo htmlspecialchars($username); ?>"></div>
<div class="space-y-1"><label class="block text-sm font-semibold text-slate-600" for="password">Password</label><input class="w-full px-3 py-2 border border-slate-300 rounded-custom focus:ring-2 focus:ring-primary focus:border-primary outline-none" id="password" name="password" placeholder="••••••••" type="password"></div>
<div class="space-y-1"><label class="block text-sm font-semibold text-slate-600" for="role">Role</label><select class="w-full px-3 py-2 border border-slate-300 rounded-custom bg-white focus:ring-2 focus:ring-primary focus:border-primary outline-none" id="role" name="role"><option disabled selected value="">Select your role</option><option value="admin" <?php if($role == 'admin') echo 'selected'; ?>>Administrator</option><option value="club_lead" <?php if($role == 'club_lead') echo 'selected'; ?>>Club Leader</option><option value="member" <?php if($role == 'member') echo 'selected'; ?>>Member</option></select></div>
<div class="pt-2"><button class="w-full bg-primary text-white py-2.5 rounded-custom font-bold hover:bg-blue-700 transition-colors shadow-md active:scale-[0.98]" type="submit">Login</button></div>
<div class="flex items-center justify-between mt-6 pt-4 border-t border-slate-100">
<a href="forgot_password.php" class="text-xs font-semibold text-primary hover:underline">Forgot Password?</a>
<a href="first_time_register.php" class="text-xs font-semibold text-primary hover:underline">First Time Login?</a>
</div>
</form>
</div></div></section>
</main>
</div>
</body>
</html>