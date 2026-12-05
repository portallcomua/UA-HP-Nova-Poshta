<?php
/**
 * Plugin Name: UA HP Nova Poshta
 * Plugin URI: https://uaserver.pp.ua/
 * Update URI: https://github.com/portallcomua/UA-HP-Nova-Poshta
 * Description: Person-to-person Nova Poshta delivery requests for HivePress listings.
 * Version: 1.6.2
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: UAServer
 * Author URI: https://uaserver.pp.ua/
 * Text Domain: ua-hp-nova-poshta
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'UA_HPNP_VERSION', '1.6.2' );
define( 'UA_HPNP_FILE', __FILE__ );
define( 'UA_HPNP_BASENAME', plugin_basename( __FILE__ ) );
define( 'UA_HPNP_REPOSITORY', 'portallcomua/UA-HP-Nova-Poshta' );
define( 'UA_HPNP_SERVICE_SLUG', 'ua-hp-nova-poshta' );

final class UA_HP_Nova_Poshta {
	private static $instance = null;
	private $listing_button_rendered = false;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'register_order_type' ) );
		add_action( 'init', array( $this, 'schedule_tracking_sync' ), 30 );
		add_action( 'ua_hpnp_sync_tracking', array( $this, 'sync_tracking_statuses' ) );
		add_action( 'admin_post_ua_hpnp_save_tracking', array( $this, 'save_tracking' ) );
		add_shortcode( 'ua_hpnp_seller_orders', array( $this, 'render_seller_orders' ) );
		add_shortcode( 'ua_hpnp_buyer_orders', array( $this, 'render_buyer_orders' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_order_meta_box' ) );
		add_filter( 'manage_ua_hpnp_order_posts_columns', array( $this, 'order_admin_columns' ) );
		add_action( 'manage_ua_hpnp_order_posts_custom_column', array( $this, 'render_order_admin_column' ), 10, 2 );
		add_action( 'pre_get_posts', array( $this, 'search_orders_admin' ) );
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_paybox_assets' ) );
		add_action( 'plugins_loaded', array( $this, 'register_paybox_service' ), 30 );

		add_filter( 'hivepress/v1/templates/listing_view_page', array( $this, 'add_listing_button' ), 100 );
		add_filter( 'the_content', array( $this, 'append_listing_button' ), 99 );
		add_action( 'wp_footer', array( $this, 'render_modal' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		add_action( 'wp_ajax_ua_hpnp_cities', array( $this, 'ajax_cities' ) );
		add_action( 'wp_ajax_ua_hpnp_warehouses', array( $this, 'ajax_warehouses' ) );
		add_action( 'wp_ajax_ua_hpnp_streets', array( $this, 'ajax_streets' ) );
		add_action( 'wp_ajax_ua_hpnp_submit', array( $this, 'ajax_submit' ) );
		add_action( 'wp_ajax_nopriv_ua_hpnp_cities', array( $this, 'ajax_cities' ) );
		add_action( 'wp_ajax_nopriv_ua_hpnp_warehouses', array( $this, 'ajax_warehouses' ) );
		add_action( 'wp_ajax_nopriv_ua_hpnp_streets', array( $this, 'ajax_streets' ) );
		add_action( 'wp_ajax_nopriv_ua_hpnp_submit', array( $this, 'ajax_submit' ) );
		add_action( 'wp_ajax_ua_hpnp_nonce', array( $this, 'ajax_nonce' ) );
		add_action( 'wp_ajax_nopriv_ua_hpnp_nonce', array( $this, 'ajax_nonce' ) );

		add_filter( 'plugin_action_links_' . UA_HPNP_BASENAME, array( $this, 'plugin_links' ) );
	}

	public static function t( $key ) {
		$uk = ( function_exists( 'determine_locale' ) ? determine_locale() : get_locale() );
		$is_uk = 0 === strpos( strtolower( $uk ), 'uk' );
		$strings = array(
			'Delivery with Nova Poshta' => 'Доставка Новою Поштою',
			'Buy with delivery (Nova Poshta)' => 'Замовити Новою Поштою',
			'Order delivery' => 'Оформлення доставки',
			'Product' => 'Товар',
			'Payment' => 'Оплата',
			'Payment terms are agreed directly between buyer and seller.' => 'Умови оплати товару, доставки та післяплати покупець і продавець узгоджують самостійно.',
			'Log in or register to order delivery and contact the seller.' => 'Увійдіть або зареєструйтеся, щоб оформити доставку та зв’язатися з продавцем.',
			'Full name' => 'Прізвище, ім’я та по батькові',
			'Phone number' => 'Номер телефону',
			'City / settlement' => 'Місто / населений пункт',
			'Start typing a city name...' => 'Почніть вводити назву міста...',
			'Warehouse or parcel locker' => 'Відділення або поштомат',
			'Delivery type' => 'Спосіб доставки',
			'Branch' => 'У відділення',
			'Parcel locker' => 'У поштомат',
			'Courier address' => 'Кур’єром на адресу',
			'Street' => 'Вулиця',
			'Start typing a street name...' => 'Почніть вводити назву вулиці...',
			'Building number' => 'Номер будинку',
			'Apartment (optional)' => 'Квартира (необов’язково)',
			'PRO required for this delivery type.' => 'Цей спосіб доставки доступний у PRO.',
			'PRO unlocks parcel lockers and courier delivery to an address.' => 'PRO відкриває доставку в поштомати та кур’єром на адресу.',
			'Lifetime PRO is active on this site.' => 'Пожиттєвий PRO активний на цьому сайті.',
			'Buy lifetime PRO' => 'Придбати пожиттєвий PRO',
			'Choose a city first' => 'Спочатку оберіть місто',
			'Enter warehouse number or street...' => 'Введіть номер відділення або вулицю...',
			'Comment to seller (optional)' => 'Коментар продавцю (необов’язково)',
			'For example: color, size or a convenient time to call' => 'Наприклад: колір, розмір або зручний час для дзвінка',
			'The buyer and seller agree directly on item payment, delivery charges and cash-on-delivery terms.' => 'Умови оплати товару, доставки та післяплати покупець і продавець узгоджують самостійно.',
			'Confirm order' => 'Підтвердити замовлення',
			'Processing...' => 'Оформлення...',
			'Please select a city and warehouse from the suggestions.' => 'Будь ласка, оберіть місто та відділення зі списку.',
			'Order placed. The seller has received the details.' => 'Замовлення оформлено. Продавець отримав дані.',
			'Something went wrong. Please try again.' => 'Сталася помилка. Спробуйте ще раз.',
			'Security check failed. Refresh the page.' => 'Перевірка безпеки не пройдена. Оновіть сторінку.',
			'Please fill in all required fields.' => 'Будь ласка, заповніть усі обов’язкові поля.',
			'You cannot order your own listing.' => 'Ви не можете замовити власне оголошення.',
			'Listing not found.' => 'Оголошення не знайдено.',
			'Nova Poshta API key' => 'API-ключ Нової Пошти',
			'Save settings' => 'Зберегти налаштування',
			'Get the API key in your Nova Poshta account: Settings → Security.' => 'Отримайте API-ключ в особистому кабінеті Нової Пошти: Налаштування → Безпека.',
			'Payment / PRO' => 'Оплата / PRO',
			'Payments are managed centrally by UA Project Manager → Pay Box.' => 'Оплата налаштовується централізовано в UA Project Manager → Pay Box.',
			'Freemius payment is not configured yet.' => 'Оплату Freemius ще не налаштовано.',
			'Privat Konvert is not configured yet.' => 'Приват Конверт ще не налаштовано.',
			'Configure the service in UA Project Manager → Pay Box → Services.' => 'Налаштуйте послугу в UA Project Manager → Pay Box → Послуги.',
			'Buy PRO with Freemius' => 'Купити PRO через Freemius',
			'Pay via Privat Konvert' => 'Оплатити через Приват Конверт',
			'Order' => 'Замовлення',
			'Listing' => 'Оголошення',
			'Buyer' => 'Покупець',
			'Seller' => 'Продавець',
			'Recipient' => 'Отримувач',
			'City' => 'Місто',
			'Warehouse' => 'Відділення',
			'Comment' => 'Коментар',
			'Open plugin settings' => 'Налаштування плагіна',
			'Nova Poshta delivery details' => 'Дані доставки Новою Поштою',
			'Nova Poshta API key is not configured.' => 'Не налаштовано API-ключ Нової Пошти.',
			'Nova Poshta API returned HTTP' => 'API Нової Пошти повернуло HTTP',
			'Nova Poshta API request failed.' => 'Не вдалося виконати запит до API Нової Пошти.',
			'Loading...' => 'Завантаження...',
			'Type branch number or address...' => 'Введіть номер відділення або адресу...',
			'No branches found' => 'Відділень не знайдено',
			'New delivery request' => '📦 НОВЕ ЗАМОВЛЕННЯ — НОВА ПОШТА',
			'Listing:' => 'Оголошення:',
			'Buyer:' => 'Покупець:',
			'Phone:' => 'Телефон:',
			'City:' => 'Місто:',
			'Courier delivery:' => 'Адресна доставка:',
			'building' => 'буд.',
			'apartment' => 'кв.',
			'Parcel locker:' => 'Поштомат:',
			'Branch:' => 'Відділення:',
			'Comment:' => 'Коментар:',
			'New Nova Poshta delivery order:' => 'Нове замовлення з доставкою Новою Поштою:',
			'Listing URL:' => 'Посилання на оголошення:',
			'The selected street could not be verified. Please select it again.' => 'Не вдалося перевірити вибрану вулицю. Оберіть її повторно.',
			'The selected Nova Poshta warehouse could not be verified. Please select it again.' => 'Не вдалося перевірити вибране відділення Нової Пошти. Оберіть його повторно.',
			'Could not save the order.' => 'Не вдалося зберегти замовлення.',
			'Invalid city reference.' => 'Некоректний ідентифікатор населеного пункту.',

			'This email is already registered. Please log in and place the order again.' => 'Ця email-адреса вже зареєстрована. Увійдіть на сайт і повторіть замовлення.',
			'Could not create your account. Please try again or contact the site administrator.' => 'Не вдалося створити обліковий запис. Спробуйте ще раз або зверніться до адміністратора.',
			'Your order has been sent to the seller' => 'Ваше замовлення передано продавцю',
			'The seller will contact you when the parcel is ready.' => 'Продавець зв’яжеться з вами, коли посилка буде готова.',
			'Your parcel has been shipped' => 'Ваше замовлення відправлено',
			'The seller has shipped your order. Nova Poshta tracking number:' => 'Продавець відправив ваше замовлення. Номер ТТН Нової пошти:',
			'Nova Poshta delivery status updated' => 'Оновлено статус доставки Новою поштою',
			'Your parcel status:' => 'Статус вашої посилки:',
			'Tracking number:' => 'Номер ТТН:',
			'Нове замовлення — очікує відправки' => 'New order — awaiting shipment',
			'Відправлено (ТТН додано)' => 'Shipped (TTN added)',
			'Замовлення Новою поштою' => 'Замовлення Новою поштою',
			'Поки що нових замовлень немає.' => 'Поки що нових замовлень немає.',
			'Товар' => 'Товар',
			'Покупець' => 'Покупець',
			'Доставка' => 'Доставка',
			'Статус' => 'Статус',
			'Відстежити' => 'Відстежити',
			'Введіть номер ТТН' => 'Введіть номер ТТН',
			'Зберегти ТТН' => 'Зберегти ТТН',
			'Після створення ТТН у кабінеті Нової пошти додайте її номер до замовлення. Статуси перевіряються автоматично приблизно раз на годину.' => 'Після створення ТТН у кабінеті Нової пошти додайте її номер до замовлення. Статуси перевіряються автоматично приблизно раз на годину.',

		);
		if ( $is_uk ) {
			return isset( $strings[ $key ] ) ? $strings[ $key ] : $key;
		}
		return $key;
	}

	public function register_order_type() {
		register_post_type( 'ua_hpnp_order', array(
			'labels' => array(
				'name' => self::t( 'Order' ) . ' Nova Poshta',
				'singular_name' => self::t( 'Order' ),
				'menu_name' => self::t( 'Order' ) . ' NP',
			),
			'public' => false,
			'show_ui' => true,
			'show_in_menu' => 'ua-hp-nova-poshta',
			'show_in_rest' => false,
			'capability_type' => 'post',
			'supports' => array( 'title' ),
		) );
	}


	public function order_admin_columns( $columns ) {
		return array(
			'cb' => $columns['cb'] ?? '',
			'title' => self::t( 'Order' ),
			'ua_hpnp_listing' => self::t( 'Товар' ),
			'ua_hpnp_seller' => self::t( 'Продавець' ),
			'ua_hpnp_buyer' => self::t( 'Покупець / телефон' ),
			'ua_hpnp_destination' => self::t( 'Місто / відділення' ),
			'ua_hpnp_ttn' => 'ТТН',
			'ua_hpnp_status' => self::t( 'Статус НП' ),
			'date' => $columns['date'] ?? self::t( 'Date' ),
		);
	}

	public function render_order_admin_column( $column, $post_id ) {
		$listing_id = absint( get_post_meta( $post_id, '_ua_hpnp_listing_id', true ) );
		if ( 'ua_hpnp_listing' === $column && $listing_id ) {
			echo '<a href="' . esc_url( get_edit_post_link( $listing_id ) ) . '">' . esc_html( get_the_title( $listing_id ) ) . '</a>';
		} elseif ( 'ua_hpnp_seller' === $column ) {
			$user = get_userdata( absint( get_post_meta( $post_id, '_ua_hpnp_seller_id', true ) ) );
			echo esc_html( $user ? $user->display_name : '—' );
		} elseif ( 'ua_hpnp_buyer' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_ua_hpnp_customer_name', true ) . ' / ' . get_post_meta( $post_id, '_ua_hpnp_customer_phone', true ) );
		} elseif ( 'ua_hpnp_destination' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_ua_hpnp_city_name', true ) . ', ' . get_post_meta( $post_id, '_ua_hpnp_warehouse_name', true ) );
		} elseif ( 'ua_hpnp_ttn' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_ua_hpnp_ttn', true ) ?: '—' );
		} elseif ( 'ua_hpnp_status' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_ua_hpnp_tracking_status', true ) ?: get_post_meta( $post_id, '_ua_hpnp_order_status', true ) );
		}
	}

	public function search_orders_admin( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || 'ua_hpnp_order' !== $query->get( 'post_type' ) || empty( $_GET['s'] ) ) return;
		$term = sanitize_text_field( wp_unslash( $_GET['s'] ) );
		$query->set( 'meta_query', array(
			'relation' => 'OR',
			array( 'key' => '_ua_hpnp_ttn', 'value' => $term, 'compare' => 'LIKE' ),
			array( 'key' => '_ua_hpnp_customer_phone', 'value' => $term, 'compare' => 'LIKE' ),
		) );
	}

	public function add_order_meta_box() {
		add_meta_box(
			'ua_hpnp_order_details',
			self::t( 'Nova Poshta delivery details' ),
			array( $this, 'render_order_meta_box' ),
			'ua_hpnp_order',
			'normal',
			'high'
		);
	}

	public function render_order_meta_box( $post ) {
		$listing_id = absint( get_post_meta( $post->ID, '_ua_hpnp_listing_id', true ) );
		$buyer_id = absint( get_post_meta( $post->ID, '_ua_hpnp_buyer_id', true ) );
		$seller_id = absint( get_post_meta( $post->ID, '_ua_hpnp_seller_id', true ) );
		$buyer = get_userdata( $buyer_id );
		$seller = get_userdata( $seller_id );
		$rows = array(
			'Listing' => $listing_id ? get_the_title( $listing_id ) : '',
			'Buyer' => $buyer ? $buyer->display_name . ' (' . $buyer->user_email . ')' : '',
			'Seller' => $seller ? $seller->display_name . ' (' . $seller->user_email . ')' : '',
			'Recipient' => get_post_meta( $post->ID, '_ua_hpnp_customer_name', true ),
			'Phone number' => get_post_meta( $post->ID, '_ua_hpnp_customer_phone', true ),
			'City' => get_post_meta( $post->ID, '_ua_hpnp_city_name', true ),
			'Warehouse' => get_post_meta( $post->ID, '_ua_hpnp_warehouse_name', true ),
			'Delivery type' => self::t( 'branch' === get_post_meta( $post->ID, '_ua_hpnp_delivery_type', true ) ? 'Branch' : ( 'postomat' === get_post_meta( $post->ID, '_ua_hpnp_delivery_type', true ) ? 'Parcel locker' : 'Courier address' ) ),
			'Street' => get_post_meta( $post->ID, '_ua_hpnp_street_name', true ),
			'Building number' => get_post_meta( $post->ID, '_ua_hpnp_building', true ),
			'Apartment (optional)' => get_post_meta( $post->ID, '_ua_hpnp_apartment', true ),
			'Comment' => get_post_meta( $post->ID, '_ua_hpnp_customer_note', true ),
		);
		echo '<table class="widefat striped"><tbody>';
		foreach ( $rows as $label => $value ) {
			echo '<tr><th style="width:180px">' . esc_html( self::t( $label ) ) . '</th><td>' . nl2br( esc_html( (string) $value ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	public function admin_menu() {
		add_menu_page(
			'UA HP Nova Poshta',
			'Nova Poshta v' . UA_HPNP_VERSION,
			'manage_options',
			'ua-hp-nova-poshta',
			array( $this, 'settings_page' ),
			'dashicons-location-alt',
			58
		);
	}

	public function register_settings() {
		register_setting( 'ua_hpnp_settings', 'ua_hpnp_api_key', array(
			'type' => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default' => '',
		) );
	}

	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1>UA HP Nova Poshta <span style="font-size:13px;color:#646970;font-weight:400">v<?php echo esc_html( UA_HPNP_VERSION ); ?></span></h1>
			<h2><?php echo esc_html( self::t( 'Nova Poshta API key' ) ); ?></h2>
			<form method="post" action="options.php">
				<?php settings_fields( 'ua_hpnp_settings' ); ?>
				<table class="form-table"><tr>
					<th scope="row"><label for="ua_hpnp_api_key"><?php echo esc_html( self::t( 'Nova Poshta API key' ) ); ?></label></th>
					<td>
						<input id="ua_hpnp_api_key" type="password" name="ua_hpnp_api_key" value="<?php echo esc_attr( get_option( 'ua_hpnp_api_key', '' ) ); ?>" class="regular-text" autocomplete="new-password">
						<p class="description"><?php echo esc_html( self::t( 'Get the API key in your Nova Poshta account: Settings → Security.' ) ); ?></p>
					</td>
				</tr></table>
				<?php submit_button( self::t( 'Save settings' ) ); ?>
			</form>
			<hr>
			<h2><?php echo esc_html( self::t( 'Payment / PRO' ) ); ?></h2>
			<p><?php echo esc_html( self::t( 'Payments are managed centrally by UA Project Manager → Pay Box.' ) ); ?></p>
			<p><?php echo esc_html( self::t( 'PRO unlocks parcel lockers and courier delivery to an address.' ) ); ?></p>
			<?php $this->render_payment_options(); ?>
		</div>
		<?php
	}

	private function render_payment_options() {
		if ( ! function_exists( '\\UAPM\\PayBox\\upb_service_id' ) ) {
			echo '<p>' . esc_html( self::t( 'Configure the service in UA Project Manager → Pay Box → Services.' ) ) . '</p>';
			return;
		}
		$service_id = (int) call_user_func( '\\UAPM\\PayBox\\upb_service_id', UA_HPNP_SERVICE_SLUG );
		if ( ! $service_id ) {
			echo '<p>' . esc_html( self::t( 'Configure the service in UA Project Manager → Pay Box → Services.' ) ) . '</p>';
			return;
		}
		if ( $this->site_is_pro() ) {
			echo '<p class="notice notice-success inline"><strong>' . esc_html( self::t( 'Lifetime PRO is active on this site.' ) ) . '</strong></p>';
			return;
		}
		if ( class_exists( 'UAPM\\PayBox\\UPB_Frontend' ) ) {
			call_user_func( array( 'UAPM\\PayBox\\UPB_Frontend', 'require_assets' ) );
			echo '<button type="button" class="upb-btn ua-hpnp-pro-buy" data-upb-buy="' . esc_attr( $service_id ) . '">' . esc_html( self::t( 'Buy lifetime PRO' ) ) . '</button>';
		} else {
			echo '<p>' . esc_html( self::t( 'Payments are managed centrally by UA Project Manager → Pay Box.' ) ) . '</p>';
		}
	}

	private function site_is_pro() {
		if ( ! function_exists( '\\UAPM\\PayBox\\upb_check_user_premium' ) || ! function_exists( '\\UAPM\\PayBox\\upb_service_id' ) ) {
			return false;
		}
		$service_id = (int) call_user_func( '\\UAPM\\PayBox\\upb_service_id', UA_HPNP_SERVICE_SLUG );
		if ( ! $service_id ) {
			return false;
		}
		$admins = get_users( array( 'role' => 'administrator', 'fields' => 'ID', 'number' => -1 ) );
		foreach ( $admins as $admin_id ) {
			if ( call_user_func( '\\UAPM\\PayBox\\upb_check_user_premium', (int) $admin_id, $service_id ) ) {
				return true;
			}
		}
		return false;
	}

	public function enqueue_admin_paybox_assets( $hook ) {
		if ( 'toplevel_page_ua-hp-nova-poshta' !== $hook ) {
			return;
		}
		if ( class_exists( 'UAPM\\PayBox\\UPB_Frontend' ) ) {
			call_user_func( array( 'UAPM\\PayBox\\UPB_Frontend', 'require_assets' ) );
		}
	}

	public function register_paybox_service() {
		if ( ! function_exists( '\UAPM\\PayBox\\upb_register_service' ) ) {
			return;
		}
		call_user_func( '\\UAPM\\PayBox\\upb_register_service', 
			UA_HPNP_SERVICE_SLUG,
			'UA HP Nova Poshta',
			array( 'description' => 'Lifetime PRO for HivePress: parcel lockers and courier address delivery. Free version includes delivery to branches.', 'service_type' => 'license', 'days' => 9999, 'privat_konvert_term' => 9999 )
		);
	}

	public function plugin_links( $links ) {
		$url = admin_url( 'admin.php?page=ua-hp-nova-poshta' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html( self::t( 'Open plugin settings' ) ) . '</a>' );
		return $links;
	}

	public function enqueue_assets() {
		if ( ! is_singular( 'hp_listing' ) ) {
			return;
		}
		wp_enqueue_script( 'ua-hpnp-front', plugins_url( 'assets/js/frontend.js', UA_HPNP_FILE ), array(), UA_HPNP_VERSION, true );
		$config = array(
			'ajax' => admin_url( 'admin-ajax.php' ),
			'texts' => array(
				'select' => self::t( 'Please select a city and warehouse from the suggestions.' ),
				'processing' => self::t( 'Processing...' ),
				'confirm' => self::t( 'Confirm order' ),
				'error' => self::t( 'Something went wrong. Please try again.' ),
				'loading' => self::t( 'Loading...' ),
				'warehousePlaceholder' => self::t( 'Type branch number or address...' ),
				'noWarehouses' => self::t( 'No branches found' ),
			),
		);
		wp_add_inline_script( 'ua-hpnp-front', 'window.UAHPNP=' . wp_json_encode( $config ) . ';', 'before' );
		wp_register_style( 'ua-hpnp-front', false, array(), UA_HPNP_VERSION );
		wp_enqueue_style( 'ua-hpnp-front' );
		wp_add_inline_style( 'ua-hpnp-front', '.ua-hpnp-floating-order{position:static;display:block;width:100%;box-sizing:border-box;margin:12px 0;padding:12px 16px;background:#2271b1;color:#fff;font-weight:600;cursor:pointer;border:0;border-radius:5px;text-align:center}.ua-hpnp-floating-order:hover{background:#135e96;color:#fff}.ua-hpnp-modal{display:none;position:fixed;inset:0;z-index:999999;background:rgba(0,0,0,.65);overflow:auto;padding:30px 12px}.ua-hpnp-modal.is-open{display:block}.ua-hpnp-window{max-width:520px;margin:4vh auto;background:#fff;border-radius:8px;padding:24px;position:relative;color:#222}.ua-hpnp-window input,.ua-hpnp-window textarea{width:100%;box-sizing:border-box;margin-top:5px}.ua-hpnp-field{margin:0 0 14px;position:relative}.ua-hpnp-field select{width:100%;padding:9px;margin-top:5px}.ua-hpnp-results{display:none;position:absolute;z-index:10;top:100%;left:0;right:0;max-height:190px;overflow:auto;background:#fff;border:1px solid #ccc;list-style:none;margin:0;padding:0}.ua-hpnp-results li{padding:9px 11px;cursor:pointer;border-bottom:1px solid #eee}.ua-hpnp-results li:hover{background:#f2f2f2}.ua-hpnp-close{position:absolute;right:12px;top:8px;border:0;background:none;font-size:26px;cursor:pointer}.ua-hpnp-submit{width:100%;min-height:42px}.ua-hpnp-message{display:none;padding:10px;margin:12px 0;border-radius:4px}.ua-hpnp-buy{display:block;width:100%;margin-top:10px;background:#2271b1;color:#fff;border:0;padding:12px 16px;border-radius:5px;font-weight:600;text-align:center}.ua-hpnp-buy:hover{background:#135e96;color:#fff}' );
	}

	private function frontend_js() {
		$config = array(
			'ajax' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'ua_hpnp_front' ),
			'texts' => array(
				'select' => self::t( 'Please select a city and warehouse from the suggestions.' ),
				'processing' => self::t( 'Processing...' ),
				'confirm' => self::t( 'Confirm order' ),
				'error' => self::t( 'Something went wrong. Please try again.' ),
				'loading' => self::t( 'Loading...' ),
				'warehousePlaceholder' => self::t( 'Type branch number or address...' ),
				'noWarehouses' => self::t( 'No branches found' ),
			),
		);
		return 'window.UAHPNP=' . wp_json_encode( $config ) . ';' . <<<'JS'
(function(){function init(){
 const cfg=window.UAHPNP,modal=document.getElementById('ua-hpnp-modal');
 const cta=document.querySelector('.ua-hpnp-floating-order');
 if(cta){cta.classList.add('ua-hpnp-buy');const hs=Array.from(document.querySelectorAll('h1,h2,h3,h4,div,section,span,a,button')).filter(el=>el.children.length<4&&/Відповісти на оголошення|Reply to listing/i.test((el.textContent||'').trim()));let t=hs[0]||null;let placed=false;if(t){let box=t.closest('.hp-listing__action,.hp-listing__actions,.hp-listing__action--message,.hp-block')||t.parentElement;if(box&&box.parentNode){box.parentNode.insertBefore(cta,box.nextSibling);placed=true;}}if(!placed){const selectors=['.hp-listing__actions','.hp-listing__sidebar','.hp-page__sidebar','.hp-listing__details','.hp-listing__content','.hp-listing'];for(const s of selectors){const el=document.querySelector(s);if(el){el.appendChild(cta);placed=true;break;}}}if(!placed){const article=document.querySelector('article.hp-listing,article.hentry,main article,main');if(article){const h=article.querySelector('h1');if(h&&h.parentNode)h.parentNode.insertBefore(cta,h.nextSibling);else article.insertBefore(cta,article.firstChild);placed=true;}}cta.style.display='block';cta.style.visibility='visible';}
 if(!modal)return;
 const form=document.getElementById('ua-hpnp-form'),city=document.getElementById('ua-hpnp-city'),cityRef=document.getElementById('ua-hpnp-city-ref'),settlementRef=document.getElementById('ua-hpnp-settlement-ref'),building=document.getElementById('ua-hpnp-building'),cityName=document.getElementById('ua-hpnp-city-name'),cityList=document.getElementById('ua-hpnp-city-list'),wh=document.getElementById('ua-hpnp-wh'),whValue=document.getElementById('ua-hpnp-wh-value'),whList=document.getElementById('ua-hpnp-wh-list'),street=document.getElementById('ua-hpnp-street'),streetRef=document.getElementById('ua-hpnp-street-ref'),streetList=document.getElementById('ua-hpnp-street-list'),deliveryType=document.getElementById('ua-hpnp-delivery-type'),whWrap=document.getElementById('ua-hpnp-wh-wrap'),addressWrap=document.getElementById('ua-hpnp-address-wrap'),msg=document.getElementById('ua-hpnp-msg'),submit=document.getElementById('ua-hpnp-submit');
 let warehouses=[],timer,streetTimer;
 document.addEventListener('click',e=>{const open=e.target.closest('[data-ua-hpnp-open]');if(open){e.preventDefault();if(modal){modal.classList.add('is-open');modal.setAttribute('aria-hidden','false');}}const close=e.target.closest('[data-ua-hpnp-close]');if(close&&modal){modal.classList.remove('is-open');modal.setAttribute('aria-hidden','true');}});
 document.addEventListener('keydown',e=>{if(e.key==='Escape')modal.classList.remove('is-open');});
 function post(action,extra){const send=function(nonce){const fd=new FormData();fd.append('action',action);if(nonce)fd.append('nonce',nonce);Object.keys(extra||{}).forEach(k=>fd.append(k,extra[k]));return fetch(cfg.ajax,{method:'POST',credentials:'same-origin',cache:'no-store',body:fd}).then(r=>r.text().then(t=>{let j;try{j=JSON.parse(t)}catch(e){throw new Error('Сервер повернув некоректну відповідь ('+r.status+').')}if(!r.ok)throw new Error(j&&j.data?j.data:'HTTP '+r.status);return j;}));};if(action!=='ua_hpnp_submit')return send('');const fd=new FormData();fd.append('action','ua_hpnp_nonce');return fetch(cfg.ajax,{method:'POST',credentials:'same-origin',cache:'no-store',body:fd}).then(r=>r.text().then(t=>{let j;try{j=JSON.parse(t)}catch(e){throw new Error('Не вдалося оновити захисний токен.')}if(!r.ok||!j.success||!j.data||!j.data.nonce)throw new Error(j&&j.data?j.data:'Не вдалося оновити захисний токен.');return send(j.data.nonce);}));}
 function list(el,items,label,onPick){el.innerHTML='';items.forEach(item=>{const li=document.createElement('li');li.textContent=label(item);li.tabIndex=0;li.setAttribute('role','option');li.addEventListener('click',()=>onPick(item));li.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();onPick(item);}});el.appendChild(li);});el.style.display=items.length?'block':'none';}
 function updateType(){const isAddress=deliveryType.value==='address';whWrap.style.display=isAddress?'none':'block';addressWrap.style.display=isAddress?'block':'none';const streetInput=document.getElementById('ua-hpnp-street');if(streetInput){streetInput.disabled=!isAddress;streetInput.required=isAddress;}if(building){building.disabled=!isAddress;building.required=isAddress;}if(isAddress){wh.value='';whValue.value='';wh.disabled=true;}else{if(streetInput)streetInput.value='';streetRef.value='';if(building)building.value='';if(cityRef.value){wh.disabled=false;loadWarehouses(wh.value.trim());}}}
 deliveryType.addEventListener('change',updateType);updateType();
 city.addEventListener('input',()=>{clearTimeout(timer);cityRef.value='';settlementRef.value='';cityName.value='';wh.value='';whValue.value='';street.value='';streetRef.value='';wh.disabled=true;warehouses=[];if(city.value.trim().length<2){cityList.style.display='none';return;}timer=setTimeout(()=>post('ua_hpnp_cities',{query:city.value.trim()}).then(r=>{if(!r.success){cityList.style.display='none';showMessage(r.data||cfg.texts.error);return;}list(cityList,r.data,x=>x.Present||x.MainDescription,x=>{city.value=x.Present||x.MainDescription;cityName.value=city.value;cityRef.value=x.DeliveryCity||'';settlementRef.value=x.Ref||'';cityList.style.display='none';wh.disabled=true;if(!cityRef.value){wh.placeholder=cfg.texts.noWarehouses;return;}wh.placeholder=cfg.texts.loading;wh.disabled=false;loadWarehouses('');});}).catch(e=>showMessage(e.message)),300);});
 function showWarehouses(){list(whList,warehouses,x=>x.Description,x=>{wh.value=x.Description;whValue.value=x.Ref;whList.style.display='none';});}
 function loadWarehouses(query){if(!cityRef.value)return;whList.style.display='block';whList.innerHTML='<li>'+cfg.texts.loading+'</li>';post('ua_hpnp_warehouses',{city_ref:cityRef.value,query:query||'',delivery_type:deliveryType.value}).then(w=>{if(!w.success)throw new Error(w.data||cfg.texts.error);warehouses=Array.isArray(w.data)?w.data:[];wh.disabled=false;wh.placeholder=warehouses.length?cfg.texts.warehousePlaceholder:cfg.texts.noWarehouses;showWarehouses();}).catch(e=>{warehouses=[];whList.style.display='none';showMessage(e.message);});}
 let whTimer;wh.addEventListener('focus',()=>{if(cityRef.value)loadWarehouses(wh.value.trim());});wh.addEventListener('input',()=>{whValue.value='';clearTimeout(whTimer);whTimer=setTimeout(()=>loadWarehouses(wh.value.trim()),250);});
 street.addEventListener('input',()=>{clearTimeout(streetTimer);streetRef.value='';if(street.value.trim().length<2||!settlementRef.value){streetList.style.display='none';return;}streetTimer=setTimeout(()=>post('ua_hpnp_streets',{settlement_ref:settlementRef.value,query:street.value.trim()}).then(r=>{if(!r.success){streetList.style.display='none';showMessage(r.data||cfg.texts.error);return;}list(streetList,r.data,x=>x.Present||x.Description||x.StreetName,x=>{street.value=x.Present||x.Description||x.StreetName;streetRef.value=x.Ref;streetList.style.display='none';});}).catch(e=>showMessage(e.message)),300);});
 document.addEventListener('click',e=>{if(!city.contains(e.target)&&!cityList.contains(e.target))cityList.style.display='none';if(!wh.contains(e.target)&&!whList.contains(e.target))whList.style.display='none';if(!street.contains(e.target)&&!streetList.contains(e.target))streetList.style.display='none';});
 function showMessage(message){if(!msg)return;msg.style.display='block';msg.style.background='#fde8e8';msg.textContent=message||cfg.texts.error;}
 if(form){form.addEventListener('submit',e=>{e.preventDefault();const isAddress=deliveryType.value==='address';if(!cityRef.value||(isAddress?!streetRef.value:!whValue.value)){showMessage(cfg.texts.select);return;}submit.disabled=true;submit.textContent=cfg.texts.processing;msg.style.display='none';const data={};new FormData(form).forEach((v,k)=>data[k]=v);post('ua_hpnp_submit',data).then(r=>{msg.style.display='block';msg.style.background=r.success?'#e3f5e8':'#fde8e8';msg.textContent=r.data||cfg.texts.error;if(r.success){form.reset();warehouses=[];cityRef.value='';settlementRef.value='';cityName.value='';wh.disabled=true;updateType();submit.style.display='none';}else{submit.disabled=false;submit.textContent=cfg.texts.confirm;}}).catch(err=>{showMessage(err.message);submit.disabled=false;submit.textContent=cfg.texts.confirm;});});}
 }
 if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',init,{once:true});}else{init();}
})();
JS;
	}

	public function append_listing_button( $content ) {
		if ( is_admin() || $this->listing_button_rendered || ! is_singular( 'hp_listing' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$listing_id = get_queried_object_id();
		if ( ! $listing_id || ! $this->can_order_listing( $listing_id ) ) {
			return $content;
		}
		if ( false !== strpos( $content, 'data-ua-hpnp-open' ) ) {
			return $content;
		}
		$button = '<div class="ua-hpnp-listing-action" style="margin:16px 0"><button type="button" class="hp-button hp-button--primary button button-primary ua-hpnp-buy" data-ua-hpnp-open="1">' . esc_html( self::t( 'Buy with delivery (Nova Poshta)' ) ) . '</button></div>';
		return $content . $button;
	}

	public function add_listing_button( $template ) {
		if ( ! function_exists( 'hivepress' ) || ! is_singular( 'hp_listing' ) ) {
			return $template;
		}
		$listing_id = get_queried_object_id();
		if ( ! $listing_id || ! $this->can_order_listing( $listing_id ) ) {
			return $template;
		}
		$merged = hivepress()->template->merge_blocks( $template, array(
			'listing_actions_primary' => array(
				'blocks' => array(
					'ua_hpnp_delivery_button' => array(
						'type' => 'content',
						'content' => '<button type="button" class="hp-button hp-button--primary button button-primary ua-hpnp-buy" data-ua-hpnp-open="1">' . esc_html( self::t( 'Buy with delivery (Nova Poshta)' ) ) . '</button>',
						'_order' => 15,
					),
				),
			),
		) );
		$merged_json = wp_json_encode( $merged );
		$this->listing_button_rendered = is_string( $merged_json ) && false !== strpos( $merged_json, 'ua_hpnp_delivery_button' );
		return $merged;
	}

	private function can_order_listing( $listing_id ) {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		return (int) get_post_field( 'post_author', $listing_id ) !== get_current_user_id();
	}

	public function render_listing_button() {
		if ( $this->listing_button_rendered || is_admin() || ! is_singular( 'hp_listing' ) ) {
			return;
		}
		$listing_id = get_queried_object_id();
		if ( ! $listing_id || ! $this->can_order_listing( $listing_id ) ) {
			return;
		}
		$this->listing_button_rendered = true;
		echo '<button type="button" class="ua-hpnp-floating-order" data-ua-hpnp-open="1">' . esc_html( self::t( 'Buy with delivery (Nova Poshta)' ) ) . '</button>';
	}

	public function render_modal() {
		if ( ! is_singular( 'hp_listing' ) ) {
			return;
		}
		$listing_id = get_queried_object_id();
		if ( ! $listing_id || ! $this->can_order_listing( $listing_id ) ) {
			return;
		}
		?>
		<?php if ( ! $this->listing_button_rendered ) : $this->render_listing_button(); endif; ?>
		<div id="ua-hpnp-modal" class="ua-hpnp-modal" aria-hidden="true">
			<div class="ua-hpnp-window" role="dialog" aria-modal="true" aria-labelledby="ua-hpnp-title">
				<button type="button" class="ua-hpnp-close" data-ua-hpnp-close aria-label="Close">&times;</button>
				<h2 id="ua-hpnp-title"><?php echo esc_html( self::t( 'Order delivery' ) ); ?></h2>
				<p><?php echo esc_html( self::t( 'Product' ) ); ?>: <strong><?php echo esc_html( get_the_title( $listing_id ) ); ?></strong><br><?php echo esc_html( self::t( 'Payment terms are agreed directly between buyer and seller.' ) ); ?></p>
									<form id="ua-hpnp-form">
						<input type="hidden" name="listing_id" value="<?php echo esc_attr( $listing_id ); ?>">
						<div class="ua-hpnp-field"><label><?php echo esc_html( self::t( 'Full name' ) ); ?> *<input name="customer_name" required maxlength="190" value="<?php echo is_user_logged_in() ? esc_attr( trim( wp_get_current_user()->last_name . ' ' . wp_get_current_user()->first_name ) ) : ''; ?>"></label></div>
						<div class="ua-hpnp-field"><label>Email *<input name="customer_email" type="email" required maxlength="190" value="<?php echo is_user_logged_in() ? esc_attr( wp_get_current_user()->user_email ) : ''; ?>" <?php echo is_user_logged_in() ? 'readonly' : ''; ?>></label></div>
						<div class="ua-hpnp-field"><label><?php echo esc_html( self::t( 'Phone number' ) ); ?> *<input name="customer_phone" type="tel" required placeholder="+380671234567"></label></div>
						<div class="ua-hpnp-field"><label><?php echo esc_html( self::t( 'City / settlement' ) ); ?> *<input id="ua-hpnp-city" autocomplete="off" required placeholder="<?php echo esc_attr( self::t( 'Start typing a city name...' ) ); ?>"></label><input type="hidden" name="city_ref" id="ua-hpnp-city-ref"><input type="hidden" name="settlement_ref" id="ua-hpnp-settlement-ref"><input type="hidden" name="city_name" id="ua-hpnp-city-name"><ul id="ua-hpnp-city-list" class="ua-hpnp-results"></ul></div>
						<div class="ua-hpnp-field"><label><?php echo esc_html( self::t( 'Delivery type' ) ); ?> *<select name="delivery_type" id="ua-hpnp-delivery-type"><option value="branch"><?php echo esc_html( self::t( 'Branch' ) ); ?></option><?php if ( $this->site_is_pro() ) : ?><option value="postomat"><?php echo esc_html( self::t( 'Parcel locker' ) ); ?></option><option value="address"><?php echo esc_html( self::t( 'Courier address' ) ); ?></option><?php endif; ?></select></label></div>
						<div class="ua-hpnp-field" id="ua-hpnp-wh-wrap"><label><?php echo esc_html( self::t( 'Warehouse or parcel locker' ) ); ?> *<input id="ua-hpnp-wh" autocomplete="off" disabled placeholder="<?php echo esc_attr( self::t( 'Choose a city first' ) ); ?>"></label><input type="hidden" name="warehouse_ref" id="ua-hpnp-wh-value"><ul id="ua-hpnp-wh-list" class="ua-hpnp-results"></ul></div>
						<div id="ua-hpnp-address-wrap" style="display:none"><div class="ua-hpnp-field"><label><?php echo esc_html( self::t( 'Street' ) ); ?> *<input id="ua-hpnp-street" name="street_name" autocomplete="off" placeholder="<?php echo esc_attr( self::t( 'Start typing a street name...' ) ); ?>"></label><input type="hidden" name="street_ref" id="ua-hpnp-street-ref"><ul id="ua-hpnp-street-list" class="ua-hpnp-results"></ul></div><div class="ua-hpnp-field"><label><?php echo esc_html( self::t( 'Building number' ) ); ?> *<input id="ua-hpnp-building" name="building" maxlength="30" disabled></label></div><div class="ua-hpnp-field"><label><?php echo esc_html( self::t( 'Apartment (optional)' ) ); ?><input name="apartment" maxlength="30"></label></div></div>
						<div class="ua-hpnp-field"><label><?php echo esc_html( self::t( 'Comment to seller (optional)' ) ); ?><textarea name="customer_note" rows="3" maxlength="2000" placeholder="<?php echo esc_attr( self::t( 'For example: color, size or a convenient time to call' ) ); ?>"></textarea></label></div>
						<p><small><?php echo esc_html( self::t( 'The buyer and seller agree directly on item payment, delivery charges and cash-on-delivery terms.' ) ); ?></small></p>
						<div id="ua-hpnp-msg" class="ua-hpnp-message" role="status"></div>
						<button id="ua-hpnp-submit" type="submit" class="button button-primary ua-hpnp-submit"><?php echo esc_html( self::t( 'Confirm order' ) ); ?></button>
					</form>
			</div>
		</div>
		<?php
	}

	private function np_request( $model, $method, $properties ) {
		$key = trim( (string) get_option( 'ua_hpnp_api_key', '' ) );
		if ( '' === $key ) {
			return new WP_Error( 'ua_hpnp_no_api_key', self::t( 'Nova Poshta API key is not configured.' ) );
		}
		$response = wp_remote_post( 'https://api.novaposhta.ua/v2.0/json/', array(
			'timeout' => 20,
			'headers' => array( 'Content-Type' => 'application/json; charset=utf-8', 'Accept' => 'application/json' ),
			'body' => wp_json_encode( array(
				'apiKey' => $key,
				'modelName' => $model,
				'calledMethod' => $method,
				'methodProperties' => $properties,
			) ),
		) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'ua_hpnp_http_error', self::t( 'Nova Poshta API returned HTTP' ) . ' ' . (int) wp_remote_retrieve_response_code( $response ) . '.' );
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['success'] ) ) {
			$message = ! empty( $data['errors'][0] ) ? sanitize_text_field( $data['errors'][0] ) : self::t( 'Nova Poshta API request failed.' );
			return new WP_Error( 'ua_hpnp_api_error', $message );
		}
		return isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
	}

	private function verify_ajax( $require_login = false, $require_nonce = true ) {
		if ( $require_nonce && ! check_ajax_referer( 'ua_hpnp_front', 'nonce', false ) ) {
			wp_send_json_error( self::t( 'Security check failed. Refresh the page.' ), 403 );
		}
		if ( $require_login && ! is_user_logged_in() ) {
			wp_send_json_error( self::t( 'Log in or register to order delivery and contact the seller.' ), 401 );
		}
	}

	public function ajax_nonce() {
		nocache_headers();
		wp_send_json_success( array( 'nonce' => wp_create_nonce( 'ua_hpnp_front' ) ) );
	}

	public function ajax_cities() {
		$this->verify_ajax( false, false );
		$query = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
		if ( function_exists( 'mb_strlen' ) ? mb_strlen( $query ) < 2 : strlen( $query ) < 2 ) {
			wp_send_json_success( array() );
		}
		$data = $this->np_request( 'Address', 'searchSettlements', array( 'CityName' => $query, 'Limit' => 15, 'Page' => 1 ) );
		if ( is_wp_error( $data ) ) {
			wp_send_json_error( $data->get_error_message(), 502 );
		}
		$results = array();
		foreach ( $data as $group ) {
			if ( ! empty( $group['Addresses'] ) && is_array( $group['Addresses'] ) ) {
				$results = array_merge( $results, $group['Addresses'] );
			}
		}
		wp_send_json_success( array_slice( $results, 0, 20 ) );
	}

	public function ajax_streets() {
		$this->verify_ajax( false, false );
		$city_ref = isset( $_POST['settlement_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['settlement_ref'] ) ) : ( isset( $_POST['city_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['city_ref'] ) ) : '' );
		$query = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
		if ( ! preg_match( '/^[a-f0-9-]{20,}$/i', $city_ref ) || ( function_exists( 'mb_strlen' ) ? mb_strlen( $query ) < 2 : strlen( $query ) < 2 ) ) {
			wp_send_json_success( array() );
		}
		$data = $this->np_request( 'Address', 'searchSettlementStreets', array( 'StreetName' => $query, 'SettlementRef' => $city_ref, 'Limit' => 15, 'Page' => 1 ) );
		if ( is_wp_error( $data ) ) {
			wp_send_json_error( $data->get_error_message(), 502 );
		}
		$results = array();
		foreach ( $data as $group ) {
			if ( ! empty( $group['Addresses'] ) && is_array( $group['Addresses'] ) ) {
				$results = array_merge( $results, $group['Addresses'] );
			} else {
				$results[] = $group;
			}
		}
		wp_send_json_success( array_slice( $results, 0, 20 ) );
	}

	public function ajax_warehouses() {
		$this->verify_ajax( false, false );
		$city_ref = isset( $_POST['city_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['city_ref'] ) ) : '';
		$query = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
		$type = isset( $_POST['delivery_type'] ) ? sanitize_key( wp_unslash( $_POST['delivery_type'] ) ) : 'branch';
		if ( ! preg_match( '/^[a-f0-9-]{20,}$/i', $city_ref ) ) {
			wp_send_json_error( self::t( 'Invalid city reference.' ), 400 );
		}
		if ( ! in_array( $type, array( 'branch', 'postomat' ), true ) ) { $type = 'branch'; }
		$normalized_query = function_exists( 'mb_strtolower' ) ? mb_strtolower( $query, 'UTF-8' ) : strtolower( $query );
		$cache_key = 'ua_hpnp_wh_v2_' . md5( $city_ref . '|' . $normalized_query . '|' . $type );
		$cached = get_transient( $cache_key );
		if ( false !== $cached ) { wp_send_json_success( $cached ); }
		$compact = array();
		$page = 1;
		$limit = 500;
		$max_pages = '' === $query ? 20 : 5;
		do {
			$properties = array( 'CityRef' => $city_ref, 'Page' => $page, 'Limit' => $limit );
			if ( '' !== $query ) { $properties['FindByString'] = $query; }
			$data = $this->np_request( 'AddressGeneral', 'getWarehouses', $properties );
			if ( is_wp_error( $data ) ) {
				wp_send_json_error( $data->get_error_message(), 502 );
			}
			foreach ( $data as $item ) {
				if ( empty( $item['Ref'] ) ) { continue; }
				$category = sanitize_text_field( $item['CategoryOfWarehouse'] ?? '' );
				$description = sanitize_text_field( $item['Description'] ?? '' );
				$is_postomat = false !== stripos( $category, 'postomat' ) || ( function_exists( 'mb_stripos' ) ? false !== mb_stripos( $description, 'поштомат', 0, 'UTF-8' ) : false !== stripos( $description, 'поштомат' ) );
				if ( ( 'postomat' === $type ) !== $is_postomat ) { continue; }
				$compact[] = array(
					'Ref' => sanitize_text_field( $item['Ref'] ),
					'Number' => sanitize_text_field( $item['Number'] ?? '' ),
					'Description' => $description,
					'ShortAddress' => sanitize_text_field( $item['ShortAddress'] ?? '' ),
					'CategoryOfWarehouse' => $category,
					'TypeOfWarehouse' => sanitize_text_field( $item['TypeOfWarehouse'] ?? '' ),
				);
			}
			$page++;
		} while ( count( $data ) === $limit && $page <= $max_pages );
		set_transient( $cache_key, $compact, DAY_IN_SECONDS );
		wp_send_json_success( $compact );
	}

	public function ajax_submit() {
		$this->verify_ajax();
		$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
		$name = isset( $_POST['customer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_name'] ) ) : '';
		$email = isset( $_POST['customer_email'] ) ? sanitize_email( wp_unslash( $_POST['customer_email'] ) ) : ( is_user_logged_in() ? wp_get_current_user()->user_email : '' );
		$phone = isset( $_POST['customer_phone'] ) ? preg_replace( '/[^0-9+()\- ]/', '', wp_unslash( $_POST['customer_phone'] ) ) : '';
		$phone_digits = preg_replace( '/\D/', '', $phone );
		if ( 10 === strlen( $phone_digits ) && '0' === substr( $phone_digits, 0, 1 ) ) { $phone_digits = '38' . $phone_digits; }
		$phone = $phone_digits;
		$city_ref = isset( $_POST['city_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['city_ref'] ) ) : '';
		$settlement_ref = isset( $_POST['settlement_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['settlement_ref'] ) ) : $city_ref;
		$city = isset( $_POST['city_name'] ) ? sanitize_text_field( wp_unslash( $_POST['city_name'] ) ) : '';
		$warehouse_ref = isset( $_POST['warehouse_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['warehouse_ref'] ) ) : '';
		$delivery_type = isset( $_POST['delivery_type'] ) ? sanitize_key( wp_unslash( $_POST['delivery_type'] ) ) : 'branch';
		$street_ref = isset( $_POST['street_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['street_ref'] ) ) : '';
		$street_query = isset( $_POST['street_name'] ) ? sanitize_text_field( wp_unslash( $_POST['street_name'] ) ) : '';
		$building = isset( $_POST['building'] ) ? sanitize_text_field( wp_unslash( $_POST['building'] ) ) : '';
		$apartment = isset( $_POST['apartment'] ) ? sanitize_text_field( wp_unslash( $_POST['apartment'] ) ) : '';
		$note = isset( $_POST['customer_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['customer_note'] ) ) : '';
		if ( ! $listing_id || '' === $name || ! is_email( $email ) || ! preg_match( '/^380[0-9]{9}$/', $phone ) || ! $city_ref || '' === $city || ! in_array( $delivery_type, array( 'branch', 'postomat', 'address' ), true ) ) {
			wp_send_json_error( self::t( 'Please fill in all required fields.' ), 400 );
		}
		$listing = get_post( $listing_id );
		if ( ! $listing || 'hp_listing' !== $listing->post_type || 'publish' !== $listing->post_status ) {
			wp_send_json_error( self::t( 'Listing not found.' ), 404 );
		}
		$seller_id = (int) $listing->post_author;
		$buyer_id = get_current_user_id();
		if ( $buyer_id && $buyer_id === $seller_id && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( self::t( 'You cannot order your own listing.' ), 403 );
		}
		if ( ! $buyer_id ) {
			$existing_user_id = email_exists( $email );
			if ( $existing_user_id ) {
				$buyer_id = absint( $existing_user_id );
			} else {
				$base_login = sanitize_user( current( explode( '@', $email ) ), true );
				if ( '' === $base_login ) { $base_login = 'buyer'; }
				$login = $base_login;
				$suffix = 1;
				while ( username_exists( $login ) ) { $login = $base_login . $suffix; $suffix++; }
				$buyer_id = wp_insert_user( array(
					'user_login' => $login,
					'user_pass' => wp_generate_password( 32, true, true ),
					'user_email' => $email,
					'display_name' => $name,
					'first_name' => $name,
					'role' => 'subscriber',
				) );
				if ( is_wp_error( $buyer_id ) ) {
					wp_send_json_error( self::t( 'Could not create your account. Please try again or contact the site administrator.' ), 500 );
				}
				update_user_meta( $buyer_id, 'billing_phone', $phone );
				if ( function_exists( 'wp_new_user_notification' ) ) { wp_new_user_notification( $buyer_id, null, 'user' ); }
			}
		}
		if ( (int) $buyer_id === $seller_id && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( self::t( 'You cannot order your own listing.' ), 403 );
		}
		$warehouse_name = '';
		$street_name = '';
		if ( 'address' === $delivery_type ) {
			if ( ! $this->site_is_pro() || ! $street_ref || '' === $street_query || '' === $building ) {
				wp_send_json_error( self::t( 'PRO required for this delivery type.' ), 403 );
			}
			$street_name = $this->find_street_name( $settlement_ref, $street_ref, $street_query );
			if ( '' === $street_name ) {
				wp_send_json_error( self::t( 'The selected street could not be verified. Please select it again.' ), 400 );
			}
		} else {
			if ( 'postomat' === $delivery_type && ! $this->site_is_pro() ) {
				wp_send_json_error( self::t( 'PRO required for this delivery type.' ), 403 );
			}
			if ( ! $warehouse_ref ) {
				wp_send_json_error( self::t( 'Please select a city and warehouse from the suggestions.' ), 400 );
			}
			$warehouse_name = $this->find_warehouse_name( $city_ref, $warehouse_ref, $delivery_type );
			if ( '' === $warehouse_name ) {
				wp_send_json_error( self::t( 'The selected Nova Poshta warehouse could not be verified. Please select it again.' ), 400 );
			}
		}
		$order_id = wp_insert_post( array(
			'post_type' => 'ua_hpnp_order',
			'post_status' => 'publish',
			'post_author' => $buyer_id,
			'post_title' => sprintf( 'NP %s — %s', wp_date( 'Y-m-d H:i' ), $listing->post_title ),
		), true );
		if ( is_wp_error( $order_id ) ) {
			wp_send_json_error( self::t( 'Could not save the order.' ), 500 );
		}
		$meta = array(
			'_ua_hpnp_listing_id' => $listing_id,
			'_ua_hpnp_buyer_id' => $buyer_id,
			'_ua_hpnp_customer_email' => $email,
			'_ua_hpnp_order_status' => 'new',
			'_ua_hpnp_seller_id' => $seller_id,
			'_ua_hpnp_customer_name' => $name,
			'_ua_hpnp_customer_phone' => $phone,
			'_ua_hpnp_city_ref' => $city_ref,
			'_ua_hpnp_city_name' => $city,
			'_ua_hpnp_warehouse_ref' => $warehouse_ref,
			'_ua_hpnp_warehouse_name' => $warehouse_name,
			'_ua_hpnp_delivery_type' => $delivery_type,
			'_ua_hpnp_street_ref' => $street_ref,
			'_ua_hpnp_street_name' => $street_name,
			'_ua_hpnp_building' => $building,
			'_ua_hpnp_apartment' => $apartment,
			'_ua_hpnp_customer_note' => $note,
		);
		foreach ( $meta as $key => $value ) {
			update_post_meta( $order_id, $key, $value );
		}
		$text = self::t( 'New delivery request' ) . "\n\n";
		$text .= self::t( 'Listing:' ) . ' ' . $listing->post_title . "\n";
		$text .= self::t( 'Buyer:' ) . ' ' . $name . "\n" . self::t( 'Phone:' ) . ' ' . $phone . "\n";
		$text .= self::t( 'City:' ) . ' ' . $city . "\n";
		if ( 'address' === $delivery_type ) {
			$text .= self::t( 'Courier delivery:' ) . ' ' . $street_name . ', ' . self::t( 'building' ) . ' ' . $building . ( $apartment ? ', ' . self::t( 'apartment' ) . ' ' . $apartment : '' ) . "\n";
		} else {
			$text .= ( 'postomat' === $delivery_type ? self::t( 'Parcel locker:' ) : self::t( 'Branch:' ) ) . ' ' . $warehouse_name . "\n";
		}
		if ( $note ) {
			$text .= self::t( 'Comment:' ) . ' ' . $note . "\n";
		}
		// HivePress does not support a self-conversation; the admin's own listing is still saved and emailed.
		if ( $buyer_id !== $seller_id ) {
			$this->send_hivepress_message( $buyer_id, $seller_id, $listing_id, $text );
		}
		$seller = get_userdata( $seller_id );
		if ( $seller && is_email( $seller->user_email ) ) {
			$account_page = get_page_by_path( 'shop-account' );
			$seller_cabinet = $account_page ? get_permalink( $account_page ) : home_url( '/shop-account/' );
			$seller_message = $text . "\n" . self::t( 'Listing URL:' ) . ' ' . get_permalink( $listing_id ) . "\n\n" . self::t( 'Після пакування створіть ТТН у власному застосунку або кабінеті Нової пошти. Потім відкрийте кабінет продавця та внесіть номер ТТН у це замовлення.' ) . "\n" . $seller_cabinet;
			wp_mail( $seller->user_email, self::t( 'New Nova Poshta delivery order:' ) . ' ' . $listing->post_title, $seller_message, array( 'Reply-To: ' . $name . ' <' . $email . '>' ) );
		}
		$buyer = get_userdata( $buyer_id );
		if ( $buyer && is_email( $buyer->user_email ) ) {
			wp_mail( $buyer->user_email, self::t( 'Your order has been sent to the seller' ) . ' #' . $order_id, $text . "\n\n" . self::t( 'The seller will contact you when the parcel is ready.' ) );
		}
		wp_send_json_success( self::t( 'Order placed. The seller has received the details.' ) );
	}



	public function render_buyer_orders() {
		if ( ! is_user_logged_in() ) return '<div class="ua-hpnp-account"><p>' . esc_html( self::t( 'Log in to view your orders.' ) ) . '</p></div>';
		$user = wp_get_current_user();
		$orders = get_posts( array(
			'post_type' => 'ua_hpnp_order', 'post_status' => 'publish', 'posts_per_page' => 100, 'orderby' => 'date', 'order' => 'DESC',
			'meta_query' => array( 'relation' => 'OR',
				array( 'key' => '_ua_hpnp_buyer_id', 'value' => get_current_user_id(), 'compare' => '=' ),
				array( 'key' => '_ua_hpnp_customer_email', 'value' => $user->user_email, 'compare' => '=' ),
			),
		) );
		$out = '<style>.ua-hpnp-account{max-width:1100px;margin:20px auto}.ua-hpnp-account table{width:100%;border-collapse:collapse}.ua-hpnp-account th,.ua-hpnp-account td{padding:10px;border-bottom:1px solid #ddd;text-align:left}.ua-hpnp-account .ua-hpnp-scroll{overflow-x:auto}</style><section class="ua-hpnp-account"><h2>' . esc_html( self::t( 'Мої замовлення' ) ) . '</h2>';
		if ( ! $orders ) return $out . '<p>' . esc_html( self::t( 'Поки що нових замовлень немає.' ) ) . '</p></section>';
		$out .= '<div class="ua-hpnp-scroll"><table><thead><tr><th>#</th><th>' . esc_html( self::t( 'Товар' ) ) . '</th><th>' . esc_html( self::t( 'Продавець' ) ) . '</th><th>' . esc_html( self::t( 'Доставка' ) ) . '</th><th>ТТН / статус</th></tr></thead><tbody>';
		foreach ( $orders as $order ) {
			$id = (int) $order->ID; $listing_id = absint( get_post_meta( $id, '_ua_hpnp_listing_id', true ) );
			$seller = get_userdata( absint( get_post_meta( $id, '_ua_hpnp_seller_id', true ) ) );
			$city = get_post_meta( $id, '_ua_hpnp_city_name', true ); $warehouse = get_post_meta( $id, '_ua_hpnp_warehouse_name', true );
			$ttn = get_post_meta( $id, '_ua_hpnp_ttn', true ); $status = get_post_meta( $id, '_ua_hpnp_tracking_status', true );
			$delivery = $city . ( $warehouse ? ', ' . $warehouse : ', ' . get_post_meta( $id, '_ua_hpnp_street_name', true ) . ' ' . get_post_meta( $id, '_ua_hpnp_building', true ) );
			$tracking = $ttn ? esc_html( $ttn ) . '<br><span>' . esc_html( $status ?: 'Очікує оновлення статусу' ) . '</span><br><a target="_blank" rel="noopener" href="https://novaposhta.ua/tracking/?cargo_number=' . rawurlencode( $ttn ) . '">' . esc_html( self::t( 'Відстежити' ) ) . '</a>' : esc_html( 'Очікує відправки' );
			$out .= '<tr><td>#' . $id . '<br>' . esc_html( get_the_date( 'd.m.Y', $order ) ) . '</td><td><a href="' . esc_url( get_permalink( $listing_id ) ) . '">' . esc_html( get_the_title( $listing_id ) ) . '</a></td><td>' . esc_html( $seller ? $seller->display_name : '' ) . '</td><td>' . esc_html( $delivery ) . '</td><td>' . $tracking . '</td></tr>';
		}
		return $out . '</tbody></table></div></section>';
	}

	public function schedule_tracking_sync() {
		if ( ! wp_next_scheduled( 'ua_hpnp_sync_tracking' ) ) {
			wp_schedule_event( time() + 900, 'hourly', 'ua_hpnp_sync_tracking' );
		}
	}

	public function save_tracking() {
		if ( ! is_user_logged_in() ) { auth_redirect(); }
		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		check_admin_referer( 'ua_hpnp_tracking_' . $order_id );
		$order = get_post( $order_id );
		if ( ! $order || 'ua_hpnp_order' !== $order->post_type ) { wp_die( esc_html( self::t( 'Order not found.' ) ) ); }
		$seller_id = absint( get_post_meta( $order_id, '_ua_hpnp_seller_id', true ) );
		if ( get_current_user_id() !== $seller_id && ! current_user_can( 'manage_options' ) ) { wp_die( esc_html( self::t( 'You cannot manage this order.' ) ) ); }
		$ttn = isset( $_POST['ttn'] ) ? preg_replace( '/[^0-9]/', '', wp_unslash( $_POST['ttn'] ) ) : '';
		if ( ! preg_match( '/^(20|59)[0-9]{12}$/', $ttn ) ) {
			wp_safe_redirect( add_query_arg( 'hps_np_error', 'ttn', wp_get_referer() ?: home_url( '/' ) ) ); exit;
		}
		$old_ttn = (string) get_post_meta( $order_id, '_ua_hpnp_ttn', true );
		update_post_meta( $order_id, '_ua_hpnp_ttn', $ttn );
		update_post_meta( $order_id, '_ua_hpnp_order_status', 'shipped' );
		$buyer_email = sanitize_email( get_post_meta( $order_id, '_ua_hpnp_customer_email', true ) );
		if ( $buyer_email && is_email( $buyer_email ) ) {
			wp_mail( $buyer_email, self::t( 'Your parcel has been shipped' ) . ' — ' . $ttn, self::t( 'The seller has shipped your order. Nova Poshta tracking number:' ) . ' ' . $ttn . "\n" . 'https://novaposhta.ua/tracking/' );
		}
		if ( $old_ttn !== $ttn ) { $this->sync_tracking_statuses(); }
		wp_safe_redirect( wp_get_referer() ?: home_url( '/' ) ); exit;
	}

	public function render_seller_orders() {
		if ( ! is_user_logged_in() ) {
			return '<div class="ua-hpnp-orders"><p>' . esc_html( self::t( 'Log in to view your orders.' ) ) . '</p></div>';
		}
		$seller_id = get_current_user_id();
		$orders = get_posts( array(
			'post_type' => 'ua_hpnp_order',
			'post_status' => 'publish',
			'posts_per_page' => 100,
			'orderby' => 'date',
			'order' => 'DESC',
			'meta_key' => '_ua_hpnp_seller_id',
			'meta_value' => $seller_id,
		) );
		ob_start();
		echo '<style>.ua-hpnp-orders{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px;margin:16px 0}.ua-hpnp-orders table{width:100%;border-collapse:collapse}.ua-hpnp-orders th,.ua-hpnp-orders td{padding:9px;border-bottom:1px solid #ddd;text-align:left}.ua-hpnp-orders .hps-btn{display:inline-block;padding:8px 12px;background:#2271b1;color:#fff;text-decoration:none;border:0;border-radius:4px}.ua-hpnp-orders input{max-width:170px;width:100%;padding:7px}</style>';
		echo '<section class="hps-card ua-hpnp-orders"><h3>' . esc_html( self::t( 'Замовлення Новою поштою' ) ) . '</h3>';
		if ( empty( $orders ) ) {
			echo '<p>' . esc_html( self::t( 'Поки що нових замовлень немає.' ) ) . '</p>';
		} else {
			echo '<div style="overflow-x:auto"><table class="hps-table"><thead><tr><th>#</th><th>' . esc_html( self::t( 'Товар' ) ) . '</th><th>' . esc_html( self::t( 'Покупець' ) ) . '</th><th>' . esc_html( self::t( 'Доставка' ) ) . '</th><th>' . esc_html( self::t( 'Статус' ) ) . '</th><th>ТТН</th></tr></thead><tbody>';
			foreach ( $orders as $order ) {
				$id = (int) $order->ID;
				$listing_id = absint( get_post_meta( $id, '_ua_hpnp_listing_id', true ) );
				$buyer = get_userdata( absint( get_post_meta( $id, '_ua_hpnp_buyer_id', true ) ) );
				$name = get_post_meta( $id, '_ua_hpnp_customer_name', true );
				$email = get_post_meta( $id, '_ua_hpnp_customer_email', true );
				$phone = get_post_meta( $id, '_ua_hpnp_customer_phone', true );
				$city = get_post_meta( $id, '_ua_hpnp_city_name', true );
				$warehouse = get_post_meta( $id, '_ua_hpnp_warehouse_name', true );
				$ttn = get_post_meta( $id, '_ua_hpnp_ttn', true );
				$status = get_post_meta( $id, '_ua_hpnp_tracking_status', true );
				if ( ! $status ) { $status = get_post_meta( $id, '_ua_hpnp_order_status', true ) ?: 'new'; }
				if ( 'new' === $status ) { $status = self::t( 'Нове замовлення — очікує відправки' ); }
				if ( 'shipped' === $status ) { $status = self::t( 'Відправлено (ТТН додано)' ); }
				$delivery = $city . ( $warehouse ? ', ' . $warehouse : ', ' . get_post_meta( $id, '_ua_hpnp_street_name', true ) . ' ' . get_post_meta( $id, '_ua_hpnp_building', true ) );
				echo '<tr><td>' . esc_html( '#' . $id . ' ' . get_the_date( 'd.m.Y', $order ) ) . '</td><td><a href="' . esc_url( get_permalink( $listing_id ) ) . '">' . esc_html( get_the_title( $listing_id ) ) . '</a></td><td>' . esc_html( $name ) . '<br><a href="tel:' . esc_attr( $phone ) . '">' . esc_html( $phone ) . '</a><br>' . esc_html( $email ) . '</td><td>' . esc_html( $delivery ) . '</td><td>' . esc_html( $status ) . '</td><td>';
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
				echo '<input type="hidden" name="action" value="ua_hpnp_save_tracking"><input type="hidden" name="order_id" value="' . esc_attr( $id ) . '">';
				wp_nonce_field( 'ua_hpnp_tracking_' . $id );
				echo '<input name="ttn" inputmode="numeric" pattern="(20|59)[0-9]{12}" value="' . esc_attr( $ttn ) . '" placeholder="' . esc_attr( self::t( 'Введіть номер ТТН' ) ) . '" required style="max-width:150px"><button type="submit" class="hps-btn">' . esc_html( $ttn ? self::t( 'Оновити ТТН' ) : self::t( 'Зберегти ТТН' ) ) . '</button></form>';
				if ( $ttn ) echo '<a target="_blank" rel="noopener" href="https://novaposhta.ua/tracking/?cargo_number=' . esc_attr( $ttn ) . '">' . esc_html( self::t( 'Відстежити' ) ) . '</a>';
				echo '</td></tr>';
			}
			echo '</tbody></table></div>';
		}
		echo '<p class="hps-muted">' . esc_html( self::t( 'Після створення ТТН у кабінеті Нової пошти додайте її номер до замовлення. Статуси перевіряються автоматично приблизно раз на годину.' ) ) . '</p></section>';
		return ob_get_clean();
	}

	public function sync_tracking_statuses() {
		$orders = get_posts( array(
			'post_type' => 'ua_hpnp_order',
			'post_status' => 'publish',
			'posts_per_page' => 100,
			'meta_query' => array( array( 'key' => '_ua_hpnp_ttn', 'compare' => 'EXISTS' ) ),
		) );
		foreach ( $orders as $order ) {
			$ttn = (string) get_post_meta( $order->ID, '_ua_hpnp_ttn', true );
			$phone = preg_replace( '/[^0-9]/', '', (string) get_post_meta( $order->ID, '_ua_hpnp_customer_phone', true ) );
			if ( 10 === strlen( $phone ) && '0' === substr( $phone, 0, 1 ) ) { $phone = '38' . $phone; }
			if ( 12 === strlen( $phone ) && '380' === substr( $phone, 0, 3 ) ) { /* already normalized */ }
			if ( '' === $ttn || '' === $phone ) { continue; }
			$data = $this->np_request( 'TrackingDocument', 'getStatusDocuments', array(
				'Documents' => array( array( 'DocumentNumber' => $ttn, 'Phone' => $phone ) ),
			) );
			if ( is_wp_error( $data ) || empty( $data[0] ) ) { continue; }
			$item = $data[0];
			$new_status = sanitize_text_field( $item['Status'] ?? '' );
			if ( '' === $new_status ) { continue; }
			$old_status = (string) get_post_meta( $order->ID, '_ua_hpnp_tracking_status', true );
			update_post_meta( $order->ID, '_ua_hpnp_tracking_status', $new_status );
			update_post_meta( $order->ID, '_ua_hpnp_tracking_date', sanitize_text_field( $item['DateCreated'] ?? '' ) );
			if ( $new_status !== $old_status ) {
				$message = self::t( 'Your parcel status:' ) . ' ' . $new_status . "\n" . self::t( 'Tracking number:' ) . ' ' . $ttn;
				$buyer_email = sanitize_email( get_post_meta( $order->ID, '_ua_hpnp_customer_email', true ) );
				if ( $buyer_email && is_email( $buyer_email ) ) {
					wp_mail( $buyer_email, self::t( 'Nova Poshta delivery status updated' ), $message );
				}
				$seller_id = absint( get_post_meta( $order->ID, '_ua_hpnp_seller_id', true ) );
				$seller = $seller_id ? get_userdata( $seller_id ) : false;
				if ( $seller && is_email( $seller->user_email ) ) {
					wp_mail( $seller->user_email, self::t( 'Nova Poshta delivery status updated' ), $message );
				}
			}
		}
	}

	private function find_street_name( $settlement_ref, $street_ref, $street_query ) {
		$data = $this->np_request( 'Address', 'searchSettlementStreets', array( 'StreetName' => $street_query, 'SettlementRef' => $settlement_ref, 'Limit' => 50, 'Page' => 1 ) );
		if ( is_wp_error( $data ) ) {
			return '';
		}
		foreach ( $data as $group ) {
			$items = ! empty( $group['Addresses'] ) && is_array( $group['Addresses'] ) ? $group['Addresses'] : array( $group );
			foreach ( $items as $street ) {
				if ( isset( $street['Ref'] ) && hash_equals( (string) $street['Ref'], (string) $street_ref ) ) {
					return sanitize_text_field( $street['Present'] ?? $street['Description'] ?? '' );
				}
			}
		}
		return '';
	}

	private function find_warehouse_name( $city_ref, $warehouse_ref, $delivery_type = 'branch' ) {
		$type = 'postomat' === $delivery_type ? 'postomat' : 'branch';
		$data = get_transient( 'ua_hpnp_wh_v2_' . md5( $city_ref . '||' . $type ) );
		if ( false === $data || ! is_array( $data ) ) {
			$data = array();
			$page = 1;
			do {
				$batch = $this->np_request( 'AddressGeneral', 'getWarehouses', array( 'CityRef' => $city_ref, 'Page' => $page, 'Limit' => 500 ) );
				if ( is_wp_error( $batch ) || ! is_array( $batch ) ) { return ''; }
				$data = array_merge( $data, $batch );
				$page++;
			} while ( count( $batch ) === 500 && $page <= 20 );
			set_transient( 'ua_hpnp_wh_v2_' . md5( $city_ref . '||' . $type ), $data, DAY_IN_SECONDS );
		}
		foreach ( $data as $warehouse ) {
			if ( isset( $warehouse['Ref'] ) && hash_equals( (string) $warehouse['Ref'], (string) $warehouse_ref ) ) {
				$category_raw = (string) ( $warehouse['CategoryOfWarehouse'] ?? '' );
				$description_raw = (string) ( $warehouse['Description'] ?? '' );
				$category = function_exists( 'mb_strtolower' ) ? mb_strtolower( $category_raw, 'UTF-8' ) : strtolower( $category_raw );
				$description = function_exists( 'mb_strtolower' ) ? mb_strtolower( $description_raw, 'UTF-8' ) : strtolower( $description_raw );
				$is_postomat = false !== strpos( $category, 'postomat' ) || false !== strpos( $description, 'поштомат' );
				if ( ( 'postomat' === $delivery_type ) !== $is_postomat ) { return ''; }
				return sanitize_text_field( $warehouse['Description'] ?? '' );
			}
		}
		return '';
	}

	private function send_hivepress_message( $buyer_id, $seller_id, $listing_id, $text ) {
		if ( ! class_exists( '\\HivePress\\Models\\Message' ) ) {
			return false;
		}
		try {
			$message_class = 'HivePress\\Models\\Message';
			$sender = get_userdata( $buyer_id );
			if ( ! $sender || ! is_email( $sender->user_email ) ) {
				return false;
			}
			$message = ( new $message_class() )->fill( array(
				'sender' => $buyer_id,
				'sender__display_name' => $sender->display_name,
				'sender__email' => $sender->user_email,
				'recipient' => $seller_id,
				'listing' => $listing_id,
				'text' => $text,
				'read' => 0,
			) );
			if ( is_object( $message ) && method_exists( $message, 'save' ) ) {
				return (bool) $message->save();
			}
		} catch ( Throwable $e ) {
			error_log( 'UA HP Nova Poshta message error: ' . $e->getMessage() );
		}
		return false;
	}
}

