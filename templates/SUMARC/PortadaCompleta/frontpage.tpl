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
    <div class="fp-cover-logo">{call name="journalLogo"}</div>
    {call name="journalName"}
    {call name="issueLine"}

    <div class="fp-cover">
        {call name="sectionName"}
        {call name="articleTitles"}
    </div>

    {call name="authorNames" showOrcid=false}
    {call name="authorNotes" showEmail=false showRor=false}
</div>
