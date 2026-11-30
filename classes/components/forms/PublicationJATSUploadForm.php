<?php

namespace APP\plugins\generic\jatsParser;

require_once __DIR__ . "/TableHTML.php";
require_once __DIR__ . '/../../daos/CustomPublicationSettingsDAO.php';
require_once __DIR__ . '/../../PublicationJatsSource.php';
require_once __DIR__ . '/../../CitationTableData.php';
require_once __DIR__ . '/CitationStyles/Core/CslCategoryDetector.php';

use PKP\components\forms\CitationStyles\Core\CslCategoryDetector;
use JATSParser\PDF\PDFConfig\Configuration;
use PKP\components\forms\TableHTML;
use PKP\components\forms\FieldHTML;
use PKP\components\forms\FormComponent;
use PKP\components\forms\FieldOptions;
use JATSParser\Body\Document as JATSDocument;
use JATSParser\HTML\Document as HTMLDocument;
use PKP\plugins\PluginRegistry;
use APP\core\Application;

if (!defined('FORM_PUBLICATION_JATS_FULLTEXT')) {
	define("FORM_PUBLICATION_JATS_FULLTEXT", "jatsUpload");
}

class PublicationJATSUploadForm extends FormComponent {
	/** @copydoc FormComponent::$id */
	public $id = FORM_PUBLICATION_JATS_FULLTEXT;

	/** @copydoc FormComponent::$method */
	public $method = 'PUT';

	public $successMessage = '';

