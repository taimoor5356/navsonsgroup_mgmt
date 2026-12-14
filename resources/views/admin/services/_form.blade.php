{{-- Styles live inline here rather than in a "_styles" section: the pages that
     include this form (create/edit) define their own _styles section first, and
     Blade keeps only the first definition, so a section here was silently dropped. --}}
    <style>
        #brandList {
            border-radius: 0 0 .375rem .375rem; /* rounded bottom corners */
        }
        #brandList .list-group-item {
            cursor: pointer;
        }
        #brandList .list-group-item:hover {
            background-color: #f1f1f1;
        }
        #vehicle-brand-name {
            text-align: left !important;
        }
        .form-control {
            text-align: left;
        }
        .readonly-field {
            background-color: #f5f5f9;
        }
        .form-section-title {
            text-transform: uppercase;
            font-size: .8125rem;
            font-weight: 600;
            letter-spacing: .02em;
            color: #6c757d;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: .5rem;
            margin-bottom: .25rem;
        }
        .form-section-title:not(:first-child) {
            margin-top: .5rem;
        }
        .camera-stage {
            position: relative;
        }
        .plate-guide {
            position: absolute;
            border: 3px solid #71dd37;
            border-radius: .375rem;
            box-shadow: 0 0 0 9999px rgba(0, 0, 0, .45);
            pointer-events: none;
        }
        .plate-guide span {
            position: absolute;
            left: 0;
            right: 0;
            top: calc(100% + .25rem);
            color: #fff;
            font-size: .8125rem;
            text-shadow: 0 1px 2px #000;
        }
        .camera-stage-clip {
            overflow: hidden;
            border-radius: .375rem;
        }
        .picker-toggle {
            cursor: pointer;
        }
        .picker-toggle:hover i {
            color: #696cff;
        }
        .color-picker-menu {
            min-width: 18rem;
            max-height: 60vh;
            overflow-y: auto;
        }
        .color-picker-menu.show {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: .125rem;
        }
        .color-option {
            display: flex;
            align-items: center;
            gap: .625rem;
            border-radius: .375rem;
            padding: .375rem .5rem;
        }
        .color-option.selected,
        .year-option.selected {
            background-color: rgba(105, 108, 255, .16);
            color: #696cff;
            font-weight: 600;
        }
        .color-swatch {
            /* A real colour box, big enough to choose by sight alone. */
            width: 1.75rem;
            height: 1.75rem;
            border-radius: .25rem;
            border: 1px solid rgba(0, 0, 0, .3);
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .35);
            flex-shrink: 0;
        }
        .year-picker-menu {
            width: 16rem;
        }
        .year-picker-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: .375rem;
        }
        .year-option {
            border: 0;
            background: transparent;
            border-radius: .375rem;
            padding: .45rem 0;
            color: inherit;
        }
        .year-option:hover {
            background-color: rgba(67, 89, 113, .08);
        }
        .existing-pic-preview,
        .payment-screenshot-preview {
            display: block;
            max-height: 90px;
            border-radius: .375rem;
            margin-bottom: .5rem;
            border: 1px solid #e0e0e0;
        }
    </style>
