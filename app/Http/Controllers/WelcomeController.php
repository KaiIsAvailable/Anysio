<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WelcomeController extends Controller
{
    public function index(): View
    {
        return view('welcome');
    }

    public function startDemo(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'string', 'in:owner,agent'],
        ]);

        $query = ['role' => $data['role']];
        if ($data['role'] === 'owner') {
            $query['has_agent'] = 'no';
        }
        $query['ref_code'] = 'FORDE-MXQ4';

        return redirect()->away('https://test-pms.anysio.com/register?'.http_build_query($query));
    }
}
