<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: chat.php');
    exit();
}
$error = '';
include('config/db.php');
// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $stmt = $conn->prepare('SELECT id, username, password FROM users WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $username, $hash);
        $stmt->fetch();
        if (password_verify($password, $hash)) {
            $_SESSION['user_id'] = $id;
            $_SESSION['username'] = $username;
            header('Location: chat.php');
            exit();
        } else {
            $error = 'Invalid credentials';
        }
    } else {
        $error = 'No account with that email';
    }
}
// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    // simple uniqueness check
    $check = $conn->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
    $check->bind_param('ss', $email, $username);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $error = 'Email or username already taken';
    } else {
        $ins = $conn->prepare('INSERT INTO users (username, email, password) VALUES (?,?,?)');
        $ins->bind_param('sss', $username, $email, $password);
        if ($ins->execute()) {
            $_SESSION['user_id'] = $ins->insert_id;
            $_SESSION['username'] = $username;
            header('Location: chat.php');
            exit();
        } else {
            $error = 'Registration failed';
        }
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Chat App - Landing</title>
<style>
body{font-family:Arial;margin:0;padding:20px;background:#f5f5f5;}
.box{max-width:420px;margin:40px auto;padding:20px;background:white;border-radius:6px;box-shadow:0 2px 6px rgba(0,0,0,0.1);}
input{width:100%;padding:10px;margin:6px 0;border:1px solid #ccc;border-radius:4px;}
button{padding:10px 14px;background:#3498db;color:white;border:none;border-radius:4px;cursor:pointer;}
.tabs{display:flex;gap:10px;margin-bottom:10px;}
.tabs button{flex:1}
.error{color:red}
</style>
</head>
<body>
<div class="box">
    <h2>Welcome to Chat App</h2>
    <?php if($error):?><p class="error"><?php echo htmlspecialchars($error);?></p><?php endif;?>
    <div class="tabs">
        <button id="show-login">Login</button>
        <button id="show-register">Register</button>
    </div>

    <form id="login-form" method="post" style="display:block;">
        <input type="hidden" name="action" value="login">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>

    <form id="register-form" method="post" style="display:none;">
        <input type="hidden" name="action" value="register">
        <input type="text" name="username" placeholder="Username" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Register</button>
    </form>
</div>

<script>
document.getElementById('show-login').addEventListener('click',function(){
    document.getElementById('login-form').style.display='block';
    document.getElementById('register-form').style.display='none';
});
document.getElementById('show-register').addEventListener('click',function(){
    document.getElementById('login-form').style.display='none';
    document.getElementById('register-form').style.display='block';
});
</script>
</body>
</html>