	/**
	 * Constructor
	 *
	 * @param $action string URL to submit the form to
	 * @param $locales array Supported locales [['key' => ..., 'label' => ...]]
	 * @param $publication \Publication publication to change settings for
	 * @param $jatsSource PublicationJatsSource resolver of the publication JATS (main article / translations)
	 */
	public function __construct($action, $locales, $publication, PublicationJatsSource $jatsSource) {
		$this->action = $action;
		$this->successMessage = __('plugins.generic.jatsParser.publication.jats.fulltext.success');
		$this->locales = $locales;

		$localeKeys = array_map(fn ($locale) => $locale['key'], $locales);
		$availability = $jatsSource->getAvailability($localeKeys);
		$availableLocales = array_keys(array_filter($availability, fn ($item) => !empty($item['kind'])));

		$pdfOptions = [];
		$epubOptions = [];
		foreach ($localeKeys as $locale) {
			// Only the languages present in the JATS can be generated
			$isAvailable = in_array($locale, $availableLocales, true);
			$pdfOptions[$locale] = $isAvailable ? [[
				'value' => true,
				'label' => __('plugins.generic.jatsParser.publication.jats.pdf.checkboxLabel')
			]] : [];
			$epubOptions[$locale] = $isAvailable ? [[
				'value' => true,
				'label' => __('plugins.generic.jatsParser.publication.jats.epub.checkboxLabel')
			]] : [];
		}

		$plugin = PluginRegistry::getPlugin('generic', 'jatsparserplugin'); /* @var $plugin JATSParserPlugin */
		$context = Application::get()->getRequest()->getContext();
		$convertToPdf = $plugin->getSetting($context->getId(), 'convertToPdf');
		$citationStyle = $plugin->getSetting($context->getId(), 'citationStyle') ?: 'apa';

		// SECTION 1: Source XML = JATS of the publication, status of each language
		$this->addField(new FieldHTML('jatsSourceStatus', [
			'description' => $this->getSourceStatusHtml($locales, $availability, $jatsSource),
		]));

		if (!empty($availableLocales)) {
			// Preload existing citation table data for all locales and register as hidden field
			$customPublicationSettingsDao = new CustomPublicationSettingsDAO();
			$citationTableValues = [];
			foreach ($localeKeys as $loc) {
				$existing = $customPublicationSettingsDao->getSetting($publication->getId(), 'jatsParser::citationTableData', $loc);
				if (!empty($existing)) {
					$citationTableValues[$loc] = CitationTableData::toJson($existing);
				}
			}
			$this->addHiddenField('jatsParser::citationTableData', (object)$citationTableValues);

			// SECTION 2: Citations Table (main article, primary language of the publication)
			$locale_key = $jatsSource->getPrimaryLocale();
			$selectedSource = $locale_key !== '' ? $jatsSource->resolve($locale_key) : null;
			if (!$selectedSource) {
				// No main article (e.g. legacy data only for another language): use the first available locale
				foreach ($availableLocales as $loc) {
					$selectedSource = $jatsSource->resolve($loc);
					if ($selectedSource) {
						$locale_key = $loc;
						break;
					}
				}
			}

			$stage2Title = __('plugins.generic.jatsParser.publication.jats.group.citations');
			$stage2Description = __('plugins.generic.jatsParser.publication.jats.citations.cardDescription');

			if (!$selectedSource) {
				// The main article is not available
				$cardHtml = '
				<div class="jats-citation-stage-card">
					<div class="jats-citation-stage-title">
						' . $stage2Title . '
					</div>
					<div class="jats-citation-stage-description">
						' . $stage2Description . '
					</div>
					<div class="pkp_notification" style="margin: 0; font-weight: normal; text-transform: none;">
						<div class="notifyInfo">
							<span class="title">' . __('common.notice') . '</span>
							<span class="description">' . __('plugins.generic.jatsParser.publication.jats.citations.noMainArticle') . '</span>
						</div>
					</div>
				</div>';

				$this->addField(new FieldHTML("citationTableEmptyNotice", [
					'description' => $cardHtml,
				]));
			} else {
				// Show citation table for all styles that have more than one citation form.
				// Numeric styles (IEEE, Vancouver, etc.) are excluded because they only produce one form (e.g. [1]).
				if ($citationStyle && CslCategoryDetector::hasMultipleCitationForms($citationStyle)) {
					$absolutePath = $selectedSource['path'];

					if ($absolutePath) {
						$selectedFileName = $this->getSourceLabel($selectedSource, $locale_key, $locales);

						$customPublicationSettingsDao = new CustomPublicationSettingsDAO();
						$customCitationData = $customPublicationSettingsDao->getSetting($publication->getId(), 'jatsParser::citationTableData', $locale_key);

						$tableHTML = new TableHTML($citationStyle, $absolutePath, $customCitationData, $publication, $locale_key, $selectedFileName);
						$tableContent = $tableHTML->getHtml();

						$hasCitationsInXml = $tableHTML->hasCitations();
						$xmlBadgeHeader = '<span class="citation-selected-xml-badge" data-current-xml="' . htmlspecialchars($selectedFileName) . '" style="display: inline-flex; align-items: center; gap: 6px; background-color: #ffffff; color: #344054; border: 1px solid #d0d5dd; padding: 3px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: 500;" title="' . htmlspecialchars($selectedFileName) . '">
							<span class="fa fa-file-code-o" style="color: #006798; font-size: 0.85rem;" aria-hidden="true"></span>
							<strong class="citation-selected-xml-name" style="color: #101828; font-weight: 600; max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">' . htmlspecialchars($selectedFileName) . '</strong>
						</span>';

						if (!$hasCitationsInXml) {
							// El XML no contiene citas ni referencias para mapear
							$innerBody = '
							<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
								<div style="display: flex; align-items: center; flex-wrap: wrap; gap: 8px;">
									' . $xmlBadgeHeader . '
									<span style="display: inline-block; background-color: #eef5fa; color: #006798; border: 1px solid #cce2f0; padding: 3px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: 600;">'
										. __('plugins.generic.jatsParser.publication.jats.citations.styleLabel') . ': ' . strtoupper(htmlspecialchars($citationStyle)) .
									'</span>
								</div>
							</div>
							<div class="pkp_notification" style="margin: 8px 0 0 0; font-weight: normal; text-transform: none;">
								<div class="notifyInfo">
									<span class="title">' . __('common.notice') . '</span>
									<span class="description">' . __('plugins.generic.jatsParser.publication.jats.citations.noCitationsInXml', ['file' => htmlspecialchars($selectedFileName)]) . '</span>
								</div>
							</div>';
						} else {
							$innerBody = '
							<div class="jats-citation-stage-row">
								' . $tableContent . '
								<div class="jats-citation-stage-badges">
									' . $xmlBadgeHeader . '
									<span class="jats-citation-style-badge">'
										. __('plugins.generic.jatsParser.publication.jats.citations.styleLabel') . ': ' . strtoupper(htmlspecialchars($citationStyle)) .
									'</span>
								</div>
							</div>';
						}

						$cardHtml = '
						<div class="jats-citation-stage-card">
							<div class="jats-citation-stage-title">
								' . $stage2Title . '
							</div>
							<div class="jats-citation-stage-description">
								' . $stage2Description . '
							</div>
							' . $innerBody . '
						</div>';

						$this->addField(new FieldHTML("citationTable", [
							'description' => $cardHtml,
						]));
					}
				} else {
					$notSupportedNotice = '
					<div class="jats-citation-stage-card">
						<div class="jats-citation-stage-title">
							' . $stage2Title . '
						</div>
						<div class="pkp_notification" style="margin: 0; font-weight: normal; text-transform: none;">
							<div class="notifyWarning">
								<span class="title">' . __('common.notice') . '</span>
								<span class="description">' . __('plugins.generic.jatsParser.publication.jats.citations.styleNotSupported', ['style' => htmlspecialchars($citationStyle)]) . '</span>
							</div>
						</div>
					</div>';

					$this->addField(new FieldHTML("citationTableNotSupported", [
						'description' => $notSupportedNotice,
					]));
				}
			}

			// SECTION 3: HTML Output
			$existingFullText = $publication->getData('jatsParser::fullText');
			$generateHtmlOptions = [];

			foreach ($locales as $value) {
				$localeKey = $value['key'];
				$localeName = $value['label'];

				$htmlContent = null;
				if (is_array($existingFullText)) {
					$htmlContent = $existingFullText[$localeKey] ?? null;
				} else if (is_string($existingFullText) && $localeKey === $context->getPrimaryLocale()) {
					$htmlContent = $existingFullText;
				}

				$isAvailable = in_array($localeKey, $availableLocales, true);
				if (!$isAvailable && empty($htmlContent)) {
					// Language not present in the JATS and nothing to delete
					$generateHtmlOptions[$localeKey] = [];
					continue;
				}

				$labelHtml = '<span style="display: inline-block; vertical-align: middle;">' . __('plugins.generic.jatsParser.publication.jats.html.checkboxLabel') . '</span>';

				if (!empty($htmlContent) && !$isAvailable) {
					// HTML generated earlier from a language that is no longer in the JATS
					$labelHtml .= '
					<div class="pkp_notification" style="margin-top: 12px; margin-bottom: 8px; font-weight: normal; text-transform: none; display: block;">
						<div class="notifyWarning">
							<span class="title">' . __('plugins.generic.jatsParser.publication.jats.html.outdatedTitle') . ' (' . htmlspecialchars($localeName) . ')</span>
							<span class="description">' . __('plugins.generic.jatsParser.publication.jats.html.languageNotInJats') . '</span>
						</div>
					</div>';
				} elseif (!empty($htmlContent) && $jatsSource->isHtmlOutdated($localeKey)) {
					// The JATS changed after the HTML was generated: it is not regenerated automatically
					$labelHtml .= '
					<div class="pkp_notification" style="margin-top: 12px; margin-bottom: 8px; font-weight: normal; text-transform: none; display: block;">
						<div class="notifyWarning">
							<span class="title">' . __('plugins.generic.jatsParser.publication.jats.html.outdatedTitle') . ' (' . htmlspecialchars($localeName) . ')</span>
							<span class="description">' . __('plugins.generic.jatsParser.publication.jats.html.outdated') . '</span>
						</div>
					</div>';
				}

				if (!empty($htmlContent)) {
					$labelHtml .= '
					<div class="pkp_notification" style="margin-top: 12px; margin-bottom: 8px; font-weight: normal; text-transform: none; display: block;">
						<div class="notifyWarning">
							<span class="title">' . __('plugins.generic.jatsParser.publication.jats.html.activeTitle') . ' (' . htmlspecialchars($localeName) . ')</span>
							<span class="description">' . __('plugins.generic.jatsParser.publication.jats.html.alertOverwrite') . '</span>
						</div>
					</div>
					<div style="margin-top: 6px; margin-bottom: 4px; display: block;">
						<button type="button" class="pkpButton pkpButton--isWarnable jatsDeleteHtmlBtn" data-locale="' . htmlspecialchars($localeKey) . '" data-localename="' . htmlspecialchars($localeName) . '">
							' . __('plugins.generic.jatsParser.publication.jats.html.deleteBtn') . ' (' . htmlspecialchars($localeName) . ')
						</button>
					</div>';
				}

				$generateHtmlOptions[$localeKey] = [
					[
						'value' => true,
						'label' => $labelHtml
					]
				];
			}

			$generateHtmlValues = array_fill_keys($localeKeys, []);
			$this->addField(new FieldOptions('jatsParser::generateHtml', [
				'label' => __('plugins.generic.jatsParser.publication.jats.group.htmlOutput'),
				'description' => __('plugins.generic.jatsParser.publication.jats.html.description'),
				'type' => 'checkbox',
				'isMultilingual' => true,
				'options' => $generateHtmlOptions,
				'value' => $generateHtmlValues,
			]));

			// SECTION 4: PDF Galley
			if ($convertToPdf) {
				$pdfGalleyValues = array_fill_keys($localeKeys, []);
				$this->addField(new FieldOptions('jatsParser::pdfGalley', [
					'label' => __('plugins.generic.jatsParser.publication.jats.group.pdfOutput'),
					'description' => __('plugins.generic.jatsParser.publication.jats.pdf.description'),
					'type' => 'checkbox',
					'isMultilingual' => true,
					'options' => $pdfOptions,
					'value' => $pdfGalleyValues,
				]));
			}

			// SECTION 5: EPUB Galley
			$epubGalleyValues = array_fill_keys($localeKeys, []);
			$this->addField(new FieldOptions('jatsParser::epubGalley', [
				'label' => __('plugins.generic.jatsParser.publication.jats.group.epubOutput'),
				'description' => __('plugins.generic.jatsParser.publication.jats.epub.description'),
				'type' => 'checkbox',
				'isMultilingual' => true,
				'options' => $epubOptions,
				'value' => $epubGalleyValues,
			]));
		}
	}

