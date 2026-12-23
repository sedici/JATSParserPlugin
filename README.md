# JATSParser Plugin for OJS

Turns the JATS XML of a publication into HTML for the article page and into PDF and EPUB galleys, in every language the file contains.

This is the SEDICI fork of [Vitaliy-1/JATSParserPlugin](https://github.com/Vitaliy-1/JATSParserPlugin). It adds PDF templates that each journal can customize, EPUB galleys, translations, formulas and an editor for in-text citations.

| Classic | Two columns | Full cover |
|---|---|---|
| ![First page of the Classic template](docs/plantillas/Clasica.png) | ![First page of the two-column template](docs/plantillas/DobleColumna.png) | ![First page of the Full cover template](docs/plantillas/PortadaCompleta.png) |

## Compatibility

| OJS | Branch |
|---|---|
| 3.5 | `migrate/to-ojs3-5` |
| 3.4 | `stable-3_4` |
| 3.3 | `stable-3_3` |

The rest of this document describes the OJS 3.5 version.

## Requirements

- OJS 3.5 and PHP 8.2 or later, with the `gd`, `intl`, `mbstring`, `simplexml` and `zip` extensions.
- [Composer](https://getcomposer.org/).

## Installation

The folder must be named `jatsParser`. From the OJS root directory:

```bash
git clone --recurse-submodules -b migrate/to-ojs3-5 https://github.com/sedici/JATSParserPlugin.git plugins/generic/jatsParser
composer install --no-dev --working-dir=plugins/generic/jatsParser/JATSParser
php lib/pkp/tools/installPluginVersion.php plugins/generic/jatsParser/version.xml
```

mPDF 8.1.3 declares support up to PHP 8.2. With a later version, add `--ignore-platform-req=php+` to the `composer install` command.

Then enable **JATSParser Plugin** in *Settings > Website > Plugins*.

## Usage

1. Add the JATS XML of the publication in *Publication > JATS XML*. [docxConverter](https://github.com/sedici/docxConverter) can create it from a DOCX.
2. Open *Publication > Full Text*. It lists the languages found in the file.
3. If the citation style needs it, review the text of the in-text citations in *Citation Assignment*.
4. Select HTML, PDF or EPUB for each language and save.

Each time a PDF or EPUB is generated, a new galley is created. If the JATS XML changes later, the tab warns that the HTML is out of date; it is not regenerated automatically.

## Configuration

| Setting | Where |
|---|---|
| Citation style, and import of full text from existing XML galleys | *Settings* of the plugin |
| PDF template and margins | *PDF Settings* |
| Logos, styles and layout of a template | *PDF Template Settings* |

The available citation styles are ABNT, ACM, ACS Nano, APA, Chicago (author-date), Harvard, IEEE, MLA, Turabian and Vancouver, plus any other style of the [CSL repository](https://github.com/citation-style-language/styles).

## PDF templates

Nine templates are included. A journal can replace the logos, CSS or Smarty files of a template from the OJS interface. The original files are not modified.

| Template | Layout |
|---|---|
| UNLP | Universidad Nacional de La Plata |
| [Classic](docs/plantillas/Clasica.png) | One column, centred, with a cover page |
| [Two columns](docs/plantillas/DobleColumna.png) | Two columns, below the article data |
| [Sidebar](docs/plantillas/BarraLateral.png) | A coloured strip on the edge of every page |
| [Continuous](docs/plantillas/Continua.png) | No separate cover; the text follows the abstract |
| [Side headings](docs/plantillas/TitulosAlMargen.png) | Section titles in the left margin |
| [Color band](docs/plantillas/BandaColor.png) | Title on a block of colour |
| [Full cover](docs/plantillas/PortadaCompleta.png) | Cover in full colour; abstracts on the second page |
| [Parallel abstracts](docs/plantillas/ResumenesParalelos.png) | Abstracts side by side |

To design a variant with an AI assistant, give it the [template guide](docs/guia-plantillas-ia.md) (in Spanish).

## Known limitations

- PDF files have no alternative text for images, because mPDF does not support it.
- A formula with a TeX command that is not recognized is printed as TeX code in PDF and EPUB. A formula that only has an image is not shown.
- Formulas on the article page need access to `cdn.jsdelivr.net`, from where MathJax is loaded.
- New templates have to be added to the plugin folder. They cannot be installed from the OJS interface.

## Documentation

- [How the JATS XML is read, formulas, dates and how to add a template](docs/how-it-works.md)
- [Guide to design a PDF template with an AI assistant](docs/guia-plantillas-ia.md) (in Spanish)

## Part of SUMARC

[SUMARC](https://portalderevistas.unlp.edu.ar/sumarc) is the set of OJS plugins that [PREBI-SEDICI](https://prebi-sedici.unlp.edu.ar/) (Universidad Nacional de La Plata) uses to publish articles from a single JATS XML file. In OJS 3.5 that file is the JATS XML of the publication, and every plugin reads or writes it.

| Plugin | Role |
|---|---|
| [docxConverter](https://github.com/sedici/docxConverter) | Converts the DOCX of a submission to JATS XML |
| [texture](https://github.com/sedici/texture) | Edits the JATS XML in the browser |
| [XMLMetadataBuilder](https://github.com/sedici/XMLMetadataBuilder) | Writes the OJS metadata into the JATS XML |
| **JATSParserPlugin** (this repository) | Produces the HTML, PDF and EPUB versions |
| scieloAdapter | Exports packages for SciELO (repository not public) |

## Support

Report problems in the [issue tracker](https://github.com/sedici/JATSParserPlugin/issues). Include the OJS and PHP versions, the PHP error and, if possible, the JATS XML.

## Credits and license

Created by Vitaliy Bezsheiko. This fork is maintained by PREBI-SEDICI, Universidad Nacional de La Plata.

Distributed under the GNU GPL v3. See [LICENSE](LICENSE).
