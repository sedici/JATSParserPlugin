# How the plugin works

## Source of the text

The plugin always reads the JATS XML of the publication (the *JATS XML* tab of OJS 3.5).

- **Primary language:** the main article (`front`, `body` and `back` of `/article`).
- **Other languages:** the `<sub-article article-type="translation">` with that `xml:lang`.
- A language with neither appears as not available in the *Full Text* tab.

Before rendering, a temporary XML is built for each language. For the primary language it is the document without its sub-articles. For a translation it is an article with:

- the `front` of the main article, with the title, abstract, keywords and categories of the translation's `front-stub`;
- the `body` of the translation;
- the reference list of the main article plus the `back` of the translation.

Other details:

- The file is looked up in each use, so it still works after a new version of the publication is created.
- Images are the dependent files of the JATS XML.
- In-text citations are stored in `jatsParser::citationTableData[locale]` as `{xrefId: text}`. Data in the previous format, indexed by file path, is still read and is rewritten when saved.
- The citation table of the form has one row per language that has an article (`PublicationJATSUploadForm`), each with its own modal. `app/citationTable.js` saves all of them.
- Deleting the JATS XML deletes the HTML and the in-text citations of that publication.
- A publication without JATS XML that has the old `jatsParser::fullTextFileId` setting uses that production file, read-only.

## Import from galleys

*Import full-text from galleys*, in the plugin settings, goes through every submission in production of the journal. If its latest version is not published or scheduled and has no JATS XML, it copies the XML galley in the primary language, with its images, as the JATS XML of the publication and saves its full text.

## Formulas

`<disp-formula>` and `<inline-formula>` are read with `<tex-math>`, `<mml:math>` or both, directly or inside `<alternatives>`. TeX is preferred. The `<label>` is placed to the right of the formula.

| Output | How formulas are shown |
|---|---|
| HTML | MathJax 3, loaded from `cdn.jsdelivr.net` only in articles with formulas. Without it, TeX remains readable as text and the browser renders MathML |
| PDF | Vector images drawn in PHP with the FreeSerif font of mPDF, without external programs |
| EPUB | MathML, converted from TeX when needed |

Supported TeX: fractions, roots, sub- and superscripts, sums and integrals, delimiters, matrices, `cases`, `aligned`, accents, alphabets, text and common symbols.

A `<disp-formula>` inside a `<p>` is shown after that paragraph, like figures and tables.

## Dates in the PDF

| Date | Source |
|---|---|
| Received | Submission date |
| Accepted | Last *Accept* or *Accept and Skip Review* decision; omitted if there is none |
| Published | Publication date; omitted until the publication is published |

## Citation style

If the journal has not chosen a style, the plugin uses the one of the Citation Style Language plugin and, failing that, APA.

## Adding a PDF template

1. Copy a folder of `templates/SUMARC/` with another name.
2. Add its label, `plugins.generic.jatsParser.pdf.template.<folder>`, to the files in `locale/`.
3. Change its files. Colours and fonts are in `palette.tpl`. The parts of the cover (title, authors, abstracts) are shared and are in `templates/SUMARC/articleParts.tpl`.

Margins come from the plugin settings, not from the template.
