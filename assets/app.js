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
/* Panel: saat + canlı oran akışı */
(function(){
  var clk=document.getElementById('clk');
  if(clk)setInterval(function(){var d=new Date();clk.textContent=('0'+d.getHours()).slice(-2)+':'+('0'+d.getMinutes()).slice(-2)},10000);
  var ob=document.getElementById('ob');if(!ob)return;
  function fmt(v){return Number(v).toFixed(2).replace('.',',')}
  function paint(td,v,o){
    var old=parseFloat(td.dataset.v||'0');td.dataset.v=v;
    var d=o>0?(v-o)/o:0,cl=d>.004?'up':(d<-.004?'dn':'');
    td.classList.remove('up','dn');if(cl)td.classList.add(cl);
    td.querySelector('b').textContent=fmt(v);
    var ch=td.querySelector('.ch');if(!ch){ch=document.createElement('i');ch.className='ch';td.appendChild(ch)}
    ch.textContent=Math.abs(d)<.004?'–':(d>0?'▲':'▼')+(Math.abs(d)*100).toFixed(1).replace('.',',');
    if(old&&Math.abs(old-v)>.001){var f=v>old?'fl-up':'fl-dn';td.classList.remove('fl-up','fl-dn');void td.offsetWidth;td.classList.add(f)}
  }
  function apply(data){
    Object.keys(data.f||{}).forEach(function(id){
      var tr=ob.querySelector('tr[data-id="'+id+'"]');if(!tr)return;
      Object.keys(data.f[id]).forEach(function(k){var td=tr.querySelector('td[data-k="'+k+'"]');if(td)paint(td,data.f[id][k].c,data.f[id][k].o)});
    });
    Object.keys(data.l||{}).forEach(function(id){
      var tr=ob.querySelector('tr[data-id="'+id+'"]');if(!tr)return;var L=data.l[id],sc=tr.querySelectorAll('.ob-sc'),lb=tr.querySelector('.ob-lv');
      if(sc.length===2){[0,1].forEach(function(i){if(sc[i].textContent!=String(L[i])){sc[i].textContent=L[i];sc[i].classList.remove('gl');void sc[i].offsetWidth;sc[i].classList.add('gl')}})}
      if(lb)lb.textContent=L[2];
    });
    var t=document.getElementById('obt');if(t)t.textContent='güncellendi '+(data.t||'').slice(0,5);
  }
  if(window.OL_DEMO){ // önizleme: oranlar küçük adımlarla oynar
    setInterval(function(){
      var tds=ob.querySelectorAll('td.oc[data-v]:not([data-v=""])');if(!tds.length)return;
      for(var i=0;i<3;i++){var td=tds[Math.floor(Math.random()*tds.length)],v=parseFloat(td.dataset.v),o=parseFloat(td.dataset.o||v);
        if(!td.dataset.o)td.dataset.o=o;var nv=Math.max(1.01,Math.round((v+(Math.random()<.5?-1:1)*(.02+Math.random()*.08))*100)/100);paint(td,nv,parseFloat(td.dataset.o))}
      var t=document.getElementById('obt'),d=new Date();if(t)t.textContent='güncellendi '+('0'+d.getHours()).slice(-2)+':'+('0'+d.getMinutes()).slice(-2)+':'+('0'+d.getSeconds()).slice(-2);
    },3500);
    return;
  }
  setInterval(function(){
    if(document.hidden)return;
    fetch('index.php?p=odds_feed&days='+(ob.dataset.days||1),{credentials:'same-origin'}).then(function(r){return r.json()}).then(apply).catch(function(){});
  },30000);
})();

