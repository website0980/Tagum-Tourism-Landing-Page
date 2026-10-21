<?php

/**
 * Build hero copy + theme for each calendar month (homepage month strip).
 */

function getPrimaryCarouselSlideForMonth(array $carouselSlides, int $monthNo): ?array
{
    foreach ($carouselSlides as $slide) {
        if ((int) ($slide['event_month'] ?? 0) === $monthNo) {
            return $slide;
        }
    }

    return null;
}

/** Permanent homepage visual identity for each calendar month. */
function heroMonthThemeFor(int $monthNo): string
{
    static $monthThemes = [
        1 => 'theme-chinese-new-year',
        2 => 'theme-musikahan-blue',
        3 => 'theme-araw-green',
        4 => 'theme-earth-fest',
        5 => 'theme-flores',
        6 => 'theme-binuhat',
        7 => 'theme-pakaradyan',
        8 => 'theme-youth-fest',
        9 => 'theme-durian-fest',
        10 => 'theme-indayog',
        11 => 'theme-november-fest',
        12 => 'theme-kabibo',
    ];

    return $monthThemes[$monthNo] ?? 'theme-soft';
}

function heroMonthThemeMap(): array
{
    $map = [];
    foreach (range(1, 12) as $monthNo) {
        $map[(string) $monthNo] = heroMonthThemeFor($monthNo);
    }

    return $map;
}

function getValidHeroTheme(?string $value): string
{
    $validThemes = [
        'theme-rich',
        'theme-soft',
        'theme-chinese-new-year',
        'theme-musikahan',
        'theme-musikahan-blue',
        'theme-araw-green',
        'theme-earth-fest',
        'theme-binuhat',
        'theme-pakaradyan',
        'theme-youth-fest',
        'theme-kadsag',
        'theme-indayog',
        'theme-durian-fest',
        'theme-november-fest',
        'theme-kabibo',
        'theme-flores',
    ];

    return in_array($value, $validThemes, true) ? $value : 'theme-soft';
}

function normalizeTitleLines($value): array
{
    if (is_array($value)) {
        $clean = array_values(array_filter(
            array_map(function ($line) {
                return is_scalar($line) ? trim((string) $line) : '';
            }, $value),
            function ($line) {
                return $line !== '';
            }
        ));

        if (count($clean) > 0) {
            return $clean;
        }
    }

    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return ['FLORES', 'DE MAYO'];
    }

    $lines = array_values(array_filter(
        array_map(function ($line) {
            return trim((string) $line);
        }, preg_split("/\r\n|\r|\n/", $text)),
        function ($line) {
            return $line !== '';
        }
    ));
    if (count($lines) > 1) {
        return $lines;
    }

    $words = array_values(array_filter(
        array_map(function ($word) {
            return trim((string) $word);
        }, preg_split('/\s+/', $text)),
        function ($word) {
            return $word !== '';
        }
    ));

    if (count($words) <= 2) {
        return $words;
    }

    $half = intdiv(count($words) + 1, 2);
    return [
        implode(' ', array_slice($words, 0, $half)),
        implode(' ', array_slice($words, $half)),
    ];
}

function heroMonthDefaultProfile(array $homepageSettings): array
{
    $titleLines = normalizeTitleLines((string) ($homepageSettings['hero_title'] ?? 'FLORES DE MAYO'));
    $month = max(1, min(12, (int) ($homepageSettings['default_month'] ?? 5)));
    $theme = heroMonthThemeFor($month);

    return [
        'theme' => $theme,
        'titleLines' => $titleLines,
        'theme' => $theme,
        'script' => trim((string) ($homepageSettings['hero_script'] ?? 'Faith in Bloom.')),
        'meta1' => trim((string) ($homepageSettings['hero_meta_1'] ?? 'Tradition')),
        'meta2' => trim((string) ($homepageSettings['hero_meta_2'] ?? 'Fortune')),
        'meta3' => trim((string) ($homepageSettings['hero_meta_3'] ?? 'Unity')),
        'description' => trim((string) ($homepageSettings['hero_description'] ?? '')),
        'monthEvent' => '',
        'cta' => trim((string) ($homepageSettings['hero_cta'] ?? 'EXPLORE FESTIVAL')),
        'features' => getHeroThemeFeatures($theme),
    ];
}

