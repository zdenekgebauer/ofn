# Jak zveřejnit data a zapsat je do Národního katalogu dat

Postup od vygenerovaného dokumentu k registraci. Vychází z těchto zdrojů (stav k 28. 12. 2026):

- [DCAT-AP-CZ: Rozhraní katalogů dat](https://ofn.gov.cz/dcat-ap-cz-rozhraní-katalogů-dat/2026-09-23/cs/) z 23. 9. 2026
- [DCAT-AP-CZ: Datové sady otevřených dat](https://ofn.gov.cz/dcat-ap-cz-otevřená-data/2026-09-23/cs/) z 23. 9. 2026
- [Katalogizace dat](https://data.gov.cz/otevřená-data/pro-poskytovatele/katalogizace-dat/) na Portálu o datech; stránka
  zatím odkazuje na starší normu z 28. 5. 2024, kterou uvedené dvě normy nahradily

Spustitelný příklad je v [examples/catalog](../examples/catalog).

## 1. Vytvořte soubory s daty

Každá norma je samostatný soubor na vlastní adrese, například `https://www.mojeobec.cz/opendata/data/udalosti.jsonld`.
Adresu neměňte, je součástí katalogu a používají ji cizí aplikace.

Soubor zapisujte do dočasného umístění a přejmenujte až po dokončení. Čtenář tak nikdy nestáhne rozepsaný soubor
a při výjimce zůstane na webu předchozí verze:

```php
use ZdenekGebauer\Ofn\Event;
use ZdenekGebauer\Ofn\JsonLdGenerator;
use ZdenekGebauer\Ofn\Text;

function readEvents(): Generator
{
    // aplikace čte události postupně z databáze, v paměti je vždy jen jedna
    yield new Event('https://www.mojeobec.cz/akce/1', Text::cs('Pouť'));
    yield new Event('https://www.mojeobec.cz/akce/2', Text::cs('Koncert'));
}

$target = sys_get_temp_dir() . '/udalosti-2026.jsonld';
$temporary = $target . '.tmp';
$file = fopen($temporary, 'wb');
try {
    foreach (new JsonLdGenerator()->streamList(readEvents()) as $part) {
        if (fwrite($file, $part) !== strlen($part)) {
            throw new RuntimeException('Cannot write ' . $temporary);
        }
    }

    fclose($file);
    rename($temporary, $target);
} finally {
    if (is_file($temporary)) {
        unlink($temporary);
    }
}

echo count(json_decode(file_get_contents($target))), ' události', "\n";
```

```text
2 události
```

Před zveřejněním zkontrolujte entity třídou `Validator`. Hotovou úřední desku na veřejné adrese ověří i
[oficiální aplikace](https://ofn.gov.cz/úřední-desky/2021-07-20/aplikace/úřední-desky.html).

## 2. Nastavte webový server

Na soubory s daty i na soubory katalogu:

| Hlavička | Hodnota | Důvod |
|---|---|---|
| `Content-Type` | `application/ld+json;charset=utf-8` | odpovídá formátu, žádá ji OFN Propojená data |
| `Access-Control-Allow-Origin` | `*` | bez CORS data nepřečtou aplikace v prohlížeči |
| `Content-Encoding` | `gzip` | menší přenos, stačí zapnout kompresi serveru |
| `Last-Modified` nebo `ETag` | nastaví server | nezměněný soubor se nestahuje znovu, doporučení této knihovny |

První tři řádky popisuje
[OFN Propojená data](https://ofn.gov.cz/propojená-data/draft/#pravidla-pro-přenos-propojených-dat-po-Internetu-content-type),
která je zatím ve stavu návrhu. Příklad pro nginx:

```nginx
location /opendata/ {
    types { application/ld+json jsonld; }
    charset utf-8;
    charset_types application/ld+json;
    gzip on;
    gzip_types application/ld+json;
    add_header Access-Control-Allow-Origin *;
}
```

Dále platí:

- Adresy musí být `https://`, schémata katalogu jinou nepřijmou.
- Data musí jít stáhnout bez přihlášení a bez omezení počtu přístupů, které by bránilo pravidelnému stahování. Viz
  [technické překážky](https://data.gov.cz/špatná-praxe/technické-překážky/).
- Přesměrování je povolené, ale stažený záznam musí obsahovat původní IRI.

## 3. Rozdělte velká data

Seznam nemá stránkování a obálku s odkazy na další stránku by schéma normy nepřijalo. Když je soubor příliš velký,
rozdělte ho podle let:

- Každý rok je samostatný soubor a samostatná datová sada. Dělte podle údaje, který se nemění (datum vydání aktuality,
  začátek události), aby záznam nepřecházel mezi soubory.
- Datové sady spojte *sérií datových sad*. Série nemá vlastní distribuci, datová sada na ni odkazuje položkou
  `je_součástí` a v `časové_pokrytí` má svůj rok.
- V katalogu jsou uvedené datové sady i série.
- Uzavřený rok má periodicitu aktualizace `NEVER` nebo `NOT_PLANNED`, viz
  [evidence ukončených datových sad](https://data.gov.cz/otevřená-data/pro-poskytovatele/evidence-ukončených-datových-sad/).

Úřední deska je podle normy jeden objekt, nedělí se.

## 4. Stanovte podmínky užití

Každá distribuce má čtyři povinné položky. Posouzení závisí na datech, knihovna ho za vás neudělá. Postupujte podle
[návodu](https://data.gov.cz/otevřená-data/pro-poskytovatele/stanovení-podmínek-užití/):

| Položka | Data nejsou chráněná | Data jsou chráněná |
|---|---|---|
| `autorské_dílo` | `https://data.gov.cz/podmínky-užití/neobsahuje-autorská-díla/` | licence, např. CC BY 4.0, a `autor` |
| `databáze_jako_autorské_dílo` | `https://data.gov.cz/podmínky-užití/není-autorskoprávně-chráněnou-databází/` | licence, např. CC BY 4.0, a `autor_databáze` |
| `databáze_chráněná_zvláštními_právy` | `https://data.gov.cz/podmínky-užití/není-chráněna-zvláštním-právem-pořizovatele-databáze/` | CC0 |
| `osobní_údaje` | `https://data.gov.cz/podmínky-užití/neobsahuje-osobní-údaje/` | `https://data.gov.cz/podmínky-užití/obsahuje-osobní-údaje/` |

Licenci neuvádějte „pro jistotu“ u dat, která chráněná nejsou. Pozor na osobní údaje na úřední desce a na fotografie
a texty cizích autorů v přílohách.

## 5. Zvolte způsob katalogizace

| | Přímo v národním katalogu | Lokální katalog |
|---|---|---|
| Vhodné pro | do 10 datových sad | více datových sad, časté změny |
| Změna záznamu | nová datová zpráva pro každou sadu | změna souboru na webu |
| Registrace | [formulář datové sady](https://data.gov.cz/formulář/registrace-datové-sady) | jednou [formulář lokálního katalogu](https://data.gov.cz/formulář/registrace-lokálního-katalogu) |

Oba formuláře vytvoří soubor, který poskytovatel pošle ze své datové schránky do schránky Národní katalog dat (NKD),
ID `m3hp53v`, s předmětem `NKD` nebo `NKOD`. Každý soubor musí být jedinou přílohou samostatné zprávy, jinak ji katalog
ignoruje.

## 6. Vytvořte lokální katalog

Rozhraní *DCAT-AP Dokumenty* jsou statické soubory: katalog a jeden soubor pro každou datovou sadu a sérii. Druhá
možnost, SPARQL endpoint, má stejný obsah záznamů.

Příklad je vytvoří z údajů v `config.php`:

```
php examples/catalog/build.php /cesta/k/webu/opendata
```

Musí platit:

- IRI katalogu je adresa jeho souboru, hodnota položky `přístupový_bod` a zároveň adresa zadaná při registraci.
- IRI datové sady v jejím souboru je stejné jako v seznamu `datová_sada` v katalogu a vede na tento soubor.

Povinné položky podle schémat norem (kromě `@context`):

| Záznam | Povinné položky |
|---|---|
| Katalog | `iri`, `typ`, `název`, `popis`, `kontaktní_bod`, `poskytovatel`, `přístupový_bod` |
| Datová sada | `iri`, `typ`, `název`, `popis`, `poskytovatel`, `téma`, `periodicita_aktualizace`, `klíčové_slovo`, `prvek_rúian`, `právní_předpis` |
| Série datových sad | `iri`, `typ`, `název`, `popis`, `poskytovatel`, `téma`, `periodicita_aktualizace`, `klíčové_slovo`, `prvek_rúian`, `právní_předpis` |
| Distribuce (soubor) | `iri`, `typ`, `podmínky_užití`, `přístupové_url`, `právní_předpis`, `soubor_ke_stažení`, `formát`, `typ_média` |

- Oficiální příklad katalogu položku `přístupový_bod` nemá, norma i schéma ji ale vyžadují.
- `právní_předpis` musí obsahovat `https://www.e-sbirka.cz/eli/cz/sb/1999/106/2025-08-19`, tím se záznam označí za
  otevřená data.
- `poskytovatel` je adresa orgánu veřejné moci v registru práv a povinností.
- `specifikace` datové sady odkazuje na OFN, podle které jsou data, a `schéma` distribuce na její JSON schéma. Nejsou
  povinné, ale aplikace podle nich najdou všechny obce se stejnými daty.

Soubory zkontrolujte [validátorem lokálního katalogu](https://datagov-cz.github.io/lkod-validator/) nebo schématy norem.
Schémata stáhne `vendor/bin/update-ofn.php` spolu s ostatními.

## 7. Zaregistrujte a sledujte

1. Zveřejněte data a pak katalog.
2. Vyplňte formulář pro registraci a odešlete soubor datovou schránkou.
3. Katalog zpracovává zprávy zpravidla jednou denně v noci. Potom najděte své datové sady v
   [Národním katalogu dat](https://data.gov.cz/datové-sady).
4. Zrušení registrace lokálního katalogu odstraní z národního katalogu i všechny jeho datové sady.
