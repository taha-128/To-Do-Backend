<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status', 'all');
        $query = $request->user()->tasks()->select('id', 'title', 'is_completed', 'due_date', 'image', 'created_at');

        if ($status === 'completed') {
            $query->where('is_completed', true);
        } elseif ($status === 'pending') {
            $query->where('is_completed', false);
        }

        $tasks = $query->latest()->get()->map(function (Task $task) {
            return [
                'id' => $task->id,
                'title' => $task->title,
                'is_completed' => $task->is_completed,
                'due_date' => optional($task->due_date)->format('Y-m-d'),
                'image_url' => $task->image_url,
            ];
        });

        return response()->json($tasks);
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $data = $request->validated();

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('task_images', 'public');
        }

        $task = $request->user()->tasks()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'image' => $imagePath,
        ]);

        return response()->json([
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'is_completed' => $task->is_completed,
            'due_date' => optional($task->due_date)->format('Y-m-d'),
            'image_url' => $task->image_url,
            'created_at' => $task->created_at?->toISOString(),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $task = $request->user()->tasks()->findOrFail($id);

        return response()->json([
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'is_completed' => $task->is_completed,
            'due_date' => optional($task->due_date)->format('Y-m-d'),
            'image_url' => $task->image_url,
        ]);
    }

    public function update(UpdateTaskRequest $request, int $id): JsonResponse
    {
        $task = $request->user()->tasks()->findOrFail($id);
        $data = $request->validated();

        if (array_key_exists('title', $data)) {
            $task->title = $data['title'];
        }
        if (array_key_exists('description', $data)) {
            $task->description = $data['description'];
        }
        if (array_key_exists('is_completed', $data)) {
            $task->is_completed = (bool) $data['is_completed'];
        }
        if (array_key_exists('due_date', $data)) {
            $task->due_date = $data['due_date'];
        }

        if ($request->hasFile('image')) {
            if ($task->image) {
                Storage::disk('public')->delete($task->image);
            }
            $task->image = $request->file('image')->store('task_images', 'public');
        }

        $task->save();

        return response()->json([
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'is_completed' => $task->is_completed,
            'due_date' => optional($task->due_date)->format('Y-m-d'),
            'image_url' => $task->image_url,
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $task = $request->user()->tasks()->findOrFail($id);

        if ($task->image) {
            Storage::disk('public')->delete($task->image);
        }

        $task->delete();

        return response()->json(null, 204);
    }
}

