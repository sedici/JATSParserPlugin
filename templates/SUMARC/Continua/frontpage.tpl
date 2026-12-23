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
            <td style="width: 70%; text-align: left;">{call name="journalName"}{call name="issueLine"}</td>
            <td style="width: 30%; text-align: right;">{call name="journalLogo"}</td>
        </tr>
    </table>

    {call name="sectionName"}
    {call name="articleTitles"}
    {call name="authorNames"}
    {call name="authorNotes"}

    {call name="mainAbstract"}
    {call name="otherAbstracts"}
    <div class="fp-end">
        {call name="doiLink"}
        {call name="articleDates"}
        {call name="licenseLine"}
    </div>
</div>
