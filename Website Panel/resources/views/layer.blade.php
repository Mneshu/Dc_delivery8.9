@include('layouts.app')
<div class="home" id="home"></div>
@include('layouts.footer')
<script type="text/javascript">
    jQuery("#data-table_processing").show();
    
    // Cookie helper function
    function setCookie(name, value, days) {
        var expires = "";
        if (days) {
            var date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = "; expires=" + date.toUTCString();
        }
        document.cookie = name + "=" + (value || "") + expires + "; path=/";
    }
    
    var placeholderImageRef = database.collection('settings').doc('placeHolderImage');
    var placeholderImageSrc = '';
    placeholderImageRef.get().then(async function (placeholderImageSnapshots) {
        var placeHolderImageData = placeholderImageSnapshots.data();
        placeholderImageSrc = placeHolderImageData.image;
    })
    
    var globalSettingsRef = database.collection('settings').doc('globalSettings');
    var homepageTemplateRef = database.collection('settings').doc('homepageTemplate');
    homepageTemplateRef.get().then(async function (homepageTemplateSnapshots) {
        var homepageTemplateData = homepageTemplateSnapshots.data();
        $('#home').html(homepageTemplateData.homepageTemplate);
        await globalSettingsRef.get().then(async function (globalSettingsSnapshots) {
            var globalSettingsData = globalSettingsSnapshots.data();
            var src_new = globalSettingsData.appLogo;
            $('#logo_web').html('<img onerror="this.onerror=null;this.src=\'' + placeholderImageSrc + '\'"alt="#" class="logo_web img-fluid" src="'+src_new+'">');
            $('.location-group .locate-me').attr("onclick","getCurrentLocation()");
            $("#logo_web").attr('src', globalSettingsData.appLogo);
            $('.hc-offcanvas-nav h2').html(globalSettingsData.applicationName);
            $("#footer_logo_web").attr('src', globalSettingsData.appLogo);
            setCookie('section_color', globalSettingsData.website_color, 365);
            setCookie('application_name', globalSettingsData.applicationName, 365);
            setCookie('meta_title', globalSettingsData.meta_title, 365);
            setCookie('favicon', globalSettingsData.favicon, 365);
            document.title = globalSettingsData.meta_title;
        });
        if(mapType == 'google'){
            initialize();
        }else{
            init();
        }
        jQuery("#data-table_processing").hide();
    });
    $(document).ready(function () {
    // Function to get coordinates from address using geocoding
    async function getCoordinatesFromAddress(address) {
        return new Promise((resolve, reject) => {
            if (mapType == 'google') {
                var geocoder = new google.maps.Geocoder();
                geocoder.geocode({ 'address': address }, function(results, status) {
                    if (status == 'OK' && results[0]) {
                        var lat = results[0].geometry.location.lat();
                        var lng = results[0].geometry.location.lng();
                        resolve({ lat: lat, lng: lng });
                    } else {
                        reject('Geocoding failed: ' + status);
                    }
                });
            } else {
                // For OSM/Nominatim
                var url = `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}&limit=1`;
                $.ajax({
                    url: url,
                    dataType: 'json',
                    success: function(data) {
                        if (data && data.length > 0) {
                            resolve({ lat: parseFloat(data[0].lat), lng: parseFloat(data[0].lon) });
                        } else {
                            reject('No results found');
                        }
                    },
                    error: function() {
                        reject('Geocoding request failed');
                    }
                });
            }
        });
    }
    
    $(document).on("click", ".btn-continue", function (e) {
        e.preventDefault(); // STOP page reload
        
        var locationValue = $('#user_locationnew').val().trim();
        var lat = $('#user_locationnew').attr('data-lat');
        var lng = $('#user_locationnew').attr('data-lng');
        
        // VALIDATION
        if(!locationValue){
            Swal.fire({text: "{{trans('lang.select_your_address')}}", icon: "error"});
            return false;
        }
        
        // If lat/lng are not set from autocomplete, try to geocode the address
        if (!lat || !lng) {
            console.log("Lat/Lng not set from autocomplete. Attempting to geocode...");
            
            // Show loading message
            Swal.fire({
                title: 'Locating...',
                text: 'Getting coordinates for your address',
                allowOutsideClick: false,
                showConfirmButton: false,
                willOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Try to geocode the address
            getCoordinatesFromAddress(locationValue)
                .then(function(coords) {
                    lat = coords.lat;
                    lng = coords.lng;
                    
                    // Update the input with coordinates
                    $('#user_locationnew').attr('data-lat', lat);
                    $('#user_locationnew').attr('data-lng', lng);
                    
                    Swal.close();
                    
                    // Continue with saving location
                    saveLocationAndRedirect(locationValue, lat, lng);
                })
                .catch(function(error) {
                    console.error("Geocoding error:", error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Location Error',
                        text: 'Could not find coordinates for this address. Please select from suggestions or try a different address.',
                        confirmButtonText: 'OK'
                    });
                });
        } else {
            // Lat/Lng already set, proceed normally
            saveLocationAndRedirect(locationValue, lat, lng);
        }
    });
    
    // Function to save location and redirect
    function saveLocationAndRedirect(locationValue, lat, lng) {
        // SAVE LOCATION TO COOKIES
        setCookie('address_lat', lat, 365);
        setCookie('address_lng', lng, 365);
        setCookie('address_name', locationValue, 365);
        
        // ALSO SAVE TO LOCALSTORAGE FOR JAVASCRIPT
        localStorage.setItem('user_lat', lat);
        localStorage.setItem('user_lng', lng);
        localStorage.setItem('user_location', locationValue);
        
        console.log("Location saved:", locationValue, lat, lng);
        
        // REDIRECT TO HOME
        window.location.href = "{{ route('home') }}";
    }
      });
    
</script>