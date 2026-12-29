/* DUALIZM Resume Book: 40-segment GPU-deformed paper and per-leaf springs.
   Only imported from the resume experience loader near viewport. */
const THREE_CDN = 'https://cdn.jsdelivr.net/npm/three@0.170.0/build/three.module.js';
const VERTEX_SHADER = `
uniform float uTurn;
uniform float uBend;
varying vec2 vUv;
varying vec3 vNormalPaper;
void main() {
  vUv = uv;
  float s = position.x; // geometry translated: 0..page width, from spine
  float theta = clamp(uTurn, -0.04, 1.04) * 3.14159265;
  float k = uBend * sin(theta);
  vec3 p = position;
  if (abs(k) > 0.0001) {
    p.x = (sin(theta + k * s) - sin(theta)) / k;
    // Integral of -sin(theta + k*s); continuous at k -> 0.
    p.z = (cos(theta + k * s) - cos(theta)) / k;
  } else {
    p.x = s * cos(theta);
    p.z = -s * sin(theta);
  }
  vec3 tangent = normalize(vec3(cos(theta + k*s), 0.0, -sin(theta + k*s)));
  vNormalPaper = normalize(vec3(-tangent.z, 0.0, tangent.x));
  gl_Position = projectionMatrix * modelViewMatrix * vec4(p, 1.0);
}`;
const FRAGMENT_SHADER = `
precision mediump float;
uniform sampler2D uFront;
uniform sampler2D uBack;
varying vec2 vUv;
varying vec3 vNormalPaper;
void main() {
  bool front = gl_FrontFacing;
  vec2 coords = front ? vUv : vec2(1.0 - vUv.x, vUv.y);
  vec4 paper = front ? texture2D(uFront, coords) : texture2D(uBack, coords);
  vec3 normal = normalize(front ? vNormalPaper : -vNormalPaper);
  vec3 lightDir = normalize(vec3(-0.36, 0.55, 0.76));
  float shade = 0.78 + max(dot(normal, lightDir), 0.0) * 0.22;
  // The back is slightly translucent-looking, with ink bleeding subtly.
  vec3 translucentInk = mix(paper.rgb, vec3(0.965, 0.924, 0.847), front ? 0.0 : 0.20);
  gl_FragColor = vec4(translucentInk * shade, front ? 1.0 : 0.94);
}`;

const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

function drawPaper(THREE, page, index, back, lowQuality) {
  const canvas = document.createElement('canvas');
  canvas.width = lowQuality ? 512 : 768;
  canvas.height = lowQuality ? 704 : 1056;
  const ctx = canvas.getContext('2d', { alpha: false });
  if (!ctx) throw new Error('2D texture canvas unavailable');

  const scale = canvas.width / 768;
  ctx.scale(scale, scale);
  ctx.fillStyle = '#f5ead7';
  ctx.fillRect(0, 0, 768, 1056);

  // Subtle fiber texture, deterministic (no per-frame work).
  ctx.globalAlpha = .11;
  for (let i=0; i<400; i++) {
    const x = (i * 173 + index * 59) % 768;
    const y = (i * 311 + index * 37) % 1056;
    ctx.fillStyle = i % 3 ? '#978262' : '#fff';
    ctx.fillRect(x,y,1 + i % 3,2 + i % 4);
  }
  ctx.globalAlpha = 1;
  const margin=74, full=620;
  ctx.fillStyle = '#977b50';
  ctx.font = 'bold 20px monospace';
  ctx.fillText((back ? 'VERSO / ' : 'RECTO / ') + (page.eyebrow || ''), margin, 103);
  ctx.strokeStyle = '#c9bba3';
  ctx.lineWidth = 2;
  ctx.beginPath();
  ctx.moveTo(margin,135);ctx.lineTo(margin+full,135);ctx.stroke();

  ctx.fillStyle = '#282a2d';
  ctx.font = 'bold 57px Georgia, serif';
  const title = String(page.title || '');
  let y = wrap(ctx,title,margin,233,full,70,2);
  y += 35;
  ctx.fillStyle = '#3e4041';
  ctx.font = '29px Georgia, serif';
  y = wrap(ctx,String(page.body || ''),margin,y,full,48,12);
  ctx.strokeStyle = '#d4c3a9';
  ctx.beginPath();ctx.moveTo(margin,940);ctx.lineTo(margin+full,940);ctx.stroke();
  ctx.fillStyle = '#977b50';
  ctx.font = 'bold 19px monospace';
  ctx.fillText(String(page.footer || ''),margin,990);
  ctx.textAlign='right';
  ctx.fillText(String(index+1).padStart(2,'0'),694,990);

  const texture = new THREE.CanvasTexture(canvas);
  texture.colorSpace = THREE.SRGBColorSpace;
  texture.anisotropy = 2;
  return texture;
}
function wrap(ctx,text,x,y,maxWidth,lineHeight,maxLines) {
  let lines = 0;
  for (const paragraph of text.split('\n')) {
    if (!paragraph.trim()) { y += lineHeight*.55; continue; }
    let line = '';
    for (const word of paragraph.split(/\s+/)) {
      const trial = line ? line + ' ' + word : word;
      if (line && ctx.measureText(trial).width > maxWidth) {
        ctx.fillText(line,x,y);
        y += lineHeight;
        lines++;
        if (lines>=maxLines) return y;
        line=word;
      } else line=trial;
    }
    if(line){ctx.fillText(line,x,y);y+=lineHeight;lines++;}
    if (lines>=maxLines) return y;
  }
  return y;
}

