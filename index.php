<?php
require_once __DIR__ . '/config.php';
requireAuth();
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= APP_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/matriculas/style.css?v=<?= filemtime(__DIR__.'/style.css') ?>">
</head>
<body>
<div class="layout">

  <!-- ── SIDEBAR ──────────────────────────────────────────────────────── -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <div class="icon">🎓</div>
      <h1>Matrículas DGES</h1>
      <p>Planificación 2026 – Corrientes</p>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-section">Menú</div>

      <div class="nav-item" data-sec="planificacion">
        <span class="ni">📋</span> Planificación
      </div>
      <div class="nav-item" data-sec="dashboard">
        <span class="ni">📊</span> Dashboard
      </div>
      <div class="nav-item" data-sec="institutos">
        <span class="ni">🏫</span> Institutos
      </div>
      <div class="nav-item" data-sec="carreras">
        <span class="ni">📚</span> Carreras
      </div>
      <div class="nav-item" data-sec="localidades">
        <span class="ni">📍</span> Localidades
      </div>
    </nav>

    <div class="sidebar-footer">
      <form method="post" action="/matriculas/logout.php">
        <button type="submit" class="btn-logout">⬅ Cerrar sesión</button>
      </form>
    </div>
  </aside>

  <!-- ── MAIN ─────────────────────────────────────────────────────────── -->
  <div class="main">
    <header class="topbar">
      <h2 id="topbar-title">Planificación 2026</h2>
      <div class="topbar-actions">
        <span class="text-sm text-muted">Sistema de Planificación</span>
      </div>
    </header>

    <div class="content">

      <!-- ── DASHBOARD ─────────────────────────────────────────────────── -->
      <section id="sec-dashboard" class="section">
        <div class="stats-grid">
          <div class="stat-card">
            <div class="label">Institutos</div>
            <div class="value" id="stat-inst">—</div>
            <div class="sub">principales</div>
          </div>
          <div class="stat-card">
            <div class="label">Sedes / Ext.</div>
            <div class="value" id="stat-sedes">—</div>
            <div class="sub">subsedes y extensiones</div>
          </div>
          <div class="stat-card accent">
            <div class="label">Carreras</div>
            <div class="value" id="stat-carr">—</div>
            <div class="sub">registradas</div>
          </div>
          <div class="stat-card">
            <div class="label">Planificaciones</div>
            <div class="value" id="stat-plan">—</div>
            <div class="sub">filas del documento</div>
          </div>
          <div class="stat-card success">
            <div class="label">Matrícula Total</div>
            <div class="value" id="stat-mat">—</div>
            <div class="sub">1° cuatrimestre</div>
          </div>
          <div class="stat-card">
            <div class="label">Egresados 2025</div>
            <div class="value" id="stat-egr">—</div>
            <div class="sub">estimado</div>
          </div>
          <div class="stat-card accent">
            <div class="label">Ingresantes 2026</div>
            <div class="value" id="stat-ing">—</div>
            <div class="sub">proyectado</div>
          </div>
          <div class="stat-card">
            <div class="label">Localidades</div>
            <div class="value" id="stat-loc">—</div>
            <div class="sub">registradas</div>
          </div>
        </div>
      </section>

      <!-- ── INSTITUTOS ─────────────────────────────────────────────────── -->
      <section id="sec-institutos" class="section">
        <div class="toolbar">
          <input type="text" id="inst-search" placeholder="🔍 Buscar instituto…">
          <select id="inst-tipo">
            <option value="">Todos los tipos</option>
            <option value="Principal">Principal</option>
            <option value="Subsede">Subsede</option>
            <option value="Extensión Áulica">Extensión Áulica</option>
          </select>
          <div class="toolbar-right">
            <button class="btn btn-primary" id="btn-add-inst">＋ Nuevo Instituto</button>
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr>
              <th style="width:50px">N°</th>
              <th>Nombre</th>
              <th>Tipo</th>
              <th>CUE</th>
              <th>Población</th>
              <th>Modalidad</th>
              <th style="width:90px">Acciones</th>
            </tr></thead>
            <tbody id="inst-tbody">
              <tr><td colspan="7" class="loading">Cargando…</td></tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- ── CARRERAS ───────────────────────────────────────────────────── -->
      <section id="sec-carreras" class="section">
        <div class="toolbar">
          <input type="text" id="carr-search" placeholder="🔍 Buscar carrera…">
          <select id="carr-tipo">
            <option value="">Todos los tipos</option>
            <option value="Profesorado">Profesorado</option>
            <option value="Tecnicatura">Tecnicatura</option>
            <option value="Licenciatura">Licenciatura</option>
            <option value="Otro">Otro</option>
          </select>
          <div class="toolbar-right">
            <button class="btn btn-primary" id="btn-add-carr">＋ Nueva Carrera</button>
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr>
              <th>Nombre</th>
              <th>Tipo</th>
              <th>Duración</th>
              <th>Creada</th>
              <th style="width:90px">Acciones</th>
            </tr></thead>
            <tbody id="carr-tbody">
              <tr><td colspan="5" class="loading">Cargando…</td></tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- ── LOCALIDADES ────────────────────────────────────────────────── -->
      <section id="sec-localidades" class="section">
        <div class="toolbar">
          <input type="text" id="loc-search" placeholder="🔍 Buscar localidad…">
          <div class="toolbar-right">
            <button class="btn btn-primary" id="btn-add-loc">＋ Nueva Localidad</button>
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr>
              <th>Nombre</th>
              <th style="width:90px">Acciones</th>
            </tr></thead>
            <tbody id="loc-tbody">
              <tr><td colspan="2" class="loading">Cargando…</td></tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- ── PLANIFICACIÓN ──────────────────────────────────────────────── -->
      <section id="sec-planificacion" class="section">
        <div class="toolbar">
          <input type="text" id="plan-search" placeholder="🔍 Buscar instituto o carrera…">
          <div class="toolbar-right">
            <button class="btn btn-primary" id="btn-add-plan">＋ Nueva fila</button>
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr>
              <th>Instituto</th>
              <th>Carrera</th>
              <th>Dependencia</th>
              <th>Localidad</th>
              <th>Cohortes</th>
              <th style="text-align:center">Egr. 2025</th>
              <th style="text-align:center">Ing. 2026</th>
              <th>Año/Div/Matrícula</th>
              <th style="width:80px">Acciones</th>
            </tr></thead>
            <tbody id="plan-tbody">
              <tr><td colspan="9" class="loading">Cargando…</td></tr>
            </tbody>
          </table>
        </div>
      </section>

    </div><!-- /content -->
  </div><!-- /main -->
