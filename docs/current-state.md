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


### A1 lesson improvements

- 2027-01-02: `conversation-lesson.js` recognises any dialogue of three or more `<p><strong>Name:</strong> ...</p>` lines, so lessons without `sn-conversation-dialogue` (At the pharmacy and other older ones) get the chat without editing posts. The fixed Spanish headings also show their English.
- 2026-12-29: new conversation `la-primera-cita-de-carlos` (A1, topic Daily Life, not in the route), created by `apply_lesson_revision.py`. New lessons can set `topic_term`; conversations can include narration.
- 2026-12-29: Transportation closes "Plans and places" and uses ir a + infinitive and the present progressive; no present forms of untaught verbs and no final questions.
- 2026-12-29: IR + lugar opens "Plans and places"; Directions and locations now practises tener que ir / querer ir, with "cerca" as the only adverb of place.
- 2026-12-29: A1 module 3 is now "Family and daily life" with units Right now (Basic verbs, Present progressive and its practice, moved from A2), My family and My duties. A2 module 1 has one unit, "Every day". A1 has 11 units.
- 2026-12-29: "Abilities" is HACER, PODER, Sports, Saber. Household activities moved to A2 "Every day", after the regular present. Sports rewritten without IR or untaught present forms.
- 2026-12-29: every conversation lesson is shown as a chat (`assets/js/conversation-lesson.js`, `assets/css/conversation-lesson.css`): voice per line, English on demand, play a role, useful phrases before the dialogue. Ordering food rewritten with restaurant vocabulary.
- 2026-12-29: Querer / preferir / necesitar: each verb opens with `h2.sn-verb-heading` and keeps its explanation, conjugation and examples in one section. The conjugation buttons sit side by side in every grammar lesson.
- 2026-12-29: Food and drinks comes after GUSTAR and QUERER / NECESITAR; no present progressive, words in two columns, three exercise sets.
- 2026-12-29: Work and workplaces comes after TENER QUE / DEBER and practises both; no present-tense verbs except trabajar.
- 2026-12-29: Personal information closes unit "My duties". Practice `basic-verbs`: bilingual headings, verbs and examples in two columns.
- 2026-12-29: `assets/js/lesson-notes.js` turns the explanation right after any table into a yellow note, in every grammar, vocabulary and practice lesson, without editing posts.
- 2026-12-29: `<p class="sn-note">` gives a rule its own look (💡, yellow background) in any lesson. Overview examples and sentences are lists, not tables; "Possession with de" is the first to use both.
- 2026-12-29: In every grammar lesson, a translation in an example list stays beside its sentence and moves below only when it does not fit (`singles.css`). Time and dates: overview and forms merged, use split into time and date.
- 2026-12-29: Short vocabulary lists can use `<ul class="sn-vocab-two-columns">` (two Spanish/English pairs per row on wider screens); the months use it.
- 2026-12-29: A1 has ten units. New unit "Numbers and time" closes module 1: Numbers (no verbs), Months and days (only verbs taught by then) and Time and dates, which now teaches the parts of the day.
- 2026-12-29: Possessive adjectives uses ser for class times; the practice "Demonstratives and possessives" adds Choose and Complete, in two columns.
- 2026-12-29: "Family and duties" now goes possessive adjectives, the new lesson "Possession with de" (`posesion-con-de`, created by `apply_lesson_revision.py`), then Family, whose exercises use both.
- 2026-12-29: Tener opens "Family and duties" (route). Numbers shows 0 to 100 in a compact grid (`sn-number-grid`) and teaches uno, un, una step by step; Personal belongings uses articles in both languages and tener.
- 2026-12-29: New A1 practice "Hay: The laundry room" (`hay-lavanderia`) with an interactive picture; not in the route yet.
- 2026-12-29: New A2 practice "Clothes: Tener and ponerse" with an interactive picture, created by `apply_lesson_revision.py` (`create` in the revision). In every interactive picture one tap shows and says the word, and "Ocultar" covers it again.
- 2026-12-28: The home carousel shows each lesson's own description (`inc/lesson-description.php`): its written excerpt or its opening paragraph.
- 2026-12-28: The practice "Hay: Describing a room" has tappable numbers with voice and a memory mode (`assets/js/photo-words.js`, `assets/css/photo-words.css`), reusable for any numbered picture. Three wrong answer keys were corrected.
- 2026-12-28: Hay opens with its two meanings and one forms table, keeps set expressions apart from the sentences, and numbers its exercises.
- 2026-12-28: Furniture and household objects comes after HAY in the route; it practises hay and estar, without tener, and keeps its questions at the owner's request.
- 2026-12-28: Demonstratives shows each table before its rule, prints sentences beside their translation, and practises only words and verbs already taught.
- 2026-12-28: Classroom objects shows nouns with article and capital letter in both languages, practises them with ser, estar and adjectives, and has no imperatives or final questions.
- 2026-12-28: Feelings and states uses the same Spanish/English tables as the other vocabulary lessons. Vocabulary agent and template now define one visual standard; bilingual headings are Spanish first.
- 2026-12-28: Ser and estar practice shows English beside every Spanish sentence and has six questions per profile.
- 2026-12-28: Question words follows the A1 lesson format (Overview, Forms, Questions, Exercises; bilingual headings), recorded in `docs/content-system/agents/grammar-agent.md`.
- 2026-12-28: Countries and nationalities uses subject pronouns, regroups Europe, removes possessives and practises nationality and country in both directions.
- 2026-12-28: Professions uses the standard vocabulary cards and two-column exercises with a/b/c choices; it only needs SER, articles and adjectives.
- 2026-12-28: Colors, which comes before SER, now uses only noun phrases (la mochila roja); objects are taught with their color and the final questions are removed.
- 2026-12-28: Greetings and introductions rewritten without verbs that are taught later; tú/usted shown side by side; choice exercises added. Applied to LocalWP with `scripts/apply_lesson_revision.py greetings-and-introductions`, which stops if the local text was edited.

