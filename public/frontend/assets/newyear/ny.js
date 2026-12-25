/* NEW YEAR MODE — loaded (defer) only while the mode is active */
(function(){
var d=document,w=window,root=d.documentElement,me=d.currentScript,end=me&&me.getAttribute('data-end'),bar=d.getElementById('nyBar'),today='';
try{today=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Baku',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date())}catch(e){}
if(end&&today&&today>end){root.classList.remove('ny-on');if(bar){bar.parentNode.removeChild(bar);w.gsTopbarUpdate&&w.gsTopbarUpdate()}return}
function pl(n){var a=n%10,b=n%100;return a==1&&b!=11?'день':a>=2&&a<=4&&(b<12||b>14)?'дня':'дней'}
var a=bar&&bar.querySelector('.ny-bar__link');
if(a&&/^\d{4}-\d\d-\d\d$/.test(today)){var p=today.split('-'),y=+p[0],m=+p[1],dd=+p[2],t,n;
if(m<=2)t='🎄 С Новым '+y+' годом! Зимние цены в санаториях →';
else if(m==12&&dd==31)t='🎄 Новый год уже сегодня ночью! Новогодние предложения в санаториях →';
else{n=Math.round((Date.UTC(y+1,0,1)-Date.UTC(y,m-1,dd))/864e5);t=w.innerWidth<576?'🎄 До Нового года '+n+' '+pl(n)+' · акции →':'🎄 До Нового года '+n+' '+pl(n)+'. Новогодние предложения в санаториях →'}
if(a.textContent!==t)a.textContent=t}
if(w.matchMedia&&w.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
/* snow is always on: no toggle button */
var on=true,cv,ctx,fl=[],raf=0,W=0,H=0,last=0;
try{localStorage.removeItem('nySnow')}catch(e){}
function mk(any){return{x:Math.random()*W,y:any?Math.random()*H:-6,r:1+Math.random()*1.8,s:.5+Math.random()*1.1,dx:Math.random()*.5-.25,p:Math.random()*6.3}}
function size(){W=w.innerWidth;H=w.innerHeight;if(cv){cv.width=W;cv.height=H}var n=W<768?16:36;while(fl.length<n)fl.push(mk(1));fl.length=n}
function frame(t){var k=last?Math.min(3,(t-last)/16.7):1,i,f;last=t;ctx.clearRect(0,0,W,H);ctx.beginPath();
for(i=0;i<fl.length;i++){f=fl[i];f.y+=f.s*k;f.p+=.02*k;f.x+=(f.dx+Math.sin(f.p)*.35)*k;if(f.y>H+6||f.x<-6||f.x>W+6){fl[i]=f=mk(0)}ctx.moveTo(f.x+f.r,f.y);ctx.arc(f.x,f.y,f.r,0,6.2832)}
ctx.fill();ctx.stroke();raf=w.requestAnimationFrame(frame)}
function start(){if(raf||!on||d.hidden)return;cv.style.display='';last=0;raf=w.requestAnimationFrame(frame)}
function stop(clear){if(raf)w.cancelAnimationFrame(raf);raf=0;if(clear){ctx.clearRect(0,0,W,H);cv.style.display='none'}}
function init(){cv=d.createElement('canvas');cv.className='ny-snow';cv.setAttribute('aria-hidden','true');ctx=cv.getContext('2d');if(!ctx)return;
d.body.appendChild(cv);size();ctx.fillStyle='rgba(255,255,255,.95)';ctx.strokeStyle='rgba(90,130,170,.45)';ctx.lineWidth=.8;
var rt;w.addEventListener('resize',function(){clearTimeout(rt);rt=setTimeout(function(){size();ctx.fillStyle='rgba(255,255,255,.95)';ctx.strokeStyle='rgba(90,130,170,.45)';ctx.lineWidth=.8},200)});
d.addEventListener('visibilitychange',function(){d.hidden?stop(false):start()});
start()}
if(d.readyState==='complete')init();else w.addEventListener('load',init);
})();
