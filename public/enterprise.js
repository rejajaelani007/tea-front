"use strict";
function showDrawer(id) {
  const dialog = document.getElementById(id);
  if (dialog instanceof HTMLDialogElement && !dialog.open) { dialog.showModal(); dialog.dispatchEvent(new Event("drawer-open")); }
}
document.querySelectorAll("[data-open]").forEach(button =>
  button.addEventListener("click", () => showDrawer(button.dataset.open)));
document.querySelectorAll("dialog.edit-drawer").forEach(dialog => {
  const close = () => { if (!dialog.hasAttribute("aria-busy")) dialog.close(); };
  dialog.querySelectorAll("[data-dismiss]").forEach(button => button.addEventListener("click",close));
  dialog.addEventListener("cancel", event => { if (dialog.hasAttribute("aria-busy")) event.preventDefault(); });
  dialog.addEventListener("click", event => {
    const rect = dialog.getBoundingClientRect();
    if(event.target===dialog && (event.clientX<rect.left || event.clientX>rect.right || event.clientY<rect.top || event.clientY>rect.bottom)) close();
  });
  dialog.querySelector("form")?.addEventListener("submit", event => {
    if(dialog.hasAttribute("aria-busy")) { event.preventDefault(); return; }
    const form=event.currentTarget;
    if(form.dataset.confirm && !window.confirm(form.dataset.confirm)) { event.preventDefault(); return; }
    dialog.setAttribute("aria-busy","true");
    if(event.submitter) event.submitter.textContent="Menyimpan…";
  });
});
window.addEventListener("pageshow", () => document.querySelectorAll(".edit-drawer[aria-busy]").forEach(d=>d.removeAttribute("aria-busy")));
document.querySelectorAll("[data-confirm]:not(dialog [data-confirm])").forEach(form => form.addEventListener("submit",event => {
  if(!window.confirm(form.dataset.confirm || "Hapus catatan ini?")) { event.preventDefault(); event.stopImmediatePropagation(); }
}));
document.querySelectorAll(".step-editor").forEach(editor => {
  const list=editor.querySelector("[data-step-list]");
  function numberSteps(){
    [...list.children].forEach((step,i)=>{
      step.querySelector("[data-level-number]").textContent=i+1;
      step.querySelectorAll("[name]").forEach(input=>input.name=input.name.replace(/^steps\[[^\]]+\]/,"steps["+i+"]"));
    });
  }
  editor.querySelector("[data-add-level]").addEventListener("click",()=>{
    list.append(editor.querySelector("template").content.cloneNode(true)); numberSteps();
  });
  editor.addEventListener("click",event=>{
    const button=event.target.closest("[data-remove-level]");
    if(button && list.children.length>1){button.closest("fieldset").remove();numberSteps();}
  });
});
document.querySelectorAll(".matrix fieldset").forEach(group=>group.addEventListener("change",e=>{
  const view=group.querySelector('input[value="view"]');
  if(e.target===view && !view.checked) group.querySelectorAll("input").forEach(input=>input.checked=false);
  else if(e.target.checked) view.checked=true;
}));
const reopened=document.querySelector(".edit-drawer[data-reopen]");
if(reopened) showDrawer(reopened.id); else if (/^#(baru|edit-\d+)$/.test(location.hash)) showDrawer(location.hash.slice(1));

function setupGrid(table){
  const body=table.tBodies[0], rows=[...body.rows].filter(row=>!row.hasAttribute("data-empty") && row.cells.length>1);
  if(!rows.length)return;
  const headers=[...table.tHead.rows[0].cells];
  let page=0, sortColumn=-1, asc=true;
  const pageSize=12, panel=table.closest(".panel"), query=panel.querySelector("#row-filter");
  const bar=document.createElement("div");bar.className="grid-controls";
  bar.innerHTML='<label>Filter <select aria-label="Filter data"><option value="">Semua</option></select></label><span role="status"></span><button class="btn" type="button" aria-label="Halaman sebelumnya">‹</button><button class="btn" type="button" aria-label="Halaman berikutnya">›</button>';
  panel.append(bar);
  const select=bar.querySelector("select"), counter=bar.querySelector("span"), [prev,next]=bar.querySelectorAll("button");
  let filterColumn=headers.findIndex(h=>/status|aktif|jenis|departemen|periode|modul/i.test(h.textContent));
  if(filterColumn<0) filterColumn=headers.length>2?1:0;
  const text=(row,i)=>row.cells[i]?.textContent.trim() || "";
  [...new Set(rows.map(row=>text(row,filterColumn)))].filter(Boolean).sort().forEach(v=>select.add(new Option(v,v)));
  function draw(){
    const term=query?.value.trim().toLowerCase() || "";
    const matching=rows.filter(row=>[...row.cells].filter(cell=>!cell.querySelector("dialog")).some(cell=>cell.textContent.toLowerCase().includes(term)) && (!select.value || text(row,filterColumn)===select.value));
    if(sortColumn>=0) matching.sort((a,b)=>text(a,sortColumn).localeCompare(text(b,sortColumn),"id",{numeric:true})*(asc?1:-1));
    const pages=Math.max(1,Math.ceil(matching.length/pageSize));page=Math.min(page,pages-1);
    rows.forEach(row=>row.hidden=true);
    matching.slice(page*pageSize,(page+1)*pageSize).forEach(row=>{body.append(row);row.hidden=false;});
    counter.textContent=(page+1)+" / "+pages+" · "+matching.length+" catatan";
    prev.disabled=page===0; next.disabled=page+1>=pages;
    const empty=panel.querySelector("#no-matches");if(empty)empty.hidden=matching.length!==0;
  }
  headers.forEach((header,i)=>{
    if(header.textContent.trim()==="Tindakan")return;
    const button=document.createElement("button"); button.type="button";button.className="sort";button.textContent=header.textContent.trim()+" ↕";
    header.replaceChildren(button);button.addEventListener("click",()=>{
      asc=i!==sortColumn || !asc;sortColumn=i;page=0;headers.forEach(h=>h.removeAttribute("aria-sort"));
      header.setAttribute("aria-sort",asc?"ascending":"descending");draw();
    });
  });
  query?.addEventListener("input",()=>{page=0;draw();});select.addEventListener("change",()=>{page=0;draw();});
  prev.addEventListener("click",()=>{page--;draw();});next.addEventListener("click",()=>{page++;draw();});draw();
}
document.querySelectorAll("table[data-grid]").forEach(setupGrid);

document.querySelectorAll("form[data-login]").forEach(form => form.addEventListener("submit", event => {
  const button = form.querySelector("button.primary");
  if (!button) return;
  if (button.getAttribute("aria-busy") === "true") { event.preventDefault(); return; }
  button.setAttribute("aria-busy","true"); button.setAttribute("aria-label","Sedang masuk…");
}));
window.addEventListener("pageshow", () => document.querySelectorAll("form[data-login] button[aria-busy]").forEach(b => { b.removeAttribute("aria-busy"); b.removeAttribute("aria-label"); }));
// Office location helpers: split pasted "lat, lng", use the device location, and preview the point.
document.querySelectorAll("[data-geo-tools]").forEach(tools => {
  const form = tools.closest("form");
  const lat = form?.querySelector('[data-geo="latitude"]'), lng = form?.querySelector('[data-geo="longitude"]');
  if (!lat || !lng) return;
  const frame = tools.querySelector("[data-geo-frame]");
  const preview = tools.querySelector("[data-geo-preview]"), status = tools.querySelector("[data-geo-status]");
  const maps = tools.querySelector("[data-geo-maps]");
  let timer;
  preview.addEventListener("load", () => frame.setAttribute("aria-busy","false"));
  const point = () => {
    const a = parseFloat(lat.value.replace(",", ".")), b = parseFloat(lng.value.replace(",", "."));
    return Number.isFinite(a) && Number.isFinite(b) && Math.abs(a) <= 90 && Math.abs(b) <= 180 ? [a, b] : null;
  };
  const render = () => {
    const p = point();
    maps.href = p ? `https://www.google.com/maps?q=${p[0]},${p[1]}` : "https://www.google.com/maps";
    if (!p) { frame.hidden = true; return; }
    const dLat = 300 / 111320, dLng = dLat / Math.max(0.01, Math.cos(p[0] * Math.PI / 180));
    const bbox = [p[1] - dLng, p[0] - dLat, p[1] + dLng, p[0] + dLat].map(v => v.toFixed(6)).join(",");
    const src = `https://www.openstreetmap.org/export/embed.html?bbox=${bbox}&layer=mapnik&marker=${p[0]},${p[1]}`;
    frame.hidden = false;
    if (preview.src !== src) {
      frame.setAttribute("aria-busy","true");
      preview.src = src;
    }
  };
  const schedule = () => { clearTimeout(timer); timer = setTimeout(render, 400); };
  const split = field => {
    const parts = field.value.match(/^\s*(-?\d+(?:\.\d+)?)\s*[,;\s]\s*(-?\d+(?:\.\d+)?)\s*$/);
    if (parts) { lat.value = parts[1]; lng.value = parts[2]; }
  };
  [lat, lng].forEach(field => field.addEventListener("input", () => { split(field); schedule(); }));
  tools.closest("dialog")?.addEventListener("drawer-open", render);
  if (tools.closest("dialog")?.open) render();
  tools.querySelector("[data-geo-locate]").addEventListener("click", () => {
    if (!navigator.geolocation) { status.textContent = "Peramban tidak mendukung lokasi."; return; }
    status.textContent = "Membaca lokasi…";
    navigator.geolocation.getCurrentPosition(pos => {
      lat.value = pos.coords.latitude.toFixed(6); lng.value = pos.coords.longitude.toFixed(6);
      status.textContent = `Lokasi terbaca, akurasi ±${Math.round(pos.coords.accuracy)} m. Pastikan Anda berada di kantor.`;
      render();
    }, error => {
      status.textContent = error.code === 1 ? "Izin lokasi ditolak oleh peramban." : "Lokasi belum dapat dibaca. Coba lagi.";
    }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
  });
});

document.querySelectorAll("[data-matrix-filter]").forEach(input => input.addEventListener("input", () => {
  const term = input.value.trim().toLowerCase();
  input.closest(".matrix").querySelectorAll("[data-matrix-row]").forEach(row => { row.hidden = term && !row.querySelector("legend").textContent.toLowerCase().includes(term); });
}));
// Prefills a drawer from a button: data-fill='{"drawer":"quota","values":{"employee_id":3}}'.
document.addEventListener("click", event => {
  const button = event.target.closest("[data-fill]");
  if (!button) return;
  const { drawer, values } = JSON.parse(button.dataset.fill);
  const form = document.getElementById(drawer)?.querySelector("form");
  if (!form) return;
  Object.entries(values || {}).forEach(([name, value]) => { const field = form.querySelector(`[name="${name}"]`); if (field) field.value = value ?? ""; });
  showDrawer(drawer);
});