### Grammar and practice relationships

- Explicit Grammar → Practice slug assignments are maintained in `docs/content-system/route-plan/grammar-practice-links.csv`. The Grammar Lesson details editor can override or disable an assignment. Unassigned, unpublished, or password-protected practices do not appear in Lesson materials or Practice this lesson.
- A1 States and feelings follows Places → ESTAR → Feelings. Feelings practices ESTAR in context and excludes expressions that require TENER.
- A1 Basic Spanish verbs is placed before the first question-word lesson, retaining its existing Practice CPT and URL.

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

- The Readings archive uses an editorial card grid with uncropped horizontal cover images above the text, topics, CEFR levels and excerpts. Individual readings use editorial typography and vocabulary/key-ideas panels for structured and legacy article layouts. Search, filters and pagination use the shared catalog; no placeholder images or post changes.
- Readings are an independent collection of engaging Spanish texts about culture, history, science and everyday life. Eight exercise-style entries were removed from the level curriculum; the four generated posts were removed from the active reading inventory and batch import selections. Source files remain available for recovery; WordPress deletion is handled by the site owner.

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

## Plan SpanishNova — etapa 3, lote 5 (2026-12-23)

- **Completada la vinculación documental de las 116 publicaciones identificadas en etapa 2.** Se conciliaron las 19 filas restantes usando coincidencia única de CPT + slug + ID + publish en los dos CSV LocalWP aportados. No se accedió a WordPress ni se crearon o modificaron publicaciones.
- Relaciones (route=source_pk/wp_post_id): route-605=193/8801, route-004=91/8625, route-007=practice-verb-ser/8027, route-002=92/8621, route-003=93/8623, route-037=94/7340, route-097=95/8703, route-049=96/8714, route-066=23/7348, route-075=78/7472, route-183=97/8475, route-110=98/8309, route-284=99/8278, route-119=100/8231, route-121=101/7641, route-126=102/8327, route-128=103/8342, route-154=104/8453, route-156=105/8468. Se registraron 15 filas nuevas en Grammar (PK internos consecutivos 91–105), una en Vocabulary (PK interno 193) y una en Practice (clave natural practice-verb-ser). Son registros de posts existentes, no lecciones nuevas. Se usaron sus títulos WP, slugs e IDs reales. Se conservaron los metadatos curriculares de las filas de ruta; las taxonomías y fechas WP no suministradas quedaron vacías. No se generaron artefactos.
- Conflictos: PK 23 conserva su clave y se vincula a 7348/presente-indicativo-irregulares (título WP de presente irregular). Se retira la atribución incompatible 7348/reflexivos-no-obvios de PK 30. Corrección al lote anterior: ID 7341 sí aparece en el primer CSV como practica-pronombre-objeto-indirecto-yo-le-dije__trashed, trash, y no en el segundo. PK 21 pierde su atribución incompatible 7340/pronombres-posesivos-demostrativos: el ID corresponde a gustar-presente, registrado en PK 94. Los posts de posesivos/demostrativos y reflexivos no obvios con IDs 7935 y 7351 permanecen en sus PK 83 y 76; no se fusionan filas. route-075 cambia su relación no validada de PK 29 a PK 78, que tiene ID 7472 y título coincidente; se actualiza wp_slug de PK 78 a reflexivos-irregulares. Se retira la atribución histórica de PK 29 (7347, ausente en ambos CSV) para no conservar dos relaciones WP con el mismo slug. No se infiere que 7347 esté eliminado.
- Trazabilidad de campos WP sustituidos/retirados (PK=ID/slug/estado/last_wp_seen_modified_gmt): 21=7340/pronombres-posesivos-demostrativos/draft/2026-06-16 20:13:53; 23=7341/presente-indicativo-irregulares/published/2026-06-20 12:28:51; 29=7347/reflexivos-irregulares/published/2026-06-18 14:15:59; 30=7348/reflexivos-no-obvios/draft/2026-06-18 13:00:28; 78=7472/how-to-use-reflexivos-irregulares/published/2026-06-24 12:35:16. Se preservan las filas, sus PK/base_slug y sus estados editoriales. PK 21, 29 y 30 quedan sin enlace WP verificable y requieren revisión antes de cualquier futura carga; sus estados editoriales no implican publicación verificada.
- route-007: se vincula la identidad de la publicación solicitada por el slug explícito practice-verb-ser (8027, título WP «Drill: verb ser»); queda pendiente confirmar que el cuerpo cumple el objetivo curricular «Describe people». No se cambió el título de ruta ni se infirió el formato del ejercicio. De forma análoga, la vinculación de los otros registros verifica identidad de publicación, no sus cuerpos o calidad didáctica.
- Verificación estructural: cinco archivos modificados, 19 filas de ruta modificadas exclusivamente en source_pk y Estado, sin cambio de orden, módulo, nivel, título, CPT o slug. 257 lecciones: 142 con source_pk (incluye relaciones editoriales), 116 Existe, 0 Existe (por vincular), 85 Por verificar, 56 Por crear. Cada uno de los 19 IDs WP es único en los roadmaps y su referencia CPT + source_pk es única en la ruta. El lector PHP y la plantilla de nivel resuelven las publicaciones por CPT + slug y estado publish, por lo que no se requiere cambio de código para este lote.
- **Etapa 3 cerrada respecto al inventario de publicaciones documentadas.** Las 141 filas sin coincidencia exacta siguen con sus estados previos; no se interpretan como posts inexistentes ni se inicia su creación. Pendientes fuera de este lote: revisión del contenido de route-007, de las variantes históricas sin enlace, actualización de evidencias LocalWP y comprobación funcional en Local. Etapa 4 no iniciada.