<div class="row">
    @php
        $diesel = 0;
        $polish = 0;
        $vaccum = 0;
        $serviceTypeId = 0;
        $charges = 0;
        $discountType = 'amount';
        $discountValue = 0;
        $discountAmount = 0;
        $discountReason = '';
        $collectedAmount = 0;
        $overtime = 0;
        $paymentModeId = 0;
        $vehicleBrandId = '';
        $vehicleBrandName = '';
        $vehicleId = '';
        $vehicleName = '';
        $vehicleCategoryId = '';
        $registrationNumber = '';
        $currentUserId = '';
        $color = '';
        $modelYear = '';
        $cnicNumber = '';
        $vehiclePicPath = '';
        $userPicPath = '';
        $cnicPicPath = '';
        if (isset($record)) {
            // These come straight off the service row and must populate regardless of
            // whether the linked vehicle catalog entry resolved below.
            $diesel = $record->diesel;
            $polish = $record->polish;
            $vaccum = $record->vaccum;
            $serviceTypeId = $record->service_type_id;
            $charges = $record->charges;
            $discountType = $record->discount_type ?? 'amount';
            $discountValue = $record->discount_value ?? $record->discount;
            $discountAmount = $record->discount;
            $discountReason = $record->discount_reason;
            $collectedAmount = $record->collected_amount;
            $overtime = $record->overtime;
            $paymentModeId = $record->payment_mode_id;
            $paymentStatus = $record->payment_status;
            $currentUserId = $record->user_vehicle?->user_id;
            $registrationNumber = $record->user_vehicle?->registration_number;
            // These live directly on user_vehicles (per-registration, not the shared
            // vehicle/user catalog rows), so they don't depend on the vehicle relation either.
            $color = $record->user_vehicle?->color;
            $modelYear = $record->user_vehicle?->model_year;
            $cnicNumber = $record->user_vehicle?->cnic_number;
            $vehiclePicPath = $record->user_vehicle?->vehicle_pic;
            $userPicPath = $record->user_vehicle?->user_pic;
            $cnicPicPath = $record->user_vehicle?->cnic_pic;

            if (isset($record->user_vehicle?->vehicle)) {
                $vehicleBrandId = $record->user_vehicle?->vehicle?->brand?->id;
                $vehicleBrandName = $record->user_vehicle?->vehicle?->brand?->name;
                $vehicleId = $record->user_vehicle?->vehicle?->id;
                $vehicleName = $record->user_vehicle?->vehicle?->name;
                $vehicleCategoryId = $record->user_vehicle?->vehicle?->vehicle_category_id;
            }
        }
    @endphp
    <input type="hidden" id="current-user-id" name="current_user_id" value="{{ $currentUserId }}">
    <div class="col-12">
        <h6 class="form-section-title">Vehicle Details</h6>
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label" for="vehicle-registration-number">Vehicle Registration Number</label>
        <div class="input-group input-group-merge mb-1">
            <!-- Left Icon -->
            <span id="vehicle-registration-number2" class="input-group-text">
                <i class="bx bx-file"></i>
            </span>

            <!-- Input Field -->
            <input type="text" name="vehicle_registration_number"
                value="{{ old('vehicle_registration_number', isset($record) ? $registrationNumber : '') }}"
                class="form-control"
                id="vehicle-registration-number"
                placeholder="Enter Vehicle Registration Number"
                aria-label="va-123"
                aria-describedby="vehicle-registration-number2" required>

            <!-- Scan number plate with the camera -->
            <a href="#" id="scan-plate-btn" class="input-group-text" title="Scan number plate">
                <i class="bx bx-scan"></i>
            </a>

            <!-- Right Search Icon -->
            <a href="#" id="search-vehicle" class="input-group-text bg-primary">
                <i class="bx bx-search text-white search-button search-icon"></i>
                <i class="bx bx-loader text-dark search-button loader-icon d-none"></i>
            </a>
        </div>
        <div class="small d-none mb-1" id="plate-ocr-status"></div>
        <div class="alert alert-danger py-2 px-3 small d-none mb-1" id="recent-service-warning" role="alert"></div>
        <div class="small d-none mb-1" id="plate-suggestions"></div>
        <div class="small d-none mb-1" id="plate-debug-wrap">
            <a href="#" id="plate-debug-toggle">What did the scanner see?</a>
            <div class="d-none border rounded p-2 mt-1" id="plate-debug"></div>
        </div>
        <input type="file" id="plate-photo-input" class="d-none" accept="image/*" capture="environment">
        <small class="bg-danger text-white rounded p-1 pending-amount d-none">Pending Amount:</small>
    </div>
    <div class="mb-3 col-md-6 col-12 position-relative">
        <label class="form-label" for="vehicle-brand-name">Vehicle Brand Name</label>
        <div class="input-group input-group-merge">
            <span id="vehicle-brand-name2" class="input-group-text"><i class="bx bx-car"></i></span>
            <input type="text" name="vehicle_brand_name"
                value="{{ old('vehicle_brand_name', isset($record) ? $vehicleBrandName : '') }}"
                class="form-control hidden-input"
                id="vehicle-brand-name"
                placeholder="Enter Vehicle Brand Name"
                autocomplete="off" style="text-align: left;" required>
            <input type="hidden" id="vehicle-brand-id" name="vehicle_brand_id" value="{{ old('vehicle_brand_id', isset($record) ? $vehicleBrandId : '') }}">
        </div>

        <!-- Suggestions dropdown -->
        <ul id="vehicle-brand-suggestions"
            class="list-group position-absolute w-100"
            style="z-index:1000; max-height:200px; overflow-y:auto; background-color: white; display: none;">
        </ul>
    </div>
    <div class="mb-3 col-md-6 col-12 position-relative">
        <label class="form-label" for="vehicle-name">Vehicle Model Name</label>
        <div class="input-group input-group-merge">
            <span id="vehicle-name2" class="input-group-text"><i class="bx bx-car"></i></span>
            <input type="text" name="vehicle_name"
                value="{{ old('vehicle_name', isset($record) ? $vehicleName : '') }}"
                class="form-control hidden-input"
                id="vehicle-name"
                placeholder="Enter Vehicle Name"
                autocomplete="off" style="text-align: left;" required>
            <input type="hidden" id="vehicle-id" name="vehicle_id" value="{{ old('vehicle_id', isset($record) ? $vehicleId : '') }}">
        </div>

        <!-- Suggestions dropdown -->
        <ul id="vehicle-suggestions"
            class="list-group position-absolute w-100"
            style="z-index:1000; max-height:200px; overflow-y:auto; background-color: white; display: none;">
        </ul>
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label" for="vehicle-category">Vehicle Category</label>
        <div class="input-group input-group-merge">
            <span class="input-group-text"><i class="bx bx-car"></i></span>
            <select name="vehicle_category_id" id="vehicle-category" class="form-control" required>
                <option value="" selected disabled>Select Vehicle Category</option>
                @foreach (($categories ?? \App\Models\VehicleCategory::orderBy('id')->get()) as $category)
                    <option value="{{$category->id}}" {{ old('vehicle_category_id', isset($record) ? $vehicleCategoryId : '') == $category->id ? 'selected' : '' }}>{{$category->name}}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label" for="color">Color</label>
        @php
            $vehicleColors = [
                'White' => '#ffffff',
                'Pearl White' => 'linear-gradient(135deg, #ffffff, #ece6da)',
                'Silver' => 'linear-gradient(135deg, #e8e8e8, #a9a9a9)',
                'Grey' => '#808080',
                'Gunmetal' => '#4a4f55',
                'Black' => '#111111',
                'Red' => '#d32f2f',
                'Maroon' => '#7b1c2b',
                'Blue' => '#1e5bc6',
                'Navy Blue' => '#1b2a5c',
                'Sky Blue' => '#7cc4ef',
                'Green' => '#2e7d32',
                'Golden' => 'linear-gradient(135deg, #f3d77a, #b8860b)',
                'Champagne' => 'linear-gradient(135deg, #f1e3c6, #cdb88f)',
                'Beige' => '#d8c8a8',
                'Brown' => '#6d4c32',
                'Bronze' => 'linear-gradient(135deg, #cd8f52, #8c5a2b)',
                'Yellow' => '#fbc02d',
                'Orange' => '#f57c00',
                'Pink' => '#ec6fa8',
                'Purple' => '#6a3d9a',
            ];
        @endphp
        <div class="input-group input-group-merge">
            <button type="button" class="input-group-text picker-toggle" id="color-picker-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Choose color">
                <i class="bx bx-palette"></i>
            </button>
            <div class="dropdown-menu p-2 color-picker-menu" aria-labelledby="color-picker-toggle">
                @foreach ($vehicleColors as $colorName => $swatch)
                    <button type="button" class="dropdown-item color-option" data-color="{{ $colorName }}">
                        <span class="color-swatch" style="background: {{ $swatch }};"></span>{{ $colorName }}
                    </button>
                @endforeach
            </div>
            <input type="text" name="color" value="{{ old('color', isset($record) ? $color : '') }}" id="color" class="form-control" placeholder="Enter Vehicle Color">
        </div>
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label" for="model-year">Model Year</label>
        <div class="input-group input-group-merge">
            <button type="button" class="input-group-text picker-toggle" id="year-picker-toggle" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="Choose year">
                <i class="bx bx-calendar"></i>
            </button>
            <div class="dropdown-menu p-2 year-picker-menu" aria-labelledby="year-picker-toggle">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-2" id="year-picker-prev" title="Older years"><i class="bx bx-chevron-left"></i></button>
                    <strong id="year-picker-range"></strong>
                    <button type="button" class="btn btn-sm btn-outline-secondary px-2" id="year-picker-next" title="Newer years"><i class="bx bx-chevron-right"></i></button>
                </div>
                <div class="year-picker-grid" id="year-picker-grid"></div>
            </div>
            <input type="text" name="model_year" value="{{ old('model_year', isset($record) ? $modelYear : '') }}" id="model-year" class="form-control" placeholder="e.g. 2021" maxlength="8">
        </div>
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label" for="vehicle-pic">Vehicle Photo</label>
        @if (isset($record) && $vehiclePicPath)
            <img src="{{ asset('storage/' . $vehiclePicPath) }}" class="existing-pic-preview" alt="Current vehicle photo">
        @endif
        {{-- Plain photo upload (opens the rear camera on phones). Plates are
             scanned with the button next to the registration number. --}}
        <input type="file" name="vehicle_pic" id="vehicle-pic" class="form-control" accept="image/png,image/jpeg,image/jpg" capture="environment">
    </div>

    <div class="col-12">
        <h6 class="form-section-title">Pricing</h6>
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label d-flex justify-content-between align-items-center" for="service_type">
            <div>
                Select Service Type
            </div>
            <div>
                <input type="checkbox" name="diesel" id="diesel-checkbox" class="mt-1" {{ old('diesel', isset($record) ? $diesel : 0) == 1 ? 'checked' : '' }}> Diesel
            </div>
            <div>
                <input type="checkbox" name="polish" id="polish-checkbox" class="mt-1" {{ old('polish', isset($record) ? $polish : 0) == 1 ? 'checked' : '' }}> Polish
            </div>
            <div>
                <input type="checkbox" name="vaccum" id="vaccum-checkbox" class="mt-1" {{ old('vaccum', isset($record) ? $vaccum : 0) == 1 ? 'checked' : '' }}> Vacuum
            </div>
        </label>
        <div class="input-group input-group-merge">
            <select name="service_type" id="service_type" class="form-control hidden-input" required>
                <option value="" selected disabled>Select Service Type</option>
                @foreach (($serviceTypes ?? \App\Models\ServiceType::get(['id','name'])) as $serviceType)
                    <option value="{{$serviceType->id}}" {{ old('service_type', isset($record) ? $serviceTypeId : '') == $serviceType->id ? 'selected' : '' }}>{{$serviceType->name}}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label d-flex justify-content-between align-items-center" for="charges">
            <div>
                Charges <small class="text-muted">(auto-calculated)</small>
            </div>
            <div>
                <input type="checkbox" name="overtime" class="mt-1" {{ old('overtime', isset($record) ? $overtime : 0) == 1 ? 'checked' : '' }}> OverTime
            </div>
        </label>
        <div class="input-group input-group-merge">
            <span class="input-group-text"><i class="bx bx-money"></i></span>
            <input type="number" name="charges" value="{{isset($record) ? $charges : 0}}" id="charges" class="form-control readonly-field" placeholder="Select service type / add-ons" aria-label="1000" aria-describedby="charges2" readonly>
        </div>
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label" for="discount-value-percent">Discount</label>
        @php
            $fixedDiscounts = [10, 20, 25, 30, 35, 40, 45, 50];
            $isPercentDiscount = isset($record) && $discountType === 'percent';
            $selectedDiscountPercent = ($isPercentDiscount && in_array((int) $discountValue, $fixedDiscounts))
                ? (int) $discountValue
                : 0;
        @endphp
        <div class="input-group input-group-merge">
            <select name="discount_type" id="discount-type" class="form-control hidden-input" style="max-width: 100px; flex: 0 0 100px;">
                <option value="amount" {{ old('discount_type', isset($record) ? $discountType : 'amount') == 'amount' ? 'selected' : '' }}>Rs.</option>
                <option value="percent" {{ old('discount_type', isset($record) ? $discountType : 'amount') == 'percent' ? 'selected' : '' }}>%</option>
            </select>
            <select name="discount_value" id="discount-value-percent" class="form-control hidden-input {{ old('discount_type', isset($record) ? $discountType : 'amount') == 'percent' ? '' : 'd-none' }}">
                <option value="0" {{ old('discount_value', isset($record) ? $selectedDiscountPercent : 0) == 0 ? 'selected' : '' }}>No Discount</option>
                @foreach ($fixedDiscounts as $percent)
                    <option value="{{ $percent }}" {{ old('discount_value', isset($record) ? $selectedDiscountPercent : 0) == $percent ? 'selected' : '' }}>{{ $percent }}%</option>
                @endforeach
            </select>
            <input type="number" step="0.01" min="0" name="discount_value" value="{{ old('discount_value', isset($record) && !$isPercentDiscount ? $discountValue : '') }}" id="discount-value-amount" class="form-control hidden-input {{ old('discount_type', isset($record) ? $discountType : 'amount') == 'percent' ? 'd-none' : '' }}" placeholder="Enter Discount Amount" aria-label="100">
        </div>
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label" for="discount-amount">Discount Amount <small class="text-muted">(auto-calculated)</small></label>
        <div class="input-group input-group-merge">
            <span class="input-group-text"><i class="bx bx-money"></i></span>
            <input type="text" id="discount-amount" class="form-control readonly-field" readonly value="{{isset($record) ? $discountAmount : 0}}">
        </div>
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label" for="discount-reason">Description <small>(Discount Reason / Complain)</small></label>
        <div class="input-group input-group-merge">
            <span class="input-group-text"><i class="bx bx-file"></i></span>
            <input type="text" name="discount_reason" value="{{ old('discount_reason', isset($record) ? $discountReason : '') }}" id="discount-reason" class="form-control hidden-input" placeholder="Discount Reason or Complain" aria-label="Friend" aria-describedby="discount-reason2">
        </div>
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label" for="total-bill">Total Bill Amount <small class="text-muted">(auto-calculated)</small></label>
        <div class="input-group input-group-merge">
            <span class="input-group-text"><i class="bx bx-receipt"></i></span>
            <input type="text" id="total-bill" class="form-control readonly-field" readonly value="{{isset($record) ? ($charges - $discountAmount) : 0}}">
        </div>
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label d-flex justify-content-between align-items-center" for="payment-type">
            <div>
                Payment Mode
            </div>
        </label>
        <div class="input-group input-group-merge">
            <select name="payment_mode_id" id="payment_mode_id" class="form-control hidden-input" required>
                <option value="" selected disabled>Payment Mode</option>
                @foreach (\App\Models\PaymentMode::get() as $paymentMode)
                    <option value="{{$paymentMode->id}}" data-online="{{ $paymentMode->isOnline() ? 1 : 0 }}" {{ old('payment_mode_id', isset($record) ? $paymentModeId : '') == $paymentMode->id ? 'selected' : '' }}>{{strtoupper(str_replace('_', ' ', $paymentMode->name))}}</option>
                @endforeach
            </select>
        </div>
    </div>
    {{-- Online payments (anything but cash) need a screenshot of the payment. --}}
    @php $paymentScreenshotPath = isset($record) ? $record->payment_screenshot : null; @endphp
    <div class="mb-3 col-md-6 col-12 d-none" id="payment-screenshot-wrap" data-has-existing="{{ $paymentScreenshotPath ? 1 : 0 }}">
        <label class="form-label" for="payment-screenshot">
            Payment Screenshot <span class="text-danger">*</span>
        </label>
        @if ($paymentScreenshotPath)
            <a href="{{ asset('storage/' . $paymentScreenshotPath) }}" target="_blank" class="d-inline-block mb-2" id="payment-screenshot-existing">
                <img src="{{ asset('storage/' . $paymentScreenshotPath) }}" class="existing-pic-preview" alt="Current payment screenshot">
            </a>
        @endif
        <input type="file" name="payment_screenshot" id="payment-screenshot" class="form-control" accept="image/png,image/jpeg,image/jpg,image/webp">
        <small class="text-muted d-block mt-1" id="payment-screenshot-help">
            {{ $paymentScreenshotPath ? 'A screenshot is on file. Choose a new one only to replace it.' : 'Required for JazzCash, EasyPaisa and bank transfer payments.' }}
        </small>
        <img id="payment-screenshot-preview" class="payment-screenshot-preview d-none mt-2" alt="Selected payment screenshot">
    </div>
    <div class="col-12">
        <h6 class="form-section-title">Customer Details</h6>
    </div>
    <div class="col-12 customer-info">
        <div class="row">
            <div class="mb-3 col-md-6 col-12">
                <label class="form-label" for="customer-name">Customer Name</label>
                <div class="input-group input-group-merge">
                    <span class="input-group-text"><i class="bx bx-user"></i></span>
                    <input type="text" name="customer_name" value="{{ old('customer_name', isset($record) ? $record->user_vehicle?->user?->name : '') }}" id="customer-name" class="form-control hidden-input" placeholder="Enter Customer Name" aria-label="john.doe" aria-describedby="customer-name2" required>
                </div>
            </div>
            <div class="mb-3 col-md-6 col-12">
                <label class="form-label d-flex justify-content-between align-items-center" for="customer-phone">
                    <div>Customer Phone</div>
                    <div class="form-check d-none" id="allow-duplicate-phone-wrapper">
                        <input type="checkbox" class="form-check-input" id="allow-duplicate-phone" name="allow_duplicate_phone" value="1">
                        <label class="form-check-label" for="allow-duplicate-phone">Allow anyway</label>
                    </div>
                </label>
                <div class="input-group input-group-merge">
                    <span class="input-group-text"><i class="bx bx-phone"></i></span>
                    <input type="text" name="customer_phone" value="{{ old('customer_phone', isset($record) ? $record->user_vehicle?->user?->phone : '') }}" id="customer-phone" class="form-control hidden-input" placeholder="Enter 11-digit Customer Phone" inputmode="numeric" maxlength="11" aria-label="03001234567" aria-describedby="customer-phone2" required>
                    <span class="input-group-text bg-white d-none" id="phone-check-loader"><i class="bx bx-loader-alt bx-spin"></i></span>
                </div>
                <small class="text-danger d-none" id="phone-duplicate-warning"></small>
                <input type="hidden" name="customer_email" value="{{ old('customer_email', isset($record) ? $record->user_vehicle?->user?->email : '') }}" id="customer-email">
            </div>

            <div class="mb-3 col-md-6 col-12 position-relative">
                <label class="form-label" for="customer-address">Customer Address</label>
                <div class="input-group input-group-merge">
                    <span id="customer-address2" class="input-group-text"><i class="bx bx-car"></i></span>
                    <input type="text" name="customer_address"
                        value="{{ old('customer_address', isset($record) ? ($record->user_vehicle?->user?->user_address?->name ?? $record->user_vehicle?->user?->address) : '') }}"
                        class="form-control hidden-input"
                        id="customer-address"
                        placeholder="Enter Customer Address"
                        autocomplete="off" style="text-align: left;" required>
                    <input type="hidden" id="customer-address-id" name="customer_address_id" value="{{ old('customer_address_id', isset($record) ? $record->user_vehicle?->user?->user_address?->id : '') }}">
                </div>

                <!-- Suggestions dropdown -->
                <ul id="customer-address-suggestions"
                    class="list-group position-absolute w-100"
                    style="z-index:1000; max-height:200px; overflow-y:auto; background-color: white; display: none;">
                </ul>
            </div>
            <div class="mb-3 col-md-6 col-12">
                <label class="form-label" for="user-pic">Photo of Person</label>
                @if (isset($record) && $userPicPath)
                    <img src="{{ asset('storage/' . $userPicPath) }}" class="existing-pic-preview" alt="Current photo">
                @endif
                <div class="input-group">
                    <input type="file" name="user_pic" id="user-pic" class="form-control" accept="image/png,image/jpeg,image/jpg" capture="environment">
                    <button type="button" class="btn btn-outline-primary camera-capture-btn" data-target-input="user-pic" title="Take Photo">
                        <i class="bx bx-camera"></i>
                    </button>
                </div>
            </div>
            <div class="mb-3 col-md-6 col-12">
                <label class="form-label" for="cnic-number">CNIC Number</label>
                <div class="input-group input-group-merge">
                    <span class="input-group-text"><i class="bx bx-id-card"></i></span>
                    <input type="text" name="cnic_number" value="{{ old('cnic_number', isset($record) ? $cnicNumber : '') }}" id="cnic-number" class="form-control" placeholder="e.g. 12345-1234567-1" maxlength="20">
                </div>
            </div>
            <div class="mb-3 col-md-6 col-12">
                <label class="form-label" for="cnic-pic">CNIC Photo</label>
                @if (isset($record) && $cnicPicPath)
                    <img src="{{ asset('storage/' . $cnicPicPath) }}" class="existing-pic-preview" alt="Current CNIC photo">
                @endif
                <div class="input-group">
                    <input type="file" name="cnic_pic" id="cnic-pic" class="form-control" accept="image/png,image/jpeg,image/jpg" capture="environment">
                    <button type="button" class="btn btn-outline-primary camera-capture-btn" data-target-input="cnic-pic" title="Take Photo">
                        <i class="bx bx-camera"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <h6 class="form-section-title">Date</h6>
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label d-flex justify-content-between align-items-center" for="date">
            <div>
                Date
            </div>
        </label>
        <div class="input-group">
            <input type="date" name="date" id="date" value="{{ old('date', isset($record) ? \Carbon\Carbon::parse($record->created_at)->format('Y-m-d') : \Carbon\Carbon::now()->format('Y-m-d')) }}" class="form-control hidden-input" required>
        </div>
    </div>
