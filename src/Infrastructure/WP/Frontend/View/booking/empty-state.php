<?php

/**
 * The one dominant reason for an empty results set.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);

\defined('ABSPATH') || exit;
/**
 * Template data.
 *
 * @var array<string, mixed> $ameliastay_view
 */
?>
<div class="amst-results-empty" hidden data-wp-bind--hidden="!state.hasEmptyState" data-wp-class--is-sold-out="state.emptySoldOut" data-wp-class--is-min-stay="state.emptyMinStay" data-wp-class--is-reason="state.emptyReason">
	<div class="amst-results-empty__icon" aria-hidden="true"><template data-wp-each--icon="state.emptyStateIcons"><svg class="amst-icon"><use data-wp-bind--href="state.emptyState.iconHref"></use></svg></template></div>
	<div class="amst-results-empty__body">
		<h2 class="amst-results-empty__title" data-amst-results-title tabindex="-1" data-wp-text="state.emptyState.title"></h2>
		<p class="amst-results-empty__text" data-wp-text="state.emptyState.text"></p>
	</div>
	<div class="amst-results-empty__actions">
		<button type="button" class="amst-button has-background has-text-color" hidden data-wp-bind--hidden="state.emptyUsesGuests" data-wp-class--amst-button--secondary="state.emptySoldOut" data-wp-class--amst-button--primary="!state.emptySoldOut" data-wp-class--amst-button--md="state.emptyMinStay" data-wp-class--amst-button--sm="!state.emptyMinStay" data-wp-on--click="actions.changeResultsDates"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-calendar"></use></svg><span><?php 
echo \esc_html($ameliastay_view['form']['labels']['changeDates']);
?></span></button>
		<button type="button" class="amst-button amst-button--primary amst-button--sm has-background has-text-color" hidden data-wp-bind--hidden="!state.emptyUsesGuests" data-wp-on--click="actions.changeResultsGuests"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-users"></use></svg><span><?php 
echo \esc_html($ameliastay_view['form']['labels']['changeGuests']);
?></span></button>
		<button type="button" class="amst-button amst-button--secondary amst-button--md has-background has-text-color" hidden data-wp-bind--hidden="!state.emptyState.suggestedCheckOut" data-wp-on--click="actions.searchMinimumStay" data-wp-text="state.emptyState.suggestionLabel"></button>
	</div>
</div>
<?php 
