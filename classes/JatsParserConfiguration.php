<?php

namespace APP\plugins\generic\jatsParser;

/**
 * @file plugins/generic/jatsParser/classes/JatsParserConfiguration.php
 *
 * Copyright (c) 2017-2026 Vitalii Bezsheiko / SEDICI
 * Distributed under the GNU GPL v3.
 *
 * @class JatsParserConfiguration
 *
 * @brief Configuration for the output strategies of the JATSParser library with a fixed XML path.
 *
 * The output strategies of the library (HTML/PDF/EPUB) look up the SubmissionFile by id and call
 * setXmlFilePath() with its path. With the JATS of the publication that file contains every language
 * (main article + sub-articles), so the plugin locks the path to the per-language XML it extracted; the
 * citation table lookup made by the library (TableHTML) then works on the right language.
 */

use JATSParser\PDF\PDFConfig\Configuration;

class JatsParserConfiguration extends Configuration
{
	private ?string $lockedXmlFilePath = null;

	public function lockXmlFilePath(string $path): void
	{
		$this->lockedXmlFilePath = $path;
		parent::setXmlFilePath($path);
	}

	public function setXmlFilePath(?string $path): void
	{
		parent::setXmlFilePath($this->lockedXmlFilePath ?? $path);
	}
}
