<?php

namespace APP\plugins\generic\jatsParser;

/**
 * @file plugins/generic/jatsParser/classes/JatsLanguageExtractor.php
 *
 * Copyright (c) 2017-2026 Vitalii Bezsheiko / SEDICI
 * Distributed under the GNU GPL v3.
 *
 * @class JatsLanguageExtractor
 *
 * @brief Pure DOM helper (no OJS dependencies) that reads the JATS of a publication, where the main article
 * holds the primary language and each <sub-article article-type="translation" xml:lang="xx"> holds a
 * translation, and builds a standalone JATS document for one language so it can be passed to the JATSParser
 * library, which only knows about /article/body and /article/back.
 *
 * - Main language: the document without any <sub-article>.
 * - Translation: <article xml:lang="xx"> with the main <front> (its title-group, abstract, kwd-group and
 *   article-categories replaced by the ones of the sub-article front-stub), the <body> of the sub-article and a
 *   <back> with the main <ref-list> (shared references) plus the sub-article's own back (fn-group, ack, extra refs...).
 */
class JatsLanguageExtractor
{
	public const KIND_MAIN = 'main';
	public const KIND_TRANSLATION = 'translation';

	private const XML_NS = 'http://www.w3.org/XML/1998/namespace';

	private \DOMDocument $document;
	private \DOMXPath $xpath;

	/**
	 * @throws \InvalidArgumentException if the XML can not be parsed or the root element is not <article>
	 */
	public function __construct(string $xml)
	{
		$document = new \DOMDocument();
		$document->preserveWhiteSpace = true;
		$previous = libxml_use_internal_errors(true);
		$loaded = $xml !== '' && $document->loadXML($xml, LIBXML_NONET | LIBXML_PARSEHUGE);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);

		if (!$loaded || !$document->documentElement || $document->documentElement->localName !== 'article') {
			throw new \InvalidArgumentException('The JATS file could not be parsed or its root element is not <article>.');
		}

