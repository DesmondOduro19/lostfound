<?php // run: php tests/matcher_test.php
require __DIR__.'/../matcher.php';
$t=0;$f=0;
function check($name,$ok){global $t,$f;$t++;if(!$ok){$f++;echo "FAIL: $name\n";}}
$lost=['category_id'=>1,'title'=>'Black Samsung phone','description'=>'cracked screen, blue case','location'=>'Science Block','event_date'=>'2026-12-10'];
$same=['category_id'=>1,'title'=>'Samsung phone black','description'=>'blue case cracked','location'=>'Science Block library','event_date'=>'2026-12-11'];
$diff=['category_id'=>4,'title'=>'Red school bag','description'=>'has books','location'=>'Main gate','event_date'=>'2026-12-30'];
check('similar items score >= 50',match_score($lost,$same)>=50);
check('different items score < 50',match_score($lost,$diff)<50);
check('score within 0-100',match_score($lost,$same)<=100 && match_score($lost,$diff)>=0);
check('stop words ignored',toks('the phone of my friend')===['phone','friend']);
echo "$t tests, $f failed\n"; exit($f?1:0);
