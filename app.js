/* ── API helper ─────────────────────────────────────────────────────────── */
const api = {
  async req(method, resource, params = {}, body = null) {
    const qs = new URLSearchParams(params).toString();
    const url = `/matriculas/api.php?r=${resource}${qs ? '&' + qs : ''}`;
    const opts = { method, headers: { 'Content-Type': 'application/json' } };
    if (body) opts.body = JSON.stringify(body);
    const res = await fetch(url, opts);
    const json = await res.json();
    if (!res.ok) throw new Error(json.error || 'Error del servidor');
    return json;
  },
  get:    (r, p)    => api.req('GET', r, p),
  post:   (r, b)    => api.req('POST', r, {}, b),
  put:    (r, id, b)=> api.req('PUT', r, { id }, b),
  del:    (r, id)   => api.req('DELETE', r, { id }),
};

/* ── Toast ─────────────────────────────────────────────────────────────── */
function toast(msg, type = 'success', ms = 3000) {
  const c = document.getElementById('toasts');
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  t.textContent = msg;
  c.appendChild(t);
  setTimeout(() => t.remove(), ms);
}

/* ── Modal helpers ──────────────────────────────────────────────────────── */
const overlay = document.getElementById('overlay');
let currentModal = null;

function openModal(id) {
  currentModal = id;
  overlay.classList.add('open');
  document.getElementById(id).style.display = 'block';
}
function closeModal() {
  overlay.classList.remove('open');
  if (currentModal) document.getElementById(currentModal).style.display = 'none';
  currentModal = null;
}
overlay.addEventListener('click', e => { if (e.target === overlay) closeModal(); });
document.querySelectorAll('.modal-close').forEach(b => b.addEventListener('click', closeModal));

/* ── Navigation ─────────────────────────────────────────────────────────── */
let activeSection = 'planificacion';

function showSection(name) {
  document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
  document.getElementById('sec-' + name).classList.add('active');
  document.querySelector(`.nav-item[data-sec="${name}"]`).classList.add('active');
  document.getElementById('topbar-title').textContent = sectionTitles[name] || name;
  activeSection = name;
  loaders[name]?.();
}

const sectionTitles = {
  dashboard:     'Dashboard',
  institutos:    'Institutos y Sedes',
  carreras:      'Carreras',
  localidades:   'Localidades',
  planificacion: 'Planificación 2026',
};

document.querySelectorAll('.nav-item').forEach(n => {
  n.addEventListener('click', () => showSection(n.dataset.sec));
});

/* ══════════════════════════════════════════════════════════════════════════
   DASHBOARD
══════════════════════════════════════════════════════════════════════════ */
async function loadDashboard() {
  try {
    const s = await api.get('stats');
    document.getElementById('stat-inst').textContent     = s.institutos;
    document.getElementById('stat-sedes').textContent    = s.sedes;
    document.getElementById('stat-carr').textContent     = s.carreras;
    document.getElementById('stat-plan').textContent     = s.planificacion;
    document.getElementById('stat-mat').textContent      = Number(s.matricula_total).toLocaleString('es-AR');
    document.getElementById('stat-egr').textContent      = Number(s.egresados_2025).toLocaleString('es-AR');
    document.getElementById('stat-ing').textContent      = Number(s.ingresantes_2026).toLocaleString('es-AR');
    document.getElementById('stat-loc').textContent      = s.localidades;
  } catch(e) { toast(e.message, 'error'); }
}

/* ══════════════════════════════════════════════════════════════════════════
   INSTITUTOS
══════════════════════════════════════════════════════════════════════════ */
let allInstitutos = [];

async function loadInstitutos() {
  document.getElementById('inst-tbody').innerHTML = '<tr><td colspan="7" class="loading">Cargando…</td></tr>';
  try {
    allInstitutos = await api.get('institutos');
    renderInstitutosTable(allInstitutos);
  } catch(e) { toast(e.message, 'error'); }
}

