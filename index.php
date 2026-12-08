<?php

/**
 * @defgroup plugins_themes_publicTheme Public Theme
 */

/**
 * @file plugins/themes/publicTheme/index.php
 *
 * Copyright (c) 2026 VLIM
 * Author: David Prudencio
 * Distributed under the GNU GPL v3. See <https://www.gnu.org/licenses/>.
 *
 * @ingroup plugins_themes_publicTheme
 * @brief Wrapper for the public theme.
 */

require_once('PublicThemePlugin.inc.php');

return new PublicThemePlugin();
