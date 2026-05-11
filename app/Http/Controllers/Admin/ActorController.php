<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Actor;
use Illuminate\Http\Request;

/**
 * Admin ActorController
 * 
 * Provides Create, Read, Update, and Delete options for managing actors via the Admin Panel.
 */
class ActorController extends Controller
{
    /**
     * Display a paginated listing of actors.
     */
    public function index()
    {
        $actors = Actor::with('movies')->latest()->paginate(15);
        return view('admin.actors.index', compact('actors'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.actors.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'birth_date' => 'nullable|date',
            'photo' => 'nullable|string|max:2048',
            'description' => 'nullable|string',
        ]);

        Actor::create($validated);

        return redirect()->route('admin.actors.index')->with('success', 'Actor created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Actor $actor)
    {
        return view('admin.actors.edit', compact('actor'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Actor $actor)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'birth_date' => 'nullable|date',
            'photo' => 'nullable|string|max:2048',
            'description' => 'nullable|string',
        ]);

        $actor->update($validated);

        return redirect()->route('admin.actors.index')->with('success', 'Actor updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Actor $actor)
    {
        $actor->delete();
        return redirect()->route('admin.actors.index')->with('success', 'Actor deleted.');
    }
}
