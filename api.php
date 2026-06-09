<?php
require_once __DIR__ . '/config.php';
requireAuth();

$method = $_SERVER['REQUEST_METHOD'];
$r      = $_GET['r'] ?? '';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$db     = getDB();

// ─── STATS ───────────────────────────────────────────────────────────────────
if ($r === 'stats') {
    $stats = [
        'institutos'    => $db->query('SELECT COUNT(*) FROM institutos WHERE tipo_sede="Principal"')->fetchColumn(),
        'sedes'         => $db->query('SELECT COUNT(*) FROM institutos WHERE tipo_sede!="Principal"')->fetchColumn(),
        'carreras'      => $db->query('SELECT COUNT(*) FROM carreras')->fetchColumn(),
        'planificacion' => $db->query('SELECT COUNT(*) FROM planificacion')->fetchColumn(),
        'matricula_total' => $db->query('SELECT COALESCE(SUM(matricula_1cuat),0) FROM divisiones')->fetchColumn(),
        'egresados_2025'  => $db->query('SELECT COALESCE(SUM(CAST(egresados_2025 AS INTEGER)),0) FROM planificacion WHERE egresados_2025 GLOB "[0-9]*"')->fetchColumn(),
        'ingresantes_2026'=> $db->query('SELECT COALESCE(SUM(CAST(ingresantes_2026 AS INTEGER)),0) FROM planificacion WHERE ingresantes_2026 GLOB "[0-9]*"')->fetchColumn(),
        'localidades'   => $db->query('SELECT COUNT(*) FROM localidades')->fetchColumn(),
    ];
    json_out($stats);
}

// ─── INSTITUTOS ───────────────────────────────────────────────────────────────
if ($r === 'institutos') {
    if ($method === 'GET') {
        if ($id) {
            $st = $db->prepare('SELECT * FROM institutos WHERE id=?');
            $st->execute([$id]);
            $row = $st->fetch();
            if (!$row) json_err('No encontrado', 404);
            json_out($row);
        }
        $tipo = $_GET['tipo'] ?? null;
        $search = $_GET['q'] ?? null;
        $sql = 'SELECT i.*, p.nombre as parent_nombre FROM institutos i LEFT JOIN institutos p ON p.id=i.parent_id WHERE 1=1';
        $params = [];
        if ($tipo) { $sql .= ' AND i.tipo_sede=?'; $params[] = $tipo; }
        if ($search) { $sql .= ' AND i.nombre LIKE ?'; $params[] = "%$search%"; }
        $sql .= ' ORDER BY i.numero NULLS LAST, i.nombre';
        $st = $db->prepare($sql);
        $st->execute($params);
        json_out($st->fetchAll());
    }
    if ($method === 'POST') {
        $d = get_body();
        $st = $db->prepare(
            'INSERT INTO institutos (nombre,numero,cue,poblacion,modalidad,tipo_sede,parent_id)
             VALUES (?,?,?,?,?,?,?)'
        );
        $st->execute([
            trim($d['nombre'] ?? ''),
            $d['numero'] ?: null,
            trim($d['cue'] ?? '') ?: null,
            $d['poblacion'] ?: null,
            trim($d['modalidad'] ?? '') ?: null,
            $d['tipo_sede'] ?? 'Principal',
            $d['parent_id'] ?: null,
        ]);
        json_out(['id' => $db->lastInsertId()], 201);
    }
    if ($method === 'PUT' && $id) {
        $d = get_body();
        $st = $db->prepare(
            'UPDATE institutos SET nombre=?,numero=?,cue=?,poblacion=?,modalidad=?,tipo_sede=?,parent_id=?
             WHERE id=?'
        );
        $st->execute([
            trim($d['nombre'] ?? ''),
            $d['numero'] ?: null,
            trim($d['cue'] ?? '') ?: null,
            $d['poblacion'] ?: null,
            trim($d['modalidad'] ?? '') ?: null,
            $d['tipo_sede'] ?? 'Principal',
            $d['parent_id'] ?: null,
            $id,
        ]);
        json_out(['ok' => true]);
    }
    if ($method === 'DELETE' && $id) {
        $db->prepare('DELETE FROM institutos WHERE id=?')->execute([$id]);
        json_out(['ok' => true]);
    }
}

