<!doctype html>
<html lang="uz">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bir atirgulga qancha umr ketdi?</title>
<meta name="description" content="Men vaqtimni qizg‘anaman. Axir, har daqiqasi umrimdan ketadi. Senga bu atirgulni yasashga qancha vaqt ketganini esa bilmayman. Soatga qaramadim.">
<link rel="canonical" href="https://dnorqobulov.uz/coding/atirgul">
<meta property="og:type" content="website">
<meta property="og:title" content="Bir atirgulga qancha umr ketdi?">
<meta property="og:description" content="Men vaqtimni qizg‘anaman. Axir, har daqiqasi umrimdan ketadi. Senga bu atirgulni yasashga qancha vaqt ketganini esa bilmayman. Soatga qaramadim.">
<meta property="og:url" content="https://dnorqobulov.uz/coding/atirgul">
<meta property="og:image" content="https://dnorqobulov.uz/assets/atirgul.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Qora fonda harf va raqamlardan chizilgan to‘q qizil atirgul">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Bir atirgulga qancha umr ketdi?">
<meta name="twitter:description" content="Men vaqtimni qizg‘anaman. Axir, har daqiqasi umrimdan ketadi. Senga bu atirgulni yasashga qancha vaqt ketganini esa bilmayman. Soatga qaramadim.">
<meta name="twitter:image" content="https://dnorqobulov.uz/assets/atirgul.jpg">
<meta name="twitter:image:alt" content="Qora fonda harf va raqamlardan chizilgan to‘q qizil atirgul">
<style>body{margin:0;background:#030404}canvas{display:block;width:100%;height:100vh;height:100dvh;touch-action:none;cursor:grab}canvas:active{cursor:grabbing}</style>
</head>
<body>
<canvas id="rose" tabindex="0" aria-label="To‘q yashil g‘unchadan ochiladigan qip-qizil atirgul. Qayta ochish uchun bosing, aylantirish uchun suring."></canvas>
<script>
// <canvas id="rose"></canvas> dan keyin ushbu skriptni ulang.
(() => {
  const canvas = document.querySelector('#rose');
  const ctx = canvas.getContext('2d', {alpha:false});
  const {sin, cos, PI, pow} = Math;
  const clamp = x => Math.max(0, Math.min(1, x));
  function smooth(x) { x = clamp(x); return x*x*(3-2*x); }
  let seed = 391;
  function random() { seed = seed*16807 % 2147483647; return seed/2147483647; }
  const chars = '01abdefghijklmnoprstuvxyz23456789{}<>+*';
  const glyph = () => Math.floor(random()*chars.length);
  // Belgilarni bir marta chizib, keyingi kadrlarda qayta ishlatamiz.
  const atlas=[];
  // Bir xil yorug‘lik darajalari uchun ranglarni oldindan hisoblaymiz.
  const levels=32;
  function ramp(stops){
    return Array.from({length:levels},(_,i)=>{
      const x=i*(stops.length-1)/(levels-1), j=Math.min(stops.length-2,Math.floor(x));
      return '#'+[1,3,5].map(k=>{
        const a=parseInt(stops[j].slice(k,k+2),16), b=parseInt(stops[j+1].slice(k,k+2),16);
        return Math.round(a+(b-a)*(x-j)).toString(16).padStart(2,'0');
      }).join('');
    });
  }
  const palette=[
    ...ramp(['#480306','#760408','#a00509','#c5090c','#e2100e','#f81f12','#ff421e']),
    ...ramp(['#143f30','#206342','#398352','#689f50','#95bc5e','#c5dc86','#e5edb2']),
    ...ramp(['#010403','#03110b','#06291c','#0c432a','#166139','#43834a','#91b768'])
  ];
  const tone=x=>Math.round(clamp(x)*(levels-1));
  palette.forEach((color,row)=>{
    const sheet=document.createElement('canvas');
    sheet.width=chars.length*24; sheet.height=32;
    atlas.push(sheet);
    const ink=sheet.getContext('2d');
    ink.font='bold 25px monospace';
    ink.textAlign='center';
    // Belgilar orasida gulbargning o‘z rangidan yupqa qatlam qoldiramiz.
    const tint=ink.createRadialGradient(12,16,0,12,16,12);
    tint.addColorStop(0,color+(row<levels?'3c':'30'));
    tint.addColorStop(1,color+'00');
    ink.save();
    for(let i=0;i<chars.length;i++){
      ink.setTransform(1,0,0,1,i*24,0);
      ink.fillStyle=tint;
      ink.fillRect(0,0,24,32);
      ink.fillStyle=color;
      ink.fillText(chars[i],12,24);
    }
    ink.restore();
  });
  // Full device resolution, with a pixel budget for ultra-wide displays.
  function resize(){
    const w=canvas.clientWidth, h=canvas.clientHeight;
    if(!w || !h) return;
    const d=Math.min(Math.max(2,window.devicePixelRatio || 1),Math.sqrt(8500000/(w*h)),8192/Math.max(w,h));
    canvas.width=Math.round(w*d);
    canvas.height=Math.round(h*d);
    ctx.imageSmoothingQuality='medium';
  }
  window.addEventListener('resize',resize);
  new ResizeObserver(resize).observe(canvas);
  resize();
  let scale, cx, cy;
  function draw(x,y,a,id,color,light,size=10){
    if(light<0.025) return;
    const c=cos(a)*scale, s=sin(a)*scale;
    ctx.setTransform(c,s,-s,c,cx+x*scale,cy+y*scale);
    ctx.globalAlpha=clamp(light);
    ctx.drawImage(atlas[color],id*24,0,24,32,-size*.45,-size*.6,size*.9,size*1.2);
  }

  // Har bir gulbargning sirtida qator-qator belgilar.
  const petals=[];
  for(let i=0;i<23;i++){
    const layer=i/22, radius=288*pow(1-layer,.82)+13;
    const phase=i*2.39996+.42;
    const rows=[];
    for(let j=0;j<=24;j++){
      const v=j/24, row=[];
      const width=(.96+.38*layer)*(.38+.62*Math.sqrt(v));
      const n=Math.ceil((radius*width*(.36+.64*v)+14)/6.7);
      for(let k=-n;k<=n;k++){
        const u=k/n, edge=1-u*u;
        const ripple=sin(u*8+phase)*6+sin(u*15-i)*2;
        const lip=pow(v,5);
        const r=radius*(.07+.93*v)*(.74+.26*edge)+
          (18+12*layer)*sin(v*PI)+lip*ripple;
        const h=(166+115*Math.sqrt(layer)+13*sin(i*7))*
          (1-pow(1-v,1.55)) - v*(47*v*v*u*u+lip*(26-30*layer)) + lip*ripple;
        row.push({id:glyph(), r,h, angle:phase+u*width+.48*v,
          grain:random()-.5, lip, edge, layer,
          fold:.16*cos(u*8+phase)+.1*cos(u*15-i)+.3*u,
          slope:Math.atan2((166+115*Math.sqrt(layer))*1.55*pow(1-v,.55)
            -141*v*v*u*u-6*lip*(26-30*layer)+5*pow(v,4)*ripple,
            Math.max(12,radius*.93*(.74+.26*edge)+(18+12*layer)*PI*cos(PI*v))),
          tilt:u*.45+.17*sin(phase),v});
      }
      rows.push(row);
    }
    petals.push({layer,rows});
  }
  const leaves=[];
  for(const [base,len,rise,drop,width,shade,yaw] of [
    [.46,-239,84,55,33,1,-.38],[.69,203,65,85,27,.81,.41],[.28,91,36,95,21,.9,-.85]
  ]){
    const steps=Math.round(Math.abs(len)/6.4);
    for(let j=0;j<=steps;j++){
      const u=j/steps, w=width*pow(sin(PI*u),.85);
      const n=Math.ceil(w/7.8);
      for(let k=-n;k<=n;k++){
        const v=k/(n||1);
        const across=v*w*.94, along=len*u;
        leaves.push({base,u,yaw,x:along*cos(yaw)-across*sin(yaw),
          z:along*sin(yaw)+across*cos(yaw),
          y:drop*u-rise*sin(PI*u)+v*w*.67,
          a:Math.atan((drop-rise*PI*cos(PI*u))/len),
          id:glyph(),tone:shade*(.36+.24*sin(PI*u)-.21*v+
            (k===0?.19:0)+.09*(random()-.5)+.055*cos(36*u-4*Math.abs(v)))});
      }
    }
  }
  const stem=Array.from({length:53*10},(_,i)=>({
    id:glyph(),u:Math.floor(i/10)/52,angle:i%10*PI/5
  }));
  const greens=[];
  const dust=Array.from({length:105},()=>({id:glyph(),x:random()*650-325,
    y:random()*820,d:random(),speed:12+random()*26}));
  const depth=new Float32Array(114*148);
  const surface=[];
  // V6 — besh kosachabargning qirralari yopiq holatda bir-birini qoplaydi.
  const sepals=Array.from({length:5},(_,i)=>{
    const phase=i*2*PI/5+.32;
    const rows=Array.from({length:43},(_,j)=>{
      const v=j/42, belly=pow(sin(PI*v),.82);
      const radius=12*(1-v)+88*belly*(1.29-.67*v);
      const n=Math.max(2,Math.ceil((radius*.79+8*v)/5.5));
      const points=Array.from({length:2*n+1},(_,k)=>{
        const u=(k-n)/n;
        return {u,id:glyph(),vein:Math.exp(-u*u*100),
          grain:.09*(random()-.5)+.048*cos(v*74-Math.abs(u)*5)};
      });
      return {v,belly,radius,points};
    });
    return {phase,rows,delay:.11*((3*i)%5)};
  });
  const shell=[];
  let start=performance.now(), turn=0, target=0, down=null;
  canvas.addEventListener('pointerdown',e=>{
    canvas.setPointerCapture(e.pointerId);
    down={x:e.clientX,angle:target};
  });
  canvas.addEventListener('pointermove',e=>{
    if(down) target=down.angle+6*(e.clientX-down.x)/canvas.clientWidth;
  });
  canvas.addEventListener('pointerup',e=>{
    if(down && Math.abs(e.clientX-down.x)<5) start=performance.now();
    down=null;
  });
  canvas.onpointercancel=()=>down=null;
  canvas.onkeydown=e=>{
    if(e.key==='Enter'||e.key===' ') { e.preventDefault(); start=performance.now(); }
    if(e.key==='ArrowRight') target+=.4;
    if(e.key==='ArrowLeft') target-=.4;
  };
  let previous=performance.now();
  function frame(now){
    const t=Math.max(0,(now-start)/1000);
    const grow=.8+.2*smooth(t/1.2), size=.62+.38*smooth(t/1.55);
    const reveal=smooth((t-2.55)/1.45);
    const dt=Math.max(0,now-previous);
    previous=now;
    turn+=(target-turn)*(1-Math.exp(-dt/105));
    // Bitta vertikal o‘q, bitta kamera va butun atirgul uchun bitta burilish.
    const rotation=turn+.24*sin(.53*t)+.055*t;
    const c=cos(rotation), s=sin(rotation), pitch=.455;
    const sway=12*sin(.86*t);
    function stemAt(u){
      const x=-42-17*sin(PI*u)+42*u*u, z=13*sin(PI*u);
      const depth=x*s+z*c;
      return {x:x*c-z*s+sway*u*u,y:810-414*u+pitch*depth,z:depth};
    }
    const {x:X,y:Y}=stemAt(grow);
    scale=Math.min(canvas.width/658,canvas.height/880);
    cx=canvas.width/2; cy=(canvas.height-880*scale)/2;
    ctx.resetTransform(); ctx.globalAlpha=1;
    ctx.globalCompositeOperation='source-over';
    ctx.fillStyle='#030404'; ctx.fillRect(0,0,canvas.width,canvas.height);
    if(size>0){
      const x=cx+X*scale, y=cy+(Y-150*size)*scale;
      const aura=ctx.createRadialGradient(x,y,0,x,y,330*scale*size);
      aura.addColorStop(0,`rgb(${4+24*reveal},${17-13*reveal},${11-7*reveal})`);
      aura.addColorStop(.68,`rgb(${3+11*reveal},${10-6*reveal},${7-4*reveal})`);
      aura.addColorStop(1,'#030404');
      ctx.fillStyle=aura;
      ctx.fillRect(0,0,canvas.width,canvas.height);
    }
    greens.length=0;
    for(const p of stem){
      if(p.u>grow) break;
      const a=p.angle+rotation, facing=sin(a);
      if(facing<=0) continue;
      const root=stemAt(p.u), dx=cos(a), dz=10*facing;
      greens.push({x:root.x+10*dx,y:root.y+pitch*dz,z:root.z+dz,
        a:.18*p.u*c,id:p.id,tint:.39-.24*dx+.15*facing-.15*p.u+.05*sin(11*p.u),
        alpha:.96*smooth(facing*3),size:11});
    }
    for(const p of leaves){
      const f=smooth((grow-p.base)*3);
      if(!f) continue;
      const root=stemAt(p.base), dz=(p.x*s+p.z*c)*f;
      const a=rotation+p.yaw;
      const tilt=Math.atan2(Math.tan(p.a)+pitch*sin(a),cos(a));
      greens.push({x:root.x+(p.x*c-p.z*s)*f,
        y:root.y+(p.y+6*p.u*sin(t+p.base*9))*f+pitch*dz,z:root.z+dz,
        a:Math.atan2(sin(tilt*2),cos(tilt*2))*.5,id:p.id,
        tint:p.tone+.095*sin(a),alpha:f*(.8+.17*Math.abs(cos(a))),size:11*f});
    }
    // Oldingi barg poyani, orqadagi bargni esa poya to‘sadi.
    greens.sort((a,b)=>a.z-b.z);
    for(const g of greens) draw(g.x,g.y,g.a,g.id,levels+tone(g.tint),g.alpha,g.size);
    // Chuqurlik bo‘yicha orqada qolgan belgilarni xiralashtiramiz.
    depth.fill(-999); let count=0;
    // Kosachabarg uchi avval tashqariga, so‘ng pastga egiladi.
    // Gulbarglar va kosachabarglar bir xil chuqurlik buferidan foydalanadi.
    let used=0;
    for(const sepal of sepals){
      const open=smooth((t-2.18-sepal.delay)/2.45);
      const axis=rotation+sepal.phase;
      for(const row of sepal.rows){
        const {v,belly,radius}=row;
        const bend=open*(1.43+.64*v+.12*sin(sepal.phase));
        const length=v*(234+9*cos(sepal.phase))*(1-.29*open);
        const bulge=radius*(1-.8*open);
        const radial=length*sin(bend)+bulge*cos(bend);
        const height=length*cos(bend)-bulge*sin(bend);
        const width=.79*(1-open)+open*(.018+.35*(1-v));
        for(const p of row.points){
          const {u,vein,grain}=p;
          const angle=axis+.48*v+width*u+.12*open*sin(PI*v);
          const edge=Math.abs(u), ridge=belly*(6*vein-10*u*u+4*u);
          const r=size*(radial+ridge*cos(bend));
          const z=r*sin(angle), x=X+r*cos(angle);
          const y=Y+pitch*z-size*(height-ridge*sin(bend)-edge*edge*belly*12);
          const index=Math.floor(y/6)*114+Math.floor((x+340)/6);
          if(z>depth[index]) depth[index]=z;
          const q=shell[used++] ||= {};
          q.x=x;q.y=y;q.z=z;q.index=index;q.id=p.id;
          q.a=.38*u+cos(angle)*(bend+.36-.9*v);
          const light=Math.max(0,.42*sin(angle)-.67*cos(angle)+.35*v-.19*u);
          q.tint=2*levels+tone(.17+.37*light+.21*vein+.13*pow(edge,9)
            +.14*v+grain-.12*open);
        }
      }
    }
    for(const petal of petals){
      if(!reveal) break;
      const bloom=smooth((t-2.95-petal.layer*1.65)/3.2);
      const openness=.26+.74*bloom+.018*sin(1.45*t+petal.layer*3);
      for(const row of petal.rows) for(const p of row){
        const angle=p.angle+rotation;
        const closed=(sin(PI*p.v)*49+28*p.v)*(1-.32*p.v*p.v*(1-p.edge))
          +p.lip*(6*sin(p.angle*3)+8*p.edge);
        const r=size*(p.r*openness*bloom+closed*(1-bloom)*(1-.66*p.layer));
        const z=sin(angle)*r;
        const x=X+cos(angle)*r;
        const y=Y+z*pitch-size*(p.h*.91*bloom+(138+66*reveal+49*p.layer-34*p.lip*(1-p.edge)+9*sin(p.angle*2)*p.v)*p.v*(1-bloom));
        const index=Math.floor(y/6)*114+Math.floor((x+340)/6);
        if(z>depth[index]) depth[index]=z;
        const q=surface[count] ||= {};
        q.x=x;q.y=y;q.z=z;q.index=index;q.p=p;
        q.a=p.tilt+.46*cos(angle);
        q.angle=angle; q.bloom=bloom;
        count++;
      }
    }
    for(let i=count-1;i>=0;i--){
      const {x,y,z,index,p,a,angle,bloom}=surface[i];
      if(depth[index]-z>20) continue;
      const shadow=1/(1+Math.max(0,depth[index]-z)*.16);
      // Yuqori chapdan tushgan nur. Gul aylanganda nur yo‘nalishi o‘zgarmaydi.
      const slope=p.slope+.45*(1-bloom);
      const azimuth=angle+p.fold;
      const side=sin(slope), up=cos(slope);
      const nx=side*cos(azimuth), nz=side*sin(azimuth);
      const facing=.89*nz-.455*up;
      const incident=-.55*nx+.32*nz-.77*up;
      const direct=Math.max(0,facing<0?-incident:incident);
      const through=Math.max(0,-incident)*(.35+.65*p.v);
      const exposure=.08+.27*p.v+.255*p.lip+.22*direct+.11*through
        -.11*p.layer+.055*p.edge-.075*(x-X)/300+.07*p.grain;
      const tint=tone(exposure-(1-bloom)*(.18+.15*(1-p.edge))+.06*(1-Math.abs(facing))*p.lip);
      const opacity=(.55+.33*p.v+.16*p.lip)*shadow*size*reveal*(.32+.68*bloom);
      draw(x,y,a,p.id,tint,opacity,11.7*size);
    }
    for(let i=0;i<used;i++){
      const q=shell[i], behind=depth[q.index]-q.z;
      if(behind>13) continue;
      draw(q.x,q.y,q.a,q.id,q.tint,1/(1+.18*behind),10.8*size);
    }
    for(const p of dust){
      const y=825-(p.y+t*p.speed)%820;
      draw(p.x+15*sin(t+p.y),y,t*.55+p.y,p.id,(reveal<.5?2*levels:0)+tone(.35+.55*p.d),
        size*.8*Math.abs(2*reveal-1)*p.d*pow(sin(y/825*PI),2),5+p.d*5);
    }
    ctx.resetTransform();
    requestAnimationFrame(frame);
  }
  requestAnimationFrame(frame);
})();
</script>
</body></html>
