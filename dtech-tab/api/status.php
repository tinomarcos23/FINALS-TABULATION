<?php require '../config.php';   // read-only; also feeds the public stage display
$eid=(int)($_GET['event_id']??0);
if(!$eid){$eid=(int)q("SELECT event_id FROM events WHERE status IN('Active','Closed') ORDER BY (status='Active') DESC,event_id DESC LIMIT 1")->fetchColumn();}
$e=$eid?get_event($eid):null;if(!$e)out(['event'=>null]);
$r=['event'=>['id'=>$e['event_id'],'title'=>$e['event_title'],'type'=>$e['event_type'],'status'=>$e['status'],'reveal'=>(int)$e['reveal_winners']]];
if($e['event_type']==='Sports_Tournament'){$r['medals']=medals($eid);}
else{$r['judges']=judge_progress($eid);
  if($e['reveal_winners']){$r['top3']=array_map(fn($x)=>['rank'=>$x['rank'],'no'=>$x['entry_number'],'name'=>$x['contestant_name'],'section'=>$x['grade_section'],'score'=>round($x['average'],2)],array_values(array_filter(ranking($eid),fn($x)=>$x['rank']<=3&&$x['average']>0)));}}
out($r);
