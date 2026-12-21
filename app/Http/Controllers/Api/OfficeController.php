<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OfficeResource;
use App\Models\Office;
use App\Models\Firm;
use Illuminate\Http\Request;

class OfficeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Firm $firm)
    {
        $offices = Office::where('firm_id', $firm->id)->with('place', 'phoneNumber')->get();

        return OfficeResource::collection($offices);

        // $offices = $firm->offices;
        return response()->json($offices);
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
    public function store(Request $request, Firm $firm)
    {
        $validated = $request->all();

        $office = $firm->offices()->create($validated);
        return response()->json($office);
    }

    /**
     * Display the specified resource.
     */
    public function show(Firm $firm, Office $office)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Firm $firm, Office $office)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Firm $firm, Office $office)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Firm $firm, Office $office)
    {
        //
    }
}
