<?php

/**
 * Écran « Performances » : indicateurs de la période choisie (7 jours, 30 jours, 90 jours,
 * 12 mois ou dates personnalisées), calculés à partir des compteurs locaux, comparés à la
 * période précédente, avec une bulle d'explication pour chaque indicateur. Version Pro :
 * courbes, tunnel de commande (tous les paniers, produits physiques ou digitaux), moyens
 * de paiement, upsell et option cadeau, et (plans Pro et Agence) moyenne + médiane des
 * boutiques comparables renvoyées par l'API benchmark, si elle les fournit.
 *
 * L'appel au benchmark n'a lieu qu'à l'ouverture de l'écran, au plus une fois par
 * 24 h et par période (transient).
 * Affichage : Stats_Dashboard (assets/css/performance.css, assets/js/performance.js).
 *
 * @package ChicCheckout
 */
namespace ChicCheckout;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
final class Stats_Performance {
    const PAGE_SLUG = 'chic-checkout-performance';

    const BENCHMARK_TRANSIENT = 'chic_checkout_stats_benchmark';

    const DAYS = 30;

    /** Périodes pour lesquelles l'API benchmark compare (paramètre days, 7 à 90). */
    const BENCHMARK_PERIODS = array(7, 30, 90);

    /** @var string */
    private $page_hook = '';

    public function __construct() {
        add_action( 'admin_menu', array($this, 'register_page'), 20 );
        add_action( 'admin_enqueue_scripts', array($this, 'enqueue') );
    }

    public function register_page() : void {
        $this->page_hook = (string) add_submenu_page(
            Settings::PAGE_SLUG,
            __( 'Performance', 'chic-checkout' ),
            __( 'Performance', 'chic-checkout' ),
            'manage_woocommerce',
            self::PAGE_SLUG,
            array($this, 'render')
        );
    }

    public function enqueue( string $hook ) : void {
        if ( '' !== $this->page_hook ) {
            Stats_Dashboard::enqueue( $hook, $this->page_hook );
        }
    }

    /** Efface les comparatifs en cache (toutes périodes). */
    public static function clear_benchmark() : void {
        delete_transient( self::BENCHMARK_TRANSIENT );
        foreach ( self::BENCHMARK_PERIODS as $days ) {
            delete_transient( self::BENCHMARK_TRANSIENT . '_' . $days );
        }
    }

    /**
     * Compteurs d'une période, indexés « metric|dim_key=dim_value », et « metric|* » pour la
     * somme de toutes les dimensions d'une métrique.
     *
     * @return array<string, float>
     */
    public static function counts( string $from, string $to ) : array {
        $c = array();
        foreach ( Stats_Store::totals( $from, $to ) as $row ) {
            $key = $row['metric'] . (( '' !== $row['dim_key'] ? '|' . $row['dim_key'] . '=' . $row['dim_value'] : '' ));
            $c[$key] = ($c[$key] ?? 0) + $row['value'];
            $c[$row['metric'] . '|*'] = ($c[$row['metric'] . '|*'] ?? 0) + $row['value'];
        }
        return $c;
    }

    private static function ratio( float $num, float $den ) : ?float {
        return ( $den > 0 ? $num / $den : null );
    }

    /** Commandes payées en paiement express depuis le panier (ne traversent pas le checkout). */
    private static function express_orders( array $c ) : float {
        return (float) (($c['order_paid_by|flow=express_apple_pay'] ?? 0) + ($c['order_paid_by|flow=express_google_pay'] ?? 0) + ($c['order_paid_by|flow=express_paypal'] ?? 0));
    }

    /**
     * Indicateurs de la version gratuite : commandes payées, finalisation du panier
     * (commande payée après affichage du panier) et du checkout.
     *
     * @return array<string, array{label:string,kind:string,value:float|null}>
     */
    public static function free_indicators( string $from, string $to ) : array {
        $c = self::counts( $from, $to );
        $paid = (float) ($c['order_paid'] ?? 0);
        $checkout = max( 0, $paid - self::express_orders( $c ) );
        return array(
            'orders'              => array(
                'label' => __( 'Paid orders', 'chic-checkout' ),
                'kind'  => 'count',
                'value' => $paid,
            ),
            'cart_to_order'       => array(
                'label' => __( 'Cart completion (cart → order)', 'chic-checkout' ),
                'kind'  => 'rate',
                'value' => self::ratio( $paid, (float) ($c['cart_viewed'] ?? 0) ),
            ),
            'checkout_completion' => array(
                'label' => __( 'Checkout completion', 'chic-checkout' ),
                'kind'  => 'rate',
                'value' => self::ratio( $checkout, (float) ($c['checkout_started'] ?? 0) ),
            ),
        );
    }

