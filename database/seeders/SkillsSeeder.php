<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

class SkillsSeeder extends Seeder
{
    public function run(): void
    {
        $skills = [
            'Verbal communication',
            'Problem solving',
            'Punctuality',
            'Adaptability/Flexibility',
            'Responsibility',
            'Sociability',
            'Critical thinking',
            'Multi task',
            'Ability to apply knowledge',
            'Confidence',
            'Ability to work under pressure',
            'Attention to details',
            'Stress management',
            'Proactivity',
            'Face challenges',
            'Non-verbal communication',
            'Learn from mistakes',
            'Persuasion',
            'Ability to give and receive feedbacks',
            'Know how to listen',
            'Presentation abilities',
            'Conflict management',
            'Ability to motivate',
            'Empathy',
            'Discipline',
            'Respect',
            'Etiquette',
            'Knowing when to ask for help',
            'Innovation',
            'Work independently',
            'Creativity',
            'Knowing how to find information',
        ];

        foreach ($skills as $skill) {
            Skill::factory()->create([
                'name' => $skill,
            ]);
        }
    }
}