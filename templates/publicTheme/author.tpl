{**
 * plugins/themes/publicTheme/templates/publicTheme/author.tpl
 *
 * Copyright (c) 2026 VLIM
 * Author: David Prudencio
 * Distributed under the GNU GPL v3. See <https://www.gnu.org/licenses/>.
 *
 * One author: name, affiliation with its ROR, and ORCID. Following ORCID's
 * display guidelines, the iD icon is shown only for iDs the author
 * confirmed through ORCID (orcidAuthenticated).
 *
 * @uses $author Author
 * @uses $identifyAsEditors bool
 * @uses $compact bool one line, for chapter authors
 *}
{assign var=orcid value=$author->getOrcid()}
{assign var=ror value=$author->getData('rorId')}
<div class="sub_item pt_author{if $compact} pt_author_compact{/if}">
	<div class="label">
		{if $identifyAsEditors}
			{translate key="submission.editorName" editorName=$author->getFullName()|escape}
		{else}
			{$author->getFullName()|escape}
		{/if}
	</div>
	{if $author->getLocalizedAffiliation()}
		<div class="value pt_affiliation">
			{$author->getLocalizedAffiliation()|escape}
			{if $ror}
				<a class="pt_ror" href="{$ror|escape}" target="_blank" rel="noopener">
					<span aria-hidden="true">ROR</span>
					<span class="pkp_screen_reader">{translate key="plugins.themes.publicTheme.rorOf" affiliation=$author->getLocalizedAffiliation()|escape}</span>
				</a>
			{/if}
		</div>
	{/if}
	{if $orcid}
		<div class="pt_orcid">
			{if $author->getData('orcidAuthenticated')}
				<a href="{$orcid|escape}" target="_blank" rel="noopener" class="pt_orcid_authenticated">
					<img src="{$publicTheme.orcidIcon|escape}" alt="" width="16" height="16">
					<span class="pkp_screen_reader">{translate key="plugins.themes.publicTheme.orcidAuthenticated"}</span>
					{$orcid|escape}
				</a>
			{else}
				<a href="{$orcid|escape}" target="_blank" rel="noopener">{$orcid|escape}</a>
			{/if}
		</div>
	{/if}
</div>
