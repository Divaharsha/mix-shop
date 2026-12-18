<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Mathi product range, transcribed from the handwritten product sheet.
 * Prices are the "online" prices from the sheet.
 */
class CatalogSeeder extends Seeder
{
    private const INGREDIENTS = [
        'varagu' => ['Kodo Millet (Varagu)', 'வரகு'],
        'thinai' => ['Foxtail Millet (Thinai)', 'தினை'],
        'samai' => ['Little Millet (Samai)', 'சாமை'],
        'kuthiraivali' => ['Barnyard Millet (Kuthiraivali)', 'குதிரைவாலி'],
        'moong' => ['Moong Dal', 'பாசிப் பருப்பு'],
        'pepper' => ['Black Pepper', 'மிளகு'],
        'cumin' => ['Cumin', 'சீரகம்'],
        'curry' => ['Curry Leaves', 'கறிவேப்பிலை'],
        'chilli' => ['Dry Red Chilli', 'வரமிளகாய்'],
        'thooyamalli' => ['Thooyamalli Rice', 'தூயமல்லி அரிசி'],
        'urad' => ['Urad Dal', 'உளுந்து'],
        'fenugreek' => ['Fenugreek', 'வெந்தயம்'],
        'black_urad' => ['Black Urad Dal', 'கருப்பு உளுந்து'],
        'raw_rice' => ['Raw Rice', 'பச்சை அரிசி'],
        'chickpea' => ['Chickpea (Sundal Kadalai)', 'சுண்டல் கடலை'],
        'wheat' => ['Wheat', 'கோதுமை'],
        'poongar' => ['Poongar Rice', 'பூங்கார் அரிசி'],
        'mappillai' => ['Mappillai Samba Rice', 'மாப்பிள்ளை சம்பா அரிசி'],
        'kavuni' => ['Karuppu Kavuni (Black) Rice', 'கருப்பு கவுனி அரிசி'],
        'kattuyanam' => ['Kattuyanam Rice', 'காட்டுயானம் அரிசி'],
        'barley' => ['Barley', 'பார்லி'],
        'rathasali' => ['Rathasali Rice', 'ரத்தசாலி அரிசி'],
        'red_rice' => ['Red Rice', 'சிவப்பு அரிசி'],
        'ragi' => ['Finger Millet (Ragi)', 'கேழ்வரகு'],
        'kambu' => ['Pearl Millet (Kambu)', 'கம்பு'],
        'white_cholam' => ['White Sorghum', 'வெள்ளைச் சோளம்'],
        'red_cholam' => ['Red Sorghum', 'சிவப்புச் சோளம்'],
        'karunguruvai' => ['Karunguruvai Rice', 'கருங்குறுவை அரிசி'],
        'pottukadalai' => ['Roasted Gram', 'பொட்டுக்கடலை'],
        'groundnut' => ['Groundnut', 'நிலக்கடலை'],
        'sago' => ['Sago', 'ஜவ்வரிசி'],
        'soya' => ['Soya', 'சோயா'],
        'corn' => ['Corn', 'மக்காச்சோளம்'],
        'cardamom' => ['Cardamom', 'ஏலக்காய்'],
        'almond' => ['Almond', 'பாதாம்'],
        'sunflower' => ['Sunflower Seeds', 'சூரியகாந்தி விதை'],
    ];

