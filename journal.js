(() => {
'use strict';
const base = new URL('vendor/pdfjs/',document.currentScript.src).href;
async function openPdf(url) {
 if(new URL(url,location.href).origin!==location.origin) throw Error('Local files only');
 const lib=await import(base+'pdf.js');
 lib.GlobalWorkerOptions.workerSrc=base+'pdf.worker.js';
 return lib.getDocument({url,cMapUrl:base+'cmaps/',cMapPacked:true,standardFontDataUrl:base+'standard_fonts/',wasmUrl:base+'wasm/',useWasm:false,isEvalSupported:false,enableXfa:false,enableScripting:false}).promise;
}
const editor=document.querySelector('.mspdb-edit');
if(editor) {
 const find=s=>editor.querySelector(s);
 const field=k=>find('[name=mspdb_'+k+']');
 const img=find('img'), notice=find('[role=status]');
 let version=0;
 function cover(id,url){
  field('cover').value=id;
  img.hidden=!url;
  if(url) img.src=url; else img.removeAttribute('src');
 }
 function reset(){version++;cover(0,'');notice.textContent='';}
 find('[data-reset]').onclick=reset;
 async function generate(item){
  reset();
  const current=version;
  field('pdf').value=item.id;
  field('pages').value=0;
  find('[data-name]').textContent=item.filename;
  notice.textContent=notice.dataset.loading;
  let doc;
  try {
   doc=await openPdf(item.url);
   if(current!==version)return;
   field('pages').value=doc.numPages;
   const page=await doc.getPage(1);
   const view=page.getViewport({scale:1});
   const viewport=page.getViewport({scale:Math.min(1100/view.width,1600/view.height)});
   const canvas=document.createElement('canvas');
   canvas.width=viewport.width;canvas.height=viewport.height;
   await page.render({canvas,canvasContext:canvas.getContext('2d'),viewport}).promise;
   const blob=await new Promise(ok=>canvas.toBlob(ok,'image/jpeg',0.88));
   if(current!==version)return;
   const form=new FormData();
   form.append('action','upload-attachment');
   form.append('_wpnonce',editor.dataset.nonce);
   form.append('post_id',editor.dataset.id);
   form.append('async-upload',blob,'journal-'+item.id+'.jpg');
   const response=await fetch(window.ajaxurl,{method:'POST',body:form});
   const result=await response.json();
   if(!result.success)throw Error();
   if(current===version){cover(result.data.id,result.data.url);notice.textContent='';}
  } catch(e){if(current===version)notice.textContent=notice.dataset.error;}
  finally{if(doc)await doc.loadingTask.destroy();}
 }
 editor.querySelectorAll('[data-select]').forEach(button=>{
  button.onclick=()=>{
   const pdf=button.dataset.select==='pdf';
   const frame=wp.media({title:button.textContent,library:{type:pdf?'application/pdf':'image'},multiple:false});
   frame.on('select',()=>{
    const item=frame.state().get('selection').first().toJSON();
    if(pdf)generate(item);else{reset();cover(item.id,item.url);}
   });
   frame.open();
  };
 });
}
async function reader(root){
 const sc=root.querySelector('.mspdb-scroll'), out=root.querySelector('output');
 try{
  const doc=await openPdf(root.dataset.url);
  const first=(await doc.getPage(1)).getViewport({scale:1});
  const slots=[],visible=new Set();
  let zoom=1,current=0,busy=false,revision=0;
  function clear(slot){
   if(slot.task)slot.task.cancel();
   slot.replaceChildren();
  }
  async function draw(){
   if(busy)return;
   busy=true;
   try{
    for(;;){
     const slot=[...visible].find(s=>!s.firstChild);
     if(!slot)break;
     const epoch=revision;
     try{
      const page=await doc.getPage(slot.n);
      if(epoch!==revision||!visible.has(slot))continue;
      const v=page.getViewport({scale:1});
      slot.style.aspectRatio=v.width+' / '+v.height;
      const scale=Math.min(slot.clientWidth*Math.min(2,devicePixelRatio)/v.width,Math.sqrt(4000000/(v.width*v.height)),6000/Math.max(v.width,v.height));
      const viewport=page.getViewport({scale});
      const canvas=document.createElement('canvas');
      canvas.width=viewport.width;canvas.height=viewport.height;
      canvas.setAttribute('aria-label',slot.n+' / '+doc.numPages);
      canvas.setAttribute('role','img');
      slot.append(canvas);
      slot.task=page.render({canvas,canvasContext:canvas.getContext('2d'),viewport});
      await slot.task.promise;
      page.cleanup();
     }catch(e){
      if(epoch===revision&&visible.has(slot)&&e.name!=='RenderingCancelledException')slot.textContent=root.dataset.error;
     }finally{slot.task=null;}
    }
   }finally{busy=false;}
  }
  const watcher=new IntersectionObserver(entries=>{
   entries.forEach(({target,isIntersecting})=>{
    if(isIntersecting)visible.add(target);else{visible.delete(target);clear(target);}
   });draw();
  },{root:sc,rootMargin:'300px 0px'});
  for(let i=1;i<=doc.numPages;i++){
   const slot=document.createElement('div');
   slot.n=i;slot.style.aspectRatio=first.width+' / '+first.height;
   sc.append(slot);slots.push(slot);watcher.observe(slot);
  }
  function go(n){
   current=Math.max(0,Math.min(slots.length-1,n));
   sc.scrollTop=slots[current].offsetTop;
   out.value=(current+1)+' / '+slots.length;
  }
  function size(){
   revision++;
   sc.style.setProperty('--width',Math.round(Math.max(1,sc.clientWidth-20)*zoom)+'px');
   visible.forEach(clear);go(current);draw();
  }
  sc.onscroll=()=>{
   const y=sc.scrollTop+Math.min(sc.clientHeight/3,150);
   while(current+1<slots.length&&slots[current+1].offsetTop<=y)current++;
   while(current>0&&slots[current].offsetTop>y)current--;
   out.value=(current+1)+' / '+slots.length;
  };
  root.querySelector('.mspdb-tools').onclick=async e=>{
   const act=e.target.dataset.act;
   if(act==='next'||act==='prev')go(current+(act==='next'?1:-1));
   if(act==='in'||act==='out'){zoom=Math.min(3,Math.max(.5,zoom+(act==='in' ? .25:-.25)));size();}
   if(act==='full'){
    if(document.fullscreenElement)await document.exitFullscreen();
    else if(root.requestFullscreen){try{await root.requestFullscreen();}catch{root.classList.toggle('mspdb-max');}}
    else root.classList.toggle('mspdb-max');
   }
  };
  root.addEventListener('keydown',e=>{if(e.key==='Escape')root.classList.remove('mspdb-max');});
  new ResizeObserver(size).observe(sc);
  size();
 }catch{sc.textContent=root.dataset.error;}
}
document.querySelectorAll('.mspdb-reader').forEach(root=>{
 const start=new IntersectionObserver(entries=>{
  if(entries.some(entry=>entry.isIntersecting)){start.disconnect();reader(root);}
 },{rootMargin:'300px'});
 start.observe(root);
});
})();
