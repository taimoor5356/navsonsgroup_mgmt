@php
    $detail = isset($record) ? $record->employee_detail : null;
    $u = fn ($field) => old($field, isset($record) ? $record->{$field} : '');
    $d = function ($field, $default = '') use ($detail) {
        $value = $detail?->{$field};
        if ($value instanceof \Carbon\CarbonInterface) {
            $value = $value->format('Y-m-d');
        }
        return old($field, $value ?? $default);
    };
    $money = function ($field) use ($d) {
        $v = $d($field);
        return ($v === '' || $v === null || (float) $v == 0) ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    };
@endphp

<h6 class="text-muted text-uppercase small mb-3">Personal</h6>
<div class="row">
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="emp-name">Full Name</label>
        <input type="text" name="name" id="emp-name" value="{{ $u('name') }}" required maxlength="100"
            class="form-control @error('name') is-invalid @enderror">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="emp-phone">Phone</label>
        <input type="text" name="phone" id="emp-phone" value="{{ $u('phone') }}" maxlength="30"
            class="form-control @error('phone') is-invalid @enderror" placeholder="03XX XXXXXXX">
        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="emp-cnic">CNIC <small class="text-muted">(optional)</small></label>
        <input type="text" name="cnic" id="emp-cnic" value="{{ $d('cnic') }}" maxlength="20"
            class="form-control @error('cnic') is-invalid @enderror" placeholder="35202-1234567-1">
        @error('cnic')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-8 col-12">
        <label class="form-label" for="emp-address">Address <small class="text-muted">(optional)</small></label>
        <input type="text" name="address" id="emp-address" value="{{ $u('address') }}" maxlength="255"
            class="form-control @error('address') is-invalid @enderror">
        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="emp-emergency">Emergency contact <small class="text-muted">(optional)</small></label>
        <input type="text" name="emergency_contact" id="emp-emergency" value="{{ $d('emergency_contact') }}" maxlength="100"
            class="form-control @error('emergency_contact') is-invalid @enderror" placeholder="Name and phone">
        @error('emergency_contact')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<h6 class="text-muted text-uppercase small mb-3 mt-2">Job &amp; Pay</h6>
<div class="row">
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="emp-designation">Designation</label>
        <input type="text" name="designation" id="emp-designation" value="{{ $d('designation') }}" maxlength="100" list="designation-options"
            class="form-control @error('designation') is-invalid @enderror" placeholder="e.g. Washer">
        <datalist id="designation-options">
            <option value="Washer"><option value="Detailer"><option value="Polish Man"><option value="Supervisor"><option value="Cashier"><option value="Helper">
        </datalist>
        @error('designation')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="emp-joining">Joining date</label>
        <input type="date" name="joining_date" id="emp-joining" value="{{ $d('joining_date') }}"
            class="form-control @error('joining_date') is-invalid @enderror">
        @error('joining_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="emp-status">Status</label>
        <select name="status" id="emp-status" class="form-select @error('status') is-invalid @enderror">
            @foreach (\App\Models\EmployeeDetail::STATUSES as $key => $s)
                <option value="{{ $key }}" {{ $d('status', 'active') === $key ? 'selected' : '' }}>{{ $s['label'] }}</option>
            @endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-4 col-6">
        <label class="form-label" for="emp-salary">Basic salary (monthly)</label>
        <input type="number" step="any" min="0" name="basic_salary" id="emp-salary" value="{{ $money('basic_salary') }}"
            class="form-control @error('basic_salary') is-invalid @enderror" placeholder="Rs.">
        @error('basic_salary')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-4 col-6">
        <label class="form-label" for="emp-allowance">Allowance (monthly) <small class="text-muted">(optional)</small></label>
        <input type="number" step="any" min="0" name="allowance" id="emp-allowance" value="{{ $money('allowance') }}"
            class="form-control @error('allowance') is-invalid @enderror" placeholder="Food, travel, ...">
        @error('allowance')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="emp-notes">Notes <small class="text-muted">(optional)</small></label>
        <input type="text" name="notes" id="emp-notes" value="{{ $d('notes') }}" maxlength="2000"
            class="form-control @error('notes') is-invalid @enderror">
        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row leaving-fields">
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="emp-leaving">Leaving date</label>
        <input type="date" name="leaving_date" id="emp-leaving" value="{{ $d('leaving_date') }}"
            class="form-control @error('leaving_date') is-invalid @enderror">
        @error('leaving_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-8 col-12">
        <label class="form-label" for="emp-leaving-reason">Reason for leaving <small class="text-muted">(optional)</small></label>
        <input type="text" name="leaving_reason" id="emp-leaving-reason" value="{{ $d('leaving_reason') }}" maxlength="255"
            class="form-control @error('leaving_reason') is-invalid @enderror">
        @error('leaving_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<h6 class="text-muted text-uppercase small mb-3 mt-2">Login <small class="text-muted text-lowercase">(optional)</small></h6>
<div class="row">
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label" for="emp-email">Email</label>
        <input type="email" name="email" id="emp-email" maxlength="150"
            value="{{ $u('email') }}"
            class="form-control @error('email') is-invalid @enderror"
            placeholder="{{ isset($record) ? 'Leave blank to keep the current one' : 'Leave blank if they will not log in' }}">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-6 col-12">
        <label class="form-label" for="emp-password">{{ isset($record) ? 'New password' : 'Password' }}</label>
        <input type="password" name="password" id="emp-password" autocomplete="new-password" minlength="6" maxlength="100"
            class="form-control @error('password') is-invalid @enderror"
            placeholder="{{ isset($record) ? 'Leave blank to keep the current one' : 'Leave blank if they will not log in' }}">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<script>
    (function () {
        var status = document.getElementById('emp-status');
        var leaving = document.querySelector('.leaving-fields');
        function sync() { leaving.style.display = status.value === 'left' ? '' : 'none'; }
        status.addEventListener('change', sync);
        sync();
    })();
</script>
