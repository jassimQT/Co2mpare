<?php defined( 'ABSPATH' ) || exit; ?>
<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$url   = rawurlencode( home_url( '/' ) );
$texte = rawurlencode( 'Je compare mes trajets avec cO²mpare : temps, coût et CO₂ en quelques secondes.' );
$liens = array(
	'WhatsApp' => 'https://wa.me/?text=' . $texte . '%20' . $url,
	'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $url,
	'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url,
	'Bluesky'  => 'https://bsky.app/intent/compose?text=' . $texte . '%20' . $url,
	'E-mail'   => 'mailto:?subject=' . rawurlencode( 'cO²mpare' ) . '&body=' . $texte . '%20' . $url,
);
?>
<p class="co2-actions">
		<button type="button" class="co2-bouton co2-bouton-plein" data-action="partager"><?php echo co2mpare_icone( 'partage' ); // phpcs:ignore ?> <?php echo esc_html( $libelle_atelier( 't1', 'Partager' ) ); ?></button>
		<button type="button" class="co2-bouton" data-action="copier-lien"><?php echo esc_html( $libelle_atelier( 't2', 'Copier le lien' ) ); ?></button>
	</p>
	<ul class="co2-liens-partage">
		<?php foreach ( $liens as $nom => $lien ) : ?>
			<li><a class="co2-pastille" href="<?php echo esc_url( $lien ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $nom ); ?></a></li>
		<?php endforeach; ?>
	</ul>