</div>

<!-- Shared camera-capture modal, reused by the vehicle/person/CNIC "Take Photo" buttons -->
<div class="modal fade" id="camera-capture-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Take Photo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div class="camera-stage camera-stage-clip">
                    <video id="camera-video" autoplay playsinline muted style="display:block; width:100%; max-height:60vh; background:#000; object-fit:contain;"></video>
                    <canvas id="camera-canvas" class="d-none" style="display:block; width:100%; max-height:60vh; object-fit:contain;"></canvas>
                    <!-- Plate guide: only the area inside this box is OCR'd -->
                    <div id="plate-guide" class="plate-guide d-none"><span>Fit the number plate inside the box</span></div>
                </div>
                <div class="small text-muted mt-2 d-none" id="camera-status"></div>
                <div class="alert alert-danger mt-2 d-none" id="camera-error"></div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-outline-secondary" id="camera-switch-btn"><i class="bx bx-refresh"></i> Switch Camera</button>
                <button type="button" class="btn btn-primary" id="camera-capture-shot-btn"><i class="bx bx-camera"></i> Capture</button>
                <button type="button" class="btn btn-outline-secondary d-none" id="camera-retake-btn">Retake</button>
                <button type="button" class="btn btn-success d-none" id="camera-use-photo-btn">Use Photo</button>
            </div>
        </div>
    </div>
</div>