final class UA_HPNP_GitHub_Updater {
	const CACHE_KEY = 'ua_hpnp_latest_release';
	const CACHE_TTL = 900;

	public static function init() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'native_update' ), 10, 4 );
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'legacy_update' ) );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_directory' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'clear_cache' ), 10, 2 );
	}

	private static function release( $force = false ) {
		$cached = get_transient( self::CACHE_KEY );
		if ( ! $force && is_array( $cached ) && ! empty( $cached['tag_name'] ) ) {
			return $cached;
		}
		$url = 'https://api.github.com/repos/' . UA_HPNP_REPOSITORY . '/releases/latest';
		$response = wp_remote_get( $url, array(
			'timeout' => 15,
			'redirection' => 3,
			'headers' => array( 'Accept' => 'application/vnd.github+json', 'User-Agent' => 'UA-HP-Nova-Poshta/' . UA_HPNP_VERSION ),
		) );
		$data = false;
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
		}
		// GitHub API may be rate-limited on shared hosting; use the public latest-release redirect as fallback.
		if ( ! is_array( $data ) || empty( $data['tag_name'] ) ) {
			$page = wp_remote_get( 'https://github.com/' . UA_HPNP_REPOSITORY . '/releases/latest', array(
				'timeout' => 15,
				'redirection' => 5,
				'headers' => array( 'Accept' => 'text/html', 'User-Agent' => 'UA-HP-Nova-Poshta-Updater/' . UA_HPNP_VERSION ),
			) );
			if ( ! is_wp_error( $page ) && 200 === (int) wp_remote_retrieve_response_code( $page ) ) {
				$body = (string) wp_remote_retrieve_body( $page );
				if ( preg_match( '~/' . preg_quote( UA_HPNP_REPOSITORY, '~' ) . '/releases/tag/([^"?#/<>]+)~i', $body, $match ) ) {
					$tag = rawurldecode( html_entity_decode( $match[1], ENT_QUOTES, 'UTF-8' ) );
					$data = array(
						'tag_name' => $tag,
						'html_url' => 'https://github.com/' . UA_HPNP_REPOSITORY . '/releases/tag/' . rawurlencode( $tag ),
						'assets' => array(),
					);
				}
			}
		}
		if ( ! is_array( $data ) || empty( $data['tag_name'] ) || ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
			return false;
		}
		set_transient( self::CACHE_KEY, $data, self::CACHE_TTL );
		return $data;
	}

	private static function build_update( $plugin_file, $plugin_data, $release ) {
		$version = ltrim( sanitize_text_field( $release['tag_name'] ), 'vV' );
		if ( ! preg_match( '/^\d+(?:\.\d+){1,2}$/', $version ) || ! version_compare( $version, UA_HPNP_VERSION, '>' ) ) {
			return false;
		}
		$package = 'https://github.com/' . UA_HPNP_REPOSITORY . '/releases/latest/download/ua-hp-nova-poshta.zip';
		return (object) array(
			'id' => 'https://github.com/' . UA_HPNP_REPOSITORY,
			'slug' => 'ua-hp-nova-poshta',
			'plugin' => $plugin_file,
			'new_version' => $version,
			'version' => $version,
			'url' => 'https://github.com/' . UA_HPNP_REPOSITORY . '/releases/latest',
			'package' => $package,
			'requires' => '6.0',
			'requires_php' => '7.4',
		);
	}

	public static function native_update( $update, $plugin_data, $plugin_file, $locales = array() ) {
		$uri = isset( $plugin_data['UpdateURI'] ) ? (string) $plugin_data['UpdateURI'] : '';
		if ( false === strpos( $uri, 'github.com/' . UA_HPNP_REPOSITORY ) ) {
			return $update;
		}
		$release = self::release();
		if ( ! $release ) {
			return $update;
		}
		$version = ltrim( sanitize_text_field( $release['tag_name'] ), 'vV' );
		if ( ! version_compare( $version, UA_HPNP_VERSION, '>' ) ) {
			return false;
		}
		return self::build_update( $plugin_file, $plugin_data, $release ) ?: $update;
	}

	public static function legacy_update( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) || ! is_array( $transient->checked ) ) {
			return $transient;
		}
		$release = self::release();
		if ( ! $release || ! version_compare( ltrim( (string) $release['tag_name'], 'vV' ), UA_HPNP_VERSION, '>' ) ) {
			return $transient;
		}
		$update = self::build_update( UA_HPNP_BASENAME, array(), $release );
		if ( $update ) {
			if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
				$transient->response = array();
			}
			$transient->response[ UA_HPNP_BASENAME ] = $update;
		}
		return $transient;
	}

	public static function fix_directory( $source, $remote_source, $upgrader, $hook_extra ) {
		if ( empty( $hook_extra['plugin'] ) || UA_HPNP_BASENAME !== $hook_extra['plugin'] ) {
			return $source;
		}
		global $wp_filesystem;
		$target = trailingslashit( $remote_source ) . 'ua-hp-nova-poshta/';
		if ( untrailingslashit( $source ) !== untrailingslashit( $target ) && $wp_filesystem && $wp_filesystem->move( $source, $target, true ) ) {
			return $target;
		}
		return $source;
	}

	public static function clear_cache( $upgrader, $options ) {
		if ( ! empty( $options['action'] ) && 'update' === $options['action'] && ( empty( $options['type'] ) || 'plugin' === $options['type'] ) ) {
			delete_transient( self::CACHE_KEY );
			delete_site_transient( 'update_plugins' );
		}
	}
}

