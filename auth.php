<?php require 'inc.php'; $reg=isset($_GET['m'])&&$_GET['m']==='register'; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){ check();
  if($reg){
    $n=trim($_POST['name']);$sid=trim($_POST['sid']);$ph=trim($_POST['phone']);$em=strtolower(trim($_POST['email']));$pw=$_POST['password'];
    if(!$n||!preg_match('/^(0|233)\d{9}$/',preg_replace('/\D/','',$ph))||!filter_var($em,FILTER_VALIDATE_EMAIL)||strlen($pw)<6) $err='Check your details: use a Ghana phone number like 0244123456 and a password of 6+ characters.';
    elseif(q('SELECT id FROM users WHERE email=?',[$em])->fetch()) $err='That email is already registered. Log in instead.';
    else{
      $first=!q('SELECT id FROM users LIMIT 1')->fetch(); // first account becomes admin
      q('INSERT INTO users(full_name,student_id,phone,email,password_hash,role) VALUES(?,?,?,?,?,?)',[$n,$sid,$ph,$em,password_hash($pw,PASSWORD_DEFAULT),$first?'admin':'student']);
      $_SESSION['uid']=(int)db()->lastInsertId(); session_regenerate_id(true);
      sms($_SESSION['uid'],"Welcome to Claim Desk, ".explode(' ',$n)[0].". You will get SMS alerts when an item matches or a claim is decided.");
      header('Location: index.php');exit;
    }
  } else {
    $u=q('SELECT * FROM users WHERE email=?',[strtolower(trim($_POST['email']))])->fetch();
    if($u&&password_verify($_POST['password'],$u['password_hash'])){ session_regenerate_id(true); $_SESSION['uid']=$u['id']; header('Location: index.php');exit; }
    $err='Email or password is wrong.';
  }
}
head($reg?'Create account':'Log in'); ?>
<section class="panel narrow"><h1><?=$reg?'Create your account':'Log in'?></h1>
<?php if($err):?><p class="error" role="alert"><?=e($err)?></p><?php endif;?>
<form method="post"><input type="hidden" name="t" value="<?=csrf()?>">
<?php if($reg):?><label>Full name<input name="name" required></label><label>Student ID<input name="sid"></label>
<label>Phone for SMS alerts<input name="phone" type="tel" placeholder="0244123456" required></label><?php endif;?>
<label>Email<input name="email" type="email" required></label><label>Password<input name="password" type="password" required minlength="6"></label>
<button class="btn"><?=$reg?'Create account':'Log in'?></button></form>
<p class="muted"><?=$reg?'Have an account? <a href="auth.php">Log in</a>':'New here? <a href="auth.php?m=register">Create an account</a>'?></p></section>
<?php foot();