function renderInstitutosTable(data) {
  const tbody = document.getElementById('inst-tbody');
  if (!data.length) {
    tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><div class="icon">🏫</div><p>No hay institutos</p></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.map(i => `
    <tr>
      <td>${i.numero ?? '—'}</td>
      <td><span class="fw6">${esc(i.nombre)}</span></td>
      <td><span class="badge badge-${badgeSede(i.tipo_sede)}">${esc(i.tipo_sede)}</span></td>
      <td class="text-sm text-muted">${esc(i.cue ?? '—')}</td>
      <td class="text-sm">${i.poblacion ? Number(i.poblacion).toLocaleString('es-AR') : '—'}</td>
      <td class="text-sm">${esc(i.modalidad ?? '—')}</td>
      <td><div class="td-actions">
        <button class="btn-icon" onclick="editInstituto(${i.id})" title="Editar">✏️</button>
        <button class="btn-icon del" onclick="deleteInstituto(${i.id}, '${esc(i.nombre)}')" title="Eliminar">🗑️</button>
      </div></td>
    </tr>`).join('');
}

function badgeSede(t) {
  if (t === 'Principal')       return 'principal';
  if (t === 'Subsede')         return 'subsede';
  return 'ext';
}

document.getElementById('inst-search').addEventListener('input', function() {
  const q = this.value.toLowerCase();
  const tipo = document.getElementById('inst-tipo').value;
  const filtered = allInstitutos.filter(i =>
    (!q || i.nombre.toLowerCase().includes(q) || (i.cue||'').toLowerCase().includes(q)) &&
    (!tipo || i.tipo_sede === tipo)
  );
  renderInstitutosTable(filtered);
});
document.getElementById('inst-tipo').addEventListener('change', function() {
  document.getElementById('inst-search').dispatchEvent(new Event('input'));
});

document.getElementById('btn-add-inst').addEventListener('click', () => {
  clearForm('form-inst');
  document.getElementById('modal-inst-title').textContent = 'Nuevo Instituto / Sede';
  document.getElementById('inst-id').value = '';
  populateInstParent();
  openModal('modal-inst');
});

async function populateInstParent() {
  const sel = document.getElementById('inst-parent');
  sel.innerHTML = '<option value="">— Sin institución padre —</option>';
  const list = allInstitutos.filter(i => i.tipo_sede === 'Principal');
  list.forEach(i => sel.insertAdjacentHTML('beforeend', `<option value="${i.id}">${esc(i.nombre)}</option>`));
}

async function editInstituto(id) {
  try {
    const i = await api.get('institutos', { id });
    document.getElementById('modal-inst-title').textContent = 'Editar Instituto / Sede';
    document.getElementById('inst-id').value       = i.id;
    document.getElementById('inst-nombre').value   = i.nombre;
    document.getElementById('inst-numero').value   = i.numero ?? '';
    document.getElementById('inst-cue').value      = i.cue ?? '';
    document.getElementById('inst-poblacion').value= i.poblacion ?? '';
    document.getElementById('inst-modalidad').value= i.modalidad ?? '';
    document.getElementById('inst-tipo-sede').value= i.tipo_sede;
    await populateInstParent();
    document.getElementById('inst-parent').value   = i.parent_id ?? '';
    openModal('modal-inst');
  } catch(e) { toast(e.message, 'error'); }
}

async function deleteInstituto(id, nombre) {
  if (!confirm(`¿Eliminar "${nombre}"?\nSe eliminarán también sus planificaciones.`)) return;
  try {
    await api.del('institutos', id);
    toast('Instituto eliminado');
    loadInstitutos();
  } catch(e) { toast(e.message, 'error'); }
}

document.getElementById('form-inst').addEventListener('submit', async function(e) {
  e.preventDefault();
  const id = document.getElementById('inst-id').value;
  const data = {
    nombre:    document.getElementById('inst-nombre').value.trim(),
    numero:    document.getElementById('inst-numero').value || null,
    cue:       document.getElementById('inst-cue').value.trim(),
    poblacion: document.getElementById('inst-poblacion').value || null,
    modalidad: document.getElementById('inst-modalidad').value.trim(),
    tipo_sede: document.getElementById('inst-tipo-sede').value,
    parent_id: document.getElementById('inst-parent').value || null,
  };
  if (!data.nombre) { toast('El nombre es requerido', 'error'); return; }
  try {
    if (id) { await api.put('institutos', id, data); toast('Instituto actualizado'); }
    else    { await api.post('institutos', data);     toast('Instituto creado', 'success'); }
    closeModal();
    loadInstitutos();
  } catch(e) { toast(e.message, 'error'); }
});

/* ══════════════════════════════════════════════════════════════════════════
   CARRERAS
══════════════════════════════════════════════════════════════════════════ */
let allCarreras = [];

async function loadCarreras() {
  document.getElementById('carr-tbody').innerHTML = '<tr><td colspan="5" class="loading">Cargando…</td></tr>';
  try {
    allCarreras = await api.get('carreras');
    renderCarrerasTable(allCarreras);
  } catch(e) { toast(e.message, 'error'); }
}

function renderCarrerasTable(data) {
  const tbody = document.getElementById('carr-tbody');
  if (!data.length) {
    tbody.innerHTML = '<tr><td colspan="5"><div class="empty-state"><div class="icon">📚</div><p>No hay carreras</p></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.map(c => `
    <tr>
      <td><span class="fw6">${esc(c.nombre)}</span></td>
      <td><span class="badge badge-${c.tipo === 'Profesorado' ? 'prof' : 'tec'}">${esc(c.tipo)}</span></td>
      <td>${c.duracion_anios} año${c.duracion_anios > 1 ? 's' : ''}</td>
      <td class="text-sm text-muted">${esc(c.created_at?.slice(0,10) ?? '')}</td>
      <td><div class="td-actions">
        <button class="btn-icon" onclick="editCarrera(${c.id})" title="Editar">✏️</button>
        <button class="btn-icon del" onclick="deleteCarrera(${c.id}, '${esc(c.nombre)}')" title="Eliminar">🗑️</button>
      </div></td>
    </tr>`).join('');
}

document.getElementById('carr-search').addEventListener('input', function() {
  const q = this.value.toLowerCase();
  const tipo = document.getElementById('carr-tipo').value;
  const filtered = allCarreras.filter(c =>
    (!q || c.nombre.toLowerCase().includes(q)) &&
    (!tipo || c.tipo === tipo)
  );
  renderCarrerasTable(filtered);
});
document.getElementById('carr-tipo').addEventListener('change', function() {
  document.getElementById('carr-search').dispatchEvent(new Event('input'));
});

document.getElementById('btn-add-carr').addEventListener('click', () => {
  clearForm('form-carr');
  document.getElementById('modal-carr-title').textContent = 'Nueva Carrera';
  document.getElementById('carr-id').value = '';
  openModal('modal-carr');
});

async function editCarrera(id) {
  try {
    const c = await api.get('carreras', { id });
    document.getElementById('modal-carr-title').textContent = 'Editar Carrera';
    document.getElementById('carr-id').value       = c.id;
    document.getElementById('carr-nombre').value   = c.nombre;
    document.getElementById('carr-tipo-sel').value  = c.tipo;
    document.getElementById('carr-dur').value      = c.duracion_anios;
    openModal('modal-carr');
  } catch(e) { toast(e.message, 'error'); }
}

async function deleteCarrera(id, nombre) {
  if (!confirm(`¿Eliminar la carrera "${nombre}"?`)) return;
  try {
    await api.del('carreras', id);
    toast('Carrera eliminada');
    loadCarreras();
  } catch(e) { toast(e.message, 'error'); }
}

document.getElementById('form-carr').addEventListener('submit', async function(e) {
  e.preventDefault();
  const id = document.getElementById('carr-id').value;
  const data = {
    nombre:         document.getElementById('carr-nombre').value.trim(),
    tipo:           document.getElementById('carr-tipo-sel').value,
    duracion_anios: parseInt(document.getElementById('carr-dur').value) || 4,
  };
  if (!data.nombre) { toast('El nombre es requerido', 'error'); return; }
  try {
    if (id) { await api.put('carreras', id, data); toast('Carrera actualizada'); }
    else    { await api.post('carreras', data);     toast('Carrera creada', 'success'); }
    closeModal();
    loadCarreras();
  } catch(e) { toast(e.message, 'error'); }
});

/* ══════════════════════════════════════════════════════════════════════════
   LOCALIDADES
══════════════════════════════════════════════════════════════════════════ */
let allLocalidades = [];

async function loadLocalidades() {
  document.getElementById('loc-tbody').innerHTML = '<tr><td colspan="2" class="loading">Cargando…</td></tr>';
  try {
    allLocalidades = await api.get('localidades');
    renderLocalidadesTable(allLocalidades);
  } catch(e) { toast(e.message, 'error'); }
}

function renderLocalidadesTable(data) {
  const tbody = document.getElementById('loc-tbody');
  if (!data.length) {
    tbody.innerHTML = '<tr><td colspan="2"><div class="empty-state"><div class="icon">📍</div><p>No hay localidades</p></div></td></tr>';
    return;
  }
  tbody.innerHTML = data.map(l => `
    <tr>
      <td><span class="fw6">${esc(l.nombre)}</span></td>
      <td><div class="td-actions">
        <button class="btn-icon" onclick="editLocalidad(${l.id})" title="Editar">✏️</button>
        <button class="btn-icon del" onclick="deleteLocalidad(${l.id}, '${esc(l.nombre)}')" title="Eliminar">🗑️</button>
      </div></td>
    </tr>`).join('');
}

document.getElementById('loc-search').addEventListener('input', function() {
  const q = this.value.toLowerCase();
  renderLocalidadesTable(allLocalidades.filter(l => !q || l.nombre.toLowerCase().includes(q)));
});

document.getElementById('btn-add-loc').addEventListener('click', () => {
  clearForm('form-loc');
  document.getElementById('modal-loc-title').textContent = 'Nueva Localidad';
  document.getElementById('loc-id').value = '';
  openModal('modal-loc');
});

async function editLocalidad(id) {
  try {
    const l = await api.get('localidades', { id });
    document.getElementById('modal-loc-title').textContent = 'Editar Localidad';
    document.getElementById('loc-id').value     = l.id;
    document.getElementById('loc-nombre').value = l.nombre;
    openModal('modal-loc');
  } catch(e) { toast(e.message, 'error'); }
}

async function deleteLocalidad(id, nombre) {
  if (!confirm(`¿Eliminar la localidad "${nombre}"?`)) return;
  try {
    await api.del('localidades', id);
    toast('Localidad eliminada');
    loadLocalidades();
  } catch(e) { toast(e.message, 'error'); }
}

document.getElementById('form-loc').addEventListener('submit', async function(e) {
  e.preventDefault();
  const id = document.getElementById('loc-id').value;
  const data = { nombre: document.getElementById('loc-nombre').value.trim() };
  if (!data.nombre) { toast('El nombre es requerido', 'error'); return; }
  try {
    if (id) { await api.put('localidades', id, data); toast('Localidad actualizada'); }
    else    { await api.post('localidades', data);    toast('Localidad creada', 'success'); }
    closeModal();
    loadLocalidades();
  } catch(e) { toast(e.message, 'error'); }
});

/* ══════════════════════════════════════════════════════════════════════════
   PLANIFICACIÓN
══════════════════════════════════════════════════════════════════════════ */
let allPlanes = [];

async function loadPlanificacion() {
  document.getElementById('plan-tbody').innerHTML = '<tr><td colspan="9" class="loading">Cargando…</td></tr>';
  try {
    allPlanes = await api.get('planificacion');
    renderPlanTable(allPlanes);
  } catch(e) { toast(e.message, 'error'); }
}

function renderPlanTable(data) {
  const tbody = document.getElementById('plan-tbody');
  if (!data.length) {
    tbody.innerHTML = '<tr><td colspan="9"><div class="empty-state"><div class="icon">📋</div><p>No hay registros</p></div></td></tr>';
    return;
  }
  let lastInst = '';
  tbody.innerHTML = data.map((p) => {
    const isNew = p.instituto_nombre !== lastInst;
    lastInst = p.instituto_nombre;
    const instCell = isNew
      ? `<td rowspan="1" class="fw6 text-sm">${esc(p.instituto_nombre)}<br><span class="text-muted text-sm">${esc(p.tipo_sede)}</span></td>`
      : `<td></td>`;
    return `
    <tr data-id="${p.id}">
      ${instCell}
      <td class="fw6 text-sm">${esc(p.carrera_nombre)}</td>
      <td class="text-sm">${esc(p.dependencia_nombre ?? '—')}</td>
      <td class="text-sm">${esc(p.localidad_nombre ?? '—')}</td>
      <td class="text-sm">${esc(p.cohortes_texto ?? '—')}</td>
      <td class="text-sm text-center">${esc(p.egresados_2025 ?? '—')}</td>
      <td class="text-sm text-center">${esc(p.ingresantes_2026 ?? '—')}</td>
      <td class="text-sm text-center">
        <button class="btn btn-sm btn-secondary" onclick="toggleDivisiones(${p.id}, this)">
          ${p.divisiones_cnt} div · ${Number(p.matricula_total).toLocaleString('es-AR')} mat.
        </button>
      </td>
      <td><div class="td-actions">
        <button class="btn-icon" onclick="editPlan(${p.id})" title="Editar">✏️</button>
        <button class="btn-icon del" onclick="deletePlan(${p.id})" title="Eliminar">🗑️</button>
      </div></td>
    </tr>
    <tr id="expand-${p.id}" class="row-expand">
      <td colspan="9" class="expand-cell" id="expand-body-${p.id}"></td>
    </tr>`;
  }).join('');
}

document.getElementById('plan-search').addEventListener('input', filterPlanes);

function filterPlanes() {
  const q = document.getElementById('plan-search').value.toLowerCase();
  const filtered = allPlanes.filter(p =>
    !q || p.instituto_nombre.toLowerCase().includes(q) || p.carrera_nombre.toLowerCase().includes(q)
  );
  renderPlanTable(filtered);
}

// Toggle divisiones row
async function toggleDivisiones(id, btn) {
  const row = document.getElementById(`expand-${id}`);
  const body = document.getElementById(`expand-body-${id}`);
  if (row.classList.contains('open')) {
    row.classList.remove('open');
    return;
  }
  row.classList.add('open');
  body.innerHTML = 'Cargando divisiones…';
  try {
    const p = await api.get('planificacion', { id });
    const divs = p.divisiones;
    if (!divs.length) { body.innerHTML = '<em class="text-muted text-sm">Sin divisiones registradas</em>'; return; }
    body.innerHTML = `
      <table class="div-table">
        <thead><tr><th>Año</th><th>División</th><th>Matrícula 1° Cuat.</th></tr></thead>
        <tbody>${divs.map(d => `
          <tr>
            <td>${d.anio_carrera}°</td>
            <td>${esc(d.division)}</td>
            <td style="text-align:center">${d.matricula_1cuat ?? '—'}</td>
          </tr>`).join('')}
        </tbody>
      </table>`;
  } catch(e) { body.innerHTML = '<span class="text-muted">Error al cargar</span>'; }
}

// Add plan
document.getElementById('btn-add-plan').addEventListener('click', async () => {
  clearForm('form-plan');
  document.getElementById('modal-plan-title').textContent = 'Nueva Planificación';
  document.getElementById('plan-id').value = '';
  clearDivEditor();
  await populatePlanSelects();
  openModal('modal-plan');
});

async function populatePlanSelects() {
  if (!allInstitutos.length) allInstitutos = await api.get('institutos');
  if (!allCarreras.length)   allCarreras   = await api.get('carreras');
  allLocalidades = await api.get('localidades');

  const selI = document.getElementById('plan-inst');
  selI.innerHTML = '<option value="">— Seleccionar —</option>';
  allInstitutos.forEach(i => selI.insertAdjacentHTML('beforeend',
    `<option value="${i.id}">${esc(i.nombre)} ${i.tipo_sede !== 'Principal' ? '('+i.tipo_sede+')' : ''}</option>`));

  const selC = document.getElementById('plan-carr');
  selC.innerHTML = '<option value="">— Seleccionar —</option>';
  allCarreras.forEach(c => selC.insertAdjacentHTML('beforeend',
    `<option value="${c.id}">[${c.tipo}] ${esc(c.nombre)}</option>`));

  const selDep = document.getElementById('plan-dep');
  selDep.innerHTML = '<option value="">— Sin dependencia —</option>';
  allInstitutos.forEach(i => selDep.insertAdjacentHTML('beforeend',
    `<option value="${i.id}">${esc(i.nombre)}</option>`));

  const selLoc = document.getElementById('plan-loc');
  selLoc.innerHTML = '<option value="">— Sin localidad —</option>';
  allLocalidades.forEach(l => selLoc.insertAdjacentHTML('beforeend',
    `<option value="${l.id}">${esc(l.nombre)}</option>`));
}

async function editPlan(id) {
  try {
    const p = await api.get('planificacion', { id });
    await populatePlanSelects();
    document.getElementById('modal-plan-title').textContent = 'Editar Planificación';
    document.getElementById('plan-id').value        = p.id;
    document.getElementById('plan-inst').value      = p.instituto_id;
    document.getElementById('plan-carr').value      = p.carrera_id;
    document.getElementById('plan-dep').value       = p.dependencia_id ?? '';
    document.getElementById('plan-loc').value       = p.localidad_id ?? '';
    document.getElementById('plan-anios').value     = p.anios_cursados ?? '';
    document.getElementById('plan-coh-desde').value = p.cohortes_desde ?? '';
    document.getElementById('plan-coh-hasta').value = p.cohortes_hasta ?? '';
    document.getElementById('plan-coh-cant').value  = p.cohortes_cantidad ?? '';
    document.getElementById('plan-coh-texto').value = p.cohortes_texto ?? '';
    document.getElementById('plan-egr').value       = p.egresados_2025 ?? '';
    document.getElementById('plan-ing').value       = p.ingresantes_2026 ?? '';
    document.getElementById('plan-prop').value      = p.propuestas ?? '';
    loadDivEditor(p.divisiones || []);
    openModal('modal-plan');
  } catch(e) { toast(e.message, 'error'); }
}

async function deletePlan(id) {
  if (!confirm('¿Eliminar este registro de planificación y sus divisiones?')) return;
  try {
    await api.del('planificacion', id);
    toast('Registro eliminado');
    loadPlanificacion();
  } catch(e) { toast(e.message, 'error'); }
}

document.getElementById('form-plan').addEventListener('submit', async function(e) {
  e.preventDefault();
  const id = document.getElementById('plan-id').value;
  const data = {
    instituto_id:       parseInt(document.getElementById('plan-inst').value),
    carrera_id:         parseInt(document.getElementById('plan-carr').value),
    dependencia_id:     document.getElementById('plan-dep').value || null,
    localidad_id:       document.getElementById('plan-loc').value || null,
    anios_cursados:     document.getElementById('plan-anios').value.trim(),
    cohortes_desde:     document.getElementById('plan-coh-desde').value || null,
    cohortes_hasta:     document.getElementById('plan-coh-hasta').value || null,
    cohortes_cantidad:  document.getElementById('plan-coh-cant').value || null,
    cohortes_texto:     document.getElementById('plan-coh-texto').value.trim(),
    egresados_2025:     document.getElementById('plan-egr').value.trim(),
    ingresantes_2026:   document.getElementById('plan-ing').value.trim(),
    propuestas:         document.getElementById('plan-prop').value.trim(),
    divisiones:         collectDivisiones(),
  };
  if (!data.instituto_id || !data.carrera_id) { toast('Instituto y carrera son requeridos', 'error'); return; }
  try {
    if (id) { await api.put('planificacion', id, data); toast('Planificación actualizada'); }
    else    { await api.post('planificacion', data);    toast('Planificación creada', 'success'); }
    closeModal();
    loadPlanificacion();
  } catch(e) { toast(e.message, 'error'); }
});

/* ── División editor ──────────────────────────────────────────────────── */
let divRows = [];

function clearDivEditor() { divRows = []; renderDivEditor(); }

function loadDivEditor(divs) {
  divRows = divs.map(d => ({ anio: d.anio_carrera, division: d.division, mat: d.matricula_1cuat ?? '' }));
  renderDivEditor();
}

function renderDivEditor() {
  const tbody = document.getElementById('div-editor-body');
  tbody.innerHTML = divRows.map((d, i) => `
    <tr>
      <td><input type="number" min="1" max="6" value="${d.anio}" onchange="divRows[${i}].anio=this.value" style="width:60px"></td>
      <td>
        <select onchange="divRows[${i}].division=this.value">
          ${['U','1°','2°','3°','4°'].map(v => `<option${d.division===v?' selected':''}>${v}</option>`).join('')}
        </select>
      </td>
      <td><input type="number" min="0" value="${d.mat}" onchange="divRows[${i}].mat=this.value" style="width:80px" placeholder="—"></td>
      <td><button type="button" class="btn-icon del" onclick="removeDiv(${i})">✕</button></td>
    </tr>`).join('');
}

function removeDiv(i) { divRows.splice(i, 1); renderDivEditor(); }

document.getElementById('btn-add-div').addEventListener('click', () => {
  divRows.push({ anio: divRows.length ? Math.max(...divRows.map(d=>+d.anio)) : 1, division: 'U', mat: '' });
  renderDivEditor();
});

function collectDivisiones() {
  return divRows.map(d => ({
    anio_carrera:    parseInt(d.anio) || 1,
    division:        d.division,
    matricula_1cuat: d.mat !== '' ? parseInt(d.mat) : null,
  }));
}

/* ── Helpers ─────────────────────────────────────────────────────────── */
function esc(str) {
  if (!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function clearForm(formId) {
  document.getElementById(formId).reset();
}

/* ── Loaders map ─────────────────────────────────────────────────────── */
const loaders = {
  dashboard:     loadDashboard,
  institutos:    loadInstitutos,
  carreras:      loadCarreras,
  localidades:   loadLocalidades,
  planificacion: loadPlanificacion,
};

/* ── Init ────────────────────────────────────────────────────────────── */
showSection('planificacion');
