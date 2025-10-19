<?php
if (! defined('ABSPATH')) exit;


class hybird_media_Property_Ajax {

  public function __construct() {
    // Constructor can be used for initialization if needed
  }

  public function hooks(){
    
    // Ajax action for ZIP code lookup and property data for logged in users
    add_action('wp_ajax_hybirdmedia_property_lookup_zip', [$this, 'zip_lookup_callback']);
    add_action('wp_ajax_hybird_media_property_ajax_data', [$this, 'propery_data_callback']);

    // no guest user or logged out user access
    add_action('wp_ajax_nopriv_hybird_media_property_ajax_data', [$this, 'propery_data_callback']);

  }

  public function zip_lookup_callback() {
    // Verify nonce for security
    check_ajax_referer('hybirdmedia_property_ajax_nonce', '_ajax_nonce');

    // Ensure ZIP is provided in the AJAX request
    if (! isset($_REQUEST['zip'])) {
      wp_send_json_error('zip_missing');
    }

    // Sanitize ZIP input
    $zip = sanitize_text_field($_REQUEST['zip']);

    // Only U.S. ZIP codes allowed per project requirements
    $url = "http://api.zippopotam.us/us/" . rawurlencode($zip);

    // Use WordPress HTTP API for safe remote requests
    $response = wp_remote_get($url, array('timeout' => 10));

    // Handle HTTP request failure
    if (is_wp_error($response)) {
      wp_send_json_error('request_failed');
    }

    // Verify response code (must be 200 OK)
    $code = wp_remote_retrieve_response_code($response);

    // Handle non-200 responses
    if ($code !== 200) {
      wp_send_json_error('not_found');
    }

    // Decode JSON response body
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    // Handle JSON parse errors
    if (! $data) {
      wp_send_json_error('parse_error');
    }

    // zippopotam.us returns an array of places; get the first one
    $place = isset($data['places'][0]) ? $data['places'][0] : null;


    // Handle missing place data
    if (! $place) {
      wp_send_json_error('no_places');
    }

    // Prepare and send success response
    $output = array(
      'country' => isset($data['country']) ? $data['country'] : '',
      'state' => isset($place['state']) ? $place['state'] : '',
      'city' => isset($place['place name']) ? $place['place name'] : '',
    );
    wp_send_json_success($output);
  }

