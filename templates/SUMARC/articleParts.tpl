{**
 * Piezas de la portada, para usar desde cualquier plantilla:
 *
 *   {include file={$baseFunctions}}
 *   {include file={$articleParts}}
 *   {call name="articleTitles"}
 *
 * Cada pieza solo escribe lo que existe: sin DOI, sin fechas o sin resumen no queda ningún hueco. El aspecto se define
 * en frontpage.css con las clases "fp-...".
 *}

{* Espacio vertical dentro de una celda de tabla, donde mPDF no aplica los márgenes *}
{function name=gap}<div class="fp-gap">&nbsp;</div>{/function}

{* Nombre de la revista *}
{function name=journalName}
    {if isset($journal_title) && $journal_title}<div class="fp-journal">{$journal_title}</div>{/if}
{/function}

{* Vol. 8, Núm. 2, 2026, 45-62 *}
{function name=issueLine}
    {assign var="comma" value=""}
    <div class="fp-issue">{if $issue_volume}{if isset($translations.$locale_key.volume)}{$translations.$locale_key.volume} {/if}{$issue_volume}{assign var="comma" value=", "}{/if}{if $issue_number}{$comma}{if isset($translations.$locale_key.number)}{$translations.$locale_key.number} {/if}{$issue_number}{assign var="comma" value=", "}{/if}{if $issue_year}{$comma}{$issue_year}{assign var="comma" value=", "}{/if}{if $publication_pages}{$comma}{$publication_pages}{/if}</div>
{/function}

{* Sección de la revista: "Artículos" *}
{function name=sectionName}
    {if isset($section_title) && $section_title}<div class="fp-section">{$section_title}</div>{/if}
{/function}

{function name=doiLink}
    {if isset($doi) && $doi}<div class="fp-doi"><a class="fp-link" href="https://doi.org/{$doi}">https://doi.org/{$doi}</a></div>{/if}
{/function}

{* ISSN y dirección de la revista *}
{function name=issnLine}
    {if isset($online_issn) && $online_issn}<div class="fp-issn">ISSN {$online_issn}</div>{/if}
    {if isset($journal_url) && $journal_url}<div class="fp-url"><a class="fp-link" href="{$journal_url}">{$journal_url}</a></div>{/if}
{/function}

{* Fechas de recepción, aceptación y publicación; separator: texto o etiqueta entre una y otra *}
{function name=articleDates separator=" · "}
    {assign var="between" value=""}
    {if $date_submitted || $date_accepted || $date_published}
        <div class="fp-dates">{if $date_submitted && isset($translations.$locale_key.received)}{$translations.$locale_key.received}: {$date_submitted}{assign var="between" value=$separator}{/if}{if $date_accepted && isset($translations.$locale_key.accepted)}{$between nofilter}{$translations.$locale_key.accepted}: {$date_accepted}{assign var="between" value=$separator}{/if}{if $date_published && isset($translations.$locale_key.published)}{$between nofilter}{$translations.$locale_key.published}: {$date_published}{/if}</div>
    {/if}
{/function}

{* Título y subtítulo en el idioma del PDF y, debajo, los de los otros idiomas *}
{function name=articleTitles}
    <h1 class="fp-title">{if isset($prefixes.$locale_key) && $prefixes.$locale_key}{$prefixes.$locale_key} {/if}{if isset($titles.$locale_key) && $titles.$locale_key}{$titles.$locale_key}{else}{$article_title}{/if}</h1>
    {if isset($subtitles.$locale_key) && $subtitles.$locale_key}<div class="fp-subtitle">{$subtitles.$locale_key}</div>{/if}
    {foreach from=$lang_keys item=key}
        {if $locale_key != $key && isset($titles.$key) && $titles.$key}
            <div class="fp-title-other">{if isset($prefixes.$key) && $prefixes.$key}{$prefixes.$key} {/if}{$titles.$key}{if isset($subtitles.$key) && $subtitles.$key}: {$subtitles.$key}{/if}</div>
        {/if}
    {/foreach}
{/function}

{* Nombre de una autoría: usa el idioma del artículo *}
{function name=authorName author=[]}{if isset($author.givenName.$article_locale_key)}{$author.givenName.$article_locale_key}{/if}{if isset($author.familyName.$article_locale_key)} {$author.familyName.$article_locale_key}{/if}{/function}

{function name=orcidIcon author=[]}{if isset($author.orcid) && $author.orcid} <a href="{$author.orcid}"><img src="{$orcid_logo.white_bg}" class="fp-orcid"></a>{/if}{/function}

{* Ícono de ROR, con enlace a la ficha de la institución *}
{function name=rorIcon ror=""}{if $ror && isset($ror_logo)} <a href="{$ror}"><img src="{$ror_logo}" class="fp-ror"></a>{/if}{/function}

