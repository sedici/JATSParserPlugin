# Documentación en Español del Plugin jatsParser para OJS

Este plugin extiende el [plugin original jatsParser](https://github.com/Vitaliy-1) y permite generar PDFs a partir de archivos XML con estándar JATS en OJS 3.3. Incorpora mejoras en la generación de PDFs, soporte multilenguaje, plantillas personalizadas, y un sistema de tablas de citas según el estilo de citación.

## 📦 Instalación

👉 1. Navegar hasta la carpeta `plugins/generic` comenzando desde la raíz de OJS:
```bash
cd plugins/generic
```

👉 2. Clonar el repositorio con el comando:
```bash
git clone --recursive https://github.com/sedici/JATSParserPlugin.git jatsParser
```

👉 3. Moverse a la rama stable-3_4 tanto en JATSParserPlugin como en su submódulo "jatsParser":
```
git checkout stable-3_4
```

👉 4. Instalar las dependencias necesarias para la conversión de JATS a PDF: entrar en la carpeta JATSParser con:
```bash
cd jatsParser/JATSParser
```
y dentro ejecutar el comando:
```bash
composer install
```
Si se encuentran errores durante la instalación (comúnmente por falta de extensiones de PHP en el sistema), hay que asegurarse de instalar los módulos requeridos y reintentar:
```
sudo apt update
sudo apt install php8.1-gd php8.1-mbstring php8.1-curl
composer install
```

## ⚙️ Funcionalidades y cambios principales

- Generación de PDF mediante la librería mPDF, utilizando plantillas personalizadas. Estas plantillas tienen 3 niveles de configuración: Principiante (logos), intermedio (CSS) y avanzado (TPLs)
- Generación de HTML para la previsualización de OJS.
- ***Impresión*** de metadatos en el PDF (como títulos, resúmenes, palabras clave, fechas, etc) ***en diferentes idiomas*** (actualmente solo se soporta español, inglés y portugués) 
- Interfaz visual en OJS para cargar citas según el estilo de citación y contexto del artículo: la Tabla de Citas.
- Estructura modular con ***Strategy Pattern*** para facilitar nuevos formatos de salida sin modificar la lógica central (actualmente solo se genera HTML y PDF).
- Mejora en el mapeo de metadatos para la generación de referencias bibliográficas mediante la librería CiteProc.

## 📄 Origen del XML: el JATS de la publicación (OJS 3.5)

Desde OJS 3.5 el plugin ya no pide elegir un XML de la etapa de Producción por idioma. Siempre lee el **JATS de la publicación** (pestaña «XML JATS» de OJS), que generan docxConverter/Texture y completa el enriquecedor:

- **Idioma principal** de la publicación → el artículo principal (`/article/front`, `/article/body`, `/article/back`).
- **Otros idiomas** → el `<sub-article article-type="translation" xml:lang="xx">` correspondiente.
- Si un idioma no tiene ninguno de los dos, figura como **no disponible** en la pestaña JATSParser.

Antes de pasarlo a la librería `JATSParser/`, el plugin arma un XML temporal por idioma:

- principal: el documento sin los `sub-article`;
- traducción: `<article xml:lang="xx">` con el `front` del principal (con título, resumen, palabras clave y categorías tomados del `front-stub` del sub-article), el `body` del sub-article y un `back` con la `ref-list` del principal (lista de referencias compartida) más el `back` propio del sub-article.

Otros detalles:

- El JATS se busca por publicación en cada uso (HTML, PDF, EPUB, imágenes), no por un id guardado, así que sigue funcionando al crear una versión nueva.
- Las imágenes son los archivos dependientes del JATS de la publicación.
- La tabla de citas se guarda en `jatsParser::citationTableData[locale]` como `{xrefId: texto}`. Los datos en el formato viejo (por ruta de archivo) se siguen leyendo y se reescriben en el formato nuevo al guardar.
- Si el JATS cambia después de generar el HTML, la pestaña avisa que el HTML quedó desactualizado; no se regenera solo.
- Al borrar el JATS se borran el HTML y la tabla de citas de esa publicación.
- Compatibilidad: si una publicación no tiene JATS pero tiene el ajuste viejo `jatsParser::fullTextFileId`, se usa ese XML de Producción solo para lectura.

## ➗ Fórmulas

Se procesan `<disp-formula>` (sueltas en una sección o dentro de un párrafo) e `<inline-formula>` (en párrafos, listas, celdas de tablas y leyendas), con `<tex-math>` y/o `<mml:math>`, directas o dentro de `<alternatives>`. Si hay TeX se usa el TeX; si no, el MathML. La etiqueta (`<label>`, p. ej. «(1)») se muestra a la derecha de la fórmula.

- **HTML (página del artículo):** el TeX va entre `\( … \)` o `\[ … \]` y el MathML como `<math>`, dentro de elementos con la clase `jatsParser__formula`. Si el texto completo tiene fórmulas, la página carga MathJax 3 desde `cdn.jsdelivr.net` (`JatsParserPlugin::MATHJAX_URL`) y compone solo esos elementos. Sin acceso a ese CDN, el TeX queda legible como texto y el MathML lo dibuja el navegador.
- **PDF:** cada fórmula se dibuja como imagen vectorial (SVG) con la tipografía FreeSerif que trae mPDF, sin programas externos ni conexión (`JATSParser/src/JATSParser/Math`). El TeX queda como texto alternativo.
- **EPUB:** todas las fórmulas van en MathML, también las escritas en TeX (EPUB 3 lo admite y el capítulo se declara con la propiedad `mathml`).
- **TeX admitido:** fracciones, raíces, índices, sumatorias e integrales, delimitadores, matrices, `cases`, `aligned`, acentos, alfabetos, texto y los símbolos habituales. Si una fórmula tiene un comando que no se reconoce (por ejemplo, `\ce`), en PDF y EPUB se muestra su código TeX.
- Una `<disp-formula>` dentro de un `<p>` se muestra después de ese párrafo, como las figuras y tablas. Una fórmula que solo tenga una imagen (`<graphic>`) no se muestra.

## Plantillas del PDF

Además de `UNLP`, el plugin trae ocho plantillas. Se eligen en los ajustes del PDF y cada revista puede reemplazar sus archivos (logos, estilos o partes) desde la configuración de la plantilla, sin modificar las originales.

| Plantilla | Para qué |
|---|---|
| [Clásica](docs/plantillas/Clasica.png) | Una columna, todo centrado, con portada aparte |
| [Doble columna](docs/plantillas/DobleColumna.png) | Dos columnas; el texto empieza debajo de los datos del artículo |
| [Barra lateral](docs/plantillas/BarraLateral.png) | Franja de color en el borde de todas las páginas |
| [Continua](docs/plantillas/Continua.png) | Sin portada aparte, para artículos cortos |
| [Títulos al margen](docs/plantillas/TitulosAlMargen.png) | El texto en una columna ancha y los títulos de sección en el margen izquierdo |
| [Banda de color](docs/plantillas/BandaColor.png) | Bloque de color en la portada y franja en el encabezado |
| [Portada completa](docs/plantillas/PortadaCompleta.png) | Primera página a color pleno; los resúmenes van en la segunda |
| [Resúmenes en paralelo](docs/plantillas/ResumenesParalelos.png) | Los resúmenes, un idioma al lado del otro; el texto sigue debajo |

- Usan los colores de la página de SUMARC. Los colores y las tipografías de cada una están en su `palette.tpl`. Las piezas de la portada (título, autorías, resúmenes) son comunes y están en `templates/SUMARC/articleParts.tpl`.
- Para sumar una plantilla, copie una de estas carpetas con otro nombre y agregue su rótulo (`plugins.generic.jatsParser.pdf.template.<carpeta>`) en `locale/`.
- Para diseñar una con ayuda de una IA, use la [guía](docs/guia-plantillas-ia.md).
- **Límites:** los márgenes salen de los ajustes del plugin; mPDF no permite un texto alternativo de imágenes en el PDF; las plantillas se instalan con el plugin, todavía no desde un ZIP.

## 📅 Fechas en el PDF

- **Recibido:** fecha de envío.
- **Aceptado:** la última decisión «Aceptar» o «Aceptar y omitir la revisión». Si no hay (por ejemplo, con QuickSubmit), no se muestra.
- **Publicado:** fecha de publicación; no se muestra mientras la publicación no esté publicada.

## ⚙️ Ajustes

- **Estilo de citación:** si no se eligió ninguno, se usa el del módulo Citation Style Language y, si tampoco hay, APA; ese es el que aparece marcado en Preferencias.
- **Importar texto completo desde galeradas:** para cada envío en producción cuya última versión no esté publicada ni programada y no tenga JATS, copia la galerada XML del idioma principal como JATS de la publicación (con sus imágenes) y guarda su texto completo. Recorre todos los envíos de la revista en esa situación.
