# Current State

Status: Draft
Date updated: 2026-05-28

## Purpose

Track what exists, what is in progress, and what still needs work.

## Repository

- Repository: `https://github.com/JotaNota/Spanishnova_web.git`
- Local scope: custom WordPress theme
- Theme name: `SpanishNova`
- Theme text domain: `spanishnova`
- Documentation: active under `docs/`
- Agent contract: active in `AGENTS.md`
- Git workflow: branch and PR based

## Implemented

### LocalWP content upload

- `upload_posts.py --local-batch --slugs ...` supports selected drafts on Windows LocalWP without REST application passwords. Existing REST modes remain available. Windows runtime integration has not yet been tested on the user's site.


### Theme foundation

- Theme setup file exists: `inc/setup.php`
- Asset enqueue file exists: `inc/enqueue.php`
- CPT registration exists: `inc/cpt.php`
- Taxonomy registration exists: `inc/taxonomies.php`
- Main templates exist:
  - `front-page.php`
  - `archive.php`
  - `single.php`
  - `search.php`
  - `taxonomy-level_tax.php`
  - `taxonomy-topic_tax.php`

### Content types

Registered CPTs:

- `grammar`
- `vocabulary`
- `readings`
- `conversations`
- `practice`
- `resources`

Each CPT has archive and single template files.

### Taxonomies

Official custom taxonomies:

- `level_tax`
- `grammar_tax`
- `topic_tax`

Native WordPress tags:

- `post_tag`

Important:

`post_tag` means regular WordPress tags. Do not register a custom taxonomy named `post_tag`.

Deprecated taxonomy names that must not be used:

- `level`
- `topic`
- `vocabulary_tax`
- `reading_tax`

### Documentation

Core docs exist:

- `docs/README.md`
- `docs/project-charter.md`
- `docs/requirements.md`
- `docs/phases.md`
- `docs/architecture.md`
- `docs/agents.md`
- `docs/guidance-schema.md`
- `docs/backlog.md`
- `docs/roadmap.md`
- `docs/current-state.md`

### Agent system

Development agent prompts exist under `docs/agent-system/agents/`.

Content draft agents exist under `docs/content-system/agents/`.

### Content system

Lightweight Markdown content templates exist for:

- Grammar
- Vocabulary
- Reading
- Conversation

Original HTML templates are preserved as reference files under `docs/content-system/templates/reference-html/`.

Roadmaps exist for:

- Grammar
- Vocabulary
- Reading
- Conversation

The content pilot queue exists at `docs/content-system/roadmaps/content-pilot.md`.

The content production log exists at `docs/content-system/content-log.md`.

## In progress

- Editorial system alignment
- Current state inventory

## Not started

- GitHub Issues backlog population
- GitHub branch protection for `main`
- Analytics setup documentation
- Newsletter/signup integration documentation
- Internal linking rules
- SEO metadata rules
- Publishing cadence
- Launch checklist execution

## Known gaps

- Active WordPress plugins are not documented.
- Active theme state is not confirmed with WP-CLI.
- Live database content inventory is not directly accessible here; see the LocalWP export reconciliation below.
- The six curricular CPTs are inventoried in the supplied LocalWP snapshot below; general page count is not documented.
- Production hosting and deployment process are `TBD`.
- Monetization model is `TBD`.
- Active WordPress validation is pending because WP-CLI availability depends on the local environment.

## Next validation

- Confirm active theme with WordPress.
- Confirm active plugins.
- Populate GitHub Issues as user stories.
- Link issues from `docs/backlog.md`.
- Confirm official taxonomies in wp-admin or WP-CLI.
- Update this file after each completed issue.

## Source of truth

Use this file for current project state.

Use `docs/content/content_clasification.md` as the source of truth for the content model.

## A2 content batch

- 13 new lesson sources and generated HTML; eight recorded vocabulary drafts reused.
- LocalWP import and explicit publication: `scripts/import_beginner_lessons.py`. The supplied 2026-12-23 LocalWP export records all 13 IDs 8836–8848 as publish; direct local runtime access was not available. The podcast is a transcript, with audio pending.

