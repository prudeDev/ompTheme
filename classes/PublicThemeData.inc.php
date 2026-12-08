<?php

/**
 * @file plugins/themes/publicTheme/classes/PublicThemeData.inc.php
 *
 * Copyright (c) 2026 VLIM
 * Author: David Prudencio
 * Distributed under the GNU GPL v3. See <https://www.gnu.org/licenses/>.
 *
 * @class PublicThemeData
 * @ingroup plugins_themes_publicTheme
 *
 * @brief What the book template shows beyond OMP's own data. It only reads:
 *        the values are written by ompApiWrite (ROR, CRediT, funders) and
 *        ompIntegraciones (authenticated ORCID, Crossmark policy, Cited-by
 *        cache); the remote PDF link goes through ompIndicadores when it is
 *        enabled.
 */

import('classes.core.Services');

class PublicThemeData {

	/** Mime types of a JATS XML file. */
	const JATS_MIME_TYPES = array('application/xml', 'text/xml', 'application/jats+xml');

	/**
	 * @return array {doi, doiUrl, crossmark, citedBy, plumx, dimensions,
	 *   funders, contributions, pdfUrls, jats, orcidIcon}
	 */
	public static function forBook($plugin, $request, $context, $submission, $publication = null) {
		$publication = $publication ?: $submission->getCurrentPublication();
		$contextId = (int) $context->getId();
		$doi = $publication->getStoredPubId('doi') ?: null;

		$data = array(
			'doi' => $doi,
			'doiUrl' => $doi ? 'https://doi.org/' . $doi : null,
			'crossmark' => false,
			'citedBy' => null,
			'plumx' => $doi && $plugin->isOn($contextId, 'showPlumx'),
			'dimensions' => $doi && $plugin->isOn($contextId, 'showDimensions'),
			'funders' => self::funders($publication),
			'contributions' => self::contributions($publication),
			'pdfUrls' => self::pdfUrls($request, $context, $publication),
			'jats' => array(),
			'orcidIcon' => $request->getBaseUrl() . '/' . $plugin->getPluginPath() . '/images/orcid.svg',
		);

		// Crossmark: only when the press has a Crossmark policy in ompIntegraciones
		if ($doi && $plugin->isOn($contextId, 'showCrossmark')) {
			$data['crossmark'] = (bool) self::integracionesSetting($contextId, 'crossref_crossmarkPolicyDoi');
		}

		// Cited-by: the answer ompIntegraciones keeps (never asks Crossref here)
		if ($doi && $plugin->isOn($contextId, 'showCitedBy')) {
			$cached = json_decode((string) self::integracionesSetting($contextId, 'citedby_' . md5(strtolower($doi))), true);
			if (is_array($cached) && !empty($cached['items'])) {
				$data['citedBy'] = $cached['items'];
			}
		}

		if ($plugin->isOn($contextId, 'showJats')) {
			$data['jats'] = self::jatsFiles($request, $submission, $publication);
		}

		return $data;
	}

	/**
	 * Funders with a link to the Funder Registry when they have an id.
	 */
	protected static function funders($publication) {
		$funders = array();
		foreach ((array) $publication->getData('funders') as $funder) {
			if (empty($funder['name'])) continue;
			$funders[] = array(
				'name' => $funder['name'],
				'url' => !empty($funder['funderId']) ? 'https://doi.org/' . $funder['funderId'] : null,
				'awards' => isset($funder['awards']) ? (array) $funder['awards'] : array(),
			);
		}
		return $funders;
	}

	/**
	 * CRediT roles of each author that has them: [{name, roles[]}].
	 */
	protected static function contributions($publication) {
		$contributions = array();
		foreach ((array) $publication->getData('authors') as $author) {
			$roles = array_values(array_filter((array) $author->getData('creditRoles')));
			if ($roles) {
				$contributions[] = array('name' => $author->getFullName(), 'roles' => $roles);
			}
		}
		return $contributions;
	}

	/**
	 * Links to remote PDFs through ompIndicadores (it counts the click), when
	 * that plugin is enabled. [formatId => url]
	 */
	protected static function pdfUrls($request, $context, $publication) {
		$indicadores = PluginRegistry::getPlugin('generic', 'indicadoresplugin');
		if (!$indicadores || !$indicadores->getEnabled($context->getId()) || !method_exists($indicadores, 'pdfUrl')) {
			return array();
		}
		$urls = array();
		foreach ((array) $publication->getData('publicationFormats') as $format) {
			if ($format->getRemoteURL()) {
				$urls[(int) $format->getId()] = $indicadores->pdfUrl($request, $format->getId());
			}
		}
		return $urls;
	}

	/**
	 * JATS XML files of the available formats: [{fileId, name, url}].
	 */
	protected static function jatsFiles($request, $submission, $publication) {
		$formatIds = array();
		foreach ((array) $publication->getData('publicationFormats') as $format) {
			if ($format->getIsAvailable()) $formatIds[] = (int) $format->getId();
		}
		if (!$formatIds) {
			return array();
		}
		$files = Services::get('submissionFile')->getMany(array(
			'submissionIds' => array((int) $submission->getId()),
			'assocTypes' => array(ASSOC_TYPE_REPRESENTATION),
			'assocIds' => $formatIds,
			'fileStages' => array(SUBMISSION_FILE_PROOF),
		));
		$jats = array();
		foreach ($files as $file) {
			if (!in_array($file->getData('mimetype'), self::JATS_MIME_TYPES, true)) continue;
			$jats[] = array(
				'fileId' => (int) $file->getId(),
				'name' => $file->getLocalizedData('name'),
				'url' => $request->getDispatcher()->url($request, ROUTE_PAGE, null, 'jats', 'view', array((int) $submission->getId(), (int) $file->getId())),
			);
		}
		return $jats;
	}

	protected static function integracionesSetting($contextId, $name) {
		$dao = DAORegistry::getDAO('PluginSettingsDAO'); /* @var $dao PluginSettingsDAO */
		return $dao->getSetting($contextId, 'integracionesplugin', $name);
	}
}
