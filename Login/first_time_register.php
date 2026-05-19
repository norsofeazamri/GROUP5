<?php
session_start();
require_once "config.php";

$msg = "";
$error = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $userID = trim($_POST['userID']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm = trim($_POST['confirm_password']);
    $phone = trim($_POST['phone']);
    $program = trim($_POST['program']);
    $year = (int)$_POST['year'];
    $sec_question = trim($_POST['security_question']);
    $sec_answer = trim($_POST['security_answer']);
    
    if(empty($userID) || empty($username) || empty($email) || empty($password) || empty($phone) || empty($program) || empty($year) || empty($sec_question) || empty($sec_answer)){
        $error = "All fields are required.";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error = "Invalid email format.";
    } elseif($password !== $confirm){
        $error = "Passwords do not match.";
    } elseif(strlen($password) < 6){
        $error = "Password must be at least 6 characters.";
    } else {
        $check = mysqli_query($link, "SELECT userID FROM user WHERE userID = '$userID' OR email = '$email'");
        if(mysqli_num_rows($check) > 0){
            $error = "User ID or email already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $hashed_answer = password_hash($sec_answer, PASSWORD_DEFAULT);
            $status = "Active";
            $position = "Student";
            
            $sql = "INSERT INTO user (userID, username, email, password, phoneNumber, position, status, security_question, security_answer) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            if($stmt = mysqli_prepare($link, $sql)){
                mysqli_stmt_bind_param($stmt, "sssssssss", $userID, $username, $email, $hashed, $phone, $position, $status, $sec_question, $hashed_answer);
                if(mysqli_stmt_execute($stmt)){
                    $sql2 = "INSERT INTO student (studentID, studentName, studentEmail, phoneNumber, program, yearOfStudy) VALUES (?, ?, ?, ?, ?, ?)";
                    if($stmt2 = mysqli_prepare($link, $sql2)){
                        mysqli_stmt_bind_param($stmt2, "sssssi", $userID, $username, $email, $phone, $program, $year);
                        mysqli_stmt_execute($stmt2);
                        mysqli_stmt_close($stmt2);
                    }
                    $msg = "Registration successful! You can now login.";
                    echo '<meta http-equiv="refresh" content="3;url=login.php">';
                } else {
                    $error = "Registration failed. Please try again.";
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
    mysqli_close($link);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>First Time Registration</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['Manrope'] }, colors: { primary: '#2563eb' }, borderRadius: { 'custom': '4px' } } } }</script>
</head>
<body class="bg-[#faf8ff] min-h-screen flex items-center justify-center p-6">
<div class="max-w-2xl w-full bg-white rounded-lg shadow-md border border-slate-200 p-8">
    <h2 class="text-2xl font-bold text-center text-slate-800 mb-2">First Time Registration</h2>
    <p class="text-sm text-center text-slate-500 mb-6">Create your account to access the system.</p>
    <?php if(!empty($msg)): ?><div class="mb-4 p-3 bg-green-100 text-green-700 rounded border border-green-200 text-sm"><?php echo $msg; ?></div><?php endif; ?>
    <?php if(!empty($error)): ?><div class="mb-4 p-3 bg-red-100 text-red-700 rounded border border-red-200 text-sm"><?php echo $error; ?></div><?php endif; ?>
    <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><label class="block text-xs font-bold text-slate-500 uppercase mb-1">Student ID *</label><input type="text" name="userID" class="w-full border border-slate-300 rounded p-2" required></div>
            <div><label class="block text-xs font-bold text-slate-500 uppercase mb-1">Full Name *</label><input type="text" name="username" class="w-full border border-slate-300 rounded p-2" required></div>
            <div><label class="block text-xs font-bold text-slate-500 uppercase mb-1">Email *</label><input type="email" name="email" class="w-full border border-slate-300 rounded p-2" required></div>
            <div><label class="block text-xs font-bold text-slate-500 uppercase mb-1">Phone Number *</label><input type="tel" name="phone" class="w-full border border-slate-300 rounded p-2" required></div>
            <div><label class="block text-xs font-bold text-slate-500 uppercase mb-1">Program *</label><input type="text" name="program" class="w-full border border-slate-300 rounded p-2" required></div>
            <div><label class="block text-xs font-bold text-slate-500 uppercase mb-1">Year of Study *</label><input type="number" name="year" min="1" max="4" class="w-full border border-slate-300 rounded p-2" required></div>
            <div><label class="block text-xs font-bold text-slate-500 uppercase mb-1">Password *</label><input type="password" name="password" class="w-full border border-slate-300 rounded p-2" required></div>
            <div><label class="block text-xs font-bold text-slate-500 uppercase mb-1">Confirm Password *</label><input type="password" name="confirm_password" class="w-full border border-slate-300 rounded p-2" required></div>
            <div class="md:col-span-2"><label class="block text-xs font-bold text-slate-500 uppercase mb-1">Security Question *</label><input type="text" name="security_question" placeholder="e.g., What is your mother's maiden name?" class="w-full border border-slate-300 rounded p-2" required></div>
            <div class="md:col-span-2"><label class="block text-xs font-bold text-slate-500 uppercase mb-1">Security Answer *</label><input type="text" name="security_answer" class="w-full border border-slate-300 rounded p-2" required></div>
        </div>
        <button type="submit" class="w-full bg-primary text-white py-2 rounded font-bold hover:bg-blue-700 transition">Register</button>
        <div class="text-center"><a href="login.php" class="text-sm text-primary hover:underline">Back to Login</a></div>
    </form>
</div>
</body>
</html>