<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Task;

class TaskController extends Controller
{
    /**
     * Update Task Status
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $task = Task::find($id);

        if (!$task) {
            return response()->json(['message' => 'Task not found'], 404);
        }

        // ✅ User can update only their assigned task
        if ($user->role !== 'admin' && $task->assigned_to !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'status' => 'required|in:TODO,IN_PROGRESS,DONE,OVERDUE'
        ]);

        $newStatus = $request->status;

        /**
         * 🔒 OVERDUE RULES
         */

        // ❌ Overdue → IN_PROGRESS not allowed
        if ($task->status === 'OVERDUE' && $newStatus === 'IN_PROGRESS') {
            return response()->json([
                'message' => 'Overdue task cannot move back to IN_PROGRESS'
            ], 403);
        }

        // ❌ Only Admin can close overdue task
        if ($task->status === 'OVERDUE' && $newStatus === 'DONE' && $user->role !== 'admin') {
            return response()->json([
                'message' => 'Only admin can close overdue tasks'
            ], 403);
        }

        $task->status = $newStatus;
        $task->save();

        return response()->json([
            'success' => true,
            'message' => 'Task updated successfully',
            'task' => $task
        ]);
    }

    /**
     * Create Task (Admin Only)
     */
    public function store(Request $request)
    {
        
        $user = $request->user();

        // ✅ role based check (NO policy)
        if ($user->role !== 'admin') {
            return response()->json([
                'message' => 'Only admin can create tasks'
            ], 403);
        }

        $validated = $request->validate([
            'project_id'  => 'required|exists:projects,id',
            'assigned_to' => 'required|exists:users,id',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'nullable|in:TODO,IN_PROGRESS,DONE,OVERDUE',
            'priority'    => 'nullable|in:LOW,MEDIUM,HIGH',
            'due_date'    => 'nullable|date',
        ]);

        $task = Task::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Task created successfully',
            'task'    => $task
        ], 201);
    }
     /**
     * Delete Task (Admin only)
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        // ✅ Only admin can delete task
        if ($user->role !== 'admin') {
            return response()->json([
                'message' => 'Only admin can delete tasks'
            ], 403);
        }

        $task = Task::find($id);

        if (!$task) {
            return response()->json([
                'message' => 'Task not found'
            ], 404);
        }

        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Task deleted successfully'
        ]);
    }

}