{* Afiliaciones de una autoría, separadas por punto y coma. showRor=false sobre un fondo de color: el ícono tiene fondo blanco *}
{function name=authorAffiliation author=[] showRor=true}{if isset($author.affiliations) && $author.affiliations}{foreach from=$author.affiliations item=affiliation name=affiliations}{if isset($affiliation.name.$locale_key)}{$affiliation.name.$locale_key}{elseif isset($affiliation.name.$article_locale_key)}{$affiliation.name.$article_locale_key}{/if}{if $showRor}{call name="rorIcon" ror=$affiliation.ror}{/if}{if !$smarty.foreach.affiliations.last}; {/if}{/foreach}{elseif isset($author.affiliation.$locale_key) && $author.affiliation.$locale_key}{$author.affiliation.$locale_key}{elseif isset($author.affiliation.$article_locale_key)}{$author.affiliation.$article_locale_key}{/if}{/function}

{* Una autoría por bloque: nombre, ORCID, afiliación y correo. inCell=true si va dentro de una celda de tabla *}
{function name=authorBlocks showEmail=true inCell=false}
    <div class="fp-authors">
        {foreach from=$authors item=author}
            <div class="fp-author">
                <div class="fp-author-name">{call name="authorName" author=$author}{call name="orcidIcon" author=$author}</div>
                <div class="fp-author-affiliation">{call name="authorAffiliation" author=$author}</div>
                {if $showEmail && isset($author.email) && $author.email}<div class="fp-author-email"><a class="fp-link" href="mailto:{$author.email}">{$author.email}</a></div>{/if}
                {if $inCell}{call name="gap"}{/if}
            </div>
        {/foreach}
    </div>
{/function}

{* Todos los nombres en una línea, numerados; las afiliaciones van aparte, con authorNotes. showOrcid=false sobre un fondo de
   color: el ícono tiene fondo blanco y PDF/A no admite transparencias *}
{function name=authorNames showOrcid=true}
    <div class="fp-author-names">{foreach from=$authors item=author name=names}{call name="authorName" author=$author}<sup>{$smarty.foreach.names.iteration}</sup>{if $showOrcid}{call name="orcidIcon" author=$author}{/if}{if !$smarty.foreach.names.last}, {/if}{/foreach}</div>
{/function}

{function name=authorNotes showEmail=true showRor=true}
    <div class="fp-author-notes">
        {foreach from=$authors item=author name=notes}
            <div class="fp-author-note"><sup>{$smarty.foreach.notes.iteration}</sup> {call name="authorAffiliation" author=$author showRor=$showRor}{if $showEmail && isset($author.email) && $author.email} <a class="fp-link" href="mailto:{$author.email}">{$author.email}</a>{/if}</div>
        {/foreach}
    </div>
{/function}

{* Resumen y palabras clave de un idioma *}
{function name=abstractIn key=""}
    {if isset($abstract_texts.$key) && $abstract_texts.$key}
        <div class="fp-abstract">
            <div class="fp-abstract-title">{if isset($translations.$key.abstract)}{$translations.$key.abstract}{/if}</div>
            <div class="fp-abstract-text">{$abstract_texts.$key nofilter}</div>
            {if isset($keywords_texts.$key) && $keywords_texts.$key}
                <div class="fp-keywords"><span class="fp-keywords-title">{if isset($translations.$key.keywords)}{$translations.$key.keywords}{/if}:</span> {foreach from=$keywords_texts.$key item=keyword name=keywords}{$keyword}{if !$smarty.foreach.keywords.last}, {/if}{/foreach}</div>
            {/if}
        </div>
    {/if}
{/function}

{* Resumen en el idioma del PDF *}
{function name=mainAbstract}
    {call name="abstractIn" key=$locale_key}
{/function}

{* Resúmenes en los otros idiomas *}
{function name=otherAbstracts}
    {foreach from=$lang_keys item=key}
        {if $locale_key != $key}{call name="abstractIn" key=$key}{/if}
    {/foreach}
{/function}

{* inCell=true: el logo va en su propia línea, para una celda angosta *}
{function name=licenseLine inCell=false}
    {if isset($license_url) && $license_url}
        <div class="fp-license">{if isset($license_logo) && $license_logo}<a href="{$license_url}"><img src="{$license_logo}" class="fp-license-logo"></a>{if $inCell}<br>{else} {/if}{/if}{if isset($translations.$locale_key.license_text)}<a class="fp-link" href="{$license_url}">{$translations.$locale_key.license_text}</a>{/if}</div>
    {/if}
{/function}

{* Logos: si la plantilla no trae el archivo, no se escribe nada *}
{function name=journalLogo}
    {if isset($journal_logo) && $journal_logo}<img src="{$journal_logo}" class="fp-journal-logo">{/if}
{/function}

{function name=institutionLogo}
    {if isset($institution_logo) && $institution_logo}<img src="{$institution_logo}" class="fp-institution-logo">{/if}
{/function}
