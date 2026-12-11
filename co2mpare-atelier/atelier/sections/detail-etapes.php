<?php defined( 'ABSPATH' ) || exit; ?>
<div class="co2-detail">
	<ol class="co2-frise" data-etapes aria-live="polite">
		<li class="co2-chargement"><div class="co2-squelette"></div></li>
	</ol>
	<div class="co2-chiffres" data-chiffres>
		<?php for ( $i = 0; $i < 4; $i++ ) : ?><div class="co2-chiffre co2-verre co2-chargement"><div class="co2-squelette"></div></div><?php endfor; ?>
	</div>
</div>