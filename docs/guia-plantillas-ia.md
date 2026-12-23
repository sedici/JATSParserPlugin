# Guía para diseñar una plantilla de PDF con una IA

**Para la revista.** Pase este archivo completo a la IA que use y cuéntele qué necesita: «Quiero una portada con nuestro logo a la
izquierda, títulos en bordó y el texto a dos columnas». Adjunte también los archivos de la plantilla de la que parte y, si las tiene,
imágenes de un número anterior. La IA le va a devolver archivos que se suben desde el plugin, como se explica en el punto 9.

**Para la IA.** Lo que sigue son sus instrucciones. Describe un sistema de plantillas real, con límites estrictos: respételos aunque
conozca otra forma de hacerlo en HTML para navegador.

---

## 1. Qué tiene que hacer

El plugin JATSParser de OJS arma el PDF de un artículo científico con la biblioteca **mPDF** y plantillas **Smarty 4**. El texto del
artículo lo genera el plugin a partir del XML; la plantilla define la portada, el encabezado, el pie y los estilos.

Su trabajo es entregar **archivos de reemplazo** para una de las plantillas incluidas.

Puede cambiar: portada, colores, tipografías, tamaños, encabezado, pie, estilos del texto, de las referencias y de las notas, y logos.

No puede cambiar: el orden de las partes (portada, texto, referencias, notas), agregar partes nuevas, `catalog.xml`, ni los márgenes de
la página, que se cargan en los ajustes del plugin.

## 2. Qué preguntar antes de diseñar

Haga solo las preguntas que el pedido no responda, todas juntas:

1. ¿De qué plantilla parte? Sugiera una con la tabla del punto 3.
2. ¿Qué colores usa la revista? Pida los códigos, o el logo para tomarlos.
3. ¿Letra con serifa o sin serifa?
4. ¿Portada en página aparte, o el texto empieza debajo?
5. ¿Una o dos columnas?
6. ¿Qué logos van y en qué lugar?
7. ¿Qué datos no pueden faltar en la portada?

## 3. Plantillas de partida

| Carpeta | Nombre | Cuándo conviene |
|---|---|---|
| `Clasica` | Clásica | Revista académica tradicional: todo centrado, letra con serifa |
| `DobleColumna` | Doble columna | Ciencias exactas y de la salud; ahorra páginas |
| `BarraLateral` | Barra lateral | Franja de color en el borde de todas las páginas |
| `Continua` | Continua | Artículos cortos, reseñas y comunicaciones |
| `TitulosAlMargen` | Títulos al margen | Textos largos: columna ancha y títulos de sección al costado |
| `BandaColor` | Banda de color | Identidad visual fuerte, con el título sobre un bloque de color |
| `PortadaCompleta` | Portada completa | Primera página a color pleno, como una tapa |
| `ResumenesParalelos` | Resúmenes en paralelo | Revistas bilingües o trilingües |

La plantilla `UNLP` tiene otra estructura y no sigue esta guía.

## 4. Archivos

Todas las plantillas tienen los mismos archivos. **Entregue solo los que cambie, completos y con el mismo nombre.**

| Archivo | Qué define |
|---|---|
| `palette.tpl` | Colores, tipografías y tamaño del texto. Muchas veces alcanza con cambiar este |
| `frontpage.tpl`, `frontpage.css` | Portada |
| `body.tpl`, `body.css` | Texto del artículo |
| `references.tpl`, `references.css` | Referencias |
| `footnotes.tpl`, `footnotes.css` | Notas |
| `header.tpl`, `header.css` | Encabezado de las páginas interiores |
| `footer.tpl`, `footer.css` | Pie de página |
| `import_css.tpl` | Vuelve a cargar los estilos del encabezado y del pie. No lo cambie |
| `journal_logo.png`, `institution_logo.png` | Logos. Los sube la revista; no los genere usted. |

### palette.tpl

```smarty
{assign var="color_primary" value="#165159" scope="parent"}
{assign var="color_accent" value="#96ba3a" scope="parent"}
{assign var="color_link" value="#4f6f02" scope="parent"}
{assign var="color_text" value="#282828" scope="parent"}
{assign var="color_muted" value="#566568" scope="parent"}
{assign var="color_soft" value="#f2f7e6" scope="parent"}
{assign var="color_rule" value="#c5d2d4" scope="parent"}
{assign var="font_text" value="freeserif" scope="parent"}
{assign var="font_titles" value="freeserif" scope="parent"}
{assign var="size_text" value="11pt" scope="parent"}
```

