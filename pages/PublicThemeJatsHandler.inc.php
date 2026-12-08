<?php

/**
 * @file plugins/themes/publicTheme/pages/PublicThemeJatsHandler.inc.php
 *
 * Copyright (c) 2026 VLIM
 * Author: David Prudencio
 * Distributed under the GNU GPL v3. See <https://www.gnu.org/licenses/>.
 *
 * @class PublicThemeJatsHandler
 * @ingroup plugins_themes_publicTheme
 *
 * @brief JATS reader: /index.php/<press>/jats/view/{submissionId}/{submissionFileId}
 *
 *        Only XML files of an available format of a published book are shown.
 */

import('classes.handler.Handler');
import('classes.core.Services');
import('plugins.themes.publicTheme.classes.PublicThemeData');
import('plugins.themes.publicTheme.classes.PublicThemeJats');

class PublicThemeJatsHandler extends Handler {

	/** @var PublicThemePlugin set by the plugin before dispatch */
	public static $plugin;

	/** Largest file rendered, in bytes. */
	const MAX_BYTES = 20971520;

	public function view($args, $request) {
		$context = $request->getContext();
		$submissionId = isset($args[0]) ? (int) $args[0] : 0;
		$fileId = isset($args[1]) ? (int) $args[1] : 0;

		$submission = $submissionId ? Services::get('submission')->get($submissionId) : null;
		if (!$context || !$submission
				|| (int) $submission->getData('contextId') !== (int) $context->getId()
				|| (int) $submission->getData('status') !== STATUS_PUBLISHED) {
			$request->getDispatcher()->handle404();
		}
		$publication = $submission->getCurrentPublication();

		$file = $fileId ? Services::get('submissionFile')->get($fileId) : null;
		$format = null;
		if ($file
				&& (int) $file->getData('submissionId') === (int) $submission->getId()
				&& (int) $file->getData('fileStage') === SUBMISSION_FILE_PROOF
				&& (int) $file->getData('assocType') === ASSOC_TYPE_REPRESENTATION
				&& in_array($file->getData('mimetype'), PublicThemeData::JATS_MIME_TYPES, true)) {
			$format = DAORegistry::getDAO('PublicationFormatDAO')->getById((int) $file->getData('assocId'), $publication->getId());
		}
		if (!$format || !$format->getIsAvailable()) {
			$request->getDispatcher()->handle404();
		}

		$fs = Services::get('file')->fs;
		$path = $file->getData('path');
		$size = $fs->getSize($path);
		$xml = ($size !== false && $size <= self::MAX_BYTES) ? $fs->read($path) : false;
		$rendered = $xml !== false ? (new PublicThemeJats())->render($xml) : null;

		$this->setupTemplate($request);
		$templateMgr = TemplateManager::getManager($request);
		$templateMgr->assign(array(
			'jatsTitle' => $rendered && $rendered['title'] ? $rendered['title'] : $publication->getLocalizedFullTitle(),
			'jatsHtml' => $rendered ? $rendered['html'] : null,
			'jatsBookUrl' => $request->getDispatcher()->url($request, ROUTE_PAGE, null, 'catalog', 'book', $submission->getBestId()),
			'jatsBookTitle' => $publication->getLocalizedFullTitle(),
		));
		$templateMgr->addHeader('publicThemeJatsCanonical', '<link rel="canonical" href="'
			. htmlspecialchars($request->getDispatcher()->url($request, ROUTE_PAGE, null, 'jats', 'view', array((int) $submission->getId(), (int) $file->getId())), ENT_QUOTES, 'UTF-8') . '">');
		$templateMgr->display(self::$plugin->getTemplateResource('frontend/pages/jats.tpl'));
	}
}
