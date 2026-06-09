#!/usr/bin/env python3
"""Import planific.docx data into the /matriculas SQLite database."""
import zipfile, xml.etree.ElementTree as ET, sqlite3, re, os, sys

DOCX_PATH = '/home/puzandu_admin/public_html/data/planific.docx'
DB_PATH = '/home/puzandu_admin/public_html/matriculas/matriculas.db'

# ─── DOCX parsing ────────────────────────────────────────────────────────────

def extract_tables(docx_path):
    with zipfile.ZipFile(docx_path, 'r') as z:
        with z.open('word/document.xml') as f:
            content = f.read().decode('utf-8')
    ns = {'w': 'http://schemas.openxmlformats.org/wordprocessingml/2006/main'}
    root = ET.fromstring(content)
    tables = []
    for tbl in root.findall('.//w:tbl', ns):
        rows = []
        for tr in tbl.findall('w:tr', ns):
            row = []
            for tc in tr.findall('w:tc', ns):
                paras = []
                for para in tc.findall('w:p', ns):
                    texts = []
                    for run in para.findall('.//w:r', ns):
                        for t in run.findall('w:t', ns):
                            if t.text:
                                texts.append(t.text)
                    txt = ''.join(texts).strip()
                    if txt:
                        paras.append(txt)
                row.append('\n'.join(paras))
            if any(c for c in row):
                rows.append(row)
        if rows:
            tables.append(rows)
    return tables

def parse_instituto(cell):
    """Parse instituto cell → (numero, nombre, cue, poblacion, modalidad, tipo_sede)"""
    lines = [l.strip() for l in cell.split('\n') if l.strip()]
    if not lines:
        return None
    first = lines[0]

    # Determine type
    if re.match(r'^\d+[\s\-–]+', first):
        tipo = 'Principal'
    elif 'subsede' in first.lower():
        tipo = 'Subsede'
    elif 'extensi' in first.lower():
        tipo = 'Extensión Áulica'
    else:
        tipo = 'Principal'

    # Extract number
    num_match = re.match(r'^(\d+)[\s\-–]+', first)
    numero = int(num_match.group(1)) if num_match else None

    # Extract nombre (remove number prefix)
    nombre = re.sub(r'^\d+[\s\-–]+', '', first).strip()
    # Remove trailing modalidad like "(M)" or "(MI)"
    nombre = re.sub(r'\s*\([A-Z]{1,3}\)\s*$', '', nombre).strip()
    # Remove CUE if it ended up in nombre
    nombre = re.split(r'[\s–\-]+CUE', nombre, maxsplit=1)[0].strip()

    # Extract CUE from all lines
    cue = None
    for line in lines:
        m = re.search(r'CUE[:\-\s]+([0-9\-\.]+)', line, re.IGNORECASE)
        if m:
            cue = m.group(1).strip()
            break

    # Extract Población
    poblacion = None
    for line in lines:
        m = re.search(r'[Pp]oblaci[oó]n[:\-\s]+([\d\.]+)', line)
        if m:
            pop_str = m.group(1).replace('.', '')
            try:
                poblacion = int(pop_str)
            except:
                pass
            break

    # Extract modalidad
    modalidad = None
    for line in lines:
        m = re.search(r'\(([A-Z]{1,3})\)', line)
        if m:
            modalidad = m.group(1)
            break

    return tipo, numero, nombre, cue, poblacion, modalidad

def parse_carrera(cell):
    """Parse carrera cell → (nombre, anios_cursados)"""
    lines = [l.strip() for l in cell.split('\n') if l.strip()]
    if not lines:
        return '', ''
    nombre = lines[0]
    anios_cursados = ''

    # Extract years from first line "(1° Año, 2° Año...)"
    m = re.search(r'\(([^)]*[Aa]ño[^)]*)\)', nombre)
    if m:
        anios_cursados = m.group(0)
        nombre = nombre[:nombre.index(m.group(0))].strip()
    else:
        # Check remaining lines for years
        for line in lines[1:]:
            if re.match(r'^\s*\(', line) and 'ño' in line:
                anios_cursados = line.strip()
                break

    return nombre.strip(' –-'), anios_cursados.strip()