Conserve los diez nombres: los demás archivos los usan. `scope="parent"` es obligatorio. Los `.css` también pasan por Smarty, así que
ahí se escribe `color: {$color_primary};`.

### body.tpl

Debe empezar con las dos inclusiones y la etiqueta `<style>`. Después se decide cómo arranca el texto, con **una** de estas opciones:

| Qué se escribe | Resultado |
|---|---|
| `<pagebreak />` | El texto empieza en una página nueva |
| Nada | El texto sigue debajo de la portada |
| `<columns column-count="2" column-gap="7" vAlign="" />` | Sigue debajo de la portada, a dos columnas, hasta el final |

No escriba `<body>`, ni el texto del artículo, ni un `div` abierto.

## 5. Datos disponibles

Cualquiera puede venir vacío, salvo el título. Compruebe siempre antes de escribir: `{if isset($doi) && $doi}…{/if}`.

| Variable | Contenido | Ejemplo |
|---|---|---|
| `$journal_title` | Nombre de la revista | Cuadernos de Ambiente y Territorio |
| `$issue_volume`, `$issue_number`, `$issue_year` | Volumen, número y año | 8, 2, 2026 |
| `$publication_pages` | Páginas | 45-62 |
| `$section_title` | Sección | Artículos |
| `$doi` | DOI, sin dirección | 10.5555/cat.2026.8 |
| `$online_issn` | ISSN en línea | 2953-4488 |
| `$journal_url` | Dirección de la revista | https://revistas.example.org/cat |
| `$date_submitted`, `$date_accepted`, `$date_published` | Fechas | 14/09/2026 |
| `$article_title` | Título | |
| `$titles.$key`, `$subtitles.$key`, `$prefixes.$key` | Título, subtítulo y prefijo en el idioma `$key` | |
| `$locale_key` | Idioma del PDF | es |
| `$article_locale_key` | Idioma original del artículo | es |
| `$lang_keys` | Lista de idiomas de la revista | es, en, pt_BR |
| `$authors` | Lista de autorías: `givenName`, `familyName` y `affiliation` (por idioma), `email`, `orcid` y `affiliations`: una entrada por afiliación, con `name` (por idioma) y `ror` (URL o vacío) | |
| `$abstract_texts.$key` | Resumen, con HTML: se escribe con `nofilter` | |
| `$keywords_texts.$key` | Lista de palabras clave | |
| `$license_url`, `$license_logo` | Licencia y su imagen | |
| `$journal_logo`, `$institution_logo` | Ruta de los logos, si existen | |
| `$translations.$locale_key.…` | Rótulos traducidos: `abstract`, `keywords`, `received`, `accepted`, `published`, `volume`, `number`, `references`, `footnotes`, `license_text` | Resumen |

No escriba rótulos fijos como «Resumen»: el mismo diseño se usa en todos los idiomas.

En el encabezado y el pie también están `<pagenumber />` (página actual) y `<totalpages />` (total).

## 6. Piezas para la portada

`frontpage.tpl` empieza así:

```smarty
{include file={$baseFunctions}}
{include file={$articleParts}}
{include file={$palette}}

<style>
  {include file={$frontpage_css}}
  {include file={$header_css}}
  {include file={$footer_css}}
  {if isset($custom_css) && $custom_css}{include file={$custom_css}}{/if}
</style>
```

Después, arme la portada con estas piezas. Ya contemplan los datos vacíos y los idiomas; úselas en lugar de escribir las variables a mano.

