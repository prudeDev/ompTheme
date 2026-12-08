{**
 * plugins/themes/publicTheme/templates/publicTheme/bookSections.tpl
 *
 * Copyright (c) 2026 VLIM
 * Author: David Prudencio
 * Distributed under the GNU GPL v3. See <https://www.gnu.org/licenses/>.
 *
 * Sections of the book page: full text (JATS), funding, contributions
 * (CRediT) and cited by.
 *
 * @uses $publicTheme array see PublicThemeData::forBook()
 *}
{if $publicTheme.jats}
	<div class="item pt_jats">
		<h2 class="label">{translate key="plugins.themes.publicTheme.jats.heading"}</h2>
		<ul class="value">
			{foreach from=$publicTheme.jats item=jatsFile}
				<li><a href="{$jatsFile.url|escape}">{translate key="plugins.themes.publicTheme.jats.read"}{if $publicTheme.jats|@count > 1}: {$jatsFile.name|escape}{/if}</a></li>
			{/foreach}
		</ul>
	</div>
{/if}

{if $publicTheme.funders}
	<div class="item pt_funders">
		<h2 class="label">{translate key="plugins.themes.publicTheme.funders"}</h2>
		<ul class="value">
			{foreach from=$publicTheme.funders item=funder}
				<li>
					{if $funder.url}
						<a href="{$funder.url|escape}" target="_blank" rel="noopener">{$funder.name|escape}</a>
					{else}
						{$funder.name|escape}
					{/if}
					{if $funder.awards}
						<span class="pt_awards">({translate key="plugins.themes.publicTheme.awards"} {foreach name=awards from=$funder.awards item=award}{$award|escape}{if !$smarty.foreach.awards.last}, {/if}{/foreach})</span>
					{/if}
				</li>
			{/foreach}
		</ul>
	</div>
{/if}

{if $publicTheme.contributions}
	<div class="item pt_contributions">
		<h2 class="label">{translate key="plugins.themes.publicTheme.contributions"}</h2>
		<dl class="value">
			{foreach from=$publicTheme.contributions item=contribution}
				<dt>{$contribution.name|escape}</dt>
				<dd>
					{foreach name=roles from=$contribution.roles item=role}
						{capture assign=roleKey}plugins.themes.publicTheme.credit.{$role}{/capture}
						{translate key=$roleKey}{if !$smarty.foreach.roles.last}, {/if}
					{/foreach}
				</dd>
			{/foreach}
		</dl>
		<p class="pt_credit_note"><a href="https://credit.niso.org/" target="_blank" rel="noopener">{translate key="plugins.themes.publicTheme.creditTaxonomy"}</a></p>
	</div>
{/if}

{if $publicTheme.citedBy}
	<div class="item pt_cited_by">
		<h2 class="label">{translate key="plugins.themes.publicTheme.citedBy" count=$publicTheme.citedBy|@count}</h2>
		<ul class="value">
			{foreach from=$publicTheme.citedBy item=citing}
				<li>
					{if $citing.authors}{foreach name=citingAuthors from=$citing.authors item=citingAuthor}{$citingAuthor|escape}{if !$smarty.foreach.citingAuthors.last}, {/if}{/foreach}. {/if}
					{if $citing.year}({$citing.year|escape}). {/if}
					{$citing.title|escape}.
					{if $citing.container}<em>{$citing.container|escape}</em>. {/if}
					{if $citing.doi}<a href="https://doi.org/{$citing.doi|escape}" target="_blank" rel="noopener">https://doi.org/{$citing.doi|escape}</a>{/if}
				</li>
			{/foreach}
		</ul>
		<p class="pt_source">{translate key="plugins.themes.publicTheme.citedBySource"}</p>
	</div>
{/if}
