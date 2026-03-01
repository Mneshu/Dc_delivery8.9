@extends('layouts.app')

@section('content')
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{ trans('lang.maintenance_mode') }}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="{{ url('/dashboard') }}">{{ trans('lang.dashboard') }}</a>
                </li>
                <li class="breadcrumb-item active">{{ trans('lang.maintenance_mode') }}</li>
            </ol>
        </div>
    </div>

    <div class="card-body">
        <div class="error_top" style="display:none"></div>

        <div class="row restaurant_payout_create">
            <div class="restaurant_payout_create-inner">
                <fieldset>
                    <legend>{{ trans('lang.maintenance_mode') }}</legend>

                    {{-- 1) CUSTOMER WEB + APP --}}
                    <div class="form-check width-100 mb-2">
                        <input type="checkbox" class="form-check-inline" id="isMaintenanceCustomer">
                        <label class="col-7 control-label" for="isMaintenanceCustomer">
                            {{ trans('lang.enable_maintenance_mode_web') }}
                        </label>
                    </div>

                    {{-- 2) RESTAURANT WEB + APP --}}
                    <div class="form-check width-100 mb-2">
                        <input type="checkbox" class="form-check-inline" id="isMaintenanceRestaurant">
                        <label class="col-7 control-label" for="isMaintenanceRestaurant">
                            {{ trans('lang.enable_maintenance_mode_restaurant') }}
                        </label>
                    </div>

                    {{-- 3) DRIVER WEB + APP --}}
                    <div class="form-check width-100 mb-2">
                        <input type="checkbox" class="form-check-inline" id="isMaintenanceDriver">
                        <label class="col-7 control-label" for="isMaintenanceDriver">
                            {{ trans('lang.enable_maintenance_mode_driver_app') }}
                        </label>
                    </div>

                    <hr>

                    {{-- Optional message --}}
                    <div class="form-group mt-3">
                        <label style="font-weight:600;">Maintenance Message</label>
                        <input type="text" class="form-control" id="maintenanceMessage"
                               placeholder="System maintenance. Please try again later.">
                        <small class="text-muted">
                            This message can be shown on Customer/Restaurant Web & Apps.
                        </small>
                    </div>
                </fieldset>
            </div>
        </div>
    </div>

    <div class="form-group col-12 text-center btm-btn">
        <button type="button" class="btn btn-primary edit-setting-btn">
            <i class="fa fa-save"></i> {{ trans('lang.save') }}
        </button>

        <a href="{{ url('/dashboard') }}" class="btn btn-default">
            <i class="fa fa-undo"></i> {{ trans('lang.cancel') }}
        </a>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // Firestore
    var database = firebase.firestore();

    // ✅ ONE SOURCE OF TRUTH
    // Path: settings/appConfig
    var refGlobal = database.collection('settings').doc('appConfig');

    const $customer   = $('#isMaintenanceCustomer');
    const $restaurant = $('#isMaintenanceRestaurant');
    const $driver     = $('#isMaintenanceDriver');
    const $message    = $('#maintenanceMessage');
    const $saveBtn    = $('.edit-setting-btn');

    function showOverlay(show){
        if ($('.page-overlay').length) {
            show ? $(".page-overlay").show() : $(".page-overlay").hide();
        }
    }

    $(document).ready(function () {
        showOverlay(true);
        $saveBtn.prop('disabled', true);

        refGlobal.get().then((doc) => {
            if (doc.exists) {
                const data = doc.data() || {};

                // ✅ load values safely (default false)
                $customer.prop('checked',   data.Customer_web === true || data.customerApp === true);
                $restaurant.prop('checked', data.Restaurant_web === true || data.restaurantApp === true);
                $driver.prop('checked',     data.Driver_web === true || data.driverApp === true);

                // optional message
                if (typeof data.maintenance_message === 'string') {
                    $message.val(data.maintenance_message);
                }
            }
        }).catch((err) => {
            console.error('Error loading appConfig:', err);
            if (typeof toastr !== 'undefined') toastr.error("Failed to load Maintenance settings");
        }).finally(() => {
            $saveBtn.prop('disabled', false);
            showOverlay(false);
        });
    });

    $saveBtn.on('click', function () {
        showOverlay(true);
        $saveBtn.prop('disabled', true);

        const customerOn   = $customer.is(':checked');
        const restaurantOn = $restaurant.is(':checked');
        const driverOn     = $driver.is(':checked');

        // ✅ maintenance_mode ON if ANY platform is ON
        const maintenanceMode = customerOn || restaurantOn || driverOn;

        // ✅ ALWAYS write all fields together (prevents mismatch)
        const payload = {
            Customer_web: customerOn,
            customerApp: customerOn,

            Restaurant_web: restaurantOn,
            restaurantApp: restaurantOn,

            Driver_web: driverOn,
            driverApp: driverOn,

            maintenance_mode: maintenanceMode,

            maintenance_message: ($message.val() || "System maintenance. Please try again later.").trim()
        };

        refGlobal.set(payload, { merge: true })
            .then(() => {
                if (typeof toastr !== 'undefined') toastr.success("Maintenance settings saved");
            })
            .catch((err) => {
                console.error('Error saving appConfig:', err);
                if (typeof toastr !== 'undefined') toastr.error("Failed to save Maintenance settings");
            })
            .finally(() => {
                $saveBtn.prop('disabled', false);
                showOverlay(false);
            });
    });
</script>
@endsection
