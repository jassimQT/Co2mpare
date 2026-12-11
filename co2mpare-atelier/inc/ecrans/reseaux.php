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
<article class="co2-verre co2-texte">
	<h1>Nos réseaux</h1>
	<p>Plus on est nombreux à changer de route, plus le compteur « Tous ensemble » grimpe. Fais connaître cO²mpare autour de toi !</p>
	<p class="co2-actions">
		<button type="button" class="co2-bouton co2-bouton-plein" data-action="partager"><?php echo co2mpare_icone( 'partage' ); // phpcs:ignore ?> Partager</button>
		<button type="button" class="co2-bouton" data-action="copier-lien">Copier le lien</button>
	</p>
	<ul class="co2-liens-partage">
		<?php foreach ( $liens as $nom => $lien ) : ?>
			<li><a class="co2-pastille" href="<?php echo esc_url( $lien ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $nom ); ?></a></li>
		<?php endforeach; ?>
	</ul>
	<p class="co2-petit">Les comptes officiels du projet seront ajoutés ici dès leur création.</p>
</article>
