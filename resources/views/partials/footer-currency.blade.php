{{-- Compact currency converter for the footer (moved from the home page). Rates load when the footer comes into view. --}}
<style>
.gsfcur{margin-top:24px!important;padding:16px!important;border-radius:12px!important;background:rgba(255,255,255,0.05)!important;border:1px solid rgba(255,255,255,0.08)!important}
.gsfcur-form{display:flex!important;gap:8px!important;margin-bottom:10px!important}
.gsfcur-amount{flex:1!important;min-width:0!important;background:#fff!important;border:none!important;border-radius:8px!important;padding:8px 10px!important;font-size:15px!important;font-weight:700!important;color:#0f1923!important}
.gsfcur-select{background:#fff!important;border:none!important;border-radius:8px!important;padding:8px 6px!important;font-size:14px!important;font-weight:600!important;color:#0f1923!important;cursor:pointer!important}
.gsfcur-row{display:flex!important;justify-content:space-between!important;align-items:center!important;padding:5px 0!important;border-bottom:1px solid rgba(255,255,255,0.06)!important;font-size:14px!important}
.gsfcur-row:last-child{border-bottom:none!important}
.gsfcur-code{color:rgba(255,255,255,0.75)!important;font-weight:600!important}
.gsfcur-val{color:#2ec4a9!important;font-weight:700!important;font-variant-numeric:tabular-nums!important}
.gsfcur-msg{color:rgba(255,255,255,0.45)!important;font-size:13px!important;padding:6px 0!important}
.gsfcur-updated{color:rgba(255,255,255,0.3)!important;font-size:11px!important;margin-top:8px!important}
</style>
<div class="gsfcur" id="gsFooterCurrency">
  <p class="gsfooter-col-title">Конвертер валют</p>
  <div class="gsfcur-form">
    <input type="number" class="gsfcur-amount" id="gsfcAmount" value="1" min="0" aria-label="Сумма">
    <select class="gsfcur-select" id="gsfcFrom" aria-label="Валюта">
      <option value="AZN">🇦🇿 AZN</option>
      <option value="RUB">🇷🇺 RUB</option>
      <option value="USD">🇺🇸 USD</option>
      <option value="EUR">🇪🇺 EUR</option>
      <option value="TRY">🇹🇷 TRY</option>
      <option value="KZT">🇰🇿 KZT</option>
      <option value="GEL">🇬🇪 GEL</option>
      <option value="UZS">🇺🇿 UZS</option>
    </select>
  </div>
  <div id="gsfcTable"><div class="gsfcur-msg">Загрузка...</div></div>
  <div class="gsfcur-updated" id="gsfcUpdated"></div>
</div>
<script>
(function(){
  var box=document.getElementById('gsFooterCurrency');
  if(!box)return;
  var rates={},loaded=false;
  var list=[['AZN','🇦🇿'],['RUB','🇷🇺'],['USD','🇺🇸'],['EUR','🇪🇺'],['TRY','🇹🇷'],['KZT','🇰🇿'],['GEL','🇬🇪'],['UZS','🇺🇿']];
  var amountEl=document.getElementById('gsfcAmount'),fromEl=document.getElementById('gsfcFrom'),table=document.getElementById('gsfcTable');
  function fmt(v,code){
    var dec=(code==='KZT'||code==='UZS'||code==='RUB')?0:2;
    if(Math.abs(v)<1&&v!==0)dec=4;
    var p=Number(v).toFixed(dec).split('.');
    return p[0].replace(/\B(?=(\d{3})+(?!\d))/g,' ')+(p[1]?'.'+p[1]:'');
  }
  function calc(){
    var amount=parseFloat(amountEl.value)||0,from=fromEl.value;
    if(!rates[from])return;
    table.innerHTML=list.filter(function(c){return c[0]!==from;}).map(function(c){
      var r=rates[c[0]]?fmt(amount/rates[from]*rates[c[0]],c[0]):'—';
      return '<div class="gsfcur-row"><span class="gsfcur-code">'+c[1]+' '+c[0]+'</span><span class="gsfcur-val">'+r+'</span></div>';
    }).join('');
  }
  function load(){
    if(loaded)return;loaded=true;
    fetch('/api/exchange-rates',{headers:{'Accept':'application/json'}})
      .then(function(r){if(!r.ok)throw new Error(r.status);return r.json();})
      .then(function(data){
        var d=data._date||'';delete data._date;delete data._source;
        rates=data;
        if(!rates[fromEl.value]){table.innerHTML='<div class="gsfcur-msg">Не удалось загрузить курсы</div>';return;}
        calc();
        var p=d.split('-');
        document.getElementById('gsfcUpdated').textContent=p.length===3?('Курс ЦБ Азербайджана на '+p[2]+'.'+p[1]+'.'+p[0]+', ориентировочно'):'';
      })
      .catch(function(){table.innerHTML='<div class="gsfcur-msg">Не удалось загрузить курсы</div>';});
  }
  amountEl.addEventListener('input',calc);
  fromEl.addEventListener('change',calc);
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){if(es[0].isIntersecting){io.disconnect();load();}},{rootMargin:'400px'});
    io.observe(box);
  }else{load();}
  // Do not leave «Загрузка...» when the footer is reached without scrolling (anchor links, print, screenshots).
  window.addEventListener('load',function(){setTimeout(load,3000);});
})();
</script>