export async function mountBook(host, content) {
  if (!host || !window.WebGLRenderingContext) throw new Error('WebGL unavailable');
  const THREE = await import(THREE_CDN);
  const canvasHost = host.querySelector('[data-resume-book-canvas]');
  if (!canvasHost?.isConnected) throw new Error('Book host detached');
  const lowQuality = (navigator.deviceMemory && navigator.deviceMemory < 4)
    || (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 4)
    || matchMedia('(max-width: 520px)').matches;
  const renderer = new THREE.WebGLRenderer({ antialias: !lowQuality, alpha: true, powerPreference: 'low-power' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, lowQuality ? 1.5 : 2));
  renderer.outputColorSpace=THREE.SRGBColorSpace;
  const element=renderer.domElement;
  element.setAttribute('aria-hidden','true');
  canvasHost.appendChild(element);

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(34, 1, .1, 40);
  camera.position.set(0, .08, 7.9);
  camera.lookAt(0,0,0);
  const root = new THREE.Group();
  root.position.x=-.08;
  root.rotation.x=-.16;
  scene.add(root);

  const geometry = new THREE.PlaneGeometry(2.03, 2.88, 40, 5);
  geometry.translate(1.015, 0, 0);
  const pages = [content.cover, ...content.pages];
  const sheets = [];
  const textures = [];
  const mats = [];
  for(let i=0;i<pages.length;i++){
    const face=drawPaper(THREE,pages[i],i,false,lowQuality);
    const back=drawPaper(THREE,pages[Math.min(i+1,pages.length-1)],i,true,lowQuality);
    textures.push(face,back);
    const uniforms={
      uTurn:{value:0},uBend:{value:0},
      uFront:{value:face},uBack:{value:back}
    };
    const mat=new THREE.ShaderMaterial({
      vertexShader:VERTEX_SHADER,fragmentShader:FRAGMENT_SHADER,
      uniforms,side:THREE.DoubleSide,transparent:true,depthWrite:false
    });
    mats.push(mat);
    const mesh=new THREE.Mesh(geometry,mat);
    mesh.position.z=(pages.length-i)*.017;
    // First leaf is the cover and must render on top until turned.
    mesh.renderOrder=pages.length-i;
    root.add(mesh);
    sheets.push({pos:0,vel:0,turn:0,bend:0,mesh,uniforms,stiffness:88+i*5,damping:11+i*.55});
  }
  // Fixed left page and textured bookboard, intentionally simple.
  const leftGeo=new THREE.PlaneGeometry(2.03,2.9);
  const leftTexture=drawPaper(THREE,content.cover,-1,true,lowQuality);
  textures.push(leftTexture);
  const leftMat=new THREE.MeshBasicMaterial({map:leftTexture,side:THREE.DoubleSide,color:'#e5dbc7'});
  mats.push(leftMat);
  const left=new THREE.Mesh(leftGeo,leftMat);
  left.position.set(-1.015,0,-.03);
  root.add(left);
  const spineGeo=new THREE.BoxGeometry(.085,3,.13);
  const spineMat=new THREE.MeshStandardMaterial({color:0x947752,roughness:.8});
  const spine=new THREE.Mesh(spineGeo,spineMat);
  spine.position.set(0,0,-.035);
  scene.add(new THREE.AmbientLight(0xffffff, .8));
  const key=new THREE.DirectionalLight(0xffebce,1.2);key.position.set(2,4,5);scene.add(key);
  root.add(spine);

  let progress=0, tiltX=0, tiltY=0, flutter=0, velocity=0, active=false, disposed=false, raf=0, last=0,restFrames=0;
  function resize(){
    if(disposed||!canvasHost.isConnected) return;
    const {width,height}=canvasHost.getBoundingClientRect();
    if(width<50||height<50) return;
    renderer.setSize(width,height,false);
    camera.aspect=width/height;
    camera.position.z=width<520?11.8:7.9;
    camera.updateProjectionMatrix();
    renderer.render(scene,camera);
  }
  const ro='ResizeObserver' in window?new ResizeObserver(resize):null;
  ro?.observe(canvasHost);
  window.addEventListener('resize',resize,{passive:true});
  function frame(t){
    raf=0;
    if(!active||disposed) return;
    const dt=clamp(last?(t-last)/1000:1/60,1/180,1/28);
    last=t;
    velocity*=Math.exp(-dt*7.2);
    flutter*=Math.exp(-dt*5.5);
    let moving=false;
    const count=sheets.length;
    for(let i=0;i<count;i++){
      const sheet=sheets[i];
      const target=clamp(progress * (count+.35) - i*1.07,0,1);
      const accel=(target-sheet.pos)*sheet.stiffness-sheet.vel*sheet.damping;
      sheet.vel+=accel*dt;
      sheet.pos+=sheet.vel*dt;
      if (Math.abs(target-sheet.pos)+Math.abs(sheet.vel)>.002) moving=true;
      sheet.uniforms.uTurn.value=clamp(sheet.pos,-.02,1.02);
      sheet.uniforms.uBend.value=clamp(Math.abs(sheet.vel)*.10+Math.abs(velocity)*.42+flutter*.16,0,.9);
    }
    root.rotation.x += ((-.17+tiltX*.13)-root.rotation.x)*.09;
    root.rotation.y += (tiltY*.22-root.rotation.y)*.09;
    renderer.render(scene,camera);
    if(moving||Math.abs(velocity)>.001||Math.abs(flutter)>.001||restFrames<40){
      restFrames+=1;
      raf=requestAnimationFrame(frame);
    }else{
      last=0;
    }
  }
  function wake(){if(active&&!disposed&&!raf){restFrames=0;raf=requestAnimationFrame(frame);}}
  function setProgress(next,rawVelocity=0){
    progress=clamp(next,0,1);
    velocity=clamp(Math.abs(rawVelocity)*.00045,0,.9);
    wake();
  }
  function setTilt(x,y){tiltX=clamp(y,-1,1);tiltY=clamp(x,-1,1);wake();}
  function shake(){flutter=1;for(const sheet of sheets)sheet.vel+=(Math.random()-.5)*2.2;wake();}
  function setVisible(visible){
    active=!!visible;
    if(active){resize();wake();}
    else{cancelAnimationFrame(raf);raf=0;last=0;}
  }
  function destroy(){
    disposed=true;active=false;cancelAnimationFrame(raf);
    ro?.disconnect();window.removeEventListener('resize',resize);
    for(const texture of textures)texture.dispose();
    for(const mat of mats)mat.dispose();
    geometry.dispose();leftGeo.dispose();spineGeo.dispose();spineMat.dispose();
    renderer.dispose();element.remove();
  }
  resize();
  return {setProgress,setTilt,shake,setVisible,destroy};
}
