/* NEW YEAR MODE: quiet background music. Browsers block sound before the visitor touches the page,
   so it starts on the first click/tap/key press. Button bottom-left turns it off (remembered).
   Playlist (data-src, comma separated), plays in order and loops. Now only "Jingle Bells"
   (2020, USAF Band of Mid-America; public domain, US Government work, Wikimedia Commons).
   On phones/tablets (<992px, bottom nav visible) the button sits at a fixed spot on the right (CSS), no auto-moving. */
(function(){
var d=document,w=window,me=d.currentScript,list=((me&&me.getAttribute('data-src'))||'').split(',').map(function(x){return x.trim()}).filter(Boolean);if(!list.length)return;
var KEY='nyMusic',POS='nyMusicPos',TRK='nyMusicTrack',ti=0,on=true,au=null,btn=d.createElement('button'),armed=false,pt=0,
ICON_ON='<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M3 9v6h4l5 5V4L7 9H3zm13.5 3A4.5 4.5 0 0 0 14 8v8a4.5 4.5 0 0 0 2.5-4zM14 3.2v2.1a7 7 0 0 1 0 13.4v2.1a9 9 0 0 0 0-17.6z"/></svg>',
ICON_OFF='<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M3 9v6h4l5 5V4L7 9H3zm13.6 3 2.7-2.7-1.4-1.4-2.7 2.7-2.7-2.7-1.4 1.4 2.7 2.7-2.7 2.7 1.4 1.4 2.7-2.7 2.7 2.7 1.4-1.4z"/></svg>';
try{on=localStorage.getItem(KEY)!=='off'}catch(e){}
btn.type='button';btn.className='ny-music-btn';
function playing(){return au&&!au.paused}
function label(){var p=playing(),s=on?(p?'Выключить музыку':'Включить музыку'):'Включить музыку';
btn.innerHTML=(on&&p)?ICON_ON:ICON_OFF;btn.setAttribute('aria-label',s);btn.title=s;btn.setAttribute('aria-pressed',p?'true':'false');btn.classList.toggle('is-off',!p)}
function audio(){if(au)return au;try{ti=parseInt(sessionStorage.getItem(TRK),10)||0}catch(e){}if(ti<0||ti>=list.length)ti=0;
au=new Audio(list[ti]);au.loop=list.length<2;au.volume=.3;au.preload='auto';
au.addEventListener('ended',function(){ti=(ti+1)%list.length;au.src=list[ti];try{sessionStorage.setItem(TRK,String(ti));sessionStorage.removeItem(POS)}catch(e){}play()});
try{var t=parseFloat(sessionStorage.getItem(POS));if(t>0)au.addEventListener('loadedmetadata',function(){if(t<au.duration)au.currentTime=t},{once:true})}catch(e){}
au.addEventListener('play',label);au.addEventListener('pause',label);return au}
function play(){var p=audio().play();if(p&&p.catch)p.catch(function(){label()});}
function disarm(){if(!armed)return;armed=false;['pointerdown','keydown','touchend'].forEach(function(e){d.removeEventListener(e,first,true)})}
function first(e){if(e.target&&btn.contains(e.target))return;disarm();if(on)play()}
function arm(){if(armed)return;armed=true;['pointerdown','keydown','touchend'].forEach(function(e){d.addEventListener(e,first,true)})}
btn.addEventListener('click',function(){disarm();if(playing()){au.pause();on=false}else{on=true;play()}try{localStorage.setItem(KEY,on?'on':'off')}catch(e){}label()});
w.addEventListener('pagehide',function(){try{if(au){sessionStorage.setItem(POS,String(au.currentTime||0));sessionStorage.setItem(TRK,String(ti))}}catch(e){}});
d.addEventListener('visibilitychange',function(){if(!au||!on)return;d.hidden?au.pause():play()});
function fixedOf(e){for(;e&&e!==d.body&&e!==d.documentElement;e=e.parentElement)if(e!==btn&&getComputedStyle(e).position==='fixed')return e;return null}
function place(){if(w.innerWidth<992){btn.style.bottom='';return}var H=w.innerHeight,x=parseInt(getComputedStyle(btn).left,10)+20||36,b=16,i,e,f,r;btn.style.pointerEvents='none';
for(i=0;i<6;i++){e=d.elementFromPoint(x,H-b-20);f=e&&fixedOf(e);if(!f)break;r=f.getBoundingClientRect();if(r.top<H/2)break;b=H-r.top+10}
btn.style.pointerEvents='';btn.style.bottom=b+'px'}
function onScroll(){if(pt)return;pt=setTimeout(function(){pt=0;place()},400)}
function init(){d.body.appendChild(btn);label();place();w.addEventListener('scroll',onScroll,{passive:true});w.addEventListener('resize',onScroll);d.addEventListener('click',onScroll,true);setTimeout(place,3000);
if(on){var p=audio().play();if(p&&p.catch)p.catch(function(){arm()});else arm()}}
if(d.readyState==='loading')d.addEventListener('DOMContentLoaded',init);else init();
})();
