<?php require 'config.php';need('admin');
$id=(int)($_GET['id']??0);$e=get_event($id);if(!$e){header('Location: index.php');exit;}
$sports=$e['event_type']==='Sports_Tournament';$draft=$e['status']==='Draft';
if($_SERVER['REQUEST_METHOD']==='POST'){check_csrf();$a=$_POST['a']??'';$me='Location: event.php?id='.$id;
 if($a==='criteria'&&$draft){$rows=[];$sum=0;
  foreach($_POST['portion']??[] as $i=>$p){$n=trim($_POST['cname'][$i]);if($n==='')continue;$w=round((float)$_POST['weight'][$i],2);$m=(float)$_POST['max'][$i];
   if($w<=0||$m<=0){flash('Weights and max scores must be above zero.');header($me);exit;}$rows[]=[trim($p),$n,$w,$m];$sum+=$w;}
  if(abs($sum-100)>0.001){flash('Weights add up to '.number_format($sum,2).'%. They must total exactly 100.00%. Nothing was saved.');header($me);exit;}
  db()->beginTransaction();q('DELETE FROM event_criteria WHERE event_id=?',[$id]);
  foreach($rows as $r)q('INSERT INTO event_criteria(event_id,portion_name,criteria_name,weight_percent,max_score) VALUES(?,?,?,?,?)',[$id,...$r]);
  db()->commit();flash('Rubric saved (100.00%).');header($me);exit;}
 if($a==='contestant'&&$draft){q('INSERT INTO contestants(event_id,entry_number,contestant_name,lrn,grade_section) VALUES(?,?,?,?,?)',[$id,(int)$_POST['no'],trim($_POST['name']),trim($_POST['lrn'])?:null,trim($_POST['section'])?:null]);header($me);exit;}
 if($a==='delc'&&$draft){q('DELETE FROM contestants WHERE contestant_id=? AND event_id=?',[(int)$_POST['cid'],$id]);header($me);exit;}
 if($a==='judges'&&$draft){q('DELETE FROM event_judges WHERE event_id=?',[$id]);foreach($_POST['judge']??[] as $j)q('INSERT INTO event_judges(event_id,judge_id) VALUES(?,?)',[$id,(int)$j]);flash('Board of judges saved.');header($me);exit;}
 if($a==='unlock'){q('UPDATE event_judges SET is_locked=0,locked_at=NULL WHERE event_id=? AND judge_id=?',[$id,(int)$_POST['jid']]);flash('Ballot unlocked. The judge can edit again.');header($me);exit;}
 if($a==='activate'&&$draft){$err=[];
  if(!q('SELECT COUNT(*) FROM contestants WHERE event_id=?',[$id])->fetchColumn())$err[]='Register at least one contestant.';
  if(!$sports){if(abs(weight_sum($id)-100)>0.001)$err[]='Criteria weights must total 100.00%.';
   if(!q('SELECT COUNT(*) FROM event_judges WHERE event_id=?',[$id])->fetchColumn())$err[]='Assign at least one judge.';}
  if($err){flash(implode(' ',$err));}else{q("UPDATE events SET status='Active' WHERE event_id=?",[$id]);flash('Event is active.');}header($me);exit;}
 if($a==='close'){q("UPDATE events SET status='Closed' WHERE event_id=?",[$id]);header($me);exit;}
 if($a==='reveal'){$on=(int)$_POST['on'];
  if($on&&!$sports&&q('SELECT COUNT(*) FROM event_judges WHERE event_id=? AND is_locked=0',[$id])->fetchColumn()){flash('Every judge must finalize their ballot before revealing winners.');header($me);exit;}
  q('UPDATE events SET reveal_winners=? WHERE event_id=?',[$on,$id]);header($me);exit;}
}
$e=get_event($id);$crit=q('SELECT * FROM event_criteria WHERE event_id=? ORDER BY criteria_id',[$id])->fetchAll();
$con=q('SELECT * FROM contestants WHERE event_id=? ORDER BY entry_number',[$id])->fetchAll();
$judges=q("SELECT * FROM users WHERE role='judge' ORDER BY full_name")->fetchAll();
$assigned=array_column(q('SELECT judge_id FROM event_judges WHERE event_id=?',[$id])->fetchAll(),'judge_id');
page_head($e['event_title']);?>
<p><a href="index.php">&larr; All events</a></p>
<div class="bar"><h1><?=h($e['event_title'])?> <span class="tag <?=strtolower($e['status'])?>"><?=$e['status']?></span></h1>
<div class="actions">
<?php if($draft):?><form method="post"><?=csrf_field()?><input type="hidden" name="a" value="activate"><button class="btn">Activate event</button></form>
<?php else:?><a class="btn ghost" href="report.php?event_id=<?=$id?>" target="_blank">Print tabulation sheet</a>
<a class="btn ghost" href="display.php?event_id=<?=$id?>" target="_blank">Stage display</a>
<form method="post"><?=csrf_field()?><input type="hidden" name="a" value="reveal"><input type="hidden" name="on" value="<?=$e['reveal_winners']?0:1?>"><button class="btn"><?=$e['reveal_winners']?'Hide winners':'Reveal Top 3'?></button></form>
<?php if($e['status']==='Active'):?><form method="post" onsubmit="return confirm('Close this event?')"><?=csrf_field()?><input type="hidden" name="a" value="close"><button class="btn ghost">Close event</button></form><?php endif;endif;?></div></div>
<?php if(!$sports):?>
<section class="card"><h2>Judging rubric</h2>
<form method="post" id="rubric" data-locked="<?=$draft?0:1?>"><?=csrf_field()?><input type="hidden" name="a" value="criteria">
<table><thead><tr><th>Portion</th><th>Criterion</th><th>Weight %</th><th>Max score</th><th></th></tr></thead><tbody id="rows">
<?php foreach($crit?:[['portion_name'=>'','criteria_name'=>'','weight_percent'=>'','max_score'=>100]] as $c):?>
<tr><td><input name="portion[]" value="<?=h($c['portion_name'])?>" placeholder="e.g. Runway"></td><td><input name="cname[]" value="<?=h($c['criteria_name'])?>" required></td>
<td><input type="number" class="w" name="weight[]" step="0.01" min="0.01" max="100" value="<?=h($c['weight_percent'])?>" required></td>
<td><input type="number" name="max[]" step="0.01" min="1" value="<?=h($c['max_score'])?>" required></td><td><button type="button" class="link rm">Remove</button></td></tr>
<?php endforeach;?></tbody><tfoot><tr><td colspan="2"><button type="button" class="btn ghost" id="addrow">Add criterion</button></td><td colspan="3"><strong id="total">0.00%</strong> <span id="totalmsg"></span></td></tr></tfoot></table>
<?php if($draft):?><button class="btn" id="saverubric">Save rubric</button><?php else:?><p class="muted">The rubric is locked while the event is <?=strtolower($e['status'])?>.</p><?php endif;?></form></section>
<section class="card"><h2>Board of judges</h2>
<form method="post"><?=csrf_field()?><input type="hidden" name="a" value="judges"><div class="checks">
<?php foreach($judges as $j):?><label><input type="checkbox" name="judge[]" value="<?=$j['user_id']?>" <?=in_array($j['user_id'],$assigned)?'checked':''?> <?=$draft?'':'disabled'?>> <?=h($j['full_name'])?></label><?php endforeach;?></div>
<?php if($draft)echo '<button class="btn">Save judges</button>';?></form></section>
<?php endif;?>
<section class="card"><h2><?=$sports?'Participating teams / sections':'Contestants'?></h2>
<table><thead><tr><th>No.</th><th>Name</th><th>LRN</th><th>Grade &amp; section</th><th></th></tr></thead><tbody>
<?php foreach($con as $c):?><tr><td><?=$c['entry_number']?></td><td><?=h($c['contestant_name'])?></td><td><?=h($c['lrn'])?></td><td><?=h($c['grade_section'])?></td>
<td class="r"><?php if($draft):?><form method="post"><?=csrf_field()?><input type="hidden" name="a" value="delc"><input type="hidden" name="cid" value="<?=$c['contestant_id']?>"><button class="link">Remove</button></form><?php endif;?></td></tr>
<?php endforeach;?></tbody></table>
<?php if($draft):?><form method="post" class="inline"><?=csrf_field()?><input type="hidden" name="a" value="contestant">
<input type="number" name="no" min="1" value="<?=count($con)+1?>" required title="Entry number"><input name="name" placeholder="Individual, pair, or section name" required>
<input name="lrn" placeholder="LRN (optional)"><input name="section" placeholder="Grade &amp; section"><button class="btn">Add</button></form><?php endif;?></section>
<?php if($sports):?><p><a class="btn" href="sports.php?event_id=<?=$id?>">Open medal scoring</a></p>
<?php elseif($e['status']!=='Draft'):?><section class="card"><h2>Judge progress</h2><div id="progress" data-event="<?=$id?>" data-token="<?=csrf()?>"></div></section><?php endif;?>
<?php page_foot();
