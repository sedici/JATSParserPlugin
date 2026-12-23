{include file={$baseFunctions}}
{include file={$palette}}

<style>
  {include file={$body_css}}
  {if isset($custom_css) && $custom_css}{include file={$custom_css}}{/if}
</style>

{* A continuación, el plugin escribe el artículo dentro de <div class="article-body"> *}
<columns column-count="2" column-gap="7" vAlign="" />
