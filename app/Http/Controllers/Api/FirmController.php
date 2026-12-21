<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Firm;
use Illuminate\Http\Request;

class FirmController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $firms = Firm::all();

        $firms->each(function ($firm) {
            $firm->setAttribute('links', [
                'self' => route('api.firms.show', ['firm' => $firm])
            ]);
        });

        return response()->json($firms);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $firm = app(\App\Actions\Firm\CreateNewFirm::class)->handle($validated);

        return response()->json($firm, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Firm $firm)
    {
        $firm->load('offices');

        $firm->setAttribute('links', [
            'back' => route('api.firms.index'),
            'offices' => route('api.firms.offices.index', ['firm' => $firm]),
            'lawyers' => route('api.firms.lawyers.index', ['firm' => $firm])
        ]);

        return response()->json($firm);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Firm $firm)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Firm $firm)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Firm $firm)
    {
        $firm->delete();

        return response()->json(null, 204);
    }
}
