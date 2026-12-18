<?php require 'inc.php'; $u=need(); $type=($_GET['type']??'lost')==='found'?'found':'lost'; $cats=q('SELECT * FROM categories')->fetchAll(); $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){ check(); $type=$_POST['type']==='found'?'found':'lost'; $photo=null;
  if(!empty($_FILES['photo']['name'])){
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES['photo']['tmp_name']); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
    if(!$ext||$_FILES['photo']['size']>3*1024*1024)$err='Photo must be a JPG, PNG or WebP under 3 MB.';
    else{$photo=bin2hex(random_bytes(10)).".$ext"; move_uploaded_file($_FILES['photo']['tmp_name'],__DIR__."/uploads/$photo");}
  }
  $d=$_POST['date']; if(!$err&&(!trim($_POST['title'])||!trim($_POST['location'])||!$d||$d>date('Y-m-d')))$err='Fill in the item, the place and a date that is not in the future.';
  if(!$err&&$type==='found'&&(!trim($_POST['vq'])||!trim($_POST['va'])))$err='Add a question only the owner could answer, and its answer.';
  if(!$err){
    $st=AUTO_APPROVE?'approved':'pending';
    q('INSERT INTO items(user_id,type,title,description,category_id,location,event_date,photo,verify_question,verify_answer,status) VALUES(?,?,?,?,?,?,?,?,?,?,?)',
      [$u['id'],$type,trim($_POST['title']),trim($_POST['desc']),(int)$_POST['cat'],trim($_POST['location']),$d,$photo,$type==='found'?trim($_POST['vq']):null,$type==='found'?trim($_POST['va']):null,$st]);
    if(AUTO_APPROVE)run_match((int)db()->lastInsertId());
    flash('Posted. An admin will review it, then it appears on the browse page and we start matching.'); header('Location: index.php');exit;
  }
}
head($type==='lost'?'Report lost item':'Report found item'); ?>
<section class="panel"><h1 id="ptitle"><?=$type==='lost'?'Report a lost item':'Report a found item'?></h1>
<?php if($err):?><p class="error" role="alert"><?=e($err)?></p><?php endif;?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="t" value="<?=csrf()?>">
<div class="seg"><label><input type="radio" name="type" value="lost" <?=$type==='lost'?'checked':''?>>I lost something</label><label><input type="radio" name="type" value="found" <?=$type==='found'?'checked':''?>>I found something</label></div>
<label>Item<input name="title" maxlength="120" placeholder="Black Samsung phone" required></label>
<label>Category<select name="cat"><?php foreach($cats as $c):?><option value="<?=$c['id']?>"><?=e($c['name'])?></option><?php endforeach;?></select></label>
<label>Details<textarea name="desc" rows="3" placeholder="Colour, brand, marks, case"></textarea></label>
<label><span id="lplace"><?=$type==='lost'?'Where did you lose it?':'Where did you find it?'?></span><input name="location" required></label>
<label>Date<input type="date" name="date" max="<?=date('Y-m-d')?>" value="<?=date('Y-m-d')?>" required></label>
<label>Photo (optional)<input type="file" name="photo" accept="image/*" id="photo"></label><img id="prev" alt="" hidden>
<fieldset id="verify" <?=$type==='lost'?'hidden':''?>><legend>Proof of ownership</legend>
<label>Question only the owner can answer<input name="vq" placeholder="What is the phone wallpaper?"></label><label>Correct answer (only admins see this)<input name="va"></label></fieldset>
<button class="btn">Submit report</button></form></section><?php foot();
