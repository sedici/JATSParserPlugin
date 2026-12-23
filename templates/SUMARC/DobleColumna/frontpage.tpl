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
    <table class="fp-top fp-masthead">
        <tr>
            <td style="width: 34%; text-align: left;">{call name="journalLogo"}</td>
            <td style="width: 66%; text-align: right;">{call name="journalName"}{call name="issueLine"}{call name="issnLine"}{call name="doiLink"}</td>
        </tr>
    </table>

    {call name="articleTitles"}
    {call name="authorNames"}
    {call name="authorNotes"}
    {call name="articleDates"}

    <div class="fp-abstracts">
        {call name="mainAbstract"}
        {call name="otherAbstracts"}
    </div>
    {call name="licenseLine"}
</div>
