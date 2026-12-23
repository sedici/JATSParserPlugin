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
            <td style="width: 60%; text-align: left;">{call name="journalName"}{call name="issueLine"}{call name="issnLine"}</td>
            <td style="width: 40%; text-align: right;">{call name="journalLogo"}</td>
        </tr>
    </table>

    <div class="fp-heading">
        {call name="articleTitles"}
        {call name="authorBlocks"}
    </div>

    {call name="mainAbstract"}
    {call name="otherAbstracts"}

    <div class="fp-end">
        {call name="doiLink"}
        {call name="articleDates"}
        {call name="licenseLine"}
    </div>
</div>
