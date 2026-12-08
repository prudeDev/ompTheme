<?php

/**
 * @file plugins/themes/publicTheme/classes/PublicThemeMeta.inc.php
 *
 * Copyright (c) 2026 VLIM
 * Author: David Prudencio
 * Distributed under the GNU GPL v3. See <https://www.gnu.org/licenses/>.
 *
 * @class PublicThemeMeta
 * @ingroup plugins_themes_publicTheme
 *
 * @brief <head> of the book page for search engines and indexers:
 *          - canonical URL
 *          - Highwire tags (citation_*), unless OMP's Google Scholar plugin
 *            already writes them
 *          - JSON-LD (schema.org Book with its Chapters)
 *          - dc.identifier, which the Crossmark button reads
 *
 *        headers() reads OMP objects; highwire() and jsonLd() are pure and
 *        get an array, so they can be tested without OMP.
 */

import('classes.core.Services');

class PublicThemeMeta {

	/**
	 * @return array name => HTML for TemplateManager::addHeader()
	 */
	public static function headers($request, $context, $submission, $publication, $themeData) {
		$book = self::collect($request, $context, $submission, $publication, $themeData);
		$headers = array(
			'Canonical' => '<link rel="canonical" href="' . self::e($book['url']) . '">',
		);
		if ($book['doi']) {
			$headers['DcIdentifier'] = '<meta name="dc.identifier" content="doi:' . self::e($book['doi']) . '">';
		}
		$scholar = PluginRegistry::getPlugin('generic', 'googlescholarplugin');
		if (!$scholar || !$scholar->getEnabled($context->getId())) {
			$headers['Highwire'] = self::highwire($book);
		}
		$headers['JsonLd'] = '<script type="application/ld+json">'
			. json_encode(self::jsonLd($book), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)
			. '</script>';
		return $headers;
	}

	/**
	 * The book as a plain array.
	 */
	public static function collect($request, $context, $submission, $publication, $themeData) {
		$publication = $publication ?: $submission->getCurrentPublication();
		$locale = $submission->getData('locale') ?: $context->getPrimaryLocale();
		$dispatcher = $request->getDispatcher();
		$url = $dispatcher->url($request, ROUTE_PAGE, $context->getPath(), 'catalog', 'book', $submission->getBestId());

		$person = function ($author) {
			return array(
				'name' => $author->getFullName(false),
				'given' => $author->getLocalizedGivenName(),
				'family' => $author->getLocalizedFamilyName(),
				'orcid' => $author->getData('orcid') ?: null,
				'affiliation' => $author->getLocalizedAffiliation() ?: null,
				'ror' => $author->getData('rorId') ?: null,
			);
		};

		$isEdited = (int) $submission->getData('workType') === WORK_TYPE_EDITED_VOLUME;
		$authors = array();
		$editors = array();
		foreach ((array) $publication->getData('authors') as $author) {
			if ($isEdited && $author->getIsVolumeEditor()) {
				$editors[] = $person($author);
			} else {
				$authors[] = $person($author);
			}
		}

		$isbns = array();
		$pdfUrl = null;
		foreach ((array) $publication->getData('publicationFormats') as $format) {
			if (!$format->getIsAvailable()) continue;
			$codes = $format->getIdentificationCodes();
			while ($code = $codes->next()) {
				if (in_array($code->getCode(), array('15', '02'), true)) $isbns[] = trim($code->getValue());
			}
			if (!$pdfUrl && $format->getRemoteURL()) {
				$pdfUrl = $format->getRemoteURL();
			}
		}
		if (!$pdfUrl) {
			$pdfUrl = self::pdfDownloadUrl($request, $submission, $publication);
		}

		$chapters = array();
		$result = DAORegistry::getDAO('ChapterDAO')->getByPublicationId($publication->getId());
		while ($chapter = $result->next()) {
			$chapterAuthors = array();
			$list = $chapter->getAuthors();
			while ($author = $list->next()) $chapterAuthors[] = $person($author);
			$chapters[] = array(
				'title' => $chapter->getLocalizedFullTitle(),
				'authors' => $chapterAuthors,
				'pages' => $chapter->getPages() ?: null,
				'doi' => $chapter->getStoredPubId('doi') ?: null,
			);
		}

		$keywords = array();
		foreach ((array) $publication->getData('keywords', $locale) as $keyword) $keywords[] = $keyword;

		$cover = $publication->getLocalizedData('coverImage');
		return array(
			'title' => $publication->getLocalizedFullTitle(),
			'subtitle' => $publication->getLocalizedData('subtitle') ?: null,
			'abstract' => trim(html_entity_decode(strip_tags((string) $publication->getLocalizedData('abstract')), ENT_QUOTES, 'UTF-8')),
			'authors' => $authors,
			'editors' => $editors,
			'date' => $publication->getData('datePublished') ?: null,
			'publisher' => $context->getData('publisherInstitution') ?: $context->getLocalizedName(),
			'isbns' => array_values(array_unique(array_filter($isbns))),
			'language' => substr($locale, 0, 2),
			'doi' => $publication->getStoredPubId('doi') ?: null,
			'url' => $url,
			'pdfUrl' => $pdfUrl,
			'license' => $publication->getData('licenseUrl') ?: null,
			'keywords' => $keywords,
			'funders' => isset($themeData['funders']) ? $themeData['funders'] : array(),
			'chapters' => $chapters,
			'image' => !empty($cover['uploadName']) ? $publication->getLocalizedCoverImageUrl($context->getId()) : null,
		);
	}