/* Favori yıldızı */
document.addEventListener('click',function(e){
  var b=e.target.closest('[data-fav]');if(!b)return;e.stopPropagation();e.preventDefault();
  var box=document.getElementById('favbox'),mt=document.querySelector('meta[name=csrf]');
  var tok=box?box.dataset.t:(mt?mt.content:''),fid=b.dataset.fid||(box?box.dataset.f:'');if(!tok||!fid)return;
  var fd=new FormData();fd.append('_t',tok);fd.append('f',fid);fd.append('m',b.dataset.fav);fd.append('pr',b.dataset.pr||'');fd.append('n',b.dataset.n||'');
  b.classList.toggle('on');b.classList.remove('pop');void b.offsetWidth;b.classList.add('pop');
  fetch('index.php?p=fav',{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(d){
    if(!d.ok){b.classList.toggle('on');return}
    b.classList.toggle('on',d.on);
    var t=document.createElement('div');t.className='toast';t.textContent=(d.on?'★ Favorilere eklendi: ':'Favoriden çıkarıldı: ')+b.dataset.fav;document.body.appendChild(t);setTimeout(function(){t.remove()},1800);
    var c=document.getElementById('favN');
    if(c){c.textContent=d.count;c.hidden=!d.count}else if(d.count){var a=document.querySelector('.tabbar a[href*="favorites"]');if(a){var s=document.createElement('span');s.className='cnt';s.id='favN';s.textContent=d.count;a.appendChild(s)}}
  }).catch(function(){b.classList.toggle('on')});
},true);
/* Sinyal filtreleri (telefonda hatırlanır) */
(function(){
  var box=document.getElementById('sig'),L=document.getElementById('sigL');if(!box||!L)return;
  var def={p:'0.9',o:'0',g:'',n:'20',v:'',s:'lb'},st=def,open=false;
  try{st=Object.assign({},def,JSON.parse(localStorage.getItem('sigf')||'{}'))}catch(e){}
  var rows=[].slice.call(L.querySelectorAll('.sig-r')),T=document.getElementById('sigT'),N=document.getElementById('sigN'),A=document.getElementById('sigA');
  function run(){
    var p=+st.p,o=+st.o,n=+st.n,shown=0,fx={},k=st.s||'lb';
    rows.sort(function(a,b){return +b.dataset[k]-+a.dataset[k]||+b.dataset.p-+a.dataset.p});rows.forEach(function(r){L.appendChild(r)});
    rows.forEach(function(r){
      var ok=+r.dataset.p>=p-1e-9&&+r.dataset.n>=n&&(!o||+r.dataset.o>=o-1e-9)&&(!st.g||r.dataset.g===st.g)&&(st.v!=='1'||+r.dataset.ev>0.02)&&(st.v!=='a'||r.dataset.a==='1');
      r.classList.toggle('hid',!ok);if(ok){shown++;fx[r.dataset.fid]=1;r.classList.toggle('more',shown>8)}else r.classList.remove('more');
    });
    T.textContent=shown?shown+' sinyal · '+Object.keys(fx).length+' maç':'Uyan sinyal yok';
    N.hidden=!!shown;A.hidden=shown<=8;A.textContent=open?'Daha az göster':'Tümünü göster ('+shown+')';box.classList.toggle('open',open);
    var sm=[];document.querySelectorAll('#sgf .sgf-c').forEach(function(c){[].forEach.call(c.children,function(b){var on=b.dataset.v===String(st[c.dataset.k]);b.classList.toggle('on',on);if(on&&(c.dataset.k==='p'||b.dataset.v!==def[c.dataset.k]))sm.push(b.textContent)})});
    var S=document.getElementById('sgfSum');if(S)S.textContent=sm.join(' · ');
    try{localStorage.setItem('sigf',JSON.stringify(st))}catch(e){}
  }
  document.getElementById('sgf').addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;st[b.parentNode.dataset.k]=b.dataset.v;run()});
  A.addEventListener('click',function(){open=!open;run()});
  run();
})();
/* Maç listesi (Flashscore tarzı): sekmeler, takip yıldızı, canlı skor */
(function(){
  var fs=document.getElementById('fs');if(!fs)return;
  var rows=[].slice.call(fs.querySelectorAll('.fs-r')),cur=new URLSearchParams(location.search).get('f')||'all';
  var pins={};try{pins=JSON.parse(localStorage.getItem('pins')||'{}')}catch(e){}
  function filt(){
    var shown=0;
    var qq=(document.getElementById('fsQ')||{}).value;qq=(qq||'').toLocaleLowerCase('tr').trim();
    rows.forEach(function(r){var st=r.dataset.st,ok=(cur==='all'||(cur==='odds'?r.dataset.o==='1':st===cur))&&(!qq||(r.dataset.q||'').indexOf(qq)>-1);r.hidden=!ok;if(ok)shown++});
    fs.querySelectorAll('.fs-lg').forEach(function(g){g.hidden=!g.querySelector('.fs-r:not([hidden])')});
    fs.classList.toggle('show-odds',cur==='odds');
    document.getElementById('fsNone').hidden=!!shown||!rows.length;
    [].forEach.call(document.querySelectorAll('#fsTabs button'),function(b){b.classList.toggle('on',b.dataset.f===cur)});
    pinList();
  }
  function pinList(){
    var L=document.getElementById('fsPinL'),box=document.getElementById('fsPins');L.innerHTML='';var n=0;
    rows.forEach(function(r){var on=!!pins[r.dataset.id];r.querySelector('.fs-pin').classList.toggle('on',on);r.querySelector('.fs-pin').textContent=on?'★':'☆';
      if(on&&!r.hidden){var c=r.cloneNode(true);c.dataset.clone=1;L.appendChild(c);n++}});
    box.hidden=!n;
  }
  document.getElementById('fsTabs').addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;cur=b.dataset.f;filt();
    try{var q=new URLSearchParams(location.search);if(cur==='all')q.delete('f');else q.set('f',cur);history.replaceState(null,'',location.pathname+(q.toString()?'?'+q:''))}catch(x){}});
  fs.addEventListener('click',function(e){var b=e.target.closest('.fs-pin');if(!b)return;e.preventDefault();e.stopPropagation();
    var id=b.dataset.pin;if(pins[id])delete pins[id];else pins[id]=1;try{localStorage.setItem('pins',JSON.stringify(pins))}catch(x){}pinList()});
  var q=document.getElementById('fsQ');if(q)q.addEventListener('input',filt);
  filt();
  if(fs.dataset.live!=='1')return;
  function upd(d){
    var c={live:0,ft:0,ns:0};
    rows.forEach(function(r){var v=d.l[r.dataset.id];
      if(v){var st=v[3]!==null?'live':(['FT','AET','PEN'].indexOf(v[0])>=0?'ft':(['PST','CANC','ABD','AWD','WO'].indexOf(v[0])>=0?'off':'ns'));
        if(st!==r.dataset.st){r.dataset.st=st;r.className='fs-r st-'+st}
        var tm=r.querySelector('.fs-tm');if(st==='live')tm.innerHTML='<b>'+v[3]+'</b>';else if(st==='ft')tm.textContent='MS';
        var sc=r.querySelectorAll('.fs-sc b');
        if(v[1]!==null){[1,2].forEach(function(i){var t=String(v[i]);if(sc[i-1].textContent!==t){if(sc[i-1].textContent!==''){r.classList.remove('goal');void r.offsetWidth;r.classList.add('goal')}sc[i-1].textContent=t}})}
      }
      if(c[r.dataset.st]!==undefined)c[r.dataset.st]++;
    });
    Object.keys(c).forEach(function(k){var e=document.getElementById('fsc-'+k);if(e)e.textContent=c[k]});
    filt();
  }
  setInterval(function(){if(document.hidden)return;fetch('index.php?p=live_feed',{credentials:'same-origin'}).then(function(r){return r.json()}).then(upd).catch(function(){})},30000);
})();
/* Canlı sinyaller: 30 sn'de bir yenile, filtreyi koru */
(function(){
  if(!document.getElementById('lsig'))return;
  var st={p:'0.8',o:'0'};try{st=Object.assign(st,JSON.parse(localStorage.getItem('lsigf2')||'{}'))}catch(e){}
  function run(){
    var box=document.getElementById('lsig');if(!box)return;var rows=box.querySelectorAll('.ls-r'),n=0,fx={};
    [].forEach.call(rows,function(r){var ok=+r.dataset.p>=+st.p-1e-9&&(!+st.o||+r.dataset.o>=+st.o-1e-9);r.classList.toggle('hid',!ok);if(ok){n++;fx[r.dataset.fid]=1}});
    var T=document.getElementById('lsT');if(T&&rows.length)T.textContent=n?n+' anlık sinyal · '+Object.keys(fx).length+' maç':'Filtreye uyan canlı sinyal yok';
    var N=document.getElementById('lsN');if(N)N.hidden=!!n||!rows.length;
    var sm=[];box.querySelectorAll('#lsgf .sgf-c').forEach(function(c){[].forEach.call(c.children,function(b){var on=b.dataset.v===String(st[c.dataset.k]);b.classList.toggle('on',on);if(on&&(c.dataset.k==='p'||b.dataset.v!=='0'))sm.push(b.textContent)})});
    var S=document.getElementById('lsgfSum');if(S)S.textContent=sm.join(' · ');
    try{localStorage.setItem('lsigf2',JSON.stringify(st))}catch(e){}
  }
  document.addEventListener('click',function(e){var b=e.target.closest('#lsgf button');if(!b)return;st[b.parentNode.dataset.k]=b.dataset.v;run()});
  run();
  setInterval(function(){if(document.hidden)return;fetch('index.php?p=live_sig',{credentials:'same-origin'}).then(function(r){return r.text()}).then(function(h){
    var box=document.getElementById('lsig');if(!box||h.indexOf('id="lsig"')<0)return;var t=document.createElement('div');t.innerHTML=h;box.replaceWith(t.firstElementChild);run()}).catch(function(){})},30000);
})();
/* Tüm oranlar: pazar arama */
(function(){
  var q=document.getElementById('aoQ');if(!q)return;
  q.addEventListener('input',function(){var v=q.value.toLocaleLowerCase('tr').trim(),n=0;
    document.querySelectorAll('#ao .ao-m').forEach(function(m){var ok=!v||m.dataset.q.indexOf(v)>-1||m.textContent.toLocaleLowerCase('tr').indexOf(v)>-1;m.hidden=!ok;if(ok){n++;if(v)m.open=true}});
    document.getElementById('aoN').hidden=!!n});
})();
