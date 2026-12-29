/* RESUME EXPERIENCE: progressive on-viewport boot, no page-level loading gate.
   Content is loaded from JSON; book/scenes are separate on-demand modules.
   3D, Lenis and GSAP are optional enhancements — never block the resume. */
(function () {
  'use strict';
  const host=document.querySelector('[data-resume-experience]');
  if (!host) return;
  const runway=host.querySelector('[data-resume-runway]');
  const sticky=host.querySelector('[data-resume-sticky]');
  const bookBox=host.querySelector('[data-resume-book-canvas]');
  const fallback=host.querySelector('[data-resume-fallback]');
  const chapterBox=host.querySelector('[data-resume-chapters]');
  const status=host.querySelector('[data-resume-state]');
  const percent=host.querySelector('[data-resume-progress]');
  const prev=host.querySelector('[data-resume-prev]');
  const next=host.querySelector('[data-resume-next]');
  const motion=host.querySelector('[data-resume-motion]');
  const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  const safeUrl=(key)=>host.dataset[key] || '';
  let started=false,ended=false,documentData=null,book=null,scenes=null,lenis=null;
  let scrollProgress=0,scrollLast=0,positionLast=0,enabled=false,inView=false,loadingBook=false;
  let chapterObserver=null,bookObserver=null,orientationListener=null,motionListener=null,raf=0;

  const clamp=(n,a=0,b=1)=>Math.min(b,Math.max(a,n));
  function loadCss(url){
    return new Promise((resolve,reject)=>{
      if(!url)return reject(new Error('No resume CSS URL'));
      const existing=document.querySelector('link[data-resume-experience-css]');
      if(existing){resolve();return;}
      const link=document.createElement('link');
      link.rel='stylesheet';link.href=url;link.dataset.resumeExperienceCss='';
      link.addEventListener('load',resolve,{once:true});
      link.addEventListener('error',()=>reject(new Error('Experience CSS failed')),{once:true});
      document.head.appendChild(link);
    });
  }
  function text(parent,selector,value){
    const node=parent.querySelector(selector);
    if(node)node.textContent=String(value || '');
  }
  function makeLeaf(parent,page){
    const leaf=document.createElement('div');
    leaf.className='resume-experience__leaf';
    const eyebrow=document.createElement('small');eyebrow.textContent=page.eyebrow||'';
    const title=document.createElement('h3');title.textContent=page.title||'';
    const body=document.createElement('p');body.textContent=page.body||'';
    const footer=document.createElement('em');footer.textContent=page.footer||'';
    leaf.append(eyebrow,title,body,footer);parent.appendChild(leaf);
    return leaf;
  }
  function updateLeaf(leaf,page){
    if(!leaf||!page)return;
    text(leaf,'small',page.eyebrow);
    text(leaf,'h3',page.title);
    text(leaf,'p',page.body);
    text(leaf,'em',page.footer);
  }
  function showTextFallback(data){
    fallback.replaceChildren();
    makeLeaf(fallback,{eyebrow:'DUALIZM / CV',title:'Sahifalarni oching',body:data.hero.subtitle,footer:'Tajriba davom etadi.'});
    makeLeaf(fallback,data.book.cover);
  }
  function updateFallback(){
    if(!documentData)return;
    const pages=[documentData.book.cover,...documentData.book.pages];
    const index=clamp(Math.floor(scrollProgress*pages.length),0,pages.length-1);
    updateLeaf(fallback.lastElementChild,pages[index]);
    const total=pages.length;
    host.style.setProperty('--rx-leaf-turn',String((scrollProgress*total)%1));
    const number=Math.min(total,Math.floor(scrollProgress*total)+1);
    if(percent)percent.textContent=String(number).padStart(2,'0')+' / '+String(total).padStart(2,'0');
    host.style.setProperty('--rx-progress',String(scrollProgress.toFixed(4)));
    prev.disabled=scrollProgress<.01;
    next.disabled=scrollProgress>.99;
  }

  function readProgress(){
    if(!runway||!sticky)return 0;
    const rect=runway.getBoundingClientRect();
    const distance=Math.max(1,runway.offsetHeight-sticky.offsetHeight);
    return clamp(-rect.top/distance);
  }
  function updateScroll(time){
    raf=0;
    if(ended||!documentData)return;
    const next=readProgress();
    const elapsed=Math.max(1,time-scrollLast);
    const velocity=(next-positionLast)*1000/elapsed;
    scrollLast=time;positionLast=next;
    scrollProgress=next;
    updateFallback();
    book?.setProgress(scrollProgress,velocity*1200);
  }
  function schedule(){
    if(raf||ended||!documentData)return;
    raf=requestAnimationFrame(updateScroll);
  }
  function step(direction){
    if(!documentData)return;
    const pages=documentData.book.pages.length+1;
    const target=clamp((Math.round(scrollProgress*pages)+direction)/pages);
    const area=runway.getBoundingClientRect();
    const distance=Math.max(1,runway.offsetHeight-sticky.offsetHeight);
    const absoluteTop=window.scrollY+area.top;
    const scrollY=absoluteTop+target*distance;
    if(lenis){lenis.scrollTo(scrollY,{duration:reduced.matches?0:.9});}
    else window.scrollTo({top:scrollY,behavior:reduced.matches?'instant':'smooth'});
    if(reduced.matches){scrollProgress=target;updateFallback();}
  }
  prev.addEventListener('click',()=>step(-1));
  next.addEventListener('click',()=>step(1));

  function loadExternalScript(src){
    return new Promise((resolve,reject)=>{
      const script=document.createElement('script');
      script.src=src;script.async=true;
      script.onload=resolve;script.onerror=()=>reject(new Error('CDN unavailable: '+src));
      document.head.appendChild(script);
    });
  }
  async function enableOptionalTimelines(){
    if(reduced.matches||ended)return;
    try{
      await loadExternalScript('https://cdn.jsdelivr.net/npm/gsap@3.15.0/dist/gsap.min.js');
      await loadExternalScript('https://cdn.jsdelivr.net/npm/gsap@3.15.0/dist/ScrollTrigger.min.js');
      if(!window.gsap||!window.ScrollTrigger)return;
      window.gsap.registerPlugin(window.ScrollTrigger);
      const panels=chapterBox.querySelectorAll('.resume-x-scene');
      for(const panel of panels){
        window.ScrollTrigger.create({
          trigger:panel,start:'top 85%',end:'bottom 15%',
          onEnter:()=>panel.classList.add('is-active'),
          onEnterBack:()=>panel.classList.add('is-active'),
          onLeave:()=>panel.classList.remove('is-active'),
          onLeaveBack:()=>panel.classList.remove('is-active')
        });
      }
      // Avoid taking control of scrolling on small/mobile devices.
      if(!matchMedia('(pointer: fine) and (min-width: 900px)').matches)return;
      try{
        const module=await import('https://cdn.jsdelivr.net/npm/lenis@1.3.27/+esm');
        if(ended)return;
        const Lenis=module.default||module.Lenis;
        if(!Lenis)return;
        lenis=new Lenis({autoRaf:true,smoothWheel:true,lerp:.1});
        lenis.on('scroll',()=>window.ScrollTrigger.update());
      }catch(error){}
    }catch(error){
      // Offline, CDN blocked, or unsupported browser: use native scroll/CSS.
    }
  }
  async function mountScenesWhenNear(){
    if(ended||scenes||!documentData)return;
    try{
      const module=await import(safeUrl('scenesUrl'));
      if(ended)return;
      scenes=module.mountScenes(chapterBox,documentData.sections,{reduced:reduced.matches});
      enableOptionalTimelines();
    }catch(error){
      status.textContent='Sahnalar yuklanmadi. Asosiy rezyume mavjud.';
    }
  }

  async function mount3d(){
    if(ended||loadingBook||book||reduced.matches||!inView)return;
    if(!window.WebGLRenderingContext){host.dataset.engine='css';return;}
    if((navigator.deviceMemory && navigator.deviceMemory<=2) ||
       (navigator.hardwareConcurrency && navigator.hardwareConcurrency<=2)){
      host.dataset.engine='css';return;
    }
    loadingBook=true;status.textContent='3D kitob tayyorlanmoqda…';
    try{
      const module=await import(safeUrl('engineUrl'));
      if(ended)return;
      book=await module.mountBook(host,documentData.book);
      if(ended){book.destroy();return;}
      host.dataset.engine='webgl';
      book.setVisible(inView);
      book.setProgress(scrollProgress);
      status.textContent='Varaqlar scroll va inersiyaga javob beradi';
    }catch(error){
      host.dataset.engine='css';
      status.textContent='CSS kitob rejimi faol — rezyume ishlashda davom etadi';
    }finally{loadingBook=false;}
  }

  function onOrientation(event){
    if(!enabled||!book)return;
    const gamma=Number(event.gamma)||0,beta=Number(event.beta)||0;
    book.setTilt(clamp(gamma/65,-1,1),clamp(beta/95,-1,1));
  }
  let lastShake=0;
  function onMotion(event){
    if(!enabled)return;
    const a=event.accelerationIncludingGravity||event.acceleration;
    if(!a)return;
    const m=Math.hypot(Number(a.x)||0,Number(a.y)||0,Number(a.z)||0);
    const time=performance.now();
    if(m>23 && time-lastShake>1100){
      lastShake=time;
      book?.shake();
      if(!book){host.classList.remove('resume-x-flutter');void host.offsetWidth;host.classList.add('resume-x-flutter');}
    }
  }
  function sessionApproved(){
    try{return sessionStorage.getItem('resume-x-motion-approved-v1')==='1';}catch(error){return false;}
  }
  function saveApproved(){try{sessionStorage.setItem('resume-x-motion-approved-v1','1');}catch(error){}}
  function attachSensors(){
    if(enabled)return;
    enabled=true;
    orientationListener=onOrientation;motionListener=onMotion;
    window.addEventListener('deviceorientation',orientationListener,{passive:true});
    window.addEventListener('devicemotion',motionListener,{passive:true});
    saveApproved();
    motion.textContent='Sensor faol';
    motion.disabled=true;
  }
  motion.addEventListener('click',()=>{
    // iOS permission calls must run INSIDE this synchronous user activation.
    const requests=[];
    const orientation=window.DeviceOrientationEvent;
    const accelerometer=window.DeviceMotionEvent;
    try{
      if(typeof orientation?.requestPermission==='function')requests.push(orientation.requestPermission());
      if(typeof accelerometer?.requestPermission==='function')requests.push(accelerometer.requestPermission());
    }catch(error){motion.textContent='Ruxsat talab qilinadi';return;}
    if(!requests.length){attachSensors();return;}
    Promise.all(requests).then(values=>{
      if(values.every(v=>v==='granted'))attachSensors();
      else motion.textContent='Ruxsat berilmadi';
    }).catch(()=>{motion.textContent='Ruxsat berilmadi';});
  });

  async function initialize(){
    if(started)return;started=true;
    status.textContent='Tajriba yuklanmoqda…';
    try{
      const [response]=await Promise.all([
        fetch(safeUrl('contentUrl'),{headers:{Accept:'application/json'},credentials:'same-origin'}),
        loadCss(safeUrl('cssUrl'))
      ]);
      if(!response.ok)throw new Error('Resume content '+response.status);
      const content=await response.json();
      if(!content?.book?.pages?.length || !Array.isArray(content.sections))throw new Error('Resume content schema');
      if(ended)return;
      documentData=content;
      text(host,'[data-resume-title]',content.hero.title);
      text(host,'[data-resume-subtitle]',content.hero.subtitle);
      text(host,'[data-resume-hint]',content.hero.hint);
      text(host,'[data-resume-outro-title]',content.footer.title);
      text(host,'[data-resume-outro-body]',content.footer.description);
      text(host,'[data-resume-outro-link]',content.footer.button);
      const social=host.querySelector('[data-resume-social]');
      if(social && Array.isArray(content.social)){
        social.replaceChildren();
        for(const entry of content.social){
          if(typeof entry.url!=='string'||!/^\/(?!\/)/.test(entry.url))continue;
          const a=document.createElement('a');a.href=entry.url;a.textContent=String(entry.label||'');
          social.append(a);
        }
      }
      showTextFallback(content);
      host.dataset.ready='true';
      host.dataset.engine='css';
      status.textContent=reduced.matches?'Oddiy varaqlash rejimi':'Kitobni pastga surib varaqlang';
      schedule();
      window.addEventListener('scroll',schedule,{passive:true});
      window.addEventListener('resize',schedule,{passive:true});
      if(sessionApproved() && typeof window.DeviceOrientationEvent?.requestPermission!=='function'){
        attachSensors();
      }
      if(!window.DeviceOrientationEvent && !window.DeviceMotionEvent){
        motion.hidden=true;
      }
      if('IntersectionObserver' in window){
        bookObserver=new IntersectionObserver(entries=>{
          inView=entries.some(e=>e.isIntersecting);
          book?.setVisible(inView&&!document.hidden);
          if(inView)mount3d();
        },{rootMargin:'400px 0px',threshold:0});
        bookObserver.observe(sticky);
        chapterObserver=new IntersectionObserver(entries=>{
          if(entries.some(e=>e.isIntersecting)){chapterObserver.disconnect();mountScenesWhenNear();}
        },{rootMargin:'750px 0px',threshold:0});
        chapterObserver.observe(chapterBox);
      }else{
        inView=true;mount3d();mountScenesWhenNear();
      }
    }catch(error){
      status.textContent='Tajriba yuklanmadi; rezyume va chop etish funksiyasi ishlayveradi.';
    }
  }
  const trigger='IntersectionObserver' in window?new IntersectionObserver(entries=>{
    if(entries.some(e=>e.isIntersecting)){trigger.disconnect();initialize();}
  },{rootMargin:'650px 0px',threshold:0}):null;
  if(trigger)trigger.observe(host);
  else initialize();
  document.addEventListener('visibilitychange',()=>{
    book?.setVisible(inView&&!document.hidden);
  });
  window.addEventListener('pagehide',()=>{
    ended=true;cancelAnimationFrame(raf);trigger?.disconnect();
    bookObserver?.disconnect();chapterObserver?.disconnect();
    if(orientationListener)window.removeEventListener('deviceorientation',orientationListener);
    if(motionListener)window.removeEventListener('devicemotion',motionListener);
    book?.destroy();scenes?.destroy();lenis?.destroy();
  },{once:true});
})();
