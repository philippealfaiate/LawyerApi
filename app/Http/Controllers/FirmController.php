<?php

namespace App\Http\Controllers;

use App\Models\Firm;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FirmController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $firms = Firm::all();
        return view('firms.index', compact('firms'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('firms.create');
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

        return redirect()->route('firms.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Firm $firm)
    {
        return view('firms.show', compact('firm'));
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
        //
    }
}