// ─── CARRERAS ─────────────────────────────────────────────────────────────────
if ($r === 'carreras') {
    if ($method === 'GET') {
        if ($id) {
            $st = $db->prepare('SELECT * FROM carreras WHERE id=?');
            $st->execute([$id]);
            json_out($st->fetch() ?: json_err('No encontrado', 404));
        }
        $sql = 'SELECT * FROM carreras';
        $params = [];
        if (!empty($_GET['q'])) { $sql .= ' WHERE nombre LIKE ?'; $params[] = '%'.$_GET['q'].'%'; }
        $sql .= ' ORDER BY tipo, nombre';
        $st = $db->prepare($sql);
        $st->execute($params);
        json_out($st->fetchAll());
    }
    if ($method === 'POST') {
        $d = get_body();
        $st = $db->prepare('INSERT INTO carreras (nombre,tipo,duracion_anios) VALUES (?,?,?)');
        $st->execute([
            trim($d['nombre'] ?? ''),
            $d['tipo'] ?? 'Profesorado',
            (int)($d['duracion_anios'] ?? 4),
        ]);
        json_out(['id' => $db->lastInsertId()], 201);
    }
    if ($method === 'PUT' && $id) {
        $d = get_body();
        $st = $db->prepare('UPDATE carreras SET nombre=?,tipo=?,duracion_anios=? WHERE id=?');
        $st->execute([
            trim($d['nombre'] ?? ''),
            $d['tipo'] ?? 'Profesorado',
            (int)($d['duracion_anios'] ?? 4),
            $id,
        ]);
        json_out(['ok' => true]);
    }
    if ($method === 'DELETE' && $id) {
        $db->prepare('DELETE FROM carreras WHERE id=?')->execute([$id]);
        json_out(['ok' => true]);
    }
}

// ─── LOCALIDADES ──────────────────────────────────────────────────────────────
if ($r === 'localidades') {
    if ($method === 'GET') {
        if ($id) {
            $st = $db->prepare('SELECT * FROM localidades WHERE id=?');
            $st->execute([$id]);
            $row = $st->fetch();
            if (!$row) json_err('No encontrado', 404);
            json_out($row);
        }
        $sql = 'SELECT * FROM localidades';
        $params = [];
        if (!empty($_GET['q'])) { $sql .= ' WHERE nombre LIKE ?'; $params[] = '%'.$_GET['q'].'%'; }
        $sql .= ' ORDER BY nombre';
        $st = $db->prepare($sql);
        $st->execute($params);
        json_out($st->fetchAll());
    }
    if ($method === 'POST') {
        $d = get_body();
        $nombre = trim($d['nombre'] ?? '');
        if (!$nombre) json_err('El nombre es requerido', 422);
        $st = $db->prepare('INSERT INTO localidades (nombre) VALUES (?)');
        $st->execute([$nombre]);
        json_out(['id' => $db->lastInsertId()], 201);
    }
    if ($method === 'PUT' && $id) {
        $d = get_body();
        $nombre = trim($d['nombre'] ?? '');
        if (!$nombre) json_err('El nombre es requerido', 422);
        $st = $db->prepare('UPDATE localidades SET nombre=? WHERE id=?');
        $st->execute([$nombre, $id]);
        json_out(['ok' => true]);
    }
    if ($method === 'DELETE' && $id) {
        $db->prepare('DELETE FROM localidades WHERE id=?')->execute([$id]);
        json_out(['ok' => true]);
    }
}

