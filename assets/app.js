function toggleTheme(){var d=document.documentElement,n=d.dataset.theme==='dark'?'light':'dark';d.dataset.theme=n;try{localStorage.setItem('theme',n)}catch(e){}}
function filterRows(q){q=(q||'').toLocaleLowerCase('tr').trim();var any=false;
  document.querySelectorAll('[data-group]').forEach(function(g){var v=false;g.querySelectorAll('[data-q]').forEach(function(r){var ok=!q||r.dataset.q.indexOf(q)>-1;r.hidden=!ok;if(ok)v=true;});g.hidden=!v;if(v)any=true;});
  var n=document.getElementById('none');if(n)n.hidden=any;}
document.addEventListener('click',function(e){
  var c=e.target.closest('[data-copy]');
  if(c){var t=c.dataset.copy;(navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).then(function(){c.textContent='Kopyalandı'},function(){prompt('Linki kopyala:',t)});}
});
document.addEventListener('submit',function(e){var f=e.target.closest('[data-confirm]');if(f&&!confirm(f.dataset.confirm))e.preventDefault();});
document.querySelectorAll('.imp').forEach(function(box){
  var run=box.querySelector('.run'),log=box.querySelector('.log'),pb=box.querySelector('.pb');if(!run)return;
  run.addEventListener('click',function(){
    var L=[].map.call(box.querySelectorAll('input[name=lg]:checked'),function(i){return i.value}),S=[].map.call(box.querySelectorAll('input[name=se]:checked'),function(i){return i.value});
    var jobs=[];L.forEach(function(l){S.forEach(function(s){jobs.push([l,s])})});
    if(!jobs.length)return;run.disabled=true;log.hidden=false;log.innerHTML='';var i=0,ok=0;
    (function next(){
      if(i>=jobs.length){run.disabled=false;log.insertAdjacentHTML('beforeend','<div><b>Bitti: '+ok+'/'+jobs.length+'</b></div>');return;}
      var j=jobs[i++],fd=new FormData();fd.append('league',j[0]);fd.append('season',j[1]);fd.append('src',box.dataset.src||'fd');fd.append('_t',box.dataset.t);
      var row=document.createElement('div');row.textContent='… '+j[0]+' '+j[1];log.appendChild(row);log.scrollTop=log.scrollHeight;
      fetch('index.php?p=admin_import',{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json()})
        .then(function(d){if(d.ok)ok++;row.textContent=(d.ok?'✓ ':'✗ ')+j[0]+' '+j[1]+' — '+d.msg})
        .catch(function(){row.textContent='✗ '+j[0]+' '+j[1]+' — bağlantı hatası'})
        .finally(function(){pb.style.width=Math.round(i/jobs.length*100)+'%';next()});
    })();
  });
});
function sxFilter(lb){var rows=document.querySelectorAll('.xl-list tbody tr'),n=0,af=document.getElementById('af');
  document.querySelectorAll('[data-f]').forEach(function(b){b.classList.toggle('on',!!lb&&b.dataset.f===lb)});
  rows.forEach(function(r){var ok=!lb||r.dataset.m.indexOf('|'+lb+'|')>-1;r.hidden=!ok;if(ok)n++});
  var c=document.getElementById('cnt');if(c)c.textContent=lb?n+' / '+rows.length+' maç':rows.length+' maç';
  if(af){af.hidden=!lb;document.getElementById('afl').textContent=lb||''}
  if(lb){var l=document.getElementById('liste');if(l)l.scrollIntoView({behavior:'smooth',block:'start'})}}
document.addEventListener('click',function(e){var b=e.target.closest('[data-f]');if(!b)return;sxFilter(b.classList.contains('on')?null:b.dataset.f)});
