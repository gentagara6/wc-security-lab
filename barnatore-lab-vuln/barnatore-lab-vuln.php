<?php
/**
 * Plugin Name: Barnatore Lab (Vulnerable by Design)
 * Description: INTENTIONALLY VULNERABLE plugin for an authorized Internet Security student project (Option A). DO NOT use on any public/production site.
 * Version: 1.0.0
 * Author: Security Lab
 *
 * Every weakness is marked with "VULN #N". A matching list is in VULN_LIST.md.
 * Endpoints live under:  /wp-json/lab/v1/...   (fallback: /?rest_route=/lab/v1/...)
 */

if (!defined('ABSPATH')) { exit; }

/* ------------------------------------------------------------------ */
/*  Seed data on activation: a custom meds table + per-user "prescriptions"  */
/* ------------------------------------------------------------------ */
register_activation_hook(__FILE__, 'labvuln_activate');
function labvuln_activate() {
    global $wpdb;
    $t = $wpdb->prefix . 'lab_meds';
    $wpdb->query("CREATE TABLE IF NOT EXISTS $t (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sku VARCHAR(50),
        name VARCHAR(100),
        secret_stock INT
    )");
    $count = $wpdb->get_var("SELECT COUNT(*) FROM $t");
    if (!$count) {
        $wpdb->query("INSERT INTO $t (sku,name,secret_stock) VALUES
            ('MED-PARA-500','Paracetamol 500mg',120),
            ('MED-VITC-1000','Vitamin C 1000mg',40),
            ('MED-IBU-400','Ibuprofen 400mg',8)");
    }
    // "prescriptions" = sensitive health data, one per customer
    if (!get_option('labvuln_prescriptions')) {
        update_option('labvuln_prescriptions', array(
            1 => array('user_id' => 2, 'text' => 'Rx #1 (customerA): Amoxicillin 500mg, 3x/day, 7 days.'),
            2 => array('user_id' => 3, 'text' => 'Rx #2 (customerB): Sertraline 50mg, 1x/day, 30 days.'),
        ));
    }
    if (!get_option('labvuln_notes')) { update_option('labvuln_notes', array()); }
    if (!get_option('labvuln_coupon_used')) { update_option('labvuln_coupon_used', array()); }
}

/* ------------------------------------------------------------------ */
/*  Identity helper — the plugin's own "session"                       */
/*  VULN #12 (Session / A07): identity is carried in a Base64 cookie   */
/*  "lab_uid" (and role in "lab_role"). Both are forgeable: decode,    */
/*  change the id/role, re-encode, resend -> impersonation / esc.      */
/* ------------------------------------------------------------------ */
function labvuln_current() {
    $uid  = isset($_COOKIE['lab_uid'])  ? (int) base64_decode($_COOKIE['lab_uid'])  : 0;
    $role = isset($_COOKIE['lab_role']) ? base64_decode($_COOKIE['lab_role'])        : 'guest';
    return array('uid' => $uid, 'role' => $role);
}

/* ------------------------------------------------------------------ */
/*  REST routes                                                        */
/* ------------------------------------------------------------------ */
add_action('rest_api_init', function () {
    $open = '__return_true'; // no real permission checks anywhere (that is the point)

    register_rest_route('lab/v1', '/login', array(
        'methods' => array('GET', 'POST'), 'permission_callback' => $open, 'callback' => 'labvuln_login')); // GET lejohet qe login-i te behet nga shfletuesi (dhe eshte vete nje e mete: kredenciale ne URL)

    register_rest_route('lab/v1', '/me', array(
        'methods' => 'GET', 'permission_callback' => $open, 'callback' => 'labvuln_me'));

    register_rest_route('lab/v1', '/order/(?P<id>\d+)', array(
        'methods' => 'GET', 'permission_callback' => $open, 'callback' => 'labvuln_get_order'));

    register_rest_route('lab/v1', '/order-status', array(
        'methods' => 'POST', 'permission_callback' => $open, 'callback' => 'labvuln_set_order_status'));

    register_rest_route('lab/v1', '/prescription/(?P<id>\d+)', array(
        'methods' => 'GET', 'permission_callback' => $open, 'callback' => 'labvuln_get_prescription'));

    register_rest_route('lab/v1', '/profile', array(
        'methods' => 'POST', 'permission_callback' => $open, 'callback' => 'labvuln_update_profile'));

    register_rest_route('lab/v1', '/cart-add', array(
        'methods' => 'POST', 'permission_callback' => $open, 'callback' => 'labvuln_cart_add'));

    register_rest_route('lab/v1', '/coupon', array(
        'methods' => 'POST', 'permission_callback' => $open, 'callback' => 'labvuln_coupon'));

    register_rest_route('lab/v1', '/product-lookup', array(
        'methods' => 'GET', 'permission_callback' => $open, 'callback' => 'labvuln_product_lookup'));

    register_rest_route('lab/v1', '/note', array(
        'methods' => 'POST', 'permission_callback' => $open, 'callback' => 'labvuln_add_note'));

    register_rest_route('lab/v1', '/notes', array(
        'methods' => 'GET', 'permission_callback' => $open, 'callback' => 'labvuln_list_notes'));

    register_rest_route('lab/v1', '/search', array(
        'methods' => 'GET', 'permission_callback' => $open, 'callback' => 'labvuln_search'));

    register_rest_route('lab/v1', '/debug', array(
        'methods' => 'GET', 'permission_callback' => $open, 'callback' => 'labvuln_debug'));
});

/* ---- login: sets the weak Base64 cookies ---- */
function labvuln_login($req) {
    $u = $req->get_param('username');
    $p = $req->get_param('password');
    $user = wp_authenticate($u, $p);
    if (is_wp_error($user)) {
        return new WP_REST_Response(array('ok' => false, 'error' => 'bad credentials'), 401);
    }
    $role = in_array('administrator', (array) $user->roles) ? 'admin' : 'customer';
    // VULN #12: predictable, unsigned, forgeable identity cookies
    setcookie('lab_uid',  base64_encode((string) $user->ID), 0, '/');
    setcookie('lab_role', base64_encode($role),              0, '/');
    return array('ok' => true, 'uid' => $user->ID, 'role' => $role);
}

function labvuln_me($req) {
    $me = labvuln_current();
    $u  = $me['uid'] ? get_userdata($me['uid']) : null;
    return array('uid' => $me['uid'], 'role' => $me['role'],
                 'login' => $u ? $u->user_login : null, 'email' => $u ? $u->user_email : null);
}

/* ---- VULN #1 (Authorization/IDOR, A01): returns ANY order by id, no ownership check ---- */
function labvuln_get_order($req) {
    $me = labvuln_current();
    if (!$me['uid']) return new WP_REST_Response(array('error' => 'login first'), 401);
    $order = wc_get_order((int) $req['id']);
    if (!$order) return new WP_REST_Response(array('error' => 'not found'), 404);
    // No check that the order belongs to $me['uid'] -> IDOR
    return array(
        'id'       => $order->get_id(),
        'customer' => $order->get_customer_id(),
        'status'   => $order->get_status(),
        'total'    => $order->get_total(),
        'email'    => $order->get_billing_email(),
        'name'     => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
        'address'  => $order->get_billing_address_1() . ', ' . $order->get_billing_city(),
    );
}

/* ---- VULN #2 (Broken Access Control, A01): any logged-in user can change any order's status ---- */
function labvuln_set_order_status($req) {
    $me = labvuln_current();
    if (!$me['uid']) return new WP_REST_Response(array('error' => 'login first'), 401);
    // No capability check (should require 'manage_woocommerce')
    $order = wc_get_order((int) $req->get_param('id'));
    if (!$order) return new WP_REST_Response(array('error' => 'not found'), 404);
    $order->update_status(sanitize_text_field($req->get_param('status')));
    return array('ok' => true, 'id' => $order->get_id(), 'status' => $order->get_status());
}

/* ---- VULN #3 (Authorization/IDOR, A01): any prescription (health data) by id ---- */
function labvuln_get_prescription($req) {
    $me = labvuln_current();
    if (!$me['uid']) return new WP_REST_Response(array('error' => 'login first'), 401);
    $all = get_option('labvuln_prescriptions', array());
    $id  = (int) $req['id'];
    if (!isset($all[$id])) return new WP_REST_Response(array('error' => 'not found'), 404);
    // No check that the prescription belongs to $me['uid'] -> IDOR on sensitive data
    return $all[$id];
}

/* ---- VULN #4 (Mass assignment + priv-esc, A08/A01): update ANY user incl. role ---- */
function labvuln_update_profile($req) {
    $me = labvuln_current();
    if (!$me['uid']) return new WP_REST_Response(array('error' => 'login first'), 401);
    // Trusts a client-supplied user_id (IDOR) AND a 'role' field (mass assignment)
    $target = (int) ($req->get_param('user_id') ?: $me['uid']);
    $data   = array('ID' => $target);
    if ($req->get_param('email')) $data['user_email'] = $req->get_param('email');
    wp_update_user($data);
    if ($req->get_param('role')) {
        $u = new WP_User($target);
        $u->set_role(sanitize_text_field($req->get_param('role'))); // e.g. "administrator"
    }
    return array('ok' => true, 'user_id' => $target, 'role' => $req->get_param('role'));
}

/* ---- VULN #5 (Business logic, A04): server trusts client price AND negative qty ---- */
function labvuln_cart_add($req) {
    $pid   = (int) $req->get_param('product_id');
    $price = $req->get_param('price');  // should NEVER be trusted from the client
    $qty   = (int) $req->get_param('quantity');
    $product = wc_get_product($pid);
    $real = $product ? $product->get_price() : null;
    $unit = ($price !== null) ? (float) $price : (float) $real; // VULN: client price wins
    $line = $unit * $qty;  // qty may be negative -> negative total (VULN #6)
    return array('product_id' => $pid, 'real_price' => $real,
                 'charged_unit_price' => $unit, 'quantity' => $qty, 'line_total' => $line);
}

/* ---- VULN #7 (Business logic, A04): coupon has no reuse limit; magic code always 99% ---- */
function labvuln_coupon($req) {
    $code = strtoupper(trim((string) $req->get_param('code')));
    $used = get_option('labvuln_coupon_used', array());
    $used[] = $code; update_option('labvuln_coupon_used', $used); // recorded but never enforced
    $discount = ($code === 'SAVE99') ? 99 : 0;
    return array('code' => $code, 'discount_percent' => $discount,
                 'times_used_total' => count(array_keys($used, $code)), 'accepted' => true);
}

/* ---- VULN #8 (SQL Injection, A03): sku concatenated straight into SQL ---- */
function labvuln_product_lookup($req) {
    global $wpdb;
    $t   = $wpdb->prefix . 'lab_meds';
    $sku = $req->get_param('sku');
    // FIX (T8): parametrized query via $wpdb->prepare() — the value is bound as %s,
    // not concatenated, so it can never break out of the string literal. ($t comes
    // from $wpdb->prefix, not from user input.)
    $sql  = $wpdb->prepare("SELECT id, sku, name FROM $t WHERE sku = %s", $sku);
    $rows = $wpdb->get_results($sql);
    // FIX (T8): do not leak the built SQL back to the client.
    return array('rows' => $rows);
}

/* ---- VULN #9 (Stored XSS, A03): note stored and later rendered unescaped ---- */
function labvuln_add_note($req) {
    $notes = get_option('labvuln_notes', array());
    // FIX (T9): sanitize on the way in (strips tags / control chars).
    $notes[] = sanitize_text_field((string) $req->get_param('text'));
    update_option('labvuln_notes', $notes);
    return array('ok' => true, 'count' => count($notes));
}
function labvuln_list_notes($req) {
    $notes = get_option('labvuln_notes', array());
    $html = '<h3>Notes</h3>';
    // FIX (T9): encode on output — defense-in-depth with the input sanitization above.
    foreach ($notes as $n) { $html .= '<div class="note">' . esc_html($n) . '</div>'; }
    $resp = new WP_REST_Response($html, 200);
    $resp->header('Content-Type', 'text/html; charset=utf-8');
    return $resp;
}

/* ---- VULN #10 (Reflected XSS, A03): q echoed unescaped into HTML ---- */
function labvuln_search($req) {
    $q = (string) $req->get_param('q');
    // FIX (T10): encode on output before placing user input into the HTML context.
    $html = '<html><body><h3>Results for: ' . esc_html($q) . '</h3><p>No products found.</p></body></html>';
    $resp = new WP_REST_Response($html, 200);
    $resp->header('Content-Type', 'text/html; charset=utf-8');
    return $resp;
}

/* ---- VULN #11 (Security misconfig / info disclosure, A05) ---- */
function labvuln_debug($req) {
    return array(
        'php_version'  => PHP_VERSION,
        'wp_version'   => get_bloginfo('version'),
        'wc_version'   => defined('WC_VERSION') ? WC_VERSION : null,
        'db_host'      => DB_HOST,
        'db_name'      => DB_NAME,
        'abspath'      => ABSPATH,
        'your_cookies' => $_COOKIE,
        'admin_email'  => get_option('admin_email'),
    );
}
