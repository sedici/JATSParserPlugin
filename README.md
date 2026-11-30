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

Desde OJS 3.5 el plugin ya no pide elegir un XML de la etapa de Producción por idioma. Siempre lee el **JATS de la publicación** (pestaña JATS de OJS), que generan docxConverter/Texture y completa el enriquecedor:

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