## Plan SpanishNova — etapa 2 (2026-12-23)

- **COMPLETADA — conciliación documental de IDs/estados de LocalWP.** Base: `dde2556e0ea95b8b291d5d5bc86fbd238b028a29` (conserva el commit `991f0042c77ba9e8ccd67b716512a50dcc04fb89` y su conciliación previa; no se modificó ningún `source_pk`).
- Evidencia del usuario: exportación de Site Shell adjunta `Texto pegado(20261223-150559).txt` (263 IDs únicos: 177 publish, 78 draft, 8 trash). La segunda exportación `Texto pegado(20261223-152109).txt` incluye títulos (254 IDs únicos: 194 publish, 60 draft); 17 IDs pasaron de draft a publish, sin cambios CPT/slug entre IDs comunes. Se usó la segunda como estado más reciente; omite los ocho trash y el recurso ID 43, cuyo estado posterior no se infiere. No hubo acceso directo a LocalWP ni verificación de producción.
- 257 lecciones conciliadas por CPT + slug exactos (Podcast y Conversation → conversations). 116 coincidencias únicas, las 116 con estado publish: A1 46, A2 40, B1 18, B2 8, C1 4, C2 0. Las otras 141 no tienen coincidencia exacta en la exportación más reciente; esto no prueba inexistencia con otro slug. Conservar para etapas posteriores sin crear duplicados. En la ruta: `Existe` cuando el PK se vincula sin conflicto; `Existe (por vincular)` si falta relación inequívoca. Resultado de Estado: 71 Existe, 45 Existe (por vincular), 85 Por verificar, 56 Por crear. Se mantienen los estados editoriales de las 141 sin coincidencia.
- ID/slug/estado WP conciliados en 91 referencias de roadmap (71 filas modificadas; grammar 49, vocabulary 9, conversation 5, practice 8). `Classroom objects`: PK 021, ID 6657 confirmado por el mismo ID y título; wp_slug corregido a `utiles-escolares-school-supplies`, publish. Los cuatro PK ambiguos anteriores permanecen vacíos; sus IDs exactos se distinguen en los roadmaps sin asignar nuevos PK.
- 25 coincidencias WP (todas publish, CPT y slug exacto en route-inventory.csv) cuyo vínculo al roadmap no se pudo confirmar sin alterar/reinterpretar PK. Pares route_item=wp_post_id: route-605=8801, route-606=8032, route-004=8625, route-007=8027, route-002=8621, route-003=8623, route-013=8659, route-018=8661, route-037=7340, route-097=8703, route-049=8714, route-066=7348, route-068=8711, route-075=7472, route-183=8475, route-110=8309, route-284=8278, route-107=7499, route-119=8231, route-121=7641, route-126=8327, route-128=8342, route-188=6526, route-154=8453, route-156=8468.
- Discrepancias pendientes de vinculación, no de existencia WP: route-066 / PK 23 → 7348 (roadmap PK 30 tiene ese ID y slug diferente); route-075 / PK 29 → 7472 (roadmap PK 78 tiene ese ID y slug diferente). No cambiar esos PK ni duplicar IDs. route-203: mismo slug `preterito-perfecto-reflexivos` en **practice** ID 6358 draft, no en grammar; no se vincula.
- Archivos: `docs/content-system/route-plan/route-inventory.csv`, `docs/content-system/roadmaps/{grammar,vocabulary,conversation,practice}-roadmap.csv`, este registro. Verificación estructural: mismo esquema, orden, identificadores, títulos, CPT y slugs curriculares; cambios limitados al Estado de 80 lecciones y columnas WP en los roadmaps. No se hicieron cambios en WordPress.
- **Siguiente ejecución: etapa 3, Desarrollador**, desbloquear contenidos existentes por nivel/lote; usar IDs exactos del inventario y no asumir que los 141 sin match deben crearse. No ejecutada en esta etapa.

