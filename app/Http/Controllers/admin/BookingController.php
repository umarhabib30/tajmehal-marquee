<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Dish;
use App\Models\DishPackage;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    // Index page
    public function index(Request $request)
    {
        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'day' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $query = Booking::with('customer');
        if (!empty($filters['day'])) {
            $query->whereDate('event_date', $filters['day']);
        } elseif (!empty($filters['month'])) {
            $start = Carbon::createFromFormat('!Y-m', $filters['month']);
            $query->where('event_date', '>=', $start->toDateString())
                ->where('event_date', '<', $start->copy()->addMonth()->toDateString());
        }

        $bookings = $query->orderByDesc('id')->get();

        $data = [
            'bookings' => $bookings,
            'heading' => 'Bookings',
            'active' => 'booking',
            'title' => 'Bookings List'
        ];

        return view('admin.bookings.index', $data);
    }

    public function pendingDues(Request $request)
    {
        $filters = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $month = isset($filters['month']) ? (int) $filters['month'] : null;
        $year = isset($filters['year']) ? (int) $filters['year'] : null;

        $paidFromPayments = '(SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.booking_id = bookings.id)';

        $query = Booking::query()
            ->with('customer')
            ->select([
                'bookings.*',
                DB::raw("GREATEST(bookings.total_amount - {$paidFromPayments}, 0) as pending_amount"),
            ])
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhereNotIn('status', [
                        Booking::STATUS_CANCELLED,
                        Booking::STATUS_QUOTATION,
                    ]);
            })
            ->whereRaw("GREATEST(bookings.total_amount - {$paidFromPayments}, 0) > 0");

        if ($year) {
            $query->whereYear('event_date', $year);
        }

        if ($month) {
            $query->whereMonth('event_date', $month);
        }

        $bookings = $query->orderByDesc('event_date')->orderByDesc('id')->get();
        $totalPending = (int) $bookings->sum('pending_amount');
        $totalBookingAmount = (int) $bookings->sum('total_amount');

        return view('admin.bookings.pending', [
            'bookings' => $bookings,
            'totalPending' => $totalPending,
            'totalBookingAmount' => $totalBookingAmount,
            'month' => $month,
            'year' => $year,
            'heading' => 'Pending Dues',
            'active' => 'booking',
            'title' => 'Pending Dues',
        ]);
    }

    // Show create form

    public function create($id = null)
    {
        $data = [
            'customers' => Customer::all(),
            'dishPackages' => DishPackage::with('dishes')->get(),  // loads dishes
            'dishes' => Dish::all(),
            'heading' => 'Add Booking',
            'active' => 'booking',
            'title' => 'Create Booking',
            'customer' => $id ? Customer::find($id) : null,
        ];

        return view('admin.bookings.create', $data);
    }

    // Store booking

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'customer_phone' => 'nullable|string|max:255',
            'customer_idcard' => 'nullable|string|max:255',
            'customer_address' => 'nullable|string|max:255',
            'event_type' => 'required|string|max:255',
            'hall_name' => 'required|string|max:255',
            'event_date' => 'required|date',
            'time_slot' => 'required|string|max:255',
            'start_time' => 'required',
            'end_time' => 'required',
            'package_id' => 'nullable|exists:dish_packages,id',
            'dishes' => 'nullable|string',  // comes as JSON string
            'decorations' => 'nullable|array',
            'decore_price' => 'nullable|numeric',
            'guests_count' => 'required|integer|min:1',
            'per_head_price' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric',
            'discount' => 'nullable|numeric|min:0',
            'advance_payment' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'remaining_amount' => 'required|numeric|min:0',
            'payment_method' => 'nullable|string|max:255',
            'customer_signature' => 'nullable|string',
            'manager_signature' => 'nullable|string',
            'notes' => 'nullable|string',
            'status' => ['nullable', Rule::in(Booking::allowedStatuses())],

        ]);

        // 🧠 Convert JSON/Array fields
        $validated['dishes'] = $request->filled('dishes') ? $request->dishes : json_encode([]);
        $validated['decorations'] = $request->filled('decorations') ? json_encode($request->decorations) : json_encode([]);
        $validated['booking_date'] = Carbon::now();
        $validated['decore_price'] = $request->decore_price ?? 0;
        $validated['tax_amount'] = $request->tax_amount ?? 0;
        $validated['discount'] = $request->discount ?? 0;
        $validated['advance_payment'] = $request->advance_payment ?? 0;
        $validated['status'] = $request->status ?? Booking::STATUS_ACTIVE;

        // ✅ DUPLICATE CHECK
        $duplicate = Booking::occupiesSlot()->whereDate('event_date', $request->event_date)
            ->where('hall_name', $request->hall_name)
            ->where('time_slot', $request->time_slot)
            ->first();

        if ($duplicate && $validated['status'] !== Booking::STATUS_CANCELLED) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'This hall is already booked for this date and time slot.');
        }


        // ✅ Create the booking
        $booking = Booking::create($validated);

        // ✅ Record initial payment (advance)
        if ($request->filled('advance_payment') && $request->advance_payment > 0) {
            Payment::create([
                'booking_id' => $booking->id,
                'amount' => $request->advance_payment,
                'payment_date' => Carbon::now(),
                'payment_method' => $request->payment_method ?? 'Not Specified',
            ]);
        }

        return redirect()->route('admin.booking.details.print',$booking->id)->with('success', 'Booking created successfully');
    }

    // Show single booking

    public function show($id)
    {
        $booking = Booking::with(['customer', 'dishPackage.dishes', 'payments'])->findOrFail($id);

        // Decode selected dishes and fetch their details
        $dishes = [];
        if (!empty($booking->dishes)) {
            $dishIds = json_decode($booking->dishes, true);
            if (is_array($dishIds) && count($dishIds) > 0) {
                $dishes = \App\Models\Dish::whereIn('id', $dishIds)->get();
            }
        }

        return view('admin.bookings.show', [
            'booking' => $booking,
            'heading' => 'Booking Details',
            'active' => 'booking',
            'title' => 'Booking Details',
            'dishes' => $dishes,
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Booking::allowedStatuses())],
        ]);

        DB::transaction(function () use ($request, $id, $validated) {
            $booking = Booking::lockForUpdate()->findOrFail($id);

            if ($validated['status'] !== Booking::STATUS_CANCELLED && $booking->status === Booking::STATUS_CANCELLED) {
                $conflict = Booking::occupiesSlot()->whereDate('event_date', $booking->event_date)
                    ->where('hall_name', $booking->hall_name)->where('time_slot', $booking->time_slot)
                    ->whereKeyNot($booking->id)->exists();
                if ($conflict) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'status' => 'This hall is already booked for this date and time slot.',
                    ]);
                }
            }
            if ($validated['status'] === Booking::STATUS_CANCELLED &&
                ($booking->status !== Booking::STATUS_CANCELLED || $request->boolean('record_refund'))) {
                $this->recordCancellationRefund($request, $booking);
            }

            $booking->fill($validated)->save();
        });

        return redirect()->route('admin.booking.show', $id)
            ->with('success', 'Booking status updated successfully.');
    }

    private function recordCancellationRefund(Request $request, Booking $booking): void
    {
        $this->recordRefundEntry(
            $request,
            $booking,
            minAmount: 0,
            paymentMethod: 'Cancellation refund'
        );
    }

    private function recordRefundEntry(
        Request $request,
        Booking $booking,
        int $minAmount = 0,
        string $paymentMethod = 'Refund'
    ): void {
        $availableRefund = max(0, (int) $booking->payments()->sum('amount'));
        $refund = Validator::make($request->only('refund_amount'), [
            'refund_amount' => ['required', 'integer', 'min:'.$minAmount, 'max:'.$availableRefund],
        ], [
            'refund_amount.max' => 'The refund cannot exceed the amount paid and not yet refunded.',
        ])->validate();

        if ($refund['refund_amount'] > 0) {
            $booking->payments()->create([
                'amount' => -$refund['refund_amount'],
                'payment_date' => $request->input('refund_date', Carbon::today()->toDateString()),
                'payment_method' => $request->input('refund_method', $paymentMethod),
            ]);
            $booking->remaining_amount += $refund['refund_amount'];
        }
    }

    // Edit booking form

    public function edit($id)
    {
        $booking = Booking::findOrFail($id);
        $customers = Customer::all();
        $dishPackages = DishPackage::with('dishes')->get();
        $dishes = Dish::all();

        // Decode JSON fields
        $booking->decorations = json_decode($booking->decorations, true) ?? [];
        $booking->dishes = json_decode($booking->dishes, true) ?? [];

        $data = [
            'booking' => $booking,
            'customers' => $customers,
            'dishPackages' => $dishPackages,
            'dishes' => $dishes,
            'heading' => 'Bookings',
            'active' => 'booking',
            'title' => 'Bookings List'
        ];

        return view('admin.bookings.edit', $data);
    }

    // Update booking

    public function update(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'customer_phone' => 'nullable|string|max:255',
            'customer_idcard' => 'nullable|string|max:255',
            'customer_address' => 'nullable|string|max:255',
            'event_type' => 'required|string|max:255',
            'hall_name' => 'required|string|max:255',
            'event_date' => 'required|date',
            'time_slot' => 'required|string|max:255',
            'start_time' => 'required',
            'end_time' => 'required',
            'package_id' => 'nullable|exists:dish_packages,id',
            'dishes' => 'nullable|string',
            'decorations' => 'nullable|array',
            'decore_price' => 'nullable|numeric',
            'guests_count' => 'required|integer|min:1',
            'per_head_price' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric',
            'discount' => 'nullable|numeric|min:0',
            'advance_payment' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'remaining_amount' => 'required|numeric|min:0',
            'payment_method' => 'nullable|string|max:255',
            'customer_signature' => 'nullable|string',
            'manager_signature' => 'nullable|string',
            'notes' => 'nullable|string',
            'status' => ['required', Rule::in(Booking::allowedStatuses())],

        ]);

        // ✅ Duplicate validation (same hall + same date + same time slot not allowed)
        $duplicate = Booking::occupiesSlot()->whereDate('event_date', $request->event_date)
            ->where('hall_name', $request->hall_name)
            ->where('time_slot', $request->time_slot)
            ->where('id', '!=', $request->id) // ✅ ignore current record
            ->first();

        if ($duplicate && $validated['status'] !== Booking::STATUS_CANCELLED) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'This hall is already booked for this date and time slot.');
        }

        // 🧠 Convert JSON fields
        $validated['dishes'] = $request->filled('dishes') ? $request->dishes : json_encode([]);
        $validated['decorations'] = $request->filled('decorations')
            ? json_encode($request->decorations)
            : json_encode([]);

        $validated['decore_price'] = $request->decore_price ?? 0;
        $validated['tax_amount'] = $request->tax_amount ?? 0;
        $validated['discount'] = $request->discount ?? 0;
        $validated['advance_payment'] = $request->advance_payment ?? 0;

        DB::transaction(function () use ($request, $validated) {
            $booking = Booking::lockForUpdate()->findOrFail($request->id);
            $booking->fill($validated);
            if ($validated['status'] === Booking::STATUS_CANCELLED) {
                $booking->remaining_amount = max(0, $booking->total_amount - $booking->payments()->sum('amount'));
                $this->recordCancellationRefund($request, $booking);
            }
            $booking->save();
        });

        return redirect()->route('admin.booking.index')->with('success', 'Booking updated successfully');
    }


   

    // AJAX - get customer details
    public function getCustomer($id)
    {
        $customer = Customer::findOrFail($id);

        return response()->json([
            'phone' => $customer->phone,
            'email' => $customer->email,
            'address' => $customer->address
        ]);
    }

    // AJAX - get dishes for selected package
    public function getPackageDishes($package_id)
    {
        $package = DishPackage::with('dishes')->findOrFail($package_id);

        return response()->json($package->dishes);
    }

    public function addPaymentPage($id)
    {
        $booking = Booking::with(['customer', 'payments'])->findOrFail($id);
        $data = [
            'booking' => $booking,
            'heading' => 'Bookings',
            'active' => 'booking',
            'title' => 'Bookings Payment'
        ];
        return view('admin.bookings.payment', $data);
    }

    public function addPayment(Request $request)
    {
        $request->validate([
            'booking_id' => 'required|exists:bookings,id',
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'payment_method' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($request) {
            $booking = Booking::lockForUpdate()->findOrFail($request->booking_id);
            $booking->remaining_amount -= $request->amount;
            $booking->save();

            $booking->payments()->create([
                'amount' => (int) $request->amount,
                'payment_date' => $request->payment_date,
                'payment_method' => $request->payment_method,
            ]);
        });

        return redirect()->back()->with('success', 'Payment added successfully.');
    }

    public function addRefund(Request $request, $id)
    {
        $request->validate([
            'refund_date' => ['nullable', 'date'],
            'refund_method' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $id) {
            $booking = Booking::lockForUpdate()->findOrFail($id);
            $this->recordRefundEntry($request, $booking, 1);
            $booking->save();
        });

        return redirect()->back()->with('success', 'Refund recorded successfully.');
    }

    public function updatePayment(Request $request, $payment)
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $payment) {
            $payment = Payment::query()->findOrFail($payment);
            $booking = Booking::lockForUpdate()->findOrFail($payment->booking_id);
            $oldAmount = (int) $payment->amount;
            $isRefund = $oldAmount < 0;
            $newAmount = $isRefund
                ? -abs((int) $validated['amount'])
                : abs((int) $validated['amount']);

            $otherNet = (int) $booking->payments()->whereKeyNot($payment->id)->sum('amount');
            $resultingNet = $otherNet + $newAmount;
            if ($resultingNet < 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'This change would make total refunds exceed total payments.',
                ]);
            }

            $payment->update([
                'amount' => $newAmount,
                'payment_date' => $validated['payment_date'],
                'payment_method' => $validated['payment_method'] ?: ($isRefund ? 'Refund' : $payment->payment_method),
            ]);

            // remaining moves opposite to ledger amount changes
            $booking->remaining_amount -= ($newAmount - $oldAmount);
            $booking->save();
        });

        return redirect()->back()->with('success', 'Payment entry updated successfully.');
    }

    public function extraGuest(Request $request)
    {
        $request->validate([
            'booking_id' => 'required|exists:bookings,id',
            'extra_guests' => 'required|integer|min:1',
            'per_head_price' => 'required|numeric|min:0',
        ]);

        $booking = Booking::findOrFail($request->booking_id);
        $additionalAmount = $request->extra_guests * $request->per_head_price;

        $booking->guests_count += $request->extra_guests;
        $booking->total_amount += $additionalAmount;
        $booking->remaining_amount += $additionalAmount;
        $booking->extra_guests = ($booking->extra_guests ?? 0) + $request->extra_guests;
        $booking->save();

        return redirect()->back()->with('success', 'Extra guests added successfully.');
    }

    public function invoice($id)
    {
        $booking = Booking::with(['customer', 'dishPackage.dishes', 'payments'])->findOrFail($id);

        // Decode custom dish selection
        $dishes = [];
        if (!empty($booking->dishes)) {
            $dishIds = json_decode($booking->dishes, true);
            if (is_array($dishIds) && count($dishIds) > 0) {
                $dishes = \App\Models\Dish::whereIn('id', $dishIds)->get();
            }
        }

        // Decode decorations safely
        $decorations = is_array($booking->decorations)
            ? $booking->decorations
            : (json_decode($booking->decorations, true) ?? []);

        // Calculate total paid
        $totalPaid = $booking->payments->sum('amount');

        return view('admin.bookings.invoice', [
            'booking' => $booking,
            'dishes' => $dishes,
            'decorations' => $decorations,
            'totalPaid' => $totalPaid,
            'heading' => 'Booking Invoice',
            'title' => 'Bookings Invoice',
            'active' => 'booking',
        ]);
    }

    public function printDetails($id)
    {
        $booking = Booking::with(['customer', 'dishPackage.dishes', 'payments'])->findOrFail($id);

        // Decode custom dish selection
        $dishes = [];
        if (!empty($booking->dishes)) {
            $dishIds = json_decode($booking->dishes, true);
            if (is_array($dishIds) && count($dishIds) > 0) {
                $dishes = \App\Models\Dish::whereIn('id', $dishIds)->get();
            }
        }

        // Decode decorations safely
        $decorations = is_array($booking->decorations)
            ? $booking->decorations
            : (json_decode($booking->decorations, true) ?? []);

        // Calculate total paid
        $totalPaid = $booking->payments->sum('amount');

        return view('admin.bookings.invoice_backup', [
            'booking' => $booking,
            'dishes' => $dishes,
            'decorations' => $decorations,
            'totalPaid' => $totalPaid,
            'heading' => 'Booking Invoice',
            'title' => 'Bookings Invoice',
            'active' => 'booking',
        ]);
    }
    public function destroy($id)
    {
        try {
            $booking = Booking::findOrFail($id);
            $booking->delete();

            return response()->json([
                'success' => true,
                'message' => 'Booking deleted successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete booking.'
            ]);
        }
    }
}