/**
 * Returns the feature list for a given theme.
 */
function getHeroThemeFeatures(string $theme): array
{
    switch ($theme) {
        case 'theme-musikahan-blue':
            return [
                ['icon' => '♫', 'title' => 'MELODY', 'text' => 'Harmonious rhythms and musical traditions.'],
                ['icon' => '♬', 'title' => 'RHYTHM', 'text' => 'Beats that bring communities together.'],
                ['icon' => '♩', 'title' => 'HARMONY', 'text' => 'Creating unity through the universal language of music.'],
            ];

        case 'theme-soft':
            return [
                ['icon' => '🏛️', 'title' => 'HERITAGE', 'text' => 'Local traditions passed down through generations.'],
                ['icon' => '👨‍👩‍👧‍👦', 'title' => 'COMMUNITY', 'text' => 'Barangay events that welcome visitors and residents.'],
                ['icon' => '🎉', 'title' => 'CELEBRATION', 'text' => 'Music, food, and culture in the spring air.'],
            ];

        case 'theme-araw-green':
            return [
                ['icon' => '🏛️', 'title' => 'FOUNDING', 'text' => 'Honoring the day Tagum City was founded.'],
                ['icon' => '🎆', 'title' => 'CELEBRATION', 'text' => 'Fireworks, parades, and city-wide festivities.'],
                ['icon' => '🤝', 'title' => 'COMMUNITY', 'text' => 'Tagumenyos coming together in shared pride.'],
            ];

        case 'theme-flores':
            return [
                ['icon' => '🌸', 'title' => 'TRADITION', 'text' => 'Floral offerings and religious traditions.'],
                ['icon' => '🙏', 'title' => 'FAITH', 'text' => 'Devotion through flowers and prayer.'],
                ['icon' => '🌺', 'title' => 'BEAUTY', 'text' => 'Celebrating the beauty of creation.'],
            ];

        case 'theme-youth-fest':
            return [
                ['icon' => '💡', 'title' => 'INSPIRE', 'text' => 'Inspiring young minds to dream big and achieve more.'],
                ['icon' => '🚀', 'title' => 'EMPOWER', 'text' => 'Empowering youth through skills and leadership programs.'],
                ['icon' => '🌐', 'title' => 'CONNECT', 'text' => 'Connecting communities through youth engagement.'],
            ];

        case 'theme-earth-fest':
            return [
                ['icon' => '🌿', 'title' => 'CARE', 'text' => 'Nurturing our environment through tree planting and conservation.'],
                ['icon' => '🎭', 'title' => 'CREATE', 'text' => 'Mural painting and artistic expressions of nature.'],
                ['icon' => '♻️', 'title' => 'ACT', 'text' => 'Taking action for a sustainable future together.'],
            ];

        case 'theme-binuhat':
            return [
                ['icon' => '🪡', 'title' => 'CRAFT', 'text' => 'Showcasing traditional crafts and artistic skills.'],
                ['icon' => '🖌️', 'title' => 'CREATE', 'text' => 'Celebrating creativity through cultural performances.'],
                ['icon' => '🎭', 'title' => 'CELEBRATE', 'text' => 'Honoring the artistic spirit of Tagum City.'],
            ];

        case 'theme-pakaradyan':
            return [
                ['icon' => '🥁', 'title' => 'CELEBRATE', 'text' => 'Honoring indigenous culture through vibrant performances.'],
                ['icon' => '🪶', 'title' => 'PRESERVE', 'text' => 'Protecting and preserving our rich cultural heritage.'],
                ['icon' => '🤝', 'title' => 'STRENGTHEN', 'text' => 'Strengthening community bonds through tradition.'],
            ];

        case 'theme-kadsag':
            return [
                ['icon' => '🪶', 'title' => 'HERITAGE', 'text' => 'Honoring our indigenous roots and ancestral traditions.'],
                ['icon' => '💃', 'title' => 'CULTURE', 'text' => 'Preserving cultural practices through dance and ritual.'],
                ['icon' => '🤝', 'title' => 'IDENTITY', 'text' => 'Celebrating our unique identity as Tagumenyos.'],
            ];

        case 'theme-indayog':
            return [
                ['icon' => '💃', 'title' => 'CELEBRATE', 'text' => 'Celebrating Tagum’s cultural roots through dance and artistry.'],
                ['icon' => '🪶', 'title' => 'PRESERVE', 'text' => 'Honoring traditions and heritage carried across generations.'],
                ['icon' => '🤝', 'title' => 'UNITE', 'text' => 'Bringing communities together through shared identity.'],
            ];

        case 'theme-durian-fest':
            return [
                ['icon' => '👥', 'title' => 'COMMUNITY', 'text' => 'Stronger together in celebration.'],
                ['icon' => '🌾', 'title' => 'AGRICULTURE', 'text' => 'From our farms to your table.'],
                ['icon' => '🍲', 'title' => 'FOOD & CULTURE', 'text' => 'Taste. Traditions. Together.'],
            ];

        case 'theme-november-fest':
            return [
                ['icon' => '🍲', 'title' => 'HUMBA', 'text' => 'Local flavors. Global appeal.'],
                ['icon' => '🎬', 'title' => 'FILM FEST', 'text' => 'Local stories. Global dreams.'],
                ['icon' => '🎄', 'title' => 'TREE LIGHTING', 'text' => 'Brighter lights. Stronger together.'],
            ];

        case 'theme-kabibo':
            return [
                ['icon' => '🎉', 'title' => 'FESTIVAL', 'text' => 'Vibrant street dancing and cultural performances.'],
                ['icon' => '🎊', 'title' => 'CELEBRATION', 'text' => 'Fun-filled activities for everyone.'],
                ['icon' => '🎆', 'title' => 'FIREWORKS', 'text' => 'Dazzling display lighting up the night sky.'],
            ];

        case 'theme-chinese-new-year':
        default:
            return [
                ['icon' => '🏮', 'title' => 'TRADITION', 'text' => 'Lanterns, lion dances, and festive customs.'],
                ['icon' => '福', 'title' => 'FORTUNE', 'text' => 'Welcoming prosperity and good luck in the new year.'],
                ['icon' => '团', 'title' => 'UNITY', 'text' => 'Families reunite to celebrate the new year together.'],
            ];
    }
}

