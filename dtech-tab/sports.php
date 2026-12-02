<?php require 'config.php';$u=need(['scorer','admin']);
$eid=(int)($_GET['event_id']??0);$e=$eid?get_event($eid):null;
if(!$e||$e['event_type']!=='Sports_Tournament'){
 $ev=q("SELECT * FROM events WHERE event_type='Sports_Tournament' AND status<>'Draft' ORDER BY event_id DESC")->fetchAll();
 page_head('Sports events');echo '<h1>Sports events</h1><div class="grid2">';
 foreach($ev as $x)echo '<a class="card tile" href="sports.php?event_id='.$x['event_id'].'"><h2>'.h($x['event_title']).'</h2><span class="tag '.strtolower($x['status']).'">'.$x['status'].'</span></a>';
 if(!$ev)echo '<p class="muted">No active sports tournament. The Tabulation Chair must create and activate one.</p>';echo '</div>';page_foot();exit;}
$pts=['Gold'=>3,'Silver'=>2,'Bronze'=>1];
if($_SERVER['REQUEST_METHOD']==='POST'){check_csrf();$me='Location: sports.php?event_id='.$eid;
 if($e['status']==='Active'){
  if($_POST['a']==='add'&&isset($pts[$_POST['medal']])&&q('SELECT 1 FROM contestants WHERE contestant_id=? AND event_id=?',[(int)$_POST['cid'],$eid])->fetch()){
   q('INSERT INTO sports_standings(event_id,contestant_id,sport_category,medal,points_earned) VALUES(?,?,?,?,?)',[$eid,(int)$_POST['cid'],trim($_POST['sport']),$_POST['medal'],$pts[$_POST['medal']]]);flash('Medal recorded.');}
  if($_POST['a']==='del')q('DELETE FROM sports_standings WHERE standing_id=? AND event_id=?',[(int)$_POST['sid'],$eid]);}
 header($me);exit;}
$con=q('SELECT * FROM contestants WHERE event_id=? ORDER BY contestant_name',[$eid])->fetchAll();
$log=q('SELECT s.*,c.contestant_name FROM sports_standings s JOIN contestants c USING(contestant_id) WHERE s.event_id=? ORDER BY standing_id DESC LIMIT 30',[$eid])->fetchAll();
page_head($e['event_title']);?>
<div class="bar"><h1><?=h($e['event_title'])?> <span class="tag <?=strtolower($e['status'])?>"><?=$e['status']?></span></h1>
<div class="actions"><a class="btn ghost" href="report.php?event_id=<?=$eid?>" target="_blank">Print medal tally</a></div></div>
<?php if($e['status']==='Active'):?>
<form method="post" class="card inline"><?=csrf_field()?><input type="hidden" name="a" value="add">
<input name="sport" list="sports" placeholder="Sport / category (e.g. Basketball Boys)" required>
<datalist id="sports"><?php foreach(q('SELECT DISTINCT sport_category FROM sports_standings WHERE event_id=?',[$eid]) as $s)echo '<option value="'.h($s['sport_category']).'">';?></datalist>
<select name="cid" required><option value="">Team / section</option><?php foreach($con as $c)echo '<option value="'.$c['contestant_id'].'">'.h($c['contestant_name']).'</option>';?></select>
<select name="medal"><option>Gold</option><option>Silver</option><option>Bronze</option></select><button class="btn">Record medal</button></form><?php endif;?>
<div class="grid2"><section class="card"><h2>Medal standings</h2><div id="medals" data-event="<?=$eid?>"></div></section>
<section class="card"><h2>Recent entries</h2><table><tbody><?php foreach($log as $l):?><tr><td><?=h($l['sport_category'])?></td><td><?=h($l['contestant_name'])?></td><td><span class="medal <?=strtolower($l['medal'])?>"><?=$l['medal']?></span></td>
<td class="r"><?php if($e['status']==='Active'):?><form method="post"><?=csrf_field()?><input type="hidden" name="a" value="del"><input type="hidden" name="sid" value="<?=$l['standing_id']?>"><button class="link">Undo</button></form><?php endif;?></td></tr>
<?php endforeach;if(!$log)echo '<tr><td class="muted">No medals recorded yet.</td></tr>';?></tbody></table></section></div>
<?php page_foot();
