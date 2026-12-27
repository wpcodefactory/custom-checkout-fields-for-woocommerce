<?php
/**
 * Custom Checkout Fields for WooCommerce - Settings
 *
 * @version 2.0.0
 * @since   1.0.0
 *
 * @author  Algoritmika Ltd.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Settings_CCF' ) ) :

class Alg_WC_Settings_CCF extends WC_Settings_Page {

	/**
	 * Constructor.
	 *
	 * @version 2.0.0
	 * @since   1.0.0
	 */
	function __construct() {

		$this->id    = ALG_WC_CCF_ID;
		$this->label = __( 'Custom Checkout Fields', 'custom-checkout-fields-for-woocommerce' );
		parent::__construct();

		add_filter( 'woocommerce_admin_settings_sanitize_option', array( $this, 'custom_sanitize' ), PHP_INT_MAX, 3 );

		// Design
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );
		add_action( 'all_admin_notices',     array( $this, 'output_header' ), 0 );

		// Sections
		require_once plugin_dir_path( __FILE__ ) . 'alg-wc-ccf-options.php';
		require_once plugin_dir_path( __FILE__ ) . 'alg-wc-ccf-pro-options.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-ccf-settings-section.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-ccf-settings-field.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-ccf-settings-general.php';
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			new Alg_WC_CCF_Settings_Field( $i );
		}

	}

	/**
	 * is_plugin_tab.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function is_plugin_tab() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		return (
			isset( $_GET['page'], $_GET['tab'] ) &&
			'wc-settings' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) &&
			$this->id === sanitize_text_field( wp_unslash( $_GET['tab'] ) )
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * enqueue_admin_styles.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function enqueue_admin_styles() {
		if ( $this->is_plugin_tab() ) {
			wp_enqueue_style(
				'alg-wc-ccf-admin',
				alg_wc_custom_checkout_fields()->plugin_url() . '/includes/css/alg-wc-ccf-admin.css',
				array(),
				ALG_WC_CCF_VERSION . '.' . filemtime( dirname( __DIR__ ) . '/css/alg-wc-ccf-admin.css' ) // Caches must not serve an older file
			);
		}
	}

	/**
	 * output_header.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function output_header() {
		if ( ! $this->is_plugin_tab() ) {
			return;
		}
		global $current_section;
		$this->remove_library_title();
		$sections = $this->get_sections();
		$tabs     = $sections;
		$is_field = ( '' !== (string) $current_section );
		if ( count( $sections ) > 11 ) {
			// Many fields: they get a row of their own
			$tabs = array( '' => $sections[''], 'field_1' => __( 'Fields', 'custom-checkout-fields-for-woocommerce' ) );
			unset( $sections[''] );
		} else {
			$sections = array();
		}
		?>
		<?php // The second class is for the scroll script of the WPFactory admin menu library. ?>
		<div class="alg-wc-ccf-header wpfam-woocommerce-layout__header has-tabs">
			<div class="alg-wc-ccf-header__top">
				<img src="<?php echo esc_url( alg_wc_custom_checkout_fields()->plugin_url() . '/includes/images/icon.svg' ); ?>" alt="" width="40" height="40">
				<div class="alg-wc-ccf-header__name">
					<h1><?php esc_html_e( 'WooCommerce Additional Checkout Fields Customizer', 'custom-checkout-fields-for-woocommerce' ); ?></h1>
					<span>
						<?php
						/* Translators: %s: Version number. */
						echo esc_html( sprintf( __( 'Version %s', 'custom-checkout-fields-for-woocommerce' ), ALG_WC_CCF_VERSION ) );
						?>
					</span>
				</div>
				<div class="alg-wc-ccf-header__links">
					<a href="https://wpfactory.com/docs/custom-checkout-fields/" target="_blank"><?php esc_html_e( 'Documentation', 'custom-checkout-fields-for-woocommerce' ); ?></a>
					<a href="https://wpfactory.com/contact-us/" target="_blank"><?php esc_html_e( 'Support', 'custom-checkout-fields-for-woocommerce' ); ?></a>
				</div>
			</div>
			<nav class="alg-wc-ccf-header__tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'custom-checkout-fields-for-woocommerce' ); ?>">
				<?php $this->output_links( $tabs, ( $sections && $is_field ? 'field_1' : $current_section ) ); ?>
			</nav>
			<?php if ( $sections && $is_field ) : ?>
				<nav class="alg-wc-ccf-header__subtabs" aria-label="<?php esc_attr_e( 'Fields', 'custom-checkout-fields-for-woocommerce' ); ?>">
					<?php $this->output_links( $sections, $current_section ); ?>
				</nav>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * output_links.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function output_links( $links, $current ) {
		foreach ( $links as $id => $label ) {
			echo '<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=' . $this->id . '&section=' . sanitize_title( $id ) ) ) . '"' .
				( (string) $id === (string) $current ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
	}

	/**
	 * remove_library_title.
	 *
	 * The header has the title already.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function remove_library_title() {
		global $wp_filter;
		if ( empty( $wp_filter['all_admin_notices'] ) ) {
			return;
		}
		foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$function = $callback['function'];
				if (
					is_array( $function ) &&
					is_a( $function[0], 'WPFactory\\WPFactory_Admin_Menu\\WC_Settings_Menu_Item_Swapper' ) &&
					'add_page_title' === $function[1]
				) {
					remove_action( 'all_admin_notices', $function, $priority );
				}
			}
		}
	}

	/**
	 * output_sections.
	 *
	 * The sections are tabs in the header.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function output_sections() {}

	/**
	 * get_pro_box.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function get_pro_box() {
		return '<div class="alg-wc-ccf-card alg-wc-ccf-pro-box">' .
			'<h2>' . esc_html__( 'Do more with Pro', 'custom-checkout-fields-for-woocommerce' ) . '</h2>' .
			'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', array(
				__( 'As many custom fields as you need', 'custom-checkout-fields-for-woocommerce' ),
				__( 'Delivery and pickup dates with time slots and a maximum number of orders', 'custom-checkout-fields-for-woocommerce' ),
				__( 'File uploads', 'custom-checkout-fields-for-woocommerce' ),
				__( 'Rules by product, quantity, payment method, shipping method and other fields', 'custom-checkout-fields-for-woocommerce' ),
				__( 'A price for each option, prices per item, and discounts', 'custom-checkout-fields-for-woocommerce' ),
				__( 'Answers on the orders list, with filters and CSV export', 'custom-checkout-fields-for-woocommerce' ),
				__( 'Customers can change their answers in My Account', 'custom-checkout-fields-for-woocommerce' ),
				__( 'More places on the checkout, and your own sections', 'custom-checkout-fields-for-woocommerce' ),
				__( 'Rules for the answers, such as digits only or an exact length', 'custom-checkout-fields-for-woocommerce' ),
			) ) ) . '</li></ul>' .
			'<a class="button button-primary" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Get the Pro version', 'custom-checkout-fields-for-woocommerce' ) . '</a>' .
		'</div>';
	}

	/**
	 * get_pro_url.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function get_pro_url() {
		return 'https://wpfactory.com/item/custom-checkout-fields-for-woocommerce/';
	}

	/**
	 * output.
	 *
	 * Every settings section is a card. Pro options are locked in the free version.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function output() {
		$pro_box = apply_filters( 'alg_wc_ccf_settings', $this->get_pro_box() );
		$is_free = ( '' !== $pro_box );
		$badge   = ' <a class="alg-wc-ccf-pro-badge" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '" title="' . esc_attr__( 'You will need the Pro version for this option.', 'custom-checkout-fields-for-woocommerce' ) . '">' . esc_html__( 'Pro', 'custom-checkout-fields-for-woocommerce' ) . '</a>';
		$is_card = false; // Is it a card with Pro options only?
		echo '<div class="alg-wc-ccf' . ( $is_free ? ' has-pro-box' : '' ) . '">' . wp_kses_post( $pro_box ) . '<div class="alg-wc-ccf-main">';
		foreach ( $this->get_settings() as $field ) {
			$is_locked = ( $is_free && ! empty( $field['alg_wc_ccf_is_pro'] ) );
			if ( 'title' === $field['type'] ) {
				$is_card = $is_locked;
				echo '<div class="alg-wc-ccf-card' . ( $is_card ? ' is-pro' : '' ) . '">';
				if ( $is_card ) {
					echo '<div class="alg-wc-ccf-pro-head" id="' . esc_attr( $field['id'] ) . '-description"><div><h2>' . esc_html( $field['title'] ) . ' <span class="alg-wc-ccf-pro-badge">' . esc_html__( 'Pro', 'custom-checkout-fields-for-woocommerce' ) . '</span></h2>' .
						( ! empty( $field['desc'] ) ? '<p>' . esc_html( $field['desc'] ) . '</p>' : '' ) . '</div>' .
						'<a class="button" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Unlock with Pro', 'custom-checkout-fields-for-woocommerce' ) . '</a></div><table class="form-table">';
					continue;
				}
			}
			if ( $is_locked && 'alg_wc_ccf_rules' === $field['type'] ) {
				echo '<tr><th scope="row" class="titledesc">' . esc_html( $field['title'] ) . '</th><td class="forminp"><button type="button" class="button" disabled>' . esc_html__( 'Add condition', 'custom-checkout-fields-for-woocommerce' ) . '</button></td></tr>';
				continue;
			}
			if ( empty( $field['title'] ) && ! in_array( $field['type'], array( 'title', 'sectionend' ), true ) ) {
				// Rows without a title belong to the row above: screen readers need a name
				$name = wp_strip_all_tags( ! empty( $field['desc'] ) ? $field['desc'] : ( isset( $field['desc_tip'] ) && is_string( $field['desc_tip'] ) ? $field['desc_tip'] : '' ) );
				if ( '' !== $name && 'checkbox' !== $field['type'] ) {
					$field['custom_attributes']               = ( isset( $field['custom_attributes'] ) ? (array) $field['custom_attributes'] : array() );
					$field['custom_attributes']['aria-label'] = $name;
				}
			}
			ob_start();
			WC_Admin_Settings::output_fields( array( $field ) );
			$html = ob_get_clean();
			if ( empty( $field['title'] ) ) {
				$html = preg_replace( '~<tr\b~', '<tr data-alg-wc-ccf-more', $html, 1 );
			}
			if ( $is_locked && ! $is_card && ! empty( $field['title'] ) ) {
				$html = preg_replace( '~</th>~', str_replace( '$', '\$', $badge ) . '</th>', $html, 1 );
			}
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WooCommerce.
			if ( 'sectionend' === $field['type'] ) {
				echo '</div>';
			}
		}
		echo '</div></div>';
	}

	/**
	 * custom_sanitize.
	 *
	 * @version 1.6.0
	 * @since   1.6.0
	 */
	function custom_sanitize( $value, $option, $raw_value ) {
		return (
			(
				! empty( $option['alg_wc_ccf_sanitize'] ) &&
				( $func = $option['alg_wc_ccf_sanitize'] ) &&
				function_exists( $func )
			) ?
			$func( $raw_value ) :
			$value
		);
	}

	/**
	 * get_settings.
	 *
	 * @version 1.4.0
	 * @since   1.0.0
	 */
	function get_settings() {
		global $current_section;
		return $this->add_wc_ccf_id(
			array_merge(
				apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() ),
				array(
					array(
						'title'     => __( 'Reset Settings', 'custom-checkout-fields-for-woocommerce' ),
						'type'      => 'title',
						'id'        => $current_section . '_' . 'reset_options',
					),
					array(
						'title'     => __( 'Reset section settings', 'custom-checkout-fields-for-woocommerce' ),
						'desc'      => '<strong>' . __( 'Reset', 'custom-checkout-fields-for-woocommerce' ) . '</strong>',
						'desc_tip'  => __( 'Check the box and save changes to reset.', 'custom-checkout-fields-for-woocommerce' ),
						'id'        => $current_section . '_' . 'reset',
						'default'   => 'no',
						'type'      => 'checkbox',
					),
					array(
						'type'      => 'sectionend',
						'id'        => $current_section . '_' . 'reset_options',
					),
				)
			)
		);
	}

	/**
	 * add_wc_ccf_id.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function add_wc_ccf_id( $settings ) {
		$settings_with_id = array();
		foreach ( $settings as $setting ) {
			$setting['id'] = ALG_WC_CCF_ID . '_' . $setting['id'];
			$settings_with_id[] = $setting;
		}
		return $settings_with_id;
	}

	/**
	 * maybe_reset_settings.
	 *
	 * @version 1.1.0
	 * @since   1.0.0
	 */
	function maybe_reset_settings() {
		global $current_section;
		if ( 'yes' === alg_wc_ccf_get_option( $current_section . '_' . 'reset', 'no' ) ) {
			foreach ( $this->get_settings() as $value ) {
				if ( isset( $value['id'] ) ) {
					$id = explode( '[', $value['id'] );
					delete_option( $id[0] );
				}
			}
		}
	}

	/**
	 * Save settings.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function save() {
		parent::save();
		$this->maybe_reset_settings();
		wp_safe_redirect( add_query_arg( '', '' ) );
		exit;
	}

}

endif;

return new Alg_WC_Settings_CCF();
