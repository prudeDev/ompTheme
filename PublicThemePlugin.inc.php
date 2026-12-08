<?php

/**
 * @file plugins/themes/publicTheme/PublicThemePlugin.inc.php
 *
 * Copyright (c) 2026 VLIM
 * Author: David Prudencio
 * Distributed under the GNU GPL v3. See <https://www.gnu.org/licenses/>.
 *
 * @class PublicThemePlugin
 * @ingroup plugins_themes_publicTheme
 *
 * @brief Child of OMP's default theme. On the book page it adds:
 *        ORCID (with the authenticated mark), ROR, CRediT roles, funders,
 *        Crossmark, Cited-by, PlumX and Dimensions, a JATS reader, and the
 *        metadata for search engines (Highwire, JSON-LD, canonical URL).
 *
 *        The badges and the JATS reader are switched on and off from the
 *        backoffice (API) or from the OMP appearance settings.
 */

import('lib.pkp.classes.plugins.ThemePlugin');

class PublicThemePlugin extends ThemePlugin {

	/** Switches, all on by default. */
	const SWITCHES = array('showCrossmark', 'showCitedBy', 'showPlumx', 'showDimensions', 'showJats');

	/**
	 * @copydoc ThemePlugin::register()
	 */
	public function register($category, $path, $mainContextId = null) {
		$success = parent::register($category, $path, $mainContextId);
		if ($success && !defined('RUNNING_UPGRADE')) {
			HookRegistry::register('APIHandler::endpoints', array($this, 'addEndpoints'));
			HookRegistry::register('LoadHandler', array($this, 'loadPageHandler'));
			HookRegistry::register('CatalogBookHandler::book', array($this, 'bookPage'));
		}
		return $success;
	}

	/**
	 * @copydoc ThemePlugin::init()
	 */
	public function init() {
		$this->setParent('defaultthemeplugin');

		foreach (self::SWITCHES as $name) {
			$this->addOption($name, 'FieldOptions', array(
				'label' => __('plugins.themes.publicTheme.option.' . $name),
				'options' => array(array('value' => true, 'label' => __('plugins.themes.publicTheme.option.enabled'))),
				'default' => true,
			));
		}

		$this->addStyle('publicTheme', 'styles/publicTheme.less');
		$this->addScript('publicTheme', 'js/publicTheme.js');
	}

	/**
	 * @copydoc Plugin::getDisplayName()
	 */
	public function getDisplayName() {
		return __('plugins.themes.publicTheme.name');
	}

	/**
	 * @copydoc Plugin::getDescription()
	 */
	public function getDescription() {
		return __('plugins.themes.publicTheme.description');
	}

	/**
	 * Value of a switch. Read straight from the settings so it also works
	 * where init() has not run (the API).
	 */
	public function isOn($contextId, $name) {
		$value = $this->getSetting($contextId, $name);
		if ($value === null) {
			return true;
		}
		if (is_array($value)) {
			return !empty($value);
		}
		return (bool) $value && $value !== '0' && $value !== 'false';
	}

	/**
	 * Hook callback for 'CatalogBookHandler::book': data for the book
	 * template and metadata for the <head>.
	 *
	 * $args = array(&$request, &$submission)
	 */
	public function bookPage($hookName, $args) {
		if (!$this->isActive()) {
			return false;
		}
		$request = $args[0];
		$submission = $args[1];
		$context = $request->getContext();
		$templateMgr = TemplateManager::getManager($request);

		$this->import('classes.PublicThemeData');
		$this->import('classes.PublicThemeMeta');
		$data = PublicThemeData::forBook($this, $request, $context, $submission, $templateMgr->getTemplateVars('publication'));
		$templateMgr->assign('publicTheme', $data);

		foreach (PublicThemeMeta::headers($request, $context, $submission, $templateMgr->getTemplateVars('publication'), $data) as $name => $html) {
			$templateMgr->addHeader('publicTheme' . $name, $html);
		}
		return false;
	}

	/**
	 * Hook callback for 'LoadHandler': the JATS reader,
	 * /jats/view/{submissionId}/{submissionFileId}.
	 *
	 * $args = array(&$page, &$op, &$sourceFile)
	 */
	public function loadPageHandler($hookName, $args) {
		if ($args[0] !== 'jats' || $args[1] !== 'view' || !$this->isActive()) {
			return false;
		}
		$context = Application::get()->getRequest()->getContext();
		if (!$context || !$this->isOn($context->getId(), 'showJats')) {
			return false;
		}
		$this->import('pages.PublicThemeJatsHandler');
		PublicThemeJatsHandler::$plugin = $this;
		define('HANDLER_CLASS', 'PublicThemeJatsHandler');
		return true;
	}

	/**
	 * Hook callback for 'APIHandler::endpoints':
	 *   GET/PUT /submissions/publicTheme/config
	 *
	 * $args = array(&$endpoints, $apiHandler)
	 */
	public function addEndpoints($hookName, $args) {
		$endpoints =& $args[0];
		$handler = $args[1];
		if (!is_a($handler, 'PKPSubmissionHandler')) {
			return false;
		}
		$this->import('api.v1.PublicThemeConfigController');
		$controller = new PublicThemeConfigController($this);
		$pattern = $handler->getEndpointPattern() . '/publicTheme/config';
		$roles = array(ROLE_ID_MANAGER);
		$endpoints['GET'][] = array('pattern' => $pattern, 'handler' => array($controller, 'publicThemeGetConfig'), 'roles' => $roles);
		$endpoints['PUT'][] = array('pattern' => $pattern, 'handler' => array($controller, 'publicThemeEditConfig'), 'roles' => $roles);
		return false;
	}
}
