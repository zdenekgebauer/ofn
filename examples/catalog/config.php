<?php

declare(strict_types=1);

return [
    // files have to be available at this address, because IRI of each record is its address
    'baseUrl' => 'https://www.mojeobec.cz/opendata/',
    'catalog' => [
        'title' => 'Otevřená data obce Moje obec',
        'description' => 'Úřední deska a události obce Moje obec.',
        'homepage' => 'https://www.mojeobec.cz/otevrena-data',
    ],
    'publisher' => 'https://rpp-opendata.egon.gov.cz/odrpp/zdroj/orgán-veřejné-moci/00600709',
    'territory' => 'https://linked.cuzk.cz/resource/ruian/obec/599999',
    'contact' => [
        'name' => 'Obec Moje obec',
        'email' => 'urad@mojeobec.cz',
    ],
    'series' => [
        'udalosti' => [
            'title' => 'Události v obci Moje obec',
            'description' => 'Kulturní, sportovní a společenské události, každý rok je samostatná datová sada.',
            'keywords' => ['události', 'kultura', 'sport'],
            'frequency' => 'DAILY',
        ],
    ],
    'datasets' => [
        'uredni-deska' => [
            'title' => 'Úřední deska obce Moje obec',
            'description' => 'Informace zveřejněné na úřední desce.',
            'keywords' => ['úřední deska', 'vyhlášky', 'záměry'],
            'frequency' => 'DAILY',
            'url' => 'https://www.mojeobec.cz/opendata/data/uredni-deska.jsonld',
            'specification' => 'https://ofn.gov.cz/úřední-desky/2021-07-20/',
            'schema' => 'https://ofn.gov.cz/úřední-desky/2021-07-20/schémata/úřední-deska.json',
            'containsPersonalData' => true,
        ],
        // a finished year is not updated any more
        'udalosti-2025' => [
            'title' => 'Události v obci Moje obec 2025',
            'description' => 'Události, které začaly v roce 2025.',
            'keywords' => ['události', 'kultura', 'sport'],
            'frequency' => 'NEVER',
            'url' => 'https://www.mojeobec.cz/opendata/data/udalosti-2025.jsonld',
            'specification' => 'https://ofn.gov.cz/události/2020-07-01/',
            'schema' => 'https://ofn.gov.cz/události/2020-07-01/schémata/události.json',
            'containsPersonalData' => false,
            'series' => 'udalosti',
            'year' => 2025,
        ],
        'udalosti-2026' => [
            'title' => 'Události v obci Moje obec 2026',
            'description' => 'Události, které začínají v roce 2026.',
            'keywords' => ['události', 'kultura', 'sport'],
            'frequency' => 'DAILY',
            'url' => 'https://www.mojeobec.cz/opendata/data/udalosti-2026.jsonld',
            'specification' => 'https://ofn.gov.cz/události/2020-07-01/',
            'schema' => 'https://ofn.gov.cz/události/2020-07-01/schémata/události.json',
            'containsPersonalData' => false,
            'series' => 'udalosti',
            'year' => 2026,
        ],
    ],
];
