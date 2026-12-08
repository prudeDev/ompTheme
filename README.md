# Tema público (ompTheme)

Tema hijo del tema por defecto de OMP: muestra ORCID, ROR, CRediT, financiadores, licencia, Crossmark, citas, PlumX y Dimensions; visor JATS, metaetiquetas, URL canónica, diseño adaptable y accesibilidad.

- **Plataforma:** OMP 3.3
- **Carpeta en OMP:** `plugins/themes/publicTheme`
- **Documentación del plan:** `PLUGINS_OMP.md`

## Instalación

1. Copiar la carpeta en `plugins/themes/publicTheme`.
2. Habilitar el tema en *Ajustes → Sitio web → Plugins* y elegirlo en *Ajustes → Sitio web → Apariencia*.
3. Recomendado: deshabilitar el plugin **Google Scholar Indexing** de OMP. Si está activo, el tema no escribe sus propias metaetiquetas Highwire para no duplicarlas (y se pierden `citation_author_institution` y `citation_author_orcid`).

Los datos los escriben otros plugins; el tema solo los muestra:

| Dato | Lo escribe |
|---|---|
| ROR, roles CRediT, financiadores | ompApiWrite |
| ORCID autenticado, política Crossmark, caché de Citado por | ompIntegraciones |
| Conteo de clics al PDF remoto | ompIndicadores (si está habilitado, los enlaces remotos pasan por `/indicadores/pdf/{formatId}`) |

## Qué muestra en la página del libro

| Elemento | Detalle |
|---|---|
| Autores | Afiliación con enlace a ROR. ORCID con el ícono iD solo si fue autenticado (como piden las guías de ORCID) |
| Capítulos | Cada autor con sus identificadores, y páginas |
| Financiamiento | Financiador con enlace al Funder Registry y número de apoyo |
| Contribuciones | Roles CRediT de cada autor |
| Citado por | Lista guardada por ompIntegraciones (la página nunca consulta a Crossref) |
| Crossmark | Solo si la editorial configuró la política Crossmark en ompIntegraciones |
| PlumX y Dimensions | Por DOI. Sus scripts se cargan cuando el badge entra en pantalla |
| Texto completo | Enlace al visor JATS por cada archivo XML de un formato disponible |

OMP 3.3 no tiene página propia por capítulo: Crossmark, PlumX y Dimensions se muestran para el libro.

## Metadatos para buscadores

- `<link rel="canonical">` a la página del libro.
- Metaetiquetas Highwire (`citation_*`), con institución y ORCID de cada autor y `citation_pdf_url` (PDF remoto o archivo descargable).
- JSON-LD: `Book` de schema.org con autores (ORCID, afiliación con ROR), financiadores y capítulos (`Chapter`, con DOI y páginas).
- `dc.identifier` con el DOI, que lee el botón Crossmark.

## Visor JATS

`/index.php/<editorial>/jats/view/{submissionId}/{submissionFileId}`

Muestra como HTML un archivo JATS (o BITS) subido a un formato del libro con tipo `application/xml` o `text/xml`: título, resumen, secciones, listas, figuras, tablas y referencias. El HTML se construye elemento por elemento: no se ejecuta nada del archivo (sin scripts, sin enlaces `javascript:`, sin entidades externas).

## Configuración desde el backoffice

`GET` / `PUT /api/v1/submissions/publicTheme/config` (rol de gestor)

```json
{ "showCrossmark": true, "showCitedBy": true, "showPlumx": true, "showDimensions": true, "showJats": true }
```

Los mismos interruptores aparecen en *Ajustes → Sitio web → Apariencia*. Por defecto todos están activos.

## Accesibilidad y móviles

- Foco visible con teclado, enlace "saltar al contenido" visible al enfocarlo.
- Colores de texto y enlaces con contraste de al menos 7:1.
- Texto alternativo de la portada (si falta, "Portada de …"), aviso de ventana nueva en enlaces externos.
- Una columna en pantallas angostas y áreas táctiles de 44 px.
- Respeta `prefers-reduced-motion`.

## Estructura

```
PublicThemePlugin.inc.php              tema hijo, hooks, interruptores
classes/PublicThemeData                datos extra de la página del libro
classes/PublicThemeMeta                canonical, Highwire, JSON-LD
classes/PublicThemeJats                JATS → HTML seguro
pages/PublicThemeJatsHandler           página del visor
api/v1/PublicThemeConfigController     interruptores por API
templates/frontend/objects/monograph_full.tpl   plantilla del libro (modificada)
templates/publicTheme/                 autor, secciones, badges
styles/, js/, images/                  estilos, carga diferida, ícono ORCID
```

`monograph_full.tpl` es una copia modificada de la plantilla de OMP (© Simon Fraser University y John Willinsky, GPL v3). Conserva su aviso de copyright y anota los cambios.

## Autor y licencia

- **Autor:** David Prudencio
- **Copyright:** © 2026 VLIM
- **Licencia:** GNU General Public License v3 (GPLv3). Texto completo: <https://www.gnu.org/licenses/gpl-3.0.html>.
