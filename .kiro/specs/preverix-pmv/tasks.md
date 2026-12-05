# Plan de implementación: preverix-pmv

Lista de tareas derivada de `design.md`. Es el insumo del Día 3 en adelante; **hoy no se ejecuta ninguna tarea**. Cada tarea indica los requisitos que atiende. El stack es el de `tech.md`; no se agregan frameworks.

- [ ] 1. Preparar el entorno y la estructura del proyecto
  - Crear las carpetas `app/`, `db/`, `ia/`, `mcp/`, `n8n/` y `pruebas/` según `structure.md`.
  - Crear `.env.example` con `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_LECTOR_USER`, `DB_LECTOR_PASS`, `GEMINI_API_KEY`, `GEMINI_MODELO`, `PRESUPUESTO_LLAMADAS` (sin valores reales).
  - Crear `app/config/conexion.php` con PDO, `utf8mb4` y lectura de `.env`.
  - _Requisitos: todos (base técnica)_

- [ ] 2. Crear el esquema de la base de evidencias en `db/schema.sql`
  - [ ] 2.1 Crear `organizacion` y `alias_organizacion` con `idioma ENUM('es','en')`
    - _Requisitos: R-09_
  - [ ] 2.2 Crear `cargo` con `titulo_original NOT NULL`, `idioma NOT NULL`, `titulo_traducido NULL`, familia y nivel, sin columnas de persona
    - _Requisitos: R-02, R-12 (INV-2, INV-3)_
  - [ ] 2.3 Crear `persona` con `codigo`, `nombre`, `es_simulada`, `fuente_publicacion_id` y los `CHECK` de `DEMO-`; sin columnas de correo ni teléfono
    - _Requisitos: R-07 (INV-8)_
  - [ ] 2.4 Crear `vinculo` con `cargo_id`, `fecha_inicio` y `fecha_fin` opcionales
    - _Requisitos: R-12 (INV-3)_
  - [ ] 2.5 Crear `fuente` con `fecha_consulta NOT NULL`, `fecha_dato NULL` y `CHECK` de orden de fechas
    - _Requisitos: R-06 (INV-4)_
  - [ ] 2.6 Crear `afirmacion` con `fuente_id NOT NULL` + FK, enumerados de 7 y 3 estados, `version`, `es_historico`, `reemplaza_a_id`
    - _Requisitos: R-01, R-11, R-13 (INV-1, INV-5, INV-6)_
  - [ ] 2.7 Crear los disparadores `trg_afirmacion_no_update` y `trg_afirmacion_no_delete`
    - _Requisitos: R-11 (INV-6)_
  - [ ] 2.8 Crear `expediente`, `celda_matriz`, `resultado_vacio`, `accion`, `hito` y `registro_rechazo`
    - _Requisitos: R-03, R-09, R-10, R-17, R-20, R-22_
  - [ ] 2.9 Crear el usuario `preverix_lector` con permiso `SELECT` únicamente
    - _Requisitos: R-19_

- [ ] 3. Cargar datos de prueba en `db/seed_demo.sql`
  - Organización Minera Las Bambas con alias en español e inglés y dominio oficial.
  - Expediente del caso con las tres decisiones del D0 y las nueve celdas de la matriz con su aplicabilidad y prioridad.
  - Personas simuladas `DEMO-001` a `DEMO-003` con nombres evidentemente ficticios; ningún dato de contacto.
  - Una fuente de prueba con instrucciones incrustadas para probar INV-7.
  - _Requisitos: R-07, R-08, R-09, R-10_

