"""
PREVERIX · Servidor MCP de SOLO LECTURA (Documento 4, sección 5).

Expone la base de evidencias a los agentes con cuatro herramientas de consulta:
  - buscar_cargos(familia, nivel, solo_sin_titular)      (Día 4)
  - ver_afirmaciones(codigo)                             (Día 4; desde el Día 5 cada afirmación trae su código AF-n)
  - ver_vacios()                                         (Día 5: resultado del auditor de vacíos)
  - ver_expediente()                                     (Día 5: ficha del caso y acciones R01)
No existe ninguna herramienta de escritura. Se conecta con un usuario propio de MySQL que
solo tiene permiso SELECT (database/usuario-mcp.sql); nunca con root. Además, la sesión se
abre en modo READ ONLY como segunda barrera (ADR-002).

Credenciales: archivo .env de la raíz del repositorio (MCP_DB_*). Ver .env.example.
"""
from __future__ import annotations

import datetime as dt
import decimal
import os
from pathlib import Path

import pymysql
from mcp.server.fastmcp import FastMCP

RAIZ = Path(__file__).resolve().parent.parent
FAMILIAS = ("compras_bienes", "materiales_almacenes", "procura_proyectos", "otra")
NIVELES = ("gerencia", "jefatura", "profesional")


def cargar_env() -> None:
    """Lee .env sin dependencias externas; no sobrescribe variables ya definidas."""
    archivo = RAIZ / ".env"
    if not archivo.exists():
        return
    for linea in archivo.read_text(encoding="utf-8").splitlines():
        linea = linea.strip()
        if not linea or linea.startswith("#") or "=" not in linea:
            continue
        clave, valor = linea.split("=", 1)
        os.environ.setdefault(clave.strip(), valor.strip().strip("\"'"))


cargar_env()


def conectar() -> pymysql.connections.Connection:
    usuario = os.environ.get("MCP_DB_USER", "preverix_lector")
    if usuario == "root":
        raise RuntimeError("El servidor MCP no se conecta con root: usa el usuario de solo lectura (MCP_DB_USER).")
    con = pymysql.connect(
        host=os.environ.get("MCP_DB_HOST", "127.0.0.1"),
        port=int(os.environ.get("MCP_DB_PORT", "3306")),
        user=usuario,
        password=os.environ.get("MCP_DB_PASS", ""),
        database=os.environ.get("MCP_DB_NAME", "preverix"),
        charset="utf8mb4",
        cursorclass=pymysql.cursors.DictCursor,
        autocommit=True,
    )
    with con.cursor() as cur:
        cur.execute("SET SESSION TRANSACTION READ ONLY")
    return con


def consultar(sql: str, params: tuple = ()) -> list[dict]:
    con = conectar()
    try:
        with con.cursor() as cur:
            cur.execute(sql, params)
            filas = cur.fetchall()
    finally:
        con.close()
    return [{k: serializable(v) for k, v in f.items()} for f in filas]


def serializable(v):
    if isinstance(v, (dt.date, dt.datetime)):
        return v.isoformat()
    if isinstance(v, decimal.Decimal):
        return float(v)
    return v


mcp = FastMCP("preverix")