	/**
	 * citation_* tags, in the order Google Scholar expects (each author
	 * followed by its institution and ORCID).
	 */
	public static function highwire($book) {
		$tags = array();
		$add = function ($name, $value) use (&$tags) {
			if ($value !== null && $value !== '') {
				$tags[] = '<meta name="' . $name . '" content="' . PublicThemeMeta::e($value) . '">';
			}
		};
		$add('citation_title', $book['title']);
		foreach (array_merge($book['authors'], $book['editors']) as $person) {
			$add('citation_author', $person['name']);
			$add('citation_author_institution', $person['affiliation']);
			if ($person['orcid']) $add('citation_author_orcid', $person['orcid']);
		}
		if ($book['date']) $add('citation_publication_date', str_replace('-', '/', substr($book['date'], 0, 10)));
		$add('citation_publisher', $book['publisher']);
		foreach ($book['isbns'] as $isbn) $add('citation_isbn', $isbn);
		$add('citation_doi', $book['doi']);
		$add('citation_language', $book['language']);
		foreach ($book['keywords'] as $keyword) $add('citation_keywords', $keyword);
		$add('citation_abstract_html_url', $book['url']);
		$add('citation_pdf_url', $book['pdfUrl']);
		return implode("\n", $tags);
	}

	/**
	 * schema.org Book.
	 */
	public static function jsonLd($book) {
		$person = function ($p) {
			$node = array('@type' => 'Person', 'name' => $p['name']);
			if (!empty($p['given'])) $node['givenName'] = $p['given'];
			if (!empty($p['family'])) $node['familyName'] = $p['family'];
			if (!empty($p['orcid'])) $node['sameAs'] = $p['orcid'];
			if (!empty($p['affiliation'])) {
				$org = array('@type' => 'Organization', 'name' => $p['affiliation']);
				if (!empty($p['ror'])) $org['sameAs'] = $p['ror'];
				$node['affiliation'] = $org;
			}
			return $node;
		};

		$ld = array(
			'@context' => 'https://schema.org',
			'@type' => 'Book',
			'@id' => $book['doi'] ? 'https://doi.org/' . $book['doi'] : $book['url'],
			'name' => $book['title'],
			'url' => $book['url'],
			'bookFormat' => 'https://schema.org/EBook',
			'inLanguage' => $book['language'],
			'isAccessibleForFree' => true,
			'publisher' => array('@type' => 'Organization', 'name' => $book['publisher']),
		);
		if ($book['subtitle']) $ld['alternativeHeadline'] = $book['subtitle'];
		if ($book['abstract']) $ld['description'] = $book['abstract'];
		if ($book['authors']) $ld['author'] = array_map($person, $book['authors']);
		if ($book['editors']) $ld['editor'] = array_map($person, $book['editors']);
		if ($book['date']) $ld['datePublished'] = substr($book['date'], 0, 10);
		if ($book['isbns']) $ld['isbn'] = count($book['isbns']) === 1 ? $book['isbns'][0] : $book['isbns'];
		if ($book['doi']) {
			$ld['identifier'] = array('@type' => 'PropertyValue', 'propertyID' => 'DOI', 'value' => $book['doi']);
			$ld['sameAs'] = 'https://doi.org/' . $book['doi'];
		}
		if ($book['license']) $ld['license'] = $book['license'];
		if ($book['keywords']) $ld['keywords'] = implode(', ', $book['keywords']);
		if ($book['image']) $ld['image'] = $book['image'];
		if ($book['funders']) {
			$ld['funder'] = array();
			foreach ($book['funders'] as $funder) {
				$node = array('@type' => 'Organization', 'name' => $funder['name']);
				if (!empty($funder['url'])) $node['sameAs'] = $funder['url'];
				$ld['funder'][] = $node;
			}
		}
		if ($book['chapters']) {
			$ld['hasPart'] = array();
			foreach ($book['chapters'] as $chapter) {
				$node = array('@type' => 'Chapter', 'name' => $chapter['title']);
				if ($chapter['authors']) $node['author'] = array_map($person, $chapter['authors']);
				if ($chapter['pages']) $node['pagination'] = $chapter['pages'];
				if ($chapter['doi']) {
					$node['@id'] = 'https://doi.org/' . $chapter['doi'];
					$node['identifier'] = array('@type' => 'PropertyValue', 'propertyID' => 'DOI', 'value' => $chapter['doi']);
				}
				$ld['hasPart'][] = $node;
			}
		}
		return $ld;
	}

	/**
	 * Download URL of the first PDF of the book that is not a chapter file.
	 */
	protected static function pdfDownloadUrl($request, $submission, $publication) {
		$formatIds = array();
		foreach ((array) $publication->getData('publicationFormats') as $format) {
			if ($format->getIsAvailable()) $formatIds[] = (int) $format->getId();
		}
		if (!$formatIds) {
			return null;
		}
		$files = Services::get('submissionFile')->getMany(array(
			'submissionIds' => array((int) $submission->getId()),
			'assocTypes' => array(ASSOC_TYPE_REPRESENTATION),
			'assocIds' => $formatIds,
			'fileStages' => array(SUBMISSION_FILE_PROOF),
		));
		foreach ($files as $file) {
			if ($file->getData('mimetype') !== 'application/pdf' || $file->getData('chapterId')) continue;
			return $request->getDispatcher()->url($request, ROUTE_PAGE, null, 'catalog', 'download',
				array($submission->getBestId(), (int) $file->getData('assocId'), (int) $file->getId()));
		}
		return null;
	}

	public static function e($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
	}
}