  public function propery_data_callback() {
    // Verify nonce for security
    check_ajax_referer('hybirdmedia_property_listing_nonce', '_ajax_nonce');

    // DataTables variables
    $draw   = intval($_POST['draw']);
    $start  = intval($_POST['start']);
    $length = intval($_POST['length']);
    $search_value = sanitize_text_field($_POST['search']['value'] ?? '');

    // Datatables custom filters for price range
    $bedrooms = isset($_POST['bedrooms']) ? $_POST['bedrooms'] : '';
    $agents = isset($_POST['agents']) ? $_POST['agents'] : '';

    $search_price = isset($_POST['price']) ? $_POST['price'] : '';
    $price_range = explode(' - ', str_replace(['$', ','], '', $search_price));
    $min_price = isset($price_range[0]) ? floatval($price_range[0]) : '';
    $max_price = isset($price_range[1]) ? floatval($price_range[1]) : '';

    // Datatables custom filters for date range
    $start_date = sanitize_text_field($_POST['from_date'] ?? '');
    $end_date   = sanitize_text_field($_POST['to_date'] ?? '');


    if ($max_price == $min_price ||  $max_price == '') {
      $max_price = isset($_POST['max_Price']) ? $_POST['max_Price'] : '';
    }


    // Build WP_Query args
    $args = [
      'post_type'      => 'hmw-property',
      'post_status'    => 'publish',
      'posts_per_page' => $length > 0 ? $length : 10,
      'offset'         => $start,
      'orderby'        => 'date',
      'order'          => 'DESC',
    ];


    // initialize meta query array
    $meta_query = [];

    // check if agent and bedrooms has value then add relation AND
    if (! empty($agent) && ! empty($bedrooms)) {
      $meta_query['relation'] = 'AND';
    }

    // filter by agent name
    if (! empty($agents)) {
      $meta_query[] = [
        'key'     => '_hybirdmedia_property_agent',
        'value'   => sanitize_text_field($agents),
        'compare' => 'LIKE',
      ];
    }

    // filter by number of bedrooms
    if (! empty($bedrooms)) {
      $meta_query[] = [
        'key'     => '_hybirdmedia_property_bedrooms',
        'value'   => intval($bedrooms),
        'compare' => '=',
      ];
    }

    // filter search value from title only
    if (!empty($search_value)) {
      add_filter('posts_search', function ($search, $wp_query) use ($search_value) {
        global $wpdb;
        return $wpdb->prepare(" AND {$wpdb->posts}.post_title LIKE %s ", '%' . $wpdb->esc_like($search_value) . '%');
      }, 10, 2);
    }


    // if price has value then add meta query related to price
    if (!is_null($min_price) && !is_null($max_price) && $min_price != 0 && $max_price != 0) {
      $meta_query['relation'] = 'AND';
    }

    // Only apply price filtering when a minimum price is provided and minimum price is not zero
    if (!is_null($min_price) && $min_price !== 0 &&  (!is_null($max_price) && $max_price != 0)) {

      // Minimum price filter if price equal or more then
      $meta_query[] = [
        'key' => '_hybirdmedia_property_price',
        'value' => (float)$min_price,
        'type' => 'NUMERIC',
        'compare' => '>='
      ];

      // Maximum price filter if price equal or less then
      $meta_query[] = [
        'key' => '_hybirdmedia_property_price',
        'value' => (float)$max_price,
        'type' => 'NUMERIC',
        'compare' => '<='
      ];
    }

    // if meta query has more than one condition then add to args
    if (count($meta_query) > 1) {
      $args['meta_query'] = $meta_query;
    }

    // initialize date query array
    $date_query = [];

    // check if start date has value then add to date query
    if (!empty($start_date)) {
      $date_query['after'] = $start_date;
    }

    // check if end date has value then add to date query
    if (!empty($end_date)) {
      $date_query['before'] = $end_date;
    }

    // if date query has value then add to args
    if (!empty($date_query)) {
      $date_query['inclusive'] = true;
      $args['date_query'][] = $date_query;
    }

    // Args for WP_Query and get properties
    $query = new WP_Query($args);

    // Total records after get properties
    $total_records = $query->found_posts;

    // Prepare data for DataTables
    $data = [];

    // Loop through properties and build data array
    while ($query->have_posts()) {
      $query->the_post();

      // Get property meta values
      $agent_name = get_post_meta(get_the_ID(), '_hybirdmedia_property_agent', true);
      $zip_code = get_post_meta(get_the_ID(), '_hybirdmedia_property_zip', true);
      $address = get_post_meta(get_the_ID(), '_hybirdmedia_property_address', true);
      $city = get_post_meta(get_the_ID(), '_hybirdmedia_property_city', true);
      $state = get_post_meta(get_the_ID(), '_hybirdmedia_property_state', true);
      $country = get_post_meta(get_the_ID(), '_hybirdmedia_property_country', true);
      $price = get_post_meta(get_the_ID(), '_hybirdmedia_property_price_text', true);
      $bedrooms = get_post_meta(get_the_ID(), '_hybirdmedia_property_bedrooms', true);
      $bathrooms = get_post_meta(get_the_ID(), '_hybirdmedia_property_bathrooms', true);

      // Add property data to the array
      $data[] = [
        'propery_name'  => get_the_title(),
        'agent_name'   => $agent_name,
        'zip_code' =>  $zip_code,
        'city'       => $city,
        'state'       => $state,
        'country'       => $country,
        'price'       => $price ?? '—',
        'bedrooms'       => $bedrooms,
        'bathrooms'       => $bathrooms,
        'date'       => get_the_date('Y-m-d'),
      ];
    }

    // Reset post data
    wp_reset_postdata();

    // Send JSON response back to DataTables
    wp_send_json([
      'draw'            => $draw,
      'recordsTotal'    => $total_records,
      'recordsFiltered' => $total_records,
      'data'            => $data,
      'start'            => $start_date,
      'end'            => $end_date,
      'end'            => $_POST,
    ]);
  }
}


