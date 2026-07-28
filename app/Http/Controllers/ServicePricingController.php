<?php

namespace App\Http\Controllers;

use App\Models\ServiceType;
use App\Models\PricingRule;
use Illuminate\Http\Request;

class ServicePricingController extends Controller
{
    // Fetches all services with their dynamic pricing
    public function index()
    {
        $services = ServiceType::with('pricingRules')->get();
        return response()->json($services);
    }

    public function storeService(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'description' => 'nullable|string',
            'turnaround_hours' => 'required|integer',
        ]);

        $service = ServiceType::create($request->all());
        
        return response()->json([
            'message' => 'Service created successfully',
            'service' => $service
        ], 201);
    }

    public function storePricing(Request $request, $serviceTypeId)
    {
        $request->validate([
            'item_name' => 'required|string',
            'pricing_model' => 'required|in:per_piece,per_kg,bulk,commercial',
            'price' => 'required|numeric',
        ]);

        $service = ServiceType::findOrFail($serviceTypeId);
        $pricing = $service->pricingRules()->create($request->all());

        return response()->json([
            'message' => 'Pricing rule added successfully',
            'pricing' => $pricing
        ], 201);
    }
}