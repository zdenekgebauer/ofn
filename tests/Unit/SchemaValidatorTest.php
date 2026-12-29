<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Test\Unit;
use Tests\Support\Entity\Stop;
use Tests\Support\Official;
use Tests\Support\UnitTester;

class SchemaValidatorTest extends Unit
{
    protected UnitTester $tester;

    public function testClassWithoutSchema(): void
    {
        $this->tester->expectThrowable(
            new \LogicException('Class ' . Stop::class . ' has no schema'),
            static function (): void {
                new SchemaValidator(Official::DIRECTORY)->validate('{}', Stop::class);
            },
        );
    }

    public function testErrorInAlternativeIsReportedAtItsPlace(): void
    {
        $subject = new Organization();
        $subject->companyId = '1';
        $location = new Location(null, Text::cs('Náves'));
        $location->address = new Address();
        $location->address->municipality = 'https://www.mojeobec.cz/';
        $notice = new Notice('https://www.mojeobec.cz/deska/1', Text::cs('Rozpočet'));
        $notice->posted = Moment::date(new \DateTimeImmutable('2026-01-20'));
        $notice->relevantUntil = Moment::unspecified();
        $notice->subjects = [$subject];
        $notice->locations = [$location, new Location()];
        $board = $this->createBoard('00258245');
        $board->notices = [$notice];

        $violations = new SchemaValidator(Official::DIRECTORY)
            ->validate(new JsonLdGenerator()->generate($board), NoticeBoard::class);
        $paths = array_map(static fn(Violation $violation): string => $violation->path, $violations);
        sort($paths);
        $this->tester->assertSame(
            ['/informace/0/subjekt/0/ičo', '/informace/0/umístění/0/adresa/obec', '/informace/0/umístění/1'],
            $paths,
        );
    }

    public function testInvalidDocument(): void
    {
        $board = $this->createBoard('1');
        $violations = new SchemaValidator(Official::DIRECTORY)
            ->validate(new JsonLdGenerator()->generate($board), NoticeBoard::class);
        $this->tester->assertCount(1, $violations);
        $this->tester->assertSame(Severity::ERROR, $violations[0]->severity);
        $this->tester->assertSame(ViolationCode::SCHEMA, $violations[0]->code);
        $this->tester->assertSame('/provozovatel/ičo', $violations[0]->path);
        $this->tester->assertStringContainsString('^[0-9]{8}$', $violations[0]->message);
    }

    public function testInvalidJson(): void
    {
        $this->tester->expectThrowable(\JsonException::class, static function (): void {
            new SchemaValidator(Official::DIRECTORY)->validate('{', NoticeBoard::class);
        });
    }

    public function testListIsCheckedByItems(): void
    {
        $document = new JsonLdGenerator()->generateList(
            [$this->createBoard('00258245'), $this->createBoard('1'), $this->createBoard('2')],
        );
        $violations = new SchemaValidator(Official::DIRECTORY)->validate($document, NoticeBoard::class);
        $this->tester->assertSame(
            ['/1/provozovatel/ičo', '/2/provozovatel/ičo'],
            array_map(static fn(Violation $violation): string => $violation->path, $violations),
        );
    }

    public function testMissingPackage(): void
    {
        $code = 'spl_autoload_register(static function (string $class): void {'
            . ' $file = "/src/" . str_replace(["ZdenekGebauer\\\\Ofn\\\\", "\\\\"], ["", "/"], $class) . ".php";'
            . ' if (is_file(getcwd() . $file)) { require getcwd() . $file; } });'
            . ' try { new ZdenekGebauer\Ofn\SchemaValidator("."); }'
            . ' catch (RuntimeException $exception) { echo $exception->getMessage(); }';
        $root = escapeshellarg(dirname(__DIR__, 2));
        $output = shell_exec('cd ' . $root . ' && ' . escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code));
        $this->tester->assertSame('Install package opis/json-schema to check documents against schemas', $output);
    }

    public function testMissingSchema(): void
    {
        $this->tester->expectThrowable(
            new \RuntimeException(
                'Schema https://ofn.gov.cz/úřední-desky/2021-07-20/schémata/úřední-deska.json'
                . ' is missing in directory /nowhere',
            ),
            static function (): void {
                new SchemaValidator('/nowhere')->validate('{}', NoticeBoard::class);
            },
        );
    }

    private function createBoard(string $companyId): NoticeBoard
    {
        $board = new NoticeBoard('https://www.mojeobec.cz/deska');
        $board->page = 'https://www.mojeobec.cz/deska';
        $board->operator = new Organization();
        $board->operator->companyId = $companyId;

        return $board;
    }
}
