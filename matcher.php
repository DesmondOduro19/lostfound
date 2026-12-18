<?php
function toks(string $s): array {
  $stop=['the','a','an','and','of','in','on','at','with','my','is','was','near','i','it','to'];
  $w=preg_split('/[^a-z0-9]+/',strtolower($s),-1,PREG_SPLIT_NO_EMPTY);
  return array_values(array_diff(array_unique($w),$stop));
}
function jac(string $x,string $y): float {
  $a=toks($x);$b=toks($y); $u=count(array_unique(array_merge($a,$b)));
  return $u? count(array_intersect($a,$b))/$u : 0;
}
// 0-100: category 30, title 40, description 10, location 10, date 10
function match_score(array $lost,array $found): int {
  $s=($lost['category_id']==$found['category_id'])?30:0;
  $s+=(int)round(40*min(1,jac($lost['title'],$found['title'])*2));
  $s+=(int)round(10*min(1,jac($lost['description'],$found['description'])*2));
  $s+=(int)round(10*min(1,jac($lost['location'],$found['location'])*2));
  $d=(strtotime($found['event_date'])-strtotime($lost['event_date']))/86400;
  if($d>=-1&&$d<=14)$s+=10;
  return min(100,$s);
}
