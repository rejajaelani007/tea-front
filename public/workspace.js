"use strict";

const body = document.body;
const theme = document.querySelector("[data-theme-toggle]");
const collapse = document.querySelector("#collapse");
const menu = document.querySelector("#menu");
const nav = document.querySelector("#sidebar");
function preference(key, value) {
  try {
    if (value === undefined) return localStorage.getItem("tea-ui-" + key);
    localStorage.setItem("tea-ui-" + key, value);
  } catch { /* Browser storage is optional. */ }
}
function setTheme(value) {
  if (value) document.documentElement.dataset.theme = value;
  const dark = value ? value === "dark" : matchMedia("(prefers-color-scheme:dark)").matches;
  theme?.querySelector("use")?.setAttribute("href","/symbols.svg#" + (dark ? "sun" : "moon"));
  theme?.setAttribute("aria-label",dark ? "Gunakan tema terang" : "Gunakan tema gelap");
  return dark;
}
setTheme(preference("theme"));
theme?.addEventListener("click", () => {
  const next = setTheme(document.documentElement.dataset.theme) ? "light" : "dark";
  setTheme(next); preference("theme", next);
});
function compact(value) {
  body.classList.toggle("compact",value);
  collapse?.setAttribute("aria-expanded",String(!value));
  collapse?.setAttribute("aria-label",value ? "Perluas sidebar" : "Ringkas sidebar");
  if (collapse) collapse.title = collapse.getAttribute("aria-label");
}
compact(preference("compact")==="yes");
collapse?.addEventListener("click",()=>{const value=!body.classList.contains("compact");compact(value);preference("compact",value?"yes":"no");collapse.blur();});
function drawer(open) {
  body.classList.toggle("menu-open",open);
  menu?.setAttribute("aria-expanded",String(open));
  if(open) nav?.querySelector("a[aria-current]")?.focus(); else menu?.focus();
}
menu?.addEventListener("click",()=>drawer(!body.classList.contains("menu-open")));
document.querySelector(".scrim")?.addEventListener("click",()=>drawer(false));
const finder=document.querySelector("#finder"), input=document.querySelector("#find-input");
function filterLinks() {
  const matches=[...document.querySelectorAll("#find-links a")];
  matches.forEach(a=>a.hidden=!a.textContent.toLowerCase().includes(input.value.toLowerCase().trim()));
  document.querySelector("#find-empty").hidden=matches.some(a=>!a.hidden);
}
function findMenu() {
  if(!finder || finder.open) return;
  const links=[...nav.querySelectorAll("a.nav-item, .nav-sub a")].map(source=>{
    const link=document.createElement("a"), group=source.closest(".nav-node")?.querySelector("button.nav-item .label");
    link.href=source.getAttribute("href");
    link.textContent=(group ? group.textContent.trim()+" · " : "")+(source.querySelector(".label") || source).textContent.trim();
    return link;
  });
  document.querySelector("#find-links").replaceChildren(...links);
  input.value="";filterLinks();finder.showModal();input.focus();
}
document.querySelector(".search-trigger")?.addEventListener("click",findMenu);
input?.addEventListener("input",filterLinks);
document.addEventListener("keydown",e=>{
  if(finder && (e.ctrlKey||e.metaKey) && e.key.toLowerCase()==="k"){e.preventDefault();findMenu();}
  if(e.key==="Escape" && body.classList.contains("menu-open"))drawer(false);
});
document.addEventListener("click",e=>document.querySelectorAll(".eco[open]").forEach(eco=>{if(!eco.contains(e.target))eco.open=false;}));

/* ==========================================================================
   Liquid glass · perilaku yang sama dengan mockups/hris.
   Portal ini memuat ulang halaman setiap pindah menu, jadi posisi thumb
   disimpan saat halaman ditinggalkan dan halaman berikutnya melanjutkan
   luncuran pegasnya dari titik itu.
   ========================================================================== */

/* Sorotan cahaya yang mengikuti kursor pada permukaan kaca. */
document.addEventListener("pointermove",e=>{
  const glass=e.target.closest?.(".glass,.liquid"); if(!glass) return;
  const r=glass.getBoundingClientRect();
  glass.style.setProperty("--mx",(e.clientX-r.left)+"px");
  glass.style.setProperty("--my",(e.clientY-r.top)+"px");
},{passive:true});

const LIQUID_KEY="tea-ui-liquid";
const remembered=(()=>{try{return JSON.parse(sessionStorage.getItem(LIQUID_KEY))||{};}catch{return {};}})();
const plainClick=e=>e.button===0 && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey && !e.defaultPrevented;

