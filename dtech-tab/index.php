<?php require 'config.php';$u=user();if(!$u){header('Location: login.php');exit;}
if($u['role']==='judge'){header('Location: judge.php');exit;}
if($u['role']==='scorer'){header('Location: sports.php');exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){check_csrf();
  if(($_POST['a']??'')==='event'){q('INSERT INTO events(event_title,event_type,department) VALUES(?,?,?)',[trim($_POST['title']),$_POST['type']==='Sports_Tournament'?'Sports_Tournament':'Criteria_Judging',trim($_POST['dept'])]);header('Location: event.php?id='.db()->lastInsertId());exit;}
  if($_POST['a']==='user'){try{q('INSERT INTO users(full_name,username,password_hash,role) VALUES(?,?,?,?)',[trim($_POST['name']),trim($_POST['username']),password_hash($_POST['password'],PASSWORD_DEFAULT),in_array($_POST['role'],['judge','scorer','admin'])?$_POST['role']:'judge']);flash('Account created.');}catch(PDOException $e){flash('That username is already taken.');}header('Location: index.php');exit;}
  if($_POST['a']==='del'){q('DELETE FROM events WHERE event_id=?',[(int)$_POST['id']]);flash('Event deleted.');header('Location: index.php');exit;}
}
need('admin');
$ev=q('SELECT * FROM events ORDER BY event_id DESC')->fetchAll();
page_head('Events');?>
<h1>Events</h1>
<table><thead><tr><th>Event</th><th>Type</th><th>Department</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach($ev as $e):?><tr><td><a href="event.php?id=<?=$e['event_id']?>"><?=h($e['event_title'])?></a></td>
<td><?=$e['event_type']==='Sports_Tournament'?'Sports tournament':'Criteria judging'?></td><td><?=h($e['department'])?></td>
<td><span class="tag <?=strtolower($e['status'])?>"><?=$e['status']?></span></td>
<td class="r"><form method="post" onsubmit="return confirm('Delete this event and all its scores?')"><?=csrf_field()?><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?=$e['event_id']?>"><button class="link">Delete</button></form></td></tr>
<?php endforeach; if(!$ev)echo '<tr><td colspan="5" class="muted">No events yet. Create the first one below.</td></tr>';?></tbody></table>
<div class="grid2">
<form method="post" class="card"><?=csrf_field()?><input type="hidden" name="a" value="event"><h2>New event</h2>
<label>Event title<input name="title" required placeholder="Eco Modelo 2026"></label>
<label>Type<select name="type"><option value="Criteria_Judging">Criteria judging (Eco Modelo, El Fili, Career Day)</option><option value="Sports_Tournament">Sports tournament (Intramurals)</option></select></label>
<label>Department<input name="dept" placeholder="Senior High School"></label><button class="btn">Create event</button></form>
<form method="post" class="card"><?=csrf_field()?><input type="hidden" name="a" value="user"><h2>New account</h2>
<label>Full name<input name="name" required></label><label>Username<input name="username" required></label>
<label>Password<input type="password" name="password" required minlength="6"></label>
<label>Role<select name="role"><option value="judge">Judge</option><option value="scorer">Sports scorer</option><option value="admin">Tabulation chair</option></select></label><button class="btn">Create account</button></form></div>
<p class="muted"><a href="display.php" target="_blank">Open live stage display</a></p>
<?php page_foot();