@mcp.tool()
def buscar_cargos(familia: str = "", nivel: str = "", solo_sin_titular: bool = False) -> dict:
    """Busca cargos del expediente PREVERIX (solo lectura).

    Args:
        familia: código de familia (compras_bienes, materiales_almacenes, procura_proyectos, otra)
                 o una palabra del título del cargo, por ejemplo "contratos". Vacío = todas.
        nivel: gerencia, jefatura o profesional. Vacío = todos.
        solo_sin_titular: true para devolver solo los cargos sin persona vinculada.

    Devuelve cada cargo con su título original, idioma, traducción, familia, nivel, sede,
    titulares y el estado de evidencia de su título.
    """
    sql = """
        SELECT c.id, c.codigo, c.titulo_original, c.idioma, c.titulo_traducido, c.familia, c.nivel, c.sede,
               c.es_simulado,
               (SELECT GROUP_CONCAT(CONCAT(p.codigo, ' · ', p.nombre) SEPARATOR ', ')
                  FROM vinculo v JOIN persona p ON p.id = v.persona_id WHERE v.cargo_id = c.id) AS titulares,
               (SELECT a.estado_evidencia FROM afirmacion a
                 WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id AND a.es_historico = 0
                 ORDER BY (a.atributo = 'titulo') DESC, a.id DESC LIMIT 1) AS estado_evidencia,
               (SELECT a.estado_vigencia FROM afirmacion a
                 WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id AND a.es_historico = 0
                 ORDER BY (a.atributo = 'titulo') DESC, a.id DESC LIMIT 1) AS estado_vigencia
          FROM cargo c WHERE 1 = 1"""
    params: list = []
    familia = (familia or "").strip()
    if familia:
        if familia.lower() in FAMILIAS:
            sql += " AND c.familia = %s"
            params.append(familia.lower())
        else:
            # Una palabra como "contratos" se busca en el título original y en la traducción.
            raiz = familia.lower().rstrip("s")[:8]
            sql += " AND (LOWER(c.titulo_original) LIKE %s OR LOWER(COALESCE(c.titulo_traducido, '')) LIKE %s)"
            params += [f"%{raiz}%", f"%{raiz}%"]
    nivel = (nivel or "").strip().lower()
    if nivel:
        if nivel not in NIVELES:
            return {"error": f"nivel inválido: use uno de {', '.join(NIVELES)}"}
        sql += " AND c.nivel = %s"
        params.append(nivel)
    if solo_sin_titular:
        sql += " AND NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.cargo_id = c.id)"
    filas = consultar(sql + " ORDER BY c.familia, c.nivel, c.codigo", tuple(params))
    for f in filas:
        f["titulares"] = f["titulares"] or "Sin titular registrado"
        f["estado_evidencia"] = f["estado_evidencia"] or "sin_afirmaciones"
        f["es_simulado"] = bool(f["es_simulado"])
        del f["id"]
    return {
        "filtros": {"familia": familia or None, "nivel": nivel or None, "solo_sin_titular": solo_sin_titular},
        "total": len(filas),
        "cargos": filas,
        "nota": "Un resultado vacío no demuestra que el cargo no exista (regla 3 de PREVERIX).",
    }


@mcp.tool()
def ver_afirmaciones(codigo: str, incluir_historico: bool = False) -> dict:
    """Devuelve las afirmaciones de un cargo o de una persona (solo lectura).

    Args:
        codigo: código del cargo (p. ej. DEMO-C11) o de la persona (p. ej. DEMO-009).
        incluir_historico: true para incluir versiones históricas.

    Cada afirmación trae atributo, valor, texto literal, traducción, estado de evidencia,
    vigencia, fuente (código, título y tipo), fecha del dato, fecha de consulta y fecha de registro.
    """
    codigo = (codigo or "").strip().upper()
    cargo = consultar("SELECT id, codigo, titulo_original, titulo_traducido FROM cargo WHERE codigo = %s", (codigo,))
    persona = [] if cargo else consultar("SELECT id, codigo, nombre FROM persona WHERE codigo = %s", (codigo,))
    if not cargo and not persona:
        return {"error": f"No existe un cargo ni una persona con el código {codigo}."}

    base = """
        SELECT a.id, a.sujeto_tipo, a.sujeto_texto, a.atributo, a.valor, a.texto_literal, a.idioma, a.traduccion_es,
               a.estado_evidencia, a.estado_vigencia, a.version, a.es_historico,
               f.codigo AS fuente_codigo, f.titulo_documento AS fuente_titulo, f.tipo_fuente,
               f.fecha_dato, f.fecha_consulta, a.creado_en AS fecha_registro
          FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id
         WHERE """
    if cargo:
        sujeto = {"tipo": "cargo", **{k: v for k, v in cargo[0].items() if k != "id"}}
        where = "a.sujeto_tipo = 'cargo' AND a.sujeto_id = %s"
        params = (cargo[0]["id"],)
    else:
        sujeto = {"tipo": "persona", **{k: v for k, v in persona[0].items() if k != "id"}}
        where = ("((a.sujeto_tipo = 'persona' AND a.sujeto_id = %s) OR (a.sujeto_tipo = 'vinculo' AND a.sujeto_id IN "
                 "(SELECT v.id FROM vinculo v WHERE v.persona_id = %s)))")
        params = (persona[0]["id"], persona[0]["id"])
    if not incluir_historico:
        where += " AND a.es_historico = 0"
    filas = consultar(base + where + " ORDER BY a.atributo, a.version DESC, a.id", params)
    for f in filas:
        f["es_historico"] = bool(f["es_historico"])
        f["codigo"] = f"AF-{f.pop('id')}"
    return {"sujeto": sujeto, "total": len(filas), "afirmaciones": filas}