    private const HOW_TO = [
        'pongal' => [
            'en' => 'Whatever quantity of Mathi Pongal Mix you take, add three times the water and salt to taste. Cook well, then add a little ghee and roasted cashews and serve.',
            'ta' => 'மதி பொங்கல் மிக்ஸ் எந்த அளவு எடுத்தாலும் மூன்று மடங்கு தண்ணீர், தேவையான அளவு உப்பு சேர்த்து நன்றாக வேகவைத்த பின் சிறிதளவு நெய், வறுத்த முந்திரி சேர்த்து பரிமாறவும்.',
        ],
        'dosa' => [
            'en' => 'Mix Mathi Dosa Mix with water and salt as needed and let it ferment for 6 hours. Pour on a hot tawa and your tasty dosa is ready.',
            'ta' => 'மதி தோசை மிக்ஸில் தேவையான அளவு தண்ணீர், உப்பு சேர்த்து 6 மணி நேரம் புளிக்க வைத்து தோசை ஊற்றினால் சுவையான தோசை ரெடி.',
        ],
        'kali' => [
            'en' => 'Dissolve the mix well in 1 litre of water with salt to taste. Boil another 1 litre of water in a vessel, add the dissolved batter little by little and cook well. Serve mixed with jaggery and gingelly (sesame) oil.',
            'ta' => 'மதி உளுந்தங்களி / வெந்தயக் களி மிக்ஸுடன் 1 லிட்டர் தண்ணீர், தேவையான அளவு உப்பு சேர்த்து நன்றாக கரைத்துக் கொள்ள வேண்டும். பிறகு மீண்டும் 1 லிட்டர் தண்ணீரை பாத்திரத்தில் கொதிக்க வைத்து, கரைத்த மாவை சிறிது சிறிதாக சேர்த்து நன்றாக வேக வைக்கவும். வெல்லம், நல்லெண்ணெய் கலந்து பரிமாறவும்.',
        ],
        'puttu' => [
            'en' => 'Sprinkle salted water over Mathi Puttu Flour as needed. Steam in an idli cooker or puttu maker on medium heat for 10 minutes, then serve with country sugar (nattu sakkarai) and grated coconut.',
            'ta' => 'மதி புட்டு மாவில் தேவையான அளவு உப்பு நீர் தெளித்து, இட்லி பாத்திரத்திலோ அல்லது புட்டுக் குழாயிலோ 10 நிமிடம் மிதமான சூட்டில் வேகவைத்து, பிறகு நாட்டுச் சர்க்கரை, தேங்காய் துருவல் சேர்த்து பரிமாறவும்.',
        ],
        'health' => [
            'en' => 'Dissolve 2 tablespoons of Mathi Health Mix in 200 ml of milk or water. Bring to a good boil on the stove. Add any one of country sugar, jaggery, honey or salt and drink.',
            'ta' => '2 டேபிள் ஸ்பூன் மதி ஹெல்த் மிக்ஸை 200 மி.லி பால் (அல்லது) தண்ணீரில் கரைத்துக் கொள்ளவும். பிறகு அடுப்பில் வைத்து நன்றாக கொதிக்க விடவும். பிறகு நாட்டுச் சர்க்கரை, வெல்லம், தேன், உப்பு ஏதேனும் ஒன்றை கலந்து அருந்தவும்.',
        ],
        // Not on the product sheet: general guidance, to be confirmed by Mathi.
        'kanji' => [
            'en' => 'Dissolve 2 tablespoons of the kanji mix in 250 ml of water. Cook on a low flame for 8–10 minutes, stirring so it does not stick. Add salt or buttermilk to taste and serve warm.',
            'ta' => '2 டேபிள் ஸ்பூன் கஞ்சி மிக்ஸை 250 மி.லி தண்ணீரில் கரைத்து, அடிபிடிக்காமல் கிளறி 8–10 நிமிடம் மிதமான தீயில் வேக வைக்கவும். தேவையான அளவு உப்பு அல்லது மோர் சேர்த்து சூடாக பரிமாறவும்.',
        ],
        'chapati' => [
            'en' => 'Add salt and a little oil to the chapati mix and knead into a soft dough with warm water. Rest for 15 minutes, roll into chapatis and cook on a hot tawa.',
            'ta' => 'மதி சப்பாத்தி மிக்ஸுடன் உப்பு, சிறிது எண்ணெய் சேர்த்து வெதுவெதுப்பான நீர் விட்டு மிருதுவாக பிசையவும். 15 நிமிடம் ஊற வைத்து சப்பாத்திகளாக தேய்த்து சூடான தோசைக்கல்லில் சுட்டு எடுக்கவும்.',
        ],
    ];

