<div class="row">
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label d-flex justify-content-between align-items-center" for="expense-type">
            <div>
                Expense Type
            </div>
        </label>
        <div class="input-group input-group-merge">
            <select name="expense_type_id" id="expense-type" class="form-control" required>
                <option value="" selected disabled>Expense Type</option>
                @foreach (\App\Models\ExpenseType::get() as $expenseType)
                    <option value="{{$expenseType->id}}" @isset($record){{$expenseType->id == $record->expense_type_id ? 'selected' : ''}}@endisset>{{strtoupper(str_replace('_', ' ', $expenseType->name))}}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label d-flex justify-content-between align-items-center" for="expense-name-id">
            <div>
                Expense Name
            </div>
            <a href="{{ route('admin.expense_name.list') }}" class="text-primary text-capitalize small" target="_blank">Manage names</a>
        </label>
        <!-- <label class="form-label" for="name">Name</label>
        <div class="input-group input-group-merge">
            <span id="name2" class="input-group-text"><i class="bx bx-money"></i></span>
            <input type="text" value="{{isset($record) ? $record->name : ''}}" name="name" class="form-control" id="name" placeholder="Enter name" aria-label="name" aria-describedby="name2">
        </div> -->
        <select name="expense_name_id" id="expense-name-id" class="form-control" required>
            <option value="" selected disabled>Expense Name</option>
            
        </select>
    </div>
    <div class="mb-3 col-md-4 col-12">
        {{-- Pick an employee to record an advance against them (shown on their employee page). --}}
        @php $selectedEmployee = old('user_id', isset($record) ? $record->user_id : request('user_id')); @endphp
        <label class="form-label" for="user_id">Employee <small class="text-muted">(for advances)</small></label>
        <select name="user_id" id="user-id" class="form-control">
            <option value="" {{ $selectedEmployee ? '' : 'selected' }}>None</option>
            @foreach (\App\Models\User::employee()->orderBy('name')->get() as $user)
                <option value="{{$user->id}}" {{ (string) $selectedEmployee === (string) $user->id ? 'selected' : '' }}>{{ ucwords($user->name) }}</option>
            @endforeach
        </select>
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="amount">Amount</label>
        <div class="input-group input-group-merge">
            <span id="amount2" class="input-group-text"><i class="bx bx-money"></i></span>
            <input type="number" value="{{ old('amount', isset($record) ? $record->amount : '') }}" name="amount" class="form-control" id="amount" placeholder="Enter amount" aria-label="amount" aria-describedby="amount2" required>
        </div>
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="description">Description</label>
        <div class="input-group input-group-merge">
            <span id="description2" class="input-group-text"><i class="bx bx-pencil"></i></span>
            <input type="text" value="{{ old('description', isset($record) ? $record->description : '') }}" name="description" class="form-control" id="description" placeholder="Enter description" aria-label="description" aria-describedby="description2" required>
        </div>
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label d-flex justify-content-between align-items-center" for="payment-mode">
            <div>
                Payment Mode
            </div>
        </label>
        <div class="input-group input-group-merge">
            <select name="payment_mode_id" id="payment_mode_id" class="form-control" required>
                <option value="" selected disabled>Payment Mode</option>
                @foreach (\App\Models\PaymentMode::get() as $paymentMode)
                    <option value="{{$paymentMode->id}}" @isset($record){{$paymentMode->id == $record->payment_mode_id ? 'selected' : ''}}@endisset>{{strtoupper(str_replace('_', ' ', $paymentMode->name))}}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="mb-3 col-md-4 col-12">
        <label class="form-label" for="date">Date</label>
        <div class="input-group input-group-merge">
            <input type="datetime-local" value="{{ old('date', isset($record) && $record->created_at ? \Carbon\Carbon::parse($record->created_at)->format('Y-m-d\TH:i') : '') }}" name="date" class="form-control" id="date" placeholder="Enter date" aria-label="description" aria-describedby="description2">
        </div>
    </div>
</div>

@section('_scripts')
<script>
$(document).ready(function () {
    // Blade variables for edit case
    // Coming from an employee's "Record advance" button: default to the advance type.
    var selectedExpenseType = "{{ $record->expense_type_id ?? old('expense_type_id', request('user_id') ? \App\Models\ExpenseType::where('name', 'employee_advance')->value('id') : '') }}";
    var selectedExpenseName = "{{ old('expense_name_id', $record->expense_name_id ?? '') }}";

    // On change -> fetch expense names
    $(document).on('change', '#expense-type', function() {
        let _this = $(this);
        if (_this.val() != '') {
            $.ajax({
                url: "{{ route('fetch_expense_names') }}",
                method: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    expense_type_id: _this.val()
                },
                success:function(response) {
                    if (response.status == true) {
                        var $select = $('#expense-name-id').empty();
                        if (!response.data.length) {
                            $select.append($('<option value="" selected disabled>').text('No names for this type yet: use "Manage names"'));
                            return;
                        }
                        $select.append($('<option value="" disabled>').text('Expense Name').prop('selected', !selectedExpenseName));
                        response.data.forEach(d => {
                            $select.append($('<option>').val(d.id).text(d.name).prop('selected', d.id == selectedExpenseName));
                        });
                    }
                }
            });
        }
    });

    // ✅ Trigger after binding event
    if (selectedExpenseType) {
        $('#expense-type').val(selectedExpenseType).trigger('change');
    }
});

</script>
@endsection