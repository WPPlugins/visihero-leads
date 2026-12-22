<?php
/**
 * Plugin Name: VisiHero Leads
 * Description: Send new Contact Form 7 enquiries to your VisiHero pipeline after the form sends its email.
 * Version: 1.0.1
 * Author: VisiHero
 * Author URI: https://www.visihero.com/
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: contact-form-7
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: visihero-leads
 *
 * @package VisiHero_Leads
 */

defined( 'ABSPATH' ) || exit;

function vh_leads_settings() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $config = get_option( 'vh_leads_settings', array() );
    $forms  = get_posts(
        array(
            'post_type'      => 'wpcf7_contact_form',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        )
    );
    if ( isset( $_POST['vh_form_id'] ) ) {
        check_admin_referer( 'vh_leads_save' );
        $id  = absint( wp_unslash( $_POST['vh_form_id'] ) );
        $key = isset( $_POST['vh_private_key'] ) ? sanitize_text_field( wp_unslash( $_POST['vh_private_key'] ) ) : '';
        if ( isset( $_POST['vh_disconnect'] ) ) {
            delete_option( 'vh_leads_settings' );
            delete_option( 'vh_leads_status' );
            $config = array();
        } elseif ( isset( $_POST['vh_confirm'] ) && in_array( $id, wp_list_pluck( $forms, 'ID' ), true )
            && preg_match( '/^[a-zA-Z0-9_-]{43}$/D', $key ) ) {
            $config = array(
                'id'         => $id,
                'key'        => $key,
                'connection' => wp_generate_uuid4(),
            );
            update_option( 'vh_leads_settings', $config, false );
            delete_option( 'vh_leads_status' );
        } else {
            add_settings_error( 'vh_leads', 'invalid', __( 'Choose a published form, enter a valid key and confirm delivery.', 'visihero-leads' ) );
        }
    }
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'VisiHero Leads', 'visihero-leads' ); ?></h1>
        <?php settings_errors( 'vh_leads' ); ?>
        <p><?php esc_html_e( 'After Contact Form 7 sends its email, this connector sends the name, email, phone, message, enquiry page and available campaign details to app.visihero.com. Your team can access these records in the selected VisiHero pipeline.', 'visihero-leads' ); ?></p>
        <p>
            <a href="https://app.visihero.com/#leads"><?php esc_html_e( 'Open VisiHero Leads', 'visihero-leads' ); ?></a> ·
            <a href="https://app.visihero.com/terms"><?php esc_html_e( 'Terms', 'visihero-leads' ); ?></a> ·
            <a href="https://app.visihero.com/privacy"><?php esc_html_e( 'Privacy', 'visihero-leads' ); ?></a>
        </p>
        <?php if ( $config ) : ?>
            <p><?php esc_html_e( 'Configured form', 'visihero-leads' ); ?> <strong><?php echo esc_html( get_the_title( $config['id'] ) ); ?></strong></p>
            <p><?php echo esc_html( get_option( 'vh_leads_status', __( 'Waiting for the first enquiry.', 'visihero-leads' ) ) ); ?></p>
            <form method="post">
                <?php wp_nonce_field( 'vh_leads_save' ); ?>
                <input type="hidden" name="vh_form_id" value="<?php echo esc_attr( $config['id'] ); ?>">
                <?php submit_button( __( 'Disconnect', 'visihero-leads' ), 'secondary', 'vh_disconnect' ); ?>
            </form>
        <?php elseif ( empty( $forms ) ) : ?>
            <p><?php esc_html_e( 'Publish a form in Contact Form 7 to get started.', 'visihero-leads' ); ?></p>
        <?php else : ?>
            <p><?php esc_html_e( 'Use your-name and your-phone with an international dialling code. Optional fields are your-email, your-message and phone-country. Create a form key in VisiHero under Pipeline settings.', 'visihero-leads' ); ?></p>
            <form method="post">
                <?php wp_nonce_field( 'vh_leads_save' ); ?>
                <label for="vh-form"><?php esc_html_e( 'Contact form', 'visihero-leads' ); ?></label>
                <select id="vh-form" name="vh_form_id" required>
                    <option value=""><?php esc_html_e( 'Choose a form', 'visihero-leads' ); ?></option>
                    <?php foreach ( $forms as $form ) : ?>
                        <option value="<?php echo esc_attr( $form->ID ); ?>"><?php echo esc_html( $form->post_title . ' (#' . $form->ID . ')' ); ?></option>
                    <?php endforeach; ?>
                </select>
                <p><label><?php esc_html_e( 'Private form key', 'visihero-leads' ); ?> <input type="password" name="vh_private_key" autocomplete="new-password" required></label></p>
                <p><label><input type="checkbox" name="vh_confirm" value="1" required> <?php esc_html_e( 'Send new enquiries from this form to VisiHero as described above.', 'visihero-leads' ); ?></label></p>
                <?php submit_button( __( 'Connect form', 'visihero-leads' ) ); ?>
            </form>
        <?php endif; ?>
    </div>
    <?php
}

function vh_leads_menu() {
    add_options_page( 'VisiHero Leads', 'VisiHero Leads', 'manage_options', 'visihero-leads', 'vh_leads_settings' );
}
add_action( 'admin_menu', 'vh_leads_menu' );

