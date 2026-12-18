<?php
require __DIR__.'/config.php'; require __DIR__.'/matcher.php';
session_start();
function db(): PDO { static $p; return $p ??= new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); }
function q(string $sql,array $a=[]){ $s=db()->prepare($sql); $s->execute($a); return $s; }
function e($s){ return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }
function me(){ return isset($_SESSION['uid'])? q('SELECT * FROM users WHERE id=?',[$_SESSION['uid']])->fetch():null; }
function need(bool $admin=false){ $u=me(); if(!$u){header('Location: auth.php');exit;} if($admin&&$u['role']!=='admin'){http_response_code(403);exit('Admins only');} return $u; }
function csrf(){ return $_SESSION['t'] ??= bin2hex(random_bytes(16)); }
function check(){ if(!hash_equals(csrf(),$_POST['t']??'')){http_response_code(400);exit('Invalid form token');} }
function flash($m=null){ if($m!==null){$_SESSION['f']=$m;return;} $f=$_SESSION['f']??null; unset($_SESSION['f']); return $f; }
function phone(string $n){ $n=preg_replace('/\D/','',$n); return str_starts_with($n,'0')? '233'.substr($n,1):$n; }

// Arkesel SMS v2 + log to notifications
function sms(int $uid,string $msg){
  $u=q('SELECT phone FROM users WHERE id=?',[$uid])->fetch(); $st='failed';
  if($u){
    $ch=curl_init('https://sms.arkesel.com/api/v2/sms/send');
    curl_setopt_array($ch,[CURLOPT_POST=>1,CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>10,
      CURLOPT_HTTPHEADER=>['api-key: '.ARKESEL_KEY,'Content-Type: application/json'],
      CURLOPT_POSTFIELDS=>json_encode(['sender'=>ARKESEL_SENDER,'message'=>$msg,'recipients'=>[phone($u['phone'])],'sandbox'=>ARKESEL_SANDBOX])]);
    $r=json_decode((string)curl_exec($ch),true); curl_close($ch);
    if(($r['status']??'')==='success')$st='sent';
  }
  q('INSERT INTO notifications(user_id,message,sms_status) VALUES(?,?,?)',[$uid,$msg,$st]);
}
// After an item is approved: find matches and text the owner of the lost report
function run_match(int $id){
  $it=q('SELECT * FROM items WHERE id=?',[$id])->fetch(); $opp=$it['type']==='lost'?'found':'lost';
  $hits=[];
  foreach(q("SELECT * FROM items WHERE type=? AND status='approved' AND id<>?",[$opp,$id])->fetchAll() as $o){
    $s=$it['type']==='lost'?match_score($it,$o):match_score($o,$it); if($s>=50)$hits[]=[$s,$o];
  }
  if(!$hits)return; rsort($hits);
  if($it['type']==='found'){ foreach(array_slice($hits,0,3) as [$s,$l]) sms($l['user_id'],"Claim Desk: a found item may match your lost '{$l['title']}'. View: ".BASE_URL."/item.php?id=$id"); }
  else sms($it['user_id'],"Claim Desk: ".count($hits)." found item(s) may match your lost '{$it['title']}'. View: ".BASE_URL."/item.php?id={$hits[0][1]['id']}");
}
function head(string $t){ $u=me(); $f=flash(); ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($t)?> | Claim Desk</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Public+Sans:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css"></head><body>
<header class="top"><a class="brand" href="index.php"><span class="hole"></span>Claim Desk</a>
<button class="burger" aria-label="Menu" aria-expanded="false">Menu</button>
<nav><a href="index.php">Browse</a><a href="post.php?type=lost">Report lost</a><a href="post.php?type=found">Report found</a>
<?php if($u&&$u['role']==='admin'):?><a href="admin.php">Admin</a><?php endif;?>
<?php if($u):?><a href="logout.php">Log out (<?=e(explode(' ',$u['full_name'])[0])?>)</a><?php else:?><a class="btn small" href="auth.php">Log in</a><?php endif;?></nav></header>
<main><?php if($f):?><p class="flash" role="status"><?=e($f)?></p><?php endif;
}
function foot(){ ?></main><footer>AAMUSTED Lost and Found. Handover is at the Security Office with your student ID.</footer><script src="assets/app.js"></script></body></html><?php }
function card(array $i){ ?><a class="tag <?=$i['type']?>" href="item.php?id=<?=$i['id']?>">
<span class="no">No. <?=str_pad($i['id'],4,'0',STR_PAD_LEFT)?></span><span class="badge"><?=$i['type']==='lost'?'Lost':'Found'?></span>
<?php if($i['photo']):?><img src="uploads/<?=e($i['photo'])?>" alt="" loading="lazy"><?php else:?><div class="noimg"><?=e($i['cat']??'')?></div><?php endif;?>
<h3><?=e($i['title'])?></h3><p class="meta"><?=e($i['location'])?> · <?=date('j M Y',strtotime($i['event_date']))?></p></a><?php }
