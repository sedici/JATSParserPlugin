{include file={$baseFunctions}}
{include file={$articleParts}}
{include file={$palette}}

<style>
  {include file={$abstract_css}}
  {include file={$body_css}}
  {if isset($custom_css) && $custom_css}{include file={$custom_css}}{/if}
</style>

{* A continuación, el plugin escribe el artículo dentro de <div class="article-body"> *}
<pagebreak />

{* Resúmenes: van acá, y no en la portada, para que empiecen en la segunda página *}
<div class="fp">
    {call name="mainAbstract"}
    {call name="otherAbstracts"}
    <div class="fp-end">
        {call name="authorNames"}
        {call name="authorNotes"}
        {call name="doiLink"}
        {call name="articleDates"}
        {call name="issnLine"}
        {call name="licenseLine"}
    </div>
</div>
