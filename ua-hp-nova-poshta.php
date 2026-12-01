<?php
/**
 * Plugin Name: HivePress Nova Poshta COD Delivery
 * Description: Додає кнопку оформлення доставки з післяплатою (Нова Пошта) на сторінку оголошення HivePress та дублює замовлення в HivePress Messages.
 * Version: 1.1.0
 * Author: Custom Dev
 * Text Domain: hp-np-delivery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HP_Nova_Poshta_Delivery {

	public function __construct() {
		// 1. Реєстрація типу запису для замовлень
		add_action( 'init', [ $this, 'register_order_cpt' ] );

		// 2. Сторінка налаштувань API ключа в адмінці
		add_action( 'admin_menu', [ $this, 'add_admin_settings_page' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );

		// 3. Додавання кнопки та модального вікна на сторінку оголошення HivePress
		add_filter( 'hivepress/v1/templates/listing_view_page', [ $this, 'add_delivery_button_to_template' ] );
		add_action( 'wp_footer', [ $this, 'render_delivery_modal' ] );

		// 4. AJAX обробники
		add_action( 'wp_ajax_hp_np_search_cities', [ $this, 'ajax_search_cities' ] );
		add_action( 'wp_ajax_nopriv_hp_np_search_cities', [ $this, 'ajax_search_cities' ] );

		add_action( 'wp_ajax_hp_np_get_warehouses', [ $this, 'ajax_get_warehouses' ] );
		add_action( 'wp_ajax_nopriv_hp_np_get_warehouses', [ $this, 'ajax_get_warehouses' ] );

		add_action( 'wp_ajax_hp_np_submit_order', [ $this, 'ajax_submit_order' ] );
		add_action( 'wp_ajax_nopriv_hp_np_submit_order', [ $this, 'ajax_submit_order' ] );

		// 5. Метабокс в адмінці
		add_action( 'add_meta_boxes', [ $this, 'add_order_meta_boxes' ] );
	}

	/**
	 * 1. Реєстрація закритого типу запису для замовлень
	 */
	public function register_order_cpt() {
		register_post_type( 'hp_np_order', [
			'labels'          => [
				'name'          => 'Замовлення НП',
				'singular_name' => 'Замовлення НП',
				'menu_name'     => 'Замовлення НП',
			],
			'public'          => false,
			'show_ui'         => true,
			'show_in_rest'    => false,
			'capability_type' => 'post',
			'supports'        => [ 'title' ],
			'menu_icon'       => 'dashicons-car',
		] );
	}

	/**
	 * 2. Налаштування API ключа Нової Пошти
	 */
	public function add_admin_settings_page() {
		add_options_page(
			'Доставка Нова Пошта (HivePress)',
			'Доставка НП (HivePress)',
			'manage_options',
			'hp-np-settings',
			[ $this, 'render_settings_page' ]
		);
	}

	public function register_settings() {
		register_setting( 'hp_np_options_group', 'hp_np_api_key', 'sanitize_text_field' );
	}

	public function render_settings_page() {
		?>
		<div class="wrap">
			<h1>Налаштування доставки Новою Поштою для HivePress</h1>
			<p>Для коректної роботи сповіщень у чат HivePress Messages, оформлення замовлення доступне лише авторизованим користувачам.</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'hp_np_options_group' ); ?>
				<table class="form-table">
					<tr>
						<th scope="row">API Ключ Нової Пошти</th>
						<td>
							<input type="text" name="hp_np_api_key" value="<?php echo esc_attr( get_option( 'hp_np_api_key' ) ); ?>" class="regular-text" />
							<p class="description">Отримайте безкоштовний ключ в особистому кабінеті Нової Пошти (Налаштування -> Безпека -> Створити ключ).</p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * 3. Додавання кнопки на сторінку оголошення HivePress
	 */
	public function add_delivery_button_to_template( $template ) {
		if ( ! function_exists( 'hivepress' ) ) {
			return $template;
		}

		// Не показуємо кнопку автору власного оголошення
		if ( is_singular( 'hp_listing' ) && get_current_user_id() === (int) get_post_field( 'post_author', get_the_ID() ) ) {
			return $template;
		}

		$template = hivepress()->template->merge_blocks(
			$template,
			[
				'listing_actions_primary' => [
					'blocks' => [
						'hp_np_delivery_button' => [
							'type'    => 'content',
							'content' => '<button type="button" class="hp-button hp-button--primary button button-primary alt" style="width:100%; margin-top:10px; background-color:#e52e2e; border-color:#e52e2e;" data-component="modal" data-target="#hp_np_delivery_modal">Купити з доставкою (НП)</button>',
							'_order'  => 15,
						],
					],
				],
			]
		);

		return $template;
	}

	/**
	 * Модальне вікно + JavaScript
	 */
	public function render_delivery_modal() {
		if ( ! is_singular( 'hp_listing' ) ) {
			return;
		}

		$listing_id    = get_the_ID();
		$listing_title = get_the_title( $listing_id );
		$current_user  = wp_get_current_user();
		?>
		<div id="hp_np_delivery_modal" class="hp-modal" data-component="modal">
			<div class="hp-modal__window" style="max-width: 500px; padding: 25px;">
				<h3 style="margin-top:0;">Оформлення доставки (Нова Пошта)</h3>
				<p style="font-size: 14px; color: #666;">Товар: <strong><?php echo esc_html( $listing_title ); ?></strong><br>Оплата: <strong>Накладений платіж (при отриманні)</strong></p>

				<?php if ( ! is_user_logged_in() ) : ?>
					<div class="hp-form__messages hp-form__messages--error" style="display:block; margin-bottom:15px;">
						Щоб оформити доставку та отримати сповіщення від продавця у чаті, будь ласка, <a href="#user_login_modal" data-component="modal">увійдіть або зареєструйтесь</a>.
					</div>
				<?php else : ?>
					<form id="hp-np-order-form" class="hp-form">
						<input type="hidden" name="listing_id" value="<?php echo esc_attr( $listing_id ); ?>">
						<input type="hidden" name="nonce" value="<?php echo wp_create_nonce( 'hp_np_order_nonce' ); ?>">

						<div class="hp-form__field" style="margin-bottom: 15px;">
							<label class="hp-field__label">Прізвище, Ім'я та По батькові *</label>
							<input type="text" name="customer_name" class="hp-field hp-field--text" required value="<?php echo esc_attr( trim( $current_user->last_name . ' ' . $current_user->first_name ) ); ?>" placeholder="Шевченко Тарас Григорович">
						</div>

						<div class="hp-form__field" style="margin-bottom: 15px;">
							<label class="hp-field__label">Номер телефону *</label>
							<input type="tel" name="customer_phone" class="hp-field hp-field--text" required placeholder="+380671234567">
						</div>

						<div class="hp-form__field" style="margin-bottom: 15px; position: relative;">
							<label class="hp-field__label">Місто / Населений пункт *</label>
							<input type="text" id="hp-np-city-input" class="hp-field hp-field--text" autocomplete="off" placeholder="Почніть вводити назву міста..." required>
							<input type="hidden" name="city_ref" id="hp-np-city-ref" required>
							<input type="hidden" name="city_name" id="hp-np-city-name">
							<ul id="hp-np-city-results" style="display:none; position:absolute; z-index:9999; background:#fff; border:1px solid #ddd; width:100%; max-height:200px; overflow-y:auto; list-style:none; margin:0; padding:0; box-shadow:0 4px 6px rgba(0,0,0,0.1);"></ul>
						</div>

						<div class="hp-form__field" style="margin-bottom: 15px; position: relative;">
							<label class="hp-field__label">Відділення або Поштомат *</label>
							<input type="text" id="hp-np-warehouse-filter" class="hp-field hp-field--text" placeholder="Спочатку оберіть місто" disabled autocomplete="off">
							<input type="hidden" name="warehouse_name" id="hp-np-warehouse-value" required>
							<ul id="hp-np-warehouse-results" style="display:none; position:absolute; z-index:9999; background:#fff; border:1px solid #ddd; width:100%; max-height:200px; overflow-y:auto; list-style:none; margin:0; padding:0; box-shadow:0 4px 6px rgba(0,0,0,0.1);"></ul>
						</div>

						<div class="hp-form__field" style="margin-bottom: 15px;">
							<label class="hp-field__label">Коментар продавцю (необов'язково)</label>
							<textarea name="customer_note" class="hp-field hp-field--textarea" rows="2" placeholder="Наприклад: колір, розмір або зручний час для дзвінка"></textarea>
						</div>

						<p style="font-size: 12px; color: #777; margin-bottom: 15px;">
							* Вартість доставки та комісію за переказ коштів (2% + 20 грн) сплачує отримувач за тарифами Нової Пошти.
						</p>

						<div id="hp-np-form-message" style="display:none; margin-bottom:15px; padding:10px; border-radius:4px;"></div>

						<button type="submit" id="hp-np-submit-btn" class="hp-button hp-button--primary button button-primary" style="width:100%;">Підтвердити замовлення</button>
					</form>
				<?php endif; ?>
			</div>
		</div>

		<script>
		document.addEventListener('DOMContentLoaded', function() {
			const ajaxUrl = '<?php echo admin_url( 'admin-ajax.php' ); ?>';
			const cityInput = document.getElementById('hp-np-city-input');
			const cityResults = document.getElementById('hp-np-city-results');
			const cityRefInput = document.getElementById('hp-np-city-ref');
			const cityNameInput = document.getElementById('hp-np-city-name');
			
			const whFilter = document.getElementById('hp-np-warehouse-filter');
			const whValue = document.getElementById('hp-np-warehouse-value');
			const whResults = document.getElementById('hp-np-warehouse-results');
			
			const orderForm = document.getElementById('hp-np-order-form');
			let allWarehouses = [];

			if (!cityInput) return;

			let searchTimeout;

			// Пошук міста
			cityInput.addEventListener('input', function() {
				clearTimeout(searchTimeout);
				const query = this.value.trim();
				cityRefInput.value = '';
				whFilter.value = '';
				whValue.value = '';
				whFilter.placeholder = 'Спочатку оберіть місто';
				whFilter.disabled = true;
				whResults.style.display = 'none';

				if (query.length < 2) {
					cityResults.style.display = 'none';
					return;
				}

				searchTimeout = setTimeout(() => {
					const formData = new FormData();
					formData.append('action', 'hp_np_search_cities');
					formData.append('query', query);

					fetch(ajaxUrl, { method: 'POST', body: formData })
						.then(res => res.json())
						.then(response => {
							cityResults.innerHTML = '';
Будьте обачні, використовуючи код.
if (response.success && response.data.length > 0) {
response.data.forEach(city => {
const li = document.createElement('li');
li.textContent = city.Present;
li.style.cssText = 'padding:8px 12px; cursor:pointer; border-bottom:1px solid #eee; font-size:14px;';
li.addEventListener('mouseover', () => li.style.background = '#f5f5f5');
li.addEventListener('mouseout', () => li.style.background = '#fff');
li.addEventListener('click', () => {
cityInput.value = city.Present;
cityNameInput.value = city.Present;
cityRefInput.value = city.DeliveryCity;
cityResults.style.display = 'none';
loadWarehouses(city.DeliveryCity);
});
cityResults.appendChild(li);
});
cityResults.style.display = 'block';
} else {
cityResults.style.display = 'none';
}
});
}, 300);
});
// Завантаження відділень міста
function loadWarehouses(cityRef) {
whFilter.placeholder = 'Завантаження відділень...';
whFilter.disabled = true;
const formData = new FormData();
formData.append('action', 'hp_np_get_warehouses');
formData.append('city_ref', cityRef);
fetch(ajaxUrl, { method: 'POST', body: formData })
.then(res => res.json())
.then(response => {
if (response.success && response.data.length > 0) {
allWarehouses = response.data;
whFilter.placeholder = 'Введіть номер відділення або вулицю...';
whFilter.disabled = false;
renderWarehouseList(allWarehouses);
} else {
whFilter.placeholder = 'Відділень не знайдено';
}
});
}
// Відображення та фільтрація відділень
function renderWarehouseList(list) {
whResults.innerHTML = '';
list.slice(0, 50).forEach(wh => {
const li = document.createElement('li');
li.textContent = wh.Description;
li.style.cssText = 'padding:8px 12px; cursor:pointer; border-bottom:1px solid #eee; font-size:13px;';
li.addEventListener('mouseover', () => li.style.background = '#f5f5f5');
li.addEventListener('mouseout', () => li.style.background = '#fff');
li.addEventListener('click', () => {
whFilter.value = wh.Description;
whValue.value = wh.Description;
whResults.style.display = 'none';
});
whResults.appendChild(li);
});
}
whFilter.addEventListener('focus', () => {
if (allWarehouses.length > 0) whResults.style.display = 'block';
});
whFilter.addEventListener('input', function() {
whValue.value = '';
const val = this.value.toLowerCase();
const filtered = allWarehouses.filter(wh => wh.Description.toLowerCase().includes(val));
renderWarehouseList(filtered);
whResults.style.display = filtered.length > 0 ? 'block' : 'none';
});
// Закриття списків при кліку поза ними
document.addEventListener('click', (e) => {
if (!cityInput.contains(e.target) && !cityResults.contains(e.target)) cityResults.style.display = 'none';
if (!whFilter.contains(e.target) && !whResults.contains(e.target)) whResults.style.display = 'none';
});
// Відправка форми
if (orderForm) {
orderForm.addEventListener('submit', function(e) {
e.preventDefault();
if (!cityRefInput.value || !whValue.value) {
alert('Будь ласка, оберіть місто та відділення зі списку!');
return;
}
const submitBtn = document.getElementById('hp-np-submit-btn');
const msgBox = document.getElementById('hp-np-form-message');
submitBtn.disabled = true;
submitBtn.textContent = 'Оформлення...';
const formData = new FormData(orderForm);
formData.append('action', 'hp_np_submit_order');
fetch(ajaxUrl, { method: 'POST', body: formData })
.then(res => res.json())
.then(response => {
msgBox.style.display = 'block';
if (response.success) {
msgBox.style.background = '#d4edda';
msgBox.style.color = '#155724';
msgBox.textContent = response.data;
orderForm.reset();
submitBtn.style.display = 'none';
} else {
msgBox.style.background = '#f8d7da';
msgBox.style.color = '#721c24';
msgBox.textContent = response.data || 'Сталася помилка.';
submitBtn.disabled = false;
submitBtn.textContent = 'Підтвердити замовлення';
}
});
});
}
});

<?php
}
/**
* 4. Запити до API Нової Пошти
*/
private function call_np_api( $model, $method, $properties ) {
$api_key = get_option( 'hp_np_api_key' );
if ( empty( $api_key ) ) {
return false;
}
$response = wp_remote_post( 'novaposhta.ua', [
'headers' => [ 'Content-Type' => 'application/json' ],
'body'    => wp_json_encode( [
'apiKey'           => $api_key,
'modelName'        => $model,
'calledMethod'     => $method,
'methodProperties' => $properties,
] ),
'timeout' => 15,
] );
if ( is_wp_error( $response ) ) {
return false;
}
$body = json_decode( wp_remote_retrieve_body( $response ), true );
return ! empty( $body['success'] ) ? $body['data'] : false;
}
public function ajax_search_cities() {
$query = isset( $_POST['query'] ) ? sanitize_text_field( $_POST['query'] ) : '';
if ( mb_strlen( $query ) < 2 ) {
wp_send_json_error();
}
$data = $this->call_np_api( 'Address', 'searchSettlements', [
'CityName' => $query,
'Limit'    => 15,
'Page'     => 1,
] );
if ( $data && ! empty( $data['Addresses'] ) ) {
wp_send_json_success( $data['Addresses'] );
}
wp_send_json_error();
}
public function ajax_get_warehouses() {
$city_ref = isset( $_POST['city_ref'] ) ? sanitize_text_field( $_POST['city_ref'] ) : '';
if ( empty( $city_ref ) ) {
wp_send_json_error();
}
$cache_key = 'hp_np_wh_' . md5( $city_ref );
$cached    = get_transient( $cache_key );
if ( false !== $cached ) {
wp_send_json_success( $cached );
}
$data = $this->call_np_api( 'Address', 'getWarehouses', [
'CityRef' => $city_ref,
] );
if ( $data ) {
set_transient( $cache_key, $data, DAY_IN_SECONDS );
wp_send_json_success( $data );
}
wp_send_json_error();
}
/**
* Обробка замовлення + інтеграція з HivePress Messages
*/
public function ajax_submit_order() {
if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'hp_np_order_nonce' ) ) {
wp_send_json_error( 'Помилка безпеки. Оновіть сторінку.' );
}
if ( ! is_user_logged_in() ) {
wp_send_json_error( 'Необхідно увійти в акаунт.' );
}
$listing_id     = absint( $_POST['listing_id'] );
$customer_name  = sanitize_text_field( $_POST['customer_name'] );
$customer_phone = sanitize_text_field( $_POST['customer_phone'] );
$city_name      = sanitize_text_field( $_POST['city_name'] );
$warehouse_name = sanitize_text_field( $_POST['warehouse_name'] );
$customer_note  = sanitize_textarea_field( $_POST['customer_note'] );
if ( ! $listing_id || empty( $customer_name ) || empty( $customer_phone ) || empty( $city_name ) || empty( $warehouse_name ) ) {
wp_send_json_error( 'Будь ласка, заповніть усі обов’язкові поля.' );
}
$listing = get_post( $listing_id );
if ( ! $listing || 'hp_listing' !== $listing->post_type ) {
wp_send_json_error( 'Оголошення не знайдено.' );
}
$buyer_id  = get_current_user_id();
$seller_id = (int) $listing->post_author;
if ( $buyer_id === $seller_id ) {
wp_send_json_error( 'Ви не можете замовити власне оголошення.' );
}
// Створюємо запис замовлення в адмінці
$order_id = wp_insert_post( [
'post_type'   => 'hp_np_order',
'post_title'  => sprintf( 'Замовлення #%s — %s', time(), $listing->post_title ),
'post_status' => 'publish',
'post_author' => $buyer_id,
] );
if ( is_wp_error( $order_id ) ) {
wp_send_json_error( 'Не вдалося зберегти замовлення.' );
}
update_post_meta( $order_id, '_listing_id', $listing_id );
update_post_meta( $order_id, '_seller_id', $seller_id );
update_post_meta( $order_id, '_customer_name', $customer_name );
update_post_meta( $order_id, '_customer_phone', $customer_phone );
update_post_meta( $order_id, '_city_name', $city_name );
update_post_meta( $order_id, '_warehouse_name', $warehouse_name );
update_post_meta( $order_id, '_customer_note', $customer_note );
// Формуємо текст замовлення
$order_text = "📦 НОВЕ ЗАМОВЛЕННЯ (Доставка Новою Поштою — накладений платіж)\n\n";
$order_text .= "Оголошення: " . $listing->post_title . "\n";
$order_text .= "Отримувач: " . $customer_name . "\n";
$order_text .= "Телефон: " . $customer_phone . "\n";
$order_text .= "Місто: " . $city_name . "\n";
$order_text .= "Відділення: " . $warehouse_name . "\n";
if ( $customer_note ) {
$order_text .= "Коментар: " . $customer_note . "\n";
}
// Відправляємо повідомлення в чат HivePress Messages
if ( class_exists( '\HivePress\Models\Message' ) ) {
$message = ( new \HivePress\Models\Message() )->fill( [
'sender'    => $buyer_id,
'recipient' => $seller_id,
'listing'   => $listing_id,
'text'      => $order_text,
'read'      => 0,
] );
$message->save();
}
// Дублюємо на email продавця
$seller = get_userdata( $seller_id );
if ( $seller && ! empty( $seller->user_email ) ) {
$subject = 'Нове замовлення з доставкою (Нова Пошта): ' . $listing->post_title;
$email_body = $order_text . "\nПосилання на товар: " . get_permalink( $listing_id ) . "\n\nБудь ласка, створіть ТТН у додатку Нової Пошти та надішліть номер накладної покупцю у відповідь на повідомлення на сайті.";
wp_mail( $seller->user_email, $subject, $email_body );
}
wp_send_json_success( 'Замовлення оформлено! Дані для відправки надіслано продавцю в особисті повідомлення на сайті та на пошту.' );
}
/**
* 5. Відображення деталей замовлення в адмінці WordPress
*/
public function add_order_meta_boxes() {
add_meta_box(
'hp_np_order_details',
'Деталі доставки (Нова Пошта)',
[ $this, 'render_order_meta_box' ],
'hp_np_order',
'normal',
'high'
);
}
public function render_order_meta_box( $post ) {
$listing_id = get_post_meta( $post->ID, '_listing_id', true );
$seller_id  = get_post_meta( $post->ID, '_seller_id', true );
$seller     = get_userdata( $seller_id );
?>

Оголошення:
	<?php echo esc_html( get_the_title( $listing_id ) ); ?>
Продавець:
	<?php echo $seller ? esc_html( $seller->display_name . ' (' . $seller->user_email . ')' ) : 'Невідомо'; ?>
Отримувач (ПІБ):
	<?php echo esc_html( get_post_meta( $post->ID, '_customer_name', true ) ); ?>
Телефон отримувача:
	<?php echo esc_html( get_post_meta( $post->ID, '_customer_phone', true ) ); ?>
Місто:
	<?php echo esc_html( get_post_meta( $post->ID, '_city_name', true ) ); ?>
Відділення:
	<?php echo esc_html( get_post_meta( $post->ID, '_warehouse_name', true ) ); ?>
Коментар:
	<?php echo esc_html( get_post_meta( $post->ID, '_customer_note', true ) ); ?>

<?php
}
}
new HP_Nova_Poshta_Delivery();