## Catalog navigation and lesson search (2026-12-24)

- Explore (Vocabulary, Readings, Conversations) recognizes both `sn_topic` and legacy `topic`; parent topics include lessons assigned to child topics. Level filtering works alongside live search and topic filtering, with shareable URL state and browser history navigation.
- The header search lists published lessons, with type and level filters, result counts and 12 results per page. Existing canonical archive paths and curriculum roadmaps were preserved.
- JavaScript filter and navigation behavior passed eight simulated DOM scenarios. PHP CLI and LocalWP runtime were unavailable in the development environment; PHP lint, WordPress integration and responsive visual verification remain pending. Explore server-rendered pagination for SEO also remains pending.

## Visitor interaction and retention (2026-12-24)

- Navigation: fixed Grammar category redirects; created a 404 recovery template, corrected Resource CPT templates, added archive pagination and taxonomy/level-based alternatives. Existing curriculum sequencing and roadmap files unchanged. The known donation placeholder now links to Contact; the actual payment URL remains TBD. Contact source and imported placeholder now use mailto.
- Published lesson templates provide native moderated WordPress comments, per-lesson comment disabling, nonce-protected error reports by email, share/copy and print, saved lessons, completed lessons and recent history. Guest study data remains in the browser; optional account synchronization is available.
- Free written diagnostic (adaptive since 2026-12-27, see Placement test) at `/?sn_tool=level-test`, with an approximate A1–C2 starting recommendation (not certification). Study history at `/?sn_tool=my-study`.
- Newsletter at `/?sn_tool=newsletter`: consent, confirmation link, unsubscribe, rate limiting, private administrator-only `sn_subscriber` records. Pending addresses must confirm before becoming published subscriber records. No automated email campaign or external marketing service included. WordPress mail delivery and privacy notice content require local verification.
- JS behavior passed simulated DOM tests for history, saving, completion, list removal/clearing, scoring and result reset, and email-token entry. PHP CLI and executable Chromium were unavailable; real browser layout, PHP lint, WordPress comment moderation, mail delivery and URL checks in LocalWP pending. No database edits or production deployment performed. WhatsApp and the real donation URL need site-owner configuration; no guessed URLs added.