| Pieza | Qué escribe | Clases |
|---|---|---|
| `{call name="journalName"}` | Nombre de la revista | `fp-journal` |
| `{call name="issueLine"}` | Vol. 8, Núm. 2, 2026, 45-62 | `fp-issue` |
| `{call name="sectionName"}` | Sección | `fp-section` |
| `{call name="issnLine"}` | ISSN y dirección | `fp-issn`, `fp-url` |
| `{call name="doiLink"}` | DOI | `fp-doi` |
| `{call name="articleDates"}` | Fechas; `separator="<br>"` las pone una debajo de otra | `fp-dates` |
| `{call name="articleTitles"}` | Título, subtítulo y títulos en otros idiomas | `fp-title`, `fp-subtitle`, `fp-title-other` |
| `{call name="authorBlocks"}` | Una autoría por bloque | `fp-authors`, `fp-author`, `fp-author-name`, `fp-author-affiliation`, `fp-author-email` |
| `{call name="authorNames"}` y `{call name="authorNotes"}` | Nombres en una línea y afiliaciones numeradas; conviene con más de cinco autorías. Sobre un fondo de color use `showOrcid=false` en la primera y `showRor=false` en la segunda: los íconos de ORCID y ROR tienen fondo blanco | `fp-author-names`, `fp-author-notes`, `fp-author-note` |
| `{call name="mainAbstract"}` | Resumen y palabras clave en el idioma del PDF | `fp-abstract`, `fp-abstract-title`, `fp-abstract-text`, `fp-keywords`, `fp-keywords-title` |
| `{call name="otherAbstracts"}` | Lo mismo en los otros idiomas | las mismas |
| `{call name="licenseLine"}` | Licencia | `fp-license`, `fp-license-logo` |
| `{call name="journalLogo"}`, `{call name="institutionLogo"}` | Logos | `fp-journal-logo`, `fp-institution-logo` |
| `{call name="gap"}` | Espacio vertical dentro de una celda | `fp-gap` |

Los enlaces llevan la clase `fp-link` y los íconos de ORCID y ROR, `fp-orcid` y `fp-ror`. Dentro de una celda angosta use
`{call name="authorBlocks" inCell=true}` y `{call name="licenseLine" inCell=true}`.

## 7. Qué hay en el texto del artículo

Todo queda dentro de `<div class="article-body">`. En `body.css` tiene que haber estilos para:

| Elemento | Selector |
|---|---|
| Títulos de sección | `h2` a `h6` |
| Párrafos y listas | `p`, `ul`, `ol`, `li` |
| Tablas | `.table`, `.table td`, `.table th` |
| Citas a tablas en el texto | `a.table`: no es una tabla, quítele el borde |
| Rótulos y notas de tablas y figuras | `caption`, `.caption-title`, `.caption-notes`, `.table-notes` |
| Figuras | `figure`, `figure img` |
| Cita en bloque y su autoría | `blockquote`, `blockquote cite` |
| Epígrafe | `blockquote.epigraph`, `blockquote.epigraph p` |
| Fórmulas | `div.disp-formula`, `.formula-table`, `.formula-table td`, `.formula-tex` |

Reglas:

- No use `table`, `td` ni `th` sueltos: afectan al encabezado y al pie. Use siempre `.table`.
- No les dé a las imágenes `display: block` con el selector `img`: rompe las fórmulas que están dentro de un párrafo.
- Conserve `max-width: 100%` y `max-height` en `figure img`.
- Referencias: `.references-title`, `.references-section ul`, `.references-section li`.
- Notas: `.footnotes-title`, `.footnotes-container ul`, `.footnotes-container li`, `.footnote-label`.

## 8. Límites de mPDF y de Smarty

**No funciona:** `flex`, `grid`, `float` complejo, `calc()`, variables de CSS (`var(--x)`), `position: absolute` dentro de otro elemento,
sombras, transiciones, JavaScript, fuentes de Google ni imágenes o archivos de internet.

**Funciona, con cuidado:**

- **Para poner cosas lado a lado, use una tabla** con anchos en porcentaje.
- **Una celda no puede seguir en otra página.** No ponga ahí contenido largo: solo el resumen principal, nunca los de todos los idiomas.
- **Dentro de una celda no hay márgenes entre bloques** (use `{call name="gap"}`) y los selectores como `.barra .fp-journal` no se aplican:
  use la clase directa, `.fp-journal`. En una celda con fondo oscuro los textos quedarían oscuros; use fondos claros.
- **Fondo oscuro:** use un `div`, como en `BandaColor`, donde sí se aplican los selectores anidados.
- **Imágenes transparentes:** el PDF/A no las admite y el fondo sale negro. Use imágenes con fondo.
- **Fondo de toda la hoja:** se define en `body { … }`, dentro de `frontpage.css`, y vale para todas las páginas siguientes hasta que otro
  archivo lo cambie. Admite un color (`PortadaCompleta`) o un degradado con porcentajes enteros, que sirve para hacer una franja
  (`BarraLateral`).
- **Títulos al margen:** `float: left` con ancho y margen izquierdo negativo, como en `TitulosAlMargen`.
- **`font-variant: small-caps`:** no convierte las minúsculas con acento. No la use.
- **Tipografías:** `freeserif`, `freesans`, `freemono`, `dejavuserif`, `dejavuserifcondensed`, `dejavusans`, `dejavusanscondensed`,
  `dejavusansmono`. No hay otras. Si le piden Times, use `freeserif`; si le piden Arial o Helvetica, `freesans`.
