<?php

namespace App\Http\Controllers;

use App\Models\ServiceType;
use App\Models\PricingRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
        // 1. Validate incoming form data (including the image file)
        $request->validate([
            'name' => 'required|string',
            'description' => 'nullable|string',
            'turnaround_hours' => 'required|integer',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120', // Max 5MB
        ]);

        $data = $request->only(['name', 'description', 'turnaround_hours']);

        // 2. Handle the Image Upload
        if ($request->hasFile('image_file') && $request->file('image_file')->isValid()) {
            // Save inside storage/app/public/services
            $path = $request->file('image_file')->store('services', 'public');
            
            // Generate the full public URL (http://localhost:8080/storage/services/...)
            $data['image_url'] = asset('storage/' . $path);
        }

        // 3. Save to database
        $service = ServiceType::create($data);
        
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