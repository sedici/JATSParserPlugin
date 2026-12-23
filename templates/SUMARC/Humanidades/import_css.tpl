{include file={$baseFunctions}}
{include file={$palette}}

{* Última parte: vuelve a cargar los estilos del encabezado y del pie, que se escriben al cerrar cada página *}
<style>
  {include file={$header_css}}
  {include file={$footer_css}}
  {if isset($custom_css) && $custom_css}{include file={$custom_css}}{/if}
</style>
