<?php require 'config.php';$u=need('judge');$jid=$u['id'];$eid=(int)($_GET['event_id']??0);
if(!$eid){$ev=q("SELECT e.*,ej.is_locked FROM events e JOIN event_judges ej ON ej.event_id=e.event_id WHERE ej.judge_id=? AND e.status='Active' ORDER BY e.event_id DESC",[$jid])->fetchAll();
 page_head('My events');echo '<h1>My events</h1><div class="grid2">';
 foreach($ev as $e)echo '<a class="card tile" href="judge.php?event_id='.$e['event_id'].'"><h2>'.h($e['event_title']).'</h2><p>'.h($e['department']).'</p><span class="tag '.($e['is_locked']?'closed':'active').'">'.($e['is_locked']?'Ballot locked':'Open for scoring').'</span></a>';
 if(!$ev)echo '<p class="muted">No active events are assigned to you yet.</p>';echo '</div>';page_foot();exit;}
$a=q("SELECT e.*,ej.is_locked FROM events e JOIN event_judges ej ON ej.event_id=e.event_id WHERE e.event_id=? AND ej.judge_id=? AND e.status='Active'",[$eid,$jid])->fetch();
if(!$a){header('Location: judge.php');exit;}
$crit=q('SELECT * FROM event_criteria WHERE event_id=? ORDER BY criteria_id',[$eid])->fetchAll();
$con=q('SELECT * FROM contestants WHERE event_id=? ORDER BY entry_number',[$eid])->fetchAll();
$sc=[];foreach(q('SELECT contestant_id,criteria_id,raw_score FROM judge_scores WHERE judge_id=? AND event_id=?',[$jid,$eid]) as $r)$sc[$r['contestant_id']][$r['criteria_id']]=$r['raw_score'];
$groups=[];foreach($crit as $c)$groups[$c['portion_name']][]=$c;$locked=(int)$a['is_locked'];
page_head($a['event_title']);?>
<p><a href="judge.php">&larr; My events</a></p>
<div class="bar"><h1><?=h($a['event_title'])?></h1><div class="actions"><span id="savestate" class="saved">Saved &#10003;</span>
<button class="btn" id="finalize" <?=$locked?'disabled':''?>><?=$locked?'Ballot locked':'Finalize &amp; Lock Scores'?></button></div></div>
<?php if($locked)echo '<p class="notice">Your ballot is sealed. Ask the Tabulation Chair to unlock it if a correction is needed.</p>';?>
<div class="scroll"><table class="score" id="card" data-event="<?=$eid?>" data-token="<?=csrf()?>" data-locked="<?=$locked?>">
<thead><tr><th rowspan="2">No.</th><th rowspan="2">Contestant</th>
<?php foreach($groups as $p=>$cs)echo '<th colspan="'.count($cs).'">'.h($p?:'Criteria').'</th>';?><th rowspan="2">Total</th></tr>
<tr><?php foreach($crit as $c)echo '<th class="sub">'.h($c['criteria_name']).'<br><small>'.rtrim(rtrim($c['weight_percent'],'0'),'.').'% &middot; max '.rtrim(rtrim($c['max_score'],'0'),'.').'</small></th>';?></tr></thead><tbody>
<?php foreach($con as $c):?><tr data-c="<?=$c['contestant_id']?>"><td><?=$c['entry_number']?></td><td class="name"><?=h($c['contestant_name'])?><br><small><?=h($c['grade_section'])?></small></td>
<?php foreach($crit as $k):?><td><input type="number" inputmode="decimal" step="0.01" min="0" max="<?=$k['max_score']?>" data-k="<?=$k['criteria_id']?>" data-max="<?=$k['max_score']?>" data-w="<?=$k['weight_percent']?>"
 value="<?=isset($sc[$c['contestant_id']][$k['criteria_id']])?h($sc[$c['contestant_id']][$k['criteria_id']]+0):''?>" <?=$locked?'disabled':''?>></td><?php endforeach;?>
<td class="tot">0.00</td></tr><?php endforeach;?></tbody></table></div>
<?php page_foot('<script src="'.BASE.'assets/judge.js"></script>');
