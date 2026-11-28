"use strict";
// Organisation chart: lazy branches, pan and zoom, search that opens the path, detail panel and placement drawer.
(() => {
  const root = document.querySelector("[data-org]");
  if (!root) return;
  const mode = root.dataset.mode;
  const canvas = root.querySelector("[data-org-canvas]"), stage = root.querySelector("[data-org-stage]");
  const detail = root.querySelector("[data-org-detail]"), label = root.querySelector("[data-zoom-label]");
  const search = root.querySelector("[data-org-search]"), results = root.querySelector("[data-org-results]");
  const placeDialog = document.getElementById("place");
  let scale = 1, x = 0, y = 0;
  const escape = value => String(value ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);
  const json = async url => {
    const response = await fetch(url, { headers: { Accept: "application/json" }, credentials: "same-origin" });
    if (!response.ok) throw new Error(response.status === 403 ? "Akses ditolak." : "Data struktur belum dapat dimuat. Coba lagi.");
    return response.json();
  };
  const apply = () => { stage.style.transform = `translate(${x}px, ${y}px) scale(${scale})`; label.textContent = Math.round(scale * 100) + "%"; };
  const zoom = (factor, cx = canvas.clientWidth / 2, cy = canvas.clientHeight / 2) => {
    const next = Math.min(2, Math.max(0.3, scale * factor));
    x = cx - (cx - x) * (next / scale); y = cy - (cy - y) * (next / scale); scale = next; apply();
  };
  const fit = () => {
    scale = 1; x = 0; y = 0; apply();
    const width = stage.scrollWidth, height = stage.scrollHeight;
    scale = Math.min(1, Math.max(0.3, Math.min(canvas.clientWidth / (width + 40), canvas.clientHeight / (height + 40))));
    x = Math.max(20, (canvas.clientWidth - width * scale) / 2); y = 20; apply();
  };
  root.querySelectorAll("[data-zoom]").forEach(button => button.addEventListener("click", () => {
    const step = Number(button.dataset.zoom);
    if (step === 0) fit(); else zoom(step > 0 ? 1.2 : 1 / 1.2);
  }));
  canvas.addEventListener("wheel", event => {
    if (!event.ctrlKey && !event.metaKey) return;
    event.preventDefault();
    const rect = canvas.getBoundingClientRect();
    zoom(event.deltaY < 0 ? 1.1 : 1 / 1.1, event.clientX - rect.left, event.clientY - rect.top);
  }, { passive: false });
  let drag = null;
  canvas.addEventListener("pointerdown", event => {
    if (event.target.closest("button")) return;
    drag = { px: event.clientX, py: event.clientY, x, y }; canvas.setPointerCapture(event.pointerId); canvas.classList.add("dragging");
  });
  canvas.addEventListener("pointermove", event => {
    if (!drag) return;
    x = drag.x + event.clientX - drag.px; y = drag.y + event.clientY - drag.py; apply();
  });
  const stop = () => { drag = null; canvas.classList.remove("dragging"); };
  canvas.addEventListener("pointerup", stop); canvas.addEventListener("pointercancel", stop);
  canvas.addEventListener("keydown", event => {
    const moves = { ArrowLeft: [40, 0], ArrowRight: [-40, 0], ArrowUp: [0, 40], ArrowDown: [0, -40] };
    if (moves[event.key] && event.target === canvas) { event.preventDefault(); x += moves[event.key][0]; y += moves[event.key][1]; apply(); }
    if (event.key === "+" || event.key === "=") zoom(1.2);
    if (event.key === "-") zoom(1 / 1.2);
  });

  const card = node => `<li data-node="${node.id}"><div class="org-node${mode === "positions" && !node.active ? " inactive" : ""}">
    <button type="button" class="org-card" data-select="${node.id}"><span class="avatar tone${node.id % 5}">${escape((node.name || "?").slice(0, 1))}</span>
    <span class="org-text"><small>${escape(node.title)}</small><b>${escape(node.name)}</b><small>${escape(node.department || "—")}${node.level ? " · " + escape(node.level) : ""}</small></span></button>
    ${node.children ? `<button type="button" class="org-toggle" data-toggle="${node.id}" aria-expanded="false" aria-label="Tampilkan ${node.children} ${mode === "people" ? "bawahan" : "jabatan turunan"}">${node.children}</button>` : ""}</div></li>`;

  async function expand(id, open = true) {
    const item = stage.querySelector(`li[data-node="${id}"]`);
    if (!item) return false;
    const toggle = item.querySelector(":scope > .org-node > [data-toggle]");
    let list = item.querySelector(":scope > ul");
    if (!toggle) return true;
    if (!open) { list?.remove(); toggle.setAttribute("aria-expanded", "false"); return true; }
    if (list) return true;
    toggle.setAttribute("aria-busy", "true");
    try {
      list = document.createElement("ul"); list.className = "org-tree"; list.dataset.childrenOf = id;
      let offset = 0, total = 0;
      do {
        const page = await json(`/org/tree?mode=${mode}&parent=${id}&offset=${offset}`);
        list.insertAdjacentHTML("beforeend", page.nodes.map(card).join(""));
        total = page.total; offset += page.nodes.length;
        if (!page.nodes.length) break;
      } while (offset < total);
      item.append(list); toggle.setAttribute("aria-expanded", "true");
      return true;
    } catch (error) { show(`<p class="feedback rose" role="alert">${escape(error.message)}</p>`); return false; }
    finally { toggle.removeAttribute("aria-busy"); }
  }
  stage.addEventListener("click", event => {
    const toggle = event.target.closest("[data-toggle]");
    if (toggle) { expand(toggle.dataset.toggle, toggle.getAttribute("aria-expanded") !== "true"); return; }
    const select = event.target.closest("[data-select]");
    if (select) open(select.dataset.select);
  });

  const show = html => { detail.innerHTML = html; };
  async function open(id) {
    stage.querySelectorAll(".org-card.selected").forEach(el => el.classList.remove("selected"));
    stage.querySelector(`[data-select="${id}"]`)?.classList.add("selected");
    show('<div class="load-inline" role="status"><i></i><i></i><i></i></div>');
    try {
      const n = await json(`/org/node/${id}?mode=${mode}`);
      if (mode === "people") {
        const history = (n.history || []).map(h => `<li><b>${escape(h.position || "—")}</b><small>${escape(h.department || "—")} · atasan ${escape(h.manager || "—")} · ${escape(h.office || "—")}</small><small>${escape(h.effective_from)} – ${escape(h.effective_to || "sekarang")} · ${escape(h.actor || (h.source === "backfill" ? "Migrasi data" : "Sistem"))}</small>${h.notes ? `<p>${escape(h.notes)}</p>` : ""}</li>`).join("");
        show(`<header class="panel-head"><div><h2>${escape(n.name)}</h2><small>${escape(n.code)} · ${escape(n.title)}</small></div></header><div class="panel-body">
          <dl class="facts"><dt>Departemen</dt><dd>${escape(n.department || "—")}</dd><dt>Kantor</dt><dd>${escape(n.office || "—")}</dd>
          <dt>Atasan langsung</dt><dd>${n.manager ? `<button type="button" class="text-btn" data-jump="${n.manager.id}">${escape(n.manager.name)}</button>` : "—"}</dd>
          <dt>Bawahan langsung</dt><dd>${n.children}</dd></dl>
          ${n.reports.length ? `<h3>Bawahan langsung</h3><ul class="chips">${n.reports.map(p => `<li><button type="button" class="chip" data-jump="${p.id}">${escape(p.name)}</button></li>`).join("")}</ul>` : ""}
          ${placeDialog ? `<button type="button" class="primary" data-place="${n.id}" data-name="${escape(n.name)}" data-department="${n.department_id ?? ""}" data-position="${n.position_id ?? ""}" data-manager="${n.manager?.id ?? ""}" data-office="${n.office_id ?? ""}">Ubah penempatan</button>` : ""}
          ${history ? `<h3>Histori penempatan</h3><ol class="chain">${history}</ol>` : ""}</div>`);
      } else {
        show(`<header class="panel-head"><div><h2>${escape(n.title)}</h2><small>${escape(n.code || "Tanpa kode")} · ${escape(n.level || "Tanpa level")}</small></div></header><div class="panel-body">
          <dl class="facts"><dt>Departemen</dt><dd>${escape(n.department || "—")}</dd><dt>Status</dt><dd>${n.active ? "Aktif" : "Nonaktif"}</dd><dt>Keterangan</dt><dd>${escape(n.description || "—")}</dd></dl>
          <h3>Pemangku (${n.holders})</h3><ul class="chips">${n.holders_list.map(p => `<li><span class="chip">${escape(p.name)}</span></li>`).join("") || "<li class=muted>Belum terisi</li>"}</ul>
          <h3>Jabatan turunan</h3><ul class="chips">${n.children_list.map(p => `<li><button type="button" class="chip" data-jump="${p.id}">${escape(p.name)}</button></li>`).join("") || "<li class=muted>Tidak ada</li>"}</ul></div>`);
      }
    } catch (error) { show(`<p class="feedback rose" role="alert">${escape(error.message)}</p>`); }
  }
  async function reveal(id, path) {
    for (const ancestor of path) if (!(await expand(ancestor))) return;
    const target = stage.querySelector(`[data-select="${id}"]`);
    if (!target) return;
    const c = canvas.getBoundingClientRect(), t = target.getBoundingClientRect();
    x += c.left + c.width / 2 - (t.left + t.width / 2); y += c.top + c.height / 3 - (t.top + t.height / 2); apply();
    target.focus({ preventScroll: true }); open(id);
  }
  detail.addEventListener("click", async event => {
    const jump = event.target.closest("[data-jump]");
    if (jump) { const n = await json(`/org/node/${jump.dataset.jump}?mode=${mode}`); reveal(jump.dataset.jump, n.path); }
  });

  let timer;
  search.addEventListener("input", () => {
    clearTimeout(timer);
    const q = search.value.trim();
    if (q.length < 2) { results.hidden = true; return; }
    timer = setTimeout(async () => {
      try {
        const found = await json(`/org/search?mode=${mode}&q=${encodeURIComponent(q)}`);
        results.innerHTML = found.length ? found.map(n => `<button type="button" role="option" data-hit="${n.id}" data-path="${n.path.join(",")}"><b>${escape(n.name)}</b><small>${escape(n.title)} · ${escape(n.department || "—")}</small></button>`).join("") : '<p class="muted">Tidak ditemukan.</p>';
        results.hidden = false;
      } catch (error) { results.innerHTML = `<p class="muted">${escape(error.message)}</p>`; results.hidden = false; }
    }, 250);
  });
  results.addEventListener("click", event => {
    const hit = event.target.closest("[data-hit]");
    if (!hit) return;
    results.hidden = true; search.value = hit.querySelector("b").textContent;
    reveal(hit.dataset.hit, hit.dataset.path ? hit.dataset.path.split(",") : []);
  });
  document.addEventListener("click", event => { if (!event.target.closest(".org-toolbar")) results.hidden = true; });

  document.addEventListener("click", event => {
    const button = event.target.closest("[data-place]");
    if (!button || !placeDialog) return;
    const form = placeDialog.querySelector("form");
    form.action = "/hr/organization/" + button.dataset.place;
    form.querySelector('[name="employee"]').value = button.dataset.place;
    placeDialog.querySelector("[data-place-name]").textContent = button.dataset.name;
    for (const [field, key] of [["department_id", "department"], ["position_id", "position"], ["manager_id", "manager"], ["office_id", "office"]])
      if (button.dataset[key] !== undefined) form.querySelector(`[name="${field}"]`).value = button.dataset[key];
    form.querySelectorAll('[name="manager_id"] option').forEach(option => { option.disabled = option.value === button.dataset.place; });
    showDrawer("place");
  });

  apply();
  const focus = root.dataset.focus;
  if (focus) json(`/org/node/${focus}?mode=${mode}`).then(n => reveal(focus, n.path)).catch(() => {});
})();
