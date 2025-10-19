<?php
// Exit if accessed directly to prevent unauthorized access.
if (! defined('ABSPATH')) exit;

/**
 * public class for Property Listings Manager plugin.
 */
class hybirdmedia_Property_Public
{
  public function __construct()
  {
    // Constructor can be used for initialization if needed
  }

  public function run()
  {
    $this->hooks();
  }

  public function hooks()
  {

    // Call ajax instance and register ajax hooks
    $ajax = new hybird_media_Property_Ajax();
    $ajax->hooks();

    // Call admin instance and register admin hooks 
    $admin_data = new hybirdmedia_Property_Admin();
    $admin_data->run();
    // Register shortcode [hybird_property_list] to display property listings
    add_shortcode('hybird_property_list', [$this, 'properties_shortcode_render']);

    // Enqueue public-facing scripts and styles
    add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
  }

  public function properties_shortcode_render($atts)
  {

    // Start output buffering
    $atts = shortcode_atts(array(
      'agents' => '',
      'bedrooms' => '',
      'filters' => true,
    ), $atts, 'properties');

    $filter_agents = $filter_bedrooms = '';
    if (! empty($atts['agents'])) {
      $filter_agents =  sanitize_text_field($atts['agents']);
    }
    if ($atts['bedrooms'] !== '') {
      $filter_bedrooms = intval($atts['bedrooms']);
    }

    // Determine if filters should be displayed
    $false_cases = ['0', 0, false, 'hide', 'invisible', 'off', 'none', 'disabled'];

    // Strict check to see if filters should be shown
    $is_filter = !in_array($atts['filters'], $false_cases, true); // strict check

    $prices = $this->get_max_price();

    ob_start();
    echo '<div class="property-listing--wrapper">';
    if ($is_filter) {
      $this->shortcode_filters($prices['max_price']);
    }

?>
    <div class="property-listing-datatable">
      <div class="attributes-filters">
        <input type="hidden" id="agents" value="<?php echo esc_attr($filter_agents); ?>">
        <input type="hidden" id="bedrooms" value="<?php echo esc_attr($filter_bedrooms); ?>">
        <input type="hidden" id="max_price" value="<?php echo esc_attr($prices['max_price']); ?>">
      </div>
      <div class="table-responsive">
        <table id="hybirdmedia-property-listing-table" class="table w-100 table-striped table-bordered display text-nowrap">
          <thead>
            <tr>
              <th><?php _e('Name', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></th>
              <th><?php _e('Agent', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></th>
              <th><?php _e('Zip', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></th>
              <th><?php _e('City', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></th>
              <th><?php _e('State', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></th>
              <th><?php _e('country', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></th>
              <th><?php _e('Price', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></th>
              <th><?php _e('Bedrooms', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></th>
              <th><?php _e('Bathrooms', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></th>
            </tr>
          </thead>
        </table>
      </div>
    </div>

  <?php

    $content = ob_get_clean();
    return $content;
  }

  public function shortcode_filters($max_price)
  {
  ?>
    <div class="property-listing-filters">

      <h2><?php _e('Filters', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></h2>

      <div class="filters">

        <div class="price-filter">
          <h3><?php _e('Filters By Price', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></h3>
          <div id="slider-range" data-max-price="<?php echo $max_price; ?>"></div>
          <input type="text" id="price" readonly="" style="border:0; color:#f6931f; font-weight:bold; padding:20px 5px;">
        </div>

        <div class="date-filter">
          <h3><?php _e('Filters By Date', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></h3>
          <input type="text" id="startDate" placeholder="Start Date">
          <input type="text" id="endDate" placeholder="End Date">
        </div>

        <div class="property-listing-filters-buttons">
          <button id="filter_btn"><?php _e('Apply Filters', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></button>
          <button id="reset_btn" type="reset"><?php _e('Reset', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN); ?></button>
        </div>

      </div>
    </div>
<?php
  }

  public function enqueue_scripts()
  {
    // Enqueue CSS stylesheets
    $this->stylesheets();

    // enqueue JS scripts
    $this->scripts();

    // Localize scripts for AJAX and translations
    $this->localized_scripts();
  }

  public function stylesheets()
  {

    // jQuery UI styles
    wp_enqueue_style(
      'jquery-ui-style',
      'https://code.jquery.com/ui/1.14.1/themes/base/jquery-ui.css'
    );

    // DataTables jQuery UI integration styles
    wp_enqueue_style(
      'dataTables-jquery-ui-style',
      'https://cdn.datatables.net/2.3.4/css/dataTables.jqueryui.css'
    );

    // Default DataTables core styles
    wp_enqueue_style(
      'datatables',
      'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css'
    );

    // DataTables Buttons extension styles
    wp_enqueue_style(
      'datatables-buttons-css',
      'https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'
    );

    // DataTables Buttons extension styles
    wp_enqueue_style(
      'datatables-buttons-css',
      'https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'
    );

    wp_enqueue_style(
      'datatables-buttons-css',
      'https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'
    );

    wp_enqueue_style(
      'bootstrap-css',
      'https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css'
    );

    wp_enqueue_style(
      'datatables-bootstrap5-css',
      'https://cdn.datatables.net/2.3.4/css/dataTables.bootstrap5.css'
    );

    wp_enqueue_style(
      'responsive-bootstrap5-css',
      'https://cdn.datatables.net/responsive/3.0.7/css/responsive.bootstrap5.css'
    );

    // Custom property listing styles from the plugin
    wp_enqueue_style(
      'hybirdmedia-property-listing-style',
      HYBIRDMEDIA_PROPERTY_PLUGIN_URL . '/assets/style.css'
    );
  }

  public function scripts()
  {
    wp_enqueue_script(
      'jQuery-ui',
      'https://code.jquery.com/ui/1.14.1/jquery-ui.js',
      ['jquery'], // dependency
      null,        // version (null = no version specified)
      true         // load in footer
    );

    wp_enqueue_script(
      'datatables-buttons',
      'https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js',
      ['jquery', 'datatables'],
      null,
      true
    );

    // HTML5 export buttons for DataTables
    wp_enqueue_script(
      'datatables-buttons-html5-js',
      'https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js',
      ['datatables-buttons'],
      null,
      true
    );

    // JSZip for Excel export functionality
    wp_enqueue_script(
      'datatables-jszip',
      'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js',
      [],
      null,
      true
    );

    // DataTables core JS
    wp_enqueue_script(
      'datatables',
      'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
      ['jquery'],
      null,
      true
    );

    // Custom JS for initializing DataTables on the frontend
    wp_enqueue_script(
      'hybirdmedia-property-listing-js',
      HYBIRDMEDIA_PROPERTY_PLUGIN_URL . '/assets/hmw-public.js',
      ['jquery'],
      null,
      true
    );
  }


  public function localized_scripts()
  {

    // localize script for AJAX and nonce
    wp_localize_script('hybirdmedia-property-listing-js', 'hmw_property', array(
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce'    => wp_create_nonce('hybirdmedia_property_listing_nonce'),
      'datatable_translations' => [
        'export_excel' => __('Export to Excel', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
        'column_labels' => [
          'name' => __('Name', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'agent' => __('Agent', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'zip' => __('Zip', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'city' => __('City', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'state' => __('State', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'country' => __('Country', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'price' => __('Price', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'bedrooms' => __('Bedrooms', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'bathrooms' => __('Bathrooms', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
        ],
      ],
    ));
  }

  public function get_max_price()
  {
    // $wpdb is the WordPress database global object
    global $wpdb;

    $meta_key = '_hybirdmedia_property_price';

    $sql = $wpdb->prepare("
    SELECT MIN(CAST(meta_value AS DECIMAL(10,2))) AS min_price, MAX(CAST(meta_value AS DECIMAL(10,2))) AS max_price FROM $wpdb->postmeta WHERE meta_key = %s", $meta_key);

    $result = $wpdb->get_row($sql);

    $min_price = $result->min_price ?? 0;
    $max_price = $result->max_price ?? 0;

    $output = [
      'min_price' => $min_price,
      'max_price' => $max_price,
    ];

    return $output;
  }
}
