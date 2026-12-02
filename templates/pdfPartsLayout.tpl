{**
 * templates/pdfPartsLayout.tpl
 *
 * Copyright (c) 2017-2026 SEDICI / Vitalii Bezsheiko
 * Distributed under the GNU GPL v3.
 *
 * Minimal OJS backend page for the PDF template parts settings: OJS styles and scripts, and the
 * Vue app only for the OJS dialogs (the form stays outside the app, as plain HTML).
 *}
<!DOCTYPE html>
<html lang="{$currentLocale|replace:"_":"-"}" xml:lang="{$currentLocale|replace:"_":"-"}">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset={$defaultCharset|escape}" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>{$pageTitle|strip_tags|escape}</title>
	{load_header context="backend"}
	{load_stylesheet context="backend"}
	{load_script context="backend"}
	<style type="text/css">
		[v-cloak] { display: none; }
		body { background: #ddd; }
	</style>
</head>
<body dir="{$currentLocaleLangDir|escape|default:"ltr"}">
	<div id="app" class="app" v-cloak>
		<modal-manager></modal-manager>
	</div>

	{block name="page"}{/block}

	<script type="text/javascript">
		pkp.registry.init('app', 'Page', {ldelim}{rdelim});
	</script>
</body>
</html>