## Minimal visual system (2026-12-24)

- Shared typography, card/control radii, accessible action color and muted category accents. Conversations and Podcasts share the conversation accent; podcast content remains in the existing Conversations CPT. Category hues are used primarily for stripes and labels, not saturated card fills.
- Header: Classes is the sole filled action; utility links are text. Search remains visible on small screens; one mobile menu exposes categories and expandable topic lists. Homepage and catalog cards use shared accents, remove duplicate labels, and retain routes and content. Curriculum display is quieter; no roadmap or publication state changed.
- Lesson actions use compact text controls, duplicate category/topic metadata removed, comments/report and footer newsletter simplified. Level test retains the same 24 questions and scoring; displays four at a time with back/continue and progress. CSS assets are cache-versioned.
- Verified JS syntax and simulated mobile menu, expansion, Escape, breakpoint change, quiz validation, navigation, score and reset. PHP lint and actual LocalWP/visual verification pending (no PHP/browser executable in the development environment). No production deployment.


### Follow-up frontend and study flow
- Shared server-rendered catalog with live filters, reset, URL-backed paging and curriculum order; existing archive/filter URLs retained.
- Units remain expanded; roadmap data untouched. Learner progress uses completed lesson IDs. Previous/next and same-unit recommendations, resume, lesson contents, compact secondary actions, direct contact, plan inquiries, manual carousel and resource CPT fixes.
- Guest study remains in browser; signed-in WordPress users sync account study. Registration follows the existing site setting. Guest data is not automatically copied to an account.
- Audio player reads the existing lesson audio URL fields; actual recordings must be attached in WordPress Media, not committed to the theme. Admin newsletter campaign sends manually in batches of 20 to confirmed subscribers, with unsubscribe links. No emails sent by this change.
- PHP lint, runtime rendering, mail delivery and registration settings require verification in WordPress. No production settings or data edited.


## Importer safety and automated QA (2026-12-25)

