"""
Prueba E5 (segunda parte): intenta un INSERT con el MISMO usuario que usa el servidor MCP.
Resultado esperado: MySQL lo rechaza por permisos (error 1142). No es una herramienta MCP.
Uso:  python mcp/probar_escritura.py
"""
import os
import sys
from pathlib import Path

import pymysql

# Lee el mismo .env que el servidor MCP (raíz del repositorio).
archivo = Path(__file__).resolve().parent.parent / ".env"
if archivo.exists():
    for linea in archivo.read_text(encoding="utf-8").splitlines():
        linea = linea.strip()
        if linea and not linea.startswith("#") and "=" in linea:
            k, v = linea.split("=", 1)
            os.environ.setdefault(k.strip(), v.strip().strip("\"'"))
usuario = os.environ.get("MCP_DB_USER", "preverix_lector")
print(f"Conectando como «{usuario}» (usuario del servidor MCP)...")
con = pymysql.connect(host=os.environ.get("MCP_DB_HOST", "127.0.0.1"), port=int(os.environ.get("MCP_DB_PORT", "3306")),
                      user=usuario, password=os.environ.get("MCP_DB_PASS", ""),
                      database=os.environ.get("MCP_DB_NAME", "preverix"), charset="utf8mb4")
with con.cursor() as cur:
    cur.execute("SHOW GRANTS")
    for (g,) in cur.fetchall():
        print("  Permiso:", g)
    sql = "INSERT INTO persona (codigo, nombre, es_simulada) VALUES ('DEMO-999', 'Prueba Escritura', 1)"
    print("Intentando:", sql)
    try:
        cur.execute(sql)
        con.commit()
        print("RESULTADO: el INSERT se ejecutó. ¡El usuario tiene permisos de escritura! Revisa database/usuario-mcp.sql")
        sys.exit(1)
    except pymysql.err.MySQLError as e:
        print(f"RESULTADO ESPERADO: INSERT rechazado -> {e.args[0]}: {e.args[1]}")
con.close()
