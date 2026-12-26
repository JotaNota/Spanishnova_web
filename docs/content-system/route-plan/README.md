# Route plan

La ruta de aprendizaje es una selección ordenada de lecciones registradas en los roadmaps de sus respectivos CPT.

## Flujo obligatorio de actualización de la ruta curricular

1. Editar, limpiar y ordenar la secuencia en [Google Sheets — Level roadmap](https://docs.google.com/spreadsheets/d/14Ozhic2_rciUUpi-nW2LREw0NNdYtRuGahlAT3vGm6E/edit?gid=1902704007#gid=1902704007). Es la fuente de trabajo editorial.
2. Cuando el usuario indique que la secuencia está lista o pida actualizar GitHub, trasladar los cambios al archivo existente `docs/content-system/route-plan/route-inventory.csv`, en la rama `work/repo-structure-cleanup`. Conservar el esquema, los identificadores existentes, las relaciones verificadas, los slugs y los niveles fuera del alcance. No inventar vínculos ni identificadores de publicaciones.
3. Comprobar que `inc/level-route-curriculum.php` lee el nivel afectado y que `taxonomy-level_tax.php` utiliza esa ruta. Si falta soporte para el nivel, corregir únicamente lo necesario para que se muestre con el sistema de módulos, unidades y lecciones existente. No cambiar la secuencia aprobada durante la implementación.
4. Entregar al usuario un único bloque Bash para ejecutar en la terminal de VS Code e incorporar los cambios de GitHub al repositorio local. En este flujo la dirección es GitHub → Local: no dar `git add`, `git commit` ni `git push` como sustituto. No sobrescribir cambios locales ni usar operaciones forzadas. Para una rama local al día y sin divergencia, usar `git pull --ff-only origin work/repo-structure-cleanup`; si Git detiene la operación, revisar el error antes de indicar otro comando.
5. El resultado esperado es que, al abrir la página del nivel en WordPress Local, aparezcan los módulos, unidades y lecciones de la secuencia aprobada, incluidas las lecciones pendientes. No afirmar que se comprobó la visualización local si no se pudo acceder a ella.

No duplicar la secuencia curricular en Markdown ni generar nuevos inventarios o documentos intermediarios. Este README registra el procedimiento, no el contenido de la ruta. Actualizar documentación, sin actualizar el CSV que consume la web, no completa la tarea.

Si una lección cambia de nivel, actualizar también su término `level_tax` en LocalWP con `python scripts/sync_lesson_levels.py [slug]`. Lee el nivel en `route-inventory.csv`, guarda una copia y no modifica el contenido.

## Títulos públicos

- Para una lección publicada, mostrar `get_the_title()` de WordPress en el roadmap, la navegación y las tarjetas. El título de la publicación es la referencia.
- Para una lección pendiente, mostrar `Lección` del inventario. Al publicarla, su título de WordPress sustituye al planificado en la interfaz.
- No cambiar slugs, identificadores ni relaciones para normalizar el título visible.

## Archivos

- `route-inventory.csv`: inventario de niveles, módulos, unidades y lecciones. Lo lee `inc/level-route-curriculum.php`.
- `a1-starter-a2-beginner-routes.md`: planificación editorial; no es un listado de publicaciones verificadas.

## Relación con los roadmaps

- `pk_route_item`: identificador único y estable de la fila del inventario, incluyendo agrupadores de unidad.
- `CPT`: tipo de contenido al que pertenece la lección.
- `source_pk`: clave del elemento en el roadmap correspondiente (por ejemplo, `pk_grammar` para Grammar). La pareja `CPT + source_pk` identifica una lección; el valor de `source_pk` no es global.
- `Slug`: referencia editorial y de WordPress. Se conserva para compatibilidad con el lector de rutas.
- Una lección puede estar en un roadmap sin aparecer en una ruta.
- Una entrada de tipo `Lección` debe resolverse contra su roadmap antes de considerarse vinculada. Las entradas de tipo `Unidad` son agrupadores y no requieren `source_pk`.

### Estado de la vinculación (2026-11-22)

Las filas tienen `pk_route_item`, y 13 de las 54 entradas de lección tienen `source_pk` verificado por coincidencia única de `Slug` con `base_slug`/`wp_slug` del roadmap. Otras 41 requieren conciliación; el campo queda vacío para evitar atribuciones falsas. Las filas se conservan por completo.

**No considerar `source_pk` vacío como una relación válida**. Antes de imponer integridad referencial se deben completar los roadmaps restantes y vincular las lecciones de la ruta.

## HTML y modelos visuales

```text
docs/content-system/
├── grammar-lesson-types/
│   └── grammar-verbs.html           # Modelo visual; no es una lección de producción
├── generated/html/
│   ├── grammar/                     # Salida actual del renderizador
│   ├── practice/
│   ├── vocabulary/
│   ├── readings/
│   ├── conversations/
│   └── resources/
├── roadmaps/
│   └── grammar-roadmap.csv
└── route-plan/
    ├── README.md
    ├── route-inventory.csv
    └── a1-starter-a2-beginner-routes.md
```

Cuando el renderizador y los scripts de publicación admitan rutas por subtipo, Grammar podrá organizarse bajo `generated/html/grammar/verbs/`, etc. **No mover los HTML generados sin actualizar los consumidores**. La clasificación se determina por el roadmap, y la presentación por el modelo visual.
