@extends('layout.app')
@section('content')

<div class="container-fluid flex-grow-1 container-p-y">
    @include('_messages')
    <div class="row">
        <div class="col-xl-6 col-lg-8 col-12">
            <form method="POST" action="{{ route('admin.payment_modes.update', $record->id) }}">
                @csrf
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">{{ $header_title }}</h5>
                    </div>
                    <div class="card-body">
                        <label class="form-label" for="payment-mode-name">Name</label>
                        <input type="text" name="name" id="payment-mode-name" maxlength="50" required
                            value="{{ old('name', \App\Http\Controllers\PaymentModeController::label($record->name)) }}"
                            class="form-control @error('name') is-invalid @enderror">
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @if ($usedBy > 0)
                            <small class="text-muted d-block mt-2">
                                Used by {{ number_format($usedBy) }} services; they will show the new name.
                            </small>
                        @endif
                    </div>
                    <div class="card-footer d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <a href="{{ route('admin.payment_modes.list') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
