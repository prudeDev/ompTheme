<?php

/**
 * @file plugins/themes/publicTheme/api/v1/PublicThemeConfigController.inc.php
 *
 * Copyright (c) 2026 VLIM
 * Author: David Prudencio
 * Distributed under the GNU GPL v3. See <https://www.gnu.org/licenses/>.
 *
 * @class PublicThemeConfigController
 * @ingroup plugins_themes_publicTheme
 *
 * @brief Switches of the theme, for the backoffice:
 *        GET/PUT /api/v1/submissions/publicTheme/config
 *        Body: { showCrossmark, showCitedBy, showPlumx, showDimensions, showJats }
 *
 *        Authorization (manager role + press) is enforced by the core
 *        PKPSubmissionHandler before any method runs.
 */

class PublicThemeConfigController {

	/** @var PublicThemePlugin */
	protected $plugin;

	public function __construct($plugin) {
		$this->plugin = $plugin;
	}

	public function publicThemeGetConfig($slimRequest, $response, $args) {
		return $response->withJson($this->view(), 200);
	}

	public function publicThemeEditConfig($slimRequest, $response, $args) {
		$context = Application::get()->getRequest()->getContext();
		$params = (array) $slimRequest->getParsedBody();

		$errors = array();
		foreach ($params as $name => $value) {
			if (!in_array($name, PublicThemePlugin::SWITCHES, true)) {
				$errors[$name] = array(__('plugins.themes.publicTheme.api.unknownField'));
			} elseif (!is_bool($value)) {
				$errors[$name] = array(__('plugins.themes.publicTheme.api.boolean'));
			}
		}
		if ($errors) {
			return $response->withStatus(400)->withJson($errors);
		}

		foreach ($params as $name => $value) {
			// Stored as OMP's appearance form does: a list with true, or empty
			$this->plugin->updateSetting($context->getId(), $name, $value ? array(true) : array(), 'object');
		}
		return $response->withJson($this->view(), 200);
	}

	protected function view() {
		$context = Application::get()->getRequest()->getContext();
		$view = array('active' => $this->plugin->isActive());
		foreach (PublicThemePlugin::SWITCHES as $name) {
			$view[$name] = $this->plugin->isOn($context->getId(), $name);
		}
		return $view;
	}
}