    public function run(): void
    {
        $categories = [
            'health-mix' => ['Health Mix', 'சத்து மாவு', 'Nutritious multi-grain health drink mixes for the whole family.', 'குடும்பம் முழுவதற்குமான சத்தான பல தானிய ஹெல்த் மிக்ஸ்.'],
            'pongal-mix' => ['Millet Pongal Mix', 'சிறுதானிய பொங்கல் மிக்ஸ்', 'Ready-to-cook millet pongal mixes with moong dal and spices.', 'பாசிப் பருப்பு, மசாலா சேர்த்த சிறுதானிய பொங்கல் மிக்ஸ்.'],
            'dosa-mix' => ['Millet Dosa Mix', 'சிறுதானிய தோசை மிக்ஸ்', 'Traditional rice and millet dosa mixes.', 'பாரம்பரிய அரிசி மற்றும் சிறுதானிய தோசை மிக்ஸ்.'],
            'kanji-mix' => ['Kanji (Porridge) Mix', 'கஞ்சி மிக்ஸ்', 'Heritage rice and barley porridge mixes.', 'பாரம்பரிய அரிசி மற்றும் பார்லி கஞ்சி மிக்ஸ்.'],
            'kali-mix' => ['Kali Mix', 'களி மிக்ஸ்', 'Urad dal and fenugreek kali mixes.', 'உளுந்து மற்றும் வெந்தயக் களி மிக்ஸ்.'],
            'puttu-flour' => ['Puttu Flour', 'புட்டு மாவு', 'Steamed puttu flours from traditional rice varieties.', 'பாரம்பரிய அரிசி வகைகளின் புட்டு மாவு.'],
            'traditional-mix' => ['Chapati & Traditional Mixes', 'சப்பாத்தி & பாரம்பரிய மிக்ஸ்', 'Multi-millet chapati mix and traditional rice blends.', 'சிறுதானிய சப்பாத்தி மிக்ஸ் மற்றும் பாரம்பரிய அரிசி கலவைகள்.'],
            'cold-pressed-oil' => ['Wood-Pressed Oil', 'மரச்செக்கு எண்ணெய்', 'Pure oils pressed in a traditional wooden chekku.', 'மரச்செக்கில் ஆட்டிய சுத்தமான எண்ணெய்.'],
        ];

        $categoryIds = [];
        $order = 0;
        foreach ($categories as $slug => [$en, $ta, $descEn, $descTa]) {
            $categoryIds[$slug] = Category::updateOrCreate(['slug' => $slug], [
                'name' => ['en' => $en, 'ta' => $ta],
                'description' => ['en' => $descEn, 'ta' => $descTa],
                'sort_order' => $order++,
                'is_active' => true,
            ])->id;
        }

        $pongalBase = ['moong', 'pepper', 'cumin', 'curry', 'chilli'];

        foreach ($this->products($pongalBase) as $i => $p) {
            $product = Product::withTrashed()->updateOrCreate(['slug' => Str::slug($p['en'])], [
                'category_id' => $categoryIds[$p['category']],
                'name' => ['en' => $p['en'], 'ta' => $p['ta']],
                'short_description' => ['en' => $p['short_en'], 'ta' => $p['short_ta']],
                'description' => ['en' => $p['desc_en'] ?? $p['short_en'], 'ta' => $p['desc_ta'] ?? $p['short_ta']],
                'ingredients' => array_map(fn ($k) => ['en' => self::INGREDIENTS[$k][0], 'ta' => self::INGREDIENTS[$k][1]], $p['ingredients']),
                'how_to_use' => isset($p['how']) ? self::HOW_TO[$p['how']] : null,
                'is_active' => $p['active'] ?? true,
                'is_featured' => $p['featured'] ?? false,
                'deleted_at' => null,
            ]);

            // Branded packshot shipped in public/images/products; never overrides an admin upload.
            $packshot = '/images/products/'.$product->slug.'.jpg';
            if (! $product->image && file_exists(public_path($packshot))) {
                $product->update(['image' => $packshot]);
            }

            foreach ($p['variants'] as $j => [$label, $price]) {
                // e.g. "Thooyamalli Thinai Dosa Mix" 200 g => MTH-THOTHIDOSMIX-200G
                $code = collect(explode(' ', Str::slug($p['en'], ' ')))->map(fn ($w) => substr($w, 0, 3))->implode('');
                $sku = strtoupper('MTH-'.$code.'-'.Str::slug($label, ''));
                $product->variants()->updateOrCreate(['sku' => $sku], [
                    'label' => $label,
                    'price' => $price,
                    'mrp' => null,
                    'stock' => $price > 0 ? 50 : 0,
                    'is_active' => true,
                    'sort_order' => $j,
                ]);
            }
        }
    }

