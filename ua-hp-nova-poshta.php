<?php
/**
 * Plugin Name: UA HP Nova Poshta
 * Plugin URI: https://uaserver.pp.ua/
 * Update URI: https://github.com/portallcomua/UA-HP-Nova-Poshta
 * Description: Person-to-person Nova Poshta delivery requests for HivePress listings.
 * Version: 1.7.2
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

define( 'UA_HPNP_VERSION', '1.7.2' );
define( 'UA_HPNP_FILE', __FILE__ );
define( 'UA_HPNP_BASENAME', plugin_basename( __FILE__ ) );
define( 'UA_HPNP_REPOSITORY', 'portallcomua/UA-HP-Nova-Poshta' );
define( 'UA_HPNP_SERVICE_SLUG', 'ua-hp-nova-poshta' );

final class UA_HP_Nova_Poshta {
	private static $instance = null;
	private $listing_button_rendered = false;
	private $assets_enqueued = false;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'register_order_type' ) );
		add_action( 'init', array( $this, 'schedule_tracking_sync' ), 30 );
		add_action( 'init', array( $this, 'maybe_create_pages' ), 35 );
		add_action( 'ua_hpnp_sync_tracking', array( $this, 'sync_tracking_statuses' ) );
		add_action( 'admin_post_ua_hpnp_save_tracking', array( $this, 'save_tracking' ) );
		add_action( 'admin_post_ua_hpnp_recreate_pages', array( $this, 'recreate_pages_admin' ) );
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
		add_action( 'wp_ajax_ua_hpnp_refresh_tracking', array( $this, 'ajax_refresh_tracking' ) );
		add_action( 'wp_ajax_ua_hpnp_test_api', array( $this, 'ajax_test_api' ) );

		add_filter( 'plugin_action_links_' . UA_HPNP_BASENAME, array( $this, 'plugin_links' ) );
	}

	public static function t( $key ) {
		$uk = ( function_exists( 'determine_locale' ) ? determine_locale() : get_locale() );
		$is_uk = 0 === strpos( strtolower( (string) $uk ), 'uk' );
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
			'Start typing a city name...' => 'Почніть вводити назву міста або села...',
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
			'Choose a city first' => 'Спочатку оберіть населений пункт',
			'Comment to seller (optional)' => 'Коментар продавцю (необов’язково)',
			'For example: color, size or a convenient time to call' => 'Наприклад: колір, розмір або зручний час для дзвінка',
			'The buyer and seller agree directly on item payment, delivery charges and cash-on-delivery terms.' => 'Умови оплати товару, доставки та післяплати покупець і продавець узгоджують самостійно.',
			'Confirm order' => 'Підтвердити замовлення',
			'Processing...' => 'Оформлення...',
			'Please select a city and warehouse from the suggestions.' => 'Будь ласка, оберіть населений пункт та відділення зі списку.',
			'Please select a city from the suggestions.' => 'Будь ласка, оберіть населений пункт зі списку.',
			'Please select a street from the suggestions.' => 'Будь ласка, оберіть вулицю зі списку.',
			'Order placed. The seller has received the details.' => 'Замовлення оформлено. Продавець отримав дані на пошту.',
			'Something went wrong. Please try again.' => 'Сталася помилка. Спробуйте ще раз.',
			'Network error. Please try again.' => 'Помилка з’єднання з сервером. Спробуйте ще раз.',
			'Security check failed. Refresh the page.' => 'Перевірка безпеки не пройдена. Оновіть сторінку.',
			'Please fill in all required fields.' => 'Будь ласка, заповніть усі обов’язкові поля.',
			'Please enter a valid Ukrainian phone number (for example +380671234567).' => 'Вкажіть коректний український номер телефону (наприклад, +380671234567).',
			'Please enter your full name.' => 'Вкажіть прізвище, ім’я та по батькові отримувача.',
			'Please enter a valid email address.' => 'Вкажіть коректну email-адресу.',
			'You cannot order your own listing.' => 'Ви не можете замовити власне оголошення.',
			'Listing not found.' => 'Оголошення не знайдено.',
			'Nova Poshta API key' => 'API-ключ Нової Пошти',
			'Save settings' => 'Зберегти налаштування',
			'Get the API key in your Nova Poshta account: Settings → Security.' => 'Отримайте API-ключ в особистому кабінеті Нової Пошти: Налаштування → Безпека.',
			'Payment / PRO' => 'Оплата / PRO',
			'Payments are managed centrally by UA Project Manager → Pay Box.' => 'Оплата налаштовується централізовано в UA Project Manager → Pay Box.',
			'Configure the service in UA Project Manager → Pay Box → Services.' => 'Налаштуйте послугу в UA Project Manager → Pay Box → Послуги.',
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
			'Nova Poshta API key is not configured.' => 'Не налаштовано API-ключ Нової Пошти. Вкажіть ключ у налаштуваннях плагіна.',
			'Nova Poshta API returned HTTP' => 'API Нової Пошти повернуло HTTP',
			'Nova Poshta API request failed.' => 'Не вдалося виконати запит до API Нової Пошти.',
			'Loading...' => 'Завантаження...',
			'Type branch number or address...' => 'Введіть номер відділення або вулицю...',
			'No branches found' => 'Відділень не знайдено',
			'No branches in this settlement. Try a nearby city or courier delivery.' => 'У цьому населеному пункті немає відділень НП. Оберіть найближче місто.',
			'No branches for the selected delivery type.' => 'Для обраного типу доставки немає доступних пунктів у цьому місті.',
			'No settlements found for this query.' => 'Населених пунктів за вашим запитом не знайдено.',
			'New delivery request' => 'НОВЕ ЗАМОВЛЕННЯ — НОВА ПОШТА',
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
			'Could not create your account. Please try again or contact the site administrator.' => 'Не вдалося створити обліковий запис. Спробуйте ще раз або зверніться до адміністратора.',
			'Your order has been sent to the seller' => 'Ваше замовлення передано продавцю',
			'The seller will contact you when the parcel is ready.' => 'Продавець зв’яжеться з вами, коли посилка буде готова до відправки.',
			'Your parcel has been shipped' => 'Ваше замовлення відправлено',
			'The seller has shipped your order. Nova Poshta tracking number:' => 'Продавець відправив ваше замовлення. Номер ТТН Нової пошти:',
			'Nova Poshta delivery status updated' => 'Оновлено статус доставки Новою поштою',
			'Your parcel status:' => 'Статус вашої посилки:',
			'Tracking number:' => 'Номер ТТН:',
			'Замовлення Новою поштою' => 'Замовлення Новою поштою',
			'Поки що нових замовлень немає.' => 'Поки що нових замовлень немає.',
			'Товар' => 'Товар',
			'Покупець' => 'Покупець',
			'Доставка' => 'Доставка',
			'Статус' => 'Статус',
			'Відстежити' => 'Відстежити',
			'Введіть номер ТТН' => '14 цифр ТТН',
			'Зберегти ТТН' => 'Зберегти ТТН',
			'Оновити ТТН' => 'Оновити ТТН',
			'Оновити статус' => 'Оновити статус',
			'Мої замовлення' => 'Мої замовлення (доставка Новою поштою)',
			'Продавець' => 'Продавець',
			'Покупець / телефон' => 'Покупець / телефон',
			'Місто / відділення' => 'Місто / відділення',
			'Статус НП' => 'Статус НП',
			'Date' => 'Дата',
			'Після створення ТТН у кабінеті Нової пошти додайте її номер до замовлення. Статуси перевіряються автоматично приблизно раз на годину.' => 'Після створення ТТН у додатку чи кабінеті Нової пошти додайте її 14-значний номер до замовлення. Статуси перевіряються автоматично щогодини.',
			'Log in to view your orders.' => 'Увійдіть на сайт, щоб переглядати ваші замовлення.',
			'Order not found.' => 'Замовлення не знайдено.',
			'You cannot manage this order.' => 'У вас немає прав для керування цим замовленням.',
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
			'cb' => $columns['cb'] ?? '<input type="checkbox">',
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
			echo esc_html( $user ? $user->display_name . ' (' . $user->user_email . ')' : '—' );
		} elseif ( 'ua_hpnp_buyer' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_ua_hpnp_customer_name', true ) . ' / ' . get_post_meta( $post_id, '_ua_hpnp_customer_phone', true ) );
		} elseif ( 'ua_hpnp_destination' === $column ) {
			$wh = get_post_meta( $post_id, '_ua_hpnp_warehouse_name', true );
			$addr = $wh ?: trim( get_post_meta( $post_id, '_ua_hpnp_street_name', true ) . ' ' . get_post_meta( $post_id, '_ua_hpnp_building', true ) );
			echo esc_html( get_post_meta( $post_id, '_ua_hpnp_city_name', true ) . ', ' . $addr );
		} elseif ( 'ua_hpnp_ttn' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_ua_hpnp_ttn', true ) ?: '—' );
		} elseif ( 'ua_hpnp_status' === $column ) {
			$st = get_post_meta( $post_id, '_ua_hpnp_tracking_status', true ) ?: get_post_meta( $post_id, '_ua_hpnp_order_status', true );
			echo esc_html( $this->human_status( $st ) );
		}
	}

	private function human_status( $status ) {
		if ( '' === $status || 'new' === $status ) {
			return self::t( 'Нове замовлення — очікує відправки' );
		}
		if ( 'shipped' === $status ) {
			return self::t( 'Відправлено (ТТН додано)' );
		}
		return $status;
	}

	public function search_orders_admin( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || 'ua_hpnp_order' !== $query->get( 'post_type' ) || empty( $_GET['s'] ) ) {
			return;
		}
		$term = sanitize_text_field( wp_unslash( $_GET['s'] ) );
		$query->set( 'meta_query', array(
			'relation' => 'OR',
			array( 'key' => '_ua_hpnp_ttn', 'value' => $term, 'compare' => 'LIKE' ),
			array( 'key' => '_ua_hpnp_customer_phone', 'value' => $term, 'compare' => 'LIKE' ),
			array( 'key' => '_ua_hpnp_customer_name', 'value' => $term, 'compare' => 'LIKE' ),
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
		$dtype = get_post_meta( $post->ID, '_ua_hpnp_delivery_type', true );
		$rows = array(
			'Listing' => $listing_id ? get_the_title( $listing_id ) : '',
			'Buyer' => $buyer ? $buyer->display_name . ' (' . $buyer->user_email . ')' : get_post_meta( $post->ID, '_ua_hpnp_customer_email', true ),
			'Seller' => $seller ? $seller->display_name . ' (' . $seller->user_email . ')' : '',
			'Recipient' => get_post_meta( $post->ID, '_ua_hpnp_customer_name', true ),
			'Phone number' => get_post_meta( $post->ID, '_ua_hpnp_customer_phone', true ),
			'City' => get_post_meta( $post->ID, '_ua_hpnp_city_name', true ),
			'Warehouse' => get_post_meta( $post->ID, '_ua_hpnp_warehouse_name', true ),
			'Delivery type' => self::t( 'branch' === $dtype ? 'Branch' : ( 'postomat' === $dtype ? 'Parcel locker' : 'Courier address' ) ),
			'Street' => get_post_meta( $post->ID, '_ua_hpnp_street_name', true ),
			'Building number' => get_post_meta( $post->ID, '_ua_hpnp_building', true ),
			'Apartment (optional)' => get_post_meta( $post->ID, '_ua_hpnp_apartment', true ),
			'Comment' => get_post_meta( $post->ID, '_ua_hpnp_customer_note', true ),
			'ТТН' => get_post_meta( $post->ID, '_ua_hpnp_ttn', true ) ?: '—',
			'Статус НП' => $this->human_status( get_post_meta( $post->ID, '_ua_hpnp_tracking_status', true ) ?: get_post_meta( $post->ID, '_ua_hpnp_order_status', true ) ),
		);
		echo '<table class="widefat striped"><tbody>';
		foreach ( $rows as $label => $value ) {
			echo '<tr><th style="width:200px">' . esc_html( self::t( $label ) ) . '</th><td>' . nl2br( esc_html( (string) $value ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	public function admin_menu() {
		add_menu_page(
			'UA HP Nova Poshta v' . UA_HPNP_VERSION,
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
		register_setting( 'ua_hpnp_settings', 'ua_hpnp_seller_page_id', array(
			'type' => 'integer',
			'sanitize_callback' => 'absint',
			'default' => 0,
		) );
		register_setting( 'ua_hpnp_settings', 'ua_hpnp_buyer_page_id', array(
			'type' => 'integer',
			'sanitize_callback' => 'absint',
			'default' => 0,
		) );
	}

	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$seller_page = $this->get_cabinet_page( 'seller' );
		$buyer_page = $this->get_cabinet_page( 'buyer' );
		?>
		<div class="wrap">
			<h1>UA HP Nova Poshta <span style="font-size:13px;color:#646970;font-weight:400">v<?php echo esc_html( UA_HPNP_VERSION ); ?></span></h1>
			<?php if ( isset( $_GET['ua_hpnp_pages_ok'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( self::t( 'Сторінки кабінетів перевірено та створено.' ) ); ?></p></div>
			<?php endif; ?>
			<h2><?php echo esc_html( self::t( 'Nova Poshta API key' ) ); ?></h2>
			<form method="post" action="options.php">
				<?php settings_fields( 'ua_hpnp_settings' ); ?>
				<table class="form-table">
					<tr>
						<th scope="row"><label for="ua_hpnp_api_key"><?php echo esc_html( self::t( 'Nova Poshta API key' ) ); ?></label></th>
						<td>
							<input id="ua_hpnp_api_key" type="password" name="ua_hpnp_api_key" value="<?php echo esc_attr( get_option( 'ua_hpnp_api_key', '' ) ); ?>" class="regular-text" autocomplete="new-password">
							<button type="button" class="button" id="ua-hpnp-test-api"><?php echo esc_html( self::t( 'Перевірити ключ' ) ); ?></button>
							<span id="ua-hpnp-test-api-res" style="margin-left:8px;font-weight:600"></span>
							<p class="description"><?php echo esc_html( self::t( 'Get the API key in your Nova Poshta account: Settings → Security.' ) ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html( self::t( 'Сторінка кабінету продавця' ) ); ?></th>
						<td>
							<?php wp_dropdown_pages( array( 'name' => 'ua_hpnp_seller_page_id', 'selected' => absint( get_option( 'ua_hpnp_seller_page_id', $seller_page ? $seller_page->ID : 0 ) ), 'show_option_none' => '— Auto (/seller-orders/) —' ) ); ?>
							<?php if ( $seller_page ) : ?>
								<a class="button" target="_blank" href="<?php echo esc_url( get_permalink( $seller_page ) ); ?>"><?php echo esc_html( self::t( 'Відкрити' ) ); ?></a>
							<?php endif; ?>
							<p class="description">Шорткод: <code>[ua_hpnp_seller_orders]</code></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html( self::t( 'Сторінка кабінету замовника' ) ); ?></th>
						<td>
							<?php wp_dropdown_pages( array( 'name' => 'ua_hpnp_buyer_page_id', 'selected' => absint( get_option( 'ua_hpnp_buyer_page_id', $buyer_page ? $buyer_page->ID : 0 ) ), 'show_option_none' => '— Auto (/my-orders/) —' ) ); ?>
							<?php if ( $buyer_page ) : ?>
								<a class="button" target="_blank" href="<?php echo esc_url( get_permalink( $buyer_page ) ); ?>"><?php echo esc_html( self::t( 'Відкрити' ) ); ?></a>
							<?php endif; ?>
							<p class="description">Шорткод: <code>[ua_hpnp_buyer_orders]</code></p>
						</td>
					</tr>
				</table>
				<?php submit_button( self::t( 'Save settings' ) ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:20px">
				<input type="hidden" name="action" value="ua_hpnp_recreate_pages">
				<?php wp_nonce_field( 'ua_hpnp_recreate_pages' ); ?>
				<button type="submit" class="button"><?php echo esc_html( self::t( 'Створити / відновити сторінки кабінетів' ) ); ?></button>
			</form>
			<hr>
			<h2><?php echo esc_html( self::t( 'Payment / PRO' ) ); ?></h2>
			<p><?php echo esc_html( self::t( 'Payments are managed centrally by UA Project Manager → Pay Box.' ) ); ?></p>
			<p><?php echo esc_html( self::t( 'PRO unlocks parcel lockers and courier delivery to an address.' ) ); ?></p>
			<?php $this->render_payment_options(); ?>
		</div>
		<script>
		(function(){
			var btn=document.getElementById('ua-hpnp-test-api'),out=document.getElementById('ua-hpnp-test-api-res');
			if(!btn)return;
			btn.addEventListener('click',function(){
				btn.disabled=true; out.textContent='...';
				var fd=new FormData();
				fd.append('action','ua_hpnp_test_api');
				fd.append('nonce','<?php echo esc_js( wp_create_nonce( 'ua_hpnp_admin_test' ) ); ?>');
				fetch(ajaxurl,{method:'POST',credentials:'same-origin',body:fd}).then(function(r){return r.json();}).then(function(r){
					btn.disabled=false;
					out.style.color=r&&r.success?'#166534':'#991b1b';
					out.textContent=(r&&r.data)?r.data:'Error';
				}).catch(function(){btn.disabled=false;out.style.color='#991b1b';out.textContent='Error';});
			});
		})();
		</script>
		<?php
	}

	public function ajax_test_api() {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'ua_hpnp_admin_test', 'nonce', false ) ) {
			wp_send_json_error( 'Forbidden', 403 );
		}
		$res = $this->np_request( 'Address', 'searchSettlements', array( 'CityName' => 'Київ', 'Limit' => 1, 'Page' => 1 ) );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( $res->get_error_message() );
		}
		wp_send_json_success( self::t( 'API-ключ працює коректно!' ) );
	}

	public function recreate_pages_admin() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden' );
		}
		check_admin_referer( 'ua_hpnp_recreate_pages' );
		self::create_account_pages();
		wp_safe_redirect( add_query_arg( 'ua_hpnp_pages_ok', '1', admin_url( 'admin.php?page=ua-hp-nova-poshta' ) ) );
		exit;
	}

	private function get_cabinet_page( $type ) {
		if ( 'seller' === $type ) {
			$pid = absint( get_option( 'ua_hpnp_seller_page_id', 0 ) );
			if ( $pid ) {
				$p = get_post( $pid );
				if ( $p && 'publish' === $p->post_status ) return $p;
			}
			$shop_acc = get_page_by_path( 'shop-account', OBJECT, 'page' );
			if ( $shop_acc && 'publish' === $shop_acc->post_status ) return $shop_acc;
			return get_page_by_path( 'seller-orders', OBJECT, 'page' );
		}
		$pid = absint( get_option( 'ua_hpnp_buyer_page_id', 0 ) );
		if ( $pid ) {
			$p = get_post( $pid );
			if ( $p && 'publish' === $p->post_status ) return $p;
		}
		return get_page_by_path( 'my-orders', OBJECT, 'page' );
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
		if ( ! function_exists( '\\UAPM\\PayBox\\upb_register_service' ) ) {
			return;
		}
		call_user_func(
			'\\UAPM\\PayBox\\upb_register_service',
			UA_HPNP_SERVICE_SLUG,
			'UA HP Nova Poshta',
			array(
				'description' => 'Lifetime PRO for HivePress: parcel lockers and courier address delivery. Free version includes delivery to branches.',
				'service_type' => 'license',
				'days' => 9999,
				'privat_konvert_term' => 9999,
			)
		);
	}

	public function plugin_links( $links ) {
		$url = admin_url( 'admin.php?page=ua-hp-nova-poshta' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html( self::t( 'Open plugin settings' ) ) . '</a>' );
		return $links;
	}

	private function enqueue_front_assets_now() {
		if ( $this->assets_enqueued ) {
			return;
		}
		$this->assets_enqueued = true;
		$ver = UA_HPNP_VERSION;
		wp_enqueue_style( 'ua-hpnp-front', plugins_url( 'assets/front.css', __FILE__ ), array(), $ver );
		wp_enqueue_script( 'ua-hpnp-front', plugins_url( 'assets/front.js', __FILE__ ), array(), $ver, true );
		wp_localize_script( 'ua-hpnp-front', 'UAHPNP', array(
			'ajax' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'ua_hpnp_front' ),
			'texts' => array(
				'select' => self::t( 'Please select a city and warehouse from the suggestions.' ),
				'selectCity' => self::t( 'Please select a city from the suggestions.' ),
				'selectStreet' => self::t( 'Please select a street from the suggestions.' ),
				'processing' => self::t( 'Processing...' ),
				'confirm' => self::t( 'Confirm order' ),
				'error' => self::t( 'Something went wrong. Please try again.' ),
				'networkError' => self::t( 'Network error. Please try again.' ),
				'loading' => self::t( 'Loading...' ),
				'warehousePlaceholder' => self::t( 'Type branch number or address...' ),
				'chooseCityFirst' => self::t( 'Choose a city first' ),
				'noWarehouses' => self::t( 'No branches found' ),
				'noCityWarehouses' => self::t( 'No branches in this settlement. Try a nearby city or courier delivery.' ),
				'noWarehousesForType' => self::t( 'No branches for the selected delivery type.' ),
				'noCitiesFound' => self::t( 'No settlements found for this query.' ),
			),
		) );
	}

	public function enqueue_assets() {
		if ( is_singular( 'hp_listing' ) ) {
			$this->enqueue_front_assets_now();
			return;
		}
		global $post;
		if ( $post instanceof WP_Post && (
			has_shortcode( (string) $post->post_content, 'ua_hpnp_seller_orders' ) ||
			has_shortcode( (string) $post->post_content, 'ua_hpnp_buyer_orders' ) ||
			has_shortcode( (string) $post->post_content, 'hps_account' )
		) ) {
			$this->enqueue_front_assets_now();
		}
	}

	private function can_order_listing( $listing_id ) {
		if ( ! $listing_id ) {
			return false;
		}
		$post = get_post( $listing_id );
		if ( ! $post || 'hp_listing' !== $post->post_type || 'publish' !== $post->post_status ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		return (int) $post->post_author !== get_current_user_id();
	}

	public function add_listing_button( $template ) {
		if ( ! function_exists( 'hivepress' ) || ! is_singular( 'hp_listing' ) ) {
			return $template;
		}
		$listing_id = get_queried_object_id();
		if ( ! $this->can_order_listing( $listing_id ) ) {
			return $template;
		}
		$has_actions = $this->template_has_block( $template, 'listing_actions_primary' );
		if ( $has_actions ) {
			$this->listing_button_rendered = true;
			return hivepress()->template->merge_blocks( $template, array(
				'listing_actions_primary' => array(
					'blocks' => array(
						'ua_hpnp_delivery_button' => array(
							'type' => 'content',
							'content' => '<button type="button" class="hp-button hp-button--primary button button-primary ua-hpnp-buy" data-ua-hpnp-open="1">' . '<span class="ua-hpnp-button-inner"><img class="ua-hpnp-logo" src="https://bookmarket.pp.ua/wp-content/uploads/2026/12/np-logo.png" alt="" aria-hidden="true"><span class="ua-hpnp-button-label">' . esc_html( self::t( 'Buy with delivery (Nova Poshta)' ) ) . '</span></span>' . '</button>',
							'_order' => 15,
						),
					),
				),
			) );
		}
		return $template;
	}

	private function template_has_block( $node, $target ) {
		if ( ! is_array( $node ) ) {
			return false;
		}
		if ( isset( $node['blocks'] ) && is_array( $node['blocks'] ) ) {
			if ( isset( $node['blocks'][ $target ] ) ) {
				return true;
			}
			foreach ( $node['blocks'] as $child ) {
				if ( $this->template_has_block( $child, $target ) ) {
					return true;
				}
			}
		}
		return false;
	}

	public function append_listing_button( $content ) {
		if ( is_admin() || $this->listing_button_rendered || ! is_singular( 'hp_listing' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$listing_id = get_queried_object_id();
		if ( ! $this->can_order_listing( $listing_id ) ) {
			return $content;
		}
		if ( false !== strpos( $content, 'data-ua-hpnp-open' ) ) {
			$this->listing_button_rendered = true;
			return $content;
		}
		$this->listing_button_rendered = true;
		$button = '<div class="ua-hpnp-listing-action" style="margin:16px 0"><button type="button" class="hp-button hp-button--primary button button-primary ua-hpnp-buy" data-ua-hpnp-open="1">' . '<span class="ua-hpnp-button-inner"><img class="ua-hpnp-logo" src="https://bookmarket.pp.ua/wp-content/uploads/2026/12/np-logo.png" alt="" aria-hidden="true"><span class="ua-hpnp-button-label">' . esc_html( self::t( 'Buy with delivery (Nova Poshta)' ) ) . '</span></span>' . '</button></div>';
		return $content . $button;
	}

	public function render_listing_button() {
		if ( $this->listing_button_rendered || is_admin() || ! is_singular( 'hp_listing' ) ) {
			return;
		}
		$listing_id = get_queried_object_id();
		if ( ! $this->can_order_listing( $listing_id ) ) {
			return;
		}
		$this->listing_button_rendered = true;
		echo '<button type="button" class="ua-hpnp-floating-order" style="display:none" data-ua-hpnp-open="1">' . '<span class="ua-hpnp-button-inner"><img class="ua-hpnp-logo" src="https://bookmarket.pp.ua/wp-content/uploads/2026/12/np-logo.png" alt="" aria-hidden="true"><span class="ua-hpnp-button-label">' . esc_html( self::t( 'Buy with delivery (Nova Poshta)' ) ) . '</span></span>' . '</button>';
	}

	public function render_modal() {
		if ( ! is_singular( 'hp_listing' ) ) {
			return;
		}
		$listing_id = get_queried_object_id();
		if ( ! $this->can_order_listing( $listing_id ) ) {
			return;
		}
		$this->enqueue_front_assets_now();
		$user = is_user_logged_in() ? wp_get_current_user() : null;
		$prefill_name = '';
		$prefill_email = '';
		$prefill_phone = '';
		if ( $user && $user->ID ) {
			$prefill_name = trim( $user->last_name . ' ' . $user->first_name );
			if ( '' === $prefill_name ) {
				$prefill_name = (string) $user->display_name;
			}
			$prefill_email = (string) $user->user_email;
			$prefill_phone = (string) get_user_meta( $user->ID, 'billing_phone', true );
		}
		?>
		<?php if ( ! $this->listing_button_rendered ) : $this->render_listing_button(); endif; ?>
		<div id="ua-hpnp-modal" class="ua-hpnp-modal" aria-hidden="true">
			<div class="ua-hpnp-window" role="dialog" aria-modal="true" aria-labelledby="ua-hpnp-title">
				<button type="button" class="ua-hpnp-close" data-ua-hpnp-close aria-label="Close">&times;</button>
				<h2 id="ua-hpnp-title"><?php echo esc_html( self::t( 'Order delivery' ) ); ?></h2>
				<p><?php echo esc_html( self::t( 'Product' ) ); ?>: <strong><?php echo esc_html( get_the_title( $listing_id ) ); ?></strong><br><?php echo esc_html( self::t( 'Payment terms are agreed directly between buyer and seller.' ) ); ?></p>
				<form id="ua-hpnp-form" novalidate>
					<input type="hidden" name="listing_id" value="<?php echo esc_attr( $listing_id ); ?>">
					<div class="ua-hpnp-field"><label><?php echo esc_html( self::t( 'Full name' ) ); ?> *<input name="customer_name" required maxlength="190" value="<?php echo esc_attr( $prefill_name ); ?>"></label></div>
					<div class="ua-hpnp-field"><label>Email *<input name="customer_email" type="email" required maxlength="190" value="<?php echo esc_attr( $prefill_email ); ?>" <?php echo $user ? 'readonly' : ''; ?>></label></div>
					<div class="ua-hpnp-field"><label><?php echo esc_html( self::t( 'Phone number' ) ); ?> *<input name="customer_phone" type="tel" required placeholder="+380671234567" value="<?php echo esc_attr( $prefill_phone ); ?>"></label></div>
					<div class="ua-hpnp-field">
						<label><?php echo esc_html( self::t( 'City / settlement' ) ); ?> *<input id="ua-hpnp-city" autocomplete="off" required placeholder="<?php echo esc_attr( self::t( 'Start typing a city name...' ) ); ?>"></label>
						<input type="hidden" name="city_ref" id="ua-hpnp-city-ref">
						<input type="hidden" name="settlement_ref" id="ua-hpnp-settlement-ref">
						<input type="hidden" name="city_name" id="ua-hpnp-city-name">
						<ul id="ua-hpnp-city-list" class="ua-hpnp-results"></ul>
						<span id="ua-hpnp-city-hint" class="ua-hpnp-hint"></span>
					</div>
					<div class="ua-hpnp-field">
						<label><?php echo esc_html( self::t( 'Delivery type' ) ); ?> *
							<select name="delivery_type" id="ua-hpnp-delivery-type">
								<option value="branch"><?php echo esc_html( self::t( 'Branch' ) ); ?></option>
								<?php if ( $this->site_is_pro() ) : ?>
									<option value="postomat"><?php echo esc_html( self::t( 'Parcel locker' ) ); ?></option>
									<option value="address"><?php echo esc_html( self::t( 'Courier address' ) ); ?></option>
								<?php endif; ?>
							</select>
						</label>
					</div>
					<div class="ua-hpnp-field" id="ua-hpnp-wh-wrap">
						<label><?php echo esc_html( self::t( 'Warehouse or parcel locker' ) ); ?> *<input id="ua-hpnp-wh" autocomplete="off" disabled placeholder="<?php echo esc_attr( self::t( 'Choose a city first' ) ); ?>"></label>
						<input type="hidden" name="warehouse_ref" id="ua-hpnp-wh-value">
						<ul id="ua-hpnp-wh-list" class="ua-hpnp-results"></ul>
						<span id="ua-hpnp-wh-hint" class="ua-hpnp-hint"></span>
					</div>
					<div id="ua-hpnp-address-wrap" style="display:none">
						<div class="ua-hpnp-field">
							<label><?php echo esc_html( self::t( 'Street' ) ); ?> *<input id="ua-hpnp-street" name="street_name" autocomplete="off" disabled placeholder="<?php echo esc_attr( self::t( 'Start typing a street name...' ) ); ?>"></label>
							<input type="hidden" name="street_ref" id="ua-hpnp-street-ref">
							<ul id="ua-hpnp-street-list" class="ua-hpnp-results"></ul>
						</div>
						<div class="ua-hpnp-field"><label><?php echo esc_html( self::t( 'Building number' ) ); ?> *<input id="ua-hpnp-building" name="building" maxlength="30" disabled></label></div>
						<div class="ua-hpnp-field"><label><?php echo esc_html( self::t( 'Apartment (optional)' ) ); ?><input name="apartment" maxlength="30"></label></div>
					</div>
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
			wp_send_json_error( array( 'code' => 'bad_nonce', 'message' => self::t( 'Security check failed. Refresh the page.' ) ), 403 );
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
		$len = function_exists( 'mb_strlen' ) ? mb_strlen( $query ) : strlen( $query );
		if ( $len < 2 ) {
			wp_send_json_success( array() );
		}
		$cache_key = 'ua_hpnp_city_' . md5( mb_strtolower( $query, 'UTF-8' ) );
		$cached = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			wp_send_json_success( $cached );
		}
		$data = $this->np_request( 'Address', 'searchSettlements', array( 'CityName' => $query, 'Limit' => 20, 'Page' => 1 ) );
		if ( is_wp_error( $data ) ) {
			wp_send_json_error( $data->get_error_message(), 502 );
		}
		$results = array();
		foreach ( $data as $group ) {
			if ( ! empty( $group['Addresses'] ) && is_array( $group['Addresses'] ) ) {
				foreach ( $group['Addresses'] as $addr ) {
					$results[] = array(
						'Present' => sanitize_text_field( $addr['Present'] ?? '' ),
						'MainDescription' => sanitize_text_field( $addr['MainDescription'] ?? '' ),
						'DeliveryCity' => sanitize_text_field( $addr['DeliveryCity'] ?? '' ),
						'Ref' => sanitize_text_field( $addr['Ref'] ?? '' ),
						'Warehouses' => absint( $addr['Warehouses'] ?? 0 ),
					);
				}
			}
		}
		// Prefer cities that actually have Nova Poshta delivery points.
		usort( $results, function( $a, $b ) {
			$a_has = ! empty( $a['DeliveryCity'] ) ? 0 : 1;
			$b_has = ! empty( $b['DeliveryCity'] ) ? 0 : 1;
			if ( $a_has !== $b_has ) {
				return $a_has - $b_has;
			}
			return $b['Warehouses'] <=> $a['Warehouses'];
		} );
		$results = array_slice( $results, 0, 20 );
		set_transient( $cache_key, $results, 10 * MINUTE_IN_SECONDS );
		wp_send_json_success( $results );
	}

	public function ajax_streets() {
		$this->verify_ajax( false, false );
		$settlement_ref = isset( $_POST['settlement_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['settlement_ref'] ) ) : ( isset( $_POST['city_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['city_ref'] ) ) : '' );
		$query = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
		$clean_query = $this->clean_street_query( $query );
		$len = function_exists( 'mb_strlen' ) ? mb_strlen( $clean_query ) : strlen( $clean_query );
		if ( ! preg_match( '/^[a-f0-9-]{20,}$/i', $settlement_ref ) || $len < 2 ) {
			wp_send_json_success( array() );
		}
		$data = $this->np_request( 'Address', 'searchSettlementStreets', array( 'StreetName' => $clean_query, 'SettlementRef' => $settlement_ref, 'Limit' => 20, 'Page' => 1 ) );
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

	private function clean_street_query( $query ) {
		$q = trim( (string) $query );
		$q = preg_replace( '/^(?:вул\.?|вулиця|просп\.?|проспект|пров\.?|провулок|бульв\.?|бульвар|б-р|пл\.?|площа|наб\.?|набережна|ш\.?|шосе)\s+/iu', '', $q );
		return trim( (string) $q );
	}

	private function get_city_warehouses( $city_ref ) {
		$cache_key = 'ua_hpnp_wh_v2_' . md5( $city_ref );
		$cached = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$compact = array();
		$page = 1;
		$limit = 500;
		$max_pages = 12;
		do {
			$data = $this->np_request( 'Address', 'getWarehouses', array(
				'CityRef' => $city_ref,
				'Page' => $page,
				'Limit' => $limit,
			) );
			if ( is_wp_error( $data ) ) {
				if ( 1 === $page ) {
					return $data;
				}
				break;
			}
			$count = count( $data );
			foreach ( $data as $item ) {
				if ( empty( $item['Ref'] ) ) {
					continue;
				}
				$compact[] = array(
					'Ref' => sanitize_text_field( $item['Ref'] ),
					'Number' => sanitize_text_field( $item['Number'] ?? '' ),
					'Description' => sanitize_text_field( $item['Description'] ?? '' ),
					'ShortAddress' => sanitize_text_field( $item['ShortAddress'] ?? '' ),
					'CategoryOfWarehouse' => sanitize_text_field( $item['CategoryOfWarehouse'] ?? '' ),
				);
			}
			$page++;
		} while ( $count >= $limit && $page <= $max_pages );

		set_transient( $cache_key, $compact, 12 * HOUR_IN_SECONDS );
		return $compact;
	}

	public function ajax_warehouses() {
		$this->verify_ajax( false, false );
		$city_ref = isset( $_POST['city_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['city_ref'] ) ) : '';
		if ( ! preg_match( '/^[a-f0-9-]{20,}$/i', $city_ref ) ) {
			wp_send_json_error( self::t( 'Invalid city reference.' ), 400 );
		}
		$data = $this->get_city_warehouses( $city_ref );
		if ( is_wp_error( $data ) ) {
			wp_send_json_error( $data->get_error_message(), 502 );
		}
		wp_send_json_success( $data );
	}

	private function normalize_phone( $raw ) {
		$digits = preg_replace( '/\D/', '', (string) $raw );
		if ( 10 === strlen( $digits ) && '0' === substr( $digits, 0, 1 ) ) {
			$digits = '38' . $digits;
		} elseif ( 11 === strlen( $digits ) && '80' === substr( $digits, 0, 2 ) ) {
			$digits = '3' . $digits;
		} elseif ( 9 === strlen( $digits ) && '0' !== substr( $digits, 0, 1 ) ) {
			$digits = '380' . $digits;
		}
		return $digits;
	}

	public function ajax_submit() {
		$this->verify_ajax( false, true );
		$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
		$name = isset( $_POST['customer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_name'] ) ) : '';
		$current_user = is_user_logged_in() ? wp_get_current_user() : null;
		$email = $current_user && is_email( $current_user->user_email )
			? $current_user->user_email
			: ( isset( $_POST['customer_email'] ) ? sanitize_email( wp_unslash( $_POST['customer_email'] ) ) : '' );
		$phone_raw = isset( $_POST['customer_phone'] ) ? wp_unslash( $_POST['customer_phone'] ) : '';
		$phone = $this->normalize_phone( $phone_raw );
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

		if ( '' === $name ) {
			wp_send_json_error( self::t( 'Please enter your full name.' ), 400 );
		}
		if ( ! is_email( $email ) ) {
			wp_send_json_error( self::t( 'Please enter a valid email address.' ), 400 );
		}
		if ( ! preg_match( '/^380[0-9]{9}$/', $phone ) ) {
			wp_send_json_error( self::t( 'Please enter a valid Ukrainian phone number (for example +380671234567).' ), 400 );
		}
		if ( ! $listing_id || ! in_array( $delivery_type, array( 'branch', 'postomat', 'address' ), true ) || '' === $city ) {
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
			$existing = get_user_by( 'email', $email );
			if ( $existing ) {
				$buyer_id = (int) $existing->ID;
			} else {
				$base_login = sanitize_user( current( explode( '@', $email ) ), true );
				if ( '' === $base_login ) {
					$base_login = 'buyer';
				}
				$login = $base_login;
				$suffix = 1;
				while ( username_exists( $login ) ) {
					$login = $base_login . $suffix;
					$suffix++;
				}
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
				update_user_meta( $buyer_id, 'billing_phone', '+' . $phone );
				if ( function_exists( 'wp_new_user_notification' ) ) {
					wp_new_user_notification( $buyer_id, null, 'user' );
				}
			}
		} elseif ( '' === (string) get_user_meta( $buyer_id, 'billing_phone', true ) ) {
			update_user_meta( $buyer_id, 'billing_phone', '+' . $phone );
		}

		$warehouse_name = '';
		$street_name = '';
		if ( 'address' === $delivery_type ) {
			if ( ! $this->site_is_pro() ) {
				wp_send_json_error( self::t( 'PRO required for this delivery type.' ), 403 );
			}
			if ( ! $settlement_ref || ! $street_ref || '' === $street_query || '' === $building ) {
				wp_send_json_error( self::t( 'Please fill in all required fields.' ), 400 );
			}
			$street_name = $this->find_street_name( $settlement_ref, $street_ref, $street_query );
			if ( '' === $street_name ) {
				wp_send_json_error( self::t( 'The selected street could not be verified. Please select it again.' ), 400 );
			}
		} else {
			if ( 'postomat' === $delivery_type && ! $this->site_is_pro() ) {
				wp_send_json_error( self::t( 'PRO required for this delivery type.' ), 403 );
			}
			if ( ! $city_ref || ! $warehouse_ref ) {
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

		$formatted_phone = '+' . $phone;
		$meta = array(
			'_ua_hpnp_listing_id' => $listing_id,
			'_ua_hpnp_buyer_id' => $buyer_id,
			'_ua_hpnp_customer_email' => $email,
			'_ua_hpnp_order_status' => 'new',
			'_ua_hpnp_seller_id' => $seller_id,
			'_ua_hpnp_customer_name' => $name,
			'_ua_hpnp_customer_phone' => $formatted_phone,
			'_ua_hpnp_city_ref' => $city_ref,
			'_ua_hpnp_settlement_ref' => $settlement_ref,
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

		$price = get_post_meta( $listing_id, 'hp_price', true );
		$text = self::t( 'New delivery request' ) . " #" . $order_id . "\n\n";
		$text .= self::t( 'Listing:' ) . ' ' . $listing->post_title . "\n";
		if ( '' !== (string) $price ) {
			$text .= 'Ціна: ' . $price . "\n";
		}
		$text .= self::t( 'Buyer:' ) . ' ' . $name . "\n" . self::t( 'Phone:' ) . ' ' . $formatted_phone . "\n";
		$text .= 'Email: ' . $email . "\n";
		$text .= self::t( 'City:' ) . ' ' . $city . "\n";
		if ( 'address' === $delivery_type ) {
			$text .= self::t( 'Courier delivery:' ) . ' ' . $street_name . ', ' . self::t( 'building' ) . ' ' . $building . ( $apartment ? ', ' . self::t( 'apartment' ) . ' ' . $apartment : '' ) . "\n";
		} else {
			$text .= ( 'postomat' === $delivery_type ? self::t( 'Parcel locker:' ) : self::t( 'Branch:' ) ) . ' ' . $warehouse_name . "\n";
		}
		if ( $note ) {
			$text .= self::t( 'Comment:' ) . ' ' . $note . "\n";
		}

		if ( $buyer_id !== $seller_id ) {
			$this->send_hivepress_message( $buyer_id, $seller_id, $listing_id, $text );
		}

		$seller = get_userdata( $seller_id );
		if ( $seller && is_email( $seller->user_email ) ) {
			$seller_page = $this->get_cabinet_page( 'seller' );
			$seller_cabinet = $seller_page ? get_permalink( $seller_page ) : home_url( '/seller-orders/' );
			$seller_message = $text
				. "\n" . self::t( 'Listing URL:' ) . ' ' . get_permalink( $listing_id )
				. "\n\nПісля відправки посилки у відділенні Нової пошти додайте номер ТТН у кабінеті продавця:\n"
				. $seller_cabinet;
			wp_mail(
				$seller->user_email,
				self::t( 'New Nova Poshta delivery order:' ) . ' ' . $listing->post_title,
				$seller_message,
				array( 'Reply-To: ' . $name . ' <' . $email . '>' )
			);
		}

		$buyer_page = $this->get_cabinet_page( 'buyer' );
		$buyer_cabinet = $buyer_page ? get_permalink( $buyer_page ) : home_url( '/my-orders/' );
		wp_mail(
			$email,
			self::t( 'Your order has been sent to the seller' ) . ' #' . $order_id,
			$text . "\n\n" . self::t( 'The seller will contact you when the parcel is ready.' ) . "\nМої замовлення: " . $buyer_cabinet
		);

		wp_send_json_success( self::t( 'Order placed. The seller has received the details.' ) );
	}

	private function login_prompt_html( $msg ) {
		return '<div class="ua-hpnp-card"><p>' . esc_html( $msg ) . '</p>' . wp_login_form( array( 'echo' => false ) ) . '</div>';
	}

	public function render_buyer_orders() {
		$this->enqueue_front_assets_now();
		if ( ! is_user_logged_in() ) {
			return $this->login_prompt_html( self::t( 'Log in to view your orders.' ) );
		}
		$user = wp_get_current_user();
		$orders = get_posts( array(
			'post_type' => 'ua_hpnp_order',
			'post_status' => 'publish',
			'posts_per_page' => 100,
			'orderby' => 'date',
			'order' => 'DESC',
			'meta_query' => array(
				'relation' => 'OR',
				array( 'key' => '_ua_hpnp_buyer_id', 'value' => get_current_user_id(), 'compare' => '=' ),
				array( 'key' => '_ua_hpnp_customer_email', 'value' => $user->user_email, 'compare' => '=' ),
			),
		) );
		$nonce = wp_create_nonce( 'ua_hpnp_front' );
		ob_start();
		echo '<section class="ua-hpnp-account"><h2>' . esc_html( self::t( 'Мої замовлення' ) ) . '</h2>';
		if ( ! $orders ) {
			echo '<p>' . esc_html( self::t( 'Поки що нових замовлень немає.' ) ) . '</p></section>';
			return ob_get_clean();
		}
		echo '<div class="ua-hpnp-scroll"><table class="ua-hpnp-table"><thead><tr><th>#</th><th>' . esc_html( self::t( 'Товар' ) ) . '</th><th>' . esc_html( self::t( 'Продавець' ) ) . '</th><th>' . esc_html( self::t( 'Доставка' ) ) . '</th><th>ТТН / Статус НП</th></tr></thead><tbody>';
		foreach ( $orders as $order ) {
			$id = (int) $order->ID;
			$listing_id = absint( get_post_meta( $id, '_ua_hpnp_listing_id', true ) );
			$seller = get_userdata( absint( get_post_meta( $id, '_ua_hpnp_seller_id', true ) ) );
			$city = get_post_meta( $id, '_ua_hpnp_city_name', true );
			$warehouse = get_post_meta( $id, '_ua_hpnp_warehouse_name', true );
			$ttn = get_post_meta( $id, '_ua_hpnp_ttn', true );
			$status = $this->human_status( get_post_meta( $id, '_ua_hpnp_tracking_status', true ) ?: get_post_meta( $id, '_ua_hpnp_order_status', true ) );
			$delivery = $city . ( $warehouse ? ', ' . $warehouse : ', ' . get_post_meta( $id, '_ua_hpnp_street_name', true ) . ' ' . get_post_meta( $id, '_ua_hpnp_building', true ) );
			$listing_title = $listing_id ? get_the_title( $listing_id ) : ( '#' . $id );
			$listing_link = $listing_id ? get_permalink( $listing_id ) : '';
			echo '<tr>';
			echo '<td>#' . $id . '<br><span class="ua-hpnp-muted">' . esc_html( get_the_date( 'd.m.Y', $order ) ) . '</span></td>';
			echo '<td>' . ( $listing_link ? '<a href="' . esc_url( $listing_link ) . '">' . esc_html( $listing_title ) . '</a>' : esc_html( $listing_title ) ) . '</td>';
			echo '<td>' . esc_html( $seller ? $seller->display_name : '—' ) . '</td>';
			echo '<td>' . esc_html( $delivery ) . '</td>';
			echo '<td>';
			if ( $ttn ) {
				echo '<strong>' . esc_html( $ttn ) . '</strong><br>';
				echo '<span class="ua-hpnp-status" id="ua-hpnp-status-' . esc_attr( $id ) . '">' . esc_html( $status ) . '</span><br>';
				echo '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px">';
				echo '<a class="ua-hpnp-btn ua-hpnp-btn--secondary" target="_blank" rel="noopener" href="https://novaposhta.ua/tracking/?cargo_number=' . rawurlencode( $ttn ) . '">' . esc_html( self::t( 'Відстежити' ) ) . '</a>';
				echo '<button type="button" class="ua-hpnp-btn ua-hpnp-btn--secondary" data-ua-hpnp-refresh="' . esc_attr( $id ) . '" data-nonce="' . esc_attr( $nonce ) . '">' . esc_html( self::t( 'Оновити статус' ) ) . '</button>';
				echo '</div>';
			} else {
				echo '<span class="ua-hpnp-status">' . esc_html( $status ) . '</span>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div></section>';
		return ob_get_clean();
	}

	public function schedule_tracking_sync() {
		if ( ! wp_next_scheduled( 'ua_hpnp_sync_tracking' ) ) {
			wp_schedule_event( time() + 900, 'hourly', 'ua_hpnp_sync_tracking' );
		}
	}

	public function save_tracking() {
		if ( ! is_user_logged_in() ) {
			auth_redirect();
		}
		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		check_admin_referer( 'ua_hpnp_tracking_' . $order_id );
		$order = get_post( $order_id );
		if ( ! $order || 'ua_hpnp_order' !== $order->post_type ) {
			wp_die( esc_html( self::t( 'Order not found.' ) ) );
		}
		$seller_id = absint( get_post_meta( $order_id, '_ua_hpnp_seller_id', true ) );
		if ( get_current_user_id() !== $seller_id && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( self::t( 'You cannot manage this order.' ) ) );
		}
		$ttn = isset( $_POST['ttn'] ) ? preg_replace( '/[^0-9]/', '', wp_unslash( $_POST['ttn'] ) ) : '';
		if ( ! preg_match( '/^(20|59)[0-9]{12}$/', $ttn ) ) {
			wp_safe_redirect( add_query_arg( 'hps_np_error', 'ttn', wp_get_referer() ?: home_url( '/' ) ) );
			exit;
		}
		$old_ttn = (string) get_post_meta( $order_id, '_ua_hpnp_ttn', true );
		update_post_meta( $order_id, '_ua_hpnp_ttn', $ttn );
		update_post_meta( $order_id, '_ua_hpnp_order_status', 'shipped' );
		$buyer_email = sanitize_email( get_post_meta( $order_id, '_ua_hpnp_customer_email', true ) );
		if ( $buyer_email && is_email( $buyer_email ) && $old_ttn !== $ttn ) {
			wp_mail(
				$buyer_email,
				self::t( 'Your parcel has been shipped' ) . ' — ' . $ttn,
				self::t( 'The seller has shipped your order. Nova Poshta tracking number:' ) . ' ' . $ttn . "\n" . 'https://novaposhta.ua/tracking/?cargo_number=' . rawurlencode( $ttn )
			);
		}
		$this->sync_single_order_tracking( $order_id );
		wp_safe_redirect( remove_query_arg( 'hps_np_error', wp_get_referer() ?: home_url( '/' ) ) );
		exit;
	}

	public function ajax_refresh_tracking() {
		$this->verify_ajax( true, true );
		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		$order = get_post( $order_id );
		if ( ! $order || 'ua_hpnp_order' !== $order->post_type ) {
			wp_send_json_error( self::t( 'Order not found.' ), 404 );
		}
		$uid = get_current_user_id();
		$seller_id = absint( get_post_meta( $order_id, '_ua_hpnp_seller_id', true ) );
		$buyer_id = absint( get_post_meta( $order_id, '_ua_hpnp_buyer_id', true ) );
		if ( $uid !== $seller_id && $uid !== $buyer_id && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( self::t( 'You cannot manage this order.' ), 403 );
		}
		$res = $this->sync_single_order_tracking( $order_id );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( $res->get_error_message(), 502 );
		}
		wp_send_json_success( array( 'status' => $this->human_status( $res ) ) );
	}

	public function render_seller_orders() {
		$this->enqueue_front_assets_now();
		if ( ! is_user_logged_in() ) {
			return $this->login_prompt_html( self::t( 'Log in to view your orders.' ) );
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
		$nonce = wp_create_nonce( 'ua_hpnp_front' );
		ob_start();
		echo '<section class="ua-hpnp-orders"><h3>' . esc_html( self::t( 'Замовлення Новою поштою' ) ) . '</h3>';
		if ( isset( $_GET['hps_np_error'] ) && 'ttn' === $_GET['hps_np_error'] ) {
			echo '<div class="ua-hpnp-message is-error">' . esc_html( self::t( 'Некоректний номер ТТН. Номер має складатися з 14 цифр і починатися з 20 або 59.' ) ) . '</div>';
		}
		if ( empty( $orders ) ) {
			echo '<p>' . esc_html( self::t( 'Поки що нових замовлень немає.' ) ) . '</p>';
		} else {
			echo '<div class="ua-hpnp-scroll"><table class="ua-hpnp-table"><thead><tr><th>#</th><th>' . esc_html( self::t( 'Товар' ) ) . '</th><th>' . esc_html( self::t( 'Покупець' ) ) . '</th><th>' . esc_html( self::t( 'Доставка' ) ) . '</th><th>' . esc_html( self::t( 'Статус' ) ) . '</th><th>ТТН</th></tr></thead><tbody>';
			foreach ( $orders as $order ) {
				$id = (int) $order->ID;
				$listing_id = absint( get_post_meta( $id, '_ua_hpnp_listing_id', true ) );
				$name = get_post_meta( $id, '_ua_hpnp_customer_name', true );
				$email = get_post_meta( $id, '_ua_hpnp_customer_email', true );
				$phone = get_post_meta( $id, '_ua_hpnp_customer_phone', true );
				$city = get_post_meta( $id, '_ua_hpnp_city_name', true );
				$warehouse = get_post_meta( $id, '_ua_hpnp_warehouse_name', true );
				$note = get_post_meta( $id, '_ua_hpnp_customer_note', true );
				$ttn = get_post_meta( $id, '_ua_hpnp_ttn', true );
				$status = $this->human_status( get_post_meta( $id, '_ua_hpnp_tracking_status', true ) ?: get_post_meta( $id, '_ua_hpnp_order_status', true ) );
				$delivery = $city . ( $warehouse ? ', ' . $warehouse : ', ' . get_post_meta( $id, '_ua_hpnp_street_name', true ) . ' ' . get_post_meta( $id, '_ua_hpnp_building', true ) );
				$listing_title = $listing_id ? get_the_title( $listing_id ) : ( '#' . $id );
				$listing_link = $listing_id ? get_permalink( $listing_id ) : '';
				echo '<tr>';
				echo '<td>#' . $id . '<br><span class="ua-hpnp-muted">' . esc_html( get_the_date( 'd.m.Y', $order ) ) . '</span></td>';
				echo '<td>' . ( $listing_link ? '<a href="' . esc_url( $listing_link ) . '">' . esc_html( $listing_title ) . '</a>' : esc_html( $listing_title ) ) . '</td>';
				echo '<td>' . esc_html( $name ) . '<br><a href="tel:' . esc_attr( $phone ) . '">' . esc_html( $phone ) . '</a><br>' . esc_html( $email ) . ( $note ? '<br><small class="ua-hpnp-muted">' . esc_html( $note ) . '</small>' : '' ) . '</td>';
				echo '<td>' . esc_html( $delivery ) . '</td>';
				echo '<td><span class="ua-hpnp-status" id="ua-hpnp-status-' . esc_attr( $id ) . '">' . esc_html( $status ) . '</span></td>';
				echo '<td>';
				echo '<form class="ua-hpnp-ttn-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
				echo '<input type="hidden" name="action" value="ua_hpnp_save_tracking"><input type="hidden" name="order_id" value="' . esc_attr( $id ) . '">';
				wp_nonce_field( 'ua_hpnp_tracking_' . $id );
				echo '<input name="ttn" inputmode="numeric" pattern="(20|59)[0-9]{12}" value="' . esc_attr( $ttn ) . '" placeholder="' . esc_attr( self::t( 'Введіть номер ТТН' ) ) . '" required>';
				echo '<button type="submit" class="ua-hpnp-btn">' . esc_html( $ttn ? self::t( 'Оновити ТТН' ) : self::t( 'Зберегти ТТН' ) ) . '</button>';
				echo '</form>';
				if ( $ttn ) {
					echo '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px">';
					echo '<a class="ua-hpnp-btn ua-hpnp-btn--secondary" target="_blank" rel="noopener" href="https://novaposhta.ua/tracking/?cargo_number=' . rawurlencode( $ttn ) . '">' . esc_html( self::t( 'Відстежити' ) ) . '</a>';
					echo '<button type="button" class="ua-hpnp-btn ua-hpnp-btn--secondary" data-ua-hpnp-refresh="' . esc_attr( $id ) . '" data-nonce="' . esc_attr( $nonce ) . '">' . esc_html( self::t( 'Оновити статус' ) ) . '</button>';
					echo '</div>';
				}
				echo '</td></tr>';
			}
			echo '</tbody></table></div>';
		}
		echo '<p class="ua-hpnp-muted">' . esc_html( self::t( 'Після створення ТТН у кабінеті Нової пошти додайте її номер до замовлення. Статуси перевіряються автоматично приблизно раз на годину.' ) ) . '</p></section>';
		return ob_get_clean();
	}

	private function sync_single_order_tracking( $order_id ) {
		$ttn = (string) get_post_meta( $order_id, '_ua_hpnp_ttn', true );
		$phone = $this->normalize_phone( get_post_meta( $order_id, '_ua_hpnp_customer_phone', true ) );
		if ( '' === $ttn || '' === $phone ) {
			return new WP_Error( 'ua_hpnp_no_ttn', self::t( 'ТТН або телефон не вказано.' ) );
		}
		$data = $this->np_request( 'TrackingDocument', 'getStatusDocuments', array(
			'Documents' => array( array( 'DocumentNumber' => $ttn, 'Phone' => $phone ) ),
		) );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( empty( $data[0] ) || empty( $data[0]['Status'] ) ) {
			return get_post_meta( $order_id, '_ua_hpnp_tracking_status', true ) ?: 'shipped';
		}
		$item = $data[0];
		$new_status = sanitize_text_field( $item['Status'] );
		$old_status = (string) get_post_meta( $order_id, '_ua_hpnp_tracking_status', true );
		update_post_meta( $order_id, '_ua_hpnp_tracking_status', $new_status );
		update_post_meta( $order_id, '_ua_hpnp_tracking_date', sanitize_text_field( $item['DateCreated'] ?? '' ) );
		if ( $new_status !== $old_status ) {
			$message = self::t( 'Your parcel status:' ) . ' ' . $new_status . "\n" . self::t( 'Tracking number:' ) . ' ' . $ttn;
			$buyer_email = sanitize_email( get_post_meta( $order_id, '_ua_hpnp_customer_email', true ) );
			if ( $buyer_email && is_email( $buyer_email ) ) {
				wp_mail( $buyer_email, self::t( 'Nova Poshta delivery status updated' ), $message );
			}
			$seller_id = absint( get_post_meta( $order_id, '_ua_hpnp_seller_id', true ) );
			$seller = $seller_id ? get_userdata( $seller_id ) : false;
			if ( $seller && is_email( $seller->user_email ) ) {
				wp_mail( $seller->user_email, self::t( 'Nova Poshta delivery status updated' ), $message );
			}
		}
		return $new_status;
	}

	public function sync_tracking_statuses() {
		$orders = get_posts( array(
			'post_type' => 'ua_hpnp_order',
			'post_status' => 'publish',
			'posts_per_page' => 100,
			'meta_query' => array( array( 'key' => '_ua_hpnp_ttn', 'compare' => 'EXISTS' ) ),
		) );
		foreach ( $orders as $order ) {
			$this->sync_single_order_tracking( $order->ID );
		}
	}

	private function find_street_name( $settlement_ref, $street_ref, $street_query ) {
		$clean = $this->clean_street_query( $street_query );
		$data = $this->np_request( 'Address', 'searchSettlementStreets', array(
			'StreetName' => $clean ?: $street_query,
			'SettlementRef' => $settlement_ref,
			'Limit' => 50,
			'Page' => 1,
		) );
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
		$data = $this->get_city_warehouses( $city_ref );
		if ( is_wp_error( $data ) || ! is_array( $data ) ) {
			return '';
		}
		foreach ( $data as $warehouse ) {
			if ( isset( $warehouse['Ref'] ) && hash_equals( (string) $warehouse['Ref'], (string) $warehouse_ref ) ) {
				$cat_raw = (string) ( $warehouse['CategoryOfWarehouse'] ?? '' );
				$desc_raw = (string) ( $warehouse['Description'] ?? '' );
				$category = function_exists( 'mb_strtolower' ) ? mb_strtolower( $cat_raw, 'UTF-8' ) : strtolower( $cat_raw );
				$desc_low = function_exists( 'mb_strtolower' ) ? mb_strtolower( $desc_raw, 'UTF-8' ) : strtolower( $desc_raw );
				$is_postomat = false !== strpos( $category, 'postomat' ) || false !== strpos( $category, 'поштомат' ) || false !== strpos( $desc_low, 'поштомат' );
				if ( ( 'postomat' === $delivery_type ) !== $is_postomat ) {
					return '';
				}
				return sanitize_text_field( $desc_raw );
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

	public function maybe_create_pages() {
		if ( get_option( 'ua_hpnp_pages_version' ) !== UA_HPNP_VERSION ) {
			self::create_account_pages();
		}
	}

	public static function create_account_pages() {
		$pages = array(
			'seller-orders' => array( '[ua_hpnp_seller_orders]', 'Кабінет продавця (замовлення НП)', 'Seller orders' ),
			'my-orders' => array( '[ua_hpnp_buyer_orders]', 'Мої замовлення', 'My orders' ),
		);
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$is_uk = 0 === strpos( strtolower( (string) $locale ), 'uk' );
		foreach ( $pages as $slug => $data ) {
			$page = get_page_by_path( $slug, OBJECT, 'page' );
			if ( ! $page ) {
				$title = $is_uk ? $data[1] : $data[2];
				$pid = wp_insert_post( array(
					'post_type' => 'page',
					'post_status' => 'publish',
					'post_name' => $slug,
					'post_title' => $title,
					'post_content' => $data[0],
				) );
				if ( $pid && ! is_wp_error( $pid ) ) {
					if ( 'seller-orders' === $slug && ! get_option( 'ua_hpnp_seller_page_id' ) ) {
						update_option( 'ua_hpnp_seller_page_id', (int) $pid, false );
					}
					if ( 'my-orders' === $slug && ! get_option( 'ua_hpnp_buyer_page_id' ) ) {
						update_option( 'ua_hpnp_buyer_page_id', (int) $pid, false );
					}
				}
			} elseif ( false === strpos( $page->post_content, $data[0] ) ) {
				wp_update_post( array(
					'ID' => $page->ID,
					'post_content' => trim( $page->post_content . "\n\n" . $data[0] ),
				) );
			}
		}
		update_option( 'ua_hpnp_pages_version', UA_HPNP_VERSION, false );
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
register_activation_hook( __FILE__, array( 'UA_HP_Nova_Poshta', 'create_account_pages' ) );
UA_HPNP_GitHub_Updater::init();
