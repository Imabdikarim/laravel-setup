<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\JsonResponse;

class PublicProjectController extends Controller
{
    public function index(): JsonResponse
    {
        $projects = Project::where('status', 'published')
            ->latest()
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'category' => $p->category,
                'description' => $p->description,
                'stack' => $p->stack,
                'liveUrl' => $p->live_url,
                'image' => $p->image ? asset('storage/'.$p->image) : null,
            ]);

        return response()->json(['data' => $projects]);
    }
}