jQuery(document).ready(function ($) {

  // Get max price from HTML data attribute
  var sliderRangeMaxPrice = $("#slider-range").data('max-price');

  // Calculate step as 20% of max
  let stepValue = Math.round(sliderRangeMaxPrice * 0.001); // 20% of max
  // Initialize jQuery UI slider
  $("#slider-range").slider({
    range: true,
    min: 0,
    step: stepValue, // step between slider values
    max: sliderRangeMaxPrice,
    values: [0, sliderRangeMaxPrice],
    slide: function (event, ui) {
      // update visible price range
      $("#price").val("$" + ui.values[0] + " - $" + ui.values[1]);

      console.log('Slider changed to: ', $("#price").val());
    
    },
    change: function (event, ui) {
      price = $("#price").val(); // store value for AJAX
      table.ajax.reload(); // reload table after change
    }
  });

  // Set initial price range input value
  $("#price").val("$" + $("#slider-range").slider("values", 0) + " - $" + $("#slider-range").slider("values", 1));

  // Initialize start date picker
  $("#startDate").datepicker({
    dateFormat: "yy-mm-dd",
    onSelect: function (selectedDate) {
      // prevent end date before start date
      $("#endDate").datepicker("option", "minDate", selectedDate);

      fromDate = $('#startDate').val();
    }
  });

  // Initialize end date picker
  $("#endDate").datepicker({
    dateFormat: "yy-mm-dd",
    onSelect: function (selectedDate) {
      // prevent start date after end date
      $("#startDate").datepicker("option", "maxDate", selectedDate);
      toDate = $('#endDate').val();
    }
  });

  var fromDate = toDate = price = '';


  let columnLabels = hmw_property.datatable_translations.column_labels;
  // Initialize DataTable with server-side processing
  let table = $('#hybirdmedia-property-listing-table').DataTable({
    processing: true,     // show loading indicator
    serverSide: true,
    scrollx: 300,     // enable server-side mode
    lengthMenu: [10, 25, 50, 100],  // show per page options
    pageLength: 10,                  // default rows per page
    order: [[1, 'asc']],  // default sort by Agent
    columnDefs: [
      { orderable: false, targets: [0, 2, 3, 4, 5, 6] } // disable sorting on some columns
    ],
    responsive: true,
    ajax: {
      url: hmw_property.ajax_url,  // WordPress AJAX URL
      type: 'POST',        // request method
      data: function (d) {
        // custom data sent with each AJAX request
        d.action = 'hybird_media_property_ajax_data';       // backend WP action
        d._ajax_nonce = hmw_property.nonce;      // security nonce
        d.price = price;     // current price range
        d.max_Price = $('#max_price').val();     // current price range
        d.from_date = fromDate; // start date filter
        d.to_date = toDate;     // end date filter
        d.agents = $('#agents').val();     // end date filter
        d.bedrooms = $('#bedrooms').val();     // end date filter
      }
    },
    // Define columns to match JSON keys from server
    columns: [
      { data: 'propery_name', title: columnLabels.name },
      { data: 'agent_name', title: columnLabels.agent },
      { data: 'zip_code', title: columnLabels.zip },
      { data: 'city', title: columnLabels.city },
      { data: 'state', title: columnLabels.state },
      { data: 'country', title: columnLabels.country },
      { data: 'price', title: columnLabels.price },
      { data: 'bedrooms', title: columnLabels.bedrooms },
      { data: 'bathrooms', title: columnLabels.bathrooms },
    ],
    dom: '<"top"lf>rt<"bottom"Bip><"clear">', // Add 'l' for length dropdown
    buttons: [
      {
        extend: 'excelHtml5',
        text: hmw_property.datatable_translations.export_excel,
      },
    ]
  });


  // ----- FILTER & RESET BUTTONS ----- //
  // Apply filters when filter button is clicked
  $(document).on('click', '#filter_btn', function () {

    // reload table with current filters
    table.ajax.reload();
  });

  // Reset filters and reload DataTable
  $(document).on('click', '#reset_btn', function () {

    $('#startDate, #endDate').val('');
    fromDate = toDate = '';

    // Reset slider and price
    var slider = $("#slider-range");
    var maxPrice = slider.data('max-price');
    slider.slider("values", [0, maxPrice]);
    $("#price").val("$0 - $" + maxPrice);
    price = $("#price").val();

    // Reload DataTable with reset filters
    table.ajax.reload();

  });

});
