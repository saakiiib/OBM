(() => {
  'use strict';
  const key = 'obm.saved-resources.v17';
  const valid = item => item && typeof item.slug === 'string' && /^[a-z0-9-]{1,255}$/.test(item.slug) && typeof item.title === 'string';
  const read = () => { try { const data = JSON.parse(localStorage.getItem(key) || '[]'); return Array.isArray(data) ? data.filter(valid).slice(0,200) : []; } catch (_) { return []; } };
  const write = data => { try { localStorage.setItem(key,JSON.stringify(data.slice(0,200))); return true; } catch (_) { return false; } };
  const button = document.querySelector('[data-obm-save]');
  if (button) {
    const item = {slug:button.dataset.slug,title:button.dataset.title};
    if (valid(item)) {
      const update = () => { const saved = read().some(x => x.slug === item.slug); button.textContent = saved ? 'Remove from saved resources' : 'Save this resource'; button.setAttribute('aria-pressed',String(saved)); };
      update(); button.hidden = false;
      button.addEventListener('click',() => { const data = read(); const next = data.some(x => x.slug === item.slug) ? data.filter(x => x.slug !== item.slug) : [item,...data]; if (write(next)) update(); else document.getElementById('obm17-save-status').textContent = 'This browser is not allowing local storage.'; });
    }
  }
  const list = document.getElementById('obm17-saved-list');
  if (!list) return;
  const render = () => { list.replaceChildren(); const data=read(); if (!data.length) { const p=document.createElement('p'); p.textContent='No saved resources yet.'; list.append(p); return; }
    data.forEach(item => { const row=document.createElement('p'); row.className='obm17-saved-row';const link=document.createElement('a');link.href='/entry/'+encodeURIComponent(item.slug);link.textContent=item.title;const remove=document.createElement('button');remove.type='button';remove.textContent='Remove';remove.setAttribute('aria-label','Remove '+item.title);remove.addEventListener('click',()=>{if(write(read().filter(x=>x.slug!==item.slug)))render();else remove.textContent='Unable to remove';});row.append(link,remove);list.append(row); }); };
  render();
})();
