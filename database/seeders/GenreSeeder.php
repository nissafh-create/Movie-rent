<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Genre;

class GenreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $genres = [
            ['name' => 'Action', 'icon' => 'bolt', 'description' => 'Fast-paced and lots of action.'],
            ['name' => 'Drama', 'icon' => 'face-frown', 'description' => 'Serious and emotionally driven narratives.'],
            ['name' => 'Comedy', 'icon' => 'face-smile', 'description' => 'Light-hearted and intended to make you laugh.'],
            ['name' => 'Romance', 'icon' => 'heart', 'description' => 'Stories emphasizing romantic relationships.'],
            ['name' => 'Horror', 'icon' => 'fire', 'description' => 'Intended to frighten, scare, or disgust.'],
            ['name' => 'Sci-Fi', 'icon' => 'cpu-chip', 'description' => 'Speculative fiction based on imagined future scientific or technological advances.'],
            ['name' => 'Thriller', 'icon' => 'exclamation-triangle', 'description' => 'Characterized by tension and excitement.'],
            ['name' => 'Fantasy', 'icon' => 'sparkles', 'description' => 'Features magical and supernatural elements.'],
            ['name' => 'Adventure', 'icon' => 'globe-alt', 'description' => 'Exciting journey or undertaking.'],
            ['name' => 'Animation', 'icon' => 'film', 'description' => 'Film made by photographing a series of drawings or computer animations.'],
            ['name' => 'Crime', 'icon' => 'shield-exclamation', 'description' => 'Focuses on the lives of criminals and the consequences of their crimes.'],
            ['name' => 'Documentary', 'icon' => 'document-text', 'description' => 'Non-fictional motion picture intended to document some aspect of reality.'],
        ];

        foreach ($genres as $genre) {
            Genre::firstOrCreate(
                ['name' => $genre['name']],
                ['icon' => $genre['icon'], 'description' => $genre['description']]
            );
        }
    }
}
