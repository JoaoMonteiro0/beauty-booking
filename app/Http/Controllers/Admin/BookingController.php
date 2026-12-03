<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $bookings = Booking::with('service')
            ->latest()
            ->get();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
        ]);
    }

    public function confirm(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);

        if ($booking->status !== 'pending') {
            return to_route('admin.bookings.index')
                ->with('error', 'Esta marcação já não pode ser confirmada.');
        }

        $booking->update([
            'status' => 'confirmed',
        ]);

        return to_route('admin.bookings.index')
            ->with('success', 'Marcação confirmada com sucesso!');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);

        if (!in_array($booking->status, ['pending', 'confirmed'], true)) {
            return to_route('admin.bookings.index')
                ->with('error', 'Esta marcação já não pode ser cancelada.');
        }

        $booking->update([
            'status' => 'cancelled',
        ]);

        return to_route('admin.bookings.index')
            ->with('success', 'Marcação cancelada com sucesso!');
    }
}
