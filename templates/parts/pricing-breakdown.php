<?php
/**
 * Pricing breakdown — tabs over 4 categories, each shows a definition list.
 *
 * The 4 category keys (`additional_fees`, `monthly_costs`, `total_loan`,
 * `monthly_expenses`) match the metabox keys defined in the property
 * post-type meta. Empty categories are skipped — both the tab and panel
 * disappear together so we never end up with an orphan tab pointing at
 * nothing.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type array<string, array<int, array{label:string,amount:int,description?:string}>> $data
 * }
 */

defined( 'ABSPATH' ) || exit;

$data = (array) ( $args['data'] ?? [] );
if ( empty( $data ) ) {
	return;
}

$labels = [
	'additional_fees'  => __( 'Additional Fees', 'estatein' ),
	'monthly_costs'    => __( 'Monthly Costs', 'estatein' ),
	'total_loan'       => __( 'Total Loan Amount', 'estatein' ),
	'monthly_expenses' => __( 'Monthly Expenses', 'estatein' ),
];

// First non-empty key drives the initial active state — guarantees the
// active tab matches a panel that actually renders.
$first_key = null;
foreach ( $labels as $key => $_label ) {
	if ( ! empty( $data[ $key ] ) ) {
		$first_key = $key;
		break;
	}
}
if ( $first_key === null ) {
	return;
}
?>
<div class="tabs pricing-breakdown" data-js="tabs">
	<div class="tabs__list" role="tablist">
		<?php foreach ( $labels as $key => $label ) :
			$rows = $data[ $key ] ?? [];
			if ( empty( $rows ) ) {
				continue;
			}
			$is_first = ( $key === $first_key );
			?>
			<button type="button" class="tabs__tab" role="tab"
			        id="tab-<?php echo esc_attr( $key ); ?>"
			        aria-selected="<?php echo $is_first ? 'true' : 'false'; ?>"
			        aria-controls="panel-<?php echo esc_attr( $key ); ?>"
			        tabindex="<?php echo $is_first ? '0' : '-1'; ?>"
			        data-js-tab="<?php echo esc_attr( $key ); ?>">
				<?php echo esc_html( $label ); ?>
			</button>
		<?php endforeach; ?>
	</div>
	<?php foreach ( $labels as $key => $label ) :
		$rows = $data[ $key ] ?? [];
		if ( empty( $rows ) ) {
			continue;
		}
		$is_first = ( $key === $first_key );
		?>
		<div class="tabs__panel<?php echo $is_first ? ' is-active' : ''; ?>"
		     id="panel-<?php echo esc_attr( $key ); ?>"
		     role="tabpanel" aria-labelledby="tab-<?php echo esc_attr( $key ); ?>"
		     data-js-panel="<?php echo esc_attr( $key ); ?>">
			<dl class="pricing-breakdown__list">
				<?php foreach ( $rows as $row ) :
					if ( ! is_array( $row ) ) {
						continue;
					}
					$row_label = (string) ( $row['label'] ?? '' );
					$amount    = (int)    ( $row['amount'] ?? 0 );
					$desc      = (string) ( $row['description'] ?? '' );
					if ( $row_label === '' ) {
						continue;
					}
					?>
					<div class="pricing-breakdown__row">
						<dt><?php echo esc_html( $row_label ); ?></dt>
						<dd class="pricing-breakdown__amount"><?php echo esc_html( estatein_format_price( $amount ) ); ?></dd>
						<?php if ( $desc !== '' ) : ?>
							<dd class="pricing-breakdown__desc"><?php echo esc_html( $desc ); ?></dd>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</dl>
		</div>
	<?php endforeach; ?>
</div>
