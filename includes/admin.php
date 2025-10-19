<?php
// Exit if accessed directly to prevent unauthorized access.
if (! defined('ABSPATH')) exit;

/**
 * Admin class for Property Listings Manager plugin.
 *
 * Handles admin-specific functionality such as meta boxes,
 * saving post meta, and enqueuing admin scripts.
 */
class hybirdmedia_Property_Admin {

  // Constructor Function
  public function __construct() {
    // Constructor can be used for initialization if needed
  }

  public function run() {
    // Register WordPress hooks
    $this->hooks();
  }

  // Register WordPress Hooks
  public function hooks() {
    
    // Register meta box and save action hooks
    add_action('add_meta_boxes', [ $this, 'add_meta_boxes' ]);

    // Save post meta when the post is saved
    add_action('save_post', [ $this, 'save_post' ]);

    //  Hook the function into WordPress admin script enqueue action
    add_action('admin_enqueue_scripts', [ $this, 'enqueue_scripts' ]);
    
    // Register custom post type on init
    add_action('init', [ $this, 'custom_post_type' ] );
  }

  // Add Meta Boxes
  public function add_meta_boxes() {
    // Add the meta box to the 'hmw-property' post type
    add_meta_box(
      'hybirdmedia_property_details',          // Unique meta box ID
      __('Property Details', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN), // Title (with translation support)
      [ $this, 'render_meta_box' ], // Callback function to render the fields
      'hmw-property',                          // Target post type
      'normal',                                // Context: 'normal', 'side', or 'advanced'
      'high'                                   // Priority: 'high', 'core', 'default', or 'low'
    );
  }

