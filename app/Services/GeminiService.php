<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    protected $apiKey;
    protected $apiUrl;

    public function __construct()
    {
        $this->apiKey = env('GEMINI_API_KEY');
        $this->apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent';
    }

    /**
     * إرسال رسالة إلى Gemini والحصول على رد
     */
    public function chat($message)
    {
        try {
            $response = Http::post($this->apiUrl . '?key=' . $this->apiKey, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $message]
                        ]
                    ]
                ]
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return $data['candidates'][0]['content']['parts'][0]['text'] ?? 'عذراً، لم أتمكن من الرد';
            }

            Log::error('Gemini API Error: ' . $response->body());
            return 'عذراً، حدث خطأ في الاتصال بـ Gemini';

        } catch (\Exception $e) {
            Log::error('Gemini Exception: ' . $e->getMessage());
            return 'عذراً، حدث خطأ: ' . $e->getMessage();
        }
    }

    /**
     * اختبار الاتصال بـ Gemini
     */
    public function testConnection()
    {
        return $this->chat('Say "API is working" in Arabic');
    }
}