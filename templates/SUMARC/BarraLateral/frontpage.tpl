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
    {* La barra es una celda de tabla: una tabla no puede seguir en otra página, por eso los resúmenes en otros idiomas van debajo *}
    <table class="fp-layout">
        <tr>
            <td class="fp-side">
                {call name="journalLogo"}
                {call name="gap"}
                {call name="journalName"}{call name="issueLine"}{call name="sectionName"}
                {call name="gap"}
                {call name="issnLine"}
                {call name="gap"}
                {call name="doiLink"}
                {call name="gap"}
                {call name="articleDates" separator="<br>"}
                {call name="gap"}
                {call name="licenseLine" inCell=true}
                {call name="gap"}
                {call name="institutionLogo"}
            </td>
            <td class="fp-main">
                {call name="articleTitles"}
                {call name="gap"}
                {if $authors|@count > 5}
                    {call name="authorNames"}
                    {call name="gap"}
                {else}
                    {call name="authorBlocks" inCell=true}
                {/if}
                {call name="mainAbstract"}
            </td>
        </tr>
    </table>
    {if $authors|@count > 5}{call name="authorNotes"}{/if}
    {call name="otherAbstracts"}
</div>
