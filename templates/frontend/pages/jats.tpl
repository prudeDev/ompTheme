{**
 * plugins/themes/publicTheme/templates/frontend/pages/jats.tpl
 *
 * Copyright (c) 2026 VLIM
 * Author: David Prudencio
 * Distributed under the GNU GPL v3. See <https://www.gnu.org/licenses/>.
 *
 * Full text of a book rendered from its JATS file.
 *
 * @uses $jatsTitle string
 * @uses $jatsHtml string|null HTML built by PublicThemeJats (safe)
 * @uses $jatsBookUrl string
 * @uses $jatsBookTitle string
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated=$jatsTitle|escape}

<div class="page page_jats">
	<nav class="cmp_breadcrumbs" aria-label="{translate key="navigation.breadcrumbLabel"}">
		<ol>
			<li><a href="{url page="index" router=$smarty.const.ROUTE_PAGE}">{translate key="common.homepageNavigationLabel"}</a><span class="separator">/</span></li>
			<li><a href="{$jatsBookUrl|escape}">{$jatsBookTitle|escape}</a><span class="separator">/</span></li>
			<li class="current" aria-current="page">{translate key="plugins.themes.publicTheme.jats.heading"}</li>
		</ol>
	</nav>

	<h1>{$jatsTitle|escape}</h1>

	{if $jatsHtml}
		{$jatsHtml}
	{else}
		<p>{translate key="plugins.themes.publicTheme.jats.unreadable"}</p>
	{/if}

	<p class="pt_back"><a href="{$jatsBookUrl|escape}">{translate key="plugins.themes.publicTheme.jats.back"}</a></p>
</div>

{include file="frontend/components/footer.tpl"}
