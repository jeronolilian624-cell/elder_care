<?php
// ================================================
// GROQ AI HELPER
// Shared functions for Groq Cloud API calls
// ================================================

define('GROQ_API_KEY', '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');
define('GROQ_API_URL', 'https://api.groq.com/openai/v1/chat/completions');
define('GROQ_MODEL',   'llama-3.3-70b-versatile');

/**
 * Call Groq API and return the assistant message content.
 * Returns string on success, or throws RuntimeException on failure.
 */
function groqChat(string $systemPrompt, string $userMessage, int $maxTokens = 1500): string {
    $payload = json_encode([
        'model'       => GROQ_MODEL,
        'max_tokens'  => $maxTokens,
        'temperature' => 0.4,
        'messages'    => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user',   'content' => $userMessage],
        ],
    ]);

    $ch = curl_init(GROQ_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . GROQ_API_KEY,
        ],
    ]);

    $raw  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) throw new RuntimeException("cURL error: $err");

    $data = json_decode($raw, true);

    if ($code !== 200) {
        $msg = $data['error']['message'] ?? $raw;
        throw new RuntimeException("Groq API error ($code): $msg");
    }

    return trim($data['choices'][0]['message']['content'] ?? '');
}

/**
 * Build a rich patient context string from DB data.
 */
function buildPatientContext(array $p, array $vitals, array $meds, array $conditions): string {
    $age   = (int) date_diff(date_create($p['date_of_birth']), date_create('today'))->y;
    $bmi   = null;
    $latest = $vitals[0] ?? [];

    if (!empty($latest['weight']) && !empty($latest['height'])) {
        $hm  = $latest['height'] / 100;
        $bmi = round($latest['weight'] / ($hm * $hm), 1);
    }

    $med_list = implode(', ', array_map(
        fn($m) => $m['name'] . ' ' . $m['dosage'] . ' (' . $m['frequency'] . ')',
        $meds
    ));

    $vital_summary = '';
    if ($latest) {
        $vital_summary = "Latest vitals: BP {$latest['bp_systolic']}/{$latest['bp_diastolic']} mmHg, "
            . "Heart Rate {$latest['heart_rate']} bpm, "
            . "Glucose {$latest['glucose_level']} mg/dL, "
            . "Temperature {$latest['temperature']}°C, "
            . "O₂ Saturation {$latest['oxygen_saturation']}%, "
            . "Weight {$latest['weight']} kg"
            . ($bmi ? ", BMI $bmi" : '') . ".";
    }

    $trend = '';
    if (count($vitals) >= 3) {
        $bpVals  = array_filter(array_column($vitals, 'bp_systolic'));
        $glVals  = array_filter(array_column($vitals, 'glucose_level'));
        $avgBP   = $bpVals  ? round(array_sum($bpVals)  / count($bpVals),  1) : 'N/A';
        $avgGL   = $glVals  ? round(array_sum($glVals)  / count($glVals),  1) : 'N/A';
        $trend = "7-day averages: BP systolic $avgBP mmHg, Glucose $avgGL mg/dL.";
    }

    return "Patient: {$p['full_name']}, Age: $age years, Gender: {$p['gender']}, Blood Type: " . ($p['blood_type'] ?? 'Unknown') . ".
Medical conditions: " . ($p['medical_conditions'] ?? 'None') . ".
Known allergies: " . ($p['allergies'] ?? 'None') . ".
$vital_summary
$trend
Current medications: " . ($med_list ?: 'None') . ".
Alert level: " . ($latest['alert_level'] ?? 'normal') . ".";
}