// ─── PLANIFICACIÓN ────────────────────────────────────────────────────────────
if ($r === 'planificacion') {
    if ($method === 'GET') {
        if ($id) {
            $st = $db->prepare(
                'SELECT p.*, i.nombre as instituto_nombre, i.tipo_sede,
                        c.nombre as carrera_nombre, c.tipo as carrera_tipo
                 FROM planificacion p
                 JOIN institutos i ON i.id=p.instituto_id
                 JOIN carreras c ON c.id=p.carrera_id
                 WHERE p.id=?'
            );
            $st->execute([$id]);
            $row = $st->fetch();
            if (!$row) json_err('No encontrado', 404);
            $stD = $db->prepare('SELECT * FROM divisiones WHERE planificacion_id=? ORDER BY anio_carrera,division');
            $stD->execute([$id]);
            $row['divisiones'] = $stD->fetchAll();
            json_out($row);
        }

        $sql = 'SELECT p.id, p.anios_cursados, p.cohortes_texto, p.cohortes_cantidad,
                       p.egresados_2025, p.ingresantes_2026, p.propuestas,
                       p.dependencia_id, p.localidad_id,
                       i.nombre as instituto_nombre, i.tipo_sede, i.numero as instituto_numero,
                       c.nombre as carrera_nombre, c.tipo as carrera_tipo,
                       dep.nombre as dependencia_nombre,
                       loc.nombre as localidad_nombre
                FROM planificacion p
                JOIN institutos i ON i.id=p.instituto_id
                JOIN carreras c ON c.id=p.carrera_id
                LEFT JOIN institutos dep ON dep.id=p.dependencia_id
                LEFT JOIN localidades loc ON loc.id=p.localidad_id
                WHERE 1=1';
        $params = [];
        if (!empty($_GET['instituto_id'])) {
            $sql .= ' AND p.instituto_id=?'; $params[] = (int)$_GET['instituto_id'];
        }
        if (!empty($_GET['carrera_id'])) {
            $sql .= ' AND p.carrera_id=?'; $params[] = (int)$_GET['carrera_id'];
        }
        if (!empty($_GET['q'])) {
            $sql .= ' AND (i.nombre LIKE ? OR c.nombre LIKE ?)';
            $params[] = '%'.$_GET['q'].'%';
            $params[] = '%'.$_GET['q'].'%';
        }
        $sql .= ' ORDER BY i.numero NULLS LAST, i.nombre, c.nombre';
        $st = $db->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();

        foreach ($rows as &$row) {
            $stD = $db->prepare(
                'SELECT COUNT(*) as cnt, COALESCE(SUM(matricula_1cuat),0) as total FROM divisiones WHERE planificacion_id=?'
            );
            $stD->execute([$row['id']]);
            $d = $stD->fetch();
            $row['divisiones_cnt'] = $d['cnt'];
            $row['matricula_total'] = $d['total'];
        }
        json_out($rows);
    }

    if ($method === 'POST') {
        $d = get_body();
        $db->beginTransaction();
        $st = $db->prepare(
            'INSERT INTO planificacion
             (instituto_id,carrera_id,dependencia_id,localidad_id,anios_cursados,
              cohortes_desde,cohortes_hasta,cohortes_cantidad,cohortes_texto,
              egresados_2025,ingresantes_2026,propuestas)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $st->execute([
            (int)$d['instituto_id'],
            (int)$d['carrera_id'],
            $d['dependencia_id'] ?: null,
            $d['localidad_id'] ?: null,
            trim($d['anios_cursados'] ?? '') ?: null,
            $d['cohortes_desde'] ?: null,
            $d['cohortes_hasta'] ?: null,
            $d['cohortes_cantidad'] ?: null,
            trim($d['cohortes_texto'] ?? '') ?: null,
            trim($d['egresados_2025'] ?? '') ?: null,
            trim($d['ingresantes_2026'] ?? '') ?: null,
            trim($d['propuestas'] ?? '') ?: null,
        ]);
        $plan_id = $db->lastInsertId();
        save_divisiones($db, $plan_id, $d['divisiones'] ?? []);
        $db->commit();
        json_out(['id' => $plan_id], 201);
    }

    if ($method === 'PUT' && $id) {
        $d = get_body();
        $db->beginTransaction();
        $st = $db->prepare(
            'UPDATE planificacion SET
             instituto_id=?,carrera_id=?,dependencia_id=?,localidad_id=?,anios_cursados=?,
             cohortes_desde=?,cohortes_hasta=?,cohortes_cantidad=?,cohortes_texto=?,
             egresados_2025=?,ingresantes_2026=?,propuestas=?
             WHERE id=?'
        );
        $st->execute([
            (int)$d['instituto_id'],
            (int)$d['carrera_id'],
            $d['dependencia_id'] ?: null,
            $d['localidad_id'] ?: null,
            trim($d['anios_cursados'] ?? '') ?: null,
            $d['cohortes_desde'] ?: null,
            $d['cohortes_hasta'] ?: null,
            $d['cohortes_cantidad'] ?: null,
            trim($d['cohortes_texto'] ?? '') ?: null,
            trim($d['egresados_2025'] ?? '') ?: null,
            trim($d['ingresantes_2026'] ?? '') ?: null,
            trim($d['propuestas'] ?? '') ?: null,
            $id,
        ]);
        $db->prepare('DELETE FROM divisiones WHERE planificacion_id=?')->execute([$id]);
        save_divisiones($db, $id, $d['divisiones'] ?? []);
        $db->commit();
        json_out(['ok' => true]);
    }

    if ($method === 'DELETE' && $id) {
        $db->prepare('DELETE FROM planificacion WHERE id=?')->execute([$id]);
        json_out(['ok' => true]);
    }
}

// ─── DIVISIONES ───────────────────────────────────────────────────────────────
if ($r === 'divisiones') {
    if ($method === 'GET' && !empty($_GET['planificacion_id'])) {
        $st = $db->prepare('SELECT * FROM divisiones WHERE planificacion_id=? ORDER BY anio_carrera,division');
        $st->execute([(int)$_GET['planificacion_id']]);
        json_out($st->fetchAll());
    }
    if ($method === 'POST') {
        $d = get_body();
        $st = $db->prepare('INSERT INTO divisiones (planificacion_id,anio_carrera,division,matricula_1cuat) VALUES (?,?,?,?)');
        $st->execute([(int)$d['planificacion_id'], (int)$d['anio_carrera'], $d['division'], $d['matricula_1cuat'] ?: null]);
        json_out(['id' => $db->lastInsertId()], 201);
    }
    if ($method === 'PUT' && $id) {
        $d = get_body();
        $st = $db->prepare('UPDATE divisiones SET anio_carrera=?,division=?,matricula_1cuat=? WHERE id=?');
        $st->execute([(int)$d['anio_carrera'], $d['division'], $d['matricula_1cuat'] ?: null, $id]);
        json_out(['ok' => true]);
    }
    if ($method === 'DELETE' && $id) {
        $db->prepare('DELETE FROM divisiones WHERE id=?')->execute([$id]);
        json_out(['ok' => true]);
    }
}

json_err('Recurso no encontrado', 404);

// ─── Helpers ─────────────────────────────────────────────────────────────────
function save_divisiones(PDO $db, int $plan_id, array $divs): void {
    $st = $db->prepare('INSERT INTO divisiones (planificacion_id,anio_carrera,division,matricula_1cuat) VALUES (?,?,?,?)');
    foreach ($divs as $dv) {
        if (empty($dv['anio_carrera']) || empty($dv['division'])) continue;
        $st->execute([$plan_id, (int)$dv['anio_carrera'], $dv['division'], $dv['matricula_1cuat'] ?: null]);
    }
}
