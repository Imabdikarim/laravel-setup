<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index(): JsonResponse
    {
        $projects = Project::latest()->get()->map(fn ($p) => $this->format($p));

        return response()->json(['data' => $projects]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:projects,slug'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string'],
            'stack' => ['required', 'array', 'min:1'],
            'stack.*' => ['string', 'max:50'],
            'live_url' => ['nullable', 'url'],
            'image' => ['nullable', 'image', 'max:2048'],
            'status' => ['required', 'in:draft,published'],
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('projects', 'public');
        }

        $project = Project::create($data);

        return response()->json(['data' => $this->format($project)], 201);
    }

    public function show(Project $project): JsonResponse
    {
        return response()->json(['data' => $this->format($project)]);
    }

    public function update(Request $request, Project $project): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('projects', 'slug')->ignore($project->id)],
            'category' => ['sometimes', 'required', 'string', 'max:100'],
            'description' => ['sometimes', 'required', 'string'],
            'stack' => ['sometimes', 'required', 'array', 'min:1'],
            'stack.*' => ['string', 'max:50'],
            'live_url' => ['nullable', 'url'],
            'image' => ['nullable', 'image', 'max:2048'],
            'status' => ['sometimes', 'required', 'in:draft,published'],
        ]);

        if ($request->hasFile('image')) {
            if ($project->image) {
                Storage::disk('public')->delete($project->image);
            }
            $data['image'] = $request->file('image')->store('projects', 'public');
        }

        $project->update($data);

        return response()->json(['data' => $this->format($project->fresh())]);
    }

    public function destroy(Project $project): JsonResponse
    {
        if ($project->image) {
            Storage::disk('public')->delete($project->image);
        }

        $project->delete();

        return response()->json(null, 204);
    }

    private function format(Project $project): array
    {
        return [
            'id' => $project->id,
            'title' => $project->title,
            'slug' => $project->slug,
            'category' => $project->category,
            'description' => $project->description,
            'stack' => $project->stack,
            'liveUrl' => $project->live_url,
            'image' => $project->image ? asset('storage/'.$project->image) : null,
            'status' => $project->status,
            'createdAt' => $project->created_at,
        ];
    }
}