## Plan SpanishNova — etapa 3, lote 1 (2026-12-23)

- Se verificaron ocho relaciones Grammar por CPT, slug, ID de publicación y PK único, sin duplicar IDs ni alterar los slugs: route-026=85/7933, route-063=82/6995, route-072=79/7932, route-085=16/6015, route-109=36/7361, route-102=34/7359, route-199=47/7387, route-200=48/7388. Se enlazaron en `route-inventory.csv` y se cambió el estado a `Existe`.
- Resultado: 107/257 filas de lección con `source_pk`; 79 Existe, 37 Existe (por vincular), 85 Por verificar, 56 Por crear. Las 116 coincidencias WP publicadas permanecen intactas. De las ocho vinculadas, cinco tienen JSON/Markdown/HTML en el repo; tres no tienen los artefactos en sus slugs base/WP (PK 82, 79 y 16); no se regenera nada sin reconciliar contenido existente.
- Etapa 3 sigue abierta: cuatro PK ambiguos, dos conflictos de IDs ya documentados en etapa 2, 23 coincidencias WP sin fila de roadmap y demás referencias sin PK (incluidas Practice, que no tiene un PK numérico). Los 141 slugs sin match exacto no se consideran faltantes confirmados. No se realizaron cambios en WordPress ni se inició etapa 4.

## Plan SpanishNova — etapa 3, lote 2 (2026-12-23)

- Ocho relaciones Practice publicadas según el segundo CSV LocalWP aportado, con coincidencia única de título, nivel (ruta/roadmap), CPT, slug e ID: route-354=demonstratives-possessives/8822, route-401=a2-practice-describe-what-bothers-you/8838, route-283=poder-infinitivo-peticiones/8839, route-411=a2-practice-recount-an-unexpected-event/8840, route-415=a2-practice-describe-a-past-routine/8841, route-108=que-estabas-haciendo/8842, route-120=choosing-describing-products/8843, route-105=solve-everyday-situation-conditions/8844. El README define `source_pk` como clave del roadmap por CPT; Practice usa `slug` como clave, no un PK numérico. Se registró esa clave existente y `Existe`; no se introdujeron identificadores ni se cambiaron títulos, slugs, niveles o secuencia.
- Archivos: `docs/content-system/route-plan/route-inventory.csv` y este registro. Verificación: ocho filas modificadas solo en `source_pk` y `Estado`, sin claves/IDs duplicados en el lote; 257 lecciones, 115 con `source_pk`, 87 Existe, 29 Existe (por vincular), 85 Por verificar, 56 Por crear. El lector PHP acepta `source_pk` como cadena y resuelve Practice por CPT + slug publicado; no requirió cambios. No hubo acceso directo a LocalWP ni prueba visual ni cambios en WordPress.
- Etapa 3 sigue abierta: quedan cuatro PK ambiguos, dos conflictos de ID y referencias publicadas sin correspondencia de roadmap documentadas anteriormente; los slugs sin match exacto no prueban ausencia. Siguiente lote: resolver relaciones restantes con evidencia inequívoca de contenido existente, sin duplicar ni iniciar etapa 4.

## Plan SpanishNova — etapa 3, lote 3 (2026-12-23)

