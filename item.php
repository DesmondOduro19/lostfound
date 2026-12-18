<?php require 'inc.php'; $i=q('SELECT i.*,c.name cat,u.full_name poster FROM items i JOIN categories c ON c.id=i.category_id JOIN users u ON u.id=i.user_id WHERE i.id=?',[(int)($_GET['id']??0)])->fetch(); $u=me();
if(!$i||($i['status']==='pending'&&(!$u||($u['id']!=$i['user_id']&&$u['role']!=='admin'))))exit(header('Location: index.php'));
if($_SERVER['REQUEST_METHOD']==='POST'&&$u&&$i['type']==='found'&&$i['status']==='approved'&&$u['id']!=$i['user_id']){ check();
  if(q('SELECT id FROM claims WHERE item_id=? AND claimant_id=? AND status="pending"',[$i['id'],$u['id']])->fetch()) flash('You already have a claim waiting for review.');
  else{ q('INSERT INTO claims(item_id,claimant_id,answer,message) VALUES(?,?,?,?)',[$i['id'],$u['id'],trim($_POST['answer']),trim($_POST['message'])]);
    sms((int)$i['user_id'],"Claim Desk: someone has claimed the '{$i['title']}' you found. An admin will verify the owner and contact you."); flash('Claim sent. We will text you when an admin decides.'); }
  header("Location: item.php?id={$i['id']}");exit; }
head($i['title']); ?>
<article class="detail tag <?=$i['type']?>"><span class="no">No. <?=str_pad($i['id'],4,'0',STR_PAD_LEFT)?></span><span class="badge"><?=ucfirst($i['type'])?></span>
<?php if($i['photo']):?><img src="uploads/<?=e($i['photo'])?>" alt="<?=e($i['title'])?>"><?php endif;?>
<h1><?=e($i['title'])?></h1><p class="meta"><?=e($i['cat'])?> · <?=e($i['location'])?> · <?=date('j M Y',strtotime($i['event_date']))?> · Status: <?=e($i['status'])?></p>
<p><?=nl2br(e($i['description']))?></p><p class="muted">Posted by <?=e(explode(' ',$i['poster'])[0])?></p>
<?php if($i['type']==='found'&&$i['status']==='approved'): if(!$u):?><a class="btn" href="auth.php">Log in to claim this item</a>
<?php elseif($u['id']!=$i['user_id']):?><form method="post" class="claim"><input type="hidden" name="t" value="<?=csrf()?>"><h2>Is this yours?</h2>
<label><?=e($i['verify_question'])?><input name="answer" required></label><label>Anything else that proves it<input name="message" maxlength="300"></label><button class="btn">Send claim</button></form><?php endif; endif;?></article>
<?php foot();
