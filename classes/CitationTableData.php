<?php

namespace APP\plugins\generic\jatsParser;

/**
 * @file plugins/generic/jatsParser/classes/CitationTableData.php
 *
 * Copyright (c) 2017-2026 Vitalii Bezsheiko / SEDICI
 * Distributed under the GNU GPL v3.
 *
 * @class CitationTableData
 *
 * @brief Read/write helper for the `jatsParser::citationTableData` publication setting (no OJS dependencies).
 *
 * Current format, one entry per locale: {"xrefId": "citation text", ...}
 *
 * Old format (one entry per locale, keyed by the path of the production XML that was selected):
 * {"citationStyleName": "apa", "publicationId": "1", "locale_key": "es", "fileId": {"/path/file.xml": {"xrefId": "text"}}}
 * It is still read (first entry of "fileId") so existing data keeps working until it is saved again.
 */
class CitationTableData
{
	/**
	 * Normalize a stored or submitted value (JSON string or decoded array) to a flat map xrefId => text.
	 *
	 * @param mixed $data
	 * @return array<string, string>
	 */
	public static function normalize($data): array
	{
		if (is_string($data)) {
			$data = trim($data);
			if ($data === '') {
				return [];
			}
			$decoded = json_decode($data, true);
			if (!is_array($decoded)) {
				return [];
			}
			$data = $decoded;
		} elseif (is_object($data)) {
			$data = json_decode(json_encode($data), true);
		}

		if (!is_array($data) || empty($data)) {
			return [];
		}

		// Old format: take the first (usually the only) entry of "fileId"
		if (array_key_exists('fileId', $data) && is_array($data['fileId'])) {
			$first = reset($data['fileId']);
			$data = is_array($first) ? $first : [];
		}

		$map = [];
		foreach ($data as $xrefId => $text) {
			if (!is_string($xrefId) && !is_int($xrefId)) {
				continue;
			}
			if (is_string($text) || is_int($text) || is_float($text)) {
				$map[(string) $xrefId] = (string) $text;
			}
		}
		return $map;
	}

	/**
	 * JSON stored in the database for one locale (always the current format).
	 *
	 * @param mixed $data
	 */
	public static function toJson($data): string
	{
		$map = self::normalize($data);
		return empty($map) ? '{}' : json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	}

	/**
	 * Whether a value is stored in the old path-keyed format.
	 *
	 * @param mixed $data
	 */
	public static function isLegacyFormat($data): bool
	{
		if (is_string($data)) {
			$data = json_decode($data, true);
		}
		return is_array($data) && array_key_exists('fileId', $data) && is_array($data['fileId']);
	}
}
