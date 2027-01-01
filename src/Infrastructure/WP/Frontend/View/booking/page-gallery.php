<?php

/**
 * Server-rendered mosaic, with a single-photo fallback and compact tap controls.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);

\defined('ABSPATH') || exit;
/**
 * Accommodation content.
 *
 * @var array<string, mixed> $ameliastay_accommodation_page
 */
/**
 * Template data.
 *
 * @var array<string, mixed> $ameliastay_view
 */
?>
<div class="amst-page-gallery<?php 
echo \esc_attr(\count($ameliastay_accommodation_page['photos']) >= 3 ? ' amst-page-gallery--mosaic' : '');
?>">
	<div class="amst-room-gallery__main">
		<?php 
if (array() !== $ameliastay_accommodation_page['photos']) {
    ?>
			<img class="amst-room-gallery__image" src="<?php 
    echo \esc_url($ameliastay_accommodation_page['photos'][0]['url']);
    ?>" srcset="<?php 
    echo \esc_attr($ameliastay_accommodation_page['photos'][0]['srcset']);
    ?>" alt="<?php 
    echo \esc_attr($ameliastay_accommodation_page['photos'][0]['alt'] ? $ameliastay_accommodation_page['photos'][0]['alt'] : $ameliastay_accommodation_page['name']);
    ?>" width="<?php 
    echo \esc_attr((string) $ameliastay_accommodation_page['photos'][0]['width']);
    ?>" height="<?php 
    echo \esc_attr((string) $ameliastay_accommodation_page['photos'][0]['height']);
    ?>" data-wp-bind--src="state.roomMainPhoto.url" data-wp-bind--srcset="state.roomMainPhoto.srcset" data-wp-bind--alt="state.roomMainPhoto.alt" data-wp-bind--width="state.roomMainPhoto.width" data-wp-bind--height="state.roomMainPhoto.height" sizes="(max-width: 639px) 100vw, 740px" loading="eager" decoding="async">
		<?php 
} else {
    ?>
			<div class="amst-room-gallery__placeholder" aria-hidden="true"><svg class="amst-icon amst-icon--24"><use href="#amst-i-image"></use></svg></div>
		<?php 
}
?>
		<?php 
if (\count($ameliastay_accommodation_page['photos']) > 1) {
    ?>
			<button type="button" class="amst-room-gallery__previous has-background has-text-color" data-wp-on--click="actions.previousRoomPhoto" aria-label="<?php 
    echo \esc_attr($ameliastay_view['form']['labels']['previousPhoto']);
    ?>"></button>
			<button type="button" class="amst-room-gallery__next has-background has-text-color" data-wp-on--click="actions.nextRoomPhoto" aria-label="<?php 
    echo \esc_attr($ameliastay_view['form']['labels']['nextPhoto']);
    ?>"></button>
			<span class="amst-room-gallery__counter" data-wp-text="state.roomPhotoCounter">
			<?php 
    echo \esc_html(\strtr($ameliastay_view['form']['labels']['photoCounter'], array('{index}' => '1', '{count}' => (string) \count($ameliastay_accommodation_page['photos']))));
    ?>
																							</span>
		<?php 
}
?>
	</div>
	<?php 
if (\count($ameliastay_accommodation_page['photos']) >= 3) {
    ?>
		<?php 
    foreach (\array_slice($ameliastay_accommodation_page['photos'], 1, 2) as $ameliastay_photo) {
        ?>
			<img class="amst-page-gallery__side" src="<?php 
        echo \esc_url($ameliastay_photo['url']);
        ?>" srcset="<?php 
        echo \esc_attr($ameliastay_photo['srcset']);
        ?>" alt="<?php 
        echo \esc_attr($ameliastay_photo['alt'] ? $ameliastay_photo['alt'] : $ameliastay_accommodation_page['name']);
        ?>" width="<?php 
        echo \esc_attr((string) $ameliastay_photo['width']);
        ?>" height="<?php 
        echo \esc_attr((string) $ameliastay_photo['height']);
        ?>" sizes="370px" loading="lazy" decoding="async">
		<?php 
    }
    ?>
	<?php 
}
?>
	<?php 
if (array() !== $ameliastay_accommodation_page['photos']) {
    ?>
		<button type="button" class="amst-page-gallery__all amst-button amst-button--secondary amst-button--sm has-background has-text-color" data-wp-on--click="actions.openGallery"><svg class="amst-icon amst-icon--18" aria-hidden="true"><use href="#amst-i-image"></use></svg><span data-wp-text="state.pageShowAllPhotos"><?php 
    echo \esc_html($ameliastay_accommodation_page['photoLabel']);
    ?></span></button>
	<?php 
}
?>
</div>
<?php 
