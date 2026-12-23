{include file={$baseFunctions}}
{include file={$palette}}

<style>
  {include file={$references_css}}
  {if isset($custom_css) && $custom_css}{include file={$custom_css}}{/if}
</style>

<div class="section-gap">&nbsp;</div>
<h2 class="references-title">{if isset($translations.$locale_key.references)}{$translations.$locale_key.references}{/if}</h2>
