<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Firm;
use App\Models\Lawyer;
use Illuminate\Http\Request;

class LawyerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Firm $firm)
    {
        $lawyers = $firm->lawyers;

        $lawyers = $lawyers->each(function ($lawyer) use ($firm) {
            $lawyer->setAttribute('links', [
                'self' => route('api.firms.lawyers.show', ['firm' => $firm, 'lawyer' => $lawyer])
            ]);
        });

        return response()->json($lawyers);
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
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Firm $firm, Lawyer $lawyer)
    {
        $lawyer->load('phoneNumbers');

        return response()->json($lawyer);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Firm $firm, Lawyer $lawyer)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Firm $firm, Lawyer $lawyer)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Firm $firm, Lawyer $lawyer)
    {
        //
    }
}
