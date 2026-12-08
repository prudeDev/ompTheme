{**
 * plugins/themes/publicTheme/templates/publicTheme/badges.tpl
 *
 * Copyright (c) 2026 VLIM
 * Author: David Prudencio
 * Distributed under the GNU GPL v3. See <https://www.gnu.org/licenses/>.
 *
 * Crossmark, PlumX and Dimensions. Their scripts are not in the page: the
 * theme's script loads each one when its badge scrolls into view.
 *
 * @uses $publicTheme array see PublicThemeData::forBook()
 *}
{if $publicTheme.doi && ($publicTheme.crossmark || $publicTheme.plumx || $publicTheme.dimensions)}
	<div class="item pt_badges">
		<h2 class="label">{translate key="plugins.themes.publicTheme.metrics"}</h2>

		{if $publicTheme.crossmark}
			<div class="sub_item pt_crossmark">
				<a data-target="crossmark" href="https://crossmark.crossref.org/dialog/?doi={$publicTheme.doi|escape:"url"}" target="_blank" rel="noopener" data-pt-lazy="https://crossmark-cdn.crossref.org/widget/v2.0/widget.js">
					<img src="https://crossmark-cdn.crossref.org/widget/v2.0/logos/CROSSMARK_Color_horizontal.svg" width="150" height="40" loading="lazy" alt="{translate key="plugins.themes.publicTheme.crossmark"}">
				</a>
			</div>
		{/if}

		{if $publicTheme.plumx}
			<div class="sub_item pt_plumx">
				<a href="https://plu.mx/plum/a/?doi={$publicTheme.doi|escape:"url"}" class="plumx-plum-print-popup" data-popup="right" data-size="medium" data-hide-when-empty="true" data-pt-lazy="https://cdn.plu.mx/widget-popup.js" target="_blank" rel="noopener">{translate key="plugins.themes.publicTheme.plumx"}</a>
			</div>
		{/if}

		{if $publicTheme.dimensions}
			<div class="sub_item pt_dimensions">
				<span class="__dimensions_badge_embed__" data-doi="{$publicTheme.doi|escape}" data-style="small_circle" data-legend="hover-right" data-hide-zero-citations="true" data-pt-lazy="https://badge.dimensions.ai/badge.js"></span>
			</div>
		{/if}
	</div>
{/if}
