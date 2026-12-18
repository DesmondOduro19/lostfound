<?php require 'inc.php'; need(true);
if($_SERVER['REQUEST_METHOD']==='POST'){ check(); $id=(int)$_POST['id']; $a=$_POST['do'];
  if(in_array($a,['approve_item','reject_item'])){ $it=q('SELECT * FROM items WHERE id=?',[$id])->fetch();
    q('UPDATE items SET status=? WHERE id=?',[$a==='approve_item'?'approved':'rejected',$id]);
    if($a==='approve_item'){ sms((int)$it['user_id'],"Claim Desk: your '{$it['title']}' report is now live."); run_match($id); } else sms((int)$it['user_id'],"Claim Desk: your '{$it['title']}' report was not approved. Please repost with clearer details.");
  } elseif(in_array($a,['approve_claim','reject_claim'])){ $c=q('SELECT c.*,i.title,i.user_id finder FROM claims c JOIN items i ON i.id=c.item_id WHERE c.id=?',[$id])->fetch();
    q('UPDATE claims SET status=?,decided_at=NOW() WHERE id=?',[$a==='approve_claim'?'approved':'rejected',$id]);
    if($a==='approve_claim'){ q("UPDATE items SET status='claimed' WHERE id=?",[$c['item_id']]); q("UPDATE claims SET status='rejected' WHERE item_id=? AND id<>? AND status='pending'",[$c['item_id'],$id]);
      sms((int)$c['claimant_id'],"Claim Desk: your claim for '{$c['title']}' is approved. Collect it at the Security Office with your student ID.");
      sms((int)$c['finder'],"Claim Desk: the owner of '{$c['title']}' is verified. Please hand it to the Security Office."); }
    else sms((int)$c['claimant_id'],"Claim Desk: your claim for '{$c['title']}' could not be verified.");
  } elseif($a==='returned') q("UPDATE items SET status='returned' WHERE id=?",[$id]);
  flash('Done.'); header('Location: admin.php');exit; }
$pi=q("SELECT i.*,c.name cat,u.full_name poster FROM items i JOIN categories c ON c.id=i.category_id JOIN users u ON u.id=i.user_id WHERE i.status='pending' ORDER BY i.created_at")->fetchAll();
$pc=q("SELECT c.*,i.title,i.verify_question,i.verify_answer,u.full_name,u.student_id FROM claims c JOIN items i ON i.id=c.item_id JOIN users u ON u.id=c.claimant_id WHERE c.status='pending' ORDER BY c.created_at")->fetchAll();
$cl=q("SELECT id,title FROM items WHERE status='claimed'")->fetchAll();
$sms=q('SELECT sms_status s,COUNT(*) n FROM notifications GROUP BY sms_status')->fetchAll(PDO::FETCH_KEY_PAIR);
function btn($do,$id,$label,$cls=''){ echo '<form method="post" class="inline"><input type="hidden" name="t" value="'.csrf().'"><input type="hidden" name="id" value="'.$id.'"><button class="btn small '.$cls.'" name="do" value="'.$do.'">'.$label.'</button></form>'; }
head('Admin'); ?>
<h1>Admin</h1><p class="muted">SMS sent: <?=$sms['sent']??0?> · failed: <?=$sms['failed']??0?></p>
<section class="panel"><h2>Posts waiting for review (<?=count($pi)?>)</h2><?php if(!$pi)echo'<p class="empty">Nothing to review.</p>';
foreach($pi as $i):?><div class="row"><div><strong><?=e($i['title'])?></strong> <span class="pill <?=$i['type']?>"><?=$i['type']?></span><br><span class="muted"><?=e($i['cat'])?> · <?=e($i['location'])?> · by <?=e($i['poster'])?></span><br><?=e($i['description'])?></div>
<div><?php btn('approve_item',$i['id'],'Approve'); btn('reject_item',$i['id'],'Reject','ghost');?></div></div><?php endforeach;?></section>
<section class="panel"><h2>Claims to verify (<?=count($pc)?>)</h2><?php if(!$pc)echo'<p class="empty">No claims waiting.</p>';
foreach($pc as $c):?><div class="row"><div><strong><?=e($c['title'])?></strong> claimed by <?=e($c['full_name'])?> (<?=e($c['student_id'])?>)<br><span class="muted"><?=e($c['verify_question'])?></span><br>Claimant said: <b><?=e($c['answer'])?></b><br>Correct answer: <b><?=e($c['verify_answer'])?></b><br><?=e($c['message'])?></div>
<div><?php btn('approve_claim',$c['id'],'Approve'); btn('reject_claim',$c['id'],'Reject','ghost');?></div></div><?php endforeach;?></section>
<section class="panel"><h2>Approved, waiting for handover</h2><?php if(!$cl)echo'<p class="empty">None.</p>'; foreach($cl as $i):?><div class="row"><div><?=e($i['title'])?></div><div><?php btn('returned',$i['id'],'Mark returned');?></div></div><?php endforeach;?></section>
<?php foot();