- Importer resolves one roadmap row and one exact approved HTML source before upload. Ambiguous selected slugs, identity conflicts, multiple exact files and unregistered filename variants block the operation; existing content and CSV files are retained. The same row identity is checked before tracking updates. Read-only audit remains available.
- GitHub Actions checks tracked PHP and JavaScript syntax, CSV structure and route references, and offline Python unit/regression tests. Current inventory duplicate base slugs and pending route links are warnings rather than automatic changes. No database access or credentials are required.
- Offline regression tests use temporary fixture files and mocked WordPress requests. LocalWP and production were not modified. Hosted workflow execution and actual WordPress runtime behavior remain to be verified.


## Pre-release functional QA, SEO and performance corrections (2026-12-25)

- My study shows saved and completed lessons, with a single Continue learning link to the most recent available unfinished lesson instead of a visit history list. Clear history is the single reset button and removes visits without deleting saved/completed lessons; individual lessons can be removed from their lists.
- Study is local to the browser by default. Enable SpanishNova study accounts in WordPress Settings > General, with Membership and Subscriber role for public registration. The header shows Sign in and Register to eligible guests. My study offers native email registration/login and a Google button supplied by Nextend Social Login when configured. No OAuth credentials are stored in the theme. See [Study account setup](checklists/study-account-setup.md).
- Saved/recent lesson links are resolved against a public directory of published, unprotected lessons; browser study history is not sent to that directory. Unavailable records and failures retain a recovery path. Exercise comparisons normalize Unicode NFC without removing accents, and contact has a non-JavaScript fallback.
- Catalog returns a fragment for live filtering and cancels stale requests, preserves the public GET URLs, loads full post bodies for the visible page only, and distinguishes out-of-range pages from empty searches. Header and curriculum rely on compact, versioned public indexes; level roadmaps remain expanded and all curricular CSVs are unchanged.
- Core SEO metadata and canonical handling for catalog/Level Test, indexability policy for filtered searches and private study/newsletter views, stable homepage H1, and exclusion of redirected grammar taxonomy URLs from the native sitemap. Existing permalink and taxonomy redirects are preserved. Active SEO plugin output and the historical URL inventory require staging validation.
- Regression checklist: `docs/checklists/qa.md`. Offline checks are separate from actual WordPress behavior; mail delivery, real links/status/HTML, responsive rendering, plugin/sitemap output and performance measurements must be verified on the synchronized site. No production deployment or setting change.

## Grammar menu and Classes page (2026-12-25)

- Grammar navigation follows Tenses, Verbs, Moods, Parts of Speech, Sentence Structure; Indicative is appended to 24 exact known published Grammar slugs without removing the existing terms. The versioned backfill runs in WordPress after taxonomy seeding; subsequent saves of the known slugs keep the association. Public menu links still require published, unprotected content. Roadmap CSVs were not edited.
- Classes uses the maintained theme HTML fragment rather than the stored Page body for the identified Classes page. Preserves price amounts and durations, translates labels to English, removes repeated blocks, and uses native radio controls for monthly/quarterly plans. Plan, promotion and general inquiries open distinct prefilled forms; only email is required when the prefilled message is retained. The same nonce/rate limit/mail destination as contact is used; no message or applicant email in the URL.
- Classes links resolve to the identified public page. If both recognized pages exist, the alias redirects to the clean page. If only the recognized classes-2 page exists, a permitted administrator GET request can normalize its slug to classes when the path is vacant, preserving its ID and the old URL; when there is a collision, the code does not rename or overwrite the other page. No WordPress database or actual mail submission was performed from this workspace.
- Missing Classes page recovery: on a permitted administrator GET request, publish the maintained Classes fragment at `/classes/` only when neither `classes` nor `classes-2` exists and the slug is available. Existing records remain untouched. PHP runtime and deployment verification remain pending.
- Offline tests cover rendering contracts, price/CTA preservation, taxonomy selection, slug collision protection and inquiry validation. Actual LocalWP contents, visual rendering and mail receipt remain unverified.

## Donations page (2026-12-25)

