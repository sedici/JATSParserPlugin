{include file={$baseFunctions}}
{include file={$articleParts}}
{include file={$palette}}

<style>
  {include file={$frontpage_css}}
  {include file={$header_css}}
  {include file={$footer_css}}
  {if isset($custom_css) && $custom_css}{include file={$custom_css}}{/if}
</style>

<div class="fp">
    {call name="journalName"}
    {call name="issueLine"}
    {call name="issnLine"}

    <div class="fp-heading">
        {call name="articleTitles"}
        {call name="authorNames"}
        {call name="authorNotes"}
    </div>

    {call name="mainAbstract"}
    {call name="otherAbstracts"}

    {call name="doiLink"}
    {call name="articleDates"}
    {call name="licenseLine"}
</div>