UA_HP_Nova_Poshta::instance();

function ua_hpnp_create_account_pages() {
	$pages = array(
		'seller-orders' => array( '[ua_hpnp_seller_orders]', 'Кабінет продавця', 'Seller orders' ),
		'my-orders' => array( '[ua_hpnp_buyer_orders]', 'Мої замовлення', 'My orders' ),
	);
	foreach ( $pages as $slug => $data ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		if ( ! $page ) {
			$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
			$title = 0 === strpos( strtolower( $locale ), 'uk' ) ? $data[1] : $data[2];
			wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $data[0] ) );
		} elseif ( false === strpos( $page->post_content, $data[0] ) ) {
			wp_update_post( array( 'ID' => $page->ID, 'post_content' => trim( $page->post_content . "\n\n" . $data[0] ) ) );
		}
	}
	update_option( 'ua_hpnp_pages_version', UA_HPNP_VERSION, false );
}
register_activation_hook( __FILE__, 'ua_hpnp_create_account_pages' );
add_action( 'init', function() {
	if ( get_option( 'ua_hpnp_pages_version' ) !== UA_HPNP_VERSION ) { ua_hpnp_create_account_pages(); }
}, 35 );


UA_HPNP_GitHub_Updater::init();


/* UA Tools shared admin footer and UA Project Manager advertising integration. */
if (!class_exists('UA_Tools_Admin_Promo', false)) {
    final class UA_Tools_Admin_Promo {
        private static $items = array();

        public static function boot($slug, $title) {
            $slug = preg_replace('/[^a-z0-9_-]/', '', strtolower((string)$slug));
            if (!$slug || isset(self::$items[$slug])) return;
            self::$items[$slug] = array('title' => trim(strip_tags((string)$title)));
            add_action('admin_menu', function() use ($slug, $title) {
                add_options_page(
                    $title . ' — ' . (strpos((string)get_locale(), 'uk') === 0 ? 'Реклама' : 'Promotion'),
                    $title . ' — ' . (strpos((string)get_locale(), 'uk') === 0 ? 'Реклама' : 'Promotion'),
                    'manage_options',
                    'ua-tools-promo-' . $slug,
                    function() use ($slug) { UA_Tools_Admin_Promo::settings_page($slug); }
                );
            }, 99);
            add_action('admin_enqueue_scripts', function($hook) use ($slug) {
                if (strpos((string)$hook, 'ua-tools-promo-' . $slug) === false) return;
                wp_enqueue_media();
                wp_add_inline_script('jquery', "jQuery(function($){var frame;$('#uatp-select-{$slug}').on('click',function(e){e.preventDefault();frame=wp.media({title:'Select banner',button:{text:'Use banner'},multiple:false,library:{type:'image'}});frame.on('select',function(){var a=frame.state().get('selection').first().toJSON();$('#uatp-image-id-{$slug}').val(a.id);$('#uatp-preview-{$slug}').attr('src',a.url).show();});frame.open();});$('#uatp-clear-{$slug}').on('click',function(e){e.preventDefault();$('#uatp-image-id-{$slug}').val('');$('#uatp-preview-{$slug}').hide();});});");
            });
            add_action('admin_footer', function() use ($slug) { UA_Tools_Admin_Promo::render_footer($slug); }, 99);
        }

        private static function option_key($slug) { return 'ua_tools_admin_promo_' . preg_replace('/[^a-z0-9_-]/', '', strtolower((string)$slug)); }

        public static function settings_page($slug) {
            if (!current_user_can('manage_options')) wp_die('Access denied');
            $o = get_option(self::option_key($slug), array());
            $o = wp_parse_args(is_array($o) ? $o : array(), array(
                'enabled' => 0, 'html' => '', 'url' => '', 'image_id' => 0, 'project_id' => 0
            ));
            $uk = strpos((string)get_locale(), 'uk') === 0;
            $save_url = admin_url('options.php');
            echo '<div class="wrap"><h1>' . esc_html(self::$items[$slug]['title']) . ' — ' . esc_html($uk ? 'Блок «Всі плагіни» та реклама' : 'All plugins and advertising') . '</h1>';
            echo '<form method="post" action="' . esc_url($save_url) . '">';
            settings_fields('ua_tools_admin_promo_group_' . $slug);
            echo '<input type="hidden" name="' . esc_attr(self::option_key($slug)) . '[enabled]" value="0">';
            echo '<p><label><input type="checkbox" name="' . esc_attr(self::option_key($slug)) . '[enabled]" value="1" ' . checked(!empty($o['enabled']), true, false) . '> ' . esc_html($uk ? 'Показувати блок унизу адмінки' : 'Show the block at the bottom of the admin area') . '</label></p>';
            echo '<h2>' . esc_html($uk ? 'Рекламний блок' : 'Advertising block') . '</h2>';
            echo '<p>' . esc_html($uk ? 'Вкажіть HTML або виберіть банер із медіатеки. Посилання застосовується до банера.' : 'Enter HTML or select a banner from the media library. The URL is used for the banner.') . '</p>';
            echo '<p><label>' . esc_html($uk ? 'HTML-код реклами' : 'Advertisement HTML') . '</label><textarea class="large-text code" rows="6" name="' . esc_attr(self::option_key($slug)) . '[html]">' . esc_textarea($o['html']) . '</textarea></p>';
            echo '<p><label>' . esc_html($uk ? 'URL переходу' : 'Target URL') . '</label><input class="regular-text" type="url" name="' . esc_attr(self::option_key($slug)) . '[url]" value="' . esc_attr($o['url']) . '" placeholder="https://"></p>';
            $image = $o['image_id'] ? wp_get_attachment_image_url((int)$o['image_id'], 'large') : '';
            echo '<input type="hidden" id="uatp-image-id-' . esc_attr($slug) . '" name="' . esc_attr(self::option_key($slug)) . '[image_id]" value="' . absint($o['image_id']) . '">';
            echo '<p><button class="button" id="uatp-select-' . esc_attr($slug) . '">' . esc_html($uk ? 'Вибрати банер із медіатеки' : 'Choose banner from media library') . '</button> <button class="button" id="uatp-clear-' . esc_attr($slug) . '">' . esc_html($uk ? 'Очистити' : 'Clear') . '</button></p>';
            echo '<img id="uatp-preview-' . esc_attr($slug) . '" src="' . esc_url($image ?: '') . '" style="max-width:360px;height:auto;' . ($image ? '' : 'display:none;') . '">';
            echo '<h2>' . esc_html($uk ? 'Зв’язок з UA Project Manager' : 'UA Project Manager connection') . '</h2>';
            echo '<p>' . esc_html($uk ? 'ID проєкту з рекламним блоком у UA Project Manager. Якщо активний блок знайдено, він має пріоритет над локальним банером.' : 'Project ID with an advertising block in UA Project Manager. An active linked block takes priority over the local banner.') . '</p>';
            $projects = class_exists('UAPM_Projects') ? UAPM_Projects::get_all(array('limit' => 200, 'orderby' => 'name', 'order' => 'ASC')) : array();
            if (is_array($projects) && !empty($projects)) {
                echo '<select name="' . esc_attr(self::option_key($slug)) . '[project_id]"><option value="0">' . esc_html($uk ? '— Не вибрано —' : '— Not selected —') . '</option>';
                foreach ($projects as $project) {
                    $pid = absint($project->id ?? 0);
                    if (!$pid) continue;
                    echo '<option value="' . $pid . '" ' . selected(absint($o['project_id']), $pid, false) . '>' . esc_html($project->name ?? ('Project #' . $pid)) . '</option>';
                }
                echo '</select>';
            } else {
                echo '<input type="number" min="0" name="' . esc_attr(self::option_key($slug)) . '[project_id]" value="' . absint($o['project_id']) . '">';
            }
            submit_button($uk ? 'Зберегти' : 'Save');
            echo '</form></div>';
        }

        public static function register_settings() {
            foreach (self::$items as $slug => $item) {
                register_setting('ua_tools_admin_promo_group_' . $slug, self::option_key($slug), array(
                    'type' => 'array',
                    'sanitize_callback' => function($value) {
                        $value = is_array($value) ? $value : array();
                        return array(
                            'enabled' => !empty($value['enabled']) ? 1 : 0,
                            'html' => current_user_can('unfiltered_html') ? (string)($value['html'] ?? '') : wp_kses_post((string)($value['html'] ?? '')),
                            'url' => esc_url_raw($value['url'] ?? ''),
                            'image_id' => absint($value['image_id'] ?? 0),
                            'project_id' => absint($value['project_id'] ?? 0),
                        );
                    },
                    'default' => array()
                ));
            }
        }

        private static function project_ad($project_id) {
            global $wpdb;
            if (!$project_id) return null;
            $table = $wpdb->prefix . 'uapm_ad_blocks';
            $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
            if ($exists !== $table) return null;
            $today = current_time('Y-m-d');
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT banner_html,banner_image,target_url,project_ids FROM {$table} WHERE status='active' AND start_date<=%s AND end_date>=%s ORDER BY id DESC LIMIT 50",
                $today, $today
            ), ARRAY_A);
            foreach ((array)$rows as $row) {
                $ids = json_decode((string)$row['project_ids'], true);
                if (is_array($ids) && in_array((int)$project_id, array_map('intval', $ids), true)) return $row;
            }
            return null;
        }

        public static function render_footer($slug) {
            if (!current_user_can('manage_options')) return;
            $o = get_option(self::option_key($slug), array());
            if (empty($o['enabled'])) return;
            $ad = self::project_ad(absint($o['project_id'] ?? 0));
            $html = '';
            if ($ad) {
                if (!empty($ad['banner_html'])) {
                    $html = wp_kses_post($ad['banner_html']);
                    if (!empty($ad['target_url']) && stripos($html, '<a ') === false) $html = '<a href="' . esc_url($ad['target_url']) . '" target="_blank" rel="noopener noreferrer">' . $html . '</a>';
                } elseif (!empty($ad['banner_image'])) $html = '<a href="' . esc_url($ad['target_url']) . '" target="_blank" rel="noopener noreferrer"><img src="' . esc_url($ad['banner_image']) . '" alt="" style="max-width:100%;height:auto"></a>';
            }
            if (!$html && !empty($o['html'])) {
                $html = current_user_can('unfiltered_html') ? $o['html'] : wp_kses_post($o['html']);
                if (!empty($o['url']) && stripos($html, '<a ') === false) $html = '<a href="' . esc_url($o['url']) . '" target="_blank" rel="noopener noreferrer">' . $html . '</a>';
            }
            if (!$html && !empty($o['image_id'])) {
                $src = wp_get_attachment_image_url((int)$o['image_id'], 'large');
                if ($src) { $img = '<img src="' . esc_url($src) . '" alt="" style="max-width:100%;height:auto">'; $html = !empty($o['url']) ? '<a href="' . esc_url($o['url']) . '" target="_blank" rel="noopener noreferrer">' . $img . '</a>' : $img; }
            }
            $uk = strpos((string)get_locale(), 'uk') === 0;
            echo '<div class="ua-tools-admin-promo" style="box-sizing:border-box;margin:24px 20px 12px 0;padding:14px 18px;background:#fff;border:1px solid #dcdcde;border-radius:8px;display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap">';
            echo '<a href="https://uaserver.pp.ua" target="_blank" rel="noopener noreferrer" style="font-weight:700;text-decoration:none">' . esc_html($uk ? 'Всі плагіни' : 'All plugins') . '</a>';
            if ($html) echo '<div style="flex:1;min-width:240px;text-align:center">' . $html . '</div>';
            echo '</div>';
        }
    }
    add_action('admin_init', array('UA_Tools_Admin_Promo', 'register_settings'), 20);
}

if (class_exists('UA_Tools_Admin_Promo')) { UA_Tools_Admin_Promo::boot('ua-hp-nova-poshta', 'UA HP Nova Poshta'); }
