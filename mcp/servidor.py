"""
PREVERIX · Servidor MCP de SOLO LECTURA (Documento 4, sección 5).

Expone la base de evidencias a los agentes (Día 5) con dos herramientas de consulta:
  - buscar_cargos(familia, nivel, solo_sin_titular)
  - ver_afirmaciones(codigo)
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
    return {"sujeto": sujeto, "total": len(filas), "afirmaciones": filas}


if __name__ == "__main__":
    mcp.run()  # transporte stdio: lo inicia Visual Studio Code
