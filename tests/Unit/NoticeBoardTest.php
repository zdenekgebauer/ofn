<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Tests\Support\Documents;
use Tests\Support\Entity\ExampleNotice;
use Tests\Support\Official;
use Tests\Support\UnitTester;
use ZdenekGebauer\Ofn\Geometry\GeometryFactory;
use ZdenekGebauer\Ofn\Geometry\Point;
use ZdenekGebauer\Ofn\Geometry\Position;

class NoticeBoardTest extends Unit
{
    private const string EXAMPLES = 'https://ofn.gov.cz/úřední-desky/2021-07-20/příklady/';

    private const string RUIAN = 'https://linked.cuzk.cz/resource/ruian/';

    protected UnitTester $tester;

    /** @return array<string, array{int, NoticeBoard}> */
    public static function provideExamples(): array
    {
        $first = self::createNotice('2018-13', 'Podpora spolkového života ve městě');
        $second = self::createNotice('2018-14', 'Podpora spolkového života ve městě II');
        $second->department = 'VD';

        $board = self::createBoard([$first, self::createDetailedNotice()]);
        $board->location = new Location();
        $board->location->address = new Address();
        $board->location->address->addressPlace = self::RUIAN . 'adresni-misto/696285';
        $board->location->building = Text::cs('HD Gate');
        $board->location->room = Text::cs('Místnost 4001');

        return [
            'one notice' => [1, self::createBoard([$first])],
            'custom key' => [2, self::createBoard([$second])],
            'two notices' => [3, self::createBoard([$first, $second])],
            'all details' => [4, $board],
        ];
    }

    public function testEmptyBoard(): void
    {
        $this->tester->assertStringContainsString(
            '"informace":[]',
            new JsonLdGenerator()->generate(self::createBoard([])),
        );
        $this->tester->assertSame([], $this->errors(self::createBoard([])));
        $this->tester->assertSame(
            ['/iri', '/stránka', '/provozovatel'],
            $this->errors(new NoticeBoard()),
        );
    }

    public function testInvalidBoard(): void
    {
        $notice = self::createNotice('1', 'Rozpočet');
        $notice->posted = null;
        $notice->url = '/urad/12-rozpocet';
        $board = self::createBoard([self::createNotice('0', 'Záměr'), $notice]);
        $board->operator = new Organization();
        $board->operator->companyId = '600709';
        $this->tester->assertSame(
            ['/informace/1/vyvěšení', '/informace/1/url', '/provozovatel/ičo'],
            $this->errors($board),
        );
    }

    public function testNoticeWithAllDetails(): void
    {
        $terms = new TermsOfUse();
        $terms->containsWork = true;
        $terms->containsMultipleWorks = false;
        $terms->workLicense = 'https://creativecommons.org/licenses/by/4.0/';
        $terms->originalDatabase = true;
        $terms->originalDatabaseLicense = 'https://creativecommons.org/licenses/by/4.0/';
        $terms->protectedDatabase = true;
        $terms->protectedDatabaseLicense = 'https://creativecommons.org/publicdomain/zero/1.0/';
        $terms->containsPersonalData = false;
        $document = new DigitalObject('https://www.mojeobec.cz/soubor/1', new Text([
            'cs' => 'Mapa',
            'en' => 'Map',
        ]));
        $document->url = 'https://www.mojeobec.cz/soubor/1.pdf';
        $document->mediaType = 'http://www.iana.org/assignments/media-types/application/pdf';
        $document->termsOfUse = $terms;
        $foreign = new ForeignOrganization(null, Text::cs('Firma s.r.o.'));
        $foreign->country = 'http://publications.europa.eu/resource/authority/country/SVK';
        $foreign->vatId = 'SK00112233';
        $foreign->locations = [new Location('https://example.org/sídlo')];
        $document->providers = [$foreign];

        $notice = self::createNotice('1', 'Územní plán');
        $notice->relevantUntil = Moment::unspecified();
        $notice->attachments = [$document];
        $notice->documents = [$document];
        $notice->subjects = [$foreign];
        $area = new Location(null, Text::cs('Rybník s ostrovem'));
        $area->geometry = GeometryFactory::fromGeoJson(
            '{"type":"Polygon","coordinates":[[[18,49],[18.9,49],[18.9,49.9],[18,49]],'
                . '[[18.5,49.2],[18.6,49.4],[18.6,49.2],[18.5,49.2]]]}',
        );
        $notice->locations = [$area];
        $board = self::createBoard([$notice]);
        $board->operator = new PublicAuthority(null, Text::cs('Moje obec'));
        $board->operator->authorityId = '00600709';

        $this->tester->assertSame([], $this->errors($board));
        Documents::generate('úřední-deska-podrobná', $board);
    }

    #[DataProvider('provideExamples')]
    public function testOfficialExample(int $number, NoticeBoard $board): void
    {
        $expected = Official::read(self::EXAMPLES . $number . '.jsonld');
        // known errors: obsolete "crs" (RFC 7946, section 4) and key "typ_so", which the standard does not know
        $document = $number === 4 ? $this->withoutKnownErrors($expected) : $expected;

        $this->tester->assertEquals($document, Documents::generate('úřední-deska-' . $number, $board));
        $this->tester->assertSame([], $this->errors($board));
    }