		$this->document = $document;
		$this->xpath = new \DOMXPath($document);
	}

	/**
	 * Two-letter ISO 639-1 code derived from an OJS locale (contract C3): es, en, pt_BR -> pt.
	 */
	public static function langFromLocale(?string $locale): string
	{
		if ($locale === null || $locale === '') {
			return '';
		}
		return strtolower(explode('_', str_replace('-', '_', $locale))[0]);
	}

	/**
	 * Normalized xml:lang of the main article ('' when absent).
	 */
	public function getMainLang(): string
	{
		return self::langFromLocale($this->document->documentElement->getAttributeNS(self::XML_NS, 'lang'));
	}

	/**
	 * @return array<string, string> lang => sub-article @id, for every translation sub-article
	 */
	public function getTranslationLangs(): array
	{
		$langs = [];
		foreach ($this->xpath->query("/article/sub-article[@article-type='translation']") as $subArticle) {
			/** @var \DOMElement $subArticle */
			$lang = self::langFromLocale($subArticle->getAttributeNS(self::XML_NS, 'lang'));
			if ($lang !== '' && !array_key_exists($lang, $langs)) {
				$langs[$lang] = $subArticle->getAttribute('id');
			}
		}
		return $langs;
	}

	/**
	 * Where the content of a language lives: KIND_MAIN, KIND_TRANSLATION or null (not available).
	 *
	 * @param string $lang two-letter code requested
	 * @param string $primaryLang two-letter code of the publication's primary locale, used only when the
	 *   JATS does not declare the language of the main article
	 */
	public function getKind(string $lang, string $primaryLang): ?string
	{
		$lang = self::langFromLocale($lang);
		// The language of the main article is the one written in the JATS (<article xml:lang>), so
		// changing the submission language after converting does not swap main article and translations.
		// The publication language is only used when the JATS does not declare one.
		$primaryLang = $this->getMainLang() ?: self::langFromLocale($primaryLang);
		if ($lang === '') {
			return null;
		}
		if ($lang === $primaryLang) {
			return self::KIND_MAIN;
		}
		return $this->findTranslation($lang) ? self::KIND_TRANSLATION : null;
	}

	/**
	 * Standalone JATS for a language, or null when the language is not available in the document.
	 */
	public function extract(string $lang, string $primaryLang): ?string
	{
		switch ($this->getKind($lang, $primaryLang)) {
			case self::KIND_MAIN:
				return $this->extractMain();
			case self::KIND_TRANSLATION:
				return $this->extractTranslation($lang);
			default:
				return null;
		}
	}

	/**
	 * The main article: the whole document without its <sub-article> elements.
	 */
	public function extractMain(): string
	{
		$copy = $this->copyDocument();
		$copyXpath = new \DOMXPath($copy);
		foreach (iterator_to_array($copyXpath->query('/article/sub-article')) as $subArticle) {
			$subArticle->parentNode->removeChild($subArticle);
		}
		return $copy->saveXML();
	}

	/**
	 * A translation as a standalone article, or null if there is no translation sub-article for $lang.
	 */
	public function extractTranslation(string $lang): ?string
	{
		$lang = self::langFromLocale($lang);
		if (!$this->findTranslation($lang)) {
			return null;
		}

		$copy = $this->copyDocument();
		$copyXpath = new \DOMXPath($copy);
		$article = $copy->documentElement;
		$subArticle = $this->findTranslation($lang, $copyXpath);

		$article->setAttributeNS(self::XML_NS, 'xml:lang', $lang);

		$mainFront = $copyXpath->query('/article/front')->item(0);
		$mainBody = $copyXpath->query('/article/body')->item(0);
		$mainBack = $copyXpath->query('/article/back')->item(0);
		$mainRefList = $copyXpath->query('/article/back/ref-list')->item(0);
		$subBody = $copyXpath->query('./body', $subArticle)->item(0);
		$subBack = $copyXpath->query('./back', $subArticle)->item(0);
		$subFloats = $copyXpath->query('./floats-group', $subArticle)->item(0);

		// <front>: the translated metadata of the language lives in the sub-article front-stub
		$this->mergeFrontStub($copyXpath, $subArticle, $lang);

		// <body>: the sub-article body replaces the main one
		$newBody = $subBody ?: $copy->createElement('body');
		if ($mainBody) {
			$article->replaceChild($newBody, $mainBody);
		} elseif ($mainFront && $mainFront->nextSibling) {
			$article->insertBefore($newBody, $mainFront->nextSibling);
		} else {
			$article->appendChild($newBody);
		}

		// <back>: shared ref-list of the main article + the sub-article's own back
		$newBack = $this->buildTranslationBack($copy, $copyXpath, $mainRefList, $subBack);
		if ($mainBack) {
			if ($newBack) {
				$article->replaceChild($newBack, $mainBack);
			} else {
				$article->removeChild($mainBack);
			}
		} elseif ($newBack) {
			$article->insertBefore($newBack, $newBody->nextSibling);
		}

		// <floats-group>: only the one of the translation, if any
		foreach (iterator_to_array($copyXpath->query('/article/floats-group')) as $floats) {
			$article->removeChild($floats);
		}
		if ($subFloats) {
			$anchor = $newBack ?: $newBody;
			$article->insertBefore($subFloats, $anchor->nextSibling);
		}

		foreach (iterator_to_array($copyXpath->query('/article/sub-article')) as $node) {
			$article->removeChild($node);
		}

		return $copy->saveXML();
	}

	/**
	 * Fingerprint of the language content (body and back only, the front is regenerated by the enricher)
	 * used to warn when the generated HTML no longer matches the JATS.
	 */
	public static function contentHash(string $extractedXml): string
	{
		$document = new \DOMDocument();
		$previous = libxml_use_internal_errors(true);
		$loaded = $document->loadXML($extractedXml, LIBXML_NONET | LIBXML_PARSEHUGE);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);
		if (!$loaded) {
			return sha1($extractedXml);
		}

		$xpath = new \DOMXPath($document);
		$parts = [];
		foreach (['/article/body', '/article/back', '/article/floats-group'] as $query) {
			$node = $xpath->query($query)->item(0);
			$parts[] = $node ? $node->C14N() : '';
		}
		return sha1(implode("\n", $parts));
	}

	private function copyDocument(): \DOMDocument
	{
		/** @var \DOMDocument $copy */
		$copy = $this->document->cloneNode(true);
		return $copy;
	}

	private function findTranslation(string $lang, ?\DOMXPath $xpath = null): ?\DOMElement
	{
		$xpath = $xpath ?: $this->xpath;
		foreach ($xpath->query("/article/sub-article[@article-type='translation']") as $subArticle) {
			/** @var \DOMElement $subArticle */
			if (self::langFromLocale($subArticle->getAttributeNS(self::XML_NS, 'lang')) === $lang) {
				return $subArticle;
			}
		}
		return null;
	}

	/**
	 * Put the metadata of the translation (front-stub of the sub-article: article-categories, title-group,
	 * abstract, kwd-group) in /article/front/article-meta, replacing the ones of the main language, and drop
	 * the trans-title-group / trans-abstract of that language if the main front still has them.
	 * JATSParser currently takes these metadata from OJS, but the extracted XML stays coherent.
	 */
	private function mergeFrontStub(\DOMXPath $xpath, \DOMElement $subArticle, string $lang): void
	{
		$articleMeta = $xpath->query('/article/front/article-meta')->item(0);
		$frontStub = $xpath->query('./front-stub', $subArticle)->item(0);
		if (!$articleMeta || !$frontStub) {
			return;
		}

		$mainLang = $this->getMainLang();
		$langOf = fn (\DOMElement $e) => self::langFromLocale($e->getAttributeNS(self::XML_NS, 'lang'));

		foreach (['article-categories', 'title-group', 'abstract', 'kwd-group'] as $name) {
			$replacements = iterator_to_array($xpath->query('./' . $name, $frontStub));
			if (empty($replacements)) {
				continue;
			}
			$current = [];
			foreach ($xpath->query('./' . $name, $articleMeta) as $node) {
				/** @var \DOMElement $node */
				$nodeLang = $langOf($node);
				// kwd-group / abstract of other languages without sub-article stay in the main front
				if (in_array($name, ['abstract', 'kwd-group']) && $nodeLang !== '' && $nodeLang !== $mainLang && $nodeLang !== $lang) {
					continue;
				}
				$current[] = $node;
			}
			$anchor = !empty($current) ? $current[0] : null;
			foreach ($replacements as $replacement) {
				$copy = $replacement->cloneNode(true);
				if ($anchor) {
					$articleMeta->insertBefore($copy, $anchor);
				} else {
					$articleMeta->appendChild($copy);
				}
			}
			foreach ($current as $node) {
				$articleMeta->removeChild($node);
			}
		}

		foreach (iterator_to_array($xpath->query('./title-group/trans-title-group | ./trans-abstract', $articleMeta)) as $node) {
			/** @var \DOMElement $node */
			if ($langOf($node) === $lang) {
				$node->parentNode->removeChild($node);
			}
		}
	}

	/**
	 * Build the <back> of a translation: the main <ref-list> (title replaced by the translated one when the
	 * sub-article has it) with the sub-article's own <ref> appended, followed by the other children of the
	 * sub-article <back>. Returns null if there is nothing to put in it.
	 */
	private function buildTranslationBack(\DOMDocument $copy, \DOMXPath $xpath, ?\DOMElement $mainRefList, ?\DOMElement $subBack): ?\DOMElement
	{
		$subRefLists = $subBack ? iterator_to_array($xpath->query('./ref-list', $subBack)) : [];

		$refList = null;
		if ($mainRefList) {
			$refList = $mainRefList->cloneNode(true);
		} elseif (!empty($subRefLists)) {
			$refList = $copy->createElement('ref-list');
		}

		if ($refList) {
			$translatedTitle = null;
			foreach ($subRefLists as $subRefList) {
				$title = $xpath->query('./title', $subRefList)->item(0);
				if ($title && !$translatedTitle) {
					$translatedTitle = $title->cloneNode(true);
				}
				foreach (iterator_to_array($xpath->query('./ref', $subRefList)) as $ref) {
					$refList->appendChild($ref->cloneNode(true));
				}
			}
			if ($translatedTitle) {
				$currentTitle = null;
				foreach ($refList->childNodes as $child) {
					if ($child instanceof \DOMElement && $child->localName === 'title') {
						$currentTitle = $child;
						break;
					}
				}
				if ($currentTitle) {
					$refList->replaceChild($translatedTitle, $currentTitle);
				} else {
					$refList->insertBefore($translatedTitle, $refList->firstChild);
				}
			}
		}

		$newBack = $copy->createElement('back');
		$refListInserted = false;
		if ($subBack) {
			foreach (iterator_to_array($subBack->childNodes) as $child) {
				if ($child instanceof \DOMElement && $child->localName === 'ref-list') {
					if ($refList && !$refListInserted) {
						$newBack->appendChild($refList);
						$refListInserted = true;
					}
					continue;
				}
				$newBack->appendChild($child->cloneNode(true));
			}
		}
		if ($refList && !$refListInserted) {
			$newBack->appendChild($refList);
		}

		foreach ($newBack->childNodes as $child) {
			if ($child instanceof \DOMElement) {
				return $newBack;
			}
		}
		return null;
	}
}
