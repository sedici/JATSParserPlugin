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

    <div class="fp-heading">
        {call name="journalName"}
        {call name="issueLine"}
    </div>

    {call name="articleTitles"}
    {call name="authorNames"}
    {call name="authorNotes"}

    {* Resúmenes de a dos por fila: primero el del idioma del PDF. Cada fila es una tabla para que pueda pasar a otra página *}
    {assign var="side" value=1}
    <table class="fp-parallel"><tr>
        <td class="fp-left">{call name="mainAbstract"}</td>
        {foreach from=$lang_keys item=key}
            {if $key != $locale_key && isset($abstract_texts.$key) && $abstract_texts.$key}
                {if $side == 2}</tr></table><table class="fp-parallel"><tr>{assign var="side" value=0}{/if}
                <td class="{if $side == 0}fp-left{else}fp-right{/if}">{call name="abstractIn" key=$key}</td>
                {assign var="side" value=$side+1}
            {/if}
        {/foreach}
        {if $side == 1}<td class="fp-empty"></td>{/if}
    </tr></table>

    <div class="fp-end">
        {call name="doiLink"}
        {call name="articleDates"}
        {call name="issnLine"}
        {call name="licenseLine"}
    </div>
</div>
