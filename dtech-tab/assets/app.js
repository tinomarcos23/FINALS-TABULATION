/* Admin: rubric builder (live 100% check) + judge progress polling every 5s */
(function(){
const rows=document.getElementById('rows');
if(rows){
  const form=document.getElementById('rubric'),tot=document.getElementById('total'),msg=document.getElementById('totalmsg'),btn=document.getElementById('saverubric');
  const sum=()=>[...rows.querySelectorAll('.w')].reduce((a,i)=>a+(parseFloat(i.value)||0),0);
  function calc(){const s=Math.round(sum()*100)/100,ok=Math.abs(s-100)<0.005;tot.textContent=s.toFixed(2)+'%';tot.className=ok?'ok':'bad';
    msg.textContent=ok?'Ready to save.':(s<100?(100-s).toFixed(2)+'% still to assign.':(s-100).toFixed(2)+'% over. Reduce a weight.');if(btn)btn.disabled=!ok;}
  rows.addEventListener('input',calc);
  rows.addEventListener('click',e=>{if(e.target.classList.contains('rm')&&rows.rows.length>1){e.target.closest('tr').remove();calc();}});
  document.getElementById('addrow').onclick=()=>{const t=rows.rows[rows.rows.length-1].cloneNode(true);t.querySelectorAll('input').forEach(i=>i.value=i.name==='max[]'?100:(i.name==='portion[]'?rows.rows[rows.rows.length-1].querySelector('input').value:''));rows.appendChild(t);calc();};
  if(form.dataset.locked==='1')form.querySelectorAll('input,button').forEach(x=>x.disabled=true);
  calc();
}
const box=document.getElementById('progress');
if(box){
  const esc=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  async function poll(){try{const d=await (await fetch('api/status.php?event_id='+box.dataset.event)).json();
    box.innerHTML='<table><thead><tr><th>Judge</th><th>Progress</th><th>Ballot</th><th></th></tr></thead><tbody>'+(d.judges||[]).map(j=>{
      const p=j.needed?Math.round(100*j.done/j.needed):0;
      return `<tr><td>${esc(j.full_name)}</td><td><div class="bar-meter"><i style="width:${p}%"></i></div><small>${j.done} of ${j.needed} scores</small></td><td>${j.is_locked?'<span class="tag closed">Locked '+esc(j.locked_at||'')+'</span>':'<span class="tag">Scoring</span>'}</td>
      <td class="r">${j.is_locked?`<form method="post" action="event.php?id=${box.dataset.event}"><input type="hidden" name="_t" value="${box.dataset.token}"><input type="hidden" name="a" value="unlock"><input type="hidden" name="jid" value="${j.judge_id}"><button class="link">Unlock ballot</button></form>`:''}</td></tr>`}).join('')+'</tbody></table>';
  }catch(e){}}
  poll();setInterval(poll,5000);
}
const med=document.getElementById('medals');
if(med){const load=async()=>{try{const d=await (await fetch('api/status.php?event_id='+med.dataset.event)).json();
  med.innerHTML='<table><thead><tr><th>Team</th><th>G</th><th>S</th><th>B</th><th>Pts</th></tr></thead><tbody>'+(d.medals||[]).map(m=>`<tr><td>${m.contestant_name.replace(/</g,'&lt;')}</td><td>${m.g||0}</td><td>${m.s||0}</td><td>${m.b||0}</td><td>${m.pts||0}</td></tr>`).join('')+'</tbody></table>';}catch(e){}};load();setInterval(load,5000);}
})();