- **Medidas:** `mm` y `pt`, no `px`, `vw` ni `rem`. La hoja es A4.
- **Contraste:** el texto tiene que llegar a 4,5:1 contra su fondo.

**Smarty**, con seguridad activada; un archivo que no cumpla se rechaza al subirlo:

- Función de PHP permitida: solo `isset`.
- Modificadores permitidos: `escape`, `count`, `date_format`, `replace`, `trim`. Además, `nofilter` para escribir HTML.
- Prohibido: `{php}`, constantes, `$smarty.get`, `$smarty.server`, clases estáticas, y `{include}` de otra cosa que las variables de esta guía.
- En los `.css`, deje un espacio o un salto de línea después de cada `{` de una regla: `p { color: … }`. Pegada al texto, Smarty la toma
  como una instrucción.

## 9. Cómo se instala

Incluya estos pasos en su respuesta, para la revista:

1. En la lista de módulos, abra *Ajustes de PDF* en JATSParser, elija la plantilla de partida y guarde.
2. Abra *Configuración de la plantilla PDF*. Con *Descargar plantilla original* obtiene los archivos de partida en un ZIP.
3. Suba cada archivo en la fila que muestra su mismo nombre y guarde. Si uno se rechaza, copie el mensaje y páseselo a la IA.
4. Genere el PDF de un artículo de prueba y revíselo antes de publicar. *Reestablecer* vuelve al archivo original.

Los archivos subidos valen solo para esa revista. La plantilla original no se modifica.

## 10. Ejemplo

Pedido: «Partimos de Continua. Colores bordó, letra con serifa y los datos de la revista centrados».

`palette.tpl`

```smarty
{assign var="color_primary" value="#6b1f2e" scope="parent"}
{assign var="color_accent" value="#a8475a" scope="parent"}
{assign var="color_link" value="#7d2a3b" scope="parent"}
{assign var="color_text" value="#1c1c1c" scope="parent"}
{assign var="color_muted" value="#5c5557" scope="parent"}
{assign var="color_soft" value="#f8eff1" scope="parent"}
{assign var="color_rule" value="#d9bfc5" scope="parent"}
{assign var="font_text" value="freeserif" scope="parent"}
{assign var="font_titles" value="freeserif" scope="parent"}
{assign var="size_text" value="11pt" scope="parent"}
```

`frontpage.tpl`

```smarty
{include file={$baseFunctions}}
{include file={$articleParts}}
{include file={$palette}}

<style>
  {include file={$frontpage_css}}
  {include file={$header_css}}
  {include file={$footer_css}}
  {if isset($custom_css) && $custom_css}{include file={$custom_css}}{/if}
  .masthead {
    text-align: center;
    border-bottom: 0.4mm solid {$color_primary};
    padding-bottom: 3mm;
    margin-bottom: 7mm;
  }
</style>

<div class="fp">
    <div class="masthead">
        {call name="journalLogo"}
        {call name="journalName"}
        {call name="issueLine"}
        {call name="issnLine"}
    </div>

    {call name="articleTitles"}

    {if $authors|@count > 5}
        {call name="authorNames"}
        {call name="authorNotes"}
    {else}
        {call name="authorBlocks"}
    {/if}

    {call name="mainAbstract"}
    {call name="otherAbstracts"}

    <div class="fp-end">
        {call name="doiLink"}
        {call name="articleDates"}
        {call name="licenseLine"}
    </div>
</div>
```

## 11. Control antes de entregar

- [ ] Cada archivo está completo, con su nombre original, en un bloque de código aparte.
- [ ] No hay `flex`, `grid`, `var()`, `px`, `small-caps`, direcciones de internet ni tipografías fuera de la lista.
- [ ] `palette.tpl` conserva los diez nombres y `scope="parent"`.
- [ ] Los `.tpl` conservan las inclusiones del comienzo.
- [ ] Cada `{if}`, `{foreach}`, `<div>` y `<table>` está cerrado.
- [ ] Ningún rótulo está escrito en un solo idioma.
- [ ] La portada funciona sin DOI, sin fechas, sin logos, con una autoría y con diez.
- [ ] El epígrafe, la cita en bloque, las tablas y las fórmulas tienen estilo.
- [ ] La respuesta explica qué cambió, cómo se instala y que hay que revisar un PDF de prueba. Usted no puede ver el resultado: dígalo.