	/**
	 * Card with the source of each language: main article, translation sub-article or not available.
	 */
	private function getSourceStatusHtml(array $locales, array $availability, PublicationJatsSource $jatsSource): string
	{
		$title = __('plugins.generic.jatsParser.publication.jats.group.sourceXml');
		$html = '<div class="jats-citation-stage-card">'
			. '<div class="jats-citation-stage-title">' . $title . '</div>'
			. '<div class="jats-citation-stage-description">' . __('plugins.generic.jatsParser.publication.jats.group.sourceXml.description') . '</div>';

		$error = $jatsSource->getLoadingError();
		if ($error) {
			$html .= $this->notification('notifyError', __('common.error'), __('plugins.generic.jatsParser.publication.jats.source.loadingError', ['error' => htmlspecialchars($error)]));
		}

		$hasAny = !empty(array_filter($availability, fn ($item) => !empty($item['kind'])));
		if (!$jatsSource->hasJats() && !$hasAny) {
			$html .= $this->notification('notifyInfo', __('common.notice'), __('plugins.generic.jatsParser.publication.jats.source.noJats'));
			return $html . '</div>';
		}
		if (!$jatsSource->hasJats()) {
			$html .= $this->notification('notifyWarning', __('common.notice'), __('plugins.generic.jatsParser.publication.jats.source.legacyNotice'));
		}

		$html .= '<ul class="jats-source-status" style="list-style: none; margin: 8px 0 0 0; padding: 0;">';
		foreach ($locales as $locale) {
			$item = $availability[$locale['key']] ?? ['kind' => null, 'lang' => '', 'subArticleId' => null];
			switch ($item['kind']) {
				case PublicationJatsSource::KIND_MAIN:
					$status = __('plugins.generic.jatsParser.publication.jats.source.main');
					$color = '#006798';
					break;
				case PublicationJatsSource::KIND_TRANSLATION:
					$status = __('plugins.generic.jatsParser.publication.jats.source.translation', ['lang' => htmlspecialchars($item['lang'])]);
					$color = '#006798';
					break;
				case PublicationJatsSource::KIND_LEGACY:
					$status = __('plugins.generic.jatsParser.publication.jats.source.legacy');
					$color = '#9c4221';
					break;
				default:
					$status = __('plugins.generic.jatsParser.publication.jats.source.notAvailable');
					$color = '#667085';
			}
			$html .= '<li style="padding: 4px 0;"><strong>' . htmlspecialchars($locale['label']) . '</strong>: '
				. '<span style="color: ' . $color . '; font-weight: 600;">' . $status . '</span></li>';
		}
		$html .= '</ul>';
		$html .= '<p style="margin: 8px 0 0 0; font-size: 0.85rem; color: #444;">' . __('plugins.generic.jatsParser.publication.jats.source.noAutoRegenerate') . '</p>';

		return $html . '</div>';
	}