- [ ] 4. Implementar el servicio `ValidadorInvariantes.php`
  - [ ] 4.1 `validarFuenteDeAfirmacion()` con error `E_SIN_FUENTE` y escritura en `registro_rechazo`
    - _Requisitos: R-01_
  - [ ] 4.2 `validarFechasFuente()` y asignación de `vigencia_pendiente` cuando falte `fecha_dato`
    - _Requisitos: R-06_
  - [ ] 4.3 `validarEstados()` y cálculo de `corroborado_independiente` por dominio raíz
    - _Requisitos: R-04, R-05, R-13_
  - [ ] 4.4 `validarPersona()` con expresiones regulares para correo, teléfono y URL de redes sociales
    - _Requisitos: R-07_
  - [ ] 4.5 `corregirAfirmacion()` en una transacción (nueva versión + anterior a histórico)
    - _Requisitos: R-11_
  - [ ] 4.6 `validarLiteral()` y `filtrarFrasesProhibidas()`
    - _Requisitos: R-03, R-16, R-18_
  - [ ]* 4.7 Escribir pruebas de cada validación en `pruebas/`
    - _Requisitos: R-01, R-04, R-06, R-07, R-11_

- [ ] 5. Construir las pantallas núcleo (PHP + HTML/CSS/JS sin frameworks)
  - [ ] 5.1 P1 Ficha de expediente
    - _Requisitos: R-09, R-10_
  - [ ] 5.2 P2 Registro de fuentes
    - _Requisitos: R-06_
  - [ ] 5.3 P4 Directorio y mapa con etiquetas de estado y vigencia y estilo propio para «Sugerido por PREVERIX»
    - _Requisitos: R-02, R-12, R-13, R-14_
  - [ ] 5.4 P5 Detalle de afirmación con conflicto e historial de versiones
    - _Requisitos: R-04, R-05, R-11_
  - [ ] 5.5 P6 Personas y vínculos
    - _Requisitos: R-07, R-12_

- [ ] 6. Implementar el extractor con Gemini
  - [ ] 6.1 Escribir `ia/prompts/extractor.md` y `ia/esquemas/extractor_salida.json`
    - _Requisitos: R-08, R-15_
  - [ ] 6.2 Implementar `ClienteGemini.php` (cURL, `responseMimeType` JSON, `responseSchema`, presupuesto de llamadas)
    - _Requisitos: R-15_
  - [ ] 6.3 Construir la pantalla P3: enviar texto, revisar propuestas, aceptar o descartar
    - _Requisitos: R-15, R-16_
  - [ ]* 6.4 Probar con la fuente de inyección del seed
    - _Requisitos: R-08_

- [ ] 7. Implementar el servidor MCP de solo lectura en `mcp/server.py`
  - Herramientas `obtener_expediente`, `listar_cargos`, `listar_afirmaciones`, `listar_celdas_matriz`, `listar_fuentes` con el usuario `preverix_lector`.
  - _Requisitos: R-19_

- [ ] 8. Implementar el auditor
  - [ ] 8.1 Escribir `ia/prompts/auditor.md` y su esquema de salida
    - _Requisitos: R-17, R-18_
  - [ ] 8.2 Crear el flujo de n8n «auditor» (MCP → Gemini → validación → `POST /api/vacios.php`)
    - _Requisitos: R-17_
  - [ ] 8.3 Construir la pantalla P7 con la matriz 3×3, registro de resultados vacíos y lista de vacíos
    - _Requisitos: R-03, R-17, R-18_

- [ ] 9. Implementar el agente estratega
  - [ ] 9.1 Escribir `ia/prompts/estratega.md` y su esquema de salida
    - _Requisitos: R-19, R-20_
  - [ ] 9.2 Crear el flujo de n8n «plan R01» (MCP → Gemini → validación → `POST /api/acciones.php`)
    - _Requisitos: R-19, R-20_
  - [ ] 9.3 Calcular `confianza` en PHP a partir del estado de evidencia y excluir pasos sugeridos o en conflicto
    - _Requisitos: R-05, R-19, R-20_
  - [ ] 9.4 Construir la pantalla P8 con seguimiento de acciones y registro de hitos R00 y R01
    - _Requisitos: R-20, R-22_

- [ ] 10. Exportar el reporte
  - Pantalla P9: PDF (ficha, directorio, vacíos, plan) y JSON con afirmaciones, fuentes, estados y fechas; nota visible si es parcial.
  - _Requisitos: R-21_

- [ ] 11. Verificar los criterios de aceptación
  - Ejecutar los casos de `pruebas/` para R-01 a R-22 y registrar el resultado.
  - _Requisitos: todos_

Las subtareas marcadas con `*` son opcionales para el PMV.