@section('_scripts')
<script src="{{ asset('assets/js/plate-reader.js') }}?v={{ @filemtime(public_path('assets/js/plate-reader.js')) }}"></script>
<script>
    var dieselPrice = parseFloat("{{ (float) ($addonRates['diesel']->price ?? 0) }}");
    var polishPrice = parseFloat("{{ (float) ($addonRates['polish']->price ?? 0) }}");
    var vaccumPrice = parseFloat("{{ (float) ($addonRates['vaccum']->price ?? 0) }}");
    var rateMatrix = @json(($rateMatrix ?? collect())->groupBy('service_type_id')->map(function ($rows) {
        return $rows->keyBy('vehicle_category_id')->map(function ($row) {
            return (float) $row->price;
        });
    }));

   $(document).ready(function() {
        $('.hidden-input').attr('readonly', true);

        var storageBaseUrl = "{{ asset('storage') }}";

        function showExistingPic(inputSelector, path) {
            var $input = $(inputSelector);
            var $existing = $input.prev('img.existing-pic-preview');
            if (!path) {
                $existing.remove();
                return;
            }
            var src = storageBaseUrl + '/' + path;
            if ($existing.length) {
                $existing.attr('src', src);
            } else {
                $input.before('<img src="' + src + '" class="existing-pic-preview" alt="Current photo">');
            }
        }

        // Registration-number search reloads photo previews from whatever is
        // stored server-side for that record — but if staff already captured/
        // chose a photo locally (the file input already has a file queued) in
        // this session, that's not something the search response knows about
        // or is "linked" to, so it must never clear or replace it.
        function updatePicFromSearch(inputSelector, path) {
            var input = document.querySelector(inputSelector);
            if (input && input.files && input.files.length > 0) {
                return;
            }
            showExistingPic(inputSelector, path);
        }

        // ------------------------------------------------------------------
        // Number-plate reading (public/assets/js/plate-reader.js, free
        // in-browser OCR). Most reliable via the camera's plate guide box,
        // where only the boxed area is read. A whole-vehicle photo is still
        // tried, but far less reliably. A detected number goes into the
        // registration field and is looked up, which fills in the rest of the
        // form for a vehicle that is already registered.
        // ------------------------------------------------------------------
        function setPlateStatus(kind, text) {
            var $status = $('#plate-ocr-status');
            $status.removeClass('d-none text-muted text-danger text-success');
            if (!text) {
                $status.addClass('d-none').text('');
                showPlateSuggestions([]);
                showPlateDebug(null);
                return;
            }
            $status.addClass(kind === 'error' ? 'text-danger' : (kind === 'ok' ? 'text-success' : 'text-muted')).text(text);
        }

        // "What did the scanner see?": the crop that was read, the cleaned-up
        // characters and the raw readings, to judge (or report) a bad scan.
        function showPlateDebug(debug) {
            var $wrap = $('#plate-debug-wrap');
            var $panel = $('#plate-debug').empty().addClass('d-none');
            if (!debug) {
                $wrap.addClass('d-none');
                return;
            }
            $panel.append($('<div class="text-muted">').text('Area read:'));
            $panel.append($('<img class="img-fluid border mb-2" style="max-height:120px">').attr('src', debug.crop));
            if (debug.segmented && debug.segmented.length) {
                $panel.append($('<div class="text-muted">').text('Characters found:'));
                debug.segmented.slice(0, 2).forEach(function (src) {
                    $panel.append($('<img class="d-block border mb-1" style="max-height:48px; max-width:100%">').attr('src', src));
                });
            } else {
                $panel.append($('<div class="text-danger mb-1">').text('No row of plate characters found in this area.'));
            }
            $panel.append($('<div class="text-muted">').text('Read as: ' + (debug.lines.slice(0, 8).join(' | ') || 'nothing')));
            $wrap.removeClass('d-none');
        }

        $(document).on('click', '#plate-debug-toggle', function (e) {
            e.preventDefault();
            $('#plate-debug').toggleClass('d-none');
        });

        // Tap-to-use registered numbers close to what was read.
        function showPlateSuggestions(plates) {
            var $box = $('#plate-suggestions').empty();
            if (!plates || !plates.length) {
                $box.addClass('d-none');
                return;
            }
            $box.append($('<span class="text-muted me-1">').text('Registered vehicle? Tap to use:'));
            plates.forEach(function (p) {
                $box.append($('<a href="#" class="badge bg-label-primary me-1 plate-suggestion">')
                    .attr('data-plate', p.toUpperCase()).text(p.toUpperCase()));
            });
            $box.removeClass('d-none');
        }

        $(document).on('click', '.plate-suggestion', function (e) {
            e.preventDefault();
            var plate = $(this).attr('data-plate');
            $('#vehicle-registration-number').val(plate);
            showPlateSuggestions([]);
            setPlateStatus('ok', 'Using "' + plate + '" — please verify.');
            $('#search-vehicle').trigger('click');
        });

        // Ask the server which of the OCR readings (or what close to them) is a
        // registered vehicle. Never rejects: on failure it resolves to null.
        function matchPlateCandidates(plates) {
            return new Promise(function (resolve) {
                $.ajax({
                    url: "{{ route('admin.services.match_plate') }}",
                    method: 'POST',
                    data: { _token: "{{ csrf_token() }}", candidates: plates },
                    success: function (resp) { resolve(resp || null); },
                    error: function () { resolve(null); }
                });
            });
        }

        /**
         * opts.crop  fractional crop of the image (the guide box), if any
         * opts.mode  'plate' (image is mostly the plate) or 'photo' (whole vehicle)
         * opts.force overwrite a number already in the field (explicit plate scan);
         *            otherwise only an empty field is filled.
         */
        function runPlateOcr(source, opts) {
            opts = opts || {};
            var $regNumber = $('#vehicle-registration-number');

            if (!opts.force && $regNumber.val()) {
                return;
            }
            if (!window.PlateReader) {
                setPlateStatus('error', 'Plate scanning is unavailable, please type the number.');
                return;
            }

            showPlateSuggestions([]);
            showPlateDebug(null);
            setPlateStatus('info', 'Reading number plate...');
            PlateReader.read(source, { crop: opts.crop, mode: opts.mode, debug: true })
                .then(function (result) {
                    var plates = result.candidates.map(function (c) { return c.plate; });
                    if (!plates.length) {
                        return { result: result, match: null };
                    }
                    return matchPlateCandidates(plates).then(function (match) {
                        return { result: result, match: match };
                    });
                })
                .then(function (res) {
                    var result = res.result, match = res.match;
                    showPlateDebug(result.debug);
                    // Staff may have typed a number while OCR was running.
                    if (!opts.force && $regNumber.val()) {
                        setPlateStatus();
                        return;
                    }

                    // One of the readings is a registered number: use it. (OCR's
                    // favourite reading may be one wrong character away from it.)
                    if (match && match.how === 'exact' && match.match) {
                        var registered = match.match.toUpperCase();
                        $regNumber.val(registered);
                        setPlateStatus('ok', 'Detected "' + registered + '" — please verify.');
                        showPlateSuggestions(match.suggestions);
                        $('#search-vehicle').trigger('click');
                        return;
                    }

                    if (!result.plate) {
                        setPlateStatus('error', opts.mode === 'photo'
                            ? 'Could not read the plate from this photo. Tap the scan button and fit the plate inside the box, or type the number.'
                            : 'Could not read the plate. Move closer, avoid glare and try again, or type the number.');
                        return;
                    }

                    // Not registered as read. A near-identical registered number is
                    // only offered, never filled in automatically: a new car must
                    // not be filled with another customer's details.
                    $regNumber.val(result.plate);
                    setPlateStatus('ok', 'Detected "' + result.plate + '" — please verify.');
                    var offers = [];
                    if (match) {
                        if (match.match) offers.push(match.match);
                        offers = offers.concat(match.suggestions || []);
                    }
                    showPlateSuggestions(offers);
                    $('#search-vehicle').trigger('click');
                })
                .catch(function () {
                    setPlateStatus('error', 'Plate scanning is unavailable right now (needs internet the first time), please type the number.');
                });
        }

        // Fallback for the scan button when the in-page camera isn't available
        // (non-HTTPS or old browser): the phone's own camera app via a file input.
        $(document).on('change', '#plate-photo-input', function () {
            if (this.files && this.files[0]) {
                runPlateOcr(this.files[0], { mode: 'photo', force: true });
            }
            this.value = '';
        });

        // ------------------------------------------------------------------
        // In-page camera capture: lets staff take a photo directly (plate scan,
        // person, CNIC) instead of only picking an existing file. Falls back
        // silently to the plain file input (with its native `capture`
        // attribute) when getUserMedia isn't available — e.g. non-HTTPS
        // origins or browsers without camera support.
        // ------------------------------------------------------------------
        var cameraSupported = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
        if (!cameraSupported) {
            $('.camera-capture-btn').addClass('d-none');
            $(document).on('click', '#scan-plate-btn', function (e) {
                e.preventDefault();
                if (window.PlateReader) {
                    PlateReader.warmUp();
                }
                $('#plate-photo-input').trigger('click');
            });
        } else {
            var cameraStream = null;
            // An <input type=file> id ('user-pic', 'cnic-pic'), or
            // PLATE_SCAN for the scan button next to the registration number.
            var PLATE_SCAN = '__plate_scan__';
            var cameraTargetInputId = null;
            var cameraFacingMode = 'environment';
            var plateCrop = null;         // guide box as fractions of the live frame
            var capturedPlateCrop = null; // guide box frozen at the moment of capture

            function usesPlateGuide() {
                return cameraTargetInputId === PLATE_SCAN;
            }

            function setLocalPreview(inputSelector, blobUrl) {
                var $input = $(inputSelector);
                var $existing = $input.prev('img.existing-pic-preview');
                if ($existing.length) {
                    $existing.attr('src', blobUrl);
                } else {
                    $input.before('<img src="' + blobUrl + '" class="existing-pic-preview" alt="Captured photo">');
                }
            }

            function stopCameraStream() {
                if (cameraStream) {
                    cameraStream.getTracks().forEach(function (track) { track.stop(); });
                    cameraStream = null;
                }
            }

            function resetCameraModalButtons() {
                $('#camera-video').removeClass('d-none');
                $('#camera-canvas').addClass('d-none');
                $('#camera-capture-shot-btn').removeClass('d-none');
                $('#camera-retake-btn, #camera-use-photo-btn').addClass('d-none');
            }

            // Draw the plate guide over the visible video picture (the element
            // may be letterboxed by object-fit: contain) and remember the box
            // as fractions of the frame, so exactly that region is OCR'd.
            function layoutPlateGuide() {
                var $guide = $('#plate-guide');
                var video = document.getElementById('camera-video');
                if (!usesPlateGuide() || $(video).hasClass('d-none')) {
                    if (!usesPlateGuide()) {
                        $guide.addClass('d-none');
                        plateCrop = null;
                    }
                    return;
                }
                var iw = video.videoWidth, ih = video.videoHeight;
                var bw = video.clientWidth, bh = video.clientHeight;
                if (!iw || !ih || !bw || !bh) {
                    $guide.addClass('d-none');
                    plateCrop = null;
                    return;
                }
                var scale = Math.min(bw / iw, bh / ih);
                var pw = iw * scale, ph = ih * scale;
                var left = video.offsetLeft + (bw - pw) / 2;
                var top = video.offsetTop + (bh - ph) / 2;

                var gw = pw * 0.8;
                var gh = Math.min(gw / 2.4, ph * 0.5);
                $guide.css({
                    left: left + (pw - gw) / 2,
                    top: top + (ph - gh) / 2,
                    width: gw,
                    height: gh
                }).removeClass('d-none');

                plateCrop = { x: 0.1, y: (1 - gh / ph) / 2, w: 0.8, h: gh / ph };
            }

            // Camera start-up. Some phones accept a resolution request and then
            // deliver only black frames, and overlapping requests (open/switch/
            // close quickly) can leave the camera held by a stale stream. So:
            // ignore stale requests, start playback explicitly, and if no
            // picture arrives within a few seconds retry with simpler requests.
            var cameraRequestId = 0;
            var cameraWatchdog = null;

            function cameraConstraints(attempt) {
                if (attempt === 0) {
                    // 720p is plenty for plates and supported by practically every camera.
                    return { video: { facingMode: { ideal: cameraFacingMode }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false };
                }
                if (attempt === 1) {
                    return { video: { facingMode: { ideal: cameraFacingMode } }, audio: false };
                }
                return { video: true, audio: false };
            }

            function setCameraStatus(text) {
                $('#camera-status').toggleClass('d-none', !text).text(text || '');
            }

            function showCameraError(message) {
                setCameraStatus('');
                $('#camera-error').removeClass('d-none').empty()
                    .append($('<div>').text(message))
                    .append($('<button type="button" class="btn btn-sm btn-outline-danger mt-2" id="camera-fallback-btn">')
                        .text('Use the phone camera app instead'));
            }

            function cancelCamera() {
                cameraRequestId++;
                clearTimeout(cameraWatchdog);
                stopCameraStream();
            }

            function startCamera(attempt) {
                attempt = attempt || 0;
                cancelCamera();
                var requestId = cameraRequestId;
                var video = document.getElementById('camera-video');
                video.srcObject = null;
                $('#camera-error').addClass('d-none').empty();
                resetCameraModalButtons();
                setCameraStatus('Starting camera...');

                navigator.mediaDevices.getUserMedia(cameraConstraints(attempt))
                    .then(function (stream) {
                        if (requestId !== cameraRequestId) {
                            stream.getTracks().forEach(function (track) { track.stop(); });
                            return;
                        }
                        cameraStream = stream;
                        video.srcObject = stream;
                        var playing = video.play();
                        if (playing && playing.catch) {
                            playing.catch(function () {});
                        }
                        cameraWatchdog = setTimeout(function () {
                            if (requestId !== cameraRequestId || video.videoWidth) {
                                return;
                            }
                            if (attempt < 2) {
                                startCamera(attempt + 1);
                            } else {
                                showCameraError('The camera did not start. Close other apps or tabs using the camera and try again.');
                            }
                        }, 3500);
                    })
                    .catch(function (err) {
                        if (requestId !== cameraRequestId) {
                            return;
                        }
                        var denied = err && (err.name === 'NotAllowedError' || err.name === 'SecurityError');
                        if (!denied && attempt < 2) {
                            startCamera(attempt + 1);
                            return;
                        }
                        showCameraError(denied
                            ? 'Camera permission was denied. Allow camera access for this site in the browser settings.'
                            : 'Could not access camera: ' + ((err && err.message) || err));
                    });
            }

            $('#camera-video').on('loadedmetadata playing', function () {
                if (this.videoWidth) {
                    setCameraStatus('');
                }
            });

            // Fallback: the phone's own camera app through the file input.
            $(document).on('click', '#camera-fallback-btn', function () {
                var target = cameraTargetInputId;
                cancelCamera();
                bootstrap.Modal.getOrCreateInstance(document.getElementById('camera-capture-modal')).hide();
                var input = document.getElementById(target === PLATE_SCAN ? 'plate-photo-input' : target);
                if (input) {
                    input.click();
                }
            });

            function openCamera(target) {
                cameraTargetInputId = target;
                cameraFacingMode = 'environment';
                plateCrop = null;
                capturedPlateCrop = null;
                $('#plate-guide').addClass('d-none');
                $('#plate-guide span').text(target === PLATE_SCAN
                    ? 'Fit the number plate inside the box'
                    : 'Line up the number plate in the box to read it automatically');
                $('#camera-capture-modal .modal-title').text(target === PLATE_SCAN ? 'Scan Number Plate' : 'Take Photo');
                if (usesPlateGuide() && window.PlateReader) {
                    PlateReader.warmUp(); // download the OCR engine while the camera starts
                }
                bootstrap.Modal.getOrCreateInstance(document.getElementById('camera-capture-modal')).show();
                startCamera();
            }

            $(document).on('click', '.camera-capture-btn', function () {
                openCamera($(this).data('target-input'));
            });

            $(document).on('click', '#scan-plate-btn', function (e) {
                e.preventDefault();
                openCamera(PLATE_SCAN);
            });

            $('#camera-video').on('loadedmetadata resize', layoutPlateGuide);
            $('#camera-capture-modal').on('shown.bs.modal', layoutPlateGuide);
            $(window).on('resize orientationchange', layoutPlateGuide);

            $('#camera-capture-modal').on('hidden.bs.modal', function () {
                cancelCamera();
                setCameraStatus('');
                $('#plate-guide').addClass('d-none');
            });

            $(document).on('click', '#camera-switch-btn', function () {
                cameraFacingMode = cameraFacingMode === 'environment' ? 'user' : 'environment';
                startCamera();
            });

            $(document).on('click', '#camera-capture-shot-btn', function () {
                var video = document.getElementById('camera-video');
                var canvas = document.getElementById('camera-canvas');
                if (!video.videoWidth) {
                    return; // no picture yet: don't capture a black frame
                }
                layoutPlateGuide();
                capturedPlateCrop = plateCrop;
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

                $('#camera-video').addClass('d-none');
                $('#camera-canvas').removeClass('d-none');
                $('#camera-capture-shot-btn').addClass('d-none');
                $('#camera-retake-btn, #camera-use-photo-btn').removeClass('d-none');
            });

            $(document).on('click', '#camera-retake-btn', function () {
                startCamera();
            });

            $(document).on('click', '#camera-use-photo-btn', function () {
                var canvas = document.getElementById('camera-canvas');
                var target = cameraTargetInputId;
                var crop = capturedPlateCrop;

                // Lossless copy for OCR (the shared canvas is reused by the next capture).
                var snapshot = document.createElement('canvas');
                snapshot.width = canvas.width;
                snapshot.height = canvas.height;
                snapshot.getContext('2d').drawImage(canvas, 0, 0);

                var closeModal = function () {
                    stopCameraStream();
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('camera-capture-modal')).hide();
                };

                if (target === PLATE_SCAN) {
                    runPlateOcr(snapshot, { crop: crop, mode: crop ? 'plate' : 'photo', force: true });
                    closeModal();
                    return;
                }

                canvas.toBlob(function (blob) {
                    if (!blob || !target) {
                        return;
                    }
                    var file = new File([blob], 'photo-' + Date.now() + '.jpg', { type: 'image/jpeg' });
                    var dataTransfer = new DataTransfer();
                    dataTransfer.items.add(file);

                    var input = document.getElementById(target);
                    input.files = dataTransfer.files;
                    if (window.shrinkServicePhotoInput) {
                        window.shrinkServicePhotoInput(input);
                    }

                    setLocalPreview('#' + target, URL.createObjectURL(blob));

                    closeModal();
                }, 'image/jpeg', 0.9);
            });
        }

        // ------------------------------------------------------------------
        // Color picker (palette icon) and model-year picker (calendar icon).
        // Both just fill their text field, which can still be typed in.
        // ------------------------------------------------------------------
        $('#color-picker-toggle').on('show.bs.dropdown', function () {
            var current = ($('#color').val() || '').trim().toLowerCase();
            $('.color-option').each(function () {
                $(this).toggleClass('selected', $(this).data('color').toLowerCase() === current);
            });
        });
        $(document).on('click', '.color-option', function () {
            $('#color').val($(this).data('color')).trigger('change');
        });

        var YEAR_PAGE = 12;
        var maxModelYear = new Date().getFullYear() + 1; // next year's models are sold early
        var minModelYear = 1970;
        var yearPageEnd = maxModelYear;

        function renderYearPicker() {
            var start = Math.max(minModelYear, yearPageEnd - YEAR_PAGE + 1);
            var selected = parseInt($('#model-year').val(), 10);
            var $grid = $('#year-picker-grid').empty();
            for (var y = start; y <= yearPageEnd; y++) {
                $grid.append($('<button type="button" class="year-option">')
                    .attr('data-year', y)
                    .toggleClass('selected', y === selected)
                    .text(y));
            }
            $('#year-picker-range').text(start + ' – ' + yearPageEnd);
            $('#year-picker-prev').prop('disabled', start <= minModelYear);
            $('#year-picker-next').prop('disabled', yearPageEnd >= maxModelYear);
        }

        $('#year-picker-toggle').on('show.bs.dropdown', function () {
            // Open on the page that contains the year already entered.
            var current = parseInt($('#model-year').val(), 10);
            yearPageEnd = maxModelYear;
            if (current >= minModelYear && current <= maxModelYear) {
                yearPageEnd = maxModelYear - Math.floor((maxModelYear - current) / YEAR_PAGE) * YEAR_PAGE;
            }
            renderYearPicker();
        });
        $(document).on('click', '#year-picker-prev', function () {
            yearPageEnd -= YEAR_PAGE;
            renderYearPicker();
        });
        $(document).on('click', '#year-picker-next', function () {
            yearPageEnd = Math.min(maxModelYear, yearPageEnd + YEAR_PAGE);
            renderYearPicker();
        });
        $(document).on('click', '.year-option', function () {
            $('#model-year').val($(this).attr('data-year')).trigger('change');
            bootstrap.Dropdown.getOrCreateInstance(document.getElementById('year-picker-toggle')).hide();
        });

        function clamp(value, min, max) {
            return Math.min(Math.max(value, min), max);
        }

        function computeCharges() {
            var serviceTypeId = $('#service_type').val();
            var categoryId = $('#vehicle-category').val();
            var price = 0;
            if (serviceTypeId && categoryId && rateMatrix[serviceTypeId] && rateMatrix[serviceTypeId][categoryId] !== undefined) {
                price = rateMatrix[serviceTypeId][categoryId];
            }
            if ($('#diesel-checkbox').is(':checked')) {
                price += dieselPrice;
            }
            if ($('#polish-checkbox').is(':checked')) {
                price += polishPrice;
            }
            if ($('#vaccum-checkbox').is(':checked')) {
                price += vaccumPrice;
            }
            $('#charges').val(price.toFixed(2));
            computeDiscount();
        }

        // Only one of the two discount_value inputs should ever submit: the select
        // (fixed percentages) when type=percent, or the free-text amount otherwise.
        // Toggling `disabled` (not just visibility) keeps the inactive one out of
        // the FormData entirely, so there's never a duplicate `discount_value` key.
        function toggleDiscountInputs() {
            var type = $('#discount-type').val();
            if (type === 'percent') {
                $('#discount-value-percent').removeClass('d-none').prop('disabled', false);
                $('#discount-value-amount').addClass('d-none').prop('disabled', true);
            } else {
                $('#discount-value-amount').removeClass('d-none').prop('disabled', false);
                $('#discount-value-percent').addClass('d-none').prop('disabled', true);
            }
        }

        function computeDiscount() {
            var charges = parseFloat($('#charges').val()) || 0;
            var type = $('#discount-type').val();
            var value = type === 'percent'
                ? (parseFloat($('#discount-value-percent').val()) || 0)
                : (parseFloat($('#discount-value-amount').val()) || 0);
            var discount = type === 'percent' ? (charges * value / 100) : value;
            discount = clamp(discount, 0, charges);
            $('#discount-amount').val(discount.toFixed(2));
            $('#total-bill').val((charges - discount).toFixed(2));
        }

        toggleDiscountInputs();
        computeCharges();

        function getForm() {
            return $('#service-form');
        }

        function clearFieldErrors() {
            getForm().find('.is-invalid').removeClass('is-invalid');
            $('#form-alert-container').empty();
        }

        function showFormErrors(errors, fallbackMessage) {
            var messages = [];
            if (errors) {
                $.each(errors, function(field, fieldMessages) {
                    messages.push(fieldMessages[0]);
                    getForm().find('[name="' + field + '"]').addClass('is-invalid');
                });
            }
            if (!messages.length) {
                messages.push(fallbackMessage || 'Something went wrong. Please try again.');
            }
            var html = '<div class="alert alert-danger alert-dismissible fade show" role="alert"><ul class="mb-0">';
            messages.forEach(function(m) { html += '<li>' + m + '</li>'; });
            html += '</ul><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            $('#form-alert-container').html(html);
            $('html, body').animate({ scrollTop: 0 }, 200);
        }

        function showFormSuccess(message) {
            $('#form-alert-container').html(
                '<div class="alert alert-success alert-dismissible fade show" role="alert">' + message +
                '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>'
            );
            $('html, body').animate({ scrollTop: 0 }, 200);
        }

        // Phone cameras save 4-8 MB photos, which made saving slow over mobile
        // data. Photos are shrunk in the browser as soon as they are chosen:
        // vehicle, person and CNIC photos to 100 KB at most; the payment
        // screenshot only gently, so its text stays readable.
        var PHOTO_RULES = {
            vehicle_pic:        { maxBytes: 100 * 1024, maxSide: 1280 },
            user_pic:           { maxBytes: 100 * 1024, maxSide: 1280 },
            cnic_pic:           { maxBytes: 100 * 1024, maxSide: 1280 },
            payment_screenshot: { maxBytes: 600 * 1024, maxSide: 1600 }
        };
        var shrinkCache = new WeakMap();

        // Decode a photo. Some phone browsers (older iPhones/Android) refuse
        // createImageBitmap for files, so fall back to a plain <img>, which
        // every browser can decode (and which applies the EXIF rotation).
        function loadImageElement(file) {
            return new Promise(function (resolve, reject) {
                var url = URL.createObjectURL(file);
                var img = new Image();
                img.onload = function () {
                    URL.revokeObjectURL(url);
                    resolve({ source: img, width: img.naturalWidth, height: img.naturalHeight });
                };
                img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('cannot decode')); };
                img.src = url;
            });
        }
        function loadImage(file) {
            if (!window.createImageBitmap) {
                return loadImageElement(file);
            }
            return createImageBitmap(file, { imageOrientation: 'from-image' })
                .catch(function () { return createImageBitmap(file); })
                .then(function (bmp) { return { source: bmp, width: bmp.width, height: bmp.height }; })
                .catch(function () { return loadImageElement(file); });
        }

        function canvasToJpeg(canvas, quality) {
            return new Promise(function (resolve) {
                if (canvas.toBlob) {
                    canvas.toBlob(function (blob) { resolve(blob || dataUrlToBlob(canvas.toDataURL('image/jpeg', quality))); }, 'image/jpeg', quality);
                } else {
                    resolve(dataUrlToBlob(canvas.toDataURL('image/jpeg', quality)));
                }
            });
        }
        function dataUrlToBlob(dataUrl) {
            try {
                var parts = dataUrl.split(',');
                var bin = atob(parts[1]);
                var bytes = new Uint8Array(bin.length);
                for (var i = 0; i < bin.length; i++) { bytes[i] = bin.charCodeAt(i); }
                return new Blob([bytes], { type: 'image/jpeg' });
            } catch (e) {
                return null;
            }
        }

        function encodeJpeg(img, side, quality) {
            var scale = Math.min(1, side / Math.max(img.width, img.height));
            var canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(img.width * scale));
            canvas.height = Math.max(1, Math.round(img.height * scale));
            var ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff'; // white behind transparent PNGs
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img.source, 0, 0, canvas.width, canvas.height);
            return canvasToJpeg(canvas, quality);
        }

        // Lower the quality, then the size, until the photo fits rule.maxBytes.
        function shrinkToRule(file, rule) {
            if (!file || !file.type || file.type.indexOf('image/') !== 0 || file.size <= rule.maxBytes) {
                return Promise.resolve(file);
            }
            return loadImage(file).then(function (img) {
                var qualities = [0.8, 0.7, 0.6, 0.5, 0.4];
                var best = null;
                function attempt(side, qi) {
                    return encodeJpeg(img, side, qualities[qi]).then(function (blob) {
                        if (blob && (!best || blob.size < best.size)) {
                            best = blob;
                        }
                        if (blob && blob.size <= rule.maxBytes) {
                            return blob;
                        }
                        if (qi + 1 < qualities.length) {
                            return attempt(side, qi + 1);
                        }
                        if (side > 320) {
                            return attempt(Math.round(side * 0.75), 0);
                        }
                        return best; // smallest we could make
                    });
                }
                return attempt(Math.min(rule.maxSide, Math.max(img.width, img.height)), 0);
            }).then(function (blob) {
                if (!blob || blob.size >= file.size) {
                    return file;
                }
                var name = (file.name || 'photo').replace(/\.[^.]+$/, '') + '.jpg';
                return new File([blob], name, { type: 'image/jpeg' });
            }).catch(function () {
                return file; // a format this browser cannot draw: the server shrinks it instead
            });
        }

        // Never wait more than 15 s for one photo: send it as is and let the
        // server shrink it.
        function withTimeout(promise, ms, fallback) {
            return Promise.race([promise, new Promise(function (resolve) { setTimeout(function () { resolve(fallback); }, ms); })]);
        }

        function shrinkCached(file, rule) {
            if (!shrinkCache.has(file)) {
                shrinkCache.set(file, withTimeout(shrinkToRule(file, rule), 15000, file).then(function (small) {
                    shrinkCache.set(small, Promise.resolve(small));
                    return small;
                }));
            }
            return shrinkCache.get(file);
        }

        function formatKb(bytes) {
            return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        }

        // Shrink the photo in a file input right away and put the small file
        // back into the input, so pressing Save uploads only small files.
        function shrinkInput(input) {
            var rule = input && PHOTO_RULES[input.name];
            var file = input && input.files && input.files[0];
            var $note = $(input).closest('.mb-3').find('.photo-size-note');
            if (!$note.length) {
                $note = $('<small class="photo-size-note text-muted d-block mt-1"></small>');
                $(input).closest('.mb-3').append($note);
            }
            if (!rule || !file) {
                $note.text('');
                return Promise.resolve();
            }
            if (file.size <= rule.maxBytes) {
                $note.text('Photo size: ' + formatKb(file.size));
                return Promise.resolve();
            }
            $note.text('Reducing photo size...');
            return shrinkCached(file, rule).then(function (small) {
                // Ignore if another photo was picked meanwhile.
                if (!input.files || input.files[0] !== file) {
                    return;
                }
                if (small !== file && window.DataTransfer) {
                    try {
                        var dt = new DataTransfer();
                        dt.items.add(small);
                        input.files = dt.files;
                    } catch (e) { /* old browser: the upload step uses the small file anyway */ }
                }
                $note.text(small !== file
                    ? 'Photo reduced from ' + formatKb(file.size) + ' to ' + formatKb(small.size)
                    : 'Photo size: ' + formatKb(file.size) + ' (could not be reduced on this phone; the server will reduce it)');
            });
        }
        $(document).on('change', 'input[type="file"][name="vehicle_pic"], input[type="file"][name="user_pic"], input[type="file"][name="cnic_pic"], input[type="file"][name="payment_screenshot"]', function () {
            shrinkInput(this);
        });
        window.shrinkServicePhotoInput = shrinkInput; // used by the in-page camera

        function buildServiceFormData(form) {
            var fd = new FormData(form);
            var jobs = Object.keys(PHOTO_RULES).map(function (field) {
                var input = form.querySelector('input[type="file"][name="' + field + '"]');
                var file = input && input.files && input.files[0];
                if (!file) {
                    return Promise.resolve();
                }
                return shrinkCached(file, PHOTO_RULES[field]).then(function (small) {
                    fd.set(field, small, small.name);
                });
            });
            return Promise.all(jobs).then(function () { return fd; });
        }

        $(document).on('submit', '#service-form', function(e) {
            e.preventDefault();

            var $form = $(this);
            var $submitBtn = $form.find('button[type="submit"]');
            if ($submitBtn.prop('disabled')) {
                return;
            }
            var originalBtnText = $submitBtn.text();
            var restoreButton = function () { $submitBtn.prop('disabled', false).text(originalBtnText); };

            clearFieldErrors();
            if ($form.data('mode') === 'create' && recentServiceMessage) {
                showFormErrors({ vehicle_registration_number: [recentServiceMessage] });
                return;
            }
            $submitBtn.prop('disabled', true).text('Preparing photos...');

            buildServiceFormData($form[0]).then(function (formData) {
                $submitBtn.text('Saving...');
                $.ajax({
                    url: $form.attr('action'),
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: { 'Accept': 'application/json' },
                    // Never leave staff staring at "Saving..." forever.
                    timeout: 120000,
                    xhr: function () {
                        var xhr = $.ajaxSettings.xhr();
                        if (xhr.upload) {
                            xhr.upload.addEventListener('progress', function (ev) {
                                if (ev.lengthComputable && ev.total > 200 * 1024) {
                                    var pct = Math.round(ev.loaded / ev.total * 100);
                                    $submitBtn.text(pct < 100 ? 'Uploading ' + pct + '%...' : 'Saving...');
                                }
                            });
                        }
                        return xhr;
                    },
                    success: function(response) {
                        restoreButton();
                        showFormSuccess(response.message || 'Saved successfully');

                        if ($form.data('mode') === 'create') {
                            $form[0].reset();
                            $('.hidden-input').attr('readonly', true);
                            $('#vehicle-brand-id, #vehicle-id, #customer-address-id').val('');
                            $('#current-user-id').val('');
                            $('#allow-duplicate-phone-wrapper').addClass('d-none');
                            $('#phone-duplicate-warning').addClass('d-none');
                            $('.existing-pic-preview').remove();
                            $('.photo-size-note').text('');
                            setRecentServiceWarning(null);
                            setPlateStatus();
                            toggleDiscountInputs();
                            computeCharges();
                            togglePaymentScreenshot();
                        }
                    },
                    error: function(xhr, textStatus) {
                        restoreButton();
                        if (textStatus === 'timeout') {
                            showFormErrors(null, 'Saving took too long and was stopped. Check the internet connection and try again. The entry was not confirmed, so check the services list before re-submitting.');
                            return;
                        }
                        if (xhr.status === 0) {
                            showFormErrors(null, 'Could not reach the server. Check the internet connection and try again.');
                            return;
                        }
                        if (xhr.status === 413) {
                            showFormErrors(null, 'The photos are too large to upload. Please choose smaller photos.');
                            return;
                        }
                        var response = xhr.responseJSON;
                        showFormErrors(response && response.errors, response && response.message);
                    }
                });
            });
        });

        // Payment screenshot: shown and required for online payments only.
        function togglePaymentScreenshot() {
            var $wrap = $('#payment-screenshot-wrap');
            var online = $('#payment_mode_id option:selected').data('online') == 1;
            var hasExisting = $wrap.data('has-existing') == 1;
            $wrap.toggleClass('d-none', !online);
            $('#payment-screenshot').prop('required', online && !hasExisting);
            if (!online) {
                $('#payment-screenshot').val('').removeClass('is-invalid');
                $('#payment-screenshot-preview').addClass('d-none').attr('src', '');
            }
        }
        $(document).on('change', '#payment_mode_id', togglePaymentScreenshot);
        $(document).on('change', '#payment-screenshot', function() {
            var file = this.files && this.files[0];
            var $preview = $('#payment-screenshot-preview');
            if (file && file.type.indexOf('image/') === 0) {
                $preview.attr('src', URL.createObjectURL(file)).removeClass('d-none');
            } else {
                $preview.addClass('d-none').attr('src', '');
            }
        });
        togglePaymentScreenshot();

        $(document).on('change', '#service_type, #vehicle-category, #diesel-checkbox, #polish-checkbox, #vaccum-checkbox', computeCharges);
        $(document).on('change', '#discount-type', function() {
            toggleDiscountInputs();
            computeDiscount();
        });
        $(document).on('change', '#discount-value-percent', computeDiscount);
        $(document).on('input change', '#discount-value-amount', computeDiscount);

        function getSubmitButton() {
            return $('#customer-phone').closest('form').find('button[type="submit"]');
        }

        function checkPhoneDuplicate() {
            var phone = $('#customer-phone').val().replace(/\D/g, '').slice(0, 11);
            $('#customer-phone').val(phone);

            if (phone.length !== 11) {
                $('#allow-duplicate-phone-wrapper').addClass('d-none');
                $('#phone-duplicate-warning').addClass('d-none');
                getSubmitButton().prop('disabled', false);
                return;
            }

            $('#phone-check-loader').removeClass('d-none');
            $.ajax({
                url: "{{ route('admin.services.check_phone') }}",
                method: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    phone: phone,
                    exclude_user_id: $('#current-user-id').val()
                },
                success: function(response) {
                    $('#phone-check-loader').addClass('d-none');
                    if (response.exists) {
                        $('#allow-duplicate-phone-wrapper').removeClass('d-none');
                        $('#allow-duplicate-phone').prop('checked', false);
                        $('#phone-duplicate-warning').removeClass('d-none')
                            .text('This phone number is already registered to "' + response.name + '". Check "Allow anyway" to proceed.');
                        getSubmitButton().prop('disabled', true);
                    } else {
                        $('#allow-duplicate-phone-wrapper').addClass('d-none');
                        $('#phone-duplicate-warning').addClass('d-none');
                        $('#allow-duplicate-phone').prop('checked', false);
                        getSubmitButton().prop('disabled', false);
                    }
                },
                error: function() {
                    $('#phone-check-loader').addClass('d-none');
                }
            });
        }

        $(document).on('keyup', '#customer-phone', checkPhoneDuplicate);
        $(document).on('change', '#allow-duplicate-phone', function() {
            getSubmitButton().prop('disabled', $('#phone-duplicate-warning').is(':visible') && !$(this).is(':checked'));
        });

        $(document).on('click', '#search-vehicle', function () {
            var vehicleRegistrationNumber = $('#vehicle-registration-number').val();

            if (vehicleRegistrationNumber != '') {
                $('.search-icon').addClass('d-none');
                $('.loader-icon').removeClass('d-none');

                $('#search-vehicle').removeClass('bg-primary');
                $('#search-vehicle').addClass('bg-warning');
                // Example: simulate AJAX request
                $.ajax({
                    url: "{{route('search_vehicle_by_number')}}", // your search endpoint
                    method: 'POST',
                    data: {
                        _token: "{{csrf_token()}}",
                        registration_number: $('#vehicle-registration-number').val()
                    },
                    success: function (response) {
                        var record = response && response.data && !Array.isArray(response.data) ? response.data : null;
                        var alreadyServiced = response && response.status == false && response.msg == 'already_serviced';

                        // Registered vehicle (including one serviced in the last 24h,
                        // which is only a warning): fill every field from the record.
                        if (record) {
                            fillFromVehicleRecord(record, response.pending_amount);
                        }
                        $('.hidden-input').attr('readonly', false);

                        var $plateStatus = $('#plate-ocr-status');
                        if ($plateStatus.hasClass('text-success')) {
                            $plateStatus.text($plateStatus.text().replace(/ — .*$/, '') + (record
                                ? ' — registered vehicle, details loaded. Please verify.'
                                : ' — not registered yet, please fill in the details. Please verify the number.'));
                        }

                        // Serviced in the last 24 hours: show it and refuse to save a new
                        // service (the server refuses too). Fields stay enabled so the
                        // record can still be read.
                        setRecentServiceWarning(alreadyServiced ? response.message : null);
                        if (alreadyServiced) {
                            alert(response.message);
                        }
                        resetSearchButton();
                    },
                    error: function () {
                        resetSearchButton();
                    }
                });
            } else {
                $('.pending-amount').removeClass('d-none');
                $('.pending-amount').html('Pending Amount: 0');
            }
        });

        function resetSearchButton() {
            $('.search-icon').removeClass('d-none');
            $('.loader-icon').addClass('d-none');
            $('#search-vehicle').addClass('bg-primary').removeClass('bg-warning');
        }

        function fillFromVehicleRecord(record, pendingAmount) {
            var vehicle = record.vehicle || null;
            var brand = vehicle && vehicle.brand ? vehicle.brand : null;
            var user = record.user || null;

            // Use the number exactly as stored, so saving updates this vehicle
            // instead of creating a near-duplicate ("lea1234" vs "lea-1234").
            if (record.registration_number) {
                $('#vehicle-registration-number').val(record.registration_number.toUpperCase());
            }

            if (pendingAmount > 0) {
                $('.pending-amount').removeClass('d-none').html('Pending Amount: ' + pendingAmount);
            } else {
                $('.pending-amount').addClass('d-none').html('Pending Amount: 0');
            }

            $('#vehicle-brand-name').val(brand ? brand.name : '');
            $('#vehicle-brand-id').val(brand ? brand.id : '');
            $('#vehicle-name').val(vehicle ? vehicle.name : '');
            $('#vehicle-id').val(vehicle ? vehicle.id : '');
            if (vehicle && vehicle.vehicle_category_id) {
                $('#vehicle-category').val(vehicle.vehicle_category_id);
            }
            computeCharges();

            if (user) {
                $('#customer-address').val(user.user_address ? user.user_address.name : (user.address || ''));
                $('#customer-address-id').val(user.user_address ? user.user_address.id : '');
                $('#customer-name').val(user.name || '');
                $('#customer-phone').val(user.phone || '');
                $('#current-user-id').val(user.id);
                checkPhoneDuplicate();
            }

            $('#color').val(record.color || '');
            $('#model-year').val(record.model_year || '');
            $('#cnic-number').val(record.cnic_number || '');
            updatePicFromSearch('#vehicle-pic', record.vehicle_pic);
            updatePicFromSearch('#user-pic', record.user_pic);
            updatePicFromSearch('#cnic-pic', record.cnic_pic);
        }
        // Typing by hand makes any earlier "Detected ..." message stale.
        $(document).on('input', '#vehicle-registration-number', function () {
            setPlateStatus();
            setRecentServiceWarning(null); // re-checked when the number is searched
        });

        // Set by the registration search when the vehicle had a service in the
        // last 24 hours; a new service cannot be saved for it.
        var recentServiceMessage = null;
        function setRecentServiceWarning(message) {
            recentServiceMessage = message || null;
            $('#recent-service-warning').text(recentServiceMessage || '').toggleClass('d-none', !recentServiceMessage);
        }
        $(document).on("keyup", "#vehicle-registration-number", function() {
            $(this).val($(this).val().replace(/ /g, "-"));
        });
        $(document).on("blur", "#vehicle-registration-number", function() {
            if ($(this).val() != '') {
                $('#search-vehicle').trigger('click');
            }
        });

        $(document).on('keyup', '#vehicle-brand-name', function() {
            let query = $(this).val();

            if (query.length >= 3) { // start searching after 3 chars
                $.ajax({
                    url: "{{ route('search_vehicle_brand_by_name') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        q: query
                    },
                    success: function(response) {
                        let suggestions = $('#vehicle-brand-suggestions');
                        suggestions.empty();

                        if (response.data.length > 0) {
                            response.data.forEach(function(item) {
                                suggestions.append(`
                                    <li class="list-group-item brand-suggestion-item"
                                        style="cursor:pointer;"
                                        data-vehicle-brand-id="${item.id}">
                                        ${item.name}
                                    </li>
                                `);
                            });
                            suggestions.show();
                        } else {
                            suggestions.hide();
                        }
                    },
                    error: function(xhr) {
                        console.error("API error:", xhr.responseText);
                    }
                });
            } else {
                $('#vehicle-brand-suggestions').hide();
            }
        });
        // On click: fill input with selected name
        $(document).on('click', '.brand-suggestion-item', function() {
            $('#vehicle-brand-name').val($(this).text().trim());
            $('#vehicle-brand-id').val($(this).attr('data-vehicle-brand-id').trim());
            $('#vehicle-brand-suggestions').hide();

            $('#vehicle-name').val();
            $('#vehicle-id').val();
        });
        // Hide suggestions when clicking outside
        $(document).click(function(e) {
            if (!$(e.target).closest('#vehicle-brand-name, #vehicle-brand-suggestions').length) {
                $('#vehicle-brand-suggestions').hide();
            }
        });

        // Address starts

        $(document).on('keyup', '#customer-address', function() {
            let query = $(this).val();
            var customerAddress = $('#customer-address-id').val();
            if (query.length >= 2) { // start searching after 3 chars
                $.ajax({
                    url: "{{ route('search_customer_address_by_name') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        q: query
                    },
                    success: function(response) {
                        let suggestions = $('#customer-address-suggestions');
                        suggestions.empty();

                        if (response.data.length > 0) {
                            response.data.forEach(function(item) {
                                suggestions.append(`
                                    <li class="list-group-item customer-address-suggestion-item"
                                        style="cursor:pointer;"
                                        data-customer-address-id="${item.id}">
                                        ${item.name}
                                    </li>
                                `);
                            });
                            suggestions.show();
                        } else {
                            suggestions.hide();
                        }
                    },
                    error: function(xhr) {
                        console.error("API error:", xhr.responseText);
                    }
                });
            } else {
                $('#customer-address-suggestions').hide();
            }
        });
        // On click: fill input with selected name
        $(document).on('click', '.customer-address-suggestion-item', function() {
            $('#customer-address').val($(this).text().trim());
            $('#customer-address-id').val($(this).attr('data-customer-address-id').trim());
            $('#customer-address-suggestions').hide();
        });
        // Hide suggestions when clicking outside
        $(document).click(function(e) {
            if (!$(e.target).closest('#customer-address, #customer-address-suggestions').length) {
                $('#customer-address-suggestions').hide();
            }
        });

        // Address ends


        $(document).on('keyup', '#vehicle-name', function() {
            let query = $(this).val();
            var vehicleBrandId = $('#vehicle-brand-id').val();
            if (query.length >= 3) { // start searching after 3 chars
                $.ajax({
                    url: "{{ route('search_vehicle_by_name') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        q: query,
                        vehicle_brand_id: vehicleBrandId
                    },
                    success: function(response) {
                        let suggestions = $('#vehicle-suggestions');
                        suggestions.empty();

                        if (response.data.length > 0) {
                            response.data.forEach(function(item) {
                                suggestions.append(`
                                    <li class="list-group-item suggestion-item"
                                        style="cursor:pointer;"
                                        data-vehicle-id="${item.id}"
                                        data-vehicle-category-id="${item.vehicle_category_id || ''}">
                                        ${item.name}
                                    </li>
                                `);
                            });
                            suggestions.show();
                        } else {
                            suggestions.hide();
                        }
                    },
                    error: function(xhr) {
                        console.error("API error:", xhr.responseText);
                    }
                });
            } else {
                $('#vehicle-suggestions').hide();
            }
        });
        // On click: fill input with selected name
        $(document).on('click', '.suggestion-item', function() {
            $('#vehicle-name').val($(this).text().trim());
            $('#vehicle-id').val($(this).attr('data-vehicle-id').trim());
            var categoryId = $(this).attr('data-vehicle-category-id');
            if (categoryId) {
                $('#vehicle-category').val(categoryId);
                computeCharges();
            }
            $('#vehicle-suggestions').hide();
        });
        // Hide suggestions when clicking outside
        $(document).click(function(e) {
            if (!$(e.target).closest('#vehicle-name, #vehicle-suggestions').length) {
                $('#vehicle-suggestions').hide();
            }
        });

        // Run an initial duplicate check on edit (pre-filled phone), excluding the current owner.
        if ($('#customer-phone').val()) {
            checkPhoneDuplicate();
        }
   });
</script>
@endsection
