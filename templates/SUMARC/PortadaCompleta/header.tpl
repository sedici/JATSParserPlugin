{include file={$baseFunctions}}
{include file={$palette}}

<table class="header-table">
    <tr>
        <td style="text-align: left;">{$journal_title}{if $issue_volume}, {if isset($translations.$locale_key.volume)}{$translations.$locale_key.volume} {/if}{$issue_volume}{/if}{if $issue_number}, {if isset($translations.$locale_key.number)}{$translations.$locale_key.number} {/if}{$issue_number}{/if}{if $issue_year} ({$issue_year}){/if}</td>
        <td style="text-align: right;">{if isset($doi) && $doi}<a class="header-link" href="https://doi.org/{$doi}">https://doi.org/{$doi}</a>{/if}</td>
    </tr>
</table>