    private function products(array $pongalBase): array
    {
        $pongal = fn (string $milletKey, string $en, string $ta, bool $featured = false) => [
            'category' => 'pongal-mix', 'en' => "$en Pongal Mix", 'ta' => "$ta பொங்கல் மிக்ஸ்",
            'short_en' => "Wholesome $en pongal with moong dal, pepper, cumin and curry leaves. Ready in minutes.",
            'short_ta' => "பாசிப் பருப்பு, மிளகு, சீரகம், கறிவேப்பிலை சேர்த்த சத்தான $ta பொங்கல். சில நிமிடங்களில் தயார்.",
            'ingredients' => [$milletKey, ...$pongalBase], 'how' => 'pongal',
            // Pack weight is not on the product sheet; update in Admin > Products.
            'variants' => [['1 Pack', 80]], 'featured' => $featured,
        ];
        $kanji = fn (string $key, string $en, string $ta, int $price, bool $featured = false) => [
            'category' => 'kanji-mix', 'en' => "$en Kanji Mix", 'ta' => "$ta கஞ்சி மிக்ஸ்",
            'short_en' => "Comforting $en porridge mix with pepper and cumin.",
            'short_ta' => "மிளகு, சீரகம் சேர்த்த $ta கஞ்சி மிக்ஸ்.",
            'ingredients' => [$key, 'pepper', 'cumin'], 'how' => 'kanji',
            'variants' => [['250 g', $price]], 'featured' => $featured,
        ];
        $puttu = fn (string $key, string $en, string $ta, int $price, bool $featured = false) => [
            'category' => 'puttu-flour', 'en' => "$en Puttu Flour", 'ta' => "$ta புட்டு மாவு",
            'short_en' => "Soft, fluffy puttu made from traditional $en.",
            'short_ta' => "பாரம்பரிய $ta கொண்டு செய்த மென்மையான புட்டு மாவு.",
            'ingredients' => [$key], 'how' => 'puttu',
            'variants' => [['300 g', $price]], 'featured' => $featured,
        ];

        return [
            [
                'category' => 'health-mix', 'en' => 'Multi Mix Health Mix', 'ta' => 'மல்டி மிக்ஸ் சத்து மாவு',
                'short_en' => '23-ingredient millet, heritage rice and nut health mix. Suitable for everyone from 6-month-old babies to elders.',
                'short_ta' => '23 பொருட்கள் சேர்ந்த சிறுதானிய, பாரம்பரிய அரிசி, பருப்பு சத்து மாவு. 6 மாத குழந்தை முதல் அனைவருக்கும் ஏற்றது.',
                'desc_en' => 'Our signature health mix blends millets, traditional rice varieties, pulses and nuts into one nourishing drink. Suitable for everyone from 6-month-old babies to elders. Made by a women\'s self-help group in Tamil Nadu.',
                'desc_ta' => 'சிறுதானியங்கள், பாரம்பரிய அரிசி வகைகள், பருப்புகள் மற்றும் பருப்பு வகைகளை ஒன்றாக கலந்த எங்கள் சிறப்பு சத்து மாவு. 6 மாத குழந்தை முதல் அனைவருக்கும் ஏற்றது. தமிழ்நாட்டின் மகளிர் சுய உதவிக் குழு தயாரிப்பு.',
                'ingredients' => ['thinai', 'varagu', 'samai', 'kuthiraivali', 'ragi', 'kambu', 'white_cholam', 'red_cholam', 'red_rice', 'mappillai', 'kattuyanam', 'karunguruvai', 'barley', 'poongar', 'black_urad', 'pottukadalai', 'groundnut', 'sago', 'chickpea', 'soya', 'corn', 'cardamom', 'almond'],
                'how' => 'health', 'variants' => [['250 g', 110], ['500 g', 200]], 'featured' => true,
            ],
            $pongal('varagu', 'Varagu', 'வரகு', true),
            $pongal('thinai', 'Thinai', 'தினை'),
            $pongal('samai', 'Samai', 'சாமை'),
            $pongal('kuthiraivali', 'Kuthiraivali', 'குதிரைவாலி'),
            [
                'category' => 'pongal-mix', 'en' => 'Multi Millet Pongal Mix', 'ta' => 'மல்டி மில்லட் பொங்கல் மிக்ஸ்',
                'short_en' => 'Four millets — varagu, thinai, samai and kuthiraivali — in one hearty pongal.',
                'short_ta' => 'வரகு, தினை, சாமை, குதிரைவாலி — நான்கு சிறுதானியங்களும் ஒரே பொங்கலில்.',
                'ingredients' => ['varagu', 'thinai', 'samai', 'kuthiraivali', 'moong', 'cumin', 'pepper', 'curry', 'chilli'],
                'how' => 'pongal', 'variants' => [['1 Pack', 80]], 'featured' => true,
            ],
            [
                'category' => 'dosa-mix', 'en' => 'Thooyamalli Thinai Dosa Mix', 'ta' => 'தூயமல்லி தினை தோசை மிக்ஸ்',
                'short_en' => 'Crispy dosa from heritage Thooyamalli rice and foxtail millet.',
                'short_ta' => 'பாரம்பரிய தூயமல்லி அரிசி மற்றும் தினையில் மொறுமொறுப்பான தோசை.',
                'ingredients' => ['thooyamalli', 'thinai', 'urad', 'fenugreek'],
                'how' => 'dosa', 'variants' => [['200 g', 55]], 'featured' => true,
            ],
            [
                'category' => 'dosa-mix', 'en' => 'Thooyamalli Varagu Dosa Mix', 'ta' => 'தூயமல்லி வரகு தோசை மிக்ஸ்',
                'short_en' => 'Wholesome dosa from Thooyamalli rice and kodo millet.',
                'short_ta' => 'தூயமல்லி அரிசி மற்றும் வரகில் சத்தான தோசை.',
                'ingredients' => ['thooyamalli', 'varagu', 'urad', 'fenugreek'],
                'how' => 'dosa', 'variants' => [['200 g', 55]],
            ],
            [
                'category' => 'kali-mix', 'en' => 'Ulundhu Kali Mix', 'ta' => 'உளுந்தங்களி மிக்ஸ்',
                'short_en' => 'Traditional black urad dal kali — a strength-giving Tamil classic.',
                'short_ta' => 'உடலுக்கு வலு தரும் பாரம்பரிய கருப்பு உளுந்தங்களி.',
                'ingredients' => ['black_urad', 'raw_rice'],
                'how' => 'kali', 'variants' => [['250 g', 80]], 'featured' => true,
            ],
            [
                'category' => 'kali-mix', 'en' => 'Vendhaya Kali Mix', 'ta' => 'வெந்தயக் களி மிக்ஸ்',
                'short_en' => 'Cooling fenugreek kali with urad dal and raw rice.',
                'short_ta' => 'உளுந்து, பச்சை அரிசி சேர்த்த குளிர்ச்சியான வெந்தயக் களி.',
                'ingredients' => ['urad', 'raw_rice', 'fenugreek'],
                'how' => 'kali', 'variants' => [['250 g', 85]],
            ],
            [
                'category' => 'traditional-mix', 'en' => 'Multi Millet Chapati Mix', 'ta' => 'மல்டி மில்லட் சப்பாத்தி மிக்ஸ்',
                'short_en' => 'Soft chapatis with four millets, chickpea and wheat.',
                'short_ta' => 'நான்கு சிறுதானியங்கள், சுண்டல், கோதுமை சேர்த்த மிருதுவான சப்பாத்தி.',
                'ingredients' => ['varagu', 'thinai', 'samai', 'kuthiraivali', 'chickpea', 'wheat'],
                'how' => 'chapati', 'variants' => [['400 g', 95]], 'featured' => true,
            ],
            [
                'category' => 'traditional-mix', 'en' => 'Traditional Rice Halwa Mix', 'ta' => 'பாரம்பரிய அரிசி ஹல்வா மிக்ஸ்',
                'short_en' => 'A blend of Poongar, Mappillai Samba and Karuppu Kavuni rice with black urad dal.',
                'short_ta' => 'பூங்கார், மாப்பிள்ளை சம்பா, கருப்பு கவுனி அரிசி மற்றும் கருப்பு உளுந்து கலவை.',
                'ingredients' => ['poongar', 'mappillai', 'kavuni', 'black_urad'],
                'how' => null, 'variants' => [['250 g', 110]],
            ],
            $kanji('kavuni', 'Karuppu Kavuni', 'கருப்பு கவுனி', 170, true),
            $kanji('kattuyanam', 'Kattuyanam', 'காட்டுயானம்', 105),
            $kanji('mappillai', 'Mappillai Samba', 'மாப்பிள்ளை சம்பா', 105),
            $kanji('poongar', 'Poongar Rice', 'பூங்கார் அரிசி', 105),
            $kanji('barley', 'Barley', 'பார்லி', 105),
            $puttu('rathasali', 'Rathasali Rice', 'ரத்தசாலி அரிசி', 125, true),
            $puttu('red_rice', 'Red Rice', 'சிவப்பு அரிசி', 50),
            $puttu('poongar', 'Poongar Rice', 'பூங்கார் அரிசி', 75),
            [
                'category' => 'cold-pressed-oil', 'en' => 'Wood-Pressed Sunflower Oil', 'ta' => 'மரச்செக்கு சூரியகாந்தி எண்ணெய்',
                'short_en' => 'Pure sunflower oil extracted in a traditional wooden chekku.',
                'short_ta' => 'மரச்செக்கில் ஆட்டிய சுத்தமான சூரியகாந்தி எண்ணெய்.',
                'ingredients' => ['sunflower'],
                // Price not on the sheet: kept inactive until set in Admin > Products.
                'how' => null, 'variants' => [['1 L', 0]], 'active' => false,
            ],
        ];
    }
}
