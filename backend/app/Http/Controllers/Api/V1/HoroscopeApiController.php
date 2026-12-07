<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Horoscope;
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
        $today = now()->toDateString();

        return response()->json([
            'status' => 'success',
            'date'   => $today,
            'data'   => array_values($this->horoscopesForDate($today)),
        ]);
    }

    /**
     * Get today's daily horoscope for a specific zodiac sign.
     *
     * GET /api/v1/horoscopes/{sign}
     */
    public function show(string $sign): JsonResponse
    {
        $key   = strtolower(trim($sign));
        $today = now()->toDateString();
        $all   = $this->horoscopesForDate($today);

        if (! isset($all[$key])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid zodiac sign. Supported signs: ' . implode(', ', array_keys($all)),
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'date'   => $today,
            'data'   => $all[$key],
        ]);
    }

    /**
     * Merge database-stored horoscopes for the given date with rotating daily entries.
     */
    private function horoscopesForDate(string $date): array
    {
        $daySeed = (int) date('z', strtotime($date)) + (int) date('Y', strtotime($date));
        $stored  = Horoscope::whereDate('date', $date)->get()->keyBy(fn ($h) => strtolower($h->sign));
        $result  = [];

        foreach ($this->signsMetadata() as $key => $meta) {
            if ($stored->has($key)) {
                $row = $stored->get($key);
                $result[$key] = [
                    'sign'         => $meta['sign'],
                    'date_range'   => $row->date_range,
                    'element'      => $row->element,
                    'lucky_color'  => $row->lucky_color,
                    'lucky_number' => $row->lucky_number,
                    'mood'         => $row->mood,
                    'prediction'   => $row->prediction,
                ];
                continue;
            }

            $predictions = $meta['predictions'];
            $moods       = $meta['moods'];
            $idx         = ($daySeed + $meta['offset']) % count($predictions);
            $moodIdx     = ($daySeed + $meta['offset']) % count($moods);
            $luckyNum    = (($daySeed + $meta['offset']) % 9) + 1;

            $result[$key] = [
                'sign'         => $meta['sign'],
                'date_range'   => $meta['date_range'],
                'element'      => $meta['element'],
                'lucky_color'  => $meta['lucky_color'],
                'lucky_number' => $luckyNum,
                'mood'         => $moods[$moodIdx],
                'prediction'   => $predictions[$idx],
            ];
        }

        return $result;
    }

    private function signsMetadata(): array
    {
        return [
            'aries' => [
                'sign' => 'Aries',
                'date_range' => 'Mar 21 - Apr 19',
                'element' => 'Fire',
                'lucky_color' => 'Crimson Red',
                'offset' => 1,
                'moods' => ['Energetic', 'Bold', 'Driven'],
                'predictions' => [
                    'Strong planetary alignment supports bold career moves today. Avoid impulsive spending in the evening.',
                    'Your natural initiative inspires teammates. Take time to listen before making a major commitment.',
                    'Physical activity clears mental fog today. An unexpected conversation brings fresh motivation.',
                ],
            ],
            'taurus' => [
                'sign' => 'Taurus',
                'date_range' => 'Apr 20 - May 20',
                'element' => 'Earth',
                'lucky_color' => 'Emerald Green',
                'offset' => 2,
                'moods' => ['Grounded', 'Patient', 'Steady'],
                'predictions' => [
                    'Financial stability improves through steady efforts. Family conversations bring clarity and warmth.',
                    'Patience pays off in a slow-moving project. Enjoy simple comforts and keep your budget practical.',
                    'Trust your practical instincts when reviewing contracts or long-term purchases today.',
                ],
            ],
            'gemini' => [
                'sign' => 'Gemini',
                'date_range' => 'May 21 - Jun 20',
                'element' => 'Air',
                'lucky_color' => 'Golden Yellow',
                'offset' => 3,
                'moods' => ['Curious', 'Expressive', 'Alert'],
                'predictions' => [
                    'Communication flows smoothly today. An unexpected message may open a rewarding professional opportunity.',
                    'Short trips or lively discussions spark fresh ideas. Focus on finishing one task before starting another.',
                    'Writing, teaching, and networking are favored. Double-check travel or meeting times.',
                ],
            ],
            'cancer' => [
                'sign' => 'Cancer',
                'date_range' => 'Jun 21 - Jul 22',
                'element' => 'Water',
                'lucky_color' => 'Pearl White',
                'offset' => 4,
                'moods' => ['Reflective', 'Nurturing', 'Intuitive'],
                'predictions' => [
                    'Trust your intuition on personal decisions. Prioritize rest and emotional balance over busywork.',
                    'Home and family matters take center stage with positive outcomes. Share your feelings openly.',
                    'A quiet evening recharges your energy. Financial caution helps you feel more secure.',
                ],
            ],
            'leo' => [
                'sign' => 'Leo',
                'date_range' => 'Jul 23 - Aug 22',
                'element' => 'Fire',
                'lucky_color' => 'Sunburst Orange',
                'offset' => 5,
                'moods' => ['Confident', 'Radiant', 'Generous'],
                'predictions' => [
                    'Your leadership shines in group settings. Recognition for past hard work is likely before week end.',
                    'Creative self-expression brings joy and admiration. Lead with warmth rather than pride.',
                    'Social invitations lift your spirits today. Stay open to collaborative suggestions.',
                ],
            ],
            'virgo' => [
                'sign' => 'Virgo',
                'date_range' => 'Aug 23 - Sep 22',
                'element' => 'Earth',
                'lucky_color' => 'Olive Green',
                'offset' => 6,
                'moods' => ['Focused', 'Analytical', 'Calm'],
                'predictions' => [
                    'Organizing pending tasks clears mental clutter. Pay attention to hydration and light exercise.',
                    'Your eye for detail catches an error others missed. Keep expectations realistic with loved ones.',
                    'A structured routine boosts productivity and peace of mind throughout the afternoon.',
                ],
            ],
            'libra' => [
                'sign' => 'Libra',
                'date_range' => 'Sep 23 - Oct 22',
                'element' => 'Air',
                'lucky_color' => 'Sky Blue',
                'offset' => 7,
                'moods' => ['Harmonious', 'Diplomatic', 'Balanced'],
                'predictions' => [
                    'Partnerships thrive under balanced dialogue. A creative idea gains support from someone you trust.',
                    'Diplomacy resolves a lingering disagreement smoothly. Surround yourself with beauty and calm.',
                    'Fairness and teamwork bring steady progress in both work and personal plans.',
                ],
            ],
            'scorpio' => [
                'sign' => 'Scorpio',
                'date_range' => 'Oct 23 - Nov 21',
                'element' => 'Water',
                'lucky_color' => 'Deep Maroon',
                'offset' => 8,
                'moods' => ['Determined', 'Focused', 'Insightful'],
                'predictions' => [
                    'Deep focus helps you solve a tricky financial or work puzzle. Keep long-term plans private for now.',
                    'Research and quiet persistence uncover valuable insights. Let go of minor frustrations.',
                    'Emotional honesty strengthens a close bond. Trust your ability to adapt and transform.',
                ],
            ],
            'sagittarius' => [
                'sign' => 'Sagittarius',
                'date_range' => 'Nov 22 - Dec 21',
                'element' => 'Fire',
                'lucky_color' => 'Royal Purple',
                'offset' => 9,
                'moods' => ['Optimistic', 'Adventurous', 'Open'],
                'predictions' => [
                    'Travel, learning, and spiritual growth are favored today. Say yes to expanding your perspective.',
                    'Big-picture thinking reveals a new goal worth pursuing. Pair enthusiasm with realistic timelines.',
                    'Conversations with mentors or distant friends bring inspiring news.',
                ],
            ],
            'capricorn' => [
                'sign' => 'Capricorn',
                'date_range' => 'Dec 22 - Jan 19',
                'element' => 'Earth',
                'lucky_color' => 'Charcoal Grey',
                'offset' => 10,
                'moods' => ['Disciplined', 'Resolute', 'Practical'],
                'predictions' => [
                    'Practical planning pays off in long-term investments. A mentor may share valuable advice.',
                    'Steady discipline moves a career milestone within reach. Remember to schedule brief breaks.',
                    'Responsibility and patience earn respect from peers and elders alike.',
                ],
            ],
            'aquarius' => [
                'sign' => 'Aquarius',
                'date_range' => 'Jan 20 - Feb 18',
                'element' => 'Air',
                'lucky_color' => 'Electric Blue',
                'offset' => 11,
                'moods' => ['Innovative', 'Independent', 'Visionary'],
                'predictions' => [
                    'Fresh ideas spark enthusiasm among peers. Collaboration brings breakthroughs faster than working solo.',
                    'Community projects and tech-driven solutions favor you today. Stay flexible with changing schedules.',
                    'Unconventional thinking helps you sidestep an old bottleneck.',
                ],
            ],
            'pisces' => [
                'sign' => 'Pisces',
                'date_range' => 'Feb 19 - Mar 20',
                'element' => 'Water',
                'lucky_color' => 'Seafoam Green',
                'offset' => 12,
                'moods' => ['Compassionate', 'Creative', 'Serene'],
                'predictions' => [
                    'Artistic and spiritual pursuits feel deeply fulfilling today. Reconnect with an old friend.',
                    'Empathy guides your interactions, though clear boundaries protect your energy.',
                    'Meditation or quiet reflection brings clarity around a personal crossroads.',
                ],
            ],
        ];
    }
}