function measure(el,axis){return axis==="x"?{a:el.offsetLeft,s:el.offsetWidth}:{a:el.offsetTop,s:el.offsetHeight};}
function paint(thumb,v,axis){
  if(axis==="x"){thumb.style.transform=`translateX(${v.a}px)`;thumb.style.width=v.s+"px";}
  else{thumb.style.transform=`translateY(${v.a}px)`;thumb.style.height=v.s+"px";}
}
/* Posisi thumb saat ini, termasuk ketika transisinya masih berjalan. */
function live(thumb,axis){
  const style=getComputedStyle(thumb); let m;
  try{m=new DOMMatrixReadOnly(style.transform==="none"?undefined:style.transform);}catch{m=new DOMMatrixReadOnly();}
  return axis==="x"?{a:m.m41,s:parseFloat(style.width)||0}:{a:m.m42,s:parseFloat(style.height)||0};
}
function jump(thumb,v,axis){thumb.style.transition="none";paint(thumb,v,axis);thumb.getBoundingClientRect();thumb.style.transition="";}
function squish(thumb){thumb.classList.remove("squish");void thumb.offsetWidth;thumb.classList.add("squish");}
function slide(thumb,el,axis){
  const from=live(thumb,axis),to=measure(el,axis);
  if(Math.abs(from.a-to.a)>1||Math.abs(from.s-to.s)>1) squish(thumb);
  paint(thumb,to,axis);
}

/* Navigasi samping: thumb vertikal + sub-menu yang mengembang. */
const navList=document.querySelector("#navigation");
const navThumb=navList?.querySelector(":scope > .thumb");
const navScroll=navList?.closest(".nav-scroll");
const activeItem=()=>navList.querySelector(".nav-item[aria-current]");
const nodeId=el=>el?.closest(".nav-node")?.dataset.node || null;
function setOpen(node,open){
  node.classList.toggle("open",open);
  node.querySelector(":scope > button.nav-item")?.setAttribute("aria-expanded",String(open));
}
function reveal(el){
  if(!navScroll||!el) return;
  const r=el.getBoundingClientRect(),s=navScroll.getBoundingClientRect();
  if(r.top<s.top+8) navScroll.scrollBy({top:r.top-s.top-8,behavior:"smooth"});
  else if(r.bottom>s.bottom-8) navScroll.scrollBy({top:r.bottom-s.bottom+8,behavior:"smooth"});
}
if(navList && navThumb){
  const server={open:[...navList.querySelectorAll(".nav-node.open")].map(n=>n.dataset.node),
    current:[...navList.querySelectorAll("[aria-current]")].map(el=>[el,el.getAttribute("aria-current")])};
  const currentNode=nodeId(activeItem());
  const memory=remembered.nav;

  /* Mulai dari keadaan halaman sebelumnya tanpa animasi… */
  navList.classList.add("no-anim");
  const startOpen=memory?.open ?? [];
  navList.querySelectorAll(".nav-node").forEach(node=>setOpen(node,startOpen.includes(node.dataset.node)));
  if(navScroll && memory) navScroll.scrollTop=memory.scroll||0;
  const first=activeItem();
  navThumb.hidden=!first;
  if(first) jump(navThumb,memory?.thumb && memory.thumb.s ? memory.thumb : measure(first,"y"),"y");
  navList.getBoundingClientRect();
  navList.classList.remove("no-anim");
  navList.classList.add("liquid-ready");

  /* …lalu tutup menu lama, buka menu aktif, dan luncurkan thumb. */
  requestAnimationFrame(()=>{
    if(memory?.active && memory.active!==currentNode){
      const old=navList.querySelector(`.nav-node[data-node="${CSS.escape(memory.active)}"]`);
      if(old) setOpen(old,false);
    }
    const item=activeItem(); if(!item) return;
    setOpen(item.closest(".nav-node"),true);
    slide(navThumb,item,"y");
    reveal(item);
    setTimeout(()=>reveal(navList.querySelector(".nav-sub a[aria-current]")),520);
  });

  navList.addEventListener("click",e=>{
    const toggle=e.target.closest("button.nav-item");
    if(toggle){const node=toggle.closest(".nav-node");setOpen(node,!node.classList.contains("open"));return;}
    const link=e.target.closest("a"); if(!link || !plainClick(e)) return;
    const node=link.closest(".nav-node"), item=node?.querySelector(":scope > .nav-item"); if(!item) return;
    navList.querySelectorAll("[aria-current]").forEach(el=>el.removeAttribute("aria-current"));
    item.setAttribute("aria-current",item.tagName==="A"?"page":"true");
    if(link!==item) link.setAttribute("aria-current","page");
    navList.querySelectorAll(".nav-node.open").forEach(other=>{if(other!==node)setOpen(other,false);});
    setOpen(node,true);
    navThumb.hidden=false;
    slide(navThumb,item,"y");
  });

  /* Thumb tetap menempel saat sub-menu di atasnya mengembang, sidebar diringkas, atau font selesai dimuat. */
  new ResizeObserver(()=>{const item=activeItem();if(item)paint(navThumb,measure(item,"y"),"y");}).observe(navList);

  /* Kembali lewat tombol Back (bfcache): pulihkan menu milik halaman ini. */
  addEventListener("pageshow",e=>{
    if(!e.persisted) return;
    navList.querySelectorAll("[aria-current]").forEach(el=>el.removeAttribute("aria-current"));
    server.current.forEach(([el,value])=>el.setAttribute("aria-current",value));
    navList.querySelectorAll(".nav-node").forEach(node=>setOpen(node,server.open.includes(node.dataset.node)));
    const item=activeItem(); navThumb.hidden=!item; if(item) slide(navThumb,item,"y");
  });
}

