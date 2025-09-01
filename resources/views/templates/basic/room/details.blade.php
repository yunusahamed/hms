@extends($activeTemplate . 'layouts.frontend')
@section('content')
    @php
        $userDate = session()->get('users_date');
    @endphp
    <section class="section">
        <div class="container">
            <div class="row g-4 justify-content-center">
                <div class="col-lg-8">
                    <div class="room-details-head">
                        <div>
                            <h2 class="title">{{ __($roomType->name) }}</h2>
                            <div class="d-flex justify-content-center flex-wrap gap-3">
                                <span>@lang('Adult')   {{ $roomType->total_adult }}</span>
                                <span>@lang('Child')   {{ $roomType->total_child }}</span>
                            </div>
                        </div>

                        <div>
                            <h2 class="text--base fare" id="base-fare">{{ showAmount($roomType->fare) }}</h2>
                            <span class="text--small">+{{ gs()->tax }}% {{ __(gs()->tax_name) }}</span>
                            <span class="text--base text-sm"> / @lang('Night')</span>
                            <div id="surf-surcharge" class="text--small text--warning" style="display: none;">
                                +<span id="surcharge-amount"></span> @lang('Surf Surcharge Included')
                            </div>
                        </div>
                    </div>

                    <div class="room-details-thumb-slider">
                        @foreach ($roomType->images as $roomTypeImage)
                            <div class="single-slide">
                                <div class="room-details-thumb">
                                    <img alt="image"
                                        src="{{ getImage(getFilePath('roomTypeImage') . '/' . $roomTypeImage->image, getFileSize('roomTypeImage')) }}">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($roomType->images->count() > 1)
                        <div class="room-details-nav-slider mt-4">
                            @foreach ($roomType->images as $roomTypeImage)
                                <div class="single-slide">
                                    <div class="room-details-nav-thumb">
                                        <img alt="image"
                                            src="{{ getImage(getFilePath('roomTypeImage') . '/' . $roomTypeImage->image, getFileSize('roomTypeImage')) }}">
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="room-details-card mt-5">
                        <h5 class="title">@lang('Description')</h5>
                        <div class="body"> @php echo $roomType->description;@endphp </div>
                    </div>

                    <div class="room-details-card mt-4">
                        <h5 class="title">@lang('Check-In Time & Checkout Time')</h5>
                        <div class="body">
                            <div class="d-inline-flex flex-md-row flex-column gap-md-5 flex-wrap gap-3">
                                <span class="me-2">
                                    <i class="las la-door-closed"></i> @lang('Check-In'):
                                    {{ showDateTime(gs()->checkin_time, 'H:i A') }}
                                </span>
                                <span class="me-2">
                                    <i class="las la-door-open"></i> @lang('Checkout'):
                                    {{ showDateTime(gs()->checkout_time, 'H:i A') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="room-details-card mt-4">
                        <h5 class="title">@lang('Cancellation Policy')</h5>
                        <div class="body">
                            @if ($roomType->cancellation_fee == 0)
                                <span> <i class="las la-check-double"></i> @lang('Free Cancellation')</span>
                            @else
                                <h5 class="text-center">@lang('Cancellation Fee') {{ showAmount($roomType->cancellation_fee) }} /
                                    @lang('Night')</h5>
                            @endif
                            <div class="mt-2">@php echo $roomType->cancellation_policy; @endphp</div>
                        </div>
                    </div>

                    @if ($roomType->amenities->count())
                        <div class="room-details-card mt-4">
                            <h5 class="title">@lang('Amenities')</h5>
                            <div class="body">
                                <div class="d-inline-flex flex-md-row flex-column gap-md-5 flex-wrap gap-3">
                                    @foreach ($roomType->amenities as $amenity)
                                        <span class="me-2">
                                            @php echo $amenity->icon @endphp
                                            {{ __($amenity->title) }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($roomType->facilities->count())
                        <div class="room-details-card mt-4">
                            <h5 class="title">@lang('Facilities')</h5>
                            <div class="body">
                                <div class="d-inline-flex flex-md-row flex-column gap-md-5 flex-wrap gap-3">
                                    @foreach ($roomType->facilities as $facility)
                                        <span class="me-2">
                                            @php echo $facility->icon @endphp
                                            {{ __($facility->title) }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($roomType->beds)
                        <div class="room-details-card mt-4">
                            <h5 class="title">@lang('Beds')</h5>
                            <div class="body">
                                <div class="d-inline-flex flex-md-row flex-column gap-md-5 flex-wrap gap-3">
                                    @foreach ($roomType->beds as $bed)
                                        <span class="me-2"><i class="las la-check-double"></i> {{ __($bed) }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="room-details-card mt-4" id="forecast-wave-data-section" style="display: none;">
                        <div class="wave-data-container">

                            <h5 class="title my-3 text-primary">@lang('3-Day Surf Forecast Data')</h5>
                            <table class="table table-striped table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col"></th>
                                        <th scope="col" id="forecast-day1-date"></th>
                                        <th scope="col" id="forecast-day2-date"></th>
                                        <th scope="col" id="forecast-day3-date"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th scope="row">@lang('Highest Wave Height')</th>
                                        <td id="forecast-day1-high"></td>
                                        <td id="forecast-day2-high"></td>
                                        <td id="forecast-day3-high"></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">@lang('Lowest Wave Height')</th>
                                        <td id="forecast-day1-low"></td>
                                        <td id="forecast-day2-low"></td>
                                        <td id="forecast-day3-low"></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">@lang('Average Wave Height')</th>
                                        <td id="forecast-day1-avg"></td>
                                        <td id="forecast-day2-avg"></td>
                                        <td id="forecast-day3-avg"></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">@lang('Suitable for Surfing')</th>
                                        <td>
                                            <span id="forecast-day1-surf-suitability" class="suitability-badge"></span>
                                            <span id="forecast-day1-surf-details" class="ms-2 text-muted"
                                                data-bs-toggle="tooltip" data-bs-placement="top" title="Loading details...">
                                                <i class="fas fa-info-circle"></i>
                                            </span>
                                        </td>
                                        <td>
                                            <span id="forecast-day2-surf-suitability" class="suitability-badge"></span>
                                            <span id="forecast-day2-surf-details" class="ms-2 text-muted"
                                                data-bs-toggle="tooltip" data-bs-placement="top" title="Loading details...">
                                                <i class="fas fa-info-circle"></i>
                                            </span>
                                        </td>
                                        <td>
                                            <span id="forecast-day3-surf-suitability" class="suitability-badge"></span>
                                            <span id="forecast-day3-surf-details" class="ms-2 text-muted"
                                                data-bs-toggle="tooltip" data-bs-placement="top"
                                                title="Loading details...">
                                                <i class="fas fa-info-circle"></i>
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <div class="mt-3">
                                <h6>@lang('Share Forecast')</h6>
                                <div class="input-group">
                                    <input type="email" class="form-control" id="share-email"
                                        placeholder="@lang('Enter your email')">
                                    <button class="btn btn--base" id="share-forecast-btn"
                                        type="button">@lang('Send Forecast')</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <input form="confirmation-form" hidden name="room_type_id" type="text"
                        value="{{ $roomType->id }}">
                    <div class="room-booking-sidebar">
                        <div class="room-booking-widget">
                            <div class="room-booking-widget__body mt-0">
                                <div class="mb-3">
                                    <label class="fw-bold">@lang('Check-In')</label>
                                    <div class="custom-icon-field">
                                        <input autocomplete="off" class="check-in-date form--control"
                                            data-date-format="mm/dd/yyyy" data-language="en"
                                            data-multiple-dates-separator=" - " data-position='top left'
                                            data-range="false" form="confirmation-form" name="check_in"
                                            placeholder="@lang('Month/Date/Year')" type="text">
                                        <i class="fas fa-calendar-alt"></i>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="fw-bold">@lang('Check-Out')</label>
                                    <div class="custom-icon-field">
                                        <input autocomplete="off" class="check-out-date form--control"
                                            data-date-format="mm/dd/yyyy" data-language="en"
                                            data-multiple-dates-separator=" - " data-position='top left'
                                            data-range="false" form="confirmation-form" name="check_out"
                                            placeholder="@lang('Month/Date/Year')" type="text">
                                        <i class="fas fa-calendar-alt"></i>
                                    </div>
                                    <div class="bookingLimitationMsg text--warning"></div>
                                </div>

                                <div class="mb-3">
                                    <label class="fw-bold">@lang('Rooms')</label>
                                    <input class="form--control" form="confirmation-form" name="number_of_rooms"
                                        placeholder="@lang('Number of Rooms')" required type="number">
                                </div>

                                <div class="room-booking-widget__body">
                                    <ul class="room-booking-widget-list"></ul>
                                    <button class="btn btn--base w-100 confirmationBtn booking"
                                        data-action="{{ route('request.booking') }}" data-question="@lang('Are your sure, you want to book this room?')"
                                        type="button">@lang('SEND BOOKING REQUEST')</button>
                                </div>

                                <div class="wave-data-section mt-5" id="today-wave-data-section" style="display: none;">
                                    <h5 class="title mb-4">@lang('Predicted Surf Data')</h5>
                                    <p class="text-muted small">* @lang('All shown surf data predictions may not be accurate as conditions can change. This feature is still experimental')</p>
                                    <div class="wave-data-container">
                                        <h6 id="today-wave-data-title" class="my-3 text-primary"></h6>
                                        <table class="table table-striped table-bordered">
                                            <tbody>
                                                <tr>
                                                    <th scope="row">@lang('Highest Wave Height')</th>
                                                    <td id="today-high-wave"></td>
                                                </tr>
                                                <tr>
                                                    <th scope="row">@lang('Lowest Wave Height')</th>
                                                    <td id="today-low-wave"></td>
                                                </tr>
                                                <tr>
                                                    <th scope="row">@lang('Average Wave Height')</th>
                                                    <td id="today-avg-wave"></td>
                                                </tr>
                                                <tr>
                                                    <th scope="row">@lang('Suitable for Surfing')</th>
                                                    <td>
                                                        <span id="today-surf-suitability"
                                                            class="suitability-badge"></span>
                                                        <span id="today-surf-details" class="ms-2 text-muted"
                                                            data-bs-toggle="tooltip" data-bs-placement="top"
                                                            title="Loading details...">
                                                            <i class="fas fa-info-circle"></i>
                                                        </span>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <x-confirmation-modal />
@endsection

@push('style')
    <style>
        #confirmationModal button {
            padding: 0.375rem 0.625rem;
            font-size: 0.875rem;
        }

        .wave-data-container {
            margin-bottom: 20px;
        }

        .suitability-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.9em;
        }

        .suitability-badge.yes {
            background-color: #28a745;
            color: white;
        }

        .suitability-badge.no {
            background-color: #dc3545;
            color: white;
        }

        .suitability-badge.unknown {
            background-color: #6c757d;
            color: white;
        }

        .text-primary {
            color: #007bff !important;
        }

        .wave-data-item {
            margin-bottom: 10px;
            font-size: 0.95rem;
        }

        .wave-data-item strong {
            font-weight: 600;
            margin-right: 5px;
        }

        .text--warning {
            color: #ffc107;
        }
    </style>
@endpush

@push('script-lib')
    <script src="{{ asset($activeTemplateTrue . 'js/datepicker.min.js') }}"></script>
    <script src="{{ asset($activeTemplateTrue . 'js/datepicker.en.js') }}"></script>
@endpush

@push('script')
    <script>
        (function($) {
            "use strict";
            let maxRoomBookingLimit = 0;
            let btnRequest = $('.confirmationBtn');
            btnRequest.attr('disabled', true);
            let waveDataCache = null;

            $('.booking').on('click', function() {
                let minCheckIn = $('[name=check_in]').val();
                let maxCheckOut = $('[name=check_out]').val();
                if (minCheckIn >= maxCheckOut) {
                    notify('error', 'Check-in date must be earlier than check-out date!');
                    $(this).removeClass('confirmationBtn');
                } else {
                    $(this).addClass('confirmationBtn');
                }
            });

            var datepicker1 = $('.check-in-date').datepicker({
                autoClose: true
            });
            var datepicker2 = $('.check-out-date').datepicker({
                autoClose: true
            });

            @isset($userDate)
                var checkIn = @json($userDate['checkin']);
                var checkout = @json($userDate['check_out']);
                datepicker1.data('datepicker').selectDate(new Date(checkIn));
                datepicker2.data('datepicker').selectDate(new Date(checkout));
                getAvaliableRooms();
                getWaveData();
            @endisset

            $('.check-in-date').on('focusout', function() {

                getAvaliableRooms();
            });

            $('.check-out-date').on('focusout', function() {
                getAvaliableRooms();
                getWaveData();
            });

            function getAvaliableRooms() {
                let data = {};
                data.check_in = $('input[name=check_in]').val();
                data.check_out = $('input[name=check_out]').val();
                data.room_type_id = $('input[name=room_type_id]').val();

                $('[name=number_of_rooms]').val('');

                if (!data.check_in || !data.check_out) {
                    return;
                }

                $.ajax({
                    type: "get",
                    url: "{{ route('room.available.search') }}",
                    data: data,
                    success: function(response) {
                        let messageBox = $('.bookingLimitationMsg');
                        if (response.success) {
                            maxRoomBookingLimit = response.success;
                            messageBox.text(response.success + ' Rooms Available');
                            btnRequest.removeAttr('disabled');
                        } else {
                            notify('error', response.error);
                            messageBox.empty();
                            btnRequest.attr('disabled', true);
                        }
                    }
                });
            }

            function getWaveData() {
                const checkInDate = $('input[name="check_in"]').val();
                if (!checkInDate) {
                    notify('error', 'Please enter a check-in date');
                    return;
                }

                $.ajax({
                    type: 'GET',
                    url: '{{ route('wave.data.get') }}',
                    data: {
                        checkInDate
                    },
                    success: function(response) {
                        if (response.success) {
                            waveDataCache = response.success;
                            displayWaveData(response.success, checkInDate);
                            updateRoomPricing(response.success);
                        } else {
                            notify('error', response.error || 'Unknown error occurred');
                        }
                    },
                    error: function(xhr) {
                        notify('error', 'Failed to fetch wave data: ' + (xhr.responseJSON?.error ||
                            'Server error'));
                    }
                });
            }

            function displayWaveData(waveData, checkInDate) {
                $('#today-wave-data-section, #forecast-wave-data-section').show();

                // Today's data
                $('#today-wave-data-title').text(`${checkInDate} Surf Data`);
                $('#today-high-wave').text(waveData.today.high);
                $('#today-low-wave').text(waveData.today.low);
                $('#today-avg-wave').text(waveData.today.avg);
                updateSuitability('#today-surf-suitability', waveData.today.suitable);
                updateDetails('#today-surf-details', waveData.today.details);

                // Forecast data
                waveData.forecast.forEach((day, index) => {
                    const dayNum = index + 1;
                    $(`#forecast-day${dayNum}-date`).text(day.date);
                    $(`#forecast-day${dayNum}-high`).text(day.high);
                    $(`#forecast-day${dayNum}-low`).text(day.low);
                    $(`#forecast-day${dayNum}-avg`).text(day.avg);
                    updateSuitability(`#forecast-day${dayNum}-surf-suitability`, day.suitable);
                    updateDetails(`#forecast-day${dayNum}-surf-details`, day.details);
                });

                $('[data-bs-toggle="tooltip"]').tooltip();
            }

            function updateSuitability(selector, suitable) {
                const $element = $(selector);
                $element.text(suitable);
                $element.removeClass('yes no unknown');
                $element.addClass(suitable.toLowerCase());
            }

            function updateDetails(selector, details) {
                const $element = $(selector);
                $element.attr('data-bs-original-title', details || 'No additional details');
            }

            function updateRoomPricing(waveData) {
                const checkInDate = $('input[name="check_in"]').val();
                const checkOutDate = $('input[name="check_out"]').val();
                if (!checkInDate || !checkOutDate) return;

                const start = new Date(checkInDate);
                const end = new Date(checkOutDate);
                const nights = Math.floor((end - start) / (1000 * 60 * 60 * 24)); // number of nights

                if (nights <= 0) return;

                let totalSurcharge = 0;

                // Create an array of waveData for just the days the guest is actually staying
                const stayDays = [waveData.today, ...waveData.forecast.slice(0, nights - 1)];

                stayDays.forEach(day => {
                    if (day.suitable === 'Yes') {
                        totalSurcharge += waveData.surcharge;
                    }
                });

                const baseFare = {{ $roomType->fare }};

                const surchargePerNight = totalSurcharge / nights;
                const adjustedFarePerNight = baseFare + surchargePerNight;

                if (totalSurcharge > 0) {
                    $('#base-fare').text(adjustedFarePerNight.toFixed(2));
                    $('#surcharge-amount').text(totalSurcharge.toFixed(2));
                    $('#surf-surcharge').show();
                } else {
                    $('#base-fare').text(baseFare.toFixed(2));
                    $('#surf-surcharge').hide();
                }

                // Optional debugging logs:
                console.log({ nights, totalSurcharge, surchargePerNight, adjustedFarePerNight });
            }


            // Share forecast javaascript function
            $('#share-forecast-btn').on('click', function() {
                const email = $('#share-email').val();
                if (!email || !/\S+@\S+\.\S+/.test(email)) {
                    notify('error', 'Please enter a valid email address');
                    return;
                }

                if (!waveDataCache) {
                    notify('error', 'No wave data available to share');
                    return;
                }

                $.ajax({
                    type: 'POST',
                    url: '{{ route('wave.data.share') }}',
                    data: {
                        email: email,
                        waveData: waveDataCache,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        notify('success', response.message || 'Forecast shared successfully!');
                        $('#share-email').val('');
                    },
                    error: function(xhr) {
                        notify('error', 'Failed to share forecast: ' + (xhr.responseJSON?.error ||
                            'Server error'));
                    }
                });
            });

            function notify(type, message) {
                console.log(`${type.toUpperCase()}: ${message}`); // Replace with your notification system
            }

            $('[name=number_of_rooms]').on('input', function() {
                $('.confirmationBtn').attr('disabled', false);
                if ($(this).val() > maxRoomBookingLimit) {
                    btnRequest.attr('disabled', true);
                    notify('error', "Number of rooms can't be greater than maximum allowed room");
                }
            });

            $('.form--control').on('keypress', function(e) {
                if (e.keyCode == 13) {
                    e.preventDefault();
                    btnRequest.click();
                }
            });
        })(jQuery);
    </script>
@endpush
