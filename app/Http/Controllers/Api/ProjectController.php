<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Project;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        // Eager load tasks
        $user = $request->user();
        if ($user->role === 'admin') {
        // Admin sees all projects
        $projects = Project::with('tasks')->get();
    } else {
        // Normal user: only projects where user has tasks
        $projects = Project::whereHas('tasks', function ($query) use ($user) {
            $query->where('assigned_to', $user->id);
        })->with(['tasks' => function ($q) use ($user) {
            // Only include tasks assigned to this user
            $q->where('assigned_to', $user->id);
        }])->get();
    }
        return response()->json($projects);
    }

    public function show($id)
    {
        $project = Project::with('tasks')->findOrFail($id);
        return response()->json($project);
    }
    public function store(Request $request)
    {
        $user = $request->user();

        // Only admins can create projects
        if ($user->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $project = \App\Models\Project::create([
            'name' => $request->name,
            'description' => $request->description ?? '',
        ]);

        return response()->json($project, 201);
    }
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        // ✅ Only admin can delete project
        if ($user->role !== 'admin') {
            return response()->json([
                'message' => 'Only admin can delete projects'
            ], 403);
        }

        $project = Project::find($id);

        if (!$project) {
            return response()->json([
                'message' => 'Project not found'
            ], 404);
        }

        // Optional: delete related tasks automatically
        $project->tasks()->delete();

        $project->delete();

        return response()->json([
            'success' => true,
            'message' => 'Project deleted successfully'
        ]);
    }
}