function vh_leads_phone($country, $value) {
    preg_match('/\+\d{1,4}/', $country, $match);
    $value = preg_replace('/[^+0-9]/', '', $value);
    if (strpos($value, '00') === 0) return '+' . substr($value, 2);
    if (strpos($value, '+') === 0) return $value;
    $prefix = $match[0] ?? '';
    if (in_array($prefix, array('+44', '+33', '+49', '+31', '+353', '+40', '+41', '+43', '+32'), true)) {
        $value = preg_replace('/^0/', '', $value);
    }
    return $prefix . $value;
}

function vh_leads_page($value) {
    $parts = wp_parse_url($value);
    if (empty($parts['host']) || ($parts['scheme'] ?? '') !== 'https') return '';
    return esc_url_raw('https://' . $parts['host'] . ($parts['path'] ?? '/'));
}

function vh_leads_payload($submission) {
    $data = $submission->get_posted_data();
    $get = static function ($field) use ($data) {
        $alias = strpos($field, 'se_') === 0 ? substr($field, 3) : $field;
        $raw = $data[$field] ?? $data[$alias] ?? '';
        $text = sanitize_text_field(is_array($raw) ? reset($raw) : $raw);
        return $alias !== $field && strpos($text, 'Unavailable') === 0 ? '' : $text;
    };
    $page = vh_leads_page($submission->get_meta('url'));
    $attribution = array_filter(array(
        'page' => $page,
        'landing' => vh_leads_page($get('se_first_landing')),
        'source' => $get('se_utm_source'),
        'medium' => $get('se_utm_medium'),
        'campaign' => $get('se_utm_campaign'),
        'campaignId' => $get('se_utm_id') ?: $get('se_gad_campaignid'),
        'term' => $get('se_utm_term'),
        'content' => $get('se_utm_content'),
    ));
    foreach ($attribution as $field => $value) {
        $attribution[$field] = wp_html_excerpt($value, in_array($field, array('page', 'landing'), true) ? 1550 : 235, '');
    }
    $ads = $get('se_gclid') || $get('se_gbraid') || $get('se_wbraid') ||
        (strtolower($get('se_utm_source')) === 'google' && in_array(strtolower($get('se_utm_medium')), array('cpc', 'ppc', 'paidsearch'), true));
    $slug = basename(wp_parse_url($page, PHP_URL_PATH) ?: '');
    return array(
        'id' => wp_generate_uuid4(),
        'name' => $get('your-name'),
        'email' => sanitize_email($get('your-email')),
        'phone' => vh_leads_phone($get('phone-country'), $get('your-phone')),
        'message' => sanitize_textarea_field($data['your-message'] ?? ''),
        'property' => wp_html_excerpt(ucfirst(str_replace('-', ' ', $slug)), 190, ''),
        'source' => $ads ? 'Google Ads' : wp_html_excerpt($get('se_utm_source') ?: 'Website', 75, ''),
        'attribution' => (object) $attribution,
    );
}

function vh_leads_binding($config) {
    return hash('sha256', $config['key'] . ($config['connection'] ?? ''));
}

function vh_leads_deliver($id, $attempt = 0) {
    $job = get_transient('vh_leads_' . $id);
    $config = get_option('vh_leads_settings');
    if (!$job) return;
    if (!$config || !hash_equals($job['binding'], vh_leads_binding($config))) {
        delete_transient('vh_leads_' . $id);
        return;
    }
    $response = wp_remote_post('https://app.visihero.com/api/leads/intake', array(
        'timeout' => 7, 'redirection' => 0,
        'headers' => array('Authorization' => 'Bearer ' . $config['key'], 'Content-Type' => 'application/json'),
        'body' => wp_json_encode($job['payload']),
    ));
    $success = !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200
        && !empty(json_decode(wp_remote_retrieve_body($response), true)['received']);
    if ($success || $attempt >= 4) {
        delete_transient('vh_leads_' . $id);
        $status = $success ? __('Delivered', 'visihero-leads') : __('Sync failed. Check the original enquiry email and form settings.', 'visihero-leads');
    } else {
        $retry = wp_schedule_single_event(time() + 60 * (4 ** $attempt), 'vh_leads_retry', array($id, $attempt + 1));
        $status = $retry ? __('Delivery pending. Retrying automatically.', 'visihero-leads') : __('Retry could not be scheduled. Check the original enquiry email.', 'visihero-leads');
    }
    $current = get_option('vh_leads_settings');
    if (!$current || !hash_equals($job['binding'], vh_leads_binding($current))) return;
    update_option('vh_leads_status', gmdate('Y-m-d H:i') . ' UTC · ' . $status, false);
}
add_action('vh_leads_retry', 'vh_leads_deliver', 10, 2);
function vh_leads_enqueue($form) {
    $config = get_option('vh_leads_settings');
    if (!$config || (int) $form->id() !== $config['id']) return;
    $submission = WPCF7_Submission::get_instance();
    if (!$submission) return;
    $payload = vh_leads_payload($submission);
    $id = $payload['id'];
    $job = array('payload' => $payload, 'binding' => vh_leads_binding($config));
    if (!set_transient('vh_leads_' . $id, $job, DAY_IN_SECONDS)) {
        update_option('vh_leads_status', __('Queue failed. Check the original enquiry email.', 'visihero-leads'), false);
        return;
    }
    $queued = wp_schedule_single_event(time() + 1, 'vh_leads_retry', array($id, 0));
    if (!$queued) vh_leads_deliver($id);
}
add_action('wpcf7_mail_sent', 'vh_leads_enqueue');
