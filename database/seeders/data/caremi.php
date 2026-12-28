<?php

/*
| Skin Rosy demo catalogue. Product names, sizes and ingredient notes follow the
| brands' own published descriptions; prices are placeholder BDT values for the
| client to replace. Photos are Pexels stock (free licence), referenced by Pexels
| photo id and downloaded by database/seeders/fetch-caremi-media.php. They are
| placeholders until Skin Rosy supplies its own product photography.
*/

return [

    'brands' => [
        ['Anua', 'Calm skin, kept simple', 'Founded in Seoul, Anua builds short formulas around single hero botanicals such as heartleaf and rice.'],
        ['COSRX', 'Effective, ingredient-led care', 'COSRX is known for focused formulas like Snail Mucin and low pH cleansers made for everyday routines.'],
        ['Beauty of Joseon', 'Hanbang heritage, modern texture', 'Beauty of Joseon reworks traditional Korean herbal medicine (hanbang) ingredients like rice and ginseng into light, wearable formulas.'],
        ['SKIN1004', 'Madagascar centella, start to finish', 'SKIN1004 sources centella asiatica from Madagascar and builds complete soothing routines around it.'],
        ['Round Lab', 'Clean sea minerals and birch', 'Round Lab draws on deep sea water from Dokdo island and birch sap for mild, hydrating everyday products.'],
        ['Purito Seoul', 'Mild and transparent', 'Purito Seoul focuses on gentle formulas for sensitive skin with fully listed ingredients.'],
        ['TENZERO', 'Everyday skincare from fruit and cica', 'TENZERO makes affordable sheet masks and cica care for daily use.'],
        ['Mary&May', 'Vegan-friendly care', 'Mary&May pairs familiar actives like centella, vitamin C and niacinamide in vegan-friendly formulas.'],
        ['Some By Mi', 'Clear skin routines', 'Some By Mi is best known for its AHA BHA PHA range for blemish-prone skin.'],
        ['Laneige', 'Water science', 'Laneige from Amorepacific is known for its overnight sleeping masks and hydrating care.'],
        ['Isntree', 'Clean, plant-based basics', 'Isntree keeps formulas simple with green tea and hyaluronic acid for oily and combination skin.'],
        ['Torriden', 'Low molecular hydration', 'Torriden builds its Dive-in range around multi-weight hyaluronic acid for lasting hydration.'],
        ["I'm From", 'Ingredient-first formulas', "I'm From puts a single Korean-grown ingredient, such as rice or mugwort, at the centre of each formula."],
        ['Illiyoon', 'Ceramide barrier care', 'Illiyoon, also from Amorepacific, makes fragrance-light ceramide care for dry and sensitive skin.'],
        ['Masil', 'Probiotic hair care', 'Masil develops probiotic shampoos and treatments for scalp health and volume.'],
        ['Ryo', 'Hanbang hair care', 'Ryo uses ginseng and traditional herbal blends for scalp and hair care.'],
        ['CLIO', 'Makeup that lasts', 'CLIO is a Seoul makeup brand best known for its long-wearing Kill Cover cushions.'],
    ],

    'categories' => [
        ['Cleanser', 'cleanser', 'droplet', 'First step: oil and foam cleansers that lift sunscreen and makeup without stripping skin.', 'cleanser:1'],
        ['Toner', 'toner', 'feather', 'Hydrating and soothing toners that prepare skin for the next step.', 'toner:16'],
        ['Serum & Ampoule', 'serum-ampoule', 'sparkle', 'Concentrated treatments for hydration, glow, blemishes and calm.', 'serum:16'],
        ['Moisturizer', 'moisturizer', 'shield', 'Gel and cream moisturisers to seal in hydration and support the skin barrier.', 'jar:16'],
        ['Sunscreen', 'sunscreen', 'zap', 'Light SPF50+ sunscreens made for the Bangladesh heat and humidity.', 'sun:19'],
        ['Sheet Mask', 'sheet-mask', 'heart', 'Single-use masks for a quick boost of hydration.', 'mask:0'],
        ['Eye & Lip Care', 'eye-lip-care', 'eye', 'Targeted care for the delicate eye and lip area.', 'hero1:23'],
        ['Makeup', 'makeup', 'palette', 'Cushions and base makeup that wear well in humid weather.', 'hero1:18'],
        ['Hair Care', 'hair-care', 'feather', 'Korean shampoos and treatments for the scalp and lengths.', 'shampoo:19'],
        ['Body Care', 'body-care', 'leaf', 'Lotions and creams for dry, sensitive body skin.', 'body:20'],
    ],

    'concerns' => [
        ['Acne & Blemishes', 'acne-blemishes', 'target', 'Calm breakouts and keep pores clear', 'glow:13',
            "Blemish-prone skin does best with a gentle routine: a low pH cleanser, a light exfoliating serum two or three times a week, and an oil-free moisturiser. Avoid scrubbing or layering many strong actives at once. If breakouts are painful, cystic or leave marks, see a dermatologist."],
        ['Hydration & Dryness', 'hydration', 'droplet', 'Plump, comfortable skin all day', 'water:2',
            "Dehydrated skin feels tight and looks dull, even when it is oily. Layer watery toners and hyaluronic acid on damp skin, then seal with a moisturiser. In air-conditioned rooms, a sleeping mask at night helps skin hold on to water."],
        ['Dark Spots & Dullness', 'dark-spots-dullness', 'sparkle', 'Even tone and a healthy glow', 'glow:0',
            "Uneven tone and post-acne marks fade slowly, so consistency matters more than strength. Niacinamide, rice and vitamin C serums help with brightness over weeks. Daily sunscreen is the single most important step: without it, spots come back."],
        ['Skin Barrier Care', 'barrier-care', 'shield', 'Repair, strengthen, protect', 'texture:0',
            "A damaged barrier shows as stinging, redness and flakiness. Cut back to a mild cleanser, a soothing toner and a ceramide or panthenol cream for two weeks. Pause exfoliating acids and retinoids until skin feels comfortable again."],
        ['Oily Skin & Pores', 'oily-pores', 'feather', 'Balanced, fresh and matte', 'glow:4',
            "Oily skin still needs hydration. Use a gentle oil cleanser at night (oil dissolves oil), a light green tea or BHA toner, and gel textures instead of heavy creams. Blotting during the day beats washing your face again."],
        ['Sensitive Skin', 'sensitive', 'heart', 'Gentle care that soothes', 'centella:19',
            "Sensitive skin reacts to fragrance, alcohol and too many new products at once. Introduce one product at a time, patch test on the inner arm or jaw for three days, and lean on centella, heartleaf and panthenol."],
        ['Sun Protection', 'sun-protection', 'zap', 'Daily SPF made for our weather', 'sun:1',
            "UV is strong in Bangladesh all year. Apply two finger lengths of SPF50+ sunscreen to face and neck as the last morning step and reapply every two to three hours outdoors. Korean sun serums and gels feel light in humid weather."],
    ],

    'ingredients' => [
        ['Centella Asiatica', 'centella', 'The calming herb behind cica care', 'centella:16', 'A traditional medicinal plant, also called tiger grass or cica, valued in Korean skincare for its soothing compounds such as madecassoside.', "Soothes visible redness and irritation\nSupports the skin barrier\nComfortable for sensitive skin", 'Sensitive, irritated and blemish-prone skin'],
        ['Heartleaf', 'heartleaf', 'Houttuynia cordata for calm, clear skin', 'centella:20', 'Heartleaf (Houttuynia cordata) is a fast-growing plant used in Korean skincare for its calming and purifying feel.', "Calms the look of redness\nHelps balance oil without drying\nRefreshing, watery feel", 'Oily, sensitive and acne-prone skin'],
        ['Rice', 'rice', 'A Korean beauty classic for glow', 'rice:22', 'Rice water and rice bran have been used in Korea for centuries. Today rice extract and ferments appear in toners, creams and sunscreens.', "Brightens dull-looking skin\nSoftens and smooths texture\nNourishing without heaviness", 'Dull, dry and uneven skin'],
        ['Ginseng', 'ginseng', 'Hanbang root for tired-looking skin', 'ginseng:0', 'Korean ginseng is a cornerstone of hanbang (traditional herbal medicine) and is used in skincare for firmer, more energised-looking skin.', "Revives tired-looking skin\nSupports elasticity and firmness\nRich, comforting care", 'Mature, dry and tired-looking skin'],
        ['Green Tea', 'green-tea', 'Jeju leaves for fresh, balanced skin', 'greentea:21', 'Green tea leaves, many grown on Jeju island, bring antioxidant polyphenols to light toners and gels.', "Antioxidant care for daily stress\nHelps skin feel fresh and balanced\nLight enough for oily skin", 'Oily and combination skin'],
        ['Propolis', 'propolis', 'Honey-gold glow and nourishment', 'honey:22', 'Propolis is a resin collected by bees. In skincare it gives a nourishing, glowy finish and pairs well with niacinamide.', "Nourishes and adds glow\nSoothes dry, tired skin\nGood under makeup", 'Dull, dry and combination skin'],
        ['Snail Mucin', 'snail-mucin', 'Filtrate for bounce and repair', 'texture:23', 'Snail secretion filtrate is a lightweight, slippery essence rich in hydrating compounds, made famous by COSRX.', "Deep hydration without stickiness\nHelps skin recover from dryness\nSofter, bouncier feel", 'Dehydrated and post-breakout skin'],
        ['Hyaluronic Acid', 'hyaluronic-acid', 'Layered hydration that holds water', 'water:14', 'Hyaluronic acid can hold many times its weight in water. Low molecular forms sink in while larger ones hydrate the surface.', "Plumps with hydration\nWorks for every skin type\nLayers under any moisturiser", 'Every skin type, especially dehydrated skin'],
        ['Niacinamide', 'niacinamide', 'Vitamin B3 for tone and pores', 'texture:1', 'Niacinamide is a form of vitamin B3 that suits most skin types and plays well with other ingredients.', "Evens the look of skin tone\nHelps refine the look of pores\nSupports the barrier", 'Oily, dull and uneven skin'],
    ],

    /*
     | name, brand, category, size or variants, price, sale, image ids (main, gallery...),
     | concerns, ingredients, skin types, texture, flags, short, features, how to use, key ingredients
     */
    'products' => [
        ['Heartleaf Pore Control Cleansing Oil', 'Anua', 'cleanser', '200ml', 2450, 2190, ['cleanser:1', 'texture:17'], ['oily-pores', 'acne-blemishes'], ['heartleaf'], ['all', 'oily', 'combination'], 'Light oil', ['bestseller'],
            'A light cleansing oil with heartleaf that melts sunscreen and makeup, then rinses clean without a greasy film.',
            ['Dissolves sunscreen and makeup in about a minute', 'Emulsifies with water and rinses clean', 'Light enough for oily and combination skin'],
            "Pump two to three times onto dry hands.\nMassage over a dry face for about a minute.\nAdd a little water to emulsify, then rinse.\nFollow with a water-based cleanser.",
            "Heartleaf extract: calms the look of redness\nVegetable oil blend: lifts sunscreen and makeup"],
        ['Low pH Good Morning Gel Cleanser', 'COSRX', 'cleanser', '150ml', 1250, 1090, ['cleanser:19', 'cleanser:4'], ['acne-blemishes', 'sensitive'], [], ['all', 'oily', 'sensitive', 'acne-prone'], 'Gel', ['bestseller'],
            'A mildly acidic gel cleanser with tea tree oil and BHA for a gentle morning wash.',
            ['Low pH that respects the skin barrier', 'Soft lather that rinses without tightness', 'A classic first step for blemish-prone skin'],
            "Wet face with lukewarm water.\nLather a small amount between palms.\nMassage gently, then rinse.",
            "Tea tree leaf oil: freshens skin\nBetaine salicylate: gentle BHA for pores"],
        ['1025 Dokdo Cleanser', 'Round Lab', 'cleanser', '150ml', 1650, null, ['cleanser:21'], ['hydration', 'sensitive'], [], ['all', 'dry', 'sensitive'], 'Cream foam', ['trending'],
            'A mild foam cleanser with deep sea water from Dokdo island that leaves skin soft, not squeaky.',
            ['Creamy, low-irritation lather', 'Keeps skin comfortable after washing', 'Good for twice-daily use'],
            "Lather a pea-sized amount with water.\nMassage over damp skin.\nRinse with lukewarm water.",
            "Deep sea water: minerals for a comfortable wash"],
        ['Green Plum Refreshing Cleanser', 'Beauty of Joseon', 'cleanser', '100ml', 1550, 1390, ['tube:22'], ['oily-pores'], [], ['all', 'oily', 'combination'], 'Gel foam', ['new'],
            'A gel-to-foam cleanser with green plum and amino acid surfactants for a fresh, balanced wash.',
            ['Gentle amino acid cleansing base', 'Leaves skin fresh, not tight', 'Works morning and night'],
            "Lather a small amount with water.\nMassage over damp skin for 30 seconds.\nRinse well.",
            "Green plum water: refreshing feel"],

        ['Heartleaf 77% Soothing Toner', 'Anua', 'toner', ['250ml|2750|2350', '500ml|4200|3790'], 2750, 2350, ['toner:16', 'centella:20', 'texture:21'], ['sensitive', 'acne-blemishes', 'hydration'], ['heartleaf'], ['all', 'sensitive', 'acne-prone'], 'Watery', ['bestseller'],
            'A watery toner made with 77% heartleaf extract that soothes and hydrates without stickiness.',
            ['Calms the look of redness and irritation', 'Hydrates without stickiness', 'Suitable for sensitive and acne-prone skin'],
            "After cleansing, pour onto a cotton pad or palms.\nPat gently over the face until absorbed.\nFollow with serum and moisturiser.",
            "Heartleaf extract 77%: soothes and balances\nPanthenol: supports the barrier"],
        ['Rice Toner', "I'm From", 'toner', '150ml', 2650, 2390, ['hero1:16', 'rice:22'], ['dark-spots-dullness', 'hydration'], ['rice'], ['all', 'dry'], 'Milky essence', ['bestseller'],
            'A milky essence toner with 77.78% rice extract from Yeoju for soft, glowing skin.',
            ['Brightens dull-looking skin', 'Milky texture that softens', 'Layers well under sunscreen'],
            "Shake well.\nPour into palms and press into skin after cleansing.\nLayer twice on dry days.",
            "Rice extract 77.78%: brightens and nourishes\nNiacinamide: evens the look of tone"],
        ['1025 Dokdo Toner', 'Round Lab', 'toner', '200ml', 1990, null, ['toner:21'], ['hydration', 'sensitive'], [], ['all', 'dry', 'sensitive'], 'Watery', [],
            'A mildly exfoliating, hydrating toner with deep sea water for clean, smooth skin.',
            ['Gently removes leftover impurities', 'Hydrates and smooths', 'Mild enough for daily use'],
            "Soak a cotton pad and wipe gently after cleansing.\nOr press into skin with clean hands.",
            "Deep sea water: minerals and moisture\nPanthenol: comforts skin"],
        ['Green Tea Fresh Toner', 'Isntree', 'toner', '200ml', 1890, 1690, ['toner:18', 'greentea:21'], ['oily-pores'], ['green-tea'], ['oily', 'combination'], 'Watery', [],
            'A fresh, light toner with green tea for oily and combination skin.',
            ['Refreshing, non-sticky feel', 'Helps skin feel balanced', 'Good for humid days'],
            "Pour into palms after cleansing.\nPat into skin until absorbed.",
            "Green tea extract: antioxidant care\nHyaluronic acid: light hydration"],
        ['Madagascar Centella Toning Toner', 'SKIN1004', 'toner', '210ml', 2190, null, ['toner:20', 'centella:16'], ['sensitive', 'oily-pores'], ['centella'], ['all', 'sensitive'], 'Watery', ['new'],
            'A low pH toner with centella and a mild PHA to soothe and smooth skin texture.',
            ['Soothes while gently smoothing texture', 'Low pH, alcohol-free', 'Prepares skin for ampoule'],
            "Soak a cotton pad and sweep across the face.\nUse once or twice a day.",
            "Centella asiatica extract: soothes\nPHA: very gentle exfoliation"],

        ['Advanced Snail 96 Mucin Power Essence', 'COSRX', 'serum-ampoule', '100ml', 2350, 2090, ['hero1:15', 'texture:23'], ['hydration', 'barrier-care'], ['snail-mucin'], ['all', 'dry', 'combination'], 'Light essence', ['bestseller'],
            'A lightweight essence with 96% snail secretion filtrate for hydration and a bouncy feel.',
            ['Hydrates without heaviness', 'Helps dry skin feel comfortable again', 'Layers well under creams'],
            "After toner, pump a small amount into palms.\nPat gently into the face.\nFollow with moisturiser.",
            "Snail secretion filtrate 96%: hydrates and comforts\nBetaine: holds moisture"],
        ['Glow Serum: Propolis + Niacinamide', 'Beauty of Joseon', 'serum-ampoule', '30ml', 2190, null, ['serum:16', 'honey:22'], ['dark-spots-dullness', 'acne-blemishes'], ['propolis', 'niacinamide'], ['all', 'oily', 'combination'], 'Light serum', ['bestseller', 'trending'],
            'A honey-gold serum with propolis and niacinamide for a calm, glowing look.',
            ['Adds a healthy glow', 'Niacinamide helps even the look of tone', 'Light, non-greasy finish'],
            "Apply two to three drops after toner.\nPat in gently.\nUse morning and night.",
            "Propolis extract 60%: nourishes and soothes\nNiacinamide 2%: evens the look of tone"],
        ['Madagascar Centella Ampoule', 'SKIN1004', 'serum-ampoule', '55ml', 2450, 2190, ['serum:23', 'centella:16'], ['sensitive', 'barrier-care'], ['centella'], ['all', 'sensitive'], 'Watery ampoule', ['trending'],
            'A watery ampoule made with 100% centella asiatica extract from Madagascar.',
            ['A single, soothing ingredient', 'Absorbs fast, no stickiness', 'Calm care for sensitive days'],
            "Apply a few drops after toner.\nPat gently until absorbed.",
            "Centella asiatica extract 100%: soothes and comforts"],
        ['Centella Asiatica Serum', 'Mary&May', 'serum-ampoule', '30ml', 1990, null, ['serum:0'], ['sensitive', 'acne-blemishes'], ['centella'], ['all', 'sensitive', 'acne-prone'], 'Light serum', ['new'],
            'A calming serum with centella asiatica and tea tree for blemish-prone skin.',
            ['Calms the look of redness', 'Light texture for humid days', 'Vegan-friendly formula'],
            "Apply a few drops after toner.\nPat in and follow with moisturiser.",
            "Centella asiatica extract: soothes\nTea tree leaf extract: freshens"],
        ['AHA BHA PHA 30 Days Miracle Serum', 'Some By Mi', 'serum-ampoule', '50ml', 1890, 1690, ['serum:22'], ['acne-blemishes', 'oily-pores'], [], ['oily', 'combination', 'acne-prone'], 'Gel serum', ['special'],
            'A gentle exfoliating serum with AHA, BHA and PHA plus tea tree for clearer-looking skin.',
            ['Helps keep pores clear', 'Smooths rough texture', 'Mild acid blend for regular use'],
            "Apply a thin layer after toner in the evening.\nStart every other night.\nUse sunscreen the next morning.",
            "AHA, BHA, PHA: gentle exfoliation\nTea tree water: freshens"],
        ['Dive-in Low Molecular Hyaluronic Acid Serum', 'Torriden', 'serum-ampoule', '50ml', 2690, 2390, ['hero1:19', 'water:14'], ['hydration'], ['hyaluronic-acid'], ['all', 'dry', 'sensitive'], 'Watery serum', ['bestseller'],
            'A watery serum with five types of hyaluronic acid for deep, lasting hydration.',
            ['Hydration that does not feel heavy', 'Good for every skin type', 'Calm, fragrance-free formula'],
            "Apply two to three drops to damp skin after toner.\nPat in, then seal with moisturiser.",
            "Low molecular hyaluronic acid: deep hydration\nPanthenol: comforts skin"],

        ['Heartleaf 70% Intense Calming Cream', 'Anua', 'moisturizer', '50ml', 2590, null, ['jar:16', 'centella:20'], ['sensitive', 'barrier-care'], ['heartleaf'], ['all', 'dry', 'sensitive'], 'Cream', ['trending'],
            'A calming cream with 70% heartleaf extract and ceramides for a stronger-feeling barrier.',
            ['Soothes and hydrates', 'Supports the barrier with ceramides', 'Absorbs without a heavy film'],
            "Take a pea-sized amount.\nSmooth over the face as the last step at night, or before sunscreen in the morning.",
            "Heartleaf extract 70%: soothes\nCeramide NP: supports the barrier"],
        ['Advanced Snail 92 All in One Cream', 'COSRX', 'moisturizer', '100g', 2490, null, ['jar:18', 'texture:0'], ['hydration', 'barrier-care'], ['snail-mucin'], ['all', 'dry', 'combination'], 'Gel cream', ['bestseller'],
            'A gel cream with 92% snail secretion filtrate that hydrates and comforts.',
            ['Rich hydration in a light gel', 'Helps skin feel soft and bouncy', 'Works as a sleeping mask too'],
            "Apply a small amount after serum.\nUse a thicker layer at night as a mask.",
            "Snail secretion filtrate 92%: hydrates and comforts\nBetaine: holds moisture"],
        ['Dynasty Cream', 'Beauty of Joseon', 'moisturizer', '50ml', 2790, 2450, ['jar:0', 'rice:14'], ['hydration', 'dark-spots-dullness'], ['rice', 'ginseng'], ['all', 'dry'], 'Rich cream', ['special'],
            'A rich but fast-absorbing cream with rice water and ginseng, based on a royal court recipe.',
            ['Deeply nourishing yet not greasy', 'Gives a soft, healthy glow', 'Good for dry and normal skin'],
            "Smooth a small amount over the face as the last step.\nPress gently with warm palms.",
            "Rice water: nourishes and brightens\nGinseng root water: revives tired-looking skin"],
        ['Birch Juice Moisturizing Cream', 'Round Lab', 'moisturizer', '80ml', 2690, null, ['jar:20'], ['hydration'], ['hyaluronic-acid'], ['all', 'dry', 'combination'], 'Cream', [],
            'A moisturising cream with birch sap and hyaluronic acid for long-lasting comfort.',
            ['Long-lasting moisture', 'Soft, non-sticky finish', 'Gentle for daily use'],
            "Apply after serum, morning and night.",
            "Birch sap: hydrates\nHyaluronic acid: holds water"],
        ['Cica Soothing Gel Cream', 'TENZERO', 'moisturizer', '100g', 1690, 1390, ['jar:23', 'centella:16'], ['sensitive', 'oily-pores'], ['centella'], ['oily', 'combination', 'sensitive'], 'Gel', ['special'],
            'A cooling gel cream with centella for oily and sensitive skin, also good after sun.',
            ['Cooling gel texture', 'Light enough for humid weather', 'Face and body use'],
            "Apply a thin layer after serum.\nUse on face, neck or body after sun.",
            "Centella asiatica extract: soothes\nAloe leaf juice: cools"],
        ['Mighty Bamboo Panthenol Cream', 'Purito Seoul', 'moisturizer', '80ml', 2390, null, ['jar:21'], ['barrier-care', 'sensitive'], [], ['all', 'dry', 'sensitive'], 'Cream', ['new'],
            'A barrier cream with bamboo water and panthenol for stressed, dry skin.',
            ['Comforts dryness and tightness', 'Barrier-friendly formula', 'Fragrance-free'],
            "Smooth over the face after serum.\nReapply on dry patches as needed.",
            "Bamboo water: hydrates\nPanthenol 10%: comforts and supports the barrier"],
        ['Water Sleeping Mask', 'Laneige', 'moisturizer', '70ml', 2890, 2590, ['jar:19'], ['hydration'], ['hyaluronic-acid'], ['all', 'dry'], 'Gel mask', ['trending'],
            'An overnight gel mask that locks in hydration while you sleep.',
            ['Wake up to softer, hydrated skin', 'Light gel, not heavy', 'Use two to three nights a week'],
            "Apply a thin layer as the last step of your night routine.\nRinse off in the morning.",
            "Hydro ionized mineral water: hydration\nSqualane: softens"],

        ['Relief Sun: Rice + Probiotics SPF50+ PA++++', 'Beauty of Joseon', 'sunscreen', '50ml', 1890, 1690, ['sun:19', 'rice:22'], ['sun-protection'], ['rice'], ['all', 'dry', 'sensitive'], 'Light cream', ['bestseller'],
            'A light, organic sunscreen with rice extract and probiotics that leaves no white cast.',
            ['SPF50+ PA++++ protection', 'Creamy texture, no white cast', 'Comfortable under makeup'],
            "Apply two finger lengths to face and neck as the last morning step.\nReapply every two to three hours outdoors.",
            "Rice extract 30%: nourishes\nGrain ferment extracts: comfort"],
        ['Hyalu-Cica Water-fit Sun Serum SPF50+', 'SKIN1004', 'sunscreen', '50ml', 2290, null, ['sun:1', 'centella:16'], ['sun-protection', 'hydration'], ['centella', 'hyaluronic-acid'], ['all', 'oily', 'combination'], 'Serum', ['trending'],
            'A watery sun serum with hyaluronic acid and centella that feels like nothing on humid days.',
            ['SPF50+ PA++++ protection', 'Watery serum texture', 'No white cast'],
            "Apply generously as the last step of your morning routine.\nReapply during the day.",
            "Hyaluronic acid: hydrates\nCentella asiatica extract: soothes"],
        ['Birch Juice Moisturizing Sunscreen SPF50+', 'Round Lab', 'sunscreen', '50ml', 2190, null, ['tube:21'], ['sun-protection', 'hydration'], [], ['all', 'dry'], 'Light cream', [],
            'A hydrating sunscreen with birch sap for dry and normal skin.',
            ['SPF50+ PA++++ protection', 'Moisturising finish', 'Gentle for daily use'],
            "Apply generously as the last morning step.\nReapply every two to three hours outdoors.",
            "Birch sap: hydrates\nHyaluronic acid: holds water"],
        ['Hyaluronic Acid Watery Sun Gel SPF50+', 'Isntree', 'sunscreen', '50ml', 1990, 1790, ['tube:19'], ['sun-protection', 'oily-pores'], ['hyaluronic-acid'], ['oily', 'combination'], 'Gel', ['new'],
            'A lightweight gel sunscreen with hyaluronic acid for oily and combination skin.',
            ['SPF50+ PA++++ protection', 'Fresh gel texture', 'Dries down fast'],
            "Apply two finger lengths to face and neck.\nReapply during the day.",
            "Hyaluronic acid: light hydration"],
        ['Hyaluronic Acid Airy Sun Stick SPF50+', 'Isntree', 'sunscreen', '22g', 1590, null, ['sun:14'], ['sun-protection'], [], ['all'], 'Stick', [],
            'A clear sun stick for quick reapplication over makeup.',
            ['Easy reapplication on the go', 'Clear, non-greasy finish', 'Fits in any bag'],
            "Glide over face, neck and ears.\nReapply every two to three hours outdoors.",
            "Sunflower seed oil: smooth glide"],

        ['Real Fruit Sheet Mask Set', 'TENZERO', 'sheet-mask', '10 sheets', 990, 890, ['hero1:22'], ['hydration'], [], ['all'], 'Sheet', ['special'],
            'Ten single-use sheet masks in mixed fruit extracts for a quick moisture boost.',
            ['Mixed pack of ten', 'Soft cotton sheets', 'An easy weekly treat'],
            "After toner, unfold the mask and place on the face.\nLeave for 15 to 20 minutes.\nRemove and pat in the remaining essence.",
            "Fruit extracts: hydration and freshness"],
        ['Centella Sheet Mask', 'Mary&May', 'sheet-mask', ['1 sheet|180', '10 sheets|1690|1490'], 180, null, ['mask:0', 'centella:16'], ['sensitive', 'hydration'], ['centella'], ['all', 'sensitive'], 'Sheet', [],
            'A soothing sheet mask soaked in centella essence.',
            ['Calms skin after a long day', 'Thin, close-fitting sheet', 'Vegan-friendly'],
            "Place on clean skin after toner.\nLeave for 15 to 20 minutes, then pat in the remaining essence.",
            "Centella asiatica extract: soothes"],

        ['Lip Sleeping Mask Berry', 'Laneige', 'eye-lip-care', '20g', 1990, 1790, ['hero1:23'], ['hydration'], [], ['all'], 'Balm', ['bestseller'],
            'An overnight lip mask with berry extracts and vitamin C for soft, smooth lips by morning.',
            ['Softens dry, flaky lips overnight', 'Sweet berry scent', 'Use as a daytime balm too'],
            "Apply a generous layer to lips before bed.\nWipe off in the morning.",
            "Berry fruit complex: nourishes\nShea butter: softens"],
        ['Revive Eye Serum: Ginseng + Retinal', 'Beauty of Joseon', 'eye-lip-care', '30ml', 2190, null, ['hero1:17', 'ginseng:0'], ['hydration'], ['ginseng'], ['all', 'dry'], 'Serum', ['new'],
            'A gentle eye serum with ginseng and a low dose of retinal for the look of fine lines.',
            ['Gentle retinal for beginners', 'Hydrates the eye area', 'Light texture under concealer'],
            "Tap a small amount around the eye area at night.\nStart three nights a week.\nUse sunscreen the next morning.",
            "Ginseng root extract: revives tired-looking skin\nRetinal: supports smoother-looking skin"],
        ['Full Fit Propolis Lip Sleeping Mask', 'COSRX', 'eye-lip-care', '20g', 1490, null, ['lip:22', 'honey:10'], ['hydration'], ['propolis'], ['all'], 'Balm', [],
            'A rich lip mask with propolis and honey for cracked, dry lips.',
            ['Rich overnight comfort', 'Propolis and honey care', 'Comes with a spatula'],
            "Apply a thick layer before bed.\nWipe off in the morning.",
            "Propolis extract: nourishes\nHoney: softens"],

        ['Neo Cushion Matte SPF42', 'Laneige', 'makeup', '15g x 2', 3990, 3590, ['hero1:18'], [], [], ['oily', 'combination'], 'Cushion', ['trending'],
            'A long-wearing matte cushion foundation with a refill, made for humid weather.',
            ['Matte, breathable finish', 'Buildable coverage', 'Refill included'],
            "Press the puff into the cushion.\nPat onto skin from the centre outwards.\nBuild a second layer where needed.",
            "Mineral powders: matte finish"],
        ['Kill Cover Fixer Cushion', 'CLIO', 'makeup', '15g', 3290, null, ['hero1:0'], [], [], ['all', 'oily'], 'Cushion', [],
            'A high-coverage cushion that sets to a soft, long-lasting finish.',
            ['High, even coverage', 'Long-lasting wear', 'Compact for touch-ups'],
            "Pat a thin layer over skin with the puff.\nBuild where needed.",
            "Setting powders: long wear"],

        ['Probiotics Perfect Volume Shampoo', 'Masil', 'hair-care', '300ml', 1890, 1690, ['shampoo:19'], [], [], ['all'], 'Shampoo', ['new'],
            'A probiotic shampoo for fine hair that adds volume and cleans the scalp gently.',
            ['Lifts flat, fine hair', 'Gentle scalp cleansing', 'Fresh, light scent'],
            "Massage into wet scalp.\nRinse thoroughly.\nFollow with conditioner on lengths.",
            "Probiotics complex: scalp care"],
        ['Hair Loss Care Shampoo', 'Ryo', 'hair-care', '400ml', 2190, null, ['shampoo:17', 'ginseng:0'], [], ['ginseng'], ['all'], 'Shampoo', [],
            'A ginseng shampoo for the scalp, made to reduce hair fall from breakage.',
            ['Ginseng care for the scalp', 'Strengthens hair against breakage', 'Herbal scent'],
            "Massage into a wet scalp for one to two minutes.\nRinse thoroughly.",
            "Ginseng root extract: scalp care"],
        ['8 Seconds Salon Hair Mask', 'Masil', 'hair-care', '200ml', 1690, null, ['shampoo:20'], [], [], ['all'], 'Treatment', [],
            'A rinse-off treatment for dry, damaged lengths.',
            ['Smooths frizz and tangles', 'Softens dry lengths', 'Rinses clean'],
            "After shampoo, apply to mid-lengths and ends.\nLeave for three minutes, then rinse.",
            "Protein complex: smooths"],

        ['Ceramide Ato Concentrate Cream', 'Illiyoon', 'body-care', '200ml', 2490, 2190, ['body:20', 'texture:0'], ['barrier-care', 'hydration'], [], ['all', 'dry', 'sensitive'], 'Rich cream', ['bestseller'],
            'A ceramide body cream for very dry and sensitive skin, gentle enough for the whole family.',
            ['Long-lasting moisture', 'Ceramide barrier care', 'Low fragrance'],
            "Apply generously to body after a shower while skin is still damp.",
            "Ceramide capsules: barrier support"],
        ['Birch Moisturizing Body Lotion', 'Round Lab', 'body-care', '350ml', 1990, null, ['tube:14'], ['hydration'], [], ['all'], 'Lotion', [],
            'A light body lotion with birch sap for daily hydration.',
            ['Absorbs quickly', 'Light, everyday hydration', 'Clean, fresh scent'],
            "Smooth over body after a shower.",
            "Birch sap: hydrates"],
    ],

    'reels' => [
        ['Calm, hydrate, refresh', 'My morning toner step with heartleaf.', 'routine', 'Heartleaf 77% Soothing Toner', 5468859, 'sd_540_960_30fps', 'asian-asian-beauty-beauty-routine-skin-5468859.jpeg'],
        ['Toner for clear, balanced skin', 'Pressing in rice toner before sunscreen.', 'demo', 'Rice Toner', 9474154, 'sd_540_960_24fps', 'pexels-photo-9474154.jpeg'],
        ['Glow in three drops', 'How much propolis serum you really need.', 'texture', 'Glow Serum: Propolis + Niacinamide', 7011327, 'sd_540_960_25fps', 'pexels-photo-7011327.jpeg'],
        ['Night cream, the right way', 'Warm, press, done.', 'demo', 'Advanced Snail 92 All in One Cream', 6973464, 'sd_540_960_25fps', 'face-mask-lgbt-lgbt-couple-love-6973464.jpeg'],
        ['Fifteen-minute mask break', 'A sheet mask after a long day.', 'routine', 'Real Fruit Sheet Mask Set', 3763974, 'sd_540_960_25fps', 'pexels-photo-3763974.jpeg'],
        ['Barrier repair evening', 'Three steps when skin feels stressed.', 'routine', 'Heartleaf 70% Intense Calming Cream', 9474166, 'sd_540_960_24fps', 'pexels-photo-9474166.jpeg'],
    ],

    'articles' => [
        [
            'The Korean skincare routine, made simple',
            'routine', 'routine:21', 6, true,
            'You do not need ten steps. Here is a five-step Korean routine that works in Bangladesh weather, and when to add more.',
            ['Heartleaf Pore Control Cleansing Oil', 'Heartleaf 77% Soothing Toner', 'Advanced Snail 96 Mucin Power Essence', 'Relief Sun: Rice + Probiotics SPF50+ PA++++'],
            <<<'HTML'
<p>The famous "ten-step routine" is a menu, not a rule. Most skin does well with five steps done every day. Start there, and only add a product when you know what it is for.</p>
<h2>Morning</h2>
<ol><li><strong>Gentle cleanser or just water.</strong> If your skin is dry, a splash of water is enough. Oily skin can use a low pH gel cleanser.</li><li><strong>Toner.</strong> Press a hydrating toner into damp skin with your palms.</li><li><strong>Serum.</strong> Pick one for your main goal: hydration, glow or calm.</li><li><strong>Moisturiser.</strong> A gel in humid months, a cream in winter.</li><li><strong>Sunscreen.</strong> SPF50+, two finger lengths for face and neck. This step matters most.</li></ol>
<h2>Evening</h2>
<p>Double cleanse: an oil cleanser first to lift sunscreen and makeup, then a water-based cleanser. Follow with toner, serum and moisturiser. Once or twice a week, swap your serum for an exfoliating one or add a sheet mask.</p>
<h2>How to add new products</h2>
<p>Introduce one product at a time and give it two weeks. Patch test on your jawline for three days first. If something stings or causes small bumps, stop using it.</p>
HTML,
        ],
        [
            'Centella asiatica: why cica calms sensitive skin',
            'ingredients', 'centella:16', 5, false,
            'Cica is everywhere in Korean skincare. What it is, what it can and cannot do, and how to use it.',
            ['Madagascar Centella Ampoule', 'Cica Soothing Gel Cream', 'Centella Asiatica Serum'],
            <<<'HTML'
<p>Centella asiatica, also called tiger grass or gotu kola, has a long history in traditional medicine across Asia. In skincare it is valued for compounds such as madecassoside and asiaticoside.</p>
<h2>What it is good for</h2>
<ul><li>Soothing skin that looks red or feels irritated</li><li>Comfort after sun, shaving or over-exfoliating</li><li>Supporting the barrier as part of a gentle routine</li></ul>
<h2>What it will not do</h2>
<p>Centella is a comfort ingredient, not a treatment for acne, rosacea or eczema. If your skin is persistently inflamed, see a dermatologist.</p>
<h2>How to use it</h2>
<p>Centella works in every step: toners, ampoules, creams and sheet masks. On a sensitive day, keep the routine to cleanser, a centella ampoule, a barrier cream and sunscreen.</p>
HTML,
        ],
        [
            'How to repair a damaged skin barrier',
            'concern', 'texture:0', 6, false,
            'Stinging, tightness and sudden breakouts can all point to a stressed barrier. A two-week reset plan.',
            ['Mighty Bamboo Panthenol Cream', 'Heartleaf 70% Intense Calming Cream', '1025 Dokdo Cleanser'],
            <<<'HTML'
<p>Your skin barrier is the outer layer that keeps water in and irritants out. When it is damaged, even gentle products can sting.</p>
<h2>Signs of a stressed barrier</h2>
<ul><li>Stinging when you apply toner or moisturiser</li><li>Tight, flaky or shiny-but-dry skin</li><li>Redness and small bumps that come out of nowhere</li></ul>
<h2>The two-week reset</h2>
<ol><li>Pause exfoliating acids, retinoids and scrubs.</li><li>Use one mild cleanser at night only. Rinse with water in the morning.</li><li>Apply a ceramide or panthenol cream twice a day.</li><li>Keep sunscreen every morning.</li></ol>
<p>Once skin feels comfortable for a week, bring back one active at a time.</p>
HTML,
        ],
        [
            'Sunscreen for Bangladesh weather: what to look for',
            'tips', 'sun:19', 4, false,
            'Heat, humidity and long commutes. How to choose a sunscreen you will actually wear every day.',
            ['Relief Sun: Rice + Probiotics SPF50+ PA++++', 'Hyalu-Cica Water-fit Sun Serum SPF50+', 'Hyaluronic Acid Airy Sun Stick SPF50+'],
            <<<'HTML'
<p>The best sunscreen is the one you will wear every day. In our climate that usually means a light gel or serum texture that does not pill or feel greasy.</p>
<h2>Read the label</h2>
<ul><li><strong>SPF50+</strong> for UVB protection</li><li><strong>PA++++</strong> for the highest UVA rating in the Korean system</li><li>Water resistance if you sweat a lot outdoors</li></ul>
<h2>Use enough</h2>
<p>Two finger lengths covers the face and neck. Reapply every two to three hours outdoors. A sun stick makes reapplying over makeup easy.</p>
HTML,
        ],
        [
            'Rice in skincare: the brightening classic',
            'ingredients', 'rice:22', 4, false,
            'Rice water has been part of Korean beauty for centuries. How rice toners and creams fit into a modern routine.',
            ['Rice Toner', 'Dynasty Cream', 'Relief Sun: Rice + Probiotics SPF50+ PA++++'],
            <<<'HTML'
<p>Rice water was used in Korean households long before it appeared in bottles. Today rice extract and rice ferments show up in toners, creams and even sunscreens.</p>
<h2>Why people love it</h2>
<ul><li>A soft, healthy-looking glow</li><li>Nourishing feel without heaviness</li><li>Comfortable for dry and normal skin</li></ul>
<h2>How to layer it</h2>
<p>Press a rice toner into damp skin, follow with your serum, then a rice-based cream at night. Results come from steady daily use over several weeks.</p>
HTML,
        ],
        [
            'Double cleansing: the K-beauty secret to clearer skin',
            'routine', 'cleanser:4', 4, false,
            'Why one wash is not always enough at night, and how to double cleanse without drying your skin.',
            ['Heartleaf Pore Control Cleansing Oil', 'Low pH Good Morning Gel Cleanser'],
            <<<'HTML'
<p>Sunscreen and makeup are made to stay put, so a single foam wash often leaves some behind. Double cleansing removes them in two gentle steps.</p>
<h2>Step one: oil</h2>
<p>Massage a cleansing oil over a dry face for about a minute. Add a little water to emulsify, then rinse.</p>
<h2>Step two: water-based cleanser</h2>
<p>Follow with a low pH gel or foam to remove what is left. Skin should feel clean and soft, never squeaky.</p>
<h2>When to skip it</h2>
<p>In the morning a single gentle cleanse, or just water, is enough.</p>
HTML,
        ],
    ],

    // Hero slides: headline in HTML over an editorial photo (image ids).
    'slides' => [
        ['Korean Skincare in Bangladesh', 'Authentic K-Beauty for Healthier, Glowing Skin', 'Shop your favourite Korean skincare brands with 100% authenticity.', 'Shop Now', '/shop?sort=popular', 'hero2:6', null],
        ['Authentic K-Beauty in Bangladesh', 'Your Korean Skincare Journey Starts Here', 'Discover dermatologist-loved Korean skincare for healthy, clear and radiant skin.', 'Shop Now', '/shop', 'hero1:16', 'K-Beauty for Every Skin Concern'],
        ['Sun season, every season', 'Light SPF50+ for Humid Days', 'Sun serums, gels and sticks that you will actually want to wear every morning.', 'Shop Now', '/collections/sunscreen', 'glow:7', 'No White Cast, No Grease'],
    ],

    // Editorial photos used outside the catalogue.
    'editorial' => [
        'hero2:6' => 19999456, 'hero1:16' => 34833637, 'glow:7' => 9774782, 'hero1:20' => 7317008, 'hero1:11' => 31743254,
        'apply:22' => 8076231, 'apply:17' => 33794143, 'routine:8' => 4920507, 'hero2:21' => 5468646,
    ],

    // Every Pexels id the catalogue uses, by contact sheet key.
    'photos' => [
        'serum:0' => 35899861, 'serum:16' => 8101534, 'serum:22' => 8054400, 'serum:23' => 8102129,
        'jar:0' => 34544440, 'jar:16' => 8490112, 'jar:17' => 36339062, 'jar:18' => 27544670, 'jar:19' => 6690232, 'jar:20' => 36437998, 'jar:21' => 18350885, 'jar:23' => 21283464,
        'tube:1' => 4735904, 'tube:14' => 7319145, 'tube:19' => 27544683, 'tube:21' => 8015462, 'tube:22' => 11417936,
        'toner:16' => 17658363, 'toner:18' => 17783855, 'toner:20' => 8148743, 'toner:21' => 13608712,
        'cleanser:1' => 15569182, 'cleanser:4' => 8298510, 'cleanser:19' => 2587177, 'cleanser:21' => 2587175,
        'sun:1' => 16378485, 'sun:14' => 8490122, 'sun:19' => 16378487,
        'mask:0' => 3846109,
        'texture:0' => 6496462, 'texture:1' => 6690234, 'texture:17' => 7233326, 'texture:21' => 4602297, 'texture:23' => 6496465,
        'centella:16' => 36793745, 'centella:19' => 6581987, 'centella:20' => 37357248,
        'ginseng:0' => 16122465, 'rice:14' => 7665442, 'rice:22' => 28488757, 'greentea:21' => 6870864,
        'honey:10' => 4921856, 'honey:22' => 5634212, 'water:2' => 785695, 'water:14' => 17210496,
        'hero1:0' => 12678571, 'hero1:15' => 12721805, 'hero1:16' => 34833637, 'hero1:17' => 13946076, 'hero1:18' => 31552020, 'hero1:19' => 13946074, 'hero1:22' => 9550272, 'hero1:23' => 29544076,
        'glow:0' => 29745247, 'glow:4' => 7479976, 'glow:13' => 9253774,
        'routine:21' => 6417908,
        'shampoo:17' => 4154194, 'shampoo:19' => 8167172, 'shampoo:20' => 13516803,
        'body:20' => 27742135, 'lip:22' => 374638,
    ],
];
