{{-- A fine is charged to an employee for a customer's vehicle that came back
     with a complaint. $employees and $vehicles come from FineController. --}}
<div class="row">
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="fine-user-id">Employee</label>
        <select name="user_id" id="fine-user-id" class="form-control @error('user_id') is-invalid @enderror" required>
            <option value="" disabled {{ old('user_id', $record->user_id ?? '') ? '' : 'selected' }}>Select Employee</option>
            @foreach ($employees as $employee)
                <option value="{{ $employee->id }}" {{ (string) old('user_id', $record->user_id ?? '') === (string) $employee->id ? 'selected' : '' }}>{{ ucwords($employee->name) }}</option>
            @endforeach
        </select>
        @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="fine-user-vehicle-id">Vehicle <small class="text-muted">(with a complaint)</small></label>
        <select name="user_vehicle_id" id="fine-user-vehicle-id" class="form-control @error('user_vehicle_id') is-invalid @enderror" required>
            <option value="" disabled {{ old('user_vehicle_id', $record->user_vehicle_id ?? '') ? '' : 'selected' }}>Select Vehicle</option>
            @foreach ($vehicles as $userVehicle)
                <option value="{{ $userVehicle->id }}" {{ (string) old('user_vehicle_id', $record->user_vehicle_id ?? '') === (string) $userVehicle->id ? 'selected' : '' }}>
                    {{ strtoupper($userVehicle->registration_number) }}{{ $userVehicle->vehicle ? ' (' . ucwords($userVehicle->vehicle->name) . ')' : '' }}
                </option>
            @endforeach
        </select>
        @error('user_vehicle_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @if ($vehicles->isEmpty())
            <small class="text-muted">No vehicles have a complaint recorded yet.</small>
        @endif
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="amount">Amount</label>
        <div class="input-group input-group-merge">
            <span id="amount2" class="input-group-text"><i class="bx bx-money"></i></span>
            <input type="number" step="0.01" min="0" value="{{ old('amount', $record->amount ?? '') }}" name="amount" class="form-control @error('amount') is-invalid @enderror" id="amount" placeholder="Enter amount" aria-describedby="amount2" required>
        </div>
        @error('amount')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-8 col-12">
        <label class="form-label" for="reason">Reason</label>
        <div class="input-group input-group-merge">
            <span id="reason2" class="input-group-text"><i class="bx bx-pencil"></i></span>
            <input type="text" value="{{ old('reason', $record->reason ?? '') }}" name="reason" class="form-control @error('reason') is-invalid @enderror" id="reason" placeholder="Why the fine was given" aria-describedby="reason2" maxlength="1000" required>
        </div>
        @error('reason')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="date">Date <small class="text-muted">(optional)</small></label>
        <input type="datetime-local" name="date" id="date" class="form-control @error('date') is-invalid @enderror"
            value="{{ old('date', isset($record) && $record->created_at ? \Carbon\Carbon::parse($record->created_at)->format('Y-m-d\TH:i') : '') }}">
        @error('date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