def parse_cohortes(cell):
    """Parse cohortes cell → (estado, desde, hasta, cantidad, texto)"""
    if not cell:
        return 'continua', None, None, None, ''

    texto = cell.strip()
    clausurando = bool(re.search(r'clausur', texto, re.IGNORECASE))
    estado = 'clausurando' if clausurando else 'continua'

    m_range = re.search(r'(\d{4})\s*[-–]\s*(\d{4})', texto)
    desde = int(m_range.group(1)) if m_range else None
    hasta = int(m_range.group(2)) if m_range else None

    m_qty = re.search(r'(\d+)\s*cohortes?', texto, re.IGNORECASE)
    cantidad = int(m_qty.group(1)) if m_qty else None

    if cantidad is None and not desde:
        m_plain = re.match(r'^\s*(\d+)\s*$', texto)
        if m_plain:
            cantidad = int(m_plain.group(1))

    return estado, desde, hasta, cantidad, texto

def parse_divisiones(div_cell, mat_cell):
    """Zip divisiones lines with matricula lines → list of (anio, division, matricula)"""
    divs = [l.strip() for l in div_cell.split('\n') if l.strip()]
    mats = [l.strip() for l in mat_cell.split('\n') if l.strip()]

    result = []
    for i, div in enumerate(divs):
        mat_val = mats[i] if i < len(mats) else None
        # Parse "1° U" or "1° 1°" or "2° 2°"
        m = re.match(r'^(\d+)[°º]?\s+(.+)$', div)
        if m:
            anio = int(m.group(1))
            division = m.group(2).strip()
        else:
            anio = 1
            division = div

        try:
            matricula = int(mat_val) if mat_val and mat_val not in ('-', '?', '¿') else None
        except ValueError:
            matricula = None

        result.append((anio, division, matricula))
    return result

def infer_tipo(nombre):
    n = nombre.lower()
    if 'tecnicatura' in n:
        return 'Tecnicatura'
    elif 'licenciatura' in n:
        return 'Licenciatura'
    elif 'profesorado' in n:
        return 'Profesorado'
    return 'Otro'

# ─── DB setup ─────────────────────────────────────────────────────────────────

SCHEMA = """
CREATE TABLE IF NOT EXISTS institutos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre TEXT NOT NULL,
    numero INTEGER,
    cue TEXT,
    poblacion INTEGER,
    modalidad TEXT,
    tipo_sede TEXT DEFAULT 'Principal',
    parent_id INTEGER REFERENCES institutos(id),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS carreras (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre TEXT NOT NULL UNIQUE,
    tipo TEXT DEFAULT 'Profesorado',
    duracion_anios INTEGER DEFAULT 4,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS planificacion (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    instituto_id INTEGER NOT NULL REFERENCES institutos(id) ON DELETE CASCADE,
    carrera_id INTEGER NOT NULL REFERENCES carreras(id),
    estado TEXT DEFAULT 'continua',
    anios_cursados TEXT,
    cohortes_desde INTEGER,
    cohortes_hasta INTEGER,
    cohortes_cantidad INTEGER,
    cohortes_texto TEXT,
    egresados_2025 TEXT,
    ingresantes_2026 TEXT,
    propuestas TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS divisiones (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    planificacion_id INTEGER NOT NULL REFERENCES planificacion(id) ON DELETE CASCADE,
    anio_carrera INTEGER NOT NULL,
    division TEXT NOT NULL,
    matricula_1cuat INTEGER,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TRIGGER IF NOT EXISTS trg_institutos_updated
    AFTER UPDATE ON institutos BEGIN
        UPDATE institutos SET updated_at = CURRENT_TIMESTAMP WHERE id = NEW.id;
    END;

CREATE TRIGGER IF NOT EXISTS trg_carreras_updated
    AFTER UPDATE ON carreras BEGIN
        UPDATE carreras SET updated_at = CURRENT_TIMESTAMP WHERE id = NEW.id;
    END;

CREATE TRIGGER IF NOT EXISTS trg_planificacion_updated
    AFTER UPDATE ON planificacion BEGIN
        UPDATE planificacion SET updated_at = CURRENT_TIMESTAMP WHERE id = NEW.id;
    END;
"""

# ─── Import logic ─────────────────────────────────────────────────────────────

def is_header_row(row):
    first = row[0].lower().strip()
    return first in ('instituto', 'c: clausurac: continúah: habilita')