</div><!-- /layout -->

<!-- ────────────────────────────────────────────────────────────────────────
     MODALES
──────────────────────────────────────────────────────────────────────── -->
<div class="overlay" id="overlay">

  <!-- Modal Instituto -->
  <div class="modal" id="modal-inst" style="display:none">
    <div class="modal-header">
      <h3 id="modal-inst-title">Instituto</h3>
      <button class="modal-close">✕</button>
    </div>
    <form id="form-inst">
      <div class="modal-body">
        <input type="hidden" id="inst-id">
        <div class="form-row cols2">
          <div class="form-group" style="grid-column:1/-1">
            <label>Nombre *</label>
            <input type="text" id="inst-nombre" required placeholder='Ej: ISFD "Alvear"'>
          </div>
        </div>
        <div class="form-row cols3">
          <div class="form-group">
            <label>Número</label>
            <input type="number" id="inst-numero" min="1" placeholder="1">
          </div>
          <div class="form-group">
            <label>CUE</label>
            <input type="text" id="inst-cue" placeholder="180176400">
          </div>
          <div class="form-group">
            <label>Modalidad</label>
            <input type="text" id="inst-modalidad" placeholder="M / MI">
          </div>
        </div>
        <div class="form-row cols2">
          <div class="form-group">
            <label>Población</label>
            <input type="number" id="inst-poblacion" min="0" placeholder="8722">
          </div>
          <div class="form-group">
            <label>Tipo de sede</label>
            <select id="inst-tipo-sede">
              <option value="Principal">Principal</option>
              <option value="Subsede">Subsede</option>
              <option value="Extensión Áulica">Extensión Áulica</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Instituto padre (si es subsede/extensión)</label>
            <select id="inst-parent"><option value="">— Sin institución padre —</option></select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary modal-close">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>

  <!-- Modal Carrera -->
  <div class="modal" id="modal-carr" style="display:none">
    <div class="modal-header">
      <h3 id="modal-carr-title">Carrera</h3>
      <button class="modal-close">✕</button>
    </div>
    <form id="form-carr">
      <div class="modal-body">
        <input type="hidden" id="carr-id">
        <div class="form-row">
          <div class="form-group">
            <label>Nombre de la carrera *</label>
            <input type="text" id="carr-nombre" required placeholder="Profesorado de Educación Primaria">
          </div>
        </div>
        <div class="form-row cols2">
          <div class="form-group">
            <label>Tipo</label>
            <select id="carr-tipo-sel">
              <option value="Profesorado">Profesorado</option>
              <option value="Tecnicatura">Tecnicatura</option>
              <option value="Licenciatura">Licenciatura</option>
              <option value="Otro">Otro</option>
            </select>
          </div>
          <div class="form-group">
            <label>Duración (años)</label>
            <input type="number" id="carr-dur" min="1" max="6" value="4">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary modal-close">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>

  <!-- Modal Localidad -->
  <div class="modal" id="modal-loc" style="display:none">
    <div class="modal-header">
      <h3 id="modal-loc-title">Localidad</h3>
      <button class="modal-close">✕</button>
    </div>
    <form id="form-loc">
      <div class="modal-body">
        <input type="hidden" id="loc-id">
        <div class="form-row">
          <div class="form-group">
            <label>Nombre *</label>
            <input type="text" id="loc-nombre" required placeholder="Ej: Corrientes Capital">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary modal-close">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>

  <!-- Modal Planificación -->
  <div class="modal" id="modal-plan" style="display:none;max-width:700px">
    <div class="modal-header">
      <h3 id="modal-plan-title">Planificación</h3>
      <button class="modal-close">✕</button>
    </div>
    <form id="form-plan">
      <div class="modal-body">
        <input type="hidden" id="plan-id">

        <div class="form-row cols2">
          <div class="form-group">
            <label>Instituto / Sede *</label>
            <select id="plan-inst"><option value="">— Seleccionar —</option></select>
          </div>
          <div class="form-group">
            <label>Carrera *</label>
            <select id="plan-carr"><option value="">— Seleccionar —</option></select>
          </div>
        </div>

        <div class="form-row cols2">
          <div class="form-group">
            <label>Dependencia (Instituto Sede)</label>
            <select id="plan-dep"><option value="">— Sin dependencia —</option></select>
          </div>
          <div class="form-group">
            <label>Localidad</label>
            <select id="plan-loc"><option value="">— Sin localidad —</option></select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Años cursados</label>
            <input type="text" id="plan-anios" placeholder="(1° Año, 2° Año, 3° Año, 4° Año)">
          </div>
        </div>

        <hr class="divider">
        <p class="text-sm fw6" style="margin-bottom:10px;color:var(--muted)">COHORTES</p>
        <div class="form-row cols3">
          <div class="form-group">
            <label>Año inicio</label>
            <input type="number" id="plan-coh-desde" min="1990" max="2030" placeholder="2013">
          </div>
          <div class="form-group">
            <label>Año fin</label>
            <input type="number" id="plan-coh-hasta" min="1990" max="2030" placeholder="2026">
          </div>
          <div class="form-group">
            <label>Cantidad</label>
            <input type="number" id="plan-coh-cant" min="1" placeholder="13">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Texto libre (cohortes)</label>
            <input type="text" id="plan-coh-texto" placeholder="Ej: 2013-2026 · 13 cohortes">
          </div>
        </div>

        <hr class="divider">
        <div class="form-row cols2">
          <div class="form-group">
            <label>Egresados 2025</label>
            <input type="text" id="plan-egr" placeholder="Número o —">
          </div>
          <div class="form-group">
            <label>Ingresantes 2026</label>
            <input type="text" id="plan-ing" placeholder="Número o —">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Propuestas</label>
            <textarea id="plan-prop" placeholder="Observaciones o propuestas…"></textarea>
          </div>
        </div>

        <hr class="divider">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
          <p class="text-sm fw6" style="color:var(--muted)">DIVISIONES Y MATRÍCULA 1° CUATRIMESTRE</p>
          <button type="button" class="btn btn-sm btn-secondary" id="btn-add-div">＋ Agregar división</button>
        </div>
        <div class="div-editor">
          <table>
            <thead><tr><th>Año</th><th>División</th><th>Matrícula</th><th></th></tr></thead>
            <tbody id="div-editor-body"></tbody>
          </table>
        </div>

      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary modal-close">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>

</div><!-- /overlay -->

<!-- Toast container -->
<div class="toast-container" id="toasts"></div>

<script src="/matriculas/app.js?v=<?= filemtime(__DIR__.'/app.js') ?>"></script>
</body>
</html>
