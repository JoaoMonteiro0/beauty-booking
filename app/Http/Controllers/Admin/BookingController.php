<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $filters = $request->validate([
            'status' => [
                'nullable',
                Rule::in(['pending', 'confirmed', 'cancelled', 'completed']),
            ],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $bookings = Booking::with('service')

            // Filtrar pelo estado
            ->when($filters['status'] ?? null, function (Builder $query, string $status) {
                $query->where('status', $status);
            })

            // Pesquisar clientes
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {

                $search = trim($search);

                $query->where(function (Builder $query) use ($search) {
                    $query->where('client_name', 'like', "%{$search}%")
                        ->orWhere('client_email', 'like', "%{$search}%")
                        ->orWhere('client_phone', 'like', "%{$search}%");
                });
            })

            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'filters' => $filters,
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
