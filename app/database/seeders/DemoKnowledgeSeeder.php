<?php

namespace Database\Seeders;

use App\Enums\KnowledgeStatus;
use App\Models\KnowledgeDocument;
use App\Models\User;
use App\Services\AI\KnowledgePublisher;
use Illuminate\Database\Seeder;

/**
 * Short illustrative texts written for the demonstration. The recorded approval
 * is synthetic so that retrieval can be shown. It is not a real clinical review.
 */
class DemoKnowledgeSeeder extends Seeder
{
    public function run(KnowledgePublisher $publisher): void
    {
        $author = User::query()->where('email', 'admin@demo.test')->value('id');
        $reviewer = User::query()->where('email', 'clinician@demo.test')->value('id');

        foreach ($this->documents() as $title => $content) {
            $document = KnowledgeDocument::firstOrCreate(['title' => "Demo reference: {$title}"], [
                'source_version' => 'demo-1',
                'content' => $content,
                'status' => KnowledgeStatus::Approved,
                'created_by' => $author,
                'reviewed_by' => $reviewer,
                'reviewed_at' => now(),
                'review_notes' => 'Synthetic approval for demonstration only. Not a clinical review.',
            ]);

            if ($document->wasRecentlyCreated) {
                $publisher->publish($document);
            }
        }

        KnowledgeDocument::firstOrCreate(['title' => 'Demo reference: Anaemia in adults'], [
            'source_version' => 'demo-1',
            'content' => "# Anaemia\n\nPallor, fatigue, dizziness and palpitations may suggest anaemia. Haemoglobin measurement helps to confirm it. The underlying cause, including malaria and nutritional deficiency, should be sought.",
            'status' => KnowledgeStatus::InReview,
            'created_by' => $author,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function documents(): array
    {
        return [
            'Fever and suspected malaria' => "# Assessment\n\nMalaria commonly presents with fever, chills, headache, sweating and body pain. These symptoms overlap with many infections, so symptoms alone cannot confirm malaria.\n\n# Testing\n\nA parasitological test, such as a rapid diagnostic test or blood film microscopy, is recommended for suspected malaria before treatment decisions where testing is available. A negative test should prompt a search for other causes of fever.\n\n# Danger signs\n\nAltered consciousness, convulsions, inability to drink, repeated vomiting, severe breathing difficulty and severe pallor are danger signs that need urgent assessment and referral.",
            'Prolonged fever and enteric fever' => "# Assessment\n\nTyphoid or enteric fever may cause prolonged fever with headache, abdominal pain, loss of appetite, constipation or diarrhoea. Early illness can resemble malaria, and the two can coexist.\n\n# Testing\n\nBlood culture is the preferred investigation where available. A single serological test is difficult to interpret in areas where typhoid is common.\n\n# Escalation\n\nSevere abdominal pain, bleeding or altered consciousness requires urgent referral.",
            'Cough, pneumonia and tuberculosis' => "# Short cough illness\n\nCough with sore throat or runny nose of short duration is often an upper respiratory infection. Fever with breathlessness, fast breathing, chest pain or low oxygen saturation raises concern for pneumonia.\n\n# Prolonged cough\n\nCough lasting two weeks or more, especially with night sweats, weight loss or coughing blood, needs evaluation for tuberculosis. Sputum molecular testing and chest X-ray are commonly used investigations.\n\n# Escalation\n\nSevere breathing difficulty or oxygen saturation below 90 percent requires emergency assessment.",
            'Raised glucose and diabetes' => "# Assessment\n\nExcessive thirst, frequent urination, weight loss, fatigue and blurred vision may suggest diabetes. Fasting glucose or HbA1c helps to confirm it. A single abnormal glucose result without symptoms should be repeated.\n\n# Escalation\n\nVomiting, dehydration or altered consciousness with high glucose requires emergency assessment.",
            'Blood pressure assessment' => "# Measurement\n\nHypertension is diagnosed from properly measured and repeated blood pressure readings. Headache, dizziness and blurred vision are not specific. Chest pain is not evidence of hypertension and needs separate urgent assessment.\n\n# Escalation\n\nVery high readings with chest pain, breathlessness, blurred vision or altered consciousness require emergency assessment.",
            'Diarrhoea, vomiting and urinary symptoms' => "# Gastroenteritis\n\nDiarrhoea with vomiting, nausea or abdominal pain is compatible with gastroenteritis. Hydration status should be assessed first. Inability to drink or drowsiness is a danger sign.\n\n# Urinary symptoms\n\nPainful urination with frequent urination suggests a urinary tract infection. Urinalysis supports the assessment. Fever with flank pain may indicate kidney involvement and needs prompt review.",
        ];
    }
}
