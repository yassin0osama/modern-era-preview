const $=s=>document.querySelector(s);
const esc=s=>String(s??'').replace(/[&<>'"]/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[m]));
let SITE={settings:{},projects:[]};
let REVEAL_OBSERVER=null;
let CURRENT_LANG=(localStorage.getItem('nasaq-lang')==='en'?'en':'ar');
let CURRENT_THEME=(localStorage.getItem('nasaq-theme')==='dark'?'dark':'light');
const REDUCED_MOTION=window.matchMedia?.('(prefers-reduced-motion: reduce)').matches===true;

function setText(sel,value){const el=$(sel);if(el&&value!==undefined&&value!==null&&String(value).trim()!=='')el.textContent=value}
function applySettings(s={}){
  if(s.primary)document.documentElement.style.setProperty('--primary',s.primary);
  if(s.accent)document.documentElement.style.setProperty('--accent',s.accent);
  setText('#brandName',s.brandName);setText('#footerBrand',s.brandName);
  setText('#heroEyebrow',s.heroEyebrow);setText('#heroTitle1',s.heroTitle1);setText('#heroTitle2',s.heroTitle2);setText('#heroSubtitle',s.heroSubtitle);
  setText('#aboutTitle',s.aboutTitle);setText('#aboutText',s.aboutText);
  if(s.logo){document.querySelectorAll('#brandLogo,#footerLogo,.hero-logo-plate img,.studio-wall img,.menu-mark img').forEach(img=>img.src=s.logo)}
  const ig=s.instagram||'https://www.instagram.com/identity.layout';
  const igEl=$('#instagramLink');if(igEl){igEl.href=ig;const label=ig.replace(/^https?:\/\/(www\.)?instagram\.com\//,'').replace(/[/?#].*$/,'');const st=igEl.querySelector('strong');if(st)st.textContent=label?'@'+label.replace(/^@/,''):'Instagram'}
  const email=$('#emailLink');if(s.email){email.hidden=false;email.href='mailto:'+s.email;email.querySelector('strong').textContent=s.email}else email.hidden=true;
  const phone=$('#phoneLink');if(s.phone){phone.hidden=false;phone.href='tel:'+String(s.phone).replace(/\s/g,'');phone.querySelector('strong').textContent=s.phone}else phone.hidden=true;
  const ar=$('#addressRow');if(s.address){ar.hidden=false;$('#addressText').textContent=s.address}else ar.hidden=true;
  const wa=$('#whatsappLink');if(s.whatsapp){wa.href='https://wa.me/'+String(s.whatsapp).replace(/\D/g,'');wa.target='_blank';wa.rel='noopener'}else{wa.href=ig;wa.target='_blank';wa.rel='noopener'}
}
function sortedProjects(){return [...(SITE.projects||[])].sort((a,b)=>(Number(a.order||0)-Number(b.order||0))||((b.featured?1:0)-(a.featured?1:0))||((b.createdAt||0)-(a.createdAt||0)))}
function renderProjects(){
  const ps=sortedProjects(),empty=$('#emptyWork'),filters=$('#filters');
  if(!ps.length){$('#projects').innerHTML='';filters.hidden=true;empty.hidden=false;return}
  empty.hidden=true;
  const cats=[...new Set(ps.map(p=>p.category).filter(Boolean))];
  const allLabel=(typeof v15Copy==='function'?v15Copy().all:'الكل');
  if(cats.length>1){filters.hidden=false;filters.innerHTML=`<button class="active" data-cat="__all">${esc(allLabel)}</button>`+cats.map(c=>`<button data-cat="${esc(c)}">${esc((typeof CURRENT_LANG!=='undefined'&&CURRENT_LANG==='en'&&typeof V15_CAT_EN!=='undefined')?(V15_CAT_EN[c]||c):c)}</button>`).join('');filters.querySelectorAll('button').forEach(b=>b.addEventListener('click',()=>{filters.querySelectorAll('button').forEach(x=>x.classList.remove('active'));b.classList.add('active');renderCards(b.dataset.cat==='__all'?ps:ps.filter(p=>p.category===b.dataset.cat))}))}else filters.hidden=true;
  renderCards(ps);
}
function renderCards(ps){
  const wrap=$('#projects');
  const count=Math.max(0,Math.min(ps.length,9));
  wrap.className='projects count-'+count;
  wrap.innerHTML=ps.map((raw,i)=>{const p=(typeof v15LocalizedProject==='function'?v15LocalizedProject(raw):raw);const openLabel=(typeof v15Copy==='function'?v15Copy().openProject:'فتح مشروع');return `<article class="project-card project-reveal ${p.featured?'featured':''}" style="--card-i:${Math.min(i,7)}" tabindex="0" role="button" data-id="${esc(raw.id)}" aria-label="${esc(openLabel)} ${esc(p.title)}"><div class="project-image"><img src="${esc(p.cover)}" alt="${esc(p.title)}" loading="lazy"></div><div class="project-meta"><div><h3>${esc(p.title)}</h3><span>${esc(p.category)}${p.year?' · '+esc(p.year):''}</span></div><b>↗</b></div></article>`}).join('');
  wrap.querySelectorAll('.project-card').forEach(c=>{const open=()=>openProject(c.dataset.id);c.addEventListener('click',open);c.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();open()}})});
  observeReveal(wrap);
  initProjectHover(wrap);
}
let PROJECT_VIEW={media:[],index:0,observer:null};
function projectMedia(p){return [p.cover,...(p.gallery||[])].filter(Boolean)}
function pad2(n){return String(n).padStart(2,'0')}
function updateGalleryUI(index){
  PROJECT_VIEW.index=Math.max(0,Math.min(index,PROJECT_VIEW.media.length-1));
  const pos=document.querySelector('#galleryPosition');
  if(pos)pos.textContent=pad2(PROJECT_VIEW.index+1)+' / '+pad2(PROJECT_VIEW.media.length);
  document.querySelectorAll('.gallery-dot').forEach((d,i)=>d.classList.toggle('active',i===PROJECT_VIEW.index));
  const prev=document.querySelector('#galleryPrev'),next=document.querySelector('#galleryNext');
  if(prev)prev.disabled=PROJECT_VIEW.media.length<2;
  if(next)next.disabled=PROJECT_VIEW.media.length<2;
}
function goGallery(index){
  const slides=[...document.querySelectorAll('.gallery-slide')];
  if(!slides.length)return;
  const target=(index+slides.length)%slides.length;
  slides[target].scrollIntoView({behavior:'smooth',block:'nearest',inline:'center'});
  updateGalleryUI(target);
}
function ensureLightbox(){
  let lb=document.querySelector('#imageLightbox');
  if(lb)return lb;
  lb=document.createElement('dialog');
  lb.id='imageLightbox';
  lb.className='image-lightbox';
  lb.innerHTML='<button class="lightbox-close" type="button" aria-label="Close">&times;</button><button class="lightbox-nav lightbox-prev" type="button" aria-label="Previous image">&#8592;</button><div class="lightbox-stage"><img id="lightboxImage" alt=""><span id="lightboxCounter"></span></div><button class="lightbox-nav lightbox-next" type="button" aria-label="Next image">&#8594;</button>';
  document.body.appendChild(lb);
  lb.querySelector('.lightbox-close').addEventListener('click',()=>lb.close());
  lb.querySelector('.lightbox-prev').addEventListener('click',()=>showLightbox(PROJECT_VIEW.index-1));
  lb.querySelector('.lightbox-next').addEventListener('click',()=>showLightbox(PROJECT_VIEW.index+1));
  lb.addEventListener('click',e=>{if(e.target===lb)lb.close()});
  lb.addEventListener('cancel',e=>{e.preventDefault();lb.close()});
  return lb;
}
function showLightbox(index){
  if(!PROJECT_VIEW.media.length)return;
  PROJECT_VIEW.index=(index+PROJECT_VIEW.media.length)%PROJECT_VIEW.media.length;
  const lb=ensureLightbox(),img=lb.querySelector('#lightboxImage'),counter=lb.querySelector('#lightboxCounter');
  img.src=PROJECT_VIEW.media[PROJECT_VIEW.index];
  img.alt='Project image '+(PROJECT_VIEW.index+1);
  counter.textContent=pad2(PROJECT_VIEW.index+1)+' / '+pad2(PROJECT_VIEW.media.length);
  lb.querySelector('.lightbox-prev').hidden=PROJECT_VIEW.media.length<2;
  lb.querySelector('.lightbox-next').hidden=PROJECT_VIEW.media.length<2;
  if(!lb.open)lb.showModal();
}
function setupProjectGallery(){
  const gallery=document.querySelector('#dialogGallery');
  if(!gallery)return;
  const slides=[...gallery.querySelectorAll('.gallery-slide')];
  const dots=[...document.querySelectorAll('.gallery-dot')];
  document.querySelector('#galleryPrev')?.addEventListener('click',()=>goGallery(PROJECT_VIEW.index-1));
  document.querySelector('#galleryNext')?.addEventListener('click',()=>goGallery(PROJECT_VIEW.index+1));
  dots.forEach((d,i)=>d.addEventListener('click',()=>goGallery(i)));
  slides.forEach((slide,i)=>slide.addEventListener('click',()=>showLightbox(i)));
  if(PROJECT_VIEW.observer)PROJECT_VIEW.observer.disconnect();
  if('IntersectionObserver'in window&&slides.length>1){
    PROJECT_VIEW.observer=new IntersectionObserver(entries=>{const hit=entries.filter(e=>e.isIntersecting).sort((a,b)=>b.intersectionRatio-a.intersectionRatio)[0];if(hit)updateGalleryUI(Number(hit.target.dataset.index||0))},{root:gallery,threshold:[.55,.7,.9]});
    slides.forEach(slide=>PROJECT_VIEW.observer.observe(slide));
  }
  updateGalleryUI(0);
}
function openProject(id){
  const raw=(SITE.projects||[]).find(x=>String(x.id)===String(id));if(!raw)return;
  const p=(typeof v15LocalizedProject==='function'?v15LocalizedProject(raw):raw);
  const media=projectMedia(raw);PROJECT_VIEW.media=media;PROJECT_VIEW.index=0;
  const galleryControls=media.length>1?'<div class="gallery-actions"><button id="galleryPrev" type="button" aria-label="Previous image">&#8592;</button><button id="galleryNext" type="button" aria-label="Next image">&#8594;</button></div>':'';
  const dots=media.length>1?'<div class="gallery-dots">'+media.map((_,i)=>'<button type="button" class="gallery-dot'+(i===0?' active':'')+'" aria-label="Image '+(i+1)+'"></button>').join('')+'</div>':'';
  const copy=(typeof v15Copy==='function'?v15Copy():{project:'PROJECT',images:'IMAGES',full:'عرض كامل'});
  document.querySelector('#dialogContent').innerHTML='<article class="project-detail"><header class="project-detail-head"><div class="project-detail-copy"><div class="dialog-kicker"><span>'+esc(p.category)+(p.year?' &middot; '+esc(p.year):'')+'</span><i></i><span>'+esc(copy.project)+'</span></div><h2>'+esc(p.title)+'</h2>'+(p.description?'<p class="lead">'+esc(p.description)+'</p>':'')+'</div><div class="detail-count"><span>'+esc(copy.images)+'</span><strong>'+pad2(media.length)+'</strong></div></header><section class="project-media-shell"><div class="gallery-topline"><span id="galleryPosition">01 / '+pad2(media.length)+'</span>'+galleryControls+'</div><div class="dialog-gallery" id="dialogGallery">'+media.map((src,i)=>'<button type="button" class="gallery-slide" data-index="'+i+'" aria-label="Open image '+(i+1)+' full screen"><img src="'+esc(src)+'" alt="'+esc(p.title)+'"><span class="zoom-hint"><em>'+esc(copy.full)+'</em><b>&#8599;</b></span></button>').join('')+'</div>'+dots+'</section></article>';
  const dialog=document.querySelector('#projectDialog');
  dialog.classList.remove('is-closing');
  dialog.showModal();
  requestAnimationFrame(()=>dialog.classList.add('is-open'));
  setupProjectGallery();
}
function closeProject(){
  const dialog=document.querySelector('#projectDialog');
  if(!dialog?.open)return;
  dialog.classList.add('is-closing');dialog.classList.remove('is-open');
  setTimeout(()=>{if(dialog.open)dialog.close();dialog.classList.remove('is-closing');if(PROJECT_VIEW.observer){PROJECT_VIEW.observer.disconnect();PROJECT_VIEW.observer=null}},180);
}
function observeReveal(root=document){
  const nodes=[...root.querySelectorAll('.reveal,.project-reveal')].filter(el=>!el.dataset.revealBound);
  if(REDUCED_MOTION||!('IntersectionObserver'in window)){nodes.forEach(el=>{el.dataset.revealBound='1';el.classList.add('in')});return}
  if(!REVEAL_OBSERVER){
    REVEAL_OBSERVER=new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');REVEAL_OBSERVER.unobserve(e.target)}}),{threshold:.085,rootMargin:'0px 0px -42px'});
  }
  nodes.forEach(el=>{el.dataset.revealBound='1';REVEAL_OBSERVER.observe(el)});
}
function initReveal(){observeReveal(document)}
function addStagger(){
  const groups=[
    ['.service-cards .service-card',85],
    ['.process-grid article',90],
    ['.about-features>div',70],
    ['.contact-lines>a,.contact-lines>div',60]
  ];
  groups.forEach(([sel,step])=>document.querySelectorAll(sel).forEach((el,i)=>el.style.setProperty('--reveal-delay',Math.min(i,6)*step+'ms')));
}
function initProjectHover(root=document){
  if(REDUCED_MOTION||!matchMedia('(hover:hover) and (pointer:fine)').matches)return;
  root.querySelectorAll('.project-card').forEach(card=>{
    if(card.dataset.tiltBound)return;card.dataset.tiltBound='1';
    card.addEventListener('pointermove',e=>{
      const r=card.getBoundingClientRect(),nx=(e.clientX-r.left)/r.width-.5,ny=(e.clientY-r.top)/r.height-.5;
      card.style.setProperty('--card-rx',(-ny*2.2).toFixed(2)+'deg');
      card.style.setProperty('--card-ry',(nx*3.0).toFixed(2)+'deg');
      card.style.setProperty('--img-x',(nx*-5).toFixed(2)+'px');
      card.style.setProperty('--img-y',(ny*-4).toFixed(2)+'px');
    });
    card.addEventListener('pointerleave',()=>{
      card.style.setProperty('--card-rx','0deg');card.style.setProperty('--card-ry','0deg');card.style.setProperty('--img-x','0px');card.style.setProperty('--img-y','0px');
    });
  });
}
function initHeroMotion(){
  const hero=$('.hero');if(!hero)return;
  document.documentElement.classList.add(REDUCED_MOTION?'motion-reduced':'motion-enabled');
  requestAnimationFrame(()=>requestAnimationFrame(()=>document.body.classList.add('site-ready')));
  if(REDUCED_MOTION)return;
  if(matchMedia('(hover:hover) and (pointer:fine)').matches){
    hero.addEventListener('pointermove',e=>{
      const r=hero.getBoundingClientRect(),x=((e.clientX-r.left)/r.width-.5),y=((e.clientY-r.top)/r.height-.5);
      hero.style.setProperty('--plate-rx',(-y*3.2).toFixed(2)+'deg');
      hero.style.setProperty('--plate-ry',(x*4.5).toFixed(2)+'deg');
      hero.style.setProperty('--plate-x',(x*10).toFixed(2)+'px');
      hero.style.setProperty('--plate-y',(y*7).toFixed(2)+'px');
      hero.style.setProperty('--pattern-x',(x*-8).toFixed(2)+'px');
      hero.style.setProperty('--pattern-y',(y*-5).toFixed(2)+'px');
    });
    hero.addEventListener('pointerleave',()=>{
      ['--plate-rx','--plate-ry'].forEach(v=>hero.style.setProperty(v,'0deg'));
      ['--plate-x','--plate-y','--pattern-x','--pattern-y'].forEach(v=>hero.style.setProperty(v,'0px'));
    });
  }
}
function initScrollMotion(){
  const topbar=$('#topbarWrap'),hero=$('.hero');
  let progress=document.querySelector('.scroll-progress');
  if(!progress){progress=document.createElement('div');progress.className='scroll-progress';progress.setAttribute('aria-hidden','true');progress.innerHTML='<i></i>';document.body.appendChild(progress)}
  const bar=progress.querySelector('i');let ticking=false;
  const update=()=>{
    ticking=false;const y=window.scrollY||0,max=Math.max(1,document.documentElement.scrollHeight-window.innerHeight),ratio=Math.min(1,y/max);
    if(bar)bar.style.transform=`scaleX(${ratio})`;
    topbar?.classList.toggle('scrolled',y>34);
    if(hero&&!REDUCED_MOTION){
      const hp=Math.min(1,Math.max(0,y/Math.max(1,hero.offsetHeight)));
      hero.style.setProperty('--hero-scroll-y',(hp*-18).toFixed(1)+'px');
      hero.style.setProperty('--hero-scroll-bg',(hp*10).toFixed(1)+'px');
      hero.style.setProperty('--orbit-turn',(hp*22).toFixed(1)+'deg');
    }
  };
  const onScroll=()=>{if(!ticking){ticking=true;requestAnimationFrame(update)}};
  addEventListener('scroll',onScroll,{passive:true});addEventListener('resize',onScroll,{passive:true});update();
}
function initMotion(){addStagger();initHeroMotion();initScrollMotion();initProjectHover(document)}
function initNav(){const navLinks=[...document.querySelectorAll('.desktop-nav a')];const sections=['top','about','services','work','process','contact'].map(id=>document.getElementById(id)).filter(Boolean);if('IntersectionObserver'in window){const io=new IntersectionObserver(es=>{const hit=es.filter(e=>e.isIntersecting).sort((a,b)=>b.intersectionRatio-a.intersectionRatio)[0];if(!hit)return;navLinks.forEach(a=>a.classList.toggle('active',a.getAttribute('href')==='#'+hit.target.id))},{threshold:[.18,.3,.5],rootMargin:'-80px 0px -55%'});sections.forEach(s=>io.observe(s))}}
function initMenu(){const btn=$('#mobileMenuBtn'),menu=$('#mobileMenu');if(!btn||!menu)return;const close=()=>{menu.classList.remove('open');menu.setAttribute('aria-hidden','true');btn.setAttribute('aria-expanded','false');document.body.classList.remove('menu-open')};btn.addEventListener('click',()=>{const o=!menu.classList.contains('open');menu.classList.toggle('open',o);menu.setAttribute('aria-hidden',String(!o));btn.setAttribute('aria-expanded',String(o));document.body.classList.toggle('menu-open',o)});menu.querySelectorAll('[data-close]').forEach(a=>a.addEventListener('click',close))}
function initMagnetic(){if(!matchMedia('(hover:hover) and (pointer:fine)').matches)return;document.querySelectorAll('.magnetic').forEach(el=>{el.addEventListener('mousemove',e=>{const r=el.getBoundingClientRect();const x=(e.clientX-r.left-r.width/2)*.09,y=(e.clientY-r.top-r.height/2)*.12;el.style.transform=`translate(${x}px,${y}px)`});el.addEventListener('mouseleave',()=>el.style.transform='')})}
async function init(){const r=await fetch('/api/site',{cache:'no-store'});SITE=await r.json();applySettings(SITE.settings||{});renderProjects();setText('#yearNow',new Date().getFullYear());initReveal();initNav();initMenu();initMagnetic();initMotion();initV15Experience()}
$('#dialogClose').addEventListener('click',closeProject);$('#projectDialog').addEventListener('click',e=>{if(e.target===$('#projectDialog'))closeProject()});$('#projectDialog').addEventListener('cancel',e=>{e.preventDefault();closeProject()});document.addEventListener('keydown',e=>{const lb=$('#imageLightbox');if(lb?.open){if(e.key==='ArrowLeft')showLightbox(PROJECT_VIEW.index-1);if(e.key==='ArrowRight')showLightbox(PROJECT_VIEW.index+1)}});
init().catch(err=>{console.error(err);initReveal();initMenu()});

/* ===== V13 premium navigation + smooth anchor navigation ===== */
function initPremiumNavV12(){
  const topbar=document.querySelector('.topbar');
  const nav=document.querySelector('.desktop-nav');
  if(!topbar||!nav)return;
  let indicator=nav.querySelector('.nav-indicator');
  if(!indicator){indicator=document.createElement('i');indicator.className='nav-indicator';nav.appendChild(indicator)}
  const links=[...nav.querySelectorAll('a')];
  const place=(link,instant=false)=>{
    if(!link)return;
    const nr=nav.getBoundingClientRect(),lr=link.getBoundingClientRect();
    if(instant)indicator.style.transition='none';
    indicator.style.width=Math.max(18,lr.width)+'px';
    indicator.style.transform=`translateX(${lr.left-nr.left}px)`;
    indicator.style.opacity='1';
    if(instant)requestAnimationFrame(()=>indicator.style.removeProperty('transition'));
  };
  const active=()=>links.find(a=>a.classList.contains('active'))||links[0];
  place(active(),true);
  links.forEach(a=>{
    a.addEventListener('mouseenter',()=>place(a));
    a.addEventListener('focus',()=>place(a));
  });
  nav.addEventListener('mouseleave',()=>place(active()));
  const mo=new MutationObserver(()=>place(active()));
  links.forEach(a=>mo.observe(a,{attributes:true,attributeFilter:['class']}));
  addEventListener('resize',()=>place(active(),true),{passive:true});
  if(matchMedia('(hover:hover) and (pointer:fine)').matches){
    topbar.addEventListener('pointermove',e=>{
      const r=topbar.getBoundingClientRect();
      topbar.style.setProperty('--nav-x',(((e.clientX-r.left)/r.width)*100).toFixed(1)+'%');
      topbar.style.setProperty('--nav-y',(((e.clientY-r.top)/r.height)*100).toFixed(1)+'%');
    });
    topbar.addEventListener('pointerleave',()=>{topbar.style.setProperty('--nav-x','50%');topbar.style.setProperty('--nav-y','50%')});
  }
}

function initSmoothAnchorV13(){
  const clamp=(v,a,b)=>Math.max(a,Math.min(b,v));
  const ease=t=>t<.5?4*t*t*t:1-Math.pow(-2*t+2,3)/2;
  const animateTo=(to)=>{
    if(REDUCED_MOTION){scrollTo(0,to);return}
    const from=scrollY;
    const distance=Math.abs(to-from);
    if(distance<2)return;
    // Smooth and deliberate, but never sluggish. Long jumps get only a little more time.
    const duration=clamp(520+distance*.075,560,920);
    const started=performance.now();
    const frame=now=>{
      const t=clamp((now-started)/duration,0,1);
      scrollTo(0,from+(to-from)*ease(t));
      if(t<1)requestAnimationFrame(frame);
    };
    requestAnimationFrame(frame);
  };
  document.querySelectorAll('a[href^="#"]').forEach(a=>a.addEventListener('click',e=>{
    const id=a.getAttribute('href');
    if(!id||id==='#')return;
    const dest=document.querySelector(id);
    if(!dest)return;
    e.preventDefault();
    const top=Math.max(0,dest.getBoundingClientRect().top+scrollY-72);
    animateTo(top);
    history.replaceState(null,'',id);
  }));
}
requestAnimationFrame(()=>requestAnimationFrame(()=>{initPremiumNavV12();initSmoothAnchorV13()}));

/* ===== V14 detached brand + unclipped capability strip + silk anchor navigation ===== */
function initHeaderArchitectureV14(){
  const wrap=document.querySelector('#topbarWrap');
  const topbar=wrap?.querySelector('.topbar');
  const brand=topbar?.querySelector('.brand');
  if(!wrap||!topbar||!brand||wrap.querySelector('.v14-header-shell'))return;

  const shell=document.createElement('div');
  shell.className='v14-header-shell';
  const dock=document.createElement('div');
  dock.className='v14-brand-dock';

  wrap.insertBefore(shell,topbar);
  dock.appendChild(brand);
  topbar.classList.add('brand-detached');
  shell.appendChild(dock);
  shell.appendChild(topbar);

  // Keep the work capability card visually overlapping the hero, but outside
  // the hero's clipping context so its bottom edge and rounded corners survive.
  const hero=document.querySelector('.hero');
  const strip=hero?.querySelector('.capability-strip');
  if(hero&&strip){
    strip.classList.add('v14-capability-dock');
    hero.insertAdjacentElement('afterend',strip);
  }
}

function initSilkAnchorNavigationV14(){
  // V13 bound its own handler. This capture-phase handler owns navigation now,
  // preventing the older listener from creating a second/accelerated animation.
  const clamp=(v,a,b)=>Math.max(a,Math.min(b,v));
  const easeInOutQuint=t=>.5-.5*Math.cos(Math.PI*t);
  let raf=0;

  const animateTo=(targetY)=>{
    if(raf)cancelAnimationFrame(raf);
    if(REDUCED_MOTION){window.scrollTo(0,targetY);return}
    const from=window.scrollY||0;
    const delta=targetY-from;
    const distance=Math.abs(delta);
    if(distance<2)return;
    // Deliberate, symmetric and smooth in both directions; not sluggish.
    const duration=clamp(820+distance*.11,900,1480);
    const start=performance.now();
    const tick=now=>{
      const t=clamp((now-start)/duration,0,1);
      window.scrollTo(0,from+delta*easeInOutQuint(t));
      if(t<1)raf=requestAnimationFrame(tick); else raf=0;
    };
    raf=requestAnimationFrame(tick);
  };

  document.addEventListener('click',e=>{
    const a=e.target.closest?.('a[href^="#"]');
    if(!a)return;
    const href=a.getAttribute('href');
    if(!href||href==='#')return;
    const dest=document.querySelector(href);
    if(!dest)return;
    e.preventDefault();
    e.stopImmediatePropagation();
    const header=document.querySelector('#topbarWrap');
    const offset=(header?.getBoundingClientRect().height||70)+10;
    const y=Math.max(0,dest.getBoundingClientRect().top+window.scrollY-offset);
    animateTo(y);
    try{history.replaceState(null,'',href)}catch(_){ }

    // If navigation originated in the mobile menu, close it immediately while
    // the page glides to the requested section.
    const menu=document.querySelector('#mobileMenu');
    const btn=document.querySelector('#mobileMenuBtn');
    if(menu?.classList.contains('open')){
      menu.classList.remove('open');
      menu.setAttribute('aria-hidden','true');
      btn?.setAttribute('aria-expanded','false');
      document.body.classList.remove('menu-open');
    }
  },true);
}

requestAnimationFrame(()=>requestAnimationFrame(()=>{
  initHeaderArchitectureV14();
  initSilkAnchorNavigationV14();
}));


/* ===== V15 adaptive free brand + bilingual + dark mode ===== */
const V15_COPY={
  ar:{
    title:'نسق الهوية',description:'نسق الهوية — حلول الهوية البصرية والطباعة والتغليف والإعلان.',
    nav:['الرئيسية','من نحن','خدماتنا','أعمالنا','طريقتنا','تواصل معنا'],cta:'تواصل معنا',
    mobile:['الرئيسية','من نحن','خدماتنا','أعمالنا','تواصل معنا'],
    heroEyebrow:'هوية بصرية · طباعة · تغليف · إعلان',heroTitle1:'نصنع حضورًا',heroTitle2:'يُرى ويُتذكّر.',heroSubtitle:'من الفكرة إلى التنفيذ، نصنع حلولًا بصرية تجمع بين الإبداع والدقة وتمنح علامتك حضورًا يليق بها.',
    explore:'استكشف أعمالنا',quote:'اطلب عرض سعر',caps:[['هوية بصرية','Brand Identity'],['طباعة','Print Production'],['تغليف','Packaging'],['إعلان وواجهات','Advertising']],
    labels:['من نحن','خدماتنا','أعمالنا','طريقتنا'],aboutPill:'نسق الهوية',aboutTitle:'حيث تلتقي الفكرة <em>بالهوية.</em>',aboutText:'نحن فريق متخصص في بناء التجارب البصرية؛ من الهوية والتصميم إلى الطباعة والتغليف والتنفيذ الإعلاني، بمنهج يهتم بالتفاصيل قبل أي شيء.',
    features:[['إبداع له هدف','حلول بصرية تخدم الفكرة قبل الزخرفة.'],['تنفيذ دقيق','تفاصيل وخامات وتشطيبات محسوبة.'],['حلول متكاملة','من أول التصور حتى المنتج النهائي.'],['تواصل واضح','خطوات مرتبة ونتيجة مفهومة.']],
    servicesKicker:'ما الذي نصنعه؟',servicesTitle:'كل ما تحتاجه علامتك<br><em>في مكان واحد.</em>',servicesLead:'خدمات مرنة تبدأ من فكرة صغيرة وقد تصل إلى تنفيذ هوية ومطبوعات وتجربة بصرية كاملة.',
    services:[['الهوية البصرية','شعار، نظام ألوان، تطبيقات وهوية متماسكة تبني حضورًا واضحًا.','ابدأ مشروعك ↗'],['المطبوعات','تصميم وتنفيذ المطبوعات باختيار الخامة والتشطيب المناسبين للمنتج.','اعرف أكثر ↗'],['التغليف والعبوات','باكدجنج يجمع بين الوظيفة، الشكل، والانطباع القوي عند العميل.','اعرف أكثر ↗'],['الإعلان والواجهات','حلول دعائية وواجهات وهوية مكانية من الفكرة إلى التنفيذ.','اعرف أكثر ↗']],
    workPill:'Selected Work',workTitle:'نماذج من<br><em>أعمالنا.</em>',workLead:'إنت تضيف المشاريع من لوحة الإدارة، والموقع يرتبها ويعرضها تلقائيًا بنفس التجربة.',
    trust:'نصنع لعلامات من قطاعات مختلفة',processPill:'WORKFLOW',processTitle:'من الفكرة<br><em>للواقع.</em>',processLead:'مسار واضح يخلّي القرار أسرع، والتعديلات أهدى، والنتيجة أقرب من اللي في بالك.',
    process:[['نفهم','نسمع فكرتك، جمهورك والهدف المطلوب من المشروع.'],['نصمّم','نحوّل الفكرة إلى اتجاه بصري واضح قابل للتطوير.'],['نراجع','نضبط التفاصيل والخامات والمقاسات قبل التنفيذ.'],['ننفّذ','نخرج المنتج النهائي بصورة متماسكة ومهنية.']],
    quoteOver:'التفاصيل ليست مرحلة أخيرة',quoteTitle:'هي الشيء الذي يجعل<br><em>الهوية تُصدَّق.</em>',contactPill:'تواصل معنا',contactTitle:'نحن هنا<br><em>لخدمتك.</em>',contactLead:'شاركنا فكرتك، ونبدأ سوا من أول خطوة.',contactBtn:'ابدأ مشروعك الآن',
    email:'البريد الإلكتروني',phone:'الهاتف',address:'العنوان',rights:'جميع الحقوق محفوظة',back:'العودة للأعلى ↑',all:'الكل',openProject:'فتح مشروع',images:'صور',project:'PROJECT',full:'عرض كامل',dark:'الوضع الداكن',light:'الوضع الفاتح',langAction:'English'
  },
  en:{
    title:'Nasaq Al-Huwiyah',description:'Nasaq Al-Huwiyah — brand identity, print, packaging and advertising solutions.',
    nav:['Home','About','Services','Work','Process','Contact'],cta:'Contact us',
    mobile:['Home','About','Services','Work','Contact'],
    heroEyebrow:'Brand Identity · Print · Packaging · Advertising',heroTitle1:'We create presence',heroTitle2:'that gets seen & remembered.',heroSubtitle:'From first idea to final execution, we build visual solutions that combine creativity, precision and a presence worthy of your brand.',
    explore:'Explore our work',quote:'Request a quote',caps:[['Brand Identity','Visual Systems'],['Printing','Print Production'],['Packaging','Packaging Design'],['Advertising','Signage & Ads']],
    labels:['About','Services','Work','Process'],aboutPill:'Nasaq Al-Huwiyah',aboutTitle:'Where ideas meet <em>identity.</em>',aboutText:'We build visual experiences from identity and design to print, packaging and advertising execution — with a process that puts details first.',
    features:[['Purposeful creativity','Visual solutions that serve the idea before decoration.'],['Precise execution','Materials, finishes and details are carefully considered.'],['Integrated solutions','From first concept to the final physical result.'],['Clear communication','Organized steps and a process you can follow.']],
    servicesKicker:'WHAT WE CREATE',servicesTitle:'Everything your brand needs<br><em>in one place.</em>',servicesLead:'Flexible services that can start with one small idea and grow into a complete identity, print and visual experience.',
    services:[['Brand Identity','Logos, color systems, applications and a coherent identity that builds clear presence.','Start a project ↗'],['Print','Design and production with the right materials and finishes for every application.','Learn more ↗'],['Packaging','Packaging that balances function, visual impact and customer experience.','Learn more ↗'],['Advertising & Signage','Advertising, signage and spatial identity from concept through execution.','Learn more ↗']],
    workPill:'SELECTED WORK',workTitle:'A selection of<br><em>our work.</em>',workLead:'Add projects from the admin panel and the site automatically organizes and presents them in the same experience.',
    trust:'Creating for brands across different sectors',processPill:'WORKFLOW',processTitle:'From idea<br><em>to reality.</em>',processLead:'A clear path that makes decisions faster, revisions calmer and the final result closer to what you imagined.',
    process:[['Understand','We listen to your idea, audience and the project goal.'],['Design','We turn the idea into a clear visual direction ready to grow.'],['Refine','We fine-tune details, materials and dimensions before production.'],['Execute','We deliver the final result with consistency and professional quality.']],
    quoteOver:'DETAILS ARE NOT THE FINAL STEP',quoteTitle:'They are what makes<br><em>an identity believable.</em>',contactPill:'GET IN TOUCH',contactTitle:'We are here<br><em>for you.</em>',contactLead:'Share your idea with us and we can start from the very first step.',contactBtn:'Start your project',
    email:'Email',phone:'Phone',address:'Address',rights:'All rights reserved',back:'Back to top ↑',all:'All',openProject:'Open project',images:'IMAGES',project:'PROJECT',full:'Full screen',dark:'Dark mode',light:'Light mode',langAction:'العربية'
  }
};
const V15_CAT_EN={'هوية بصرية':'Brand Identity','طباعة':'Print','مطبوعات':'Print','تغليف':'Packaging','التغليف والعبوات':'Packaging','إعلان':'Advertising','إعلان وواجهات':'Advertising & Signage'};
function v15Copy(){return V15_COPY[CURRENT_LANG]||V15_COPY.ar}
function v15Text(sel,val){const el=document.querySelector(sel);if(el&&val!=null)el.textContent=val}
function v15Html(sel,val){const el=document.querySelector(sel);if(el&&val!=null)el.innerHTML=val}
function v15LocalizedProject(p){if(CURRENT_LANG!=='en')return p;return {...p,title:p.titleEn||p.title,description:p.descriptionEn||p.description,category:p.categoryEn||V15_CAT_EN[p.category]||p.category}}
function v15SetStaticLanguage(){
  const c=v15Copy(),root=document.documentElement;
  root.lang=CURRENT_LANG;root.dir=CURRENT_LANG==='en'?'ltr':'rtl';
  document.title=c.title;
  const md=document.querySelector('meta[name="description"]');if(md)md.content=c.description;
  document.querySelectorAll('.desktop-nav a').forEach((el,i)=>{if(c.nav[i])el.textContent=c.nav[i]});
  document.querySelectorAll('.mobile-menu a[data-close]').forEach((el,i)=>{if(!c.mobile[i])return;const small=el.querySelector('small')?.outerHTML||'';el.innerHTML=c.mobile[i]+' '+small});
  v15Text('#headerCta span',c.cta);
  const s=SITE.settings||{};
  v15Text('#heroEyebrow',CURRENT_LANG==='ar'?(s.heroEyebrow||c.heroEyebrow):c.heroEyebrow);
  v15Text('#heroTitle1',CURRENT_LANG==='ar'?(s.heroTitle1||c.heroTitle1):c.heroTitle1);
  v15Text('#heroTitle2',CURRENT_LANG==='ar'?(s.heroTitle2||c.heroTitle2):c.heroTitle2);
  v15Text('#heroSubtitle',CURRENT_LANG==='ar'?(s.heroSubtitle||c.heroSubtitle):c.heroSubtitle);
  const heroBtns=document.querySelectorAll('.hero-actions .btn span');if(heroBtns[0])heroBtns[0].textContent=c.explore;if(heroBtns[1])heroBtns[1].textContent=c.quote;
  document.querySelectorAll('.capability-strip article').forEach((el,i)=>{const pair=c.caps[i];if(!pair)return;v15Text('strong',null);const strong=el.querySelector('strong'),small=el.querySelector('small');if(strong)strong.textContent=pair[0];if(small)small.textContent=pair[1]});
  document.querySelectorAll('#about .section-label p,#services .section-label p,#work .section-label p,#process .section-label p').forEach((el,i)=>{if(c.labels[i])el.textContent=c.labels[i]});
  v15Text('#about .about-copy .pill',c.aboutPill);v15Html('#about .about-copy h2',CURRENT_LANG==='ar'?(s.aboutTitle?String(s.aboutTitle).replace(/(بالهوية\.?)/,'<em>$1</em>'):c.aboutTitle):c.aboutTitle);v15Text('#aboutText',CURRENT_LANG==='ar'?(s.aboutText||c.aboutText):c.aboutText);
  document.querySelectorAll('.about-features>div').forEach((el,i)=>{const pair=c.features[i];if(!pair)return;const st=el.querySelector('strong'),sm=el.querySelector('small');if(st)st.textContent=pair[0];if(sm)sm.textContent=pair[1]});
  v15Text('#services .section-heading .pill',c.servicesKicker);v15Html('#services .section-heading h2',c.servicesTitle);v15Text('#services .section-heading>p',c.servicesLead);
  document.querySelectorAll('.service-card').forEach((el,i)=>{const row=c.services[i];if(!row)return;v15TextIn(el,'h3',row[0]);v15TextIn(el,'p',row[1]);v15TextIn(el,'a',row[2])});
  v15Text('#work .section-heading .pill',c.workPill);v15Html('#work .section-heading h2',c.workTitle);v15Text('#work .section-heading>p',c.workLead);
  const empty=document.querySelector('#emptyWork');if(empty){const pill=empty.querySelector('.pill'),h=empty.querySelector('h3'),pp=empty.querySelector('p');if(pill)pill.textContent='PORTFOLIO';if(h)h.innerHTML=CURRENT_LANG==='ar'?'مساحة أعمالك<br><em>جاهزة.</em>':'Your portfolio<br><em>is ready.</em>';if(pp)pp.textContent=CURRENT_LANG==='ar'?'أضف أول مشروع من لوحة الإدارة وسيظهر هنا مباشرة.':'Add your first project from the admin panel and it will appear here automatically.';}
  v15Text('.trust-band>p',c.trust);
  v15Text('#process .section-heading .pill',c.processPill);v15Html('#process .section-heading h2',c.processTitle);v15Text('#process .section-heading>p',c.processLead);
  document.querySelectorAll('.process-grid article').forEach((el,i)=>{const row=c.process[i];if(!row)return;v15TextIn(el,'h3',row[0]);v15TextIn(el,'p',row[1])});
  v15Text('.quote-overline',c.quoteOver);v15Html('.quote-section h2',c.quoteTitle);
  v15Text('.contact-copy .pill',c.contactPill);v15Html('.contact-copy h2',c.contactTitle);v15Text('.contact-copy>p',c.contactLead);v15Text('#whatsappLink span',c.contactBtn);
  v15Text('#emailLink span',c.email);v15Text('#phoneLink span',c.phone);v15Text('#addressRow span',c.address);
  v15Text('.site-footer small',c.rights);v15Text('.site-footer>a',c.back);
  v15Text('#brandName','Nasaq Al-Huwiyah');
  const footerBrand=document.querySelector('#footerBrand');if(footerBrand)footerBrand.textContent=CURRENT_LANG==='ar'?(s.brandName||'نسق الهوية'):'Nasaq Al-Huwiyah';
  const lang=document.querySelector('#langToggle span');if(lang)lang.textContent=CURRENT_LANG==='ar'?'EN':'AR';
  const ml=document.querySelector('#mobileLangToggle strong');if(ml)ml.textContent=c.langAction;
  document.body.classList.toggle('lang-en',CURRENT_LANG==='en');
  v15UpdateThemeControls();
  renderProjects();
  requestAnimationFrame(()=>{window.dispatchEvent(new Event('resize'));v15UpdateAdaptiveBrand()});
}
function v15TextIn(root,sel,val){const el=root?.querySelector(sel);if(el)el.textContent=val}
function v15SetLanguage(lang){CURRENT_LANG=lang==='en'?'en':'ar';localStorage.setItem('nasaq-lang',CURRENT_LANG);v15SetStaticLanguage()}
function v15ApplyTheme(theme){
  CURRENT_THEME=theme==='dark'?'dark':'light';localStorage.setItem('nasaq-theme',CURRENT_THEME);document.documentElement.dataset.theme=CURRENT_THEME;
  const meta=document.querySelector('#themeColorMeta')||document.querySelector('meta[name="theme-color"]');if(meta)meta.content=CURRENT_THEME==='dark'?'#120a32':'#d8cfe6';
  v15UpdateThemeControls();v15UpdateAdaptiveBrand();
  const adaptive=CURRENT_THEME==='dark'?'/assets/logo-nasaq-light.png':'/assets/logo-nasaq.png';
  document.querySelectorAll('.hero-logo-plate img,.studio-wall img,#footerLogo').forEach(img=>{if((SITE.settings?.logo||'/assets/logo-nasaq.png').includes('logo-nasaq'))img.src=adaptive});
}
function v15UpdateThemeControls(){
  const c=v15Copy(),isDark=CURRENT_THEME==='dark';
  const icon=isDark?'☀':'☾';
  const d=document.querySelector('#themeToggle .theme-icon');if(d)d.textContent=icon;
  const t=document.querySelector('#themeToggle');if(t)t.setAttribute('aria-label',isDark?c.light:c.dark);
  const mi=document.querySelector('#mobileThemeToggle .tool-icon');if(mi)mi.textContent=icon;
  const ms=document.querySelector('#mobileThemeToggle strong');if(ms)ms.textContent=isDark?c.light:c.dark;
}
function v15UpdateAdaptiveBrand(){
  const dock=document.querySelector('.v14-brand-dock'),img=document.querySelector('#brandLogo');if(!dock||!img)return;
  let dark=CURRENT_THEME==='dark'||document.body.classList.contains('menu-open');
  if(!dark){
    const r=dock.getBoundingClientRect(),probeY=Math.max(1,Math.min(innerHeight-1,r.top+r.height/2));
    const section=[...document.querySelectorAll('main>section')].find(sec=>{const sr=sec.getBoundingClientRect();return sr.top<=probeY&&sr.bottom>=probeY});
    dark=!!section&&(section.classList.contains('hero')||section.classList.contains('contact'));
  }
  dock.classList.toggle('on-dark',dark);
  if((SITE.settings?.logo||'/assets/logo-nasaq.png').includes('logo-nasaq'))img.src=dark?'/assets/logo-nasaq-light.png':'/assets/logo-nasaq.png';
}

function v15EnsureControls(){
  const topbar=document.querySelector('.topbar');
  if(topbar&&!document.querySelector('#langToggle')){
    const tools=document.createElement('div');tools.className='header-tools';tools.setAttribute('aria-label','Display settings');
    tools.innerHTML='<button class="header-tool lang-toggle" id="langToggle" type="button" aria-label="Switch language"><span>EN</span></button><button class="header-tool theme-toggle" id="themeToggle" type="button" aria-label="Dark mode"><span class="theme-icon">☾</span></button>';
    const cta=topbar.querySelector('.nav-cta');cta?topbar.insertBefore(tools,cta):topbar.appendChild(tools);
  }
  const inner=document.querySelector('.mobile-menu-inner');
  if(inner&&!document.querySelector('#mobileLangToggle')){
    const tools=document.createElement('div');tools.className='mobile-tools';tools.innerHTML='<button class="mobile-tool" id="mobileLangToggle" type="button"><span class="tool-icon">文</span><strong>English</strong></button><button class="mobile-tool" id="mobileThemeToggle" type="button"><span class="tool-icon">☾</span><strong>الوضع الداكن</strong></button>';
    inner.prepend(tools);
  }
}
function v15BindControls(){
  v15EnsureControls();
  document.querySelector('.menu-mark')?.remove();
  const lt=document.querySelector('#langToggle'),ml=document.querySelector('#mobileLangToggle'),tt=document.querySelector('#themeToggle'),mt=document.querySelector('#mobileThemeToggle');
  const switchLang=()=>v15SetLanguage(CURRENT_LANG==='ar'?'en':'ar');
  const switchTheme=()=>v15ApplyTheme(CURRENT_THEME==='light'?'dark':'light');
  lt?.addEventListener('click',switchLang);ml?.addEventListener('click',switchLang);tt?.addEventListener('click',switchTheme);mt?.addEventListener('click',switchTheme);
  addEventListener('scroll',()=>requestAnimationFrame(v15UpdateAdaptiveBrand),{passive:true});addEventListener('resize',()=>requestAnimationFrame(v15UpdateAdaptiveBrand),{passive:true});
  const menu=document.querySelector('#mobileMenu');if(menu)new MutationObserver(v15UpdateAdaptiveBrand).observe(menu,{attributes:true,attributeFilter:['class']});
}
function initV15Experience(){
  v15BindControls();v15ApplyTheme(CURRENT_THEME);v15SetStaticLanguage();
  requestAnimationFrame(()=>requestAnimationFrame(v15UpdateAdaptiveBrand));
}
