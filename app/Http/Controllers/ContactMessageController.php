<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    // Public endpoint: Receives form data from the Contact Page
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'message' => 'required|string',
        ]);

        $message = ContactMessage::create($validated);

        return response()->json([
            'message' => 'Your message has been sent successfully!',
            'data' => $message
        ], 201);
    }

    // Admin endpoint: Fetches all contact messages for the dashboard
    public function index()
    {
        $messages = ContactMessage::latest()->get();
        return response()->json($messages);
    }

    // Admin endpoint: Marks a message as read
    public function markAsRead($id)
    {
        $message = ContactMessage::findOrFail($id);
        $message->update(['read_at' => now()]);

        return response()->json(['message' => 'Message marked as read']);
    }

    // Admin endpoint: Deletes a message
    public function destroy($id)
    {
        $message = ContactMessage::findOrFail($id);
        $message->delete();

        return response()->json(['message' => 'Message deleted successfully']);
    }
}