/* Live stage display: polls every 5s, read-only */
const scr=document.getElementById('screen'),ttl=document.getElementById('title'),esc=s=>String(s??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
async function tick(){try{const d=await (await fetch('api/status.php?event_id='+scr.dataset.event)).json();
 if(!d.event){scr.innerHTML='<p class="wait">No event is live yet.</p>';return;}ttl.textContent=d.event.title;
 if(d.event.type==='Sports_Tournament'){scr.innerHTML='<table><thead><tr><th>Rank</th><th>Team / section</th><th>Gold</th><th>Silver</th><th>Bronze</th><th>Points</th></tr></thead><tbody>'+d.medals.map((m,i)=>`<tr><td>${i+1}</td><td>${esc(m.contestant_name)}</td><td>${m.g||0}</td><td>${m.s||0}</td><td>${m.b||0}</td><td>${m.pts||0}</td></tr>`).join('')+'</tbody></table>';return;}
 if(d.event.reveal&&d.top3&&d.top3.length){scr.innerHTML='<div class="podium">'+d.top3.map(w=>`<div class="r${w.rank}"><b>${w.rank}</b>${esc(w.name)}<small>${esc(w.section)} &middot; ${w.score.toFixed(2)}</small></div>`).join('')+'</div>';return;}
 scr.innerHTML='<table><thead><tr><th>Judge</th><th>Scores entered</th><th>Ballot</th></tr></thead><tbody>'+(d.judges||[]).map(j=>`<tr><td>${esc(j.full_name)}</td><td>${j.done} of ${j.needed}</td><td>${j.is_locked?'Finalized &#10003;':'Scoring&hellip;'}</td></tr>`).join('')+'</tbody></table>';
}catch(e){}}
tick();setInterval(tick,5000);
