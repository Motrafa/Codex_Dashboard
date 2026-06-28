<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\DbAi;
use App\Models\ChatSession;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AIController extends Controller
{
    // ردود الذكاء الاصطناعي المحلية (بدون API خارجي)
    private $aiResponses = [
        'greeting' => [
            'keywords' => ['مرحب', 'اهلا', 'سلام', 'hello', 'hi', 'السلام'],
            'response' => 'أهلاً بك! كيف يمكنني مساعدتك اليوم؟ أنا المساعد الذكي لمنصة المبرمجين.'
        ],
        'about' => [
            'keywords' => ['منصة', 'تطبيق', 'ماذا تقدم', 'خدماتكم'],
            'response' => 'نحن منصة متخصصة للمبرمجين! نقدم:' . "\n" . '- وظائف برمجية' . "\n" . '- منتجات اردوينو' . "\n" . '- استشارات برمجية' . "\n" . '- مجتمع للمبرمجين'
        ],
        'jobs' => [
            'keywords' => ['وظائف', 'عمل', 'job', 'فرصة'],
            'response' => 'يمكنك تصفح الوظائف المتاحة من خلال قسم الوظائف. الشركات تنشر فرص عمل مميزة للمبرمجين.'
        ],
        'products' => [
            'keywords' => ['منتجات', 'اردوينو', 'arduino', 'قطع', 'شراء'],
            'response' => 'لدينا مجموعة ممتازة من منتجات اردوينو! تصفح المتجر لترى أحدث القطع والإلكترونيات.'
        ],
        'consultation' => [
            'keywords' => ['استشارة', 'مساعدة', 'مشكلة', 'سؤال'],
            'response' => 'يمكنك طلب استشارة من خبرائنا المتخصصين. اختر مجال الخبرة المناسب واطرح سؤالك.'
        ],
        'contact' => [
            'keywords' => ['اتصال', 'رقم', 'جهة اتصال', 'حفظ رقم'],
            'response' => 'يمكنك حفظ جهات الاتصال وإدارة سجل المكالمات بسهولة من خلال تطبيقنا.'
        ],
        'farewell' => [
            'keywords' => ['شكرا', 'مع السلامة', 'باي', 'bye', 'thanks'],
            'response' => 'شكراً لتواصلك! نتمنى لك يوماً سعيداً. عد إلينا في أي وقت.'
        ],
        'default' => [
            'response' => 'شكراً لسؤالك! هل يمكنك توضيح أكثر؟ أنا هنا لمساعدتك في كل ما يتعلق بالبرمجة ومنصتنا.'
        ]
    ];

    // ==================== إدارة الجلسات ====================

    public function createSession(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'session_name' => 'nullable|string|max:200'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $session = ChatSession::create([
            'user_id' => $user->user_id,
            'session_name' => $request->session_name ?? 'محادثة ' . now()->format('Y-m-d H:i'),
            'status' => 'active',
            'message_count' => 0
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم إنشاء جلسة محادثة جديدة',
            'data' => $session
        ], 201);
    }

    public function getSessions(Request $request)
    {
        $user = $request->user();

        $sessions = ChatSession::where('user_id', $user->user_id)
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $sessions
        ]);
    }

    public function getMessages(Request $request, int $sessionId)
    {
        $user = $request->user();

        $session = ChatSession::where('session_id', $sessionId)
            ->where('user_id', $user->user_id)
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'الجلسة غير موجودة'
            ], 404);
        }

        $messages = ChatMessage::where('session_id', $sessionId)
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'session' => $session,
                'messages' => $messages
            ]
        ]);
    }

    public function deleteSession(Request $request, int $sessionId)
    {
        $user = $request->user();

        $session = ChatSession::where('session_id', $sessionId)
            ->where('user_id', $user->user_id)
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'الجلسة غير موجودة'
            ], 404);
        }

        ChatMessage::where('session_id', $sessionId)->delete();
        $session->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف الجلسة بنجاح'
        ]);
    }

    // ==================== AI المحلي (Rule-Based) ====================

    public function chat(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'message' => 'required|string|min:1|max:5000',
            'session_id' => 'nullable|exists:chat_sessions,session_id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $message = $request->message;
        $sessionId = $request->session_id;

        if (!$sessionId) {
            $session = ChatSession::create([
                'user_id' => $user->user_id,
                'session_name' => 'محادثة ' . now()->format('Y-m-d H:i'),
                'status' => 'active',
                'message_count' => 0
            ]);
            $sessionId = $session->session_id;
        } else {
            $session = ChatSession::where('session_id', $sessionId)
                ->where('user_id', $user->user_id)
                ->first();

            if (!$session) {
                return response()->json([
                    'success' => false,
                    'message' => 'الجلسة غير موجودة أو لا تملك صلاحية الوصول'
                ], 403);
            }
        }

        ChatMessage::create([
            'session_id' => $sessionId,
            'user_id' => $user->user_id,
            'sender_type' => 'user',
            'message' => $message
        ]);

        $aiResponse = $this->generateAIResponse($message);

        ChatMessage::create([
            'session_id' => $sessionId,
            'user_id' => $user->user_id,
            'sender_type' => 'ai',
            'message' => $message,
            'ai_response' => $aiResponse
        ]);

        $session->increment('message_count');
        $session->update(['last_message_at' => now()]);

        DbAi::create([
            'user_id' => $user->user_id,
            'name_chat' => substr($message, 0, 100),
            'description' => $aiResponse,
            'ai_type' => 'rule_based'
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'session_id' => $sessionId,
                'ai_response' => $aiResponse,
                'response_time' => now()->toDateTimeString()
            ]
        ]);
    }

    private function generateAIResponse(string $message)
    {
        $messageLower = mb_strtolower($message);

        foreach ($this->aiResponses as $type => $data) {
            if ($type === 'default') continue;

            if (isset($data['keywords'])) {
                foreach ($data['keywords'] as $keyword) {
                    if (mb_strpos($messageLower, mb_strtolower($keyword)) !== false) {
                        return $data['response'];
                    }
                }
            }
        }

        return $this->aiResponses['default']['response'];
    }

    // ==================== Mock Mode (محاكاة) ====================

    public function mockChat(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'message' => 'required|string|min:1|max:5000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $message = $request->message;
        
        $response = 'شكراً لتواصلك! أنا المساعد الذكي لمنصة المبرمجين. كيف يمكنني مساعدتك؟';
        
        if (str_contains($message, 'مرحب') || str_contains($message, 'اهلا')) {
            $response = 'أهلاً بك! كيف يمكنني مساعدتك اليوم؟';
        } elseif (str_contains($message, 'اردوينو')) {
            $response = 'الأردوينو هي منصة إلكترونية مفتوحة المصدر تستخدم لبناء المشاريع التفاعلية بسهولة.';
        } elseif (str_contains($message, 'منتج')) {
            $response = 'يمكنك تصفح المنتجات من قسم المنتجات. لدينا مجموعة ممتازة من قطع اردوينو.';
        } elseif (str_contains($message, 'وظيفة')) {
            $response = 'نوفر العديد من الوظائف في مجال البرمجة. تصفح قسم الوظائف للمزيد.';
        } elseif (str_contains($message, 'شكرا')) {
            $response = 'العفو! أنا سعيد بمساعدتك.';
        } elseif (str_contains($message, 'مع السلامة')) {
            $response = 'مع السلامة! نتمنى لك يوماً سعيداً.';
        }
        
        try {
            DbAi::create([
                'user_id' => $request->user()->user_id,
                'name_chat' => substr($message, 0, 100),
                'description' => $response,
                'ai_type' => 'mock'
            ]);
        } catch (\Exception $e) {
            // تجاهل خطأ الحفظ
        }
        
        return response()->json([
            'success' => true,
            'response' => $response
        ]);
    }

    // ==================== تاريخ المحادثات ====================

    public function history(Request $request)
    {
        $user = $request->user();

        $history = DbAi::where('user_id', $user->user_id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $history
        ]);
    }

    // ==================== Gemini API (المعدل) ====================

    public function geminiChat(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'message' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'مفتاح Gemini API غير موجود'
            ], 500);
        }

        // ✅ تم التعديل: استخدام نموذج مجاني ومستقر
        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash-lite:generateContent?key=" . $apiKey;

        // ✅ إعدادات إضافية لتحسين الردود
        $data = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $request->message]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'maxOutputTokens' => 800,
            ]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        // ✅ معالجة الأخطاء بشكل أفضل
        if ($httpCode === 200) {
            $result = json_decode($response, true);
            
            // استخراج الرد بشكل آمن
            $aiResponse = 'عذراً، لم أتمكن من الرد';
            if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
                $aiResponse = $result['candidates'][0]['content']['parts'][0]['text'];
            }

            DbAi::create([
                'user_id' => $request->user()->user_id,
                'name_chat' => substr($request->message, 0, 100),
                'description' => $aiResponse,
                'ai_type' => 'gemini'
            ]);

            return response()->json([
                'success' => true,
                'response' => $aiResponse
            ]);
        }

        // ✅ رسائل خطأ واضحة
        $errorMessage = 'فشل الاتصال بـ Gemini API';
        if ($httpCode === 429) {
            $errorMessage = 'تم تجاوز الحد المجاني. حاول مرة أخرى بعد قليل.';
        } elseif ($httpCode === 403) {
            $errorMessage = 'مفتاح API غير صالح. تأكد من إدخاله بشكل صحيح.';
        } elseif ($httpCode === 400) {
            $errorMessage = 'طلب غير صالح. تأكد من صحة الرسالة.';
        } elseif (!empty($curlError)) {
            $errorMessage = 'خطأ في الاتصال: ' . $curlError;
        }

        return response()->json([
            'success' => false,
            'message' => $errorMessage,
            'code' => $httpCode
        ], 500);
    }

    public function testGemini()
    {
        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'مفتاح Gemini API غير موجود'
            ], 500);
        }

        // ✅ اختبار حقيقي للـ API
        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash-lite:generateContent?key=" . $apiKey;
        
        $data = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => 'Say hello']
                    ]
                ]
            ]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return response()->json([
            'success' => true,
            'message' => 'Gemini API key exists',
            'api_key_preview' => substr($apiKey, 0, 10) . '...',
            'test_status' => $httpCode === 200 ? 'working' : 'failed',
            'test_response' => $httpCode === 200 ? json_decode($response, true) : null
        ]);
    }
}