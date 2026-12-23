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
    <div class="fp-band">
        {call name="journalLogo"}
        <div class="fp-band-text">{call name="journalName"}{call name="issueLine"}{call name="issnLine"}{call name="doiLink"}</div>
        {call name="articleTitles"}
    </div>

    {if $authors|@count > 5}
        {call name="authorNames"}
        {call name="authorNotes"}
    {else}
        {call name="authorBlocks"}
    {/if}

    {call name="mainAbstract"}
    {call name="otherAbstracts"}

    <table class="fp-top fp-end">
        <tr>
            <td style="width: 65%; text-align: left;">{call name="articleDates"}{call name="licenseLine"}</td>
            <td style="width: 35%; text-align: right;">{call name="institutionLogo"}</td>
        </tr>
    </table>
</div>