    /** Explications communes aux deux versions (bulles « i »). */
    private static function free_explanations() : array {
        return array(
            'orders'              => __( 'Number of orders actually paid over the period, whatever the payment method.', 'chic-checkout' ),
            'cart_to_order'       => __( 'Out of 100 visitors who open their cart, how many end up paying for their order. This is the most overall indicator of your sales funnel: the higher, the better.', 'chic-checkout' ),
            'checkout_completion' => __( 'Among the people who reach the order page (the checkout), the share who actually buy. Example: 100 people reach the checkout, 45 pay, the rate is 45%. Express payments from the cart are not counted here.', 'chic-checkout' ),
            'orders_chart'        => __( 'Number of paid orders, day by day (or week by week over 12 months). Hover over the curve to see the details.', 'chic-checkout' ),
        );
    }

    public function render() : void {
        if ( !current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        $this->render_free();
    }

    /** En-tête commun et écran « statistiques désactivées ». Renvoie false si rien à afficher. */
    private static function render_header( bool $pro ) : bool {
        ?>
		<header class="chic-perf__header">
			<h1><?php 
        esc_html_e( 'Checkout performance', 'chic-checkout' );
        ?></h1>
			<p class="chic-perf__intro"><?php 
        esc_html_e( 'What happens between the cart and the paid order. Click or hover over the “i” icons to find out what each figure measures.', 'chic-checkout' );
        ?></p>
		</header>
		<?php 
        if ( Stats_Settings::is_enabled() ) {
            return true;
        }
        ?>
		<div class="chic-panel chic-empty">
			<span class="chic-empty__icon"><?php 
        Stats_Dashboard::icon( 'chart' );
        ?></span>
			<h2><?php 
        esc_html_e( 'Enable statistics to see your performance', 'chic-checkout' );
        ?></h2>
			<p>
				<?php 
        echo esc_html( ( $pro ? __( 'Track your cart → order conversion here, drop-off at each step, your average order value and the effect of upsells and the gift option, with charts over the period of your choice.', 'chic-checkout' ) : __( 'Track your paid orders here and the completion rate of your cart and checkout. Calculated on your site, nothing is sent.', 'chic-checkout' ) ) );
        ?>
			</p>
			<a class="button button-primary" href="<?php 
        echo esc_url( Settings::tab_url( 'stats' ) );
        ?>"><?php 
        esc_html_e( 'Enable in Settings → Statistics', 'chic-checkout' );
        ?></a>
		</div>
		<?php 
        return false;
    }

    /** Écran de la version gratuite (ou Pro sans licence valide). */
    private function render_free() : void {
        ?>
		<div class="wrap chic-perf">
			<?php 
        if ( self::render_header( false ) ) {
            ?>
				<?php 
            $period = Stats_Dashboard::period();
            $current = self::free_indicators( $period['from'], $period['to'] );
            $previous = ( $period['comparable'] ? self::free_indicators( $period['prev_from'], $period['prev_to'] ) : array() );
            $texts = self::free_explanations();
            $icons = array(
                'orders'              => 'bag',
                'cart_to_order'       => 'target',
                'checkout_completion' => 'check',
            );
            Stats_Dashboard::render_period_nav( $period, self::PAGE_SLUG );
            ?>
				<div class="chic-grid chic-grid--3">
					<?php 
            $i = 0;
            foreach ( $current as $id => $indicator ) {
                Stats_Dashboard::render_card( array(
                    'icon'  => $icons[$id],
                    'label' => $indicator['label'],
                    'info'  => $texts[$id],
                    'value' => Stats_Dashboard::format( $indicator['kind'], $indicator['value'] ),
                    'delta' => ( isset( $previous[$id] ) ? Stats_Dashboard::delta( $indicator['kind'], $indicator['value'], $previous[$id]['value'] ) : null ),
                ), $i++ );
            }
            ?>
				</div>
				<?php 
            $rows = Stats_Store::daily_totals( $period['from'], $period['to'], array('order_paid') );
            Stats_Dashboard::render_chart(
                array(array(
                    'id'     => 'orders',
                    'label'  => __( 'Paid orders', 'chic-checkout' ),
                    'kind'   => 'count',
                    'values' => Stats_Dashboard::buckets( $period, $rows, static fn( $row ) => (float) $row['value'] ),
                    'total'  => Stats_Dashboard::format( 'count', $current['orders']['value'] ),
                )),
                $period,
                __( 'Orders over time', 'chic-checkout' ),
                $texts['orders_chart']
            );
            ?>
			<?php 
        }
        ?>
			<?php 
        if ( !Edition::has_pro_code() ) {
            Pro_Upsell::render( 'stats' );
        }
        ?>
		</div>
		<?php 
    }

}