	/**
	 * Human readable name of the XML a table/HTML was built from.
	 */
	private function getSourceLabel(array $source, string $localeKey, array $locales): string
	{
		$localeName = $localeKey;
		foreach ($locales as $locale) {
			if ($locale['key'] === $localeKey) {
				$localeName = $locale['label'];
			}
		}
		switch ($source['kind']) {
			case PublicationJatsSource::KIND_MAIN:
				return __('plugins.generic.jatsParser.publication.jats.source.mainLabel', ['locale' => $localeName]);
			case PublicationJatsSource::KIND_TRANSLATION:
				return __('plugins.generic.jatsParser.publication.jats.source.translationLabel', ['locale' => $localeName]);
			default:
				$file = $source['submissionFile'];
				return ($file ? ($file->getData('name', $localeKey) ?: $file->getLocalizedData('name')) : '') ?: __('common.none');
		}
	}

	private function notification(string $class, string $title, string $description): string
	{
		return '<div class="pkp_notification" style="margin: 8px 0 0 0; font-weight: normal; text-transform: none;">'
			. '<div class="' . $class . '"><span class="title">' . $title . '</span>'
			. '<span class="description">' . $description . '</span></div></div>';
	}
}

if (!class_exists('PublicationJATSUploadForm', false)) {
	class_alias(\APP\plugins\generic\jatsParser\PublicationJATSUploadForm::class, 'PublicationJATSUploadForm');
}