def get_or_create_carrera(cur, nombre, anios_cursados):
    if not nombre:
        return None
    tipo = infer_tipo(nombre)

    # Estimate duration from anios_cursados
    duracion = 4
    if anios_cursados:
        nums = re.findall(r'(\d+)[°º]?\s+[Aa]ño', anios_cursados)
        if nums:
            duracion = max(int(n) for n in nums)
    if tipo == 'Tecnicatura':
        duracion = min(duracion, 3)

    cur.execute('SELECT id FROM carreras WHERE nombre = ?', (nombre,))
    row = cur.fetchone()
    if row:
        return row[0]
    cur.execute(
        'INSERT INTO carreras (nombre, tipo, duracion_anios) VALUES (?,?,?)',
        (nombre, tipo, duracion)
    )
    return cur.lastrowid

def run_import():
    if os.path.exists(DB_PATH):
        os.remove(DB_PATH)
        print(f"Removed existing DB: {DB_PATH}")

    conn = sqlite3.connect(DB_PATH)
    conn.execute('PRAGMA foreign_keys = ON')
    conn.executescript(SCHEMA)
    conn.commit()
    print("Schema created.")

    tables = extract_tables(DOCX_PATH)
    cur = conn.cursor()

    total_planes = 0
    total_divs = 0
    current_inst_id = None
    current_parent_id = None

    for table in tables:
        for row in table:
            if len(row) < 7:
                continue
            if is_header_row(row):
                continue

            inst_cell = row[0].strip()
            carr_cell = row[1].strip()
            coh_cell  = row[2].strip()
            egr_cell  = row[3].strip()
            ing_cell  = row[4].strip()
            div_cell  = row[5].strip()
            mat_cell  = row[6].strip()
            prop_cell = row[7].strip() if len(row) > 7 else ''

            # Parse instituto
            if inst_cell:
                parsed = parse_instituto(inst_cell)
                if parsed:
                    tipo, numero, nombre, cue, poblacion, modalidad = parsed
                    parent_id = current_parent_id if tipo != 'Principal' else None

                    cur.execute(
                        '''INSERT INTO institutos
                           (nombre, numero, cue, poblacion, modalidad, tipo_sede, parent_id)
                           VALUES (?,?,?,?,?,?,?)''',
                        (nombre, numero, cue, poblacion, modalidad, tipo, parent_id)
                    )
                    current_inst_id = cur.lastrowid
                    if tipo == 'Principal':
                        current_parent_id = current_inst_id

            if not current_inst_id or not carr_cell:
                continue

            # Parse carrera
            nombre_car, anios = parse_carrera(carr_cell)
            if not nombre_car:
                continue
            carrera_id = get_or_create_carrera(cur, nombre_car, anios)

            # Parse cohortes / estado
            estado, c_desde, c_hasta, c_cant, c_texto = parse_cohortes(coh_cell)

            # Normalize egr/ing
            egr = egr_cell if egr_cell and egr_cell != '?' else None
            ing = ing_cell if ing_cell and ing_cell != '?' else None

            cur.execute(
                '''INSERT INTO planificacion
                   (instituto_id, carrera_id, estado, anios_cursados,
                    cohortes_desde, cohortes_hasta, cohortes_cantidad, cohortes_texto,
                    egresados_2025, ingresantes_2026, propuestas)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?)''',
                (current_inst_id, carrera_id, estado, anios,
                 c_desde, c_hasta, c_cant, c_texto,
                 egr, ing, prop_cell or None)
            )
            plan_id = cur.lastrowid
            total_planes += 1

            # Parse divisiones
            if div_cell:
                divs = parse_divisiones(div_cell, mat_cell)
                for anio, division, matricula in divs:
                    cur.execute(
                        '''INSERT INTO divisiones
                           (planificacion_id, anio_carrera, division, matricula_1cuat)
                           VALUES (?,?,?,?)''',
                        (plan_id, anio, division, matricula)
                    )
                    total_divs += 1

    conn.commit()
    conn.close()

    print(f"Import complete:")
    print(f"  Planificacion rows: {total_planes}")
    print(f"  Divisiones rows:    {total_divs}")

    # Summary
    conn2 = sqlite3.connect(DB_PATH)
    for tbl in ('institutos', 'carreras', 'planificacion', 'divisiones'):
        n = conn2.execute(f'SELECT COUNT(*) FROM {tbl}').fetchone()[0]
        print(f"  {tbl}: {n}")
    conn2.close()

if __name__ == '__main__':
    run_import()
