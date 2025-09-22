<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Reserva;

class ProfileController extends Controller
{
    public function getUserBookings(Request $request)
    {
        $user = Auth::user();
        $today = now();

        $query = Reserva::where('user_id', $user->id)
                ->where('status', '!=', 'pendente')
                ->with('quadra');

        $filter = $request->query('filter', 'ativas');

        switch ($filter) {
            case 'ativas':
                $this->applyAtivasFilter($query, $today);
                break;

            case 'passadas':
                $this->applyPassadasFilter($query, $today);
                break;

            case 'fila':
                $query->where('status', 'pending');
                break;

            case 'todas':
                // sem filtro adicional
                break;

            default:
                $this->applyAtivasFilter($query, $today);
                break;
        }

        $reservas = $query->orderBy('data', 'asc')
                          ->orderBy('slot', 'asc')
                          ->get();

        return response()->json([
            'message' => 'Reservas do usuário recuperadas com sucesso.',
            'data' => $reservas
        ]);
    }

    private function applyAtivasFilter($query, $today)
    {
        $query->whereDate('data', '>=', $today->toDateString())
              ->where('status', 'confirmada');
    }

    private function applyPassadasFilter($query, $today)
    {
        $query->where(function ($q) use ($today) {
            $q->whereDate('data', '<', $today->toDateString())
              ->orWhere(function ($q2) use ($today) {
                  $q2->whereDate('data', $today->toDateString())
                     ->where('slot', '<', $today->format('H:i'));
              });
        });
    }
}
