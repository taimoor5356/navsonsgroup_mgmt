<?php

namespace App\Http\Controllers;

use App\Models\ErrorLog;
use App\Models\PaymentMode;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentModeController extends Controller
{
    /**
     * Payment mode #1 ("cash") is hard-wired into the dashboard's cash-received
     * total, so it can be renamed but never deleted.
     */
    private const PROTECTED_IDS = [1];

    /** Store names the way existing ones are stored: "Jazz Cash" -> "jazz_cash". */
    private function normalizeName(?string $name): string
    {
        $name = strtolower(trim((string) $name));
        $name = preg_replace('/[\s\-]+/', '_', $name);
        return trim(preg_replace('/_+/', '_', $name), '_');
    }

    public static function label(string $name): string
    {
        return ucwords(str_replace('_', ' ', $name));
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data['header_title'] = 'Payment Types';
        $data['paymentModes'] = PaymentMode::orderBy('id')->get();
        $data['usage'] = Service::selectRaw('payment_mode_id, COUNT(*) as total')
            ->whereNotNull('payment_mode_id')
            ->groupBy('payment_mode_id')
            ->pluck('total', 'payment_mode_id');
        $data['protectedIds'] = self::PROTECTED_IDS;
        return view('admin.payment_modes.index', $data);
    }

    /**
     * The add form lives on the list page.
     */
    public function create()
    {
        return redirect()->route('admin.payment_modes.list');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->merge(['name' => $this->normalizeName($request->name)]);
        $request->validate([
            'name' => 'required|string|max:50|unique:payment_modes,name',
        ], [
            'name.unique' => 'This payment type already exists.',
        ]);

        try {
            PaymentMode::create(['name' => $request->name]);
            return redirect()->route('admin.payment_modes.list')
                ->with('success', '"' . self::label($request->name) . '" added');
        } catch (\Exception $e) {
            ErrorLog::create(['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Something went wrong');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $data['header_title'] = 'Edit Payment Type';
        $data['record'] = PaymentMode::findOrFail($id);
        $data['usedBy'] = Service::where('payment_mode_id', $id)->count();
        return view('admin.payment_modes.edit', $data);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $paymentMode = PaymentMode::findOrFail($id);

        $request->merge(['name' => $this->normalizeName($request->name)]);
        $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('payment_modes', 'name')->ignore($paymentMode->id)],
        ], [
            'name.unique' => 'Another payment type already has this name.',
        ]);

        try {
            $paymentMode->update(['name' => $request->name]);
            return redirect()->route('admin.payment_modes.list')
                ->with('success', 'Payment type renamed to "' . self::label($request->name) . '"');
        } catch (\Exception $e) {
            ErrorLog::create(['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Something went wrong');
        }
    }

    /**
     * Remove the specified resource from storage. Only unused payment types
     * can be deleted: services keep their payment_mode_id, and removing a
     * type they point to would leave their payment method blank.
     */
    public function destroy(Request $request)
    {
        $paymentMode = PaymentMode::findOrFail($request->id);

        if (in_array($paymentMode->id, self::PROTECTED_IDS)) {
            return redirect()->route('admin.payment_modes.list')
                ->with('error', '"' . self::label($paymentMode->name) . '" is used for the dashboard cash total and cannot be deleted.');
        }

        $usedBy = Service::where('payment_mode_id', $paymentMode->id)->count();
        if ($usedBy > 0) {
            return redirect()->route('admin.payment_modes.list')
                ->with('error', '"' . self::label($paymentMode->name) . '" is used by ' . $usedBy . ' services and cannot be deleted. You can rename it instead.');
        }

        try {
            $paymentMode->delete();
            return redirect()->route('admin.payment_modes.list')
                ->with('success', '"' . self::label($paymentMode->name) . '" deleted');
        } catch (\Exception $e) {
            ErrorLog::create(['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Something went wrong');
        }
    }

    /**
     * Payment types aren't soft-deleted, so there is no trash to show or
     * restore from, and the list is too short to need an export.
     */
    public function trashed()
    {
        return redirect()->route('admin.payment_modes.list');
    }

    public function restore($id)
    {
        return redirect()->route('admin.payment_modes.list');
    }

    public function export()
    {
        return redirect()->route('admin.payment_modes.list');
    }
}
