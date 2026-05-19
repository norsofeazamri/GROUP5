<?php
session_start();
require_once "config.php";

$step = 1; // 1: ask email, 2: ask security question, 3: reset password
$email = "";
$security_question = "";
$userID = "";
$error = "";
$msg = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST['email_submit'])){
        $email = trim($_POST['email']);
        if(empty($email)){
            $error = "Please enter your email.";
        } else {
            $sql = "SELECT userID, username, security_question FROM user WHERE email = ?";
            if($stmt = mysqli_prepare($link, $sql)){
                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_store_result($stmt);
                if(mysqli_stmt_num_rows($stmt) == 1){
                    mysqli_stmt_bind_result($stmt, $userID, $username, $sec_question);
                    mysqli_stmt_fetch($stmt);
                    $_SESSION['reset_userID'] = $userID;
                    $_SESSION['reset_email'] = $email;
                    $security_question = $sec_question;
                    $step = 2;
                } else {
                    $error = "Email not found.";
                }
                mysqli_stmt_close($stmt);
            }
        }
    } elseif(isset($_POST['answer_submit'])){
        $answer = trim($_POST['security_answer']);
        $userID = $_SESSION['reset_userID'] ?? '';
        if(empty($userID)){
            $error = "Session expired. Please restart.";
            $step = 1;
        } else {
            $sql = "SELECT security_answer FROM user WHERE userID = ?";
            if($stmt = mysqli_prepare($link, $sql)){
                mysqli_stmt_bind_param($stmt, "s", $userID);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result($stmt, $hashed_answer);
                mysqli_stmt_fetch($stmt);
                mysqli_stmt_close($stmt);
                if(password_verify($answer, $hashed_answer)){
                    $step = 3;
                } else {
                    $error = "Incorrect answer.";
                }
            }
        }
    } elseif(isset($_POST['reset_submit'])){
        $new_pass = trim($_POST['new_password']);
        $confirm = trim($_POST['confirm_password']);
        if(empty($new_pass) || strlen($new_pass) < 6){
            $error = "Password must be at least 6 characters.";
        } elseif($new_pass !== $confirm){
            $error = "Passwords do not match.";
        } else {
            $userID = $_SESSION['reset_userID'] ?? '';
            if(empty($userID)){
                $error = "Session expired.";
                $step = 1;
            } else {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                $update = "UPDATE user SET password = ?, reset_token = NULL, reset_expires = NULL, first_login = 0 WHERE userID = ?";
                if($stmt = mysqli_prepare($link, $update)){
                    mysqli_stmt_bind_param($stmt, "ss", $hashed, $userID);
                    if(mysqli_stmt_execute($stmt)){
                        $msg = "Password reset successfully. You can now login.";
                        unset($_SESSION['reset_userID'], $_SESSION['reset_email']);
                        echo '<meta http-equiv="refresh" content="3;url=login.php">';
                    } else {
                        $error = "Update failed.";
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['Manrope'] }, colors: { primary: '#2563eb' }, borderRadius: { 'custom': '4px' } } } }</script>
</head>
<body class="bg-[#faf8ff] min-h-screen flex items-center justify-center p-6">
<div class="max-w-md w-full bg-white rounded-lg shadow-md border border-slate-200 p-8">
    <h2 class="text-2xl font-bold text-center text-slate-800 mb-2">Forgot Password</h2>
    <?php if(!empty($msg)): ?><div class="mb-4 p-3 bg-green-100 text-green-700 rounded border border-green-200 text-sm"><?php echo $msg; ?></div><?php endif; ?>
    <?php if(!empty($error)): ?><div class="mb-4 p-3 bg-red-100 text-red-700 rounded border border-red-200 text-sm"><?php echo $error; ?></div><?php endif; ?>
    
    <?php if($step == 1): ?>
    <form method="POST" action="">
        <div class="mb-4"><label class="block text-sm font-semibold text-slate-600 mb-1">Registered Email</label><input type="email" name="email" class="w-full border border-slate-300 rounded p-2" required></div>
        <button type="submit" name="email_submit" class="w-full bg-primary text-white py-2 rounded font-bold hover:bg-blue-700">Next</button>
        <div class="text-center mt-4"><a href="login.php" class="text-sm text-primary hover:underline">Back to Login</a></div>
    </form>
    <?php elseif($step == 2): ?>
    <form method="POST" action="">
        <div class="mb-4"><label class="block text-sm font-semibold text-slate-600 mb-1">Security Question</label><input type="text" value="<?php echo htmlspecialchars($security_question); ?>" disabled class="w-full bg-slate-100 border border-slate-300 rounded p-2"></div>
        <div class="mb-4"><label class="block text-sm font-semibold text-slate-600 mb-1">Your Answer</label><input type="text" name="security_answer" class="w-full border border-slate-300 rounded p-2" required></div>
        <button type="submit" name="answer_submit" class="w-full bg-primary text-white py-2 rounded font-bold hover:bg-blue-700">Verify</button>
    </form>
    <?php elseif($step == 3): ?>
    <form method="POST" action="">
        <div class="mb-4"><label class="block text-sm font-semibold text-slate-600 mb-1">New Password</label><input type="password" name="new_password" class="w-full border border-slate-300 rounded p-2" required></div>
        <div class="mb-4"><label class="block text-sm font-semibold text-slate-600 mb-1">Confirm Password</label><input type="password" name="confirm_password" class="w-full border border-slate-300 rounded p-2" required></div>
        <button type="submit" name="reset_submit" class="w-full bg-primary text-white py-2 rounded font-bold hover:bg-blue-700">Reset Password</button>
    </form>
    <?php endif; ?>
</div>
</body>
</html>