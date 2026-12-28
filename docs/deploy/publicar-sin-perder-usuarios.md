# Publicar diseño y lecciones sin perder usuarios

Pantalla: WordPress > Herramientas > Publicar SpanishNova (`inc/publish-tool.php`). Funciona igual en LocalWP y en cualquier hosting.

## Pasos

1. WordPress local: `Descargar lecciones` y, si cambió el tema, `Descargar diseño`.
2. WordPress online, diseño: Apariencia > Temas > Añadir tema > Subir tema > reemplazar el actual.
3. WordPress online, lecciones: Herramientas > Publicar SpanishNova > subir el archivo > revisar la lista > `Publicar lo marcado`.

El diseño va primero: la primera vez, es lo que lleva esta pantalla al sitio online.

## Qué hace

- Busca cada lección por tipo y slug, y la actualiza sin cambiar su ID. El progreso guardado y los comentarios dependen de ese ID.
- Lleva título, texto, extracto, slug, orden, niveles, temas, campos de la lección e imágenes usadas.
- Las páginas aparecen sin marcar.
- Una lección renombrada se reconoce por su slug anterior.

## Qué no hace

- No lee ni escribe usuarios, progreso, comentarios, suscriptores, ajustes, menús ni plugins.
- No borra lecciones online que falten en el archivo ni lleva borradores.
- No reemplaza una imagen que ya existe con el mismo nombre.

El archivo del diseño contiene solo lo que el tema necesita: no incluye `.env.local`, `.git`, `.sync`, `backups`, `scripts` ni `tests`. Un archivo nuevo que el tema lea fuera de esas carpetas debe añadirse a `sn_publish_theme_files()`.

La importación completa del sitio reemplaza la base de datos online, con sus usuarios. No usarla cuando ya haya usuarios registrados.