function buildHeroMonthProfilesFromPackages(array $packages, array $homepageSettings): array
{
    $profiles = [];

    foreach ($packages as $package) {
        $month = max(1, min(12, (int) ($package['package_month'] ?? 0)));
        if (empty($package['active'])) {
            continue;
        }

        $theme = heroMonthThemeFor($month);

        $profiles[(string) $month] = [
            'theme' => $theme,
            'titleLines' => normalizeTitleLines((string) ($package['title'] ?? '')),
            'script' => trim((string) ($package['script'] ?? '')),
            'meta1' => trim((string) ($package['meta_1'] ?? '')),
            'meta2' => trim((string) ($package['meta_2'] ?? '')),
            'meta3' => trim((string) ($package['meta_3'] ?? '')),
            'description' => trim((string) ($package['description'] ?? '')),
            'monthEvent' => '',
            'cta' => trim((string) ($package['cta'] ?? 'EXPLORE FESTIVAL')),
            'features' => getHeroThemeFeatures($theme),
            'images' => [
                trim((string) ($package['image_1'] ?? '')),
                trim((string) ($package['image_2'] ?? '')),
                trim((string) ($package['image_3'] ?? '')),
            ],
        ];
    }

    return $profiles;
}

function buildHeroMonthProfiles(array $carouselSlides, array $homepageSettings, array $eventMap): array
{
    $default = heroMonthDefaultProfile($homepageSettings);
    $profiles = [];

    $january = [
        'theme' => 'theme-chinese-new-year',
        'titleLines' => ['CHINESE', 'NEW YEAR'],
        'script' => 'Prosperity in Bloom.',
        'meta1' => 'Tradition',
        'meta2' => 'Fortune',
        'meta3' => 'Unity',
        'description' => 'Welcome the lunar new year with lanterns, lion dances, and festive gatherings that honor heritage and good fortune across Tagum City.',
        'monthEvent' => '',
        'cta' => 'EXPLORE FESTIVAL',
        'features' => getHeroThemeFeatures('theme-chinese-new-year'),
    ];

    $februarySlide = getPrimaryCarouselSlideForMonth($carouselSlides, 2);
    $february = [
        'theme' => 'theme-musikahan-blue',
        'titleLines' => ['Musikahan'],
        'script' => trim((string) ($februarySlide['tagline'] ?? 'Harmony in Rhythm.')),
        'meta1' => 'Melody',
        'meta2' => 'Rhythm',
        'meta3' => 'Harmony',
        'description' => trim((string) ($februarySlide['description'] ?? 'A celebration of music, rhythm, and harmony bringing together local artists and musicians in Tagum City.')),
        'monthEvent' => 'Music • Culture • Tagum',
        'cta' => trim((string) ($februarySlide['btn_primary_text'] ?? 'EXPLORE FESTIVAL')),
        'features' => getHeroThemeFeatures('theme-musikahan-blue'),
    ];
    if ($februarySlide && trim((string) ($februarySlide['title'] ?? '')) !== '') {
        $february['titleLines'] = normalizeTitleLines($februarySlide['title']);
    }

    $marchSlide = getPrimaryCarouselSlideForMonth($carouselSlides, 3);
    $march = array_merge($default, [
        'theme' => 'theme-soft',
        'titleLines' => ['SPRING', 'IN TAGUM'],
        'script' => 'Culture in Bloom.',
        'meta1' => 'Heritage',
        'meta2' => 'Community',
        'meta3' => 'Celebration',
        'description' => trim((string) ($marchSlide['description'] ?? 'As the city awakens for festival season, discover outdoor events, local crafts, and community gatherings across Tagum.')),
        'monthEvent' => '',
        'cta' => 'EXPLORE FESTIVAL',
        'features' => getHeroThemeFeatures('theme-soft'),
    ]);

    $may = array_merge($default, [
        'theme' => 'theme-soft',
        'titleLines' => $default['titleLines'],
        'monthEvent' => '',
        'features' => getHeroThemeFeatures('theme-soft'),
    ]);

    $overrides = [
        1 => $january,
        2 => $february,
        3 => $march,
        5 => $may,
    ];

    foreach (range(1, 12) as $monthNo) {
        if (isset($overrides[$monthNo])) {
            $profile = $overrides[$monthNo];
        } else {
            $profile = $default;
            $slide = getPrimaryCarouselSlideForMonth($carouselSlides, $monthNo);

            if ($slide) {
                $slideTitle = trim((string) ($slide['title'] ?? ''));
                if ($slideTitle !== '') {
                    $profile['titleLines'] = normalizeTitleLines($slideTitle);
                }

                $profile['script'] = trim((string) ($slide['tagline'] ?? $profile['script']));
                $profile['description'] = trim((string) ($slide['description'] ?? $profile['description']));
                $profile['cta'] = trim((string) ($slide['btn_primary_text'] ?? $profile['cta']));
            }
        }

        $profile['monthEvent'] = '';
        $event = $eventMap[$monthNo][0] ?? null;
        if ($event) {
            $profile['monthEvent'] = trim((string) ($event['name'] ?? ''));
        }

        $profile['theme'] = heroMonthThemeFor($monthNo);
        $profile['features'] = getHeroThemeFeatures($profile['theme']);
        $profiles[(string) $monthNo] = $profile;
    }

    return $profiles;
}