  // Render Meta Box
  public function render_meta_box($post) {
    // Add a nonce field for security verification.
    wp_nonce_field('hybirdmedia_property_save_meta', 'hybirdmedia_property_meta_nonce');

    // Define all meta box fields and their attributes.
    $fields = [
      'agent' => [
        'label' => __('Agent', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
        'type' => 'text',
        'attributes' => [
          'placeholder' => __('Agent Name', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'required' => true,
          'readonly' => false,
        ],
      ],

      // ZIP field with lookup sub-button
      'zip' => [
        'label' => __('ZIP', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
        'type' => 'number',
        'description' => __('Enter US ZIP and click Lookup ZIP to auto-fill City, State, Country (uses zippopotam.us).', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
        'attributes' => [
          'placeholder' => __('ZIP', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'required' => true,
          'readonly' => false,
          'maxlength' => 10
        ],
        // Subfield: Lookup button
        'subfields' => [
          'lookup_zip' => [
            'label' => __('Lookup ZIP', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
            'attributes' => [
              'id' => 'hybirdmedia_property_lookup_zip_btn',
              'class' => 'button',
            ],
          ],
        ],
      ],
      // Address, City, State, Country fields (auto-filled)
      'address' => [
        'label' => __('Address', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
        'type' => 'text',
        'attributes' => [
          'placeholder' => __('Address', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'readonly' => true
        ],
      ],
      'city' => [
        'label' => __('City', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
        'type' => 'text',
        'attributes' => [
          'placeholder' => __('City', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'readonly' => true
        ],
      ],
      'state' => [
        'label' => __('State', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
        'type' => 'text',
        'attributes' => [
          'placeholder' => __('State', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'readonly' => true
        ],
      ],
      'country' => [
        'label' => __('Country', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
        'type' => 'text',
        'attributes' => [
          'placeholder' => __('Country', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'readonly' => true,
        ],
      ],

      // Price field (both numeric + formatted text)
      'price' => [
        'label' => __('Price (USD)', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
        'type' => 'text',
        'attributes' => [
          'placeholder' => __('Price', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'required' => true,
          'readonly' => false,
        ],
      ],

      // Bedroom numeric field
      'bedrooms' => [
        'label' => __('Bedrooms', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
        'type' => 'number',
        'attributes' => [
          'placeholder' => __('Bedrooms', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'required' => true,
          'readonly' => false,
        ],
      ],

      // Bathroom numeric field
      'bathrooms' => [
        'label' => __('Bathrooms', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
        'type' => 'number',
        'attributes' => [
          'placeholder' => __('Bathrooms', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
          'required' => true,
          'readonly' => false,
        ],
      ],
    ];

    // Initialize output variable  
    $output = '';

    // Start output for each field
    foreach ($fields as $field_key => $field_props) {

      // Construct meta key for retrieving value
      $meta_key = '_hybirdmedia_property_' . $field_key;

      // Generate field HTML attributes
      $field_id = 'hybirdmedia_property_' . esc_attr($field_key);
      $field_label = esc_html($field_props['label']);
      $field_type = esc_html($field_props['type']);
      $field_type = esc_html($field_props['type']);
      $field_attributes = '';

      // Handle price field specially (store formatted and numeric separately)
      if ('price' === $field_key) {

        // Retrieve formatted price text if exists
        $value = get_post_meta($post->ID, '_hybirdmedia_property_price_text', true);

        // Fallback to numeric price if text not found
        if (! $value) {
          $value = get_post_meta($post->ID, $meta_key, true);
        }
      } else {
        // Retrieve other field values normally
        $value = get_post_meta($post->ID, $meta_key, true);
      }


      // Append attributes like placeholder, required, readonly, etc.
      foreach ($field_props['attributes'] as $attr_key => $attr_value) {
        if (is_bool($attr_value)) {
          if ($attr_value) {
            $field_attributes .= " {$attr_key}";
          }
        } else {
          $field_attributes .= " {$attr_key}=\"" . esc_attr($attr_value) . '"';
        }
      }

      // Add current value to input field
      $field_attributes .= ' value="' . esc_attr($value) . '"';

      $sub_fields = $field_description = '';

      // Add subfields like "Lookup ZIP" button if defined
      if (isset($field_props['subfields'])) {
        foreach ($field_props['subfields'] as $subfield_key => $subfield_props) {
          if ($subfield_key === 'lookup_zip') {
            $button_id = esc_attr($subfield_props['attributes']['id']);
            $button_class = esc_attr($subfield_props['attributes']['class']);
            $button_label = esc_html($subfield_props['label']);
            $sub_fields .= "<button type=\"button\" id=\"{$button_id}\" class=\"{$button_class}\">{$button_label}</button>";
          }
        }
      }

      // Optional field description
      if (isset($field_props['description'])) {
        $field_description = '<p class="description">' . esc_html($field_props['description']) . '</p>';
      }

      // Build final HTML table row for field
      $output .= '<tr>';
      $output .= "<th><label for=\"{$field_id}\">{$field_label}</label></th>";
      $output .= '<td>';
      $output .= "<input type=\"{$field_type}\" id=\"{$field_id}\" name=\"{$field_id}\"{$field_attributes}/>";
      $output .= $sub_fields;
      $output .= $field_description;
      $output .= '</td>';
      $output .= '</tr>';
    }

    // Output all fields inside a table layout
    echo "<table class=\"form-table\">{$output}</table>";
  }

  // Save Post Meta Fields
  public function save_post($post_id) {
    // Verify nonce field for security.
    if (! isset($_POST['hybirdmedia_property_meta_nonce'])) return;

    // Validate nonce to ensure request authenticity.
    if (! wp_verify_nonce($_POST['hybirdmedia_property_meta_nonce'], 'hybirdmedia_property_save_meta')) return;

    // Skip autosave routine.
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

    // Ensure this only runs for our custom post type.
    if ('hmw-property' !== get_post_type($post_id)) return;

    // --- 🗺️ Define Fields to Save ---
    // These correspond to input names created in the meta box callback.
    $map = array(
      'zip',
      'address',
      'city',
      'state',
      'state_abbr',
      'country',
      'agent',
      'price',
      'bedrooms',
      'bathrooms',
    );

    // --- 📝 Loop through and save all defined fields ---
    foreach ($map as $field) {

      // e.g. "hybirdmedia_property_price"
      $field_id = 'hybirdmedia_property_' . $field;
      // e.g. "_hybirdmedia_property_price"
      $field_key = '_hybirdmedia_property_' . $field;

      //  Special handling for the price field

      if ($field === 'price') {

        // Get the raw input value (could contain symbols like $ or commas) e.g. "$1200"
        $price_value = isset($_POST[$field_id])
          ? trim($_POST[$field_id])
          : '';

        // Extract numeric part (digits + decimal point only)
        $numeric_price = preg_replace('/[^\d.]/', '', $price_value);

        // Extract currency symbol (first non-numeric character, e.g. $, €, £)
        preg_match('/[^0-9.\s]/', $price_value, $currency_match);
        $currency_symbol = $currency_match[0] ?? '';

        // Save three separate meta values:
        update_post_meta($post_id, '_hybirdmedia_property_price', $numeric_price); // 1200
        update_post_meta($post_id, '_hybirdmedia_property_price_text', $price_value);       // $1200
        update_post_meta($post_id, '_hybirdmedia_property_currency', $currency_symbol);     // $

        // Skip rest of loop for price field
        continue;
      }

      // Sanitize and Save Other Fields
      if (isset($_POST[$field_id])) {

        // Sanitize and update post meta.
        update_post_meta($post_id, $field_key, sanitize_text_field($_POST[$field_id]));
      } else {

        // Remove meta if field not set (helps prevent stale data).
        delete_post_meta($post_id, $field_id);
      }
    }
  }

  // Enqueue Scripts for admin
  public function enqueue_scripts($hook)
  {
    // Access global post type variable
    global $post_type;

    // early load flag
    $load = false;

    // Load scripts only on the "Property" post type edit/add screens
    if (in_array($hook, ['post.php', 'post-new.php']) && $post_type === 'hmw-property') {
      $load = true;
    }

    // Exit early if not the right screen
    if (! $load) {
      return;
    }

    // Enqueue the admin JavaScript file
    wp_enqueue_script(
      'hybirdmedia_property-admin-js',
      HYBIRDMEDIA_PROPERTY_PLUGIN_URL . 'assets/admin.js', // Use URL not DIR
      array('jquery'),
      '1.0',
      true
    );

    // Pass data from PHP to JavaScript (AJAX info, nonce, etc.)
    wp_localize_script('hybirdmedia_property-admin-js', 'hybirdmedia_property_ajax', array(
      'ajax_url' => admin_url('admin-ajax.php'), // WordPress AJAX endpoint
      'nonce' => wp_create_nonce('hybirdmedia_property_ajax_nonce'), // Security nonce
    ));
  }

  public function custom_post_type() {
    $labels = array(
      'name' => _x('Properties', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
      'singular_name' => _x('Property', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
      'menu_name' => _x('Property Listings', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
      'add_new' => _x('Add New Property', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
      'add_new_item' => _x('Add New Property', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
      'all_items' => _x('All Properties', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
      'edit_item' => _x('Edit Property', HYBIRDMEDIA_PROPERTY_TEXTDOMAIN),
    );
    $args = array(
      'labels' => $labels,
      'public' => false,
      'show_ui' => true,
      'supports' => array('title'),
      'menu_icon' => 'dashicons-admin-home',
    );
    register_post_type('hmw-property', $args);
  }

}