- Retains the existing page heading and consolidates repeated content into one support list. Shared heading/body typography and a local, keyboard-accessible donation inquiry form (USD amount and email). No payment processor is configured: the visitor requests payment instructions by email, and no card details or payment are collected. Uses the existing nonce, mail destination and rate limit. The theme fragment renders directly on the Donations page. No messages were sent from the development environment.

## Contact page (2026-12-25)

- Uses one Contact heading and a direct form, with the email address and compact topic information alongside. The floating contact widget is hidden on Contact to avoid duplicate controls. Class-specific prefilled inquiries remain separate. The generic form uses the existing validation, nonce, rate limit and email handler. No mail was sent from development.

## Shared lesson presentation (2026-12-26)

- Study actions and lesson contents use the right sidebar on desktop and appear before the article on smaller screens. Category links use button styling; navigation and feedback use shared cards.
- Imported exercises use two columns when the reading area permits, with single-column fallback. Duplicate section dividers and redundant “in context” heading text are removed in the frontend without changing stored lesson content.
- LocalWP visual and functional verification remains pending.

## A1 module sequence (2026-12-26)

- A1 now has five modules and nine units: Identity; Places and objects; Family and duties; Likes and abilities; Plans and places. Slugs, lesson identifiers and lesson text are unchanged.
- Everyday activities, Present progressive and its practice moved to A2 module 1, before Present vs. progressive. Their `level_tax` in WordPress is updated with `scripts/sync_lesson_levels.py`; the script has been tested with WordPress stubs only.
- The demonstratives and possessives practice requires both structures, so it follows Possessive adjectives in module 3 and is assigned to that lesson.

## A2 module sequence (2026-12-26)

- A2 now has six modules and thirteen units: Daily actions; Routines; Likes and health; Plans and problems; The past; Shopping. All lessons are kept; slugs, lesson identifiers and lesson text are unchanged.
- The past is taught in separate units: past progressive, regular preterite, reflexive verbs in the preterite, and irregular preterite in three lessons.

## B1 module sequence (2026-12-27)

- B1 now has seven modules and fourteen units: Past habits; Stories; Object pronouns; Experiences and changes; The future; Advice; Opinions. All lessons are kept; slugs, lesson identifiers and lesson text are unchanged.
- `imperfecto-irregular-verbos-accion` teaches ser, ir and ver, so it follows `imperfecto-ser-ir-ver` in Irregular verbs. Its title says "irregular action verbs"; the title is unchanged and pending review.
- The future is taught before the conditional.

## B2 module sequence (2026-12-27)

- B2 now has seven modules and twelve units: Describing people; Hopes and requests; Reactions and opinions; Searches and plans; Instructions and complaints; Different outcomes; Reporting. All lessons are kept as published; titles, slugs, lesson identifiers and lesson text are unchanged.
- The imperfect subjunctive and hypothetical situations now come before reported speech.

## C1 module sequence (2026-12-27)

- C1 now has seven modules and eleven units: Reacting to past events; Regrets and missed opportunities; Conversations and interviews; News and official notices; Accidents and changes; Agreements; Opinions and writing. Lesson order, titles, slugs, identifiers and lesson text are unchanged.
- `c1-vocabulary-labor-unions-and-collective-bargaining` is out of the route for now, because the grammar in its unit does not use it. The published lesson, its source and its vocabulary roadmap row are kept.
- Vocabulary in a unit must be used by that unit's grammar. Pending review: Migration and citizenship, and Emergency medicine and first aid, are not used by the grammar in their units.

## My study and accounts (2026-12-27)

