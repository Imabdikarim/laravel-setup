<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $projects = [
            [
                'title' => 'Nexcent',
                'slug' => 'nexcent',
                'category' => 'Landing page',
                'description' => 'A responsive landing page built with HTML and Tailwind CSS.',
                'stack' => ['HTML', 'Tailwind CSS'],
                'live_url' => 'https://nexcent12.vercel.app/',
                'status' => 'published',
            ],
            [
                'title' => 'NovaPOS',
                'slug' => 'novapos',
                'category' => 'Web dashboard',
                'description' => 'A point-of-sale dashboard built with Vue and Firebase.',
                'stack' => ['Vue.js', 'Firebase'],
                'live_url' => 'https://calculation-proj.vercel.app/',
                'status' => 'published',
            ],
            [
                'title' => 'Fresh Bowl',
                'slug' => 'fresh-bowl',
                'category' => 'Mobile UI',
                'description' => 'A mobile interface project built with React Native.',
                'stack' => ['React Native'],
                'live_url' => null,
                'status' => 'published',
            ],
        ];

        foreach ($projects as $project) {
            Project::updateOrCreate(['slug' => $project['slug']], $project);
        }
    }
}