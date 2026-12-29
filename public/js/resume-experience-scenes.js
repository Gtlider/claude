/* Isolated resume motion scenes; each implements mount/enter/leave/destroy.
   Content comes exclusively from resume-content.json, never from these effects. */
const clamp=(x,a,b)=>Math.max(a,Math.min(b,x));
function element(tag,className,text){
  const node=document.createElement(tag);
  if(className)node.className=className;
  if(text!==undefined)node.textContent=String(text);
  return node;
}
function svg(markup){
  const view=document.createElement('div');
  view.innerHTML=markup; // Only constant, authored SVG markup, never JSON text.
  return view.firstElementChild;
}
function measure(canvas){
  const bounds=canvas.getBoundingClientRect();
  const scale=Math.min(devicePixelRatio||1,2);
  const w=Math.max(240,Math.round(bounds.width||480));
  const h=Math.max(160,Math.round(bounds.height||320));
  const physicalWidth=Math.round(w*scale),physicalHeight=Math.round(h*scale);
  // Never reallocate canvas backing memory every animation frame.
  if(canvas.width!==physicalWidth)canvas.width=physicalWidth;
  if(canvas.height!==physicalHeight)canvas.height=physicalHeight;
  const ctx=canvas.getContext('2d');
  ctx?.setTransform(scale,0,0,scale,0,0);
  return {ctx,w,h};
}
function playerCanvas(canvas,draw){
  let raf=0,active=false,start=0,disposed=false;
  function frame(t){
    raf=0;
    if(!active||disposed)return;
    const dims=measure(canvas);
    if(dims.ctx)draw(dims.ctx,dims.w,dims.h,(t-start)/1000);
    raf=requestAnimationFrame(frame);
  }
  return {
    enter(){if(active||disposed)return;active=true;start=performance.now();raf=requestAnimationFrame(frame);},
    leave(){active=false;cancelAnimationFrame(raf);raf=0;},
    destroy(){active=false;disposed=true;cancelAnimationFrame(raf);canvas.remove();}
  };
}
function crt(visual,data){
  const text=data.items.join('\n');
  const fallback=element('div','resume-x-scene__crt');
  fallback.appendChild(element('div','resume-x-scene__crt-inner',text));
  visual.appendChild(fallback);
  const source=document.createElement('canvas');source.width=512;source.height=256;
  const ctx=source.getContext('2d');
  if(!ctx)return {enter(){},leave(){},destroy(){}};
  ctx.fillStyle='#0b1b14';ctx.fillRect(0,0,512,256);
  ctx.fillStyle='#9cf5b9';ctx.font='19px monospace';
  data.items.forEach((item,i)=>ctx.fillText(String(i+1).padStart(2,'0')+'  '+item,22,42+i*47));
  const canvas=element('canvas');
  canvas.setAttribute('aria-hidden','true');
  let gl;
  try{gl=canvas.getContext('webgl',{alpha:true,antialias:false,preserveDrawingBuffer:false});}catch(error){}
  if(!gl)return {enter(){},leave(){},destroy(){}};
  const vertex=`attribute vec2 p;varying vec2 uv;void main(){uv=(p+1.)*.5;gl_Position=vec4(p,0.,1.);}`;
  const fragment=`precision mediump float;uniform sampler2D tex;uniform float t;varying vec2 uv;
    void main(){
      vec2 c=uv*2.-1.; float curve=dot(c,c)*.07;
      vec2 u=uv+(c*curve*.16);
      float r=texture2D(tex,u+vec2(.003,0.)).r;
      float g=texture2D(tex,u).g;
      float b=texture2D(tex,u-vec2(.003,0.)).b;
      float scan=.84+.16*sin(uv.y*650.+t*2.);
      float vignette=clamp(1.-dot(c,c)*.33,0.,1.);
      gl_FragColor=vec4(vec3(r,g,b)*scan*vignette,1.);
    }`;
  function shader(type,code){
    const sh=gl.createShader(type);gl.shaderSource(sh,code);gl.compileShader(sh);
    if(!gl.getShaderParameter(sh,gl.COMPILE_STATUS))throw new Error('Shader error');
    return sh;
  }
  let program,tex,buffer;
  try{
    program=gl.createProgram();
    gl.attachShader(program,shader(gl.VERTEX_SHADER,vertex));
    gl.attachShader(program,shader(gl.FRAGMENT_SHADER,fragment));
    gl.linkProgram(program);
    if(!gl.getProgramParameter(program,gl.LINK_STATUS))throw new Error('CRT link failed');
    gl.useProgram(program);
    buffer=gl.createBuffer();gl.bindBuffer(gl.ARRAY_BUFFER,buffer);
    gl.bufferData(gl.ARRAY_BUFFER,new Float32Array([-1,-1,1,-1,-1,1,1,1]),gl.STATIC_DRAW);
    const loc=gl.getAttribLocation(program,'p');
    gl.enableVertexAttribArray(loc);gl.vertexAttribPointer(loc,2,gl.FLOAT,false,0,0);
    tex=gl.createTexture();gl.bindTexture(gl.TEXTURE_2D,tex);
    gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_MIN_FILTER,gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_MAG_FILTER,gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_WRAP_S,gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_WRAP_T,gl.CLAMP_TO_EDGE);
    gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL,true);
    gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA,gl.RGBA,gl.UNSIGNED_BYTE,source);
    gl.uniform1i(gl.getUniformLocation(program,'tex'),0);
    canvas.width=512;canvas.height=256;
    canvas.style.opacity='1';
    visual.appendChild(canvas);
    fallback.hidden=true;
  }catch(error){canvas.remove();return {enter(){},leave(){},destroy(){}};}
  const timeLoc=gl.getUniformLocation(program,'t');
  let active=false,raf=0;
  function draw(t){if(!active)return;gl.viewport(0,0,canvas.width,canvas.height);gl.uniform1f(timeLoc,t*.001);gl.drawArrays(gl.TRIANGLE_STRIP,0,4);raf=requestAnimationFrame(draw);}
  return {
    enter(){if(!active){active=true;raf=requestAnimationFrame(draw);}},
    leave(){active=false;cancelAnimationFrame(raf);},
    destroy(){active=false;cancelAnimationFrame(raf);gl.deleteTexture(tex);gl.deleteBuffer(buffer);gl.deleteProgram(program);canvas.remove();}
  };
}
function board(visual,data){
  const graphic=svg(`<svg class="resume-x-scene__svg" viewBox="0 0 460 280" role="img" aria-label="Elektron plata: ma'lumotdan interfeysgacha">
    <rect x="30" y="24" width="400" height="232" rx="9" stroke-width="3"/>
    <path data-trace d="M 55 85 H 141 V 147 H 225 V 90 H 318 V 177 H 406"/>
    <path data-trace d="M 70 205 H 160 V 125 H 250 V 210 H 360"/>
    <path data-trace d="M 100 48 V 84 H 196 V 194 H 390"/>
    <rect x="47" y="60" width="68" height="54" rx="5"/>
    <rect x="163" y="102" width="87" height="57" rx="5"/>
    <rect x="303" y="155" width="85" height="54" rx="5"/>
    <circle cx="55" cy="85" r="5"/><circle cx="406" cy="177" r="5"/><circle cx="360" cy="210" r="5"/>
    <text x="55" y="52">INPUT</text><text x="174" y="96">LOGIC</text><text x="308" y="148">OUTPUT</text>
  </svg>`);
  visual.appendChild(graphic);
  return {enter(){},leave(){},destroy(){graphic.remove();}};
}
function blueprint(visual,data){
  const graphic=svg(`<svg class="resume-x-scene__svg" viewBox="0 0 460 280" role="img" aria-label="To'rt xonali loyihalash rejasi">
    <path data-trace d="M 45 35 H 410 V 242 H 45 Z M 245 35 V 242 M 45 136 H 245 M 245 172 H 410"/>
    <path data-trace d="M 245 106 L 274 106 A 29 29 0 0 1 245 135 M 102 136 L 102 107 A 29 29 0 0 0 73 136"/>
    <circle cx="60" cy="52" r="3"/><circle cx="392" cy="221" r="3"/>
    <text x="70" y="85">01 / IDEA</text><text x="270" y="85">02 / DESIGN</text>
    <text x="72" y="191">03 / BUILD</text><text x="270" y="220">04 / TEST</text>
  </svg>`);
  visual.appendChild(graphic);
  return {enter(){},leave(){},destroy(){graphic.remove();}};
}
function receipt(visual,data,reduced){
  const canvas=element('canvas');visual.appendChild(canvas);
  let percent=reduced?1:0,active=false,raf=0,last=0;
  function draw(){
    const {ctx,w,h}=measure(canvas);
    if(!ctx)return;
    ctx.clearRect(0,0,w,h);ctx.fillStyle='#13201d';ctx.fillRect(0,0,w,h);
    const paperW=Math.min(w*.73,330),x=(w-paperW)/2,top=8,bottom=Math.max(15,h-13);
    ctx.save();
    ctx.beginPath();ctx.rect(x,top,paperW,(bottom-top)*percent);ctx.clip();
    ctx.fillStyle='#dfdbc9';ctx.fillRect(x,top,paperW,bottom-top);
    ctx.fillStyle='#223b32';ctx.font='bold 15px monospace';ctx.textAlign='center';
    ctx.fillText('RECEIPT / SYSTEM',w/2,top+39);
    ctx.font='12px monospace';ctx.textAlign='left';
    data.items.slice(0,5).forEach((item,i)=>{
      ctx.fillText('■ '+String(item).slice(0,32),x+16,top+76+i*31);
    });
    ctx.strokeStyle='#7d8276';ctx.setLineDash([4,4]);ctx.beginPath();ctx.moveTo(x+15,bottom-53);ctx.lineTo(x+paperW-15,bottom-53);ctx.stroke();
    ctx.fillText('VERIFIED  /  ↓',x+16,bottom-27);ctx.restore();
    ctx.fillStyle='#c6a87f';
    for(let i=0;i<Math.round(w/8);i++){
      ctx.fillRect(i*8,0,2,2);ctx.fillRect(i*8,h-2,2,2);
    }
  }
  const resize=()=>draw();window.addEventListener('resize',resize,{passive:true});
  draw();
  function animate(t){raf=0;if(!active)return;const dt=last?(t-last)/1000:1/60;last=t;percent=Math.min(1,percent+dt*.52);draw();if(percent<1)raf=requestAnimationFrame(animate);}
  return {enter(){active=true; if(!reduced)raf=requestAnimationFrame(animate);else draw();},leave(){active=false;cancelAnimationFrame(raf);},destroy(){cancelAnimationFrame(raf);window.removeEventListener('resize',resize);canvas.remove();}};
}
function tactics(visual,data,reduced){
  const canvas=element('canvas');visual.appendChild(canvas);
  const nodes=data.items.slice(0,4).map((label,i)=>({label,x:0,y:0,vx:0,vy:0,i}));
  function draw(ctx,w,h,t){
    ctx.fillStyle='#101b18';ctx.fillRect(0,0,w,h);
    ctx.strokeStyle='#8aa88b44';ctx.lineWidth=1;
    for(let x=20;x<w;x+=24){ctx.beginPath();ctx.moveTo(x,0);ctx.lineTo(x,h);ctx.stroke();}
    for(let y=10;y<h;y+=24){ctx.beginPath();ctx.moveTo(0,y);ctx.lineTo(w,y);ctx.stroke();}
    const centerX=w/2,centerY=h/2;
    for(const p of nodes){
      const a=p.i*Math.PI/2+t*.16;
      const tx=centerX+Math.cos(a)*w*.27,ty=centerY+Math.sin(a)*h*.29;
      if(p.x===0){p.x=tx+20;p.y=ty-20;}
      const dx=tx-p.x,dy=ty-p.y;
      p.vx=(p.vx+dx*.034)*.80;p.vy=(p.vy+dy*.034)*.80;
      p.x+=p.vx;p.y+=p.vy;
      ctx.strokeStyle='#ddc18a';ctx.beginPath();ctx.moveTo(centerX,centerY);ctx.lineTo(p.x,p.y);ctx.stroke();
      ctx.fillStyle='#b4e9bb';ctx.beginPath();ctx.arc(p.x,p.y,6,0,Math.PI*2);ctx.fill();
      ctx.fillStyle='#fff3d7';ctx.font='11px monospace';ctx.textAlign='center';
      ctx.fillText(String(p.label).slice(0,13),p.x,p.y-13);
    }
    ctx.strokeStyle='#a6d5a1';ctx.lineWidth=2;ctx.beginPath();ctx.arc(centerX,centerY,13,0,Math.PI*2);ctx.stroke();
  }
  const player=playerCanvas(canvas,(ctx,w,h,t)=>draw(ctx,w,h,reduced?0:t));
  if(reduced){const {ctx,w,h}=measure(canvas);if(ctx)draw(ctx,w,h,0);}
  return player;
}
function network(visual,data,reduced){
  const canvas=element('canvas');visual.appendChild(canvas);
  const labels=data.items.slice(0,8);
  const nodes=labels.map((label,i)=>({label,x:.5+Math.cos(i*2.399)*.22,y:.5+Math.sin(i*2.399)*.22,vx:0,vy:0}));
  function render(ctx,w,h,t){
    ctx.fillStyle='#0b181b';ctx.fillRect(0,0,w,h);
    nodes.forEach((n,i)=>{
      for(let j=i+1;j<nodes.length;j++){
        const m=nodes[j],dx=n.x-m.x,dy=n.y-m.y;
        const distance=Math.sqrt(dx*dx+dy*dy)||.01;
        const push=.00018/(distance*distance);
        n.vx+=dx/distance*push;m.vx-=dx/distance*push;
        n.vy+=dy/distance*push;m.vy-=dy/distance*push;
      }
      n.vx+=(.5-n.x)*.0005;n.vy+=(.5-n.y)*.0005;
      n.vx*=.91;n.vy*=.91;
      n.x=clamp(n.x+n.vx,.12,.88);
      n.y=clamp(n.y+n.vy,.19,.82);
    });
    ctx.strokeStyle='#7db2af74';ctx.lineWidth=1.2;
    nodes.forEach((n,i)=>nodes.slice(i+1,i+3).forEach(m=>{
      ctx.beginPath();ctx.moveTo(n.x*w,n.y*h);ctx.lineTo(m.x*w,m.y*h);ctx.stroke();
    }));
    for(const n of nodes){
      ctx.fillStyle='#b3ddc0';ctx.beginPath();ctx.arc(n.x*w,n.y*h,5,0,Math.PI*2);ctx.fill();
      ctx.fillStyle='#e7f5e8';ctx.font='11px monospace';ctx.textAlign='center';
      ctx.fillText(String(n.label).slice(0,14),n.x*w,n.y*h-11);
    }
    ctx.strokeStyle='#9de2b56e';
    const outer=12+(t*46)%Math.max(w,h);
    ctx.beginPath();ctx.arc(w/2,h/2,outer,0,Math.PI*2);ctx.stroke();
  }
  const player=playerCanvas(canvas,(ctx,w,h,t)=>render(ctx,w,h,reduced?0:t));
  if(reduced){const {ctx,w,h}=measure(canvas);if(ctx)render(ctx,w,h,0);}
  return player;
}
function shutdown(visual,data){
  const node=element('div','resume-x-scene__shutdown');
  node.append(element('span','',data.items.join(' / ')),element('span','resume-x-scene__shutdown-line'));
  visual.appendChild(node);
  return {enter(){},leave(){},destroy(){node.remove();}};
}
const EFFECTS={event:crt,board,receipt,plan:blueprint,tactics,network,shutdown};
export function mountScenes(parent,sections,{reduced=false}={}){
  const instances=[];
  const observer='IntersectionObserver' in window?new IntersectionObserver(entries=>{
    for(const entry of entries){
      const item=instances.find(i=>i.element===entry.target);
      if(!item)continue;
      if(entry.isIntersecting){
        if(!item.effect){item.effect=(EFFECTS[item.data.type]||shutdown)(item.visual,item.data,reduced);}
        item.element.classList.add('is-active');
        item.effect.enter();
        const gsap=window.gsap;
        if(gsap&&!reduced){gsap.fromTo(item.element,{opacity:.55,y:18},{opacity:1,y:0,duration:.75,ease:'power2.out',overwrite:true});}
      }else{
        item.element.classList.remove('is-active');
        item.effect?.leave();
      }
    }
  },{rootMargin:'180px 0px',threshold:.12}):null;

  for(const data of sections){
    const card=element('section','resume-x-scene');
    card.id='resume-experience-'+String(data.id).replace(/[^a-z0-9-]/g,'');
    const copy=element('div','resume-x-scene__copy');
    copy.append(element('span','resume-experience__eyebrow',data.eyebrow),
      element('h3','',data.title),element('p','',data.intro));
    if(data.items?.length){
      const details=element('details','resume-x-scene__detail');
      details.append(element('summary','', 'Sahna mazmuni'));
      details.append(element('p','',data.items.join(' · ')));
      copy.append(details);
    }
    const visual=element('div','resume-x-scene__visual');
    visual.setAttribute('aria-hidden','true');
    card.append(copy,visual);parent.append(card);
    const instance={element:card,visual,data,effect:null};instances.push(instance);
    if(observer)observer.observe(card);
    else{
      instance.effect=(EFFECTS[data.type]||shutdown)(visual,data,reduced);
      instance.effect.enter();card.classList.add('is-active');
    }
  }
  return {
    enter(){},
    leave(){instances.forEach(i=>i.effect?.leave());},
    destroy(){observer?.disconnect();instances.forEach(i=>{i.effect?.destroy();i.element.remove();});}
  };
}
