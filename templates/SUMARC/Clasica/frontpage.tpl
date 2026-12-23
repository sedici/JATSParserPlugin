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
    <table class="fp-top">
        <tr>
            <td style="width: 50%; text-align: left;">{call name="journalLogo"}</td>
            <td style="width: 50%; text-align: right;">{call name="institutionLogo"}</td>
        </tr>
    </table>
    <div class="fp-line">{call name="journalName"}{call name="issueLine"}{call name="issnLine"}</div>

    {call name="articleTitles"}
    {if $authors|@count > 5}
        <div class="fp-center">{call name="authorNames"}{call name="authorNotes"}</div>
    {else}
        {call name="authorBlocks"}
    {/if}
    <div class="fp-center">{call name="doiLink"}{call name="articleDates"}</div>

    <div class="fp-abstracts">
        {call name="mainAbstract"}
        {call name="otherAbstracts"}
    </div>
    <div class="fp-center">{call name="licenseLine"}</div>
</div>