- Cuatro relaciones Grammar con `base_slug` duplicado en el roadmap se resolvieron por la publicación concreta, no por el slug base: route-098=80/7937 (alternativa 25); route-017=87/5555 (alternativa 17); route-023=86/7344 (alternativa 18); route-070=81/7936 (alternativa 24). En ambos CSV LocalWP aportados coincide un único CPT + slug con esos IDs publicados; en el segundo, el título WP coincide con la fila elegida. Se verificó unicidad del PK y del ID del roadmap y que no tenían otra relación de ruta. Las alternativas no comparten ese ID; se conservan sin fusionar ni reasignar. No se modificaron los roadmaps.
- Archivos: `docs/content-system/route-plan/route-inventory.csv` y este registro. Se actualizaron únicamente `source_pk` y `Estado` en cuatro filas: 257 lecciones, 119 con `source_pk`, 91 Existe, 25 Existe (por vincular), 85 Por verificar, 56 Por crear. Los artefactos JSON/Markdown/HTML de pronombres-interrogativos, adjetivos-posesivos y adverbios-frecuencia comparten slug base y carecen de PK explícito en JSON; no prueban cuál variante se publicó. No se halló un artefacto con slug exacto present-progressive en esos directorios. No se regenera ni se sobrescribe contenido. Verificación documental, no acceso a LocalWP ni producción.
- Etapa 3 sigue abierta: dos conflictos de ID, discrepancias de slugs y publicaciones sin fila inequívoca en el roadmap. Priorizar las discrepancias verificables por ID sin alterar relaciones válidas; si no se puede distinguir el contenido o la clave, registrar bloqueo y no inferir faltantes ni iniciar etapa 4.

## Plan SpanishNova — etapa 3, lote 4 (2026-12-23)

- Dos relaciones Grammar verificadas por ID único y título compatible en el roadmap y en ambos CSV LocalWP aportados: route-107=PK 75 / ID 7499 (`7499` → `pasado-progresivo` en wp_slug); route-188=PK 55 / ID 6526 (`ya-todavia` → `ya-todavia-no` en wp_slug). Se conservan PK, base_slug e ID; wp_status se normaliza a `publish`. Las fechas de modificación existentes se conservan: los CSV no suministran fechas nuevas.
- Se incorporaron al roadmap Practice cuatro publicaciones existentes que no tenían fila con su clave natural (slug): route-606=basic-verbs/8032, route-013=ser-estar/8659, route-018=present-progressive-practice/8661, route-068=presente-vs-progressive/8711. Los IDs, CPT, slugs y publicación coinciden en ambos CSV; el segundo aporta títulos compatibles con la ruta. El nivel procede de la ruta. No se crearon posts, PK numéricos ni artefactos; no se infirió el formato de ejercicio ni se fusionaron las filas planificadas. Los cuatro HTML con slug exacto no se encontraron en el directorio generado; la verificación de contenido es documental.
- Se actualizaron únicamente source_pk y Estado en seis filas de ruta; 257 lecciones, 125 con source_pk, 97 Existe, 19 Existe (por vincular), 85 Por verificar, 56 Por crear. Sin alteraciones de secuencia, títulos, CPT, slugs de ruta o niveles. Se verificaron esquemas, unicidad de las seis relaciones e IDs en sus roadmaps y el lector PHP (Grammar y Practice se resuelven por slug de ruta).
- Bloqueos restantes: route-066 (PK 23 / ID 7341 histórico vs publicación 7348 atribuida a PK 30, cuyo tema es otro); route-075 (PK 29 / ID 7347 histórico vs publicación 7472, título de PK 78 compatible; no se reasigna la clave conflictiva ni se duplica wp_slug sin conciliar PK 29). Los IDs 7341 y 7347 no aparecen en los CSV; no se infiere borrado. route-037 (GUSTAR, ID 7340, atribuido a PK 21 de posesivos/demostrativos) tampoco se reasigna. route-007 (Practice ID 8027, título WP «Drill: verb ser» frente a «Describe people») requiere comprobar el contenido y su relación con las filas planificadas. Las otras 15 publicaciones no tienen clave inequívoca en los roadmaps; requieren incorporación controlada de registros o confirmación de variantes preexistentes, sin inventar identificadores WP.
- Archivos: `docs/content-system/route-plan/route-inventory.csv`, `docs/content-system/roadmaps/grammar-roadmap.csv`, `docs/content-system/roadmaps/practice-roadmap.csv` y este registro. Etapa 3 abierta; no se inició etapa 4. Sin acceso a LocalWP ni cambios en producción.
