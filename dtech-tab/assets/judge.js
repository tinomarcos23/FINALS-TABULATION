/* Judge scorecard: debounced auto-save (Saved ✓), live totals, finalize & lock */
(function(){
const card=document.getElementById('card'),st=document.getElementById('savestate'),fin=document.getElementById('finalize');
const H={'Content-Type':'application/json','X-CSRF':card.dataset.token},timers={};let pending=0;
function total(tr){let t=0;tr.querySelectorAll('input').forEach(i=>{const v=parseFloat(i.value);if(!isNaN(v))t+=v/i.dataset.max*i.dataset.w;});tr.querySelector('.tot').textContent=t.toFixed(2);}
function state(c,t){st.className='saved '+c;st.textContent=t;}
async function save(i){const tr=i.closest('tr');pending++;state('busy','Saving…');
  try{const r=await fetch('api/save_score.php',{method:'POST',headers:H,body:JSON.stringify({event_id:card.dataset.event,contestant_id:tr.dataset.c,criteria_id:i.dataset.k,raw_score:i.value})});
    const d=await r.json();if(!d.ok)throw new Error(d.error);i.classList.remove('bad');if(--pending===0)state('','Saved ✓');}
  catch(e){pending--;i.classList.add('bad');state('fail','Not saved: '+e.message);}}
card.querySelectorAll('tbody tr').forEach(total);
card.addEventListener('input',e=>{const i=e.target;if(i.tagName!=='INPUT')return;total(i.closest('tr'));
  const v=parseFloat(i.value);if(i.value!==''&&(v<0||v>+i.dataset.max)){i.classList.add('bad');state('fail','Score must be 0 to '+i.dataset.max);return;}
  i.classList.remove('bad');state('busy','Saving…');clearTimeout(timers[i.dataset.k+i.closest('tr').dataset.c]);timers[i.dataset.k+i.closest('tr').dataset.c]=setTimeout(()=>save(i),600);});
fin.addEventListener('click',async()=>{if(pending||document.querySelector('.score input.bad'))return alert('Wait until all scores show Saved ✓ and fix any red cells.');
  if(!confirm('Finalize and lock your ballot? You will not be able to edit scores afterwards.'))return;
  const d=await (await fetch('api/lock.php',{method:'POST',headers:H,body:JSON.stringify({event_id:card.dataset.event})})).json();
  if(d.ok)location.reload();else alert(d.error||'Could not lock the ballot.');});
})();