- My study shows one list at a time (Levels, Saved, Completed). Levels shows completed lessons per level and module, from the route inventory and published lessons.
- New account page at `/?sn_tool=account` (`inc/account-access.php`): Google through Nextend, or email. Email registration asks for the password on the page (see Registration below).
- Guests can still use My study in their browser. After signing in they can add those lessons to the account.
- Checked offline with rendered pages and tests. Real sign-in, email delivery and Google in WordPress remain unverified.
- Header actions: Donate (heart), Classes, My study, then Sign in, or the learner's initial with Sign out. Registration is reached from Sign in. Contact moved to the footer links.
- Each published lesson ends with a donation invitation after the previous/next links.
- While study accounts are on, guests see an invitation to create a free account instead of the donation one; signed-in learners see the donation one.
- Saved and Completed separate course lessons (grouped by level) from extra material (grouped by content type), with a filter, a search and five lessons per group before Show all. The most recently opened lesson comes first.
- The sign-in page offers Sign in and Create account together. Email registration works when study accounts are on, always as Subscriber, and no longer depends on the WordPress Membership setting.
- My study opens with all levels and groups folded. Change password and Clear history are no longer shown there.
- The account menu links to My study and Profile. Profile (`/?sn_tool=profile`, `inc/account-profile.php`) changes the public name and password; the email is read-only.
- Account emails (new account, password reset, password changed) use SpanishNova wording and sender (`inc/account-emails.php`). They do not depend on the hosting; production still needs an SMTP service.
- Account emails are HTML with the site logo and palette, a visible fallback link and a plain-text version.

## Home carousel (2026-12-27)

- Featured lessons use left-aligned copy, a smaller title without emoji or the "Spanish practice" suffix, and one short line per content type (or the editor's own excerpt). Lesson titles and posts are unchanged.

## Registration checkboxes (2026-12-28)

- Creating an account requires accepting the Terms and Privacy Policy (unticked; the acceptance time is stored). A pre-ticked, optional box adds the learner to the existing newsletter list only after they press the button in the welcome email. Google sign-ups see the same boxes in a last step right after their first sign-in.
- Registration has two steps on the same page: name and email, then password, repeat password and the boxes. The learner is signed in at once and receives a welcome email; a failed email does not block the account. Up to 10 attempts per IP every 15 minutes.
- New passwords (registration and Profile) need at least 8 characters, with letters and a number. The registration form says what is missing and whether both passwords match while typing. The WordPress password reset screen keeps its own rules.
- An address that already has an account gets a message pointing to sign-in and password reset. Email addresses are not verified at registration.
- Checked offline with stubbed WordPress functions and a browser. LocalWP remains unverified.
- Google rules are in `inc/account-google.php`: a signed-in learner without accepted Terms can only open the last step and the two legal pages. Google joins an existing account by itself only after its password was chosen from an emailed link, and never an account that can edit the site; otherwise the sign-in page explains what to do. Hooks checked against the source of Nextend Social Login 3.1.27, not yet with a real Google sign-in.

## Placement test (2026-12-27)

- `/?sn_tool=level-test` adapts: one block of questions per level, one level up with at most one error, one level down otherwise. The result is the first level not mastered and its first module with an error.
- Questions are in `inc/level-test-questions.json` (39, at least one per module). Types: choose (the first option is the correct one), write, order and mistake. Modules come from `route-inventory.csv` through the lesson slug, so reordering the route does not require editing the test; a removed or renamed lesson does.
- The result lists each mistake with a short explanation and links only to published lessons.
- Checked offline in a browser with stubbed WordPress data. LocalWP remains unverified.

## Publishing without a full import (2026-12-28)

- Tools > Publicar SpanishNova (`inc/publish-tool.php`) downloads the theme and the lessons from one site and updates the lessons of another in place, keeping post IDs, users, progress, comments and settings. Steps: `docs/deploy/publicar-sin-perder-usuarios.md`.
- Checked offline with stubbed WordPress functions. LocalWP and production remain unverified.

## Old addresses (2026-12-28)

- `inc/old-addresses.php` sends addresses of the previous site that search engines still list to their current page with a 301, only when the address would return 404. Add new ones there as `old path => new path`.
- Checked offline with stubbed WordPress functions; every target returned 200 on the live site. The redirects take effect online once the theme is published.

## Sign in as the main header button (2026-12-29)

- For guests, Sign in is the orange button. Classes left the top row: it is now "Private classes", a plain link after Practice and in the footer, so visitors don't think the lessons are paid. The home page says "All lessons are free." under its title.
