const prefix = 'hybirdmedia_property';
jQuery(document).ready(function($){
  // ZIP lookup
  let zipTimer;

  $(`#${prefix}_lookup_zip_btn`).on('click', function (e) {
    e.preventDefault();

    const btnText = $(this).text();
    $(this).text('Looking up...').prop('disabled', true);

    clearTimeout(zipTimer); // reset timer on every keyup

    jQuery('.error').remove(); // clear previous errors

    console.log('Lookup ZIP clicked', $(this).closest('tr').find(`#${prefix}_zip`).val());
    const zip = $(this).closest('td').find(`#${prefix}_zip`).val().trim();

    // wait 600ms after user stops typing
    zipTimer = setTimeout(function () {
      if (!zip) {
        alert('Enter a ZIP code');
        return;
      }

      console.log('ZIP lookup for:', zip);

      $.ajax({
        url: hybirdmedia_property_ajax.ajax_url,
        method: 'POST',
        dataType: 'json',
        data: {
          action: 'hybirdmedia_property_lookup_zip',
          zip: zip,
          _ajax_nonce: hybirdmedia_property_ajax.nonce
        },
        success: function (r) {
          console.log('Response:', r);
          if (r.success) {
            $(`#${prefix}_address`).val(r.data.city + ', ' + r.data.state + ', ' + r.data.state_abbr + ', ' + r.data.country);
            $(`#${prefix}_city`).val(r.data.city);
            $(`#${prefix}_state`).val(r.data.state);
            $(`#${prefix}_state_abbr`).val(r.data.state_abbr);
            $(`#${prefix}_country`).val(r.data.country);

            $(`#${prefix}_lookup_zip_btn`).text(btnText).prop('disabled', false);
          } else {
            $(`#${prefix}_zip`).closest('tr').find('.description').append('<span class="error"><br/>ERROR: ZIP not found or API error: ' + r.data + '</span>');
            clearAddressFields();

            $(`#${prefix}_lookup_zip_btn`).text(btnText).prop('disabled', false);
          }
        },
        error: function () {
          $(`#${prefix}_zip`).closest('tr').find('.description').append('<span class="error"><br/>ERROR:AJAX error during ZIP lookup.</span>');

          clearAddressFields();
          $(`#${prefix}_lookup_zip_btn`).text(btnText).prop('disabled', false);
        }
      });

    }, 600); // <— Adjust delay if needed
  });

  function clearAddressFields() {
    $(`#${prefix}_address`).val('');
    $(`#${prefix}_city`).val('');
    $(`#${prefix}_state`).val('');
    $(`#${prefix}_state_abbr`).val('');
    $(`#${prefix}_country`).val('');
  }

});