/* Segmented control: thumb horizontal yang meluncur antar opsi. */
document.querySelectorAll(".seg").forEach(seg=>{
  const thumb=seg.querySelector(":scope > .thumb");
  const current=()=>seg.querySelector('[aria-current],[aria-pressed="true"]');
  const start=current(); if(!thumb || !start) return;
  const server=start;
  const memory=seg.id && remembered.seg?.[seg.id];
  jump(thumb,memory && memory.s ? memory : measure(start,"x"),"x");
  seg.classList.add("liquid-ready");
  requestAnimationFrame(()=>slide(thumb,current(),"x"));
  seg.addEventListener("click",e=>{
    const option=e.target.closest("a,button"); if(!option || option===current() || !plainClick(e)) return;
    if(option.tagName==="A"){current()?.removeAttribute("aria-current");option.setAttribute("aria-current","page");}
    slide(thumb,option,"x");
  });
  new ResizeObserver(()=>{const el=current();if(el)paint(thumb,measure(el,"x"),"x");}).observe(seg);
  addEventListener("pageshow",e=>{
    if(!e.persisted || current()===server) return;
    current()?.removeAttribute("aria-current");server.setAttribute("aria-current","page");slide(thumb,server,"x");
  });
});

addEventListener("pagehide",()=>{
  const state={seg:{}};
  if(navList && navThumb) state.nav={
    open:[...navList.querySelectorAll(".nav-node.open")].map(n=>n.dataset.node),
    active:nodeId(activeItem()),
    thumb:navThumb.hidden?null:live(navThumb,"y"),
    scroll:navScroll?.scrollTop||0
  };
  document.querySelectorAll(".seg.liquid-ready[id]").forEach(seg=>{state.seg[seg.id]=live(seg.querySelector(":scope > .thumb"),"x");});
  try{sessionStorage.setItem(LIQUID_KEY,JSON.stringify(state));}catch{/* Animasi lintas halaman bersifat opsional. */}
});

const accountMenu = document.querySelector(".account-menu");
document.addEventListener("click", event => {
  if (accountMenu && !accountMenu.contains(event.target)) accountMenu.open = false;
});
document.addEventListener("keydown", event => {
  if (event.key === "Escape") pageLoading(false);
  if (event.key === "Escape" && accountMenu?.open) {
    accountMenu.open = false;
    accountMenu.querySelector("summary").focus();
  }
});
function pageLoading(active) {
  if (active && document.documentElement.classList.contains("page-loading")) return;
  if (active) {
    document.documentElement.classList.remove("load-complete");
    document.documentElement.style.setProperty("--load-elapsed", "0ms");
    try { sessionStorage.setItem("tea.page-loading", String(Date.now())); } catch {}
  } else {
    try { sessionStorage.removeItem("tea.page-loading"); } catch {}
  }
  document.documentElement.classList.toggle("page-navigating", active);
  document.documentElement.classList.toggle("page-loading", active);
  document.querySelector("#content")?.setAttribute("aria-busy", String(active));
}
document.addEventListener("DOMContentLoaded", () => pageLoading(false));
window.addEventListener("pageshow", event => {
  pageLoading(false);
  if (event.persisted) document.documentElement.classList.remove("load-complete");
});
window.addEventListener("click", event => {
  const link = event.target.closest?.("a[href]");
  if (event.defaultPrevented || !link || !plainClick(event) || link.target || link.hasAttribute("download")) return;
  const url = new URL(link.href);
  const sameDocument = url.pathname === location.pathname && url.search === location.search && !!url.hash;
  if (url.origin === location.origin && !sameDocument && !url.pathname.includes("/output/")) pageLoading(true);
});
window.addEventListener("submit", event => {
  if (!event.defaultPrevented && event.target.method !== "dialog" && !event.target.target) {
    event.target.closest("dialog[open]")?.close();
    pageLoading(true);
  }
});
