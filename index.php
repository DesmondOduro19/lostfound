<?php require 'inc.php';
$cats=q('SELECT * FROM categories')->fetchAll(); $w=["i.status='approved'"];$a=[];
if(!empty($_GET['q'])){$w[]='(i.title LIKE ? OR i.description LIKE ? OR i.location LIKE ?)';$k='%'.$_GET['q'].'%';array_push($a,$k,$k,$k);}
if(in_array($_GET['type']??'',['lost','found'])){$w[]='i.type=?';$a[]=$_GET['type'];}
if(!empty($_GET['cat'])){$w[]='i.category_id=?';$a[]=(int)$_GET['cat'];}
$items=q('SELECT i.*,c.name cat FROM items i JOIN categories c ON c.id=i.category_id WHERE '.implode(' AND ',$w).' ORDER BY i.created_at DESC LIMIT 60',$a)->fetchAll();
head('Browse'); ?>
<section class="hero"><h1>Lost something on campus? Someone may already have it.</h1>
<form class="search" method="get"><input name="q" value="<?=e($_GET['q']??'')?>" placeholder="Black phone, Science Block, blue bag" aria-label="Search items">
<select name="type" aria-label="Type"><option value="">Lost and found</option><option value="lost" <?=($_GET['type']??'')==='lost'?'selected':''?>>Lost</option><option value="found" <?=($_GET['type']??'')==='found'?'selected':''?>>Found</option></select>
<select name="cat" aria-label="Category"><option value="">All categories</option><?php foreach($cats as $c):?><option value="<?=$c['id']?>" <?=($_GET['cat']??'')==$c['id']?'selected':''?>><?=e($c['name'])?></option><?php endforeach;?></select>
<button class="btn">Search</button></form></section>
<?php if(!$items):?><p class="empty">No items match. Try fewer words, or <a href="post.php?type=lost">report what you lost</a> and we will text you when a match is posted.</p><?php endif;?>
<div class="grid"><?php foreach($items as $i)card($i);?></div><?php foot();
