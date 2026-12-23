{include file={$baseFunctions}}
{include file={$palette}}

<style>
  {include file={$footnotes_css}}
  {if isset($custom_css) && $custom_css}{include file={$custom_css}}{/if}
</style>

<div class="section-gap">&nbsp;</div>
<h2 class="footnotes-title">{if isset($translations.$locale_key.footnotes)}{$translations.$locale_key.footnotes}{/if}</h2>