# ---------------------------------------------------------------------------
# Día 5 · Auditor de vacíos (CÓDIGO, sin IA). Mismas reglas que app/lib/Auditor.php.
# ---------------------------------------------------------------------------
FRASE_CIERRE = "Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos"
ESTADOS_CELDA = {
    "no_aplica": "No aplica",
    "sin_evidencia": "Sin evidencia",
    "solo_sugerida": "Solo sugerida",
    "evidencia_parcial": "Evidencia parcial",
    "con_evidencia_cliente": "Con evidencia del cliente",
}
ESTADOS_VACIO = ("sin_evidencia", "solo_sugerida", "evidencia_parcial")


def estado_celda(aplica: bool, afs: list[dict]) -> str:
    if not aplica:
        return "no_aplica"
    if not afs:
        return "sin_evidencia"
    if any(a["estado_evidencia"] in ("confirmado_cliente", "corroborado_independiente")
           and a["estado_vigencia"] == "vigente_con_evidencia" for a in afs):
        return "con_evidencia_cliente"
    if all(a["estado_evidencia"] in ("sugerido_preverix", "pendiente_conflicto") for a in afs):
        return "solo_sugerida"
    return "evidencia_parcial"


@mcp.tool()
def ver_vacios() -> dict:
    """Resultado del auditor de vacíos (solo lectura, calculado en código sin IA).

    Recorre las 9 celdas familia × nivel de la matriz del D0 y devuelve, por celda, su estado
    (no aplica, sin evidencia, solo sugerida, evidencia parcial, con evidencia del cliente) y,
    por cada vacío, el motivo y una tarea correctiva con las consultas previstas en la matriz.
    Nunca declara cobertura total.
    """
    celdas = consultar("""
        SELECT id AS celda_id, familia, nivel, aplica, prioridad, consulta_es, consulta_en
          FROM celda_matriz WHERE expediente_id = 1
         ORDER BY FIELD(familia, 'compras_bienes', 'materiales_almacenes', 'procura_proyectos'),
                  FIELD(nivel, 'gerencia', 'jefatura', 'profesional')""")
    afs = consultar("""
        SELECT CONCAT('AF-', a.id) AS codigo, c.familia, c.nivel, a.estado_evidencia, a.estado_vigencia
          FROM afirmacion a
          JOIN cargo c ON (a.sujeto_tipo = 'cargo' AND c.id = a.sujeto_id)
                       OR (a.sujeto_tipo = 'vinculo' AND c.id = (SELECT v.cargo_id FROM vinculo v WHERE v.id = a.sujeto_id))
         WHERE a.es_historico = 0""")
    cargos = consultar("SELECT codigo, familia, nivel FROM cargo ORDER BY codigo")
    salida, vacios = [], []
    for c in celdas:
        propias = [a for a in afs if a["familia"] == c["familia"] and a["nivel"] == c["nivel"]]
        cods = [x["codigo"] for x in cargos if x["familia"] == c["familia"] and x["nivel"] == c["nivel"]]
        estado = estado_celda(bool(c["aplica"]), propias)
        nombre = f"{c['familia']} · {c['nivel']}"
        salida.append({"celda_id": c["celda_id"], "celda": nombre, "estado": estado,
                       "estado_texto": ESTADOS_CELDA[estado], "prioridad": c["prioridad"],
                       "cargos": cods, "afirmaciones": [a["codigo"] for a in propias]})
        if estado in ESTADOS_VACIO:
            citadas = ", ".join(a["codigo"] for a in propias)
            motivo = {
                "sin_evidencia": "Ninguna afirmación vigente apunta a un cargo de esta familia y este nivel. "
                                 "Un resultado vacío no demuestra que el cargo no exista.",
                "solo_sugerida": f"Todas las afirmaciones de la celda están en «Sugerido por PREVERIX» o "
                                 f"«Pendiente o en conflicto» ({citadas}); no cuentan como evidencia.",
                "evidencia_parcial": f"Hay afirmaciones de tercero o declaradas por el profesional ({citadas}), pero "
                                     f"ninguna confirmada por el cliente ni corroborada con vigencia «vigente con evidencia».",
            }[estado]
            sujetos = ", ".join(cods) or f"los cargos de {nombre}"
            tarea = {
                "sin_evidencia": f"Buscar en las fuentes oficiales del cliente un cargo o área de {nombre} y registrarlo con su fuente y fecha de consulta.",
                "solo_sugerida": f"Verificar {sujetos} en una fuente oficial del cliente antes de usarlos en el plan.",
                "evidencia_parcial": f"Confirmar con una fuente oficial del cliente lo que hoy solo declara el profesional o reporta un tercero sobre {sujetos}.",
            }[estado]
            consultas = [q for q in (c["consulta_es"], c["consulta_en"]) if q]
            if consultas:
                tarea += " Consultas previstas en la matriz del D0: " + " / ".join(f"«{q}»" for q in consultas) + "."
            vacios.append({"celda_id": c["celda_id"], "celda": nombre, "estado": estado,
                           "motivo": motivo, "tarea_correctiva": tarea})
    hoy = dt.date.today().isoformat()
    return {
        "fecha": hoy,
        "total_celdas": len(salida),
        "total_vacios": len(vacios),
        "declaracion_cobertura": (f"Cobertura parcial de la matriz planificada al {hoy}: {len(vacios)} celda(s) con vacío. "
                                  "Esta auditoría no es exhaustiva.") if vacios else FRASE_CIERRE,
        "celdas": salida,
        "vacios": vacios,
    }


