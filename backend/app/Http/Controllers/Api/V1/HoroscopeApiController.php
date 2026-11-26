<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HoroscopeApiController extends Controller
{
    /**
     * Get today's daily horoscopes for all 12 zodiac signs.
     *
     * GET /api/v1/horoscopes
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'date'   => now()->toDateString(),
            'data'   => array_values($this->horoscopesData()),
        ]);
    }

    /**
     * Get today's daily horoscope for a specific zodiac sign.
     *
     * GET /api/v1/horoscopes/{sign}
     */
    public function show(string $sign): JsonResponse
    {
        $key = strtolower(trim($sign));
        $all = $this->horoscopesData();

        if (! isset($all[$key])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid zodiac sign. Supported signs: ' . implode(', ', array_keys($all)),
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'date'   => now()->toDateString(),
            'data'   => $all[$key],
        ]);
    }

    private function horoscopesData(): array
    {
        return [
            'aries' => [
                'sign' => 'Aries',
                'date_range' => 'Mar 21 - Apr 19',
                'element' => 'Fire',
                'lucky_color' => 'Crimson Red',
                'lucky_number' => 9,
                'mood' => 'Energetic',
                'prediction' => 'Strong planetary alignment supports bold career moves today. Avoid impulsive spending in the evening.',
            ],
            'taurus' => [
                'sign' => 'Taurus',
                'date_range' => 'Apr 20 - May 20',
                'element' => 'Earth',
                'lucky_color' => 'Emerald Green',
                'lucky_number' => 6,
                'mood' => 'Grounded',
                'prediction' => 'Financial stability improves through steady efforts. Family conversations bring clarity and warmth.',
            ],
            'gemini' => [
                'sign' => 'Gemini',
                'date_range' => 'May 21 - Jun 20',
                'element' => 'Air',
                'lucky_color' => 'Golden Yellow',
                'lucky_number' => 5,
                'mood' => 'Curious',
                'prediction' => 'Communication flows smoothly today. An unexpected message may open a rewarding professional opportunity.',
            ],
            'cancer' => [
                'sign' => 'Cancer',
                'date_range' => 'Jun 21 - Jul 22',
                'element' => 'Water',
                'lucky_color' => 'Pearl White',
                'lucky_number' => 2,
                'mood' => 'Reflective',
                'prediction' => 'Trust your intuition on personal decisions. Prioritize rest and emotional balance over busywork.',
            ],
            'leo' => [
                'sign' => 'Leo',
                'date_range' => 'Jul 23 - Aug 22',
                'element' => 'Fire',
                'lucky_color' => 'Sunburst Orange',
                'lucky_number' => 1,
                'mood' => 'Confident',
                'prediction' => 'Your leadership shines in group settings. Recognition for past hard work is likely before week end.',
            ],
            'virgo' => [
                'sign' => 'Virgo',
                'date_range' => 'Aug 23 - Sep 22',
                'element' => 'Earth',
                'lucky_color' => 'Olive Green',
                'lucky_number' => 5,
                'mood' => 'Focused',
                'prediction' => 'Organizing pending tasks clears mental clutter. Pay attention to hydration and light exercise.',
            ],
            'libra' => [
                'sign' => 'Libra',
                'date_range' => 'Sep 23 - Oct 22',
                'element' => 'Air',
                'lucky_color' => 'Sky Blue',
                'lucky_number' => 7,
                'mood' => 'Harmonious',
                'prediction' => 'Partnerships thrive under balanced dialogue. A creative idea gains support from someone you trust.',
            ],
            'scorpio' => [
                'sign' => 'Scorpio',
                'date_range' => 'Oct 23 - Nov 21',
                'element' => 'Water',
                'lucky_color' => 'Deep Maroon',
                'lucky_number' => 8,
                'mood' => 'Determined',
                'prediction' => 'Deep focus helps you solve a tricky financial or work puzzle. Keep long-term plans private for now.',
            ],
            'sagittarius' => [
                'sign' => 'Sagittarius',
                'date_range' => 'Nov 22 - Dec 21',
                'element' => 'Fire',
                'lucky_color' => 'Royal Purple',
                'lucky_number' => 3,
                'mood' => 'Optimistic',
                'prediction' => 'Travel, learning, and spiritual growth are favored today. Say yes to expanding your perspective.',
            ],
            'capricorn' => [
                'sign' => 'Capricorn',
                'date_range' => 'Dec 22 - Jan 19',
                'element' => 'Earth',
                'lucky_color' => 'Charcoal Grey',
                'lucky_number' => 4,
                'mood' => 'Disciplined',
                'prediction' => 'Practical planning pays off in long-term investments. A mentor may share valuable advice.',
            ],
            'aquarius' => [
                'sign' => 'Aquarius',
                'date_range' => 'Jan 20 - Feb 18',
                'element' => 'Air',
                'lucky_color' => 'Electric Blue',
                'lucky_number' => 11,
                'mood' => 'Innovative',
                'prediction' => 'Fresh ideas spark enthusiasm among peers. Collaboration brings breakthroughs faster than working solo.',
            ],
            'pisces' => [
                'sign' => 'Pisces',
                'date_range' => 'Feb 19 - Mar 20',
                'element' => 'Water',
                'lucky_color' => 'Seafoam Green',
                'lucky_number' => 7,
                'mood' => 'Compassionate',
                'prediction' => 'Artistic and spiritual pursuits feel deeply fulfilling today. Reconnect with an old friend.',
            ],
        ];
    }
}

