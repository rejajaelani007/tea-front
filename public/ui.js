/* TEA People · UI standard behaviours: searchable selects, field errors, submit loading, uploads,
   filtered check lists and conditional form sections. Progressive enhancement over plain HTML forms. */
(() => {
  "use strict";
  const SEARCH_FROM = 8;
  let uid = 0;
  const id = (prefix) => `${prefix}-${++uid}`;
  const chevron = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';

  /* ---------- Searchable select ---------- */
  function enhanceSelect(select) {
    if (select.multiple || select.size > 1 || select.dataset.native !== undefined || select.closest(".combo,[data-native],.matrix")) return;
    if (select.options.length < SEARCH_FROM && !select.hasAttribute("data-search")) return;
    const wrap = document.createElement("span");
    wrap.className = "combo";
    select.parentNode.insertBefore(wrap, select);
    wrap.appendChild(select);
    select.tabIndex = -1;
    select.setAttribute("aria-hidden", "true");
    const button = document.createElement("button");
    button.type = "button";
    button.className = "combo-button";
    button.setAttribute("aria-haspopup", "listbox");
    button.setAttribute("aria-expanded", "false");
    const label = select.closest("label");
    if (label) button.setAttribute("aria-label", (label.firstChild?.textContent || label.textContent).trim().split("\n")[0]);
    wrap.appendChild(button);
    const placeholder = () => [...select.options].find((o) => o.value === "")?.text || "Pilih…";
    const paint = () => {
      const chosen = select.selectedOptions[0];
      const empty = !chosen || chosen.value === "";
      button.innerHTML = `<span class="${empty ? "placeholder" : ""}"></span>${chevron}`;
      button.firstChild.textContent = empty ? placeholder() : chosen.text;
      button.disabled = select.disabled;
    };
    paint();
    select.addEventListener("change", paint);
    select.form?.addEventListener("reset", () => setTimeout(paint));
    select.addEventListener("invalid", () => button.setAttribute("aria-invalid", "true"));

    let pop = null, list = null, search = null, active = -1, items = [];
    const close = (focus) => {
      if (!pop) return;
      pop.remove(); pop = null;
      wrap.removeAttribute("data-open");
      button.setAttribute("aria-expanded", "false");
      document.removeEventListener("pointerdown", outside, true);
      window.removeEventListener("scroll", place, true);
      window.removeEventListener("resize", onResize);
      if (focus) button.focus();
    };
    const outside = (event) => { if (!pop?.contains(event.target) && !wrap.contains(event.target)) close(false); };
    const onResize = () => close(false);
    function place() {
      if (!pop) return;
      const rect = button.getBoundingClientRect();
      const height = Math.min(320, pop.scrollHeight);
      const below = window.innerHeight - rect.bottom;
      const top = below < height + 12 && rect.top > below ? rect.top - height - 4 : rect.bottom + 4;
      const width = Math.max(rect.width, 220);
      const left = Math.min(rect.left, window.innerWidth - width - 8);
      Object.assign(pop.style, { top: `${top}px`, left: `${Math.max(8, left)}px`, width: `${width}px` });
      // A transformed or filtered ancestor (dialog) can offset fixed positioning; correct by the measured difference.
      const real = pop.getBoundingClientRect();
      if (Math.abs(real.top - top) > 1 || Math.abs(real.left - Math.max(8, left)) > 1)
        Object.assign(pop.style, { top: `${2 * top - real.top}px`, left: `${2 * Math.max(8, left) - real.left}px` });
    }
    const highlight = (index) => {
      items.forEach((li) => li.removeAttribute("data-active"));
      active = index;
      const li = items[index];
      if (!li) return;
      li.setAttribute("data-active", "");
      li.scrollIntoView({ block: "nearest" });
      (search || button).setAttribute("aria-activedescendant", li.id);
    };
    const choose = (li) => {
      if (!li || li.getAttribute("aria-disabled") === "true") return;
      select.value = li.dataset.value;
      select.dispatchEvent(new Event("change", { bubbles: true }));
      button.removeAttribute("aria-invalid");
      close(true);
    };
    const filter = () => {
      const query = (search?.value || "").trim().toLowerCase();
      let shown = 0;
      items.forEach((li) => { const hit = !query || li.textContent.toLowerCase().includes(query); li.hidden = !hit; if (hit) shown++; });
      pop.querySelector(".combo-empty").hidden = shown > 0;
      const first = items.findIndex((li) => !li.hidden);
      highlight(first);
    };
    const move = (step) => {
      const visible = items.map((li, i) => [li, i]).filter(([li]) => !li.hidden).map(([, i]) => i);
      if (!visible.length) return;
      const at = visible.indexOf(active);
      highlight(visible[(at + step + visible.length) % visible.length]);
    };
    const keys = (event) => {
      if (event.key === "ArrowDown") { event.preventDefault(); move(1); }
      else if (event.key === "ArrowUp") { event.preventDefault(); move(-1); }
      else if (event.key === "Enter") { event.preventDefault(); choose(items[active]); }
      else if (event.key === "Escape") { event.preventDefault(); event.stopPropagation(); close(true); }
      else if (event.key === "Tab") close(false);
    };
    const open = () => {
      if (pop || select.disabled) return;
      pop = document.createElement("div");
      pop.className = "combo-pop";
      const listId = id("combo-list");
      if (select.options.length >= SEARCH_FROM) {
        search = document.createElement("input");
        search.type = "search";
        search.className = "combo-search";
        search.placeholder = "Cari…";
        search.setAttribute("aria-label", "Cari pilihan");
        search.setAttribute("aria-controls", listId);
        search.addEventListener("input", filter);
        search.addEventListener("keydown", keys);
        pop.appendChild(search);
      } else search = null;
      list = document.createElement("ul");
      list.className = "combo-list";
      list.id = listId;
      list.setAttribute("role", "listbox");
      items = [...select.options].filter((o) => o.value !== "" || !select.required).map((option) => {
        const li = document.createElement("li");
        li.className = "combo-option";
        li.id = id("opt");
        li.setAttribute("role", "option");
        li.dataset.value = option.value;
        li.textContent = option.text;
        li.setAttribute("aria-selected", String(option.selected && option.value !== ""));
        if (option.disabled) li.setAttribute("aria-disabled", "true");
        li.addEventListener("click", () => choose(li));
        li.addEventListener("pointermove", () => highlight(items.indexOf(li)));
        list.appendChild(li);
        return li;
      });
      const empty = document.createElement("div");
      empty.className = "combo-empty";
      empty.textContent = items.length ? "Tidak ada pilihan yang cocok." : "Belum ada data untuk dipilih.";
      empty.hidden = items.length > 0;
      pop.append(list, empty);
      // Inside a modal dialog the list must live in the dialog (top layer) to be visible.
      (select.closest("dialog[open]") || document.body).appendChild(pop);
      wrap.setAttribute("data-open", "");
      button.setAttribute("aria-expanded", "true");
      place();
      highlight(Math.max(0, items.findIndex((li) => li.getAttribute("aria-selected") === "true")));
      (search || list).focus?.();
      if (!search) { list.tabIndex = -1; list.focus(); list.addEventListener("keydown", keys); }
      document.addEventListener("pointerdown", outside, true);
      window.addEventListener("scroll", place, true);
      window.addEventListener("resize", onResize);
    };
    button.addEventListener("click", () => (pop ? close(true) : open()));
    button.addEventListener("keydown", (event) => {
      if (["ArrowDown", "ArrowUp", "Enter", " "].includes(event.key)) { event.preventDefault(); open(); }
    });
    select.closest("dialog")?.addEventListener("close", () => close(false));
  }

  /* ---------- Field errors from the server, shown next to their field ---------- */
  function fieldErrors(node) {
    let errors;
    try { errors = JSON.parse(node.textContent || "{}"); } catch { return; }
    const scope = node.closest("form") || document.querySelector("#content") || document;
    // Page-level errors must not attach to a same-named field inside a closed drawer.
    const pageLevel = !node.closest("dialog");
    const summary = (node.closest("form") || scope).querySelector("[data-error-summary]") || document.querySelector("[data-error-summary]");
    const leftovers = [];
    let first = null;
    for (const [key, messages] of Object.entries(errors)) {
      const names = [key, `${key}[]`, key.replace(/\.\d+$/, "[]"), key.replace(/\.([^.]+)/g, "[$1]")];
      const candidates = names.flatMap((name) => [...scope.querySelectorAll(`[name="${CSS.escape(name)}"]`)])
        .filter((el) => el.type !== "hidden" && (!pageLevel || !el.closest("dialog")));
      // Prefer the visible field when a form has same-named fields in alternative sections.
      const field = candidates.find((el) => !el.disabled && !el.closest("[hidden]")) || candidates[0];
      if (!field) { leftovers.push(...messages); continue; }
      field.setAttribute("aria-invalid", "true");
      const message = document.createElement("small");
      message.className = "field-error";
      message.id = id("err");
      message.setAttribute("role", "alert");
      message.textContent = messages[0];
      const holder = field.closest(".upload,.combo,.check-list") || field;
      const label = holder.closest("label");
      if (label && holder !== label) label.appendChild(message); else holder.insertAdjacentElement("afterend", message);
      field.setAttribute("aria-describedby", message.id);
      field.closest(".combo")?.querySelector(".combo-button")?.setAttribute("aria-invalid", "true");
      const clear = () => { field.removeAttribute("aria-invalid"); field.closest(".combo")?.querySelector(".combo-button")?.removeAttribute("aria-invalid"); message.remove(); };
      field.addEventListener("input", clear, { once: true });
      field.addEventListener("change", clear, { once: true });
      first ??= field.closest(".combo")?.querySelector(".combo-button") || field;
    }
    if (summary) {
      summary.replaceChildren(...(leftovers.length ? leftovers : ["Periksa kembali isian yang ditandai."]).map((text) => Object.assign(document.createElement("p"), { textContent: text })));
    }
    if (first && !node.closest("dialog:not([open]):not([data-reopen])")) setTimeout(() => first.focus({ preventScroll: false }), 60);
  }

  /* ---------- Loading state on submit (forms outside drawers; drawers handle their own) ---------- */
  window.addEventListener("submit", (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.method === "dialog" || form.target || form.closest("dialog") || form.hasAttribute("data-login")) return;
    if (form.dataset.busy) { event.preventDefault(); return; }
    form.dataset.busy = "1";
    const button = event.submitter || form.querySelector("button[type=submit],button:not([type])");
    if (button?.matches(".btn,.primary")) button.setAttribute("aria-busy", "true");
  });
  window.addEventListener("pageshow", () => {
    document.querySelectorAll("form[data-busy]").forEach((form) => delete form.dataset.busy);
    document.querySelectorAll("form [aria-busy=true]").forEach((button) => button.removeAttribute("aria-busy"));
  });

  /* ---------- Upload with preview, type and size checks ---------- */
  function enhanceUpload(box) {
    const input = box.querySelector("input[type=file]");
    const preview = box.querySelector(".upload-preview");
    if (!input || !preview) return;
    const maxKb = Number(box.dataset.maxKb || 5120);
    const accept = (input.accept || "").split(",").map((v) => v.trim()).filter(Boolean);
    let url = null;
    const fail = (text) => {
      input.value = "";
      box.querySelector(".field-error")?.remove();
      const message = Object.assign(document.createElement("small"), { className: "field-error", textContent: text });
      message.setAttribute("role", "alert");
      box.appendChild(message);
      reset();
    };
    const reset = () => {
      if (url) URL.revokeObjectURL(url);
      url = null;
      preview.hidden = true;
      box.removeAttribute("data-filled");
    };
    input.addEventListener("change", () => {
      box.querySelector(".field-error")?.remove();
      input.removeAttribute("aria-invalid");
      const file = input.files?.[0];
      if (!file) return reset();
      if (accept.length && !accept.includes(file.type)) return fail(box.dataset.typeMessage || "Format file tidak didukung.");
      if (file.size > maxKb * 1024) return fail(`Ukuran file maksimal ${Math.round(maxKb / 1024)} MB.`);
      if (url) URL.revokeObjectURL(url);
      const image = file.type.startsWith("image/");
      url = image ? URL.createObjectURL(file) : null;
      const thumb = preview.querySelector("img");
      const icon = preview.querySelector(".file-icon");
      if (thumb) { thumb.hidden = !image; if (image) thumb.src = url; }
      if (icon) icon.hidden = image;
      preview.querySelector("b").textContent = file.name;
      preview.querySelector("small").textContent = `${(file.size / 1024 / 1024).toFixed(2)} MB`;
      preview.hidden = false;
      box.setAttribute("data-filled", "");
    });
    box.querySelector("[data-upload-clear]")?.addEventListener("click", () => { input.value = ""; reset(); input.focus(); });
  }

  /* ---------- Search inside a checkbox list ---------- */
  function checkFilter(input) {
    const target = document.querySelector(input.dataset.checkFilter);
    if (!target) return;
    input.addEventListener("input", () => {
      const query = input.value.trim().toLowerCase();
      target.querySelectorAll("label").forEach((label) => { label.hidden = !!query && !label.textContent.toLowerCase().includes(query); });
    });
  }

  /* ---------- Sections shown for one choice: data-show-when="field=value|value" or "field@attr=value" ---------- */
  function conditional(form) {
    const rules = [...form.querySelectorAll("[data-show-when]")];
    if (!rules.length) return;
    const apply = () => rules.forEach((section) => {
      const [, name, attr, values] = section.dataset.showWhen.match(/^([^@=]+)(?:@([^=]+))?=(.*)$/) || [];
      const field = form.querySelector(`[name="${name}"]:checked`) || form.querySelector(`select[name="${name}"],input[name="${name}"]:not([type=radio])`);
      if (!field) return;
      const current = attr ? (field.selectedOptions?.[0] || field).dataset[attr] : field.value;
      const show = values.split("|").includes(current ?? "");
      section.hidden = !show;
      // Hidden sections are neither validated nor sent.
      section.querySelectorAll("input,select,textarea,button").forEach((el) => { el.disabled = !show; });
    });
    form.addEventListener("change", apply);
    apply();
  }

  function init(root = document) {
    root.querySelectorAll("select").forEach(enhanceSelect);
    root.querySelectorAll("[data-upload]").forEach(enhanceUpload);
    root.querySelectorAll("[data-check-filter]").forEach(checkFilter);
    root.querySelectorAll("form").forEach(conditional);
    root.querySelectorAll("script[data-field-errors]").forEach(fieldErrors);
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", () => init());
  else init();
  window.TeaUI = { init };
})();