@mcp.tool()
def ver_expediente() -> dict:
    """Ficha del caso (solo lectura): cliente, oferta, ruta, objetivo, canales oficiales
    registrados (con su código AF-n) y las seis acciones R01 con su estado."""
    exp = consultar("""
        SELECT e.id, o.razon_social AS cliente, o.dominio_oficial, e.pais, e.oferta, e.ruta, e.objetivo
          FROM expediente e JOIN organizacion o ON o.id = e.organizacion_id ORDER BY e.id LIMIT 1""")
    if not exp:
        return {"error": "No hay expediente registrado."}
    canales = consultar("""
        SELECT CONCAT('AF-', a.id) AS codigo, a.valor AS canal, a.estado_evidencia, a.estado_vigencia,
               f.codigo AS fuente_codigo, f.url AS fuente_url, f.es_simulada AS fuente_simulada
          FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id
         WHERE a.atributo LIKE 'canal%%' AND a.es_historico = 0 ORDER BY a.id""")
    plan = consultar("SELECT id FROM plan_r01 WHERE estado = 'aceptado' ORDER BY id DESC LIMIT 1")
    filtro = "a.plan_id = %s" if plan else "a.plan_id IS NULL"
    acciones = consultar(f"""
        SELECT a.paso, a.hito, a.descripcion, a.canal, c.codigo AS cargo_codigo, a.estado
          FROM accion a LEFT JOIN cargo c ON c.id = a.cargo_id
         WHERE a.expediente_id = %s AND {filtro} ORDER BY a.paso""",
                         (exp[0]["id"], plan[0]["id"]) if plan else (exp[0]["id"],))
    for c in canales:
        c["fuente_simulada"] = bool(c["fuente_simulada"])
    return {
        "expediente": exp[0],
        "hitos_r01": ["Registro", "Categoría", "Interlocutor", "Presentación", "Evaluación", "Solicitud de cotización"],
        "canales_oficiales": canales,
        "acciones_r01": acciones,
        "nota": "No existe ninguna solicitud de cotización registrada salvo que una acción esté «completado» con su fuente.",
    }


if __name__ == "__main__":
    mcp.run()  # transporte stdio: lo inicia Visual Studio Code