    public function testRelevantUntilBeforePosted(): void
    {
        $notice = self::createNotice('1', 'Rozpočet');
        $notice->relevantUntil = Moment::date(new \DateTimeImmutable('2018-01-19'));
        $violations = $this->violations(self::createBoard([$notice]));
        $this->tester->assertCount(1, $violations);
        $this->tester->assertSame(Severity::WARNING, $violations[0]->severity);
        $this->tester->assertSame('/informace/0/relevantní_do', $violations[0]->path);

        $notice->relevantUntil = Moment::unspecified();
        $this->tester->assertSame([], $this->violations(self::createBoard([$notice])));

        $notice->relevantUntil = null;
        $this->tester->assertSame(['/informace/0/relevantní_do'], $this->errors(self::createBoard([$notice])));
    }

    /** @param list<Notice> $notices */
    private static function createBoard(array $notices): NoticeBoard
    {
        $board = new NoticeBoard('https://data.mojeobec.cz/zdroj/úřední-deska');
        $board->page = 'https://web.mojeobec.cz/úřední_deska/';
        $board->operator = new Organization();
        $board->operator->companyId = '00258245';
        $board->notices = $notices;

        return $board;
    }

    private static function createDetailedAddress(): Address
    {
        $address = new Address();
        $address->municipality = self::RUIAN . 'obec/559352';
        $address->municipalityName = Text::cs('Dolní Datová');
        $address->municipalityPart = self::RUIAN . 'cast-obce/121544';
        $address->streetName = Text::cs('Hasičská');
        $address->houseNumberType = 'č.p.';
        $address->houseNumber = 666;
        $address->postalCode = '33101';
        $address->district = self::RUIAN . 'okres/3407';
        $address->districtName = Text::cs('Plzeň-sever');
        $address->region = self::RUIAN . 'vusc/43';
        $address->regionName = Text::cs('Plzeňský kraj');

        return $address;
    }

    private static function createDetailedNotice(): ExampleNotice
    {
        $author = new Person();
        $author->firstName = Text::cs('Mirek');
        $author->lastName = Text::cs('Starosta');
        $notice = self::createNotice('2018-14', 'Podpora spolkového života ve městě II');
        $notice->authors = [$author];
        $notice->description = Text::cs('Program na podporu dobrovolných hasičů v roce 2018');
        $notice->approved = Moment::date(new \DateTimeImmutable('2017-12-31'));
        $notice->referenceNumber = 'OV/666/18 Tisj';
        $notice->fileNumber = 'OV/13/2018-Tisj';
        $notice->revision = '20180101';
        $notice->agendas = [new Agenda(null, Text::cs('dotace')), new Agenda(null, Text::cs('přenesená působnost'))];
        $notice->documents = array_map(static function (int $number): DigitalObject {
            $document = new DigitalObject(null, Text::cs('Příloha ' . $number));
            $document->url = 'https://web.mojeobec.cz/úřední_deska/2018-14/přílohy/příloha' . $number . '.odt';

            return $document;
        }, [1, 2]);
        $firefighters = new Organization(null, Text::cs('Sbor dobrovolných hasičů Dolní Datová'));
        $firefighters->companyId = '00258267';
        $club = new Organization(null, Text::cs('Spolek dobrovolných požárníků Dolní Datová'));
        $club->companyId = '00258256';
        $notice->subjects = [$firefighters, $club];
        $point = new Location();
        $point->geometry = new Point(new Position(longitude: 13.4247552, latitude: 52.5118998));
        $place = new Location();
        $place->address = self::createDetailedAddress();
        $notice->locations = [$point, $place];
        $notice->department = 'VD';

        return $notice;
    }

    private static function createNotice(string $id, string $name): ExampleNotice
    {
        $notice = new ExampleNotice('https://data.mojeobec.cz/zdroj/úřední-deska/informace/' . $id, Text::cs($name));
        $notice->url = 'https://web.mojeobec.cz/úřední_deska/' . $id;
        $notice->posted = Moment::date(new \DateTimeImmutable('2018-01-20'));
        $notice->relevantUntil = Moment::date(new \DateTimeImmutable('2019-02-20'));

        return $notice;
    }

    /** @return list<string> paths */
    private function errors(NoticeBoard $board): array
    {
        return array_values(array_map(
            static fn(Violation $violation): string => $violation->path,
            array_filter(
                $this->violations($board),
                static fn(Violation $violation): bool => $violation->severity === Severity::ERROR,
            ),
        ));
    }

    /** @return list<Violation> without the recommended name of the board, which official examples do not have */
    private function violations(NoticeBoard $board): array
    {
        return array_values(array_filter(
            new Validator()->validate($board),
            static fn(Violation $violation): bool => $violation->code !== ViolationCode::MISSING_RECOMMENDED,
        ));
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    private function withoutKnownErrors(array $data): array
    {
        $fixed = [];
        foreach ($data as $key => $value) {
            if ($key !== 'crs') {
                $fixed[$key === 'typ_so' ? 'typ_čísla_domovního' : $key] = is_array($value)
                    ? $this->withoutKnownErrors($value)
                    : $value;
            }
        }

        return $fixed;
    }
}
