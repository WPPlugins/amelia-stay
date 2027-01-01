<?php

/**
 * Public search results, loading state and retry notice.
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
<section class="amst-step amst-step--results amst-results" hidden data-wp-bind--hidden="!state.showResults">
	<div class="amst-book-notices" data-wp-context='{"bookArea":"results"}'><?php 
require __DIR__ . '/book-notice.php';
?></div>
	<header class="amst-results__header" hidden data-wp-bind--hidden="!state.showResultsHeader">
		<h2 class="amst-results__title" id="amst-results-title" data-amst-results-title tabindex="-1" data-wp-text="state.resultsTitle"></h2>
		<p class="amst-results__subtitle" data-wp-text="state.resultsSubtitle"></p>
	</header>
	<div class="amst-notice amst-notice--danger" role="alert" hidden data-wp-bind--hidden="!state.searchErrorVisible">
		<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-circle-alert"></use></svg>
		<span data-wp-text="state.searchErrorText"></span>
		<button type="button" class="amst-link has-background has-text-color" disabled data-wp-bind--disabled="!state.canRetrySearch" data-wp-bind--aria-disabled="!state.canRetrySearch" data-wp-on--click="actions.retrySearch"><?php 
echo \esc_html($ameliastay_view['form']['labels']['tryAgain']);
?></button>
	</div>
	<div class="amst-results__list" data-wp-bind--aria-busy="state.resultsLoading">
		<div class="amst-results__skeletons" hidden data-wp-bind--hidden="!state.resultsLoading">
			<?php 
for ($ameliastay_skeleton = 0; $ameliastay_skeleton < 3; ++$ameliastay_skeleton) {
    ?>
				<?php 
    require __DIR__ . '/skeleton.php';
    ?>
			<?php 
}
?>
		</div>
		<div class="amst-results__rows" hidden data-wp-bind--hidden="!state.resultsRowsVisible">
			<?php 
require __DIR__ . '/empty-state.php';
?>
			<div class="amst-notice amst-notice--outline amst-results__hidden" hidden data-wp-bind--hidden="!state.showHiddenRooms">
				<svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-info"></use></svg>
				<span><span data-wp-text="state.hiddenRoomsNotice.prefix"></span><strong data-wp-text="state.hiddenRoomsNotice.names"></strong><span data-wp-text="state.hiddenRoomsNotice.suffix"></span></span>
				<button type="button" class="amst-link has-background has-text-color" data-wp-on--click="actions.changeResultsGuests"><?php 
echo \esc_html($ameliastay_view['form']['labels']['changeGuests']);
?></button>
			</div>
			<template data-wp-each--room="state.availableRooms" data-wp-each-key="context.room.id">
				<?php 
require __DIR__ . '/room-card.php';
?>
			</template>
			<div class="amst-results__group" hidden data-wp-bind--hidden="!state.showUnavailableGroup">
				<h3><?php 
echo \esc_html($ameliastay_view['form']['labels']['unavailableGroupTitle']);
?></h3>
				<p><?php 
echo \esc_html($ameliastay_view['form']['labels']['unavailableGroupText']);
?></p>
			</div>
			<h3 class="amst-results__rooms-at" hidden data-wp-bind--hidden="!state.showRoomsAt" data-wp-text="state.roomsAtTitle"></h3>
			<div class="amst-results__unavailable" hidden data-wp-bind--hidden="!state.showUnavailableRooms">
			<template data-wp-each--room="state.unavailableRooms" data-wp-each-key="context.room.id">
				<?php 
require __DIR__ . '/room-card.php';
?>
			</template>
			</div>
		</div>
	</div>
</section>
<?php